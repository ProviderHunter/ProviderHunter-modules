# ProviderHunter — Integrations & Modules

Open integration modules for pushing your hosting catalog (plans + live stock)
to [ProviderHunter](https://providerhunter.com) in real time.

> This repository contains **only provider-installable modules and examples** —
> never the ProviderHunter platform itself.

## How it works

Each provider gets an **API key** in their ProviderHunter account
(*your listing → API & real-time sync*). Modules here use that key to keep your
plans and stock up to date automatically.

Two ways to sync:

- **Push** — your system calls our API whenever something changes (instant).
- **Pull** — you publish a JSON feed URL and we fetch it every ~10 min.

### Endpoints

| Method | Endpoint | Purpose |
|--------|----------|---------|
| `GET`  | `/api/v1/ping` | Test your key |
| `GET`  | `/api/v1/catalog` | Read your current catalog |
| `POST` | `/api/v1/catalog` | Upsert all plans + stock |
| `POST` | `/api/v1/stock` | Fast stock-only update |

Auth: `Authorization: Bearer <your-api-key>`

### Plan fields

`id` (your stable id), `name`, `type`, `price`, `currency`, `period`,
`cpu`, `ram_mb`, `disk_gb`, `disk_type`, `bandwidth`, `url`, `specs`,
`stock` (`in` / `limited` / `out`, or `true`/`false`, or a number:
`<=0` out, `1–3` limited, `>3` in).

## Modules

- [x] [`sdk/php`](sdk/php) — zero-dependency PHP client
- [x] [`examples/`](examples) — push / stock / pull-feed / curl snippets
- [x] [`bench/`](bench) — PH-YABS server benchmark client (`run.sh`)
- [ ] WHMCS addon — coming soon (in testing)
- [ ] Blesta plugin — coming soon (in testing)

## Quick start

```bash
export PROVIDERHUNTER_KEY=phk_your_key
php examples/push-catalog.php
```

## License

[MIT](LICENSE).
