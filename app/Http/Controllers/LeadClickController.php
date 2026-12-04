<?php

namespace App\Http\Controllers;

use App\Models\UserVisit;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * POST /t/lc — a WhatsApp / phone / email link was clicked on the site
 * (sent with navigator.sendBeacon by partials/lead-click-beacon).
 *
 * Stored in visitor_events against the browser's visitor and current visit, so
 * the /users "Marketing sources" card can count these leads per source /
 * campaign next to form submissions. Only browsers with our dsd_vid cookie
 * count (bots without cookies are ignored). The same click type on the same page
 * within 60 s is stored once. Always answers 204: tracking never shows errors.
 */
class LeadClickController extends Controller
{
    private const TYPES = ['whatsapp', 'phone', 'email'];

    public function store(Request $request)
    {
        try {
            $type = (string) $request->input('t');
            $vid  = $request->cookie(Visitor::COOKIE);
            if (!in_array($type, self::TYPES, true) || !is_string($vid) || !preg_match('/^[a-f0-9]{32}$/', $vid)) {
                return response()->noContent();
            }

            $visitorId = Visitor::where('vid', $vid)->value('id');
            if (!$visitorId) {
                return response()->noContent();
            }

            // Current visit from the dsd_visit cookie ("visitorId:visitId:visitNo"), else the latest one.
            $visitId = null;
            if (preg_match('/^(\d+):(\d+)/', (string) $request->cookie('dsd_visit'), $m) && (int) $m[1] === (int) $visitorId) {
                $visitId = (int) $m[2];
            }
            $visitId ??= UserVisit::where('visitor_id', $visitorId)->orderByDesc('id')->value('id');

            $path = mb_substr($this->path((string) $request->input('p')), 0, 500);

            $dupe = DB::table('visitor_events')
                ->where('visitor_id', $visitorId)->where('type', $type)->where('path', $path)
                ->where('created_at', '>', now()->subSeconds(60))
                ->exists();
            if ($dupe) {
                return response()->noContent();
            }

            DB::table('visitor_events')->insert([
                'visitor_id'    => $visitorId,
                'user_visit_id' => $visitId,
                'type'          => $type,
                'path'          => $path,
                'target'        => mb_substr($this->target((string) $request->input('h')), 0, 300) ?: null,
                'label'         => mb_substr(trim(preg_replace('/\s+/', ' ', (string) $request->input('l'))), 0, 120) ?: null,
                'created_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->noContent();
    }

    /** Page path + query (no host). */
    private function path(string $url): string
    {
        $p = parse_url($url);
        if (!$p || empty($p['path'])) {
            return '/';
        }

        return $p['path'] . (isset($p['query']) ? '?' . $p['query'] : '');
    }

    /** The number / address only — never the pre-filled WhatsApp message. */
    private function target(string $href): string
    {
        if (preg_match('#^(tel|mailto):([^?]+)#i', $href, $m)) {
            return strtolower($m[1]) . ':' . rawurldecode($m[2]);
        }
        $p = parse_url($href);
        if (!empty($p['host'])) {
            $phone = $p['path'] ?? '';
            if (!empty($p['query'])) {
                parse_str($p['query'], $q);
                $phone .= isset($q['phone']) ? '/' . $q['phone'] : '';
            }
            return $p['host'] . $phone;
        }

        return '';
    }
}
