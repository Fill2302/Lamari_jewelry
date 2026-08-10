<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBundleTest extends TestCase
{
    use RefreshDatabase;

    public function test_configured_bundle_is_shown_and_added_with_its_discount(): void
    {
        $category = Category::create(['name' => 'Кольє', 'slug' => 'necklaces', 'is_active' => true]);
        $primary = Product::create(['category_id' => $category->id, 'name' => 'Кольє', 'slug' => 'necklace', 'description' => 'Тест', 'is_active' => true, 'bundle_discount_percentage' => 10]);
        $related = Product::create(['category_id' => $category->id, 'name' => 'Сережки', 'slug' => 'earrings', 'description' => 'Тест', 'is_active' => true]);
        $primaryVariant = ProductVariant::create(['product_id' => $primary->id, 'sku' => 'N-1', 'name' => 'Стандартний', 'price_amount' => 100000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        $relatedVariant = ProductVariant::create(['product_id' => $related->id, 'sku' => 'E-1', 'name' => 'Стандартний', 'price_amount' => 50000, 'stock_on_hand' => 5, 'stock_reserved' => 0, 'is_active' => true]);
        $primary->bundleProducts()->attach($related->id, ['position' => 1]);
        $primary->completeLookProducts()->attach($related->id, ['position' => 1]);

        $this->get('/products/necklace')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('bundleProducts.0.id', $related->id)
                ->where('recommendedProducts.0.id', $related->id));

        $this->post("/cart/{$primaryVariant->id}/bundle", ['related_variant_ids' => [$relatedVariant->id]])
            ->assertRedirect();

        $this->get('/cart')->assertInertia(fn ($page) => $page
            ->where('items.0.discount_percentage', 10)
            ->where('items.1.discount_percentage', 10)
            ->where('total', 135000));
    }
}
