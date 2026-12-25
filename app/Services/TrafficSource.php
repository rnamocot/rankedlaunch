<?php

namespace App\Services;

use Illuminate\Http\Request;

/** Turns a page view's request into readable analytics labels: where it came from, which device, which country. */
class TrafficSource
{
    /** Label for clicks between our own pages. */
    public const OWN_SITE = 'RankedLaunch';

    /** Known hosts, matched by suffix, to the name a maker recognises. */
    private const SOURCES = [
        'google.' => 'Google',
        'bing.com' => 'Bing',
        'duckduckgo.com' => 'DuckDuckGo',
        'yahoo.' => 'Yahoo',
        'x.com' => 'X',
        'twitter.com' => 'X',
        't.co' => 'X',
        'reddit.com' => 'Reddit',
        'news.ycombinator.com' => 'Hacker News',
        'linkedin.com' => 'LinkedIn',
        'lnkd.in' => 'LinkedIn',
        'facebook.com' => 'Facebook',
        'instagram.com' => 'Instagram',
        'youtube.com' => 'YouTube',
        'producthunt.com' => 'Product Hunt',
        'indiehackers.com' => 'Indie Hackers',
        'github.com' => 'GitHub',
        'chatgpt.com' => 'ChatGPT',
        'perplexity.ai' => 'Perplexity',
    ];

    /**
     * @return array{source: string, device: string, country: string|null}
     */
    public function describe(Request $request): array
    {
        return [
            'source' => $this->source($request->headers->get('referer'), $request->getHost(), $request->query('ref')),
            'device' => $this->device((string) $request->userAgent()),
            'country' => $this->country($request),
        ];
    }

    public function source(?string $referer, string $ownHost, mixed $ref = null): string
    {
        if (is_string($ref) && preg_match('/^[a-z0-9._-]{2,40}$/i', $ref)) {
            return ucfirst(strtolower($ref));
        }

        $host = strtolower((string) parse_url((string) $referer, PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.)/', '', $host);

        if ($host === '') {
            return 'Direct';
        }

        if ($host === preg_replace('/^www\./', '', strtolower($ownHost))) {
            return self::OWN_SITE;
        }

        foreach (self::SOURCES as $suffix => $name) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix) || (str_ends_with($suffix, '.') && str_starts_with($host, $suffix))) {
                return $name;
            }
        }

        return mb_substr($host, 0, 64);
    }

    public function device(string $userAgent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk|playbook/i', $userAgent) => 'Tablet',
            (bool) preg_match('/mobi|iphone|android|phone/i', $userAgent) => 'Mobile',
            default => 'Desktop',
        };
    }

    /** Country code when a proxy in front of the site provides one (e.g. Cloudflare). */
    public function country(Request $request): ?string
    {
        $code = strtoupper((string) ($request->headers->get('cf-ipcountry') ?? $request->server('GEOIP_COUNTRY_CODE')));

        return preg_match('/^[A-Z]{2}$/', $code) && $code !== 'XX' ? $code : null;
    }
}
