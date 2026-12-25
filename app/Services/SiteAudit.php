<?php

namespace App\Services;

use App\Models\Product;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Checks a maker's website the way a search engine, a share preview and a phone see it, and scores it
 * out of 100. Reads the page's HTML only: it doesn't run JavaScript or measure full load time.
 */
class SiteAudit
{
    /** Free makers can check again after this many days; Pro any time. */
    public const FREE_EVERY_DAYS = 7;

    /** How many problems Free makers see with their fix. */
    public const FREE_ISSUES = 3;

    private const POINTS = ['pass' => 1, 'warn' => 0.5, 'fail' => 0];

    public function __construct(private SiteFetcher $sites) {}

    /** Audit the product's website and save the result. False when the site can't be opened. */
    public function run(Product $product): bool
    {
        $page = $this->sites->get($product->url);

        if (! $page || $page['status'] < 200 || $page['status'] >= 300 || trim($page['body']) === '') {
            return false;
        }

        $checks = $this->checks($page);
        $previous = $this->current($product);

        $product->forceFill([
            'audit' => [
                'url' => $product->url,
                'score' => $this->score($checks),
                'previous' => $previous['score'] ?? null,
                'checks' => $checks,
            ],
            'audited_at' => now(),
        ])->save();

        return true;
    }

    /**
     * The saved audit, unless the maker has changed their website address since.
     *
     * @return array{url: string, score: int, previous: int|null, checks: array<int, array<string, mixed>>}|null
     */
    public function current(Product $product): ?array
    {
        return ($product->audit['url'] ?? null) === $product->url ? $product->audit : null;
    }

    public function canRun(Product $product, bool $unlimited): bool
    {
        return $unlimited || ! $this->current($product) || $product->audited_at->lte(now()->subDays(self::FREE_EVERY_DAYS));
    }

    /**
     * What the launch hub shows. Without $full, only the top problems leave the server.
     *
     * @return array{score: int, change: int|null, label: string, issues: array<int, array<string, mixed>>, locked: int, passed: array<int, array<string, mixed>>, passedCount: int, total: int}|null
     */
    public function report(Product $product, bool $full): ?array
    {
        if (! $audit = $this->current($product)) {
            return null;
        }

        // Biggest loss of points first.
        $issues = collect($audit['checks'])->where('status', '!=', 'pass')
            ->sortByDesc(fn (array $check) => $check['weight'] * (1 - self::POINTS[$check['status']]))->values();
        $passed = collect($audit['checks'])->where('status', 'pass')->values();
        $shown = $full ? $issues : $issues->take(self::FREE_ISSUES);

        return [
            'score' => $audit['score'],
            'change' => $audit['previous'] === null ? null : $audit['score'] - $audit['previous'],
            'label' => match (true) {
                $audit['score'] >= 90 => 'Great',
                $audit['score'] >= 70 => 'Good',
                $audit['score'] >= 50 => 'Needs work',
                default => 'Needs a lot of work',
            },
            'issues' => $shown->all(),
            'locked' => $issues->count() - $shown->count(),
            'passed' => $full ? $passed->all() : [],
            'passedCount' => $passed->count(),
            'total' => count($audit['checks']),
        ];
    }

    /** @param  array<int, array<string, mixed>>  $checks */
    private function score(array $checks): int
    {
        $earned = array_sum(array_map(fn (array $check) => $check['weight'] * self::POINTS[$check['status']], $checks));

        return (int) round($earned / array_sum(array_column($checks, 'weight')) * 100);
    }

    /**
     * @param  array{status: int, url: string, body: string, headers: array<string, string>, ms: int}  $page
     * @return array<int, array{group: string, name: string, status: string, weight: int, found: string, fix: string}>
     */
    private function checks(array $page): array
    {
        $milliseconds = $page['ms'];
        $html = mb_scrub($page['body'], 'UTF-8');
        $xpath = $this->parse($html);
        $origin = parse_url($page['url'], PHP_URL_SCHEME).'://'.parse_url($page['url'], PHP_URL_HOST);
        $robots = $this->file("$origin/robots.txt");

        $title = $this->text($xpath, '//head/title | //title');
        $titleLength = mb_strlen($title);
        $description = $this->meta($xpath, 'description');
        $descriptionLength = mb_strlen($description);
        $canonical = $xpath->query('//link[@rel="canonical"]/@href')->length > 0;
        $structured = $xpath->query('//script[@type="application/ld+json"]')->length > 0;
        $icon = $xpath->query('//link[contains(concat(" ", translate(@rel, "ICON", "icon"), " "), " icon ")]')->length > 0;
        $headings = $xpath->query('//h1')->length;
        $noindex = str_contains(strtolower($this->meta($xpath, 'robots').' '.($page['headers']['x-robots-tag'] ?? '')), 'noindex');
        $blocked = $this->blocksEveryone($robots);
        $sitemap = preg_match('/^\s*sitemap:/mi', $robots) || preg_match('/<(urlset|sitemapindex)\b/', $this->file("$origin/sitemap.xml"));
        $words = $this->words($xpath);
        $shareImage = $this->meta($xpath, 'og:image');
        $images = $xpath->query('//img');
        $noAlt = count(array_filter(iterator_to_array($images), fn (DOMElement $image) => ! $image->hasAttribute('alt')));
        $viewport = $this->meta($xpath, 'viewport');
        $kilobytes = (int) round(strlen($page['body']) / 1024);
        $blocking = $xpath->query('//head//script[@src and not(@async) and not(@defer) and not(@type="module")]')->length;
        $https = str_starts_with(strtolower($page['url']), 'https://');

        $check = fn (string $group, string $name, int $weight, bool|string $status, string $found, string $fix): array => [
            'group' => $group, 'name' => $name, 'weight' => $weight, 'found' => $found, 'fix' => $fix,
            'status' => is_string($status) ? $status : ($status ? 'pass' : 'fail'),
        ];

        return [
            $check('Search', 'Google can list your page', 12, ! $noindex && ! $blocked,
                match (true) {
                    $noindex => 'Your page tells search engines not to list it (noindex).',
                    $blocked => 'Your robots.txt blocks every search engine.',
                    default => 'Nothing blocks search engines.',
                },
                $noindex ? 'Remove “noindex” from the robots meta tag or X-Robots-Tag header.' : 'Remove “Disallow: /” under “User-agent: *” in robots.txt.'),
            $check('Search', 'Page title', 10, $title === '' ? 'fail' : ($titleLength >= 15 && $titleLength <= 65 ? 'pass' : 'warn'),
                $title === '' ? 'Your page has no title.' : "{$titleLength} characters: “".Str::limit($title, 80).'”',
                'Write a <title> of 15 to 65 characters: your name plus what it does.'),
            $check('Search', 'Page description', 10, $description === '' ? 'fail' : ($descriptionLength >= 50 && $descriptionLength <= 170 ? 'pass' : 'warn'),
                $description === '' ? 'Your page has no meta description.' : "Your description is {$descriptionLength} characters.",
                'Add a meta description of 50 to 170 characters that says who it’s for and why to click.'),
            $check('Search', 'Text without JavaScript', 8, $words >= 150 ? 'pass' : ($words >= 50 ? 'warn' : 'fail'),
                "{$words} ".Str::plural('word', $words).' can be read before JavaScript runs.',
                'Render your landing page on the server, so Google and AI assistants can read what you do.'),
            $check('Search', 'Main heading', 6, $headings === 1 ? 'pass' : ($headings > 1 ? 'warn' : 'fail'),
                $headings === 0 ? 'No main heading (H1) found.' : "{$headings} main ".Str::plural('heading', $headings).' (H1) found.',
                'Use exactly one H1 that says what your product does.'),
            $check('Search', 'Preferred address', 4, $canonical,
                $canonical ? 'Canonical link found.' : 'No canonical link found.',
                'Add <link rel="canonical"> with your page’s main address, so copies don’t compete with it.'),
            $check('Search', 'Sitemap', 4, (bool) $sitemap,
                $sitemap ? 'Sitemap found.' : 'No sitemap found at /sitemap.xml or in robots.txt.',
                'Publish a sitemap.xml and submit it in Google Search Console.'),
            $check('Search', 'Structured data', 4, $structured,
                $structured ? 'Structured data found.' : 'No structured data found.',
                'Add SoftwareApplication JSON-LD, so search engines understand your product and price.'),

            $check('Sharing', 'Share image', 10, $shareImage === '' ? 'fail' : (preg_match('~^https?://~i', $shareImage) ? 'pass' : 'warn'),
                $shareImage === '' ? 'Links to your site show no picture on X, LinkedIn or Slack.' : (preg_match('~^https?://~i', $shareImage) ? 'Share image found.' : 'Your share image uses a partial address, which many apps ignore.'),
                'Add an og:image of 1200 × 630 pixels with its full https:// address.'),
            $check('Sharing', 'Share title', 4, $this->meta($xpath, 'og:title') !== '',
                $this->meta($xpath, 'og:title') !== '' ? 'Share title found.' : 'No og:title tag found.',
                'Add og:title and og:description, so you control how shared links read.'),
            $check('Sharing', 'Large preview on X', 3, $this->meta($xpath, 'twitter:card') === 'summary_large_image',
                $this->meta($xpath, 'twitter:card') === 'summary_large_image' ? 'Large preview is on.' : 'Links on X show a small preview or none.',
                'Add the meta tag twitter:card with the value summary_large_image.'),
            $check('Sharing', 'Tab icon', 3, $icon ? 'pass' : 'warn',
                $icon ? 'Icon found.' : 'No icon link found on the page.',
                'Add <link rel="icon">, so your tab and search result show your logo.'),

            $check('Mobile', 'Fits phone screens', 10, str_contains($viewport, 'width=device-width'),
                str_contains($viewport, 'width=device-width') ? 'Phone layout is set up.' : 'Phones show a shrunken desktop page.',
                'Add <meta name="viewport" content="width=device-width, initial-scale=1">.'),
            $check('Mobile', 'Page language', 3, $this->text($xpath, '/html/@lang') !== '',
                $this->text($xpath, '/html/@lang') !== '' ? 'Language is set.' : 'The page doesn’t say which language it’s in.',
                'Add a language to your page, for example <html lang="en">.'),
            $check('Mobile', 'Image descriptions', 4, $noAlt === 0 ? 'pass' : ($noAlt * 4 <= $images->length ? 'warn' : 'fail'),
                $noAlt === 0 ? 'No image is missing a description.' : "{$noAlt} of {$images->length} ".Str::plural('image', $images->length).' have no alt text.',
                'Add alt text to your images. Use alt="" for ones that are only decoration.'),

            $check('Speed and security', 'Secure connection', 10, $https,
                $https ? 'Your site uses HTTPS.' : 'Browsers mark your site “Not secure”.',
                'Turn on HTTPS and redirect every http:// address to it.'),
            $check('Speed and security', 'Server response', 8, $milliseconds <= 800 ? 'pass' : ($milliseconds <= 2000 ? 'warn' : 'fail'),
                'Your page answered our server in '.number_format($milliseconds / 1000, 1).' seconds.',
                'Aim for under 0.8 seconds: cache your landing page or put it behind a CDN.'),
            $check('Speed and security', 'Scripts that delay the page', 4, $blocking === 0 ? 'pass' : ($blocking <= 2 ? 'warn' : 'fail'),
                $blocking === 0 ? 'No script holds up the page.' : "{$blocking} ".Str::plural('script', $blocking).' must load before anything shows.',
                'Add defer or async to the scripts in your <head>.'),
            $check('Speed and security', 'Page size', 3, $kilobytes <= 300 ? 'pass' : ($kilobytes <= 800 ? 'warn' : 'fail'),
                "Your HTML is {$kilobytes} KB, before images.",
                'Move large inline images, styles and data out of the HTML.'),
        ];
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $before = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($before);

        return new DOMXPath($document);
    }

    private function text(DOMXPath $xpath, string $query): string
    {
        return Str::squish((string) $xpath->query($query)->item(0)?->textContent);
    }

    private function meta(DOMXPath $xpath, string $name): string
    {
        foreach ($xpath->query('//meta[@content]') as $tag) {
            /** @var DOMElement $tag */
            if (in_array($name, [strtolower($tag->getAttribute('name')), strtolower($tag->getAttribute('property'))], true)) {
                return Str::squish($tag->getAttribute('content'));
            }
        }

        return '';
    }

    private function words(DOMXPath $xpath): int
    {
        $text = '';
        foreach ($xpath->query('//body//text()[not(ancestor::script or ancestor::style or ancestor::noscript or ancestor::template or ancestor::svg)]') as $node) {
            $text .= ' '.$node->textContent;
        }

        return count(preg_split('/[^\p{L}\p{N}’\']+/u', $text, -1, PREG_SPLIT_NO_EMPTY));
    }

    /** A small text file such as robots.txt, or an empty string. */
    private function file(string $url): string
    {
        $page = $this->sites->get($url, 4);

        return $page && $page['status'] === 200 ? $page['body'] : '';
    }

    /** "Disallow: /" in the group for every crawler. */
    private function blocksEveryone(string $robots): bool
    {
        $applies = false;
        $inRules = false;

        foreach (preg_split('/\R/', $robots) as $line) {
            [$field, $value] = array_pad(array_map('trim', explode(':', preg_replace('/#.*/', '', $line), 2)), 2, '');
            $field = strtolower($field);

            if ($field === 'user-agent') {
                $applies = ($applies && ! $inRules) || $value === '*';
                $inRules = false;
            } elseif ($field !== '') {
                $inRules = true;
                if ($applies && $field === 'disallow' && $value === '/') {
                    return true;
                }
            }
        }

        return false;
    }
}
