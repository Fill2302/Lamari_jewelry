<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSkuSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_sku_search_is_case_insensitive(): void
    {
        $category = Category::create(['name' => 'Сережки', 'slug' => 'earrings', 'is_active' => true]);
        $matching = Product::create(['category_id' => $category->id, 'name' => 'Сережки Aurelia', 'slug' => 'aurelia', 'description' => 'Тест']);
        $other = Product::create(['category_id' => $category->id, 'name' => 'Сережки Luna', 'slug' => 'luna', 'description' => 'Тест']);

        ProductVariant::create(['product_id' => $matching->id, 'sku' => 'AuR-105', 'name' => 'Стандарт', 'price_amount' => 100000, 'stock_on_hand' => 1]);
        ProductVariant::create(['product_id' => $other->id, 'sku' => 'LUN-200', 'name' => 'Стандарт', 'price_amount' => 100000, 'stock_on_hand' => 1]);

        $this->assertSame([$matching->id], Product::query()->whereVariantSkuContainsInsensitive('aur')->pluck('id')->all());
        $this->assertSame([$matching->id], Product::query()->whereVariantSkuContainsInsensitive('AUR')->pluck('id')->all());
        $this->assertSame([$matching->id], Product::query()->whereVariantSkuContainsInsensitive('uR-10')->pluck('id')->all());
    }

    public function test_admin_product_picker_finds_lowercase_sku_and_shows_article(): void
    {
        $category = Category::create(['name' => 'Сережки', 'slug' => 'earrings', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Сережки Aurelia', 'slug' => 'aurelia', 'description' => 'Тест']);
        ProductVariant::create(['product_id' => $product->id, 'sku' => 'AUR-105', 'name' => 'Стандарт', 'price_amount' => 100000, 'stock_on_hand' => 1]);

        $method = new \ReflectionMethod(ProductForm::class, 'searchProducts');
        $results = $method->invoke(null, 'aur-105', null);

        $this->assertSame([$product->id => 'Сережки Aurelia — AUR-105'], $results);
    }
}
