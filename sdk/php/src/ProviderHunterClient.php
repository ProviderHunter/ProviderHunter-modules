<?php

namespace ProviderHunter;

/**
 * Zero-dependency PHP client for the ProviderHunter catalog API.
 *
 * Push your hosting plans and live stock to https://providerhunter.com so your
 * listing stays accurate in real time. Requires PHP 7.4+ and ext-curl.
 *
 * Get your API key in your ProviderHunter account:
 *   Account → your listing → "API & real-time sync".
 *
 *   $client = new ProviderHunter\ProviderHunterClient('phk_xxx');
 *   $client->pushCatalog([ ['id'=>'vps-1','name'=>'VPS 1','price'=>4.99,'stock'=>'in'] ]);
 */
class ProviderHunterClient
{
    /** @var string */
    private $apiKey;

    /** @var string */
    private $baseUrl;

    /** @var int */
    private $timeout;

    /**
     * @param string $apiKey  Your provider API key (starts with "phk_").
     * @param string $baseUrl ProviderHunter base URL (change only for self-hosted/testing).
     * @param int    $timeout Request timeout in seconds.
     */
    public function __construct(string $apiKey, string $baseUrl = 'https://providerhunter.com', int $timeout = 25)
    {
        if (! \function_exists('curl_init')) {
            throw new ProviderHunterException('The PHP cURL extension (ext-curl) is required.');
        }
        $this->apiKey  = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
    }

    /** Verify the key. Returns ['ok'=>true,'provider'=>..,'slug'=>..]. */
    public function ping(): array
    {
        return $this->request('GET', '/api/v1/ping');
    }

    /** Read your current catalog as stored by ProviderHunter. */
    public function getCatalog(): array
    {
        return $this->request('GET', '/api/v1/catalog');
    }

    /**
     * Upsert your plans (and their stock).
     *
     * @param array $plans List of plan arrays. Recognised keys per plan:
     *   id (your stable id — keep it constant across pushes), name, type, price,
     *   currency, period, cpu, ram_mb, disk_gb, disk_type, bandwidth, url, specs,
     *   stock ("in"|"limited"|"out", or true/false, or a number: <=0 out, 1-3 limited, >3 in).
     * @param bool  $full  true (default) deactivates any of your plans NOT present in $plans.
     *                     Pass false to only add/update and never deactivate.
     * @return array ['ok'=>true,'created'=>int,'updated'=>int,'deactivated'=>int]
     */
    public function pushCatalog(array $plans, bool $full = true): array
    {
        return $this->request('POST', '/api/v1/catalog', [
            'plans' => array_values($plans),
            'full'  => $full,
        ]);
    }

    /**
     * Fast stock-only update (does not touch other plan fields; never deactivates).
     * Call this as often as you like.
     *
     * @param array $items List of ['id'=>'your-id','status'=>'in|limited|out'] (or 'name' instead of 'id').
     * @return array ['ok'=>true,'updated'=>int]
     */
    public function pushStock(array $items): array
    {
        return $this->request('POST', '/api/v1/stock', ['stock' => array_values($items)]);
    }

    /**
     * @param array|null $body JSON body for POST requests.
     * @throws ProviderHunterException on transport error or non-2xx response.
     */
    private function request(string $method, string $path, array $body = null): array
    {
        $ch = curl_init($this->baseUrl . $path);

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ];

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        if ($body !== null) {
            $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                throw new ProviderHunterException('Could not encode request body: ' . json_last_error_msg());
            }
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new ProviderHunterException('Network error: ' . $err, 0);
        }

        $data = json_decode($raw, true);

        if ($code < 200 || $code >= 300) {
            $msg = 'HTTP ' . $code;
            if (is_array($data) && isset($data['error'])) {
                $msg = $data['error'];
            }
            if (is_array($data) && isset($data['message'])) {
                $msg .= ' — ' . $data['message'];
            }
            throw new ProviderHunterException($msg, $code);
        }

        return is_array($data) ? $data : [];
    }
}
