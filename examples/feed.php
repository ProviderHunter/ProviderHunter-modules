<?php

/**
 * PULL method — the alternative to pushing.
 *
 * Host this at a public URL on your own site, e.g.
 *   https://your-host.com/providerhunter-feed.json
 * then paste that URL into your ProviderHunter account
 * (your listing → "Catalog feed (JSON)"). We fetch it every ~10 minutes.
 *
 * No API key is needed for the pull feed — just output your catalog as JSON.
 * Build $plans from your own database.
 */

header('Content-Type: application/json; charset=utf-8');

$plans = [
    [
        'id'       => 'vps-1',
        'name'     => 'VPS Starter',
        'type'     => 'vps',
        'price'    => 4.99,
        'currency' => 'USD',
        'period'   => 'monthly',
        'cpu'      => 1,
        'ram_mb'   => 2048,
        'disk_gb'  => 40,
        'url'      => 'https://your-host.com/vps-starter',
        'stock'    => 'in',
    ],
    [
        'id'      => 'vps-2',
        'name'    => 'VPS Pro',
        'price'   => 8.99,
        'cpu'     => 2,
        'ram_mb'  => 4096,
        'disk_gb' => 80,
        'url'     => 'https://your-host.com/vps-pro',
        'stock'   => 'out',
    ],
];

echo json_encode(['plans' => $plans], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
