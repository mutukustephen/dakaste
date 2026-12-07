<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$apply = in_array('--apply', $argv, true);
$unknownArguments = array_diff(array_slice($argv, 1), ['--apply', '--dry-run']);
if ($unknownArguments !== [] || (in_array('--apply', $argv, true) && in_array('--dry-run', $argv, true))) {
    fwrite(STDERR, "Usage: php database/import_dataset_parts.php [--dry-run|--apply]\n");
    exit(2);
}

require_once __DIR__ . '/../backend/php/db.php';

function titleForDatasetPart(string $slug): string
{
    $words = explode('_', $slug);
    $words = array_map(static fn(string $word): string => ucfirst($word), $words);
    $title = implode(' ', $words);

    return str_replace(
        ['Obd2', 'Abs', 'Ecu', 'Tcu', 'Pcv', 'Cv', 'Ac ', 'Evap'],
        ['OBD-II', 'ABS', 'ECU', 'TCU', 'PCV', 'CV', 'A/C ', 'EVAP'],
        $title
    );
}

function categoryForDatasetPart(int $number): string
{
    return match (true) {
        $number <= 50 => 'Engine Parts',
        $number <= 85 => 'Cooling',
        $number <= 120 => 'Engine Parts',
        $number <= 170 => 'Electrical',
        $number <= 210 => 'Brakes',
        $number <= 260 => 'Suspension',
        $number <= 305 => 'Transmission',
        $number <= 330 => 'Exhaust',
        $number <= 380 => 'Body Parts',
        $number <= 416 => 'Interior',
        $number <= 445 => 'Air Conditioning',
        $number <= 458 => 'Filters',
        $number <= 475 => 'Lubricants',
        $number <= 489 => 'Tyres & Wheels',
        default => 'Tools',
    };
}

$projectRoot = dirname(__DIR__);
$partsRoot = $projectRoot . '/frontend/images/auto_parts_dataset/all_parts';
$db = getDB();
$existingProducts = $db->query('SELECT sku, name, image_url FROM products')->fetchAll();
$existingSkus = [];
$representedFolders = [];

foreach ($existingProducts as $product) {
    $existingSkus[strtoupper($product['sku'])] = true;
    if (preg_match('~/all_parts/([^/]+)/[^/]+$~', $product['image_url'], $matches) === 1) {
        $representedFolders[$matches[1]] = true;
    }
}

$partFolders = glob($partsRoot . '/*', GLOB_ONLYDIR) ?: [];
sort($partFolders, SORT_STRING);
$imports = [];

foreach ($partFolders as $directory) {
    $folder = basename($directory);
    if (preg_match('/^(\d{3})_(.+)$/', $folder, $matches) !== 1) {
        throw new RuntimeException("Unexpected dataset part folder name: {$folder}");
    }
    if (isset($representedFolders[$folder])) {
        continue;
    }

    $photos = array_values(array_filter(
        glob($directory . '/*') ?: [],
        static fn(string $path): bool => is_file($path)
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
    ));
    sort($photos, SORT_STRING);
    if ($photos === []) {
        continue;
    }

    $number = (int)$matches[1];
    $slug = $matches[2];
    $name = titleForDatasetPart($slug);
    $sku = sprintf('DS-%03d-%s', $number, strtoupper(str_replace('_', '-', $slug)));
    if (isset($existingSkus[$sku])) {
        throw new RuntimeException("Generated SKU already exists: {$sku}");
    }

    $imports[] = [
        'sku' => $sku,
        'name' => $name,
        'description' => "Representative photo for the {$name} part type. Exact brand, model, fitment, specifications, pricing, and stock must be verified by the owner before sale.",
        'category' => categoryForDatasetPart($number),
        'image_url' => str_replace($projectRoot . '/', '', $photos[0]),
    ];
}

if (!$apply) {
    $counts = [];
    foreach ($imports as $product) {
        $counts[$product['category']] = ($counts[$product['category']] ?? 0) + 1;
    }
    printf(
        "%d new draft listings will be imported; %d current listings already represent a dataset folder.\n",
        count($imports),
        count($representedFolders)
    );
    foreach ($counts as $category => $count) {
        printf("%s: %d\n", $category, $count);
    }
    foreach (array_slice($imports, 0, 12) as $product) {
        printf("%s\t%s\t%s\n", $product['sku'], $product['name'], $product['image_url']);
    }
    fwrite(STDERR, "All imported listings will be inactive with zero price and stock; run with --apply to import.\n");
    exit(0);
}

$insert = $db->prepare(
    'INSERT INTO products
       (sku, name, description, category, vehicle_types, compatible_makes, compatible_models,
        compatible_engines, compatible_years, price_retail, price_wholesale, stock_qty, image_url, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, 0)'
);

$db->beginTransaction();
try {
    foreach ($imports as $product) {
        $insert->execute([
            $product['sku'],
            $product['name'],
            $product['description'],
            $product['category'],
            '',
            '',
            '',
            '',
            '',
            $product['image_url'],
        ]);
    }

    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}

printf("Imported %d inactive draft products from the local part-photo dataset.\n", count($imports));
