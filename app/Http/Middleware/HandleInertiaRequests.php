<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $cart = app(CartService::class);

        return [
            ...parent::share($request),
            'siteUrl' => rtrim((string) config('app.url'), '/'),
            'cartCount' => collect($request->session()->get('cart', []))->sum('quantity'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'cartOpen' => fn () => (bool) $request->session()->get('cartOpen'),
            ],
            'cartPreview' => function () use ($cart) {
                $items = $cart->items();
                $productIds = collect($items)->pluck('variant.product_id')->unique()->values();
                $recommendations = $productIds->isEmpty()
                    ? collect()
                    : Product::query()
                        ->whereIn('id', $productIds)
                        ->with(['cartAddonProducts' => fn ($query) => $query
                            ->where('products.is_active', true)
                            ->whereHas('variants', fn ($variants) => $variants
                                ->where('is_active', true)
                                ->whereColumn('stock_on_hand', '>', 'stock_reserved'))
                            ->with(['variants', 'media'])])
                        ->get()
                        ->flatMap(fn (Product $source) => $source->cartAddonProducts->map(function (Product $addon) use ($source) {
                            $addon->setAttribute('cart_addon_source_product_id', $source->id);
                            $addon->setAttribute('cart_addon_discount_percentage', (int) $source->cart_addon_discount_percentage);

                            return $addon;
                        }))
                        ->whereNotIn('id', $productIds)
                        ->unique('id')
                        ->take(8)
                        ->values();

                return [
                    'items' => $items,
                    'subtotal' => collect($items)->sum('total'),
                    'recommendations' => $recommendations,
                ];
            },
            'catalogMenu' => fn () => Category::whereNull('parent_id')->where('is_active', true)
                ->with(['children' => fn ($query) => $query->where('is_active', true)])
                ->get(['id', 'parent_id', 'name', 'slug']),
        ];
    }
}
