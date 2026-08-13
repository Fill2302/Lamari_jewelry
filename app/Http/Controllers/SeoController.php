<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([$this->url(route('home')), $this->url(route('catalog'))]);

        Category::query()->where('is_active', true)->orderBy('id')->get()->each(
            fn (Category $category) => $urls->push($this->url(route('categories.show', $category), $category->updated_at?->toAtomString()))
        );
        Product::query()->where('is_active', true)
            ->whereHas('variants', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')->get()->each(
                fn (Product $product) => $urls->push($this->url(route('products.show', $product), $product->updated_at?->toAtomString()))
            );
        foreach (['about', 'care', 'delivery', 'returns', 'contacts', 'cooperation', 'offer', 'privacy'] as $slug) {
            $urls->push($this->url(route('information.show', ['slug' => $slug])));
        }

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls->implode('').'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        if (config('app.staging_protected')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
        }

        return response("User-agent: *\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\nDisallow: /orders/\nDisallow: /payments/\nDisallow: /internal/\nDisallow: /virtual-try-ons/\nDisallow: /api/\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain']);
    }

    private function url(string $location, ?string $lastModified = null): string
    {
        return '<url><loc>'.e($location).'</loc>'.($lastModified ? '<lastmod>'.$lastModified.'</lastmod>' : '').'</url>';
    }
}
