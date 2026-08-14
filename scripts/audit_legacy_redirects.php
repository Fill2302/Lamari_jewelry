<?php

declare(strict_types=1);

if ($argc !== 4) {
    fwrite(STDERR, "Usage: php scripts/audit_legacy_redirects.php <pages.csv> <database.sqlite> <output.csv>\n");
    exit(2);
}

[$script, $pagesFile, $databaseFile, $outputFile] = $argv;
$config = require dirname(__DIR__).'/config/legacy_redirects.php';
$db = new PDO('sqlite:'.$databaseFile, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$products = [];
foreach ($db->query('select legacy_source_id, slug, is_active from products where legacy_source_id is not null') as $row) {
    $products[(int) $row['legacy_source_id']] = [
        'slug' => $row['slug'],
        'active' => (bool) $row['is_active'],
    ];
}

$categorySlugs = [];
foreach ($db->query('select slug from categories where is_active = 1') as $row) {
    $categorySlugs[$row['slug']] = true;
}

$input = fopen($pagesFile, 'rb');
$output = fopen($outputFile, 'wb');
if ($input === false || $output === false) {
    throw new RuntimeException('Unable to open an input or output file.');
}

$header = fgetcsv($input);
if (($header[0] ?? null) !== 'Найпопулярніші сторінки') {
    throw new RuntimeException('The input is not the Search Console pages export.');
}

fputcsv($output, ['source_url', 'target_path', 'type', 'confidence', 'clicks', 'impressions', 'notes']);
$summary = ['exact' => 0, 'no_redirect' => 0, 'unresolved' => 0];

while (($row = fgetcsv($input)) !== false) {
    [$sourceUrl, $clicks, $impressions] = $row;
    $path = parse_url($sourceUrl, PHP_URL_PATH) ?: '/';
    $path = $path === '/' ? '/' : rtrim($path, '/');
    parse_str((string) parse_url($sourceUrl, PHP_URL_QUERY), $query);
    $target = '';
    $type = '';
    $confidence = 'exact';
    $notes = '';

    if ($path === '/') {
        $type = 'unchanged_home';
        $confidence = 'no_redirect';
        $notes = 'The canonical home path does not change.';
    } elseif (preg_match('#^/shop/tov/(\d+)(?:/.*)?$#u', $path, $match)) {
        $legacyId = (int) $match[1];
        $type = 'product_id';
        if (isset($products[$legacyId])) {
            $target = '/products/'.$products[$legacyId]['slug'];
            $notes = $products[$legacyId]['active']
                ? 'Matched by legacy_source_id.'
                : 'Matched by legacy_source_id; target product is currently inactive.';
        } elseif (isset($config['products'][$legacyId])) {
            $target = $config['products'][$legacyId];
            $notes = 'Removed product; approved fallback to its closest useful category.';
        } else {
            $confidence = 'unresolved';
            $notes = "No product with legacy_source_id {$legacyId}.";
        }
    } elseif (preg_match('#^/shop/cat/(\d+)(?:/.*)?$#u', $path, $match)) {
        $pathId = (int) $match[1];
        $requestedId = isset($query['cat']) && ctype_digit((string) $query['cat'])
            ? (int) $query['cat']
            : $pathId;
        $type = 'category_id';
        $slug = $config['categories'][$requestedId] ?? null;
        if (isset($config['category_targets'][$requestedId])) {
            $target = $config['category_targets'][$requestedId];
            $notes = "Retired category ID {$requestedId}; approved broader fallback.";
        } elseif (is_string($slug) && isset($categorySlugs[$slug])) {
            $target = '/categories/'.$slug;
            $notes = isset($query['cat'])
                ? "Matched legacy subcategory cat={$requestedId}."
                : "Matched legacy category ID {$requestedId}.";
        } else {
            $confidence = 'unresolved';
            $notes = "No approved category mapping for legacy ID {$requestedId}.";
        }
    } elseif (isset($config['pages'][$path])) {
        $type = 'static_page';
        $target = $config['pages'][$path];
        $notes = 'Matched by exact legacy path; obsolete query parameters are dropped.';
    } else {
        $type = 'other';
        $confidence = 'unresolved';
        $notes = 'No approved equivalent yet.';
    }

    $summary[$confidence === 'exact' ? 'exact' : $confidence]++;
    fputcsv($output, [$sourceUrl, $target, $type, $confidence, $clicks, $impressions, $notes]);
}

fclose($input);
fclose($output);
fwrite(STDOUT, json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).PHP_EOL);
