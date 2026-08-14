# Lamari legacy redirect preview

## Request

- Owner: Філіп Сокольський
- Requested: 2026-08-14 14:29 UTC
- Original request: «Ну добра, давай пачынай.» (start preparing the old-to-new 301 redirect map)
- Stage: isolated preview → `test.lamari.jewelry`
- Base commit: `3634ba59f5522d73fa9f47bb58f368facfeee982` (approved Google/SEO prelaunch)

## Sources

- Search Console performance export dated 2026-08-13: 1,000 URLs from the last three months.
- Read-only snapshot of the `test.lamari.jewelry` catalog: 592 products and 51 categories.
- Public legacy storefront category navigation, used to verify old category/subcategory IDs and names.

## Preview behavior

- `/shop/tov/{legacyId}/{any-old-slug}` resolves the product by `legacy_source_id` and returns a permanent 301 to `/products/{current-slug}`.
- `/shop/cat/{legacyCategoryId}/{old-slug}` resolves the approved category mapping; the old `?cat=` subcategory ID takes precedence.
- Old catalog, sale, cart and information paths permanently redirect to their current equivalents and drop obsolete pagination/filter parameters.
- The 17 formerly ambiguous cases use the broader category/catalog fallbacks approved by the owner on 2026-08-14.
- Any other unknown product/category still returns 404 instead of being guessed.

## Audit result

- 999 of 1,000 Search Console rows have an approved redirect target.
- The unchanged home URL is valid and needs no redirect.
- Redirect coverage: all 2,055 non-home clicks and 104,327 impressions.
- Unresolved rows: zero.
- No self-redirects were found.
- The complete row-by-row evidence is in `docs/seo/legacy-redirect-audit.csv`.

## Approved broader fallbacks

### Products no longer present by legacy ID

`45`, `199`, `200`, `240`, `404`, `522`, `523`, `765`, `853`, `869`, `874`, `875`, `885`, `890`.

The current legacy storefront already shows its 404 page for these IDs. They redirect to the matching top-level category by product type; gift package ID `875` redirects to the catalog. They are not redirected to merely similar products.

### Categories

- Legacy subcategory `cat=10` under `/shop/cat/6/kolie` redirects to `/categories/necklaces`.
- `/shop/cat/42/vesnyana-kolekciya` redirects to `/catalog`.

### Other

- `/shop/choosen` redirects to `/catalog` until a dedicated favorites page exists.

## Verification

- Focused redirect tests: 6 passed, 40 assertions.
- Full application suite after the production client build: 73 passed, 412 assertions.
- Client production build: passed.
- Search Console audit: 1,000 rows; 999 approved redirects, 1 unchanged, 0 unresolved.

## Risk and rollback

- Main risk: assigning an unrelated replacement to a removed product would create a soft-404 signal. Preview deliberately leaves such cases unresolved.
- Rollback: revert the preview commit; no database migration or data mutation is included.
- `test.lamari.jewelry`, production, DNS, Search Console, Merchant Center and ad accounts have not been changed.
