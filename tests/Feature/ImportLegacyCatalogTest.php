<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportLegacyCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_can_be_limited_to_explicit_legacy_ids(): void
    {
        Http::fake([
            'https://lamari.jewelry/sitemap.php' => Http::response($this->sitemap([952, 953])),
            'https://lamari.jewelry/shop/tov/952/*' => Http::response($this->productPage('К417', 'One')),
            'https://lamari.jewelry/shop/tov/953/*' => Http::response($this->productPage('К424', 'Two')),
        ]);

        $this->artisan('catalog:import-legacy', [
            '--ids' => '953',
            '--payment-destination' => 'mono',
            '--without-images' => true,
        ])->assertSuccessful();

        $this->assertDatabaseMissing('products', ['legacy_source_id' => 952]);
        $this->assertDatabaseHas('products', [
            'legacy_source_id' => 953, 'name' => 'Two', 'payment_destination' => 'mono',
        ]);
    }

    public function test_images_only_refresh_preserves_product_and_variant_data(): void
    {
        $category = Category::create(['name' => 'Анклети', 'slug' => 'anklets', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Manual name',
            'slug' => 'manual-name',
            'description' => 'Manual description',
            'legacy_source_id' => 306,
            'legacy_source_url' => 'https://lamari.jewelry/shop/tov/306/old',
            'payment_destination' => 'mono',
            'image_url' => 'products/old.jpg',
        ]);
        $variant = $product->variants()->create([
            'sku' => 'А76.1-20',
            'name' => '20 см',
            'price_amount' => 123456,
            'currency' => 'UAH',
            'stock_on_hand' => 7,
            'is_active' => true,
        ]);
        $product->media()->create([
            'type' => 'image', 'url' => 'products/old.jpg', 'alt' => 'Old', 'position' => 0, 'is_active' => true,
        ]);

        Http::fake([
            'https://lamari.jewelry/sitemap.php' => Http::response($this->sitemap([306])),
            'https://lamari.jewelry/shop/tov/306/*' => Http::response($this->productPage('А76.1', 'Remote name')),
        ]);

        $this->artisan('catalog:import-legacy', [
            '--ids' => '306',
            '--images-only' => true,
            '--payment-destination' => 'privat',
            '--without-images' => true,
        ])->assertSuccessful();

        $product->refresh();
        $variant->refresh();
        $this->assertSame('Manual name', $product->name);
        $this->assertSame('Manual description', $product->description);
        $this->assertSame('privat', $product->payment_destination);
        $this->assertSame(123456, $variant->price_amount);
        $this->assertSame(7, $variant->stock_on_hand);
        $this->assertSame('https://lamari.jewelry/media/articles/new.jpg', $product->image_url);
        $this->assertSame(
            ['https://lamari.jewelry/media/articles/new.jpg'],
            $product->media()->where('type', 'image')->pluck('url')->all()
        );
    }

    /** @param list<int> $ids */
    private function sitemap(array $ids): string
    {
        $urls = array_map(
            fn (int $id): string => "<loc>https://lamari.jewelry/shop/tov/{$id}/product-{$id}</loc>",
            $ids
        );

        return '<?xml version="1.0"?><urlset>'.implode('', $urls).'</urlset>';
    }

    private function productPage(string $article, string $name): string
    {
        return <<<HTML
        <html><body>
          <h1 class="tov">{$name}</h1>
          <div id="visprice">1000</div>
          <div class="articul">артикул {$article}</div>
          <div class="bredcrumbs"><a href="/shop/cat/6/kolie">Кольє</a></div>
          <a class="pitovitem" href="/media/articles/new.jpg">Photo</a>
          <a class="roundedsize" onclick="choosemychar(1, 1, 0)">40 см</a>
          <div class="charcontainer"><span class="charsnames">Опис товару</span><div class="charcontent">Description</div></div>
        </body></html>
        HTML;
    }
}
