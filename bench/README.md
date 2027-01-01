# PH-YABS — server benchmark client

`run.sh` is the one-shot script a provider runs on their **own** VPS to publish a
CPU / disk / network benchmark on their [ProviderHunter](https://providerhunter.com)
listing.

```sh
curl -fsSL https://providerhunter.com/bench/run.sh | sudo sh -s -- <TOKEN> [quick]
```

- `<TOKEN>` — your benchmark key from your provider panel (*your listing → benchmark*).
- `quick` — optional; skips Geekbench (disk + network only).

## What it does (no surprises)

1. Downloads [`yabs.sh`](https://github.com/masonr/yet-another-bench-script) from our
   mirror and verifies a **pinned SHA-256** before running it.
2. Runs the benchmark and writes a JSON result.
3. Sends that JSON **once** over HTTPS to `/api/v1/bench/submit` with your token.

It is one-shot: it works in a temp dir and removes everything on exit. **No secrets
are embedded** — your token is only ever a command-line argument.

Pinned yabs.sh SHA-256: `752809c85ce5870a081e86bb7e5220de68ea34c62238ea894cb1312e1c6e6a87`
