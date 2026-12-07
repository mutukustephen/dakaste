<?php

function getProductFlags(array $product, bool $isB2B = false): array
{
    $description = (string)($product['description'] ?? '');
    $hasApprovedRetailPrice = preg_match('/\bretail price confirmed from owner-provided catalogue\b/i', $description) === 1;
    $wholesaleNeedsConfirmation = preg_match('/\bwholesale pricing requires separate confirmation\b/i', $description) === 1;
    $legacyPriceEstimate = !empty($product['is_estimate'])
        || preg_match('/\bestimate\s+only\b/i', $description) === 1
        || preg_match('/\b(?:estimated?|indicative|approximate)\s+(?:retail\s+)?prices?\b|\bprices?\s+(?:are|is|may be)\s+(?:estimated?|approximate|indicative)\b|\bprice\s+(?:to|for)\s+confirmation\b/i', $description) === 1;
    $retailPriceIsEstimate = $hasApprovedRetailPrice ? false : $legacyPriceEstimate;
    $wholesalePriceIsEstimate = $hasApprovedRetailPrice
        ? $wholesaleNeedsConfirmation
        : $legacyPriceEstimate;
    $stockIsEstimate = !empty($product['stock_is_estimate'])
        || preg_match('/\bplaceholder(?:\s+\w+){0,3}\s+stock\b|\bstock(?:\s+\w+){0,3}\s+placeholder\b|\bstock\s+quantities?\s+(?:are\s+)?placeholders?\b|\bplaceholder\s+quantities?\b|\b(?:estimated?|indicative)\s+stock\b/i', $description) === 1;
    $stockQty = filter_var($product['stock_qty'] ?? 0, FILTER_VALIDATE_INT);
    $isEstimate = $isB2B ? $wholesalePriceIsEstimate : $retailPriceIsEstimate;

    return [
        'is_estimate' => (bool)$isEstimate,
        'retail_price_is_estimate' => (bool)$retailPriceIsEstimate,
        'wholesale_price_is_estimate' => (bool)$wholesalePriceIsEstimate,
        'stock_is_estimate' => (bool)$stockIsEstimate,
        'purchase_available' => !$isEstimate && !$stockIsEstimate && $stockQty !== false && $stockQty > 0,
    ];
}
