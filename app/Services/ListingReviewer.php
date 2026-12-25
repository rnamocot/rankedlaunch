<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * First look at a new Free listing: approves the clearly good ones and leaves the rest in the
 * review queue with the reasons. It never rejects anything; that stays a person's decision.
 */
class ListingReviewer
{
    /** Listings one maker can have approved automatically within a week. */
    private const WEEKLY_LIMIT = 3;

    /** Same, for makers whose email isn't confirmed (password sign-ups): there's no confirmation step to slow them down. */
    private const WEEKLY_LIMIT_UNCONFIRMED = 1;

    private const MIN_DESCRIPTION = 80;

    /** Whole words or phrases that always deserve a person's look, in the listing or on its website. */
    private const FLAGGED = [
        'porn', 'porno', 'pornography', 'xxx', 'nsfw', 'nude', 'nudes', 'nudify', 'undress', 'deepnude', 'escort', 'escorts', 'onlyfans', 'sex',
        'casino', 'casinos', 'gambling', 'betting', 'sportsbook', 'online slots', 'slot gacor', 'baccarat',
        'viagra', 'cialis', 'payday loan', 'payday loans', 'forex signals', 'guaranteed profit', 'double your money',
        'buy followers', 'buy likes', 'buy reviews', 'essay writing service', 'fake id', 'fake ids', 'counterfeit', 'carding', 'keylogger',
        'fuck', 'bitch', 'cunt', 'nigger', 'faggot',
    ];

    /** Text that means there is no real product at the address. */
    private const PLACEHOLDERS = [
        'domain is for sale', 'domain name is for sale', 'domain may be for sale', 'buy this domain', 'domain is parked', 'parked domain', 'parked free',
        'account suspended', 'account has been suspended', 'website is under construction', 'site is under construction', 'site not found',
        'welcome to nginx', 'apache2 ubuntu default page', 'index of /', 'deployment not found', 'there isn’t a github pages site here',
    ];

    public function __construct(private SiteFetcher $sites, private ChatModerator $moderator, private MakerMailer $mailer) {}

    public function enabled(): bool
    {
        return config('rankedlaunch.review_listings') && config('rankedlaunch.auto_approve');
    }

    /** Check a waiting Free listing. True when it was approved. */
    public function review(Product $product, bool $notify = true): bool
    {
        if (! $this->enabled() || $product->status !== 'pending' || $product->plan !== 'free') {
            return false;
        }

        try {
            $concerns = $this->concerns($product);
        } catch (Throwable $e) {
            Log::error('Automatic listing check failed', ['product' => $product->id, 'error' => $e->getMessage()]);
            $concerns = ['The automatic check didn’t finish'];
        }

        // Only if nothing changed while we were checking (e.g. an admin rejected it, or Pro was paid).
        $updated = Product::whereKey($product->id)->where('status', 'pending')->where('plan', 'free')->update($concerns
            ? ['review_notes' => json_encode($concerns), 'auto_approved_at' => null]
            : ['review_notes' => null, 'auto_approved_at' => now(), 'status' => 'approved', 'rejection_reason' => null]);
        $product->refresh();

        if (! $updated || $concerns) {
            return false;
        }

        ActivityLog::record('review', "{$product->name} approved automatically", $product);
        if ($notify) {
            $this->mailer->send($product, 'approved');
        }

        return true;
    }

    /**
     * Everything a person should look at. Empty means the listing is good to go.
     *
     * @return array<int, string>
     */
    public function concerns(Product $product): array
    {
        return [
            ...$this->makerConcerns($product),
            ...$this->listingConcerns($product),
            ...$this->websiteConcerns($product),
        ];
    }

    /** @return array<int, string> */
    private function makerConcerns(Product $product): array
    {
        $maker = $product->user;
        $others = Product::where('user_id', $product->user_id)->whereKeyNot($product->id);

        $confirmed = $maker?->email_verified_at && $maker->deliverableEmail();
        $limit = $confirmed ? self::WEEKLY_LIMIT : self::WEEKLY_LIMIT_UNCONFIRMED;
        $approved = (clone $others)->where('auto_approved_at', '>=', now()->subWeek())->count();

        return array_keys(array_filter([
            'Maker is banned' => (bool) $maker?->banned_at,
            'Maker has had a listing rejected' => (clone $others)->where('status', 'rejected')->exists(),
            "Maker already had {$approved} ".Str::plural('listing', $approved).' approved automatically this week'.($confirmed ? '' : ' (email not confirmed)') => $approved >= $limit,
        ]));
    }

    /** @return array<int, string> */
    private function listingConcerns(Product $product): array
    {
        $text = "{$product->name}. {$product->tagline}. {$product->description}";
        $words = array_unique(preg_split('/\W+/u', mb_strtolower($product->description), -1, PREG_SPLIT_NO_EMPTY));
        $flagged = $this->firstMatch($text, self::FLAGGED);
        $duplicate = $this->duplicateOf($product);

        return array_keys(array_filter([
            'No logo' => ! $product->logo || ! Storage::disk('public')->exists($product->logo),
            'Description is very short' => mb_strlen(trim($product->description)) < self::MIN_DESCRIPTION || count($words) < 8,
            'Description has several links' => preg_match_all('~https?://|www\.~i', $product->description) > 2,
            'Text looks like spam (capitals or repeated characters)' => $this->moderator->spamReason($text) !== null,
            "Listing mentions “{$flagged}”" => $flagged !== null,
            "Same website as {$duplicate?->name}" => $duplicate !== null,
        ]));
    }

    /** @return array<int, string> */
    private function websiteConcerns(Product $product): array
    {
        $page = $this->sites->get($product->url);

        if (! $page) {
            return ['Website couldn’t be opened'];
        }
        if ($page['status'] < 200 || $page['status'] >= 300) {
            return ["Website answered with error {$page['status']}"];
        }

        $html = mb_scrub($page['body'], 'UTF-8');
        $title = preg_match('~<title[^>]*>(.*?)</title>~is', $html, $match) ? $this->plain($match[1]) : '';
        $description = preg_match('~<meta\b[^>]*\bname=["\']description["\'][^>]*>~i', $html, $tag)
            && preg_match('~\bcontent=(["\'])(.*?)\1~is', $tag[0], $match) ? $this->plain($match[2]) : '';
        $body = $this->plain(preg_replace('~<(script|style|noscript|svg|head)\b[^>]*>.*?</\1>~is', ' ', $html) ?? '');
        $text = "{$title}. {$description}. {$body}";

        $host = $this->host($page['url']);
        $placeholder = $this->firstMatch($text, self::PLACEHOLDERS);
        $flagged = $this->firstMatch("{$title}. {$description}. ".Str::limit($body, 5000, ''), self::FLAGGED);

        return array_keys(array_filter([
            'Website isn’t secure (no HTTPS)' => ! str_starts_with(strtolower($page['url']), 'https://'),
            "Website redirects to {$host}" => $host !== $this->host($product->url),
            'Website has no title' => $title === '',
            'Website shows almost no text' => mb_strlen($description.$body) < 60,
            "Website looks unfinished or parked (“{$placeholder}”)" => $placeholder !== null,
            "Website mentions “{$flagged}”" => $flagged !== null,
            'Website doesn’t mention the app’s name' => ! $this->mentionsName($product->name, "{$host} {$text}"),
        ]));
    }

    /** Another listing for the same address, ignoring www, trailing slashes and tracking tags. */
    private function duplicateOf(Product $product): ?Product
    {
        $address = $this->address($product->url);

        return Product::whereKeyNot($product->id)
            ->whereIn('status', ['pending', 'approved', 'rejected'])
            ->where('url', 'like', '%'.addcslashes($this->host($product->url), '%_\\').'%')
            ->get(['id', 'name', 'url'])
            ->first(fn (Product $other) => $this->address($other->url) === $address);
    }

    private function address(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $query = array_filter($query, fn ($key) => $key !== 'ref' && ! str_starts_with((string) $key, 'utm_'), ARRAY_FILTER_USE_KEY);
        ksort($query);

        return $this->host($url).rtrim((string) parse_url($url, PHP_URL_PATH), '/').'?'.http_build_query($query);
    }

    private function host(string $url): string
    {
        return Str::chopStart(strtolower((string) parse_url($url, PHP_URL_HOST)), 'www.');
    }

    /** The full name, or any longer word of it, appears in the text. Spacing and punctuation don't matter. */
    private function mentionsName(string $name, string $text): bool
    {
        $squash = fn (string $value): string => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($value)) ?? '';
        $needles = array_filter([
            $squash($name),
            ...array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($name)), fn (string $word) => mb_strlen($word) >= 4),
        ]);

        return $needles !== [] && Str::contains($squash($text), $needles);
    }

    /** @param  array<int, string>  $phrases */
    private function firstMatch(string $text, array $phrases): ?string
    {
        $text = str_replace("'", '’', mb_strtolower($text));

        foreach ($phrases as $phrase) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($phrase, '/').'(?![\p{L}\p{N}])/u', $text)) {
                return $phrase;
            }
        }

        return null;
    }

    private function plain(string $html): string
    {
        return Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5));
    }
}
