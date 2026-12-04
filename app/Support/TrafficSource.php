<?php

namespace App\Support;

/**
 * Where a visit came from, in GA4-style source / medium / campaign terms.
 *
 * 1. UTM tags on the landing URL win (utm_source, utm_medium, utm_campaign,
 *    utm_content, utm_term), lower-cased. All our marketing links carry UTMs.
 * 2. Ad click ids without UTMs: gclid/gbraid/wbraid = google / cpc,
 *    msclkid = bing / cpc.
 * 3. Otherwise the referrer host: search engines = organic, AI assistants = ai,
 *    social apps = social, Gmail app = email, anything else = referral.
 * 4. No referrer = (direct) / (none). WhatsApp and Instagram in-app browsers
 *    often send no referrer, so untagged links shared there look direct —
 *    that is why every link we share should carry UTMs.
 *
 * `tagged` = the source came from UTMs or an ad click id, not guessed.
 */
class TrafficSource
{
    public const DIRECT = ['source' => '(direct)', 'medium' => '(none)'];

    /** host pattern => [source, medium]; first match wins (specific before general). */
    private const HOSTS = [
        '/(^|\.)gemini\.google\./'                 => ['gemini', 'ai'],
        '/(^|\.)(chatgpt\.com|openai\.com)$/'      => ['chatgpt', 'ai'],
        '/(^|\.)perplexity\.ai$/'                  => ['perplexity', 'ai'],
        '/(^|\.)copilot\.microsoft\.com$/'         => ['copilot', 'ai'],
        '/(^|\.)claude\.ai$/'                      => ['claude', 'ai'],
        '/(^|\.)mail\.google\.com$/'               => ['gmail', 'email'],
        '/(^|\.)google\.[a-z.]+$/'                 => ['google', 'organic'],
        '/(^|\.)bing\.com$/'                       => ['bing', 'organic'],
        '/(^|\.)(yahoo\.com|search\.yahoo\.com)$/' => ['yahoo', 'organic'],
        '/(^|\.)duckduckgo\.com$/'                 => ['duckduckgo', 'organic'],
        '/(^|\.)yandex\.[a-z.]+$/'                 => ['yandex', 'organic'],
        '/(^|\.)ecosia\.org$/'                     => ['ecosia', 'organic'],
        '/(^|\.)search\.brave\.com$/'              => ['brave', 'organic'],
        '/(^|\.)(facebook\.com|fb\.com|fb\.me)$/'  => ['facebook', 'social'],
        '/(^|\.)instagram\.com$/'                  => ['instagram', 'social'],
        '/(^|\.)(youtube\.com|youtu\.be)$/'        => ['youtube', 'social'],
        '/(^|\.)(t\.co|x\.com|twitter\.com)$/'     => ['twitter', 'social'],
        '/(^|\.)(linkedin\.com|lnkd\.in)$/'        => ['linkedin', 'social'],
        '/(^|\.)(whatsapp\.com|wa\.me)$/'          => ['whatsapp', 'social'],
        '/(^|\.)(quora\.com)$/'                    => ['quora', 'social'],
        '/(^|\.)(reddit\.com)$/'                   => ['reddit', 'social'],
        '/(^|\.)(t\.me|telegram\.org)$/'           => ['telegram', 'social'],
    ];

    /** Android apps that send android-app://<package> as referrer. */
    private const APPS = [
        'com.google.android.gm'                  => ['gmail', 'email'],
        'com.google.android.googlequicksearchbox' => ['google', 'organic'],
        'com.instagram.android'                  => ['instagram', 'social'],
        'com.facebook.katana'                    => ['facebook', 'social'],
        'com.whatsapp'                           => ['whatsapp', 'social'],
        'com.linkedin.android'                   => ['linkedin', 'social'],
        'com.google.android.youtube'             => ['youtube', 'social'],
    ];

    /**
     * @param  array<string,mixed>  $query     landing URL query parameters
     * @param  string|null          $referrer  external referrer (internal ones already dropped)
     * @return array{source:string,medium:string,campaign:?string,content:?string,term:?string,tagged:bool}
     */
    public static function detect(array $query, ?string $referrer): array
    {
        $v = fn (string $k, int $len) => self::clean($query[$k] ?? null, $len);

        $out = ['campaign' => $v('utm_campaign', 150), 'content' => $v('utm_content', 150), 'term' => $v('utm_term', 150)];

        if ($src = $v('utm_source', 100)) {
            $medium = $v('utm_medium', 100);
            if ($medium === null) {
                // Sites that tag links themselves without a medium (ChatGPT adds utm_source=chatgpt.com)
                $known = self::fromReferrer('https://' . $src . '/');
                if ($known['medium'] !== 'referral' && $known !== self::DIRECT) {
                    return $known + ['tagged' => true] + $out;
                }
            }
            return ['source' => $src, 'medium' => $medium ?? '(not set)', 'tagged' => true] + $out;
        }
        if (!empty($query['gclid']) || !empty($query['gbraid']) || !empty($query['wbraid'])) {
            return ['source' => 'google', 'medium' => 'cpc', 'tagged' => true] + $out;
        }
        if (!empty($query['msclkid'])) {
            return ['source' => 'bing', 'medium' => 'cpc', 'tagged' => true] + $out;
        }

        return self::fromReferrer($referrer) + ['tagged' => false] + $out;
    }

    /** @return array{source:string,medium:string} */
    public static function fromReferrer(?string $referrer): array
    {
        $referrer = trim((string) $referrer);
        if ($referrer === '') {
            return self::DIRECT;
        }

        if (str_starts_with($referrer, 'android-app://')) {
            $pkg = strtolower(explode('/', substr($referrer, 14))[0]);
            return self::pair(self::APPS[$pkg] ?? [$pkg, 'referral']);
        }

        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));
        if ($host === '') {
            return self::DIRECT;
        }
        $host = preg_replace('/^(www\.|m\.|l\.|lm\.|mobile\.)/', '', $host);

        foreach (self::HOSTS as $re => $pair) {
            if (preg_match($re, $host)) {
                return self::pair($pair);
            }
        }

        return ['source' => mb_substr($host, 0, 100), 'medium' => 'referral'];
    }

    private static function pair(array $p): array
    {
        return ['source' => $p[0], 'medium' => $p[1]];
    }

    private static function clean(mixed $s, int $len): ?string
    {
        if (!is_string($s)) {
            return null;
        }
        $s = mb_strtolower(trim(preg_replace('/\s+/', ' ', $s)));

        return $s === '' ? null : mb_substr($s, 0, $len);
    }
}
