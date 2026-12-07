<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$arguments = array_slice($argv, 1);
if (count($arguments) > 1 || ($arguments !== [] && !in_array($arguments[0], ['--apply', '--dry-run'], true))) {
    fwrite(STDERR, "Usage: php database/estimate_activate_dataset_parts.php [--dry-run|--apply]\n");
    exit(2);
}
$apply = $arguments === ['--apply'];
require_once __DIR__ . '/../backend/php/db.php';

$db = getDB();
$baselineRows = $db->query(
    'SELECT category, AVG(price_retail) AS average_retail, AVG(price_wholesale) AS average_wholesale
     FROM products
     WHERE is_active = 1
     GROUP BY category'
)->fetchAll();
$baselines = [];
foreach ($baselineRows as $row) {
    $baselines[$row['category']] = [
        'retail' => (float)$row['average_retail'],
        'wholesale' => (float)$row['average_wholesale'],
    ];
}

$categoryEstimates = [
    'Transmission' => [8000, 6800],
    'Exhaust' => [7000, 6000],
    'Interior' => [2500, 2100],
    'Air Conditioning' => [8500, 7200],
    'Tyres & Wheels' => [4500, 3800],
];
$partPriceEstimates = [
    'Engine Block' => [120000, 102000],
    'Cylinder Head' => [65000, 55250],
    'Crankshaft' => [30000, 25500],
    'Camshaft' => [15000, 12750],
    'Flywheel' => [18000, 15300],
    'Fuel Pump Assembly' => [10000, 8500],
    'Diesel Injection Pump' => [40000, 34000],
    'Brake Caliper' => [10000, 8500],
    'Brake Booster' => [12000, 10200],
    'ABS Pump' => [30000, 25500],
    'Power Steering Pump' => [18000, 15300],
    'Power Steering Rack' => [18000, 15300],
    'Clutch Plate' => [8000, 6800],
    'Clutch Pressure Plate' => [11000, 9350],
    'Flywheel Clutch Kit' => [25000, 21250],
    'Dual Mass Flywheel' => [50000, 42500],
    'Gearbox' => [100000, 85000],
    'Differential' => [70000, 59500],
    'Axle Shaft' => [20000, 17000],
    'Diesel Particulate Filter' => [35000, 29750],
    'Turbocharger' => [70000, 59500],
    'Front Door' => [25000, 21250],
    'Rear Door' => [25000, 21250],
    'A/C Compressor' => [35000, 29750],
    'Wheel Hub' => [12000, 10200],
    'Steel Wheel Rim' => [9000, 7650],
    'Tyre Pressure Sensor' => [7000, 5950],
];
$limitedStockNames = array_fill_keys([
    'Engine Block',
    'Cylinder Head',
    'Crankshaft',
    'Diesel Injection Pump',
    'ABS Pump',
    'Power Steering Rack',
    'Flywheel Clutch Kit',
    'Dual Mass Flywheel',
    'Gearbox',
    'Differential',
    'Diesel Particulate Filter',
    'Turbocharger',
    'Front Door',
    'Rear Door',
    'A/C Compressor',
], true);
$stockEstimate = 5;
$drafts = $db->query(
    "SELECT product_id, sku, name, category, price_retail, price_wholesale, stock_qty
     FROM products
     WHERE sku LIKE 'DS-%' AND is_active = 0
     ORDER BY sku"
)->fetchAll();

if ($drafts === []) {
    echo "No inactive dataset draft products found; nothing to change.\n";
    exit(0);
}
if (count($drafts) !== 416) {
    throw new RuntimeException(sprintf('Expected 416 inactive dataset drafts; found %d. No products changed.', count($drafts)));
}

$plans = [];
foreach ($drafts as $draft) {
    if ((float)$draft['price_retail'] !== 0.0
        || (float)$draft['price_wholesale'] !== 0.0
        || (int)$draft['stock_qty'] !== 0) {
        throw new RuntimeException("Draft {$draft['sku']} already has price or stock data; no products changed.");
    }

    if (isset($partPriceEstimates[$draft['name']])) {
        [$retail, $wholesale] = $partPriceEstimates[$draft['name']];
        $estimateBasis = 'part-specific estimate';
    } elseif (isset($categoryEstimates[$draft['category']])) {
        [$retail, $wholesale] = $categoryEstimates[$draft['category']];
        $estimateBasis = 'category estimate';
    } else {
        if (!isset($baselines[$draft['category']])) {
            throw new RuntimeException("No active catalog pricing baseline for category {$draft['category']}.");
        }
        $retail = (int)(round($baselines[$draft['category']]['retail'] / 100) * 100);
        $wholesale = (int)(round($baselines[$draft['category']]['wholesale'] / 100) * 100);
        $estimateBasis = 'active catalog average';
    }
    if ($retail <= 0 || $wholesale <= 0 || $wholesale >= $retail) {
        throw new RuntimeException("Invalid estimated prices for category {$draft['category']}.");
    }

    $plans[] = [
        'product_id' => (int)$draft['product_id'],
        'sku' => $draft['sku'],
        'name' => $draft['name'],
        'category' => $draft['category'],
        'estimate_basis' => $estimateBasis,
        'retail' => $retail,
        'wholesale' => $wholesale,
        'stock' => isset($limitedStockNames[$draft['name']]) ? 1 : $stockEstimate,
    ];
}

$description = 'ESTIMATE ONLY: Retail and wholesale prices are based on current active catalog category averages and part-type estimates. Stock quantities are placeholders, not confirmed physical inventory. Confirm current price, availability, exact specifications, and vehicle compatibility with the owner before ordering.';
$categoryCounts = [];
$categoryExamples = [];
foreach ($plans as $plan) {
    $categoryCounts[$plan['category']] = ($categoryCounts[$plan['category']] ?? 0) + 1;
    $categoryExamples[$plan['category']] ??= $plan;
}

printf(
    "%d inactive dataset listings will be activated with estimated prices and placeholder stock quantities of 1-5 units.\n",
    count($plans)
);
foreach ($categoryCounts as $category => $count) {
    $example = $categoryExamples[$category];
    printf(
        "%s: %d listings, example KES %d retail / KES %d wholesale (%s)\n",
        $category,
        $count,
        $example['retail'],
        $example['wholesale'],
        $example['estimate_basis']
    );
}
foreach (array_slice($plans, 0, 12) as $plan) {
    printf(
        "%s\t%s\tKES %d / KES %d\tstock %d\n",
        $plan['sku'],
        $plan['name'],
        $plan['retail'],
        $plan['wholesale'],
        $plan['stock']
    );
}

if (!$apply) {
    fwrite(STDERR, "Dry run only. Run with --apply to update the database.\n");
    exit(0);
}

$update = $db->prepare(
    "UPDATE products
     SET price_retail = ?, price_wholesale = ?, stock_qty = ?, is_active = 1, description = ?
     WHERE product_id = ? AND sku LIKE 'DS-%' AND is_active = 0
       AND price_retail = 0 AND price_wholesale = 0 AND stock_qty = 0"
);

$db->beginTransaction();
try {
    foreach ($plans as $plan) {
        $update->execute([
            $plan['retail'],
            $plan['wholesale'],
            $plan['stock'],
            $description,
            $plan['product_id'],
        ]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException("Could not safely update draft {$plan['sku']}.");
        }
    }
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}

printf("Activated %d estimated dataset listings.\n", count($plans));
