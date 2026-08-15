<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

class CartService
{
    public function __construct(private Session $session) {}

    public function add(ProductVariant $v, int $q, ?string $letter = null): void
    {
        $c = $this->session->get('cart', []);
        $current = $c[$v->id]['quantity'] ?? 0;
        $c[$v->id] = ['quantity' => min($current + $q, $v->available_stock), 'letter' => $letter ?: ($c[$v->id]['letter'] ?? null)];
        $this->session->put('cart', $c);
    }

    public function addBundle(ProductVariant $primary, Collection $related, int $percentage): void
    {
        $variantIds = collect([$primary->id])->merge($related->pluck('id'))->map(fn ($id): int => (int) $id)->all();
        foreach ($variantIds as $variantId) {
            $variant = $variantId === $primary->id ? $primary : $related->firstWhere('id', $variantId);
            $this->add($variant, 1);
        }

        $bundles = $this->session->get('cart_bundles', []);
        $bundles[] = ['variant_ids' => $variantIds, 'percentage' => min(100, max(0, $percentage))];
        $this->session->put('cart_bundles', $bundles);
    }

    public function addCartAddon(ProductVariant $variant, int $sourceProductId, int $percentage): void
    {
        $this->add($variant, 1);

        $addons = $this->session->get('cart_addons', []);
        $addons[$variant->id] = ['source_product_id' => $sourceProductId, 'percentage' => min(100, max(0, $percentage))];
        $this->session->put('cart_addons', $addons);
    }

    public function remove(int $id): void
    {
        $c = $this->session->get('cart', []);
        unset($c[$id]);
        $this->session->put('cart', $c);

        $removedProductId = ProductVariant::query()->whereKey($id)->value('product_id');
        $sourceStillInCart = ProductVariant::query()
            ->where('product_id', $removedProductId)
            ->whereIn('id', array_map('intval', array_keys($c)))
            ->exists();
        $addons = collect($this->session->get('cart_addons', []))
            ->reject(fn (array $addon, int|string $variantId): bool => (int) $variantId === $id
                || (! $sourceStillInCart && (int) ($addon['source_product_id'] ?? 0) === (int) $removedProductId)
            )->all();
        $this->session->put('cart_addons', $addons);
    }

    public function update(ProductVariant $variant, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($variant->id);

            return;
        }

        $cart = $this->session->get('cart', []);
        $cart[$variant->id] = [
            'quantity' => min($quantity, $variant->available_stock),
            'letter' => $cart[$variant->id]['letter'] ?? null,
        ];
        $this->session->put('cart', $cart);
    }

    public function changeVariant(ProductVariant $from, ProductVariant $to): void
    {
        $cart = $this->session->get('cart', []);
        $quantity = $cart[$from->id]['quantity'] ?? 0;
        $letter = $cart[$from->id]['letter'] ?? null;

        if ($quantity < 1 || $from->product_id !== $to->product_id || ! $to->is_active) {
            return;
        }

        unset($cart[$from->id]);
        $quantity += $cart[$to->id]['quantity'] ?? 0;
        $cart[$to->id] = ['quantity' => min($quantity, $to->available_stock), 'letter' => $letter];
        $this->session->put('cart', $cart);
    }

    public function items(): array
    {
        $c = $this->session->get('cart', []);
        $variants = ProductVariant::with('product.media', 'product.variants')->whereIn('id', array_keys($c))->get();
        $percentages = app(DiscountService::class)->percentagesForCart(
            $variants,
            collect($c)->mapWithKeys(fn (array $item, int|string $id): array => [(int) $id => (int) $item['quantity']])->all(),
        );
        foreach ($this->session->get('cart_bundles', []) as $bundle) {
            $valid = collect($bundle['variant_ids'] ?? [])->every(fn ($id): bool => isset($c[$id]) && $c[$id]['quantity'] > 0);
            if (! $valid) {
                continue;
            }
            foreach ($bundle['variant_ids'] as $variantId) {
                $percentages[$variantId][0] = max($percentages[$variantId][0] ?? 0, (int) $bundle['percentage']);
            }
        }
        $cartProductIds = $variants->pluck('product_id')->map(fn ($id): int => (int) $id);
        foreach ($this->session->get('cart_addons', []) as $variantId => $addon) {
            if (! isset($c[$variantId]) || ! $cartProductIds->contains((int) ($addon['source_product_id'] ?? 0))) {
                continue;
            }
            $percentages[$variantId][0] = max(
                $percentages[$variantId][0] ?? 0,
                min(100, max(0, (int) ($addon['percentage'] ?? 0))),
            );
        }

        return $variants->map(function ($variant) use ($c, $percentages) {
            $quantity = $c[$variant->id]['quantity'];
            $originalTotal = $variant->original_price_amount * $quantity;
            $unitPercentages = $percentages[$variant->id] ?? array_fill(0, $quantity, 0);
            $total = collect($unitPercentages)->sum(
                fn (int $percentage): int => (int) round($variant->original_price_amount * (100 - $percentage) / 100),
            );

            return [
                'variant' => $variant,
                'quantity' => $quantity,
                'letter' => $c[$variant->id]['letter'] ?? null,
                'original_total' => $originalTotal,
                'discount_total' => $originalTotal - $total,
                'total' => $total,
                'discount_percentage' => count(array_unique($unitPercentages)) === 1 ? ($unitPercentages[0] ?? 0) : null,
            ];
        })->all();
    }

    public function clear(): void
    {
        $this->session->forget('cart');
        $this->session->forget('cart_bundles');
        $this->session->forget('cart_addons');
    }
}
