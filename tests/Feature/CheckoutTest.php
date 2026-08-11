<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\LegalEntity;
use App\Models\MerchantAccount;
use App\Models\Order;
use App\Models\PaymentRoutingSetting;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function variant(int $price = 189000, int $stock = 3): ProductVariant
    {
        $entity = LegalEntity::create(['name' => 'Test FOP']);
        MerchantAccount::create(['legal_entity_id' => $entity->id, 'provider' => 'fake', 'code' => 'default', 'is_default' => true]);
        $category = Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Aurelia', 'slug' => 'aurelia', 'description' => 'Test']);

        return ProductVariant::create(['product_id' => $product->id, 'sku' => 'AUR-16', 'name' => '16', 'price_amount' => $price, 'stock_on_hand' => $stock]);
    }

    public function test_order_uses_server_price_and_reserves_stock(): void
    {
        $v = $this->variant();
        [$order] = $this->app->make(CheckoutService::class)->create(['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']], [['variant' => $v, 'quantity' => 2, 'total' => 1]]);
        $this->assertSame(378000, $order->total_amount);
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertSame(2, $v->fresh()->stock_reserved);
        $this->assertNotNull($order->merchant_account_id);
        $this->assertNotNull($order->legal_entity_id);
    }

    public function test_valid_promo_code_reduces_order_and_payment_amount(): void
    {
        $variant = $this->variant(price: 10000);
        $promo = PromoCode::create([
            'code' => 'LAMARI10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'is_active' => true,
        ]);

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']],
            [['variant' => $variant, 'quantity' => 1]],
            'online',
            'lamari10',
        );

        $this->assertSame(10000, $order->subtotal_amount);
        $this->assertSame(1000, $order->discount_amount);
        $this->assertSame(9000, $order->total_amount);
        $this->assertSame($promo->id, $order->promo_code_id);
        $this->assertSame(9000, $order->payments->first()->amount);
        $this->assertSame(1, $promo->fresh()->used_count);
    }

    public function test_invalid_or_ineligible_promo_code_is_not_applied(): void
    {
        $variant = $this->variant(price: 10000);
        PromoCode::create([
            'code' => 'BIGORDER',
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'minimum_order_amount' => 20000,
            'is_active' => true,
        ]);

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']],
            [['variant' => $variant, 'quantity' => 1]],
            'online',
            'BIGORDER',
        );

        $this->assertNull($order->promo_code_id);
        $this->assertSame(0, $order->discount_amount);
        $this->assertSame(10000, $order->total_amount);
    }

    public function test_new_order_numbers_start_at_one_and_increment(): void
    {
        $variant = $this->variant();
        $customer = ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']];
        $checkout = $this->app->make(CheckoutService::class);

        [$first] = $checkout->create($customer, [['variant' => $variant, 'quantity' => 1]]);
        [$second] = $checkout->create($customer, [['variant' => $variant, 'quantity' => 1]]);

        $this->assertSame('1', $first->number);
        $this->assertSame('2', $second->number);
    }

    public function test_order_number_skips_numbers_that_already_exist_after_database_restore(): void
    {
        $variant = $this->variant();
        $merchant = MerchantAccount::query()->firstOrFail();
        Order::create([
            'number' => '10',
            'merchant_account_id' => $merchant->id,
            'legal_entity_id' => $merchant->legal_entity_id,
            'email' => 'existing@example.com',
            'phone' => '1',
            'customer_name' => 'Existing order',
            'shipping_address' => [],
            'subtotal_amount' => 10000,
            'total_amount' => 10000,
        ]);
        foreach (range(1, 9) as $id) {
            DB::table('order_number_sequences')->insert(['id' => $id, 'created_at' => now()]);
        }

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '1', 'shipping_address' => []],
            [['variant' => $variant, 'quantity' => 1]],
        );

        $this->assertSame('11', $order->number);
        $this->assertSame(11, DB::table('order_number_sequences')->max('id'));
    }

    public function test_order_fails_when_stock_is_insufficient(): void
    {
        $v = $this->variant(stock: 1);
        $this->expectException(\RuntimeException::class);
        $this->app->make(CheckoutService::class)->create(['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '1', 'shipping_address' => []], [['variant' => $v, 'quantity' => 2]]);
        $this->assertSame(0, $v->fresh()->stock_reserved);
    }

    public function test_cash_on_delivery_is_rejected_without_reserving_stock(): void
    {
        $v = $this->variant();

        try {
            $this->app->make(CheckoutService::class)->create(
                ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']],
                [['variant' => $v, 'quantity' => 1]],
                'cash_on_delivery',
            );
            $this->fail('Cash on delivery should not be accepted.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Unsupported payment method.', $exception->getMessage());
        }

        $this->assertSame(0, $v->fresh()->stock_reserved);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_wayforpay_deposit_charges_150_and_keeps_remaining_cod_amount(): void
    {
        config([
            'services.payments.wayforpay_domain' => 'test.lamari.jewelry',
            'services.payments.wayforpay_merchants' => [
                'default' => ['account' => 'merchant-fop-2', 'secret' => 'secret'],
            ],
        ]);
        $variant = $this->variant(price: 100000);

        [$order, $checkout] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']],
            [['variant' => $variant, 'quantity' => 1]],
            'wayforpay_deposit',
        );

        $this->assertSame('wayforpay_deposit', $order->payment_method);
        $this->assertSame(0, $order->prepaid_amount);
        $this->assertSame(85000, $order->cod_amount);
        $this->assertSame(15000, $order->payments->first()->amount);
        $this->assertSame('wayforpay', $order->payments->first()->provider);
        $this->assertStringContainsString('/payments/wayforpay/', $checkout['checkout_url']);
    }

    public function test_unpaid_checkout_does_not_create_a_salesdrive_order(): void
    {
        config([
            'services.salesdrive.enabled' => true,
            'services.salesdrive.orders_key' => 'orders-secret',
            'services.salesdrive.payments_key' => 'payments-secret',
        ]);
        Http::fake();

        $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '+380000000000', 'shipping_address' => ['city' => 'Kyiv']],
            [['variant' => $this->variant(), 'quantity' => 1]],
        );

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'salesdrive.me'));
    }

    public function test_mixed_bank_cart_routes_entire_order_to_privatbank(): void
    {
        $monoVariant = $this->variant();
        $monoVariant->product->update(['payment_destination' => 'mono']);
        $category = Category::create(['name' => 'Necklaces', 'slug' => 'necklaces']);
        $privatProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Privat item',
            'slug' => 'privat-item',
            'description' => 'Test',
            'payment_destination' => 'privat',
        ]);
        $privatVariant = ProductVariant::create([
            'product_id' => $privatProduct->id,
            'sku' => 'PRI-1',
            'name' => 'Default',
            'price_amount' => 10000,
            'stock_on_hand' => 2,
        ]);

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '1', 'shipping_address' => []],
            [['variant' => $monoVariant, 'quantity' => 1], ['variant' => $privatVariant, 'quantity' => 1]],
        );

        $this->assertSame('privat', $order->payment_destination);
        $this->assertSame(['mono', 'privat'], $order->items->pluck('payment_destination')->all());
    }

    public function test_mixed_bank_destination_can_be_changed_to_monobank(): void
    {
        PaymentRoutingSetting::query()->update(['mixed_cart_destination' => 'mono']);
        $monoVariant = $this->variant();
        $monoVariant->product->update(['payment_destination' => 'mono']);
        $category = Category::create(['name' => 'Mixed', 'slug' => 'mixed']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Privat', 'slug' => 'privat', 'description' => 'Test', 'payment_destination' => 'privat']);
        $privatVariant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'PRI-2', 'name' => 'Default', 'price_amount' => 10000, 'stock_on_hand' => 2]);

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '1', 'shipping_address' => []],
            [['variant' => $monoVariant, 'quantity' => 1], ['variant' => $privatVariant, 'quantity' => 1]],
        );

        $this->assertSame('mono', $order->payment_destination);
    }

    public function test_fop2_product_selects_the_fop2_merchant_account(): void
    {
        config(['services.payments.default' => 'fake']);
        $fop2Entity = LegalEntity::create(['name' => 'ФОП-2']);
        $fop2Merchant = MerchantAccount::create([
            'legal_entity_id' => $fop2Entity->id,
            'provider' => 'fake',
            'code' => 'fake-fop-2',
            'payment_destination' => 'mono',
            'is_default' => true,
        ]);
        $variant = $this->variant();
        $variant->product->update(['payment_destination' => 'mono']);

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '1', 'shipping_address' => []],
            [['variant' => $variant, 'quantity' => 1]],
        );

        $this->assertSame('mono', $order->payment_destination);
        $this->assertSame($fop2Merchant->id, $order->merchant_account_id);
        $this->assertSame($fop2Entity->id, $order->legal_entity_id);
    }

    public function test_fop3_product_selects_the_fop3_merchant_account(): void
    {
        config(['services.payments.default' => 'fake']);
        $fop3Entity = LegalEntity::create(['name' => 'ФОП-3']);
        $fop3Merchant = MerchantAccount::create([
            'legal_entity_id' => $fop3Entity->id,
            'provider' => 'fake',
            'code' => 'fake-fop-3',
            'payment_destination' => 'privat',
            'is_default' => true,
        ]);
        $variant = $this->variant();
        $variant->product->update(['payment_destination' => 'privat']);

        [$order] = $this->app->make(CheckoutService::class)->create(
            ['customer_name' => 'Filip', 'email' => 'f@example.com', 'phone' => '1', 'shipping_address' => []],
            [['variant' => $variant, 'quantity' => 1]],
        );

        $this->assertSame('privat', $order->payment_destination);
        $this->assertSame($fop3Merchant->id, $order->merchant_account_id);
        $this->assertSame($fop3Entity->id, $order->legal_entity_id);
    }
}
