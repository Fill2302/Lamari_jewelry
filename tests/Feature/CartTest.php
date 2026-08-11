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

    public function test_cart_preview_includes_available_complete_look_products(): void
    {
        $category = Category::create(['name' => 'Кольє', 'slug' => 'necklaces', 'is_active' => true]);
        $primary = Product::create(['category_id' => $category->id, 'name' => 'Основний товар', 'slug' => 'primary', 'description' => 'Опис', 'is_active' => true]);
        $recommended = Product::create(['category_id' => $category->id, 'name' => 'Рекомендований товар', 'slug' => 'recommended', 'description' => 'Опис', 'is_active' => true]);
        $primaryVariant = ProductVariant::create(['product_id' => $primary->id, 'name' => '40 см', 'sku' => 'K1', 'price_amount' => 100000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        ProductVariant::create(['product_id' => $recommended->id, 'name' => 'Один розмір', 'sku' => 'R1', 'price_amount' => 50000, 'stock_on_hand' => 2, 'stock_reserved' => 0, 'is_active' => true]);
        $primary->completeLookProducts()->attach($recommended->id, ['position' => 1]);

        $this->withSession(['cart' => [$primaryVariant->id => ['quantity' => 1]]])
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('cartPreview.items.0.quantity', 1)
                ->where('cartPreview.subtotal', 100000)
                ->where('cartPreview.recommendations.0.id', $recommended->id));
    }
}
