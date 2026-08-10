<?php

namespace App\Services;

use App\Models\CustomerTryOn;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GeminiVirtualTryOnService
{
    public function generate(CustomerTryOn $tryOn): string
    {
        $tryOn->loadMissing('product.media', 'variant');
        $key = (string) config('services.virtual_try_on.gemini_key');
        $model = (string) config('services.virtual_try_on.model');
        if ($key === '' || ! config('services.virtual_try_on.enabled')) {
            throw new RuntimeException('AI-примірка тимчасово недоступна. Спробуйте пізніше.');
        }

        $parts = [
            ['text' => $this->prompt($tryOn)],
            ['inline_data' => ['mime_type' => 'image/webp', 'data' => base64_encode(Storage::disk('local')->get($tryOn->input_path))]],
        ];
        $referenceLimit = in_array($tryOn->product->virtual_try_on_type, ['set_2', 'set_3'], true) ? 6 : 4;
        $references = $tryOn->product->media->where('type', 'image')->where('is_active', true)->take($referenceLimit);
        if ($references->isEmpty()) {
            throw new RuntimeException('Для цього товару ще немає фото прикраси для примірки.');
        }

        foreach ($references as $reference) {
            $path = ltrim((string) $reference->url, '/');
            $path = str_starts_with($path, 'storage/') ? substr($path, 8) : $path;
            if (! Storage::disk('public')->exists($path)) {
                continue;
            }
            $parts[] = ['inline_data' => [
                'mime_type' => Storage::disk('public')->mimeType($path) ?: 'image/jpeg',
                'data' => base64_encode(Storage::disk('public')->get($path)),
            ]];
        }
        if (count($parts) < 3) {
            throw new RuntimeException('Не вдалося прочитати фото прикраси з картки товару.');
        }

        $response = Http::withHeaders(['x-goog-api-key' => $key])->timeout(180)->retry(1, 1000)->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
            [
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => [
                    'responseModalities' => ['TEXT', 'IMAGE'],
                    'imageConfig' => ['imageSize' => '1K'],
                ],
            ],
        );
        if (! $response->successful()) {
            throw new RuntimeException('Gemini не зміг виконати примірку. Спробуйте інше фото.');
        }

        $image = collect($response->json('candidates.0.content.parts', []))
            ->first(fn (array $part): bool => isset($part['inlineData']['data']) || isset($part['inline_data']['data']));
        $data = $image['inlineData']['data'] ?? $image['inline_data']['data'] ?? null;
        $decoded = is_string($data) ? base64_decode($data, true) : false;
        if ($decoded === false) {
            throw new RuntimeException('Gemini не повернув готове зображення. Спробуйте інше фото.');
        }

        $path = "virtual-try-ons/{$tryOn->token}/result.png";
        Storage::disk('local')->put($path, $decoded);

        return $path;
    }

    private function prompt(CustomerTryOn $tryOn): string
    {
        $placement = match ($tryOn->product->virtual_try_on_type) {
            'earrings' => 'Place the exact pair of earrings naturally on the person’s visible earlobes. Preserve correct left/right orientation, realistic scale, perspective, attachment, shadows, and natural occlusion by hair.',
            'bracelet' => 'Place the exact bracelet naturally around one clearly visible wrist. Preserve its real catalog circumference, width, clasp logic, perspective, contact shadows, and natural occlusion by the hand, sleeve, or skin. Do not place it on the neck or ears.',
            'set_2' => 'The product is one coordinated set containing exactly one necklace and one pair of earrings. Place both components in the same edited image: the exact necklace around the neck and collarbone, and the exact pair of earrings on the visible earlobes. Preserve the real scale, geometry, orientation, drape, attachment, perspective, contact shadows, and natural occlusion of each component. Do not omit, duplicate, merge, or swap either component.',
            'set_3' => 'The product is one coordinated set containing exactly one necklace, one pair of earrings, and one bracelet. Place all three components in the same edited image: the exact necklace around the neck and collarbone, the exact pair of earrings on the visible earlobes, and the exact bracelet around one clearly visible wrist. Preserve the real scale, geometry, orientation, drape, attachment, perspective, contact shadows, and natural occlusion of each component. Do not omit, duplicate, merge, or swap any component.',
            default => 'Place the exact necklace naturally around the person’s neck and collarbone. Preserve its real catalog scale, length, drape, clasp logic, perspective, contact shadows, and natural occlusion by hair or clothing.',
        };
        $productRules = trim((string) $tryOn->product->virtual_try_on_instructions);
        $characteristics = collect($tryOn->product->characteristics ?? [])
            ->map(fn ($value, $key): string => "{$key}: {$value}")
            ->implode('; ');
        $selectedVariant = $tryOn->variant ? "The customer selected the product variant '{$tryOn->variant->name}'." : '';

        return "The first image is the customer's original photo and is the immutable base image. All following images are catalog references of the exact same Lamari jewelry product or coordinated set from the product card. Treat different views as references, not as extra jewelry pieces.\n\nPerform a precise virtual try-on edit. {$placement} {$selectedVariant}\nProduct material: {$tryOn->product->material}. Product characteristics and physical dimensions: {$characteristics}. Additional product-specific placement rules: {$productRules}\n\nCopy every required jewelry component faithfully: identical geometry, proportions, metal color, stones, pearls, links, pendants, engravings, and every visible design detail. Do not redesign, simplify, enlarge, shrink, duplicate, replace, merge, or add any jewelry component.\n\nChange only the pixels necessary to add the jewelry and its physically realistic contact shadows or occlusion. Keep the customer's identity, face, facial features, skin texture, expression, eyes, nose, lips, teeth, hair, ears, neck, hands, wrists, body, pose, clothing, background, lighting, camera angle, crop, and image dimensions unchanged. Do not beautify, retouch, regenerate, restyle, or reinterpret the person. Return one photorealistic edited image only.";
    }
}
