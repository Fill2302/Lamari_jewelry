<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_product_redirect_uses_source_id_and_ignores_stale_slug(): void
    {
        $this->seed();
        $product = Product::firstOrFail();
        $product->update(['legacy_source_id' => 458]);

        $this->get('/shop/tov/458/old-product-name')
            ->assertStatus(301)
            ->assertRedirect('/products/'.$product->slug);
    }

    public function test_unknown_legacy_product_returns_not_found_instead_of_guessing(): void
    {
        $this->seed();

        $this->get('/shop/tov/999999/missing')->assertNotFound();
    }

    public function test_legacy_parent_and_subcategory_redirects_are_exact(): void
    {
        $this->get('/shop/cat/6/kolie')
            ->assertStatus(301)
            ->assertRedirect('/categories/necklaces');
        $this->get('/shop/cat/6/kolie?cat=7')
            ->assertStatus(301)
            ->assertRedirect('/categories/necklaces-pearls');
        $this->get('/shop/cat/51/chokeri')
            ->assertStatus(301)
            ->assertRedirect('/categories/summer-chokers');
    }

    public function test_unknown_legacy_category_returns_not_found(): void
    {
        $this->get('/shop/cat/42/vesnyana-kolekciya')->assertNotFound();
    }

    public function test_legacy_catalog_sale_and_information_pages_redirect(): void
    {
        $this->get('/shop/main/?page=4&param=popular')
            ->assertStatus(301)
            ->assertRedirect('/catalog');
        $this->get('/shop/sales/?cat=29')
            ->assertStatus(301)
            ->assertRedirect('/categories/sale');
        $this->get('/dostavka-i-oplata')
            ->assertStatus(301)
            ->assertRedirect('/information/delivery');
        $this->get('/povernennya-ta-obmіn')
            ->assertStatus(301)
            ->assertRedirect('/information/returns');
    }
}
