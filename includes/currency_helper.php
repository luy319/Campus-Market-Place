<?php
$CM_CURRENCIES = [
    'GHS' => ['symbol' => 'GHS ', 'rate' => 1.0000,   'name' => 'Ghanaian Cedi'],
    'USD' => ['symbol' => '$',    'rate' => 0.0850,   'name' => 'US Dollar'],
    'ZAR' => ['symbol' => 'R ',   'rate' => 1.4803,   'name' => 'South African Rand'],
    'NGN' => ['symbol' => '₦',    'rate' => 115.0385, 'name' => 'Nigerian Naira'],
    'KES' => ['symbol' => 'KSh ', 'rate' => 11.0395,  'name' => 'Kenyan Shilling'],
];

if (!empty($_GET['currency']) && isset($CM_CURRENCIES[$_GET['currency']])) {
    $_SESSION['currency'] = $_GET['currency'];
}

function getActiveCurrencyCode(): string {
    return $_SESSION['currency'] ?? 'GHS';
}

function formatMoney(float $ghsAmount): string {
    global $CM_CURRENCIES;
    $code = getActiveCurrencyCode();
    $curr = $CM_CURRENCIES[$code] ?? $CM_CURRENCIES['GHS'];
    return $curr['symbol'] . number_format($ghsAmount * $curr['rate'], 2);
}