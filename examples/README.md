# Examples

Runnable examples for syncing your catalog with ProviderHunter.
Get your key in your account (**your listing → "API & real-time sync"**) and:

```bash
export PROVIDERHUNTER_KEY=phk_your_key
```

| File | What it does |
|------|--------------|
| [`push-catalog.php`](push-catalog.php) | Push your full catalog (plans + stock) — **the main one**. |
| [`push-stock.php`](push-stock.php) | Fast stock-only update; safe to run every minute. |
| [`feed.php`](feed.php) | PULL method — host it at a public URL and we fetch it every ~10 min. |
| [`curl.sh`](curl.sh) | The same calls with plain `curl`, no PHP. |

## Run

```bash
php push-catalog.php
php push-stock.php
bash curl.sh
```

## Automate (cron)

Push stock every 5 minutes and the full catalog every hour:

```cron
*/5 * * * *  PROVIDERHUNTER_KEY=phk_xxx php /path/to/examples/push-stock.php   >/dev/null 2>&1
0   * * * *  PROVIDERHUNTER_KEY=phk_xxx php /path/to/examples/push-catalog.php >/dev/null 2>&1
```

> Tip: store the key in an environment file or your secrets manager rather than
> hard-coding it. Never commit your key to a repository.
