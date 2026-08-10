<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateCustomerTryOn;
use App\Models\CustomerTryOn;
use App\Models\Product;
use App\Services\MediaOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VirtualTryOnController extends Controller
{
    public function store(Request $request, Product $product, MediaOptimizer $optimizer): JsonResponse
    {
        abort_unless($product->is_active && $product->virtual_try_on_enabled, 404);
        abort_unless(in_array($product->virtual_try_on_type, ['necklace', 'earrings', 'bracelet', 'set_2', 'set_3'], true), 422);
        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
        ]);
        $variantId = isset($validated['variant_id'])
            ? $product->variants()->whereKey($validated['variant_id'])->value('id')
            : null;
        abort_if(isset($validated['variant_id']) && ! $variantId, 422);
        $token = (string) Str::ulid();
        $path = $optimizer->optimizeAndStore($validated['photo'], 'local', "virtual-try-ons/{$token}", 'private');
        $tryOn = CustomerTryOn::create([
            'token' => $token,
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'status' => 'queued',
            'input_path' => $path,
            'expires_at' => now()->addHours(max(1, (int) config('services.virtual_try_on.retention_hours'))),
        ]);
        GenerateCustomerTryOn::dispatch($tryOn->id);

        return response()->json(['token' => $token, 'status' => 'queued'], 202);
    }

    public function status(CustomerTryOn $tryOn): JsonResponse
    {
        abort_if($tryOn->expires_at->isPast(), 410);

        return response()->json([
            'status' => $tryOn->status,
            'message' => $tryOn->status === 'failed'
                ? 'Сервіс примірки не відповів вчасно. Спробуйте ще раз трохи пізніше.'
                : null,
            'result_url' => $tryOn->status === 'completed' ? route('virtual-try-ons.result', $tryOn->token) : null,
        ]);
    }

    public function result(CustomerTryOn $tryOn): StreamedResponse
    {
        abort_if($tryOn->expires_at->isPast(), 410);
        abort_unless($tryOn->status === 'completed' && $tryOn->output_path, 404);

        return Storage::disk('local')->response($tryOn->output_path, 'lamari-virtual-try-on.png', [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
