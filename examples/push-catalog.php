<?php

/**
 * Example: push your FULL catalog to ProviderHunter.
 *
 *   export PROVIDERHUNTER_KEY=phk_your_key
 *   php push-catalog.php
 *
 * In production you build $plans from your own billing system / database,
 * then run this on a schedule (cron) or whenever a plan changes.
 */

require __DIR__ . '/../sdk/php/src/ProviderHunterException.php';
require __DIR__ . '/../sdk/php/src/ProviderHunterClient.php';

use ProviderHunter\ProviderHunterClient;
use ProviderHunter\ProviderHunterException;

$apiKey = getenv('PROVIDERHUNTER_KEY') ?: 'phk_your_key_here';
$client = new ProviderHunterClient($apiKey);

// ---- Build this from YOUR data ----
$plans = [
    [
        'id'        => 'vps-1',          // YOUR stable id — keep it constant across pushes
        'name'      => 'VPS Starter',
        'type'      => 'vps',
        'price'     => 4.99,
        'currency'  => 'USD',
        'period'    => 'monthly',
        'cpu'       => 1,
        'ram_mb'    => 2048,
        'disk_gb'   => 40,
        'disk_type' => 'NVMe',
        'url'       => 'https://your-host.com/vps-starter',
        'stock'     => 'in',             // in | limited | out  (or true/false, or a number)
    ],
    [
        'id'      => 'vps-2',
        'name'    => 'VPS Pro',
        'type'    => 'vps',
        'price'   => 8.99,
        'currency'=> 'USD',
        'period'  => 'monthly',
        'cpu'     => 2,
        'ram_mb'  => 4096,
        'disk_gb' => 80,
        'url'     => 'https://your-host.com/vps-pro',
        'stock'   => 'out',
    ],
];

try {
    // full=true: any of your plans NOT in this list gets deactivated on ProviderHunter.
    $res = $client->pushCatalog($plans, true);
    printf("OK — created %d, updated %d, deactivated %d\n",
        $res['created'] ?? 0, $res['updated'] ?? 0, $res['deactivated'] ?? 0);
} catch (ProviderHunterException $e) {
    fwrite(STDERR, 'Failed (' . $e->getCode() . '): ' . $e->getMessage() . "\n");
    exit(1);
}
