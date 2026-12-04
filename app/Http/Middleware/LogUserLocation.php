<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\UserLocation;
use App\Models\UserVisit;
use App\Models\Visitor;
use App\Models\VisitorPageview;
use App\Services\IpInfoLookup;
use App\Support\TrafficSource;

/**
 * Visitor log behind /users.
 *
 * Location (per IP, user_locations): ipinfo is called only for an IP we have
 * never seen; every later lookup reads the stored row. ipinfo is paid, so this
 * is the only place it is called.
 *
 * Identity (per browser, visitors): a random id in the dsd_vid cookie (400 days).
 * A visit starts on the first page view and lasts 4 hours (dsd_visit cookie holds
 * "visitorId:visitId:visitNo"). The visit number is put on the request as the
 * `dsd_visit_no` attribute, so views can treat returning visitors differently
 * (the push prompt asks from visit 2). Coming back after that = visit 2, 3, … whatever the IP —
 * so travelling users and changing mobile IPs no longer look like new people.
 * Every page view inside a visit goes to visitor_pageviews; forms copy the
 * visitor id (FormSubmission / PropertyInquiry) so a lead shows its journey.
 *
 * Browsers that refuse cookies (and cookieless bots that pass the UA filter) are
 * matched to a visitor with the same IP + user agent seen in the last 4 hours.
 *
 * Each visit stores where it came from (source / medium / campaign / content /
 * term, see App\Support\TrafficSource): UTMs on the landing URL, else ad click
 * ids, else the referrer. A tagged link opened inside a visit that started
 * untagged (e.g. a newsletter click during a visit) re-tags that visit.
 *
 * Tracking must never break a page: every failure is reported and swallowed.
 */
class LogUserLocation
{
    /** IPs we never log (localhost + office). */
    private const SKIP_IPS = ['127.0.0.1', '::1', '103.226.203.31'];

    /** Back-office and data endpoints are not visits. */
    private const SKIP_PATHS = [
        'admin', 'admin/*', 'users', 'locations/*', 'run-route-cache', 'api/*',
        'push/*', 'seller/*', 'blog-editor/*', 'livewire/*', '_debugbar/*',
    ];

    /** A new visit starts this long after the previous one began. */
    public const VISIT_GAP_MINUTES = 240;

    private const VISIT_COOKIE = 'dsd_visit';

    /** 400 days — the most Chrome keeps a cookie. */
    private const VID_MINUTES = 400 * 24 * 60;

    private const BOT_UA = '/bot|crawl|spider|slurp|preview|headless|python|curl|wget|httpclient|java\/|go-http|okhttp|axios|node-fetch|facebookexternalhit|lighthouse|pingdom|uptime|monitor|scan/i';

    public function __construct(private IpInfoLookup $ipInfo)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if ($this->shouldTrack($request)) {
            try {
                $this->track($request);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $next($request);
    }

    private function shouldTrack(Request $request): bool
    {
        if (!$request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }
        if ($request->is(...self::SKIP_PATHS)) {
            return false;
        }
        $ip = $request->ip();

        return $ip && !in_array($ip, self::SKIP_IPS, true);
    }

    private function track(Request $request): void
    {
        $ip   = $request->ip();
        $ua   = (string) $request->userAgent();
        $page = mb_substr($request->fullUrl(), 0, 2000);
        $path = mb_substr($request->getRequestUri(), 0, 1000);
        $now  = now();

        $isBot = $ua === '' || preg_match(self::BOT_UA, $ua);

        // Fast path: inside a visit we already know → just the page view.
        if (!$isBot && ($session = $this->session($request))) {
            [$visitorId, $visitId, $visitNo] = $session;
            if ($visitNo) {
                $request->attributes->set('dsd_visit_no', $visitNo);
            }
            VisitorPageview::create([
                'visitor_id' => $visitorId, 'user_visit_id' => $visitId, 'path' => $path, 'created_at' => $now,
            ]);
            if ($this->hasTags($request)) {
                $attr = TrafficSource::detect($request->query(), $this->externalReferrer($request));
                UserVisit::where('id', $visitId)->where('visitor_id', $visitorId)->where('tagged', false)->update($attr);
            }
            return;
        }

        // Location for this IP (also logs bots, as before, so the "new IP" numbers stay comparable).
        $location = $this->location($ip, $page);

        if ($isBot) {
            return;
        }

        $uaHash = substr(md5($ua), 0, 8);
        $cutoff = $now->copy()->subMinutes(self::VISIT_GAP_MINUTES);
        $vid    = $this->cookieVid($request);

        $visitor = $vid ? Visitor::where('vid', $vid)->first() : null;

        if (!$visitor && !$vid) {
            $visitor = Visitor::where('last_ip', $ip)->where('ua_hash', $uaHash)
                ->where('last_visit_at', '>', $cutoff)
                ->orderByDesc('last_visit_at')
                ->first();
        }

        $referrer = $this->externalReferrer($request);
        $attr     = TrafficSource::detect($request->query(), $referrer);

        if (!$visitor) {
            $visitor = $this->newVisitor($vid ?: bin2hex(random_bytes(16)), $ip, $uaHash, $ua, $page, $location, $now);
            $visit = $this->startVisit($visitor, 1, $ip, $page, $referrer, $attr, $location, $now);
        } else {
            $won = DB::table('visitors')
                ->where('id', $visitor->id)
                ->where('last_visit_at', '<=', $cutoff)
                ->update([
                    'visit_count'   => DB::raw('visit_count + 1'),
                    'last_visit_at' => $now,
                    'last_ip'       => $ip,
                    'ua_hash'       => $uaHash,
                    'country'       => $location?->country ?? $visitor->country,
                    'city'          => $location?->city ?? $visitor->city,
                    'updated_at'    => $now,
                ]);

            if ($won === 1) {
                $visit = $this->startVisit($visitor, (int) $visitor->visit_count + 1, $ip, $page, $referrer, $attr, $location, $now);
            } else {
                // Still inside its current visit (cookie lost, or a parallel request started it).
                $visit = UserVisit::where('visitor_id', $visitor->id)->orderByDesc('id')->first()
                    ?? $this->startVisit($visitor, (int) $visitor->visit_count, $ip, $page, $referrer, $attr, $location, $now);
            }
            $visitor->refresh();
        }

        VisitorPageview::create([
            'visitor_id' => $visitor->id, 'user_visit_id' => $visit->id, 'path' => $path, 'created_at' => $now,
        ]);

        $request->attributes->set('dsd_visit_no', (int) $visit->visit_no);

        // dsd_visit expires 4 h after the visit began, so the next request after that starts a new visit.
        $left = max(1, self::VISIT_GAP_MINUTES - (int) floor($visit->created_at->diffInSeconds($now) / 60));
        cookie()->queue(cookie(Visitor::COOKIE, $visitor->vid, self::VID_MINUTES));
        cookie()->queue(cookie(self::VISIT_COOKIE, $visitor->id . ':' . $visit->id . ':' . $visit->visit_no, $left));
    }

    /** @return array{0:int,1:int,2:?int}|null  visitNo is null on cookies set before it was added */
    private function session(Request $request): ?array
    {
        $v = $request->cookie(self::VISIT_COOKIE);
        if (is_string($v) && preg_match('/^(\d+):(\d+)(?::(\d+))?$/', $v, $m) && $this->cookieVid($request)) {
            return [(int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : null];
        }

        return null;
    }

    private function cookieVid(Request $request): ?string
    {
        $vid = $request->cookie(Visitor::COOKIE);

        return is_string($vid) && preg_match('/^[a-f0-9]{32}$/', $vid) ? $vid : null;
    }

    private function externalReferrer(Request $request): ?string
    {
        $ref = (string) $request->headers->get('referer');
        if ($ref === '') {
            return null;
        }
        $host = parse_url($ref, PHP_URL_HOST);
        if ($host && Str::endsWith($host, $request->getHost())) {
            return null; // internal navigation, not a source
        }

        return mb_substr($ref, 0, 500);
    }

    private function newVisitor(string $vid, string $ip, string $uaHash, string $ua, string $page, ?UserLocation $location, $now): Visitor
    {
        try {
            return Visitor::create([
                'vid'           => $vid,
                'visit_count'   => 1,
                'first_seen_at' => $now,
                'last_visit_at' => $now,
                'first_page'    => $page,
                'last_ip'       => $ip,
                'ua_hash'       => $uaHash,
                'country'       => $location?->country,
                'city'          => $location?->city,
                'device'        => preg_match('/mobile|android|iphone|ipad/i', $ua) ? 'mobile' : 'desktop',
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return Visitor::where('vid', $vid)->firstOrFail(); // parallel first request won
            }
            throw $e;
        }
    }

    /** Landing URL carries UTMs or an ad click id. */
    private function hasTags(Request $request): bool
    {
        foreach (['utm_source', 'gclid', 'gbraid', 'wbraid', 'msclkid'] as $k) {
            if ($request->query($k)) {
                return true;
            }
        }

        return false;
    }

    private function startVisit(Visitor $visitor, int $no, string $ip, string $page, ?string $referrer, array $attr, ?UserLocation $location, $now): UserVisit
    {
        return UserVisit::create($attr + [
            'visitor_id'       => $visitor->id,
            'user_location_id' => $location?->id,
            'ip'               => $ip,
            'country'          => $location?->country,
            'city'             => $location?->city,
            'page'             => $page,
            'referrer'         => $referrer,
            'visit_no'         => $no,
            'created_at'       => $now,
        ]);
    }

    /** Stored location for this IP; ipinfo only when the IP is new. */
    private function location(string $ip, string $page): ?UserLocation
    {
        if ($row = UserLocation::where('ip', $ip)->first()) {
            return $row;
        }

        $data = $this->ipInfo->lookup($ip);
        if (!$data) {
            return null;
        }

        // Two parallel first requests can both get here; the loser hits the unique `ip` key.
        try {
            return UserLocation::create([
                'ip'      => $ip,
                'city'    => $data['city'],
                'region'  => $data['region'],
                'country' => $data['country'],
                'page'    => $page,
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return UserLocation::where('ip', $ip)->first();
            }
            throw $e;
        }
    }
}
