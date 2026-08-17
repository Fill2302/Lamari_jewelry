<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function show(CartService $cart): Response
    {
        $items = $cart->items();

        return Inertia::render('Cart', ['items' => $items, 'total' => collect($items)->sum('total')]);
    }

    public function add(Request $r, ProductVariant $variant, CartService $cart): RedirectResponse
    {
        $data = $r->validate([
            'quantity' => 'required|integer|min:1|max:10',
            'letter' => ['nullable', 'string', 'max:2', 'regex:/^\p{L}$/u'],
        ]);
        $letters = $variant->product->variants
            ->pluck('name')->map(fn ($name): string => trim((string) $name))
            ->filter(fn (string $name): bool => preg_match('/^\p{L}$/u', $name) === 1)
            ->values();
        if ($letters->isNotEmpty()) {
            abort_unless($letters->contains($data['letter'] ?? null), 422, 'Оберіть літеру перед додаванням у кошик.');
        }
        $cart->add($variant, $data['quantity'], $data['letter'] ?? null);

        return back()->with(['success' => 'Прикрасу додано до кошика.', 'cartOpen' => true]);
    }

    public function addBundle(Request $request, ProductVariant $variant, CartService $cart): RedirectResponse
    {
        $data = $request->validate([
            'related_variant_ids' => 'required|array|min:1',
            'related_variant_ids.*' => 'integer|distinct|exists:product_variants,id',
        ]);
        $relatedVariants = ProductVariant::query()->with('product')->whereIn('id', $data['related_variant_ids'])->get();
        $allowedProductIds = $variant->product->bundleProducts()->pluck('products.id');

        abort_unless(
            $relatedVariants->count() === count($data['related_variant_ids'])
            && $relatedVariants->every(fn (ProductVariant $item): bool => $allowedProductIds->contains($item->product_id)),
            422,
            'Склад комплекту не відповідає налаштуванням товару.'
        );

        $cart->addBundle($variant, $relatedVariants, (int) $variant->product->bundle_discount_percentage);

        return back()->with(['success' => 'Комплект додано до кошика.', 'cartOpen' => true]);
    }

    public function addCartAddon(Request $request, ProductVariant $variant, CartService $cart): RedirectResponse
    {
        $data = $request->validate(['source_product_id' => 'required|integer|exists:products,id']);
        $source = Product::query()->findOrFail($data['source_product_id']);
        $cartVariantIds = array_map('intval', array_keys($request->session()->get('cart', [])));
        $sourceIsInCart = ProductVariant::query()->where('product_id', $source->id)->whereIn('id', $cartVariantIds)->exists();

        abort_unless(
            $sourceIsInCart && $source->cartAddonProducts()->whereKey($variant->product_id)->exists(),
            422,
            'Товар не належить до налаштованого блоку «Доповнити».'
        );

        $cart->addCartAddon($variant, $source->id, (int) $source->cart_addon_discount_percentage);

        return back()->with(['success' => 'Прикрасу зі знижкою додано до кошика.', 'cartOpen' => true]);
    }

    public function update(Request $request, ProductVariant $variant, CartService $cart): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:0|max:10',
            'cart_open' => 'sometimes|boolean',
        ]);
        $cart->update($variant, $data['quantity']);

        if ($request->boolean('_cart_preview')) {
            return $this->cartJson($cart);
        }

        if (array_key_exists('cart_open', $request->all()) && in_array($request->input('cart_open'), [false, 0, '0', 'false'], true)) {
            $request->session()->put('cartOpen', false);

            return back();
        }

        return back()->with('cartOpen', true);
    }

    public function changeVariant(Request $request, ProductVariant $variant, CartService $cart): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['variant_id' => 'required|integer|exists:product_variants,id']);
        $replacement = ProductVariant::findOrFail($data['variant_id']);
        $cart->changeVariant($variant, $replacement);

        if ($request->boolean('_cart_preview')) {
            return $this->cartJson($cart);
        }

        return back();
    }

    public function remove(ProductVariant $variant, CartService $cart): RedirectResponse
    {
        $cart->remove($variant->id);

        return back();
    }

    private function cartJson(CartService $cart): JsonResponse
    {
        $items = $cart->items();

        return response()->json([
            'items' => $items,
            'subtotal' => collect($items)->sum('total'),
            'count' => collect($items)->sum('quantity'),
        ]);
    }
}
