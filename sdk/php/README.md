# ProviderHunter PHP SDK

Zero-dependency PHP client (PHP 7.4+, `ext-curl`) for the ProviderHunter catalog API.
Push your plans and live stock so your listing stays accurate in real time.

## Install

**Composer:**

```bash
composer require providerhunter/sdk
```

**Or just copy** the two files in `src/` into your project and `require` them:

```php
require 'src/ProviderHunterException.php';
require 'src/ProviderHunterClient.php';
```

## Get your key

In your ProviderHunter account: **your listing → "API & real-time sync"**.
It looks like `phk_...`. Keep it secret.

## Usage

```php
use ProviderHunter\ProviderHunterClient;
use ProviderHunter\ProviderHunterException;

$client = new ProviderHunterClient('phk_your_key');

try {
    // 1) Test the key
    $client->ping();

    // 2) Push your full catalog (plans not listed here get deactivated)
    $client->pushCatalog([
        [
            'id'       => 'vps-1',        // YOUR stable id — keep it constant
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
    ]);

    // 3) Later, a fast stock-only update
    $client->pushStock([
        ['id' => 'vps-1', 'status' => 'out'],
    ]);

} catch (ProviderHunterException $e) {
    // $e->getCode() = HTTP status (0 = network error)
    error_log('ProviderHunter sync failed: ' . $e->getMessage());
}
```

## Methods

| Method | Description |
|--------|-------------|
| `ping()` | Verify the key. |
| `getCatalog()` | Read your current catalog. |
| `pushCatalog(array $plans, bool $full = true)` | Upsert plans + stock. `$full=true` deactivates plans missing from the list. |
| `pushStock(array $items)` | Fast stock-only update. Never deactivates. |

### Plan fields

`id` (your stable id), `name`, `type`, `price`, `currency`, `period`, `cpu`,
`ram_mb`, `disk_gb`, `disk_type`, `bandwidth`, `url`, `specs`, and
`stock` — `in` / `limited` / `out`, or `true`/`false`, or a number
(`<=0` → out, `1–3` → limited, `>3` → in).

> **Always send the same `id` for the same plan.** It's how we match updates
> instead of creating duplicates.

See [`../../examples/`](../../examples) for runnable scripts.
