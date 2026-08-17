<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_add_update_and_remove_flow(): void
    {
        $this->seed();
        $variant = ProductVariant::firstOrFail();

        $this->post("/cart/{$variant->id}", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('cartOpen', true)
            ->assertSessionHas("cart.{$variant->id}.quantity", 1);

        $this->put("/cart/{$variant->id}", ['quantity' => 3])
            ->assertRedirect()
            ->assertSessionHas("cart.{$variant->id}.quantity", 3);

        $this->delete("/cart/{$variant->id}")
            ->assertRedirect()
            ->assertSessionMissing("cart.{$variant->id}");
    }

    public function test_cart_quantity_cannot_exceed_available_stock(): void
    {
        $this->seed();
        $variant = ProductVariant::firstOrFail();
        $variant->update(['stock_on_hand' => 2]);

        $this->post("/cart/{$variant->id}", ['quantity' => 10])
            ->assertSessionHas("cart.{$variant->id}.quantity", 2);
    }

    public function test_checkout_quantity_update_does_not_open_cart_drawer(): void
    {
        $this->seed();
        $variant = ProductVariant::firstOrFail();

        $this->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->put("/cart/{$variant->id}", ['quantity' => 2, 'cart_open' => false])
            ->assertRedirect()
            ->assertSessionHas('cartOpen', false)
            ->assertSessionHas("cart.{$variant->id}.quantity", 2);
    }

    public function test_cart_quantity_update_can_return_compact_json_preview(): void
    {
        $this->seed();
        $variant = ProductVariant::firstOrFail();

        $this->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->putJson("/cart/{$variant->id}", ['quantity' => 2, '_cart_preview' => true])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('subtotal', $variant->original_price_amount * 2);
    }

    public function test_cart_variant_update_can_return_compact_json_preview(): void
    {
        $category = Category::create(['name' => 'Кольє', 'slug' => 'necklaces', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Кольє', 'slug' => 'necklace', 'description' => 'Опис', 'is_active' => true]);
        $short = ProductVariant::create(['product_id' => $product->id, 'name' => '36 см', 'sku' => 'K1-36', 'price_amount' => 145000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        $long = ProductVariant::create(['product_id' => $product->id, 'name' => '45 см', 'sku' => 'K1-45', 'price_amount' => 163100, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);

        $this->withSession(['cart' => [$short->id => ['quantity' => 2]]])
            ->putJson("/cart/{$short->id}/variant", ['variant_id' => $long->id, '_cart_preview' => true])
            ->assertOk()
            ->assertJsonPath('items.0.variant.id', $long->id)
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('subtotal', 326200);
    }

    public function test_cart_preview_includes_available_cart_addon_products(): void
    {
        $category = Category::create(['name' => 'Кольє', 'slug' => 'necklaces', 'is_active' => true]);
        $primary = Product::create(['category_id' => $category->id, 'name' => 'Основний товар', 'slug' => 'primary', 'description' => 'Опис', 'is_active' => true, 'cart_addon_discount_percentage' => 15]);
        $recommended = Product::create(['category_id' => $category->id, 'name' => 'Рекомендований товар', 'slug' => 'recommended', 'description' => 'Опис', 'is_active' => true]);
        $primaryVariant = ProductVariant::create(['product_id' => $primary->id, 'name' => '40 см', 'sku' => 'K1', 'price_amount' => 100000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        ProductVariant::create(['product_id' => $recommended->id, 'name' => 'Один розмір', 'sku' => 'R1', 'price_amount' => 50000, 'stock_on_hand' => 2, 'stock_reserved' => 0, 'is_active' => true]);
        $primary->cartAddonProducts()->attach($recommended->id, ['position' => 1]);

        $this->withSession(['cart' => [$primaryVariant->id => ['quantity' => 1]]])
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('cartPreview.items.0.quantity', 1)
                ->where('cartPreview.subtotal', 100000)
                ->where('cartPreview.recommendations.0.id', $recommended->id)
                ->where('cartPreview.recommendations.0.cart_addon_source_product_id', $primary->id)
                ->where('cartPreview.recommendations.0.cart_addon_discount_percentage', 15));
    }

    public function test_cart_addon_discount_is_applied_only_through_configured_recommendation(): void
    {
        $category = Category::create(['name' => 'Кольє', 'slug' => 'necklaces', 'is_active' => true]);
        $primary = Product::create(['category_id' => $category->id, 'name' => 'Основний товар', 'slug' => 'primary', 'description' => 'Опис', 'is_active' => true, 'cart_addon_discount_percentage' => 15]);
        $recommended = Product::create(['category_id' => $category->id, 'name' => 'Рекомендований товар', 'slug' => 'recommended', 'description' => 'Опис', 'is_active' => true]);
        $primaryVariant = ProductVariant::create(['product_id' => $primary->id, 'name' => '40 см', 'sku' => 'K1', 'price_amount' => 100000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        $recommendedVariant = ProductVariant::create(['product_id' => $recommended->id, 'name' => 'Один розмір', 'sku' => 'R1', 'price_amount' => 50000, 'stock_on_hand' => 2, 'stock_reserved' => 0, 'is_active' => true]);
        $primary->cartAddonProducts()->attach($recommended->id, ['position' => 1]);

        $this->withSession(['cart' => [$primaryVariant->id => ['quantity' => 1]]])
            ->post("/cart/{$recommendedVariant->id}/addon", ['source_product_id' => $primary->id])
            ->assertRedirect()
            ->assertSessionHas("cart.{$recommendedVariant->id}.quantity", 1);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('cartPreview.subtotal', 142500)
            ->where('cartPreview.items.1.discount_total', 7500)
            ->where('cartPreview.items.1.discount_percentage', 15));
    }

    public function test_cart_addon_endpoint_rejects_unconfigured_product(): void
    {
        $category = Category::create(['name' => 'Кольє', 'slug' => 'necklaces', 'is_active' => true]);
        $primary = Product::create(['category_id' => $category->id, 'name' => 'Основний товар', 'slug' => 'primary', 'description' => 'Опис', 'is_active' => true]);
        $other = Product::create(['category_id' => $category->id, 'name' => 'Інший товар', 'slug' => 'other', 'description' => 'Опис', 'is_active' => true]);
        $primaryVariant = ProductVariant::create(['product_id' => $primary->id, 'name' => '40 см', 'sku' => 'K1', 'price_amount' => 100000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        $otherVariant = ProductVariant::create(['product_id' => $other->id, 'name' => 'Один розмір', 'sku' => 'R1', 'price_amount' => 50000, 'stock_on_hand' => 2, 'stock_reserved' => 0, 'is_active' => true]);

        $this->withSession(['cart' => [$primaryVariant->id => ['quantity' => 1]]])
            ->post("/cart/{$otherVariant->id}/addon", ['source_product_id' => $primary->id])
            ->assertStatus(422)
            ->assertSessionMissing("cart.{$otherVariant->id}");
    }
}
