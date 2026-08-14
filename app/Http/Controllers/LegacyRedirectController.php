<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegacyRedirectController extends Controller
{
    public function product(int $legacyId): RedirectResponse
    {
        $product = Product::query()
            ->where('legacy_source_id', $legacyId)
            ->firstOrFail();

        return redirect()->route('products.show', $product, 301);
    }

    public function category(Request $request, int $legacyCategoryId): RedirectResponse
    {
        $requestedId = $request->integer('cat') ?: $legacyCategoryId;
        $slug = config("legacy_redirects.categories.{$requestedId}");

        abort_unless(is_string($slug), 404);

        return redirect()->route('categories.show', ['category' => $slug], 301);
    }

    public function page(Request $request): RedirectResponse
    {
        $target = config('legacy_redirects.pages./'.$request->path());

        abort_unless(is_string($target), 404);

        return redirect($target, 301);
    }
}
