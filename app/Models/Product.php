<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    private const CYRILLIC_SKU_CHARACTERS_TO_LATIN = [
        'А' => 'A', 'а' => 'a',
        'В' => 'B', 'в' => 'b',
        'Е' => 'E', 'е' => 'e',
        'І' => 'I', 'і' => 'i',
        'К' => 'K', 'к' => 'k',
        'М' => 'M', 'м' => 'm',
        'Н' => 'H', 'н' => 'h',
        'О' => 'O', 'о' => 'o',
        'Р' => 'P', 'р' => 'p',
        'С' => 'C', 'с' => 'c',
        'Т' => 'T', 'т' => 't',
        'Х' => 'X', 'х' => 'x',
    ];

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(function (Product $product): void {
            if (! $product->category_id || ! \Schema::hasTable('category_product')) {
                return;
            }

            $category = Category::find($product->category_id);
            if (! $category) {
                return;
            }

            $ids = [$category->id];
            while ($category->parent_id) {
                $category = Category::find($category->parent_id);
                if (! $category) {
                    break;
                }
                $ids[] = $category->id;
            }

            $product->categories()->syncWithoutDetaching(array_fill_keys($ids, [
                'position' => $product->category_position ?? 1000,
            ]));
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'published_at' => 'datetime',
            'characteristics' => 'array',
            'catalog_badges' => 'array',
            'size_guide_enabled' => 'boolean',
            'virtual_try_on_enabled' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function scopeWhereVariantSkuContainsInsensitive(Builder $query, string $search): Builder
    {
        $searches = collect([$search, mb_strtolower($search), mb_strtoupper($search)])
            ->flatMap(fn (string $value): array => [
                $value,
                strtr($value, static::CYRILLIC_SKU_CHARACTERS_TO_LATIN),
                strtr($value, array_flip(static::CYRILLIC_SKU_CHARACTERS_TO_LATIN)),
            ])
            ->flatMap(fn (string $value): array => [$value, mb_strtolower($value), mb_strtoupper($value)])
            ->filter(fn (string $value): bool => $value !== '')
            ->unique()
            ->values();

        return $query->whereHas('variants', fn (Builder $variants): Builder => $variants
            ->where(fn (Builder $skuQuery): Builder => $searches->reduce(
                fn (Builder $skuQuery, string $value): Builder => $skuQuery->orWhere('sku', 'like', '%'.$value.'%'),
                $skuQuery,
            )));
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('position');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_relations',
            'product_id',
            'related_product_id'
        )->withPivot(['type', 'position'])->orderByPivot('position');
    }

    public function bundleProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_relations',
            'product_id',
            'related_product_id'
        )->withPivotValue('type', 'cheaper_together')->withPivot('position')->orderByPivot('position');
    }

    public function completeLookProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_relations',
            'product_id',
            'related_product_id'
        )->withPivotValue('type', 'complete_look')->withPivot('position')->orderByPivot('position');
    }

    public function cartAddonProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_relations',
            'product_id',
            'related_product_id'
        )->withPivotValue('type', 'cart_addon')->withPivot('position')->orderByPivot('position');
    }
}
