<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Opens a web page submitted by a stranger. Only public addresses are allowed, checked again on
 * every redirect, so a listing can't be used to reach this server or its private network.
 */
class SiteFetcher
{
    private const MAX_REDIRECTS = 4;

    private const MAX_BYTES = 2_000_000;

    private const TOTAL_SECONDS = 10;

    /**
     * The page after redirects, or null when it can't be reached.
     *
     * @return array{status: int, url: string, body: string, headers: array<string, string>, ms: int}|null
     */
    public function get(string $url, int $seconds = self::TOTAL_SECONDS): ?array
    {
        $deadline = microtime(true) + $seconds;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $parts = parse_url($url);
            $scheme = strtolower($parts['scheme'] ?? '');
            $host = strtolower($parts['host'] ?? '');
            $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
            $remaining = $deadline - microtime(true);

            if (! in_array($scheme, ['http', 'https'], true) || ! in_array($port, [80, 443], true) || isset($parts['user']) || $remaining < 1) {
                return null;
            }

            $addresses = $this->addresses($host);
            if (! $addresses || array_filter($addresses, fn (string $ip) => ! $this->isPublic($ip))) {
                return null;
            }

            $started = microtime(true);

            try {
                $response = Http::timeout((int) min(6, $remaining))->connectTimeout(4)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (compatible; RankedLaunchBot/1.0; +https://rankedlaunch.com)',
                        'Accept' => 'text/html,application/xhtml+xml',
                    ])
                    ->withOptions([
                        'allow_redirects' => false,
                        'decode_content' => false,
                        'curl' => [
                            // Connect to the address we just checked, not whatever DNS says a moment later.
                            CURLOPT_RESOLVE => ["{$host}:{$port}:{$addresses[0]}"],
                        ],
                        'progress' => function ($total, $downloaded): void {
                            if ($downloaded > self::MAX_BYTES) {
                                throw new RuntimeException('Page is too large.');
                            }
                        },
                    ])
                    ->get($url);
            } catch (Throwable) {
                return null;
            }

            $location = $response->header('Location');
            if ($response->redirect() && $location !== '') {
                $url = $this->absolute($location, $scheme, $host);

                continue;
            }

            return [
                'status' => $response->status(),
                'url' => $url,
                'body' => $response->body(),
                'headers' => array_change_key_case(array_map(fn (array $values) => implode(', ', $values), $response->headers())),
                'ms' => (int) ((microtime(true) - $started) * 1000),
            ];
        }

        return null;
    }

    /** @return array<int, string> */
    protected function addresses(string $host): array
    {
        return $host === '' ? [] : (gethostbynamel($host) ?: []);
    }

    private function isPublic(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    private function absolute(string $location, string $scheme, string $host): string
    {
        return match (true) {
            (bool) preg_match('~^[a-z][a-z0-9+.-]*:~i', $location) => $location,
            str_starts_with($location, '//') => "{$scheme}:{$location}",
            default => "{$scheme}://{$host}/".ltrim($location, '/'),
        };
    }
}
