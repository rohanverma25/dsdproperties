<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\UserLocation;
use App\Models\UserVisit;
use App\Services\IpInfoLookup;

/**
 * Visitor log for /users.
 *
 * - First visit from an IP: ipinfo lookup (paid, so only here), one row in
 *   user_locations, plus visit #1 in user_visits.
 * - Same IP again 4 hours or more after its last visit began: a new visit.
 *   Location comes from the user_locations row (no ipinfo call); visit_count
 *   goes up and the landing page is stored in user_visits.
 * - Inside the 4-hour window nothing is written. A 4-hour cookie spares the DB
 *   lookup on every page view of the same visit.
 *
 * Tracking must never break a page, so every failure here is reported and swallowed.
 */
class LogUserLocation
{
    /** IPs we never log (localhost + office). */
    private const SKIP_IPS = ['127.0.0.1', '::1', '103.226.203.31'];

    /** A new visit starts this long after the previous one began. */
    public const VISIT_GAP_MINUTES = 240;

    private const COOKIE = 'dsd_visit';

    /** Crawlers come back on their own schedule; don't count those as returning visitors. */
    private const BOT_UA = '/bot|crawl|spider|slurp|preview|headless|python|curl|wget|httpclient|java\/|go-http|facebookexternalhit|lighthouse|pingdom|uptime/i';

    public function __construct(private IpInfoLookup $ipInfo)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (!$request->hasCookie(self::COOKIE)) {
            $ip = $request->ip();

            if ($ip && !in_array($ip, self::SKIP_IPS, true)) {
                try {
                    $this->track($request, $ip);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            cookie()->queue(cookie(self::COOKIE, '1', self::VISIT_GAP_MINUTES));
        }

        return $next($request);
    }

    private function track(Request $request, string $ip): void
    {
        $page = mb_substr($request->fullUrl(), 0, 2000);
        $now  = now();

        $location = UserLocation::where('ip', $ip)->first();

        if (!$location) {
            $this->firstVisit($ip, $page, $now);
            return;
        }

        if (preg_match(self::BOT_UA, (string) $request->userAgent())) {
            return;
        }

        // Atomic: only one of several parallel requests can start the new visit.
        $cutoff = $now->copy()->subMinutes(self::VISIT_GAP_MINUTES);
        $won = DB::table('user_locations')
            ->where('id', $location->id)
            ->whereRaw('COALESCE(last_visit_at, created_at) <= ?', [$cutoff])
            ->update([
                'visit_count'   => DB::raw('visit_count + 1'),
                'last_visit_at' => $now,
                'updated_at'    => $now,
            ]);

        if ($won !== 1) {
            return; // still inside the current visit
        }

        UserVisit::create([
            'user_location_id' => $location->id,
            'ip'               => $ip,
            'country'          => $location->country,
            'city'             => $location->city,
            'page'             => $page,
            'visit_no'         => (int) $location->visit_count + 1,
            'created_at'       => $now,
        ]);
    }

    private function firstVisit(string $ip, string $page, $now): void
    {
        $data = $this->ipInfo->lookup($ip);

        if (!$data) {
            return;
        }

        // Two parallel first requests from one visitor can both get here; the second
        // insert then hits the unique `ip` key (MySQL 1062), which means "already logged".
        try {
            $location = UserLocation::create([
                'ip'            => $ip,
                'city'          => $data['city'],
                'region'        => $data['region'],
                'country'       => $data['country'],
                'page'          => $page,
                'visit_count'   => 1,
                'last_visit_at' => $now,
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return;
            }
            throw $e;
        }

        UserVisit::create([
            'user_location_id' => $location->id,
            'ip'               => $ip,
            'country'          => $location->country,
            'city'             => $location->city,
            'page'             => $page,
            'visit_no'         => 1,
            'created_at'       => $now,
        ]);
    }
}
