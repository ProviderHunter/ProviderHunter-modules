<?php

/**
 * Example: update ONLY stock (fast — call it as often as you like, e.g. every minute).
 *
 *   export PROVIDERHUNTER_KEY=phk_your_key
 *   php push-stock.php
 *
 * This never touches prices or specs and never deactivates anything.
 */

require __DIR__ . '/../sdk/php/src/ProviderHunterException.php';
require __DIR__ . '/../sdk/php/src/ProviderHunterClient.php';

use ProviderHunter\ProviderHunterClient;
use ProviderHunter\ProviderHunterException;

$client = new ProviderHunterClient(getenv('PROVIDERHUNTER_KEY') ?: 'phk_your_key_here');

// Match each item by the same `id` you used in the catalog push.
$stock = [
    ['id' => 'vps-1', 'status' => 'in'],
    ['id' => 'vps-2', 'status' => 'out'],
    // ['id' => 'vps-3', 'status' => 'limited'],
];

try {
    $res = $client->pushStock($stock);
    printf("OK — updated %d plan(s)\n", $res['updated'] ?? 0);
} catch (ProviderHunterException $e) {
    fwrite(STDERR, 'Failed (' . $e->getCode() . '): ' . $e->getMessage() . "\n");
    exit(1);
}
