<?php

namespace Tests\Feature;

use App\Jobs\GenerateCustomerTryOn;
use App\Models\Category;
use App\Models\CustomerTryOn;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VirtualTryOnTest extends TestCase
{
    use RefreshDatabase;

    public function test_enabled_product_accepts_customer_photo_and_queues_private_try_on(): void
    {
        Queue::fake();
        Storage::fake('local');
        $product = $this->product(['virtual_try_on_enabled' => true, 'virtual_try_on_type' => 'necklace']);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'K1-45', 'name' => '45 см', 'price_amount' => 100000, 'stock_on_hand' => 1]);

        $response = $this->postJson("/products/{$product->slug}/virtual-try-on", [
            'photo' => UploadedFile::fake()->image('customer.jpg', 900, 1200)->size(500),
            'variant_id' => $variant->id,
        ]);

        $response->assertAccepted()->assertJsonPath('status', 'queued');
        $tryOn = CustomerTryOn::firstOrFail();
        $this->assertSame($product->id, $tryOn->product_id);
        $this->assertSame($variant->id, $tryOn->product_variant_id);
        $this->assertTrue(Storage::disk('local')->exists($tryOn->input_path));
        Queue::assertPushed(GenerateCustomerTryOn::class, fn ($job) => $job->tryOnId === $tryOn->id);
    }

    public function test_disabled_product_does_not_expose_try_on_endpoint(): void
    {
        Queue::fake();
        $product = $this->product(['virtual_try_on_enabled' => false]);
        $this->postJson("/products/{$product->slug}/virtual-try-on", [
            'photo' => UploadedFile::fake()->image('customer.jpg'),
        ])->assertNotFound();
        Queue::assertNothingPushed();
    }

    public function test_all_supported_jewelry_and_set_modes_accept_a_customer_photo(): void
    {
        Queue::fake();
        Storage::fake('local');

        foreach (['necklace', 'earrings', 'bracelet', 'set_2', 'set_3'] as $index => $type) {
            $product = $this->product([
                'slug' => "try-on-mode-{$index}",
                'virtual_try_on_enabled' => true,
                'virtual_try_on_type' => $type,
            ]);

            $this->postJson("/products/{$product->slug}/virtual-try-on", [
                'photo' => UploadedFile::fake()->image("customer-{$index}.jpg"),
            ])->assertAccepted()->assertJsonPath('status', 'queued');
        }

        $this->assertSame(5, CustomerTryOn::count());
        Queue::assertPushed(GenerateCustomerTryOn::class, 5);
    }

    public function test_unknown_try_on_mode_is_rejected(): void
    {
        Queue::fake();
        Storage::fake('local');
        $product = $this->product([
            'virtual_try_on_enabled' => true,
            'virtual_try_on_type' => 'ring',
        ]);

        $this->postJson("/products/{$product->slug}/virtual-try-on", [
            'photo' => UploadedFile::fake()->image('customer.jpg'),
        ])->assertUnprocessable();

        Queue::assertNothingPushed();
    }

    public function test_status_and_private_result_are_available_only_until_expiry(): void
    {
        Storage::fake('local');
        $product = $this->product();
        Storage::disk('local')->put('virtual-try-ons/token/result.png', 'image');
        $tryOn = CustomerTryOn::create([
            'token' => '01K00000000000000000000000',
            'product_id' => $product->id,
            'status' => 'completed',
            'input_path' => 'virtual-try-ons/token/input.webp',
            'output_path' => 'virtual-try-ons/token/result.png',
            'expires_at' => now()->addHour(),
        ]);

        $this->getJson("/virtual-try-ons/{$tryOn->token}")
            ->assertOk()->assertJsonPath('status', 'completed');
        $result = $this->get("/virtual-try-ons/{$tryOn->token}/result")->assertOk();
        $this->assertStringContainsString('no-store', (string) $result->headers->get('Cache-Control'));
        $tryOn->update(['expires_at' => now()->subMinute()]);
        $this->getJson("/virtual-try-ons/{$tryOn->token}")->assertGone();
    }

    public function test_failed_status_never_exposes_internal_exception_details(): void
    {
        $product = $this->product();
        $tryOn = CustomerTryOn::create([
            'token' => '01K00000000000000000000001',
            'product_id' => $product->id,
            'status' => 'failed',
            'message' => 'cURL error 28 for https://example.test?key=secret-key',
            'input_path' => 'virtual-try-ons/token/input.webp',
            'expires_at' => now()->addHour(),
        ]);

        $this->getJson("/virtual-try-ons/{$tryOn->token}")
            ->assertOk()
            ->assertJsonPath('message', 'Сервіс примірки не відповів вчасно. Спробуйте ще раз трохи пізніше.')
            ->assertJsonMissing(['message' => $tryOn->message]);
    }

    public function test_status_polling_does_not_consume_submission_limit(): void
    {
        Queue::fake();
        Storage::fake('local');
        config()->set('services.virtual_try_on.rate_limit_enabled', true);
        config()->set('services.virtual_try_on.rate_limit_per_hour', 3);
        $product = $this->product(['virtual_try_on_enabled' => true, 'virtual_try_on_type' => 'necklace']);

        $first = $this->postJson("/products/{$product->slug}/virtual-try-on", [
            'photo' => UploadedFile::fake()->image('first.jpg'),
        ])->assertAccepted();

        foreach (range(1, 5) as $_) {
            $this->getJson('/virtual-try-ons/'.$first->json('token'))->assertOk();
        }

        foreach (['second.jpg', 'third.jpg'] as $filename) {
            $this->postJson("/products/{$product->slug}/virtual-try-on", [
                'photo' => UploadedFile::fake()->image($filename),
            ])->assertAccepted();
        }

        $this->postJson("/products/{$product->slug}/virtual-try-on", [
            'photo' => UploadedFile::fake()->image('fourth.jpg'),
        ])->assertTooManyRequests()->assertJsonPath('message', 'Ви вже використали 3 примірки за останню годину. Спробуйте знову трохи пізніше.');
    }

    public function test_submission_limit_is_disabled_during_testing(): void
    {
        Queue::fake();
        Storage::fake('local');
        config()->set('services.virtual_try_on.rate_limit_enabled', false);
        $product = $this->product(['virtual_try_on_enabled' => true, 'virtual_try_on_type' => 'necklace']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson("/products/{$product->slug}/virtual-try-on", [
                'photo' => UploadedFile::fake()->image("customer-{$attempt}.jpg"),
            ])->assertAccepted();
        }
    }

    private function product(array $attributes = []): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'necklaces'],
            ['name' => 'Кольє', 'is_active' => true],
        );

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Тестове кольє',
            'slug' => 'virtual-necklace',
            'description' => 'Test',
            'is_active' => true,
        ], $attributes));
    }
}
