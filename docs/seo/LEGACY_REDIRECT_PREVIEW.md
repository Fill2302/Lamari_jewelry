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
- Unknown products/categories return 404 in preview instead of being guessed.

## Audit result

- 973 of 1,000 Search Console rows have an exact redirect target.
- The unchanged home URL is valid and needs no redirect.
- 26 rows remain unresolved. They represent only 17 unique decisions: 14 removed product IDs, two legacy category cases, and the old favorites page.
- Exact redirect coverage: 2,052 of 2,055 non-home clicks and 104,005 impressions.
- Unresolved coverage: 3 clicks and 322 impressions.
- No self-redirects were found.
- The complete row-by-row evidence is in `docs/seo/legacy-redirect-audit.csv`.

## Unresolved unique cases

### Products no longer present by legacy ID

`45`, `199`, `200`, `240`, `404`, `522`, `523`, `765`, `853`, `869`, `874`, `875`, `885`, `890`.

The current legacy storefront already shows its 404 page for these IDs. No replacement is assigned automatically because similar names are not proof that products are identical.

### Categories

- Legacy subcategory `cat=10` under `/shop/cat/6/kolie` has no verified current equivalent.
- `/shop/cat/42/vesnyana-kolekciya` is an expired spring collection with no current category.

### Other

- `/shop/choosen` has no working `/favorites` destination in the approved Google/SEO prelaunch base.

## Verification

- Focused redirect tests: 5 passed, 26 assertions.
- Full application suite after the production client build: 73 passed, 412 assertions.
- Client production build: passed.
- Search Console audit: 1,000 rows; 973 exact, 1 unchanged, 26 unresolved.

## Risk and rollback

- Main risk: assigning an unrelated replacement to a removed product would create a soft-404 signal. Preview deliberately leaves such cases unresolved.
- Rollback: revert the preview commit; no database migration or data mutation is included.
- `test.lamari.jewelry`, production, DNS, Search Console, Merchant Center and ad accounts have not been changed.
