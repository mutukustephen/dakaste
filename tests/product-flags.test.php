<?php

require_once __DIR__ . '/../backend/php/product_flags.php';

$cases = [
    [
        ['description' => 'ESTIMATE ONLY: Retail prices are based on catalog averages.', 'stock_qty' => 12],
        ['is_estimate' => true, 'retail_price_is_estimate' => true, 'wholesale_price_is_estimate' => true, 'stock_is_estimate' => false, 'purchase_available' => false],
    ],
    [
        ['description' => 'ESTIMATE ONLY: Retail prices are estimated.', 'stock_qty' => 50],
        ['is_estimate' => true, 'retail_price_is_estimate' => true, 'wholesale_price_is_estimate' => true, 'stock_is_estimate' => false, 'purchase_available' => false],
    ],
    [
        ['description' => 'Stock quantities are placeholders, not confirmed physical inventory.', 'stock_qty' => 12],
        ['is_estimate' => false, 'retail_price_is_estimate' => false, 'wholesale_price_is_estimate' => false, 'stock_is_estimate' => true, 'purchase_available' => false],
    ],
    [
        ['description' => 'ESTIMATE ONLY: Prices are estimates. Stock quantities are placeholders.', 'stock_qty' => 12],
        ['is_estimate' => true, 'retail_price_is_estimate' => true, 'wholesale_price_is_estimate' => true, 'stock_is_estimate' => true, 'purchase_available' => false],
    ],
    [
        ['description' => 'Listed price and stock confirmed.', 'stock_qty' => 3],
        ['is_estimate' => false, 'retail_price_is_estimate' => false, 'wholesale_price_is_estimate' => false, 'stock_is_estimate' => false, 'purchase_available' => true],
    ],
    [
        ['description' => 'Listed price confirmed.', 'stock_qty' => 0],
        ['is_estimate' => false, 'retail_price_is_estimate' => false, 'wholesale_price_is_estimate' => false, 'stock_is_estimate' => false, 'purchase_available' => false],
    ],
];

foreach ($cases as [$product, $expected]) {
    if (getProductFlags($product) !== $expected) {
        fwrite(STDERR, "Product flag test failed for: " . json_encode($product) . PHP_EOL);
        exit(1);
    }
}

$approvedRetailPrice = [
    'description' => 'Retail price confirmed from owner-provided catalogue. Wholesale pricing requires separate confirmation.',
    'stock_qty' => 50,
];
$expectedRetail = [
    'is_estimate' => false,
    'retail_price_is_estimate' => false,
    'wholesale_price_is_estimate' => true,
    'stock_is_estimate' => false,
    'purchase_available' => true,
];
$expectedWholesale = [
    'is_estimate' => true,
    'retail_price_is_estimate' => false,
    'wholesale_price_is_estimate' => true,
    'stock_is_estimate' => false,
    'purchase_available' => false,
];
if (getProductFlags($approvedRetailPrice) !== $expectedRetail
    || getProductFlags($approvedRetailPrice, true) !== $expectedWholesale) {
    fwrite(STDERR, "Product flag test failed for scoped retail/wholesale approval." . PHP_EOL);
    exit(1);
}

echo "Product flags: 7 cases passed." . PHP_EOL;
