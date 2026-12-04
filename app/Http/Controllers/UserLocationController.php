<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserLocation;
use App\Models\UserVisit;
use App\Models\Visitor;
use App\Models\FormSubmission;
use App\Models\ValuationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class UserLocationController extends Controller
{
    /**
     * 1. Main View with Filter Data
     */
    public function index()
    {
        if (request('pass') !== 'dsd26') {
            abort(403, 'Unauthorized');
        }
        // Requirement: Country selector only IN and US.
        // We look for both full names and codes to be safe.
        $targetCountries = ['India', 'IN', 'United States', 'US', 'USA'];
        
        $countries = UserLocation::select('country')
            ->distinct()
            ->whereIn('country', $targetCountries)
            ->orderBy('country')
            ->pluck('country');

        // Requirement: State only India's states.
        $regions = UserLocation::select('region')
            ->distinct()
            ->where(function($q) {
                $q->where('country', 'India')->orWhere('country', 'IN');
            })
            ->orderBy('region')
            ->pluck('region');

        // Requirement: Cities - India's famous cities AND Uttar Pradesh's all cities.
        // Defining a list of "Famous" cities (you can expand this).
        $famousCities = [
            'Mumbai', 'Delhi', 'New Delhi', 'Bangalore', 'Bengaluru', 
            'Hyderabad', 'Chennai', 'Kolkata', 'Pune', 'Jaipur', 'Ahmedabad', 'Surat'
        ];

        $cities = UserLocation::select('city')
            ->distinct()
            ->where(function($q) {
                $q->where('country', 'India')->orWhere('country', 'IN');
            })
            ->where(function($query) use ($famousCities) {
                $query->where('region', 'Uttar Pradesh')
                      ->orWhereIn('city', $famousCities);
            })
            ->orderBy('city')
            ->pluck('city');

        $valuation_leads = ValuationLog::latest()->take(50)->get();
        return view('locations.index', compact('countries', 'regions', 'cities', 'valuation_leads'));
    }

    /**
     * 2. Main DataTable API (Server-side)
     */
    public function getData(Request $request)
    {
        $query = $this->buildFilterQuery($request);

        $totalRecords = UserLocation::where('country', 'IN')->count();
        $filteredRecords = $query->count();

        // Sorting Logic
        // Columns indexed by DataTables
        $columns = ['id', 'ip', 'page', 'city', 'region', 'country', 'created_at'];
        
        if ($request->has('order')) {
            $columnIndex = $request->input('order.0.column');
            $columnName = $columns[$columnIndex] ?? 'created_at';
            $dir = $request->input('order.0.dir');
            $query->orderBy($columnName, $dir);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // Pagination
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $data = $query->get();

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data
        ]);
    }

    /**
     * 3. Chart Data API (Supports Day/Month View)
     */
    public function getChartData(Request $request)
    {
        // Apply same filters to charts so they reflect the dashboard state
        $query = $this->buildFilterQuery($request);
        
        // Clone query for location stats
        $locationQuery = clone $query;

        // --- Time Series Data ---
        $groupBy = $request->input('group_by', 'day'); // 'day' or 'month'

        if ($groupBy === 'month') {
            // Group by Month (YYYY-MM)
            $timeData = $query->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as date, count(*) as count")
                ->groupBy('date')
                ->orderBy('date', 'ASC')
                ->get();
        } else {
            // Group by Day (YYYY-MM-DD)
            $timeData = $query->selectRaw("DATE(created_at) as date, count(*) as count")
                ->groupBy('date')
                ->orderBy('date', 'ASC')
                ->limit(60) // Limit to last 60 days if viewing daily to avoid clutter
                ->get();
        }

        // --- Top Countries Data ---
        $countries = $locationQuery->select('country', DB::raw('count(*) as total'))
            ->groupBy('country')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'time_data' => $timeData,
            'countries' => $countries
        ]);
    }

    /**
     * 4. Date-wise Summary Table API
     * Displays data date-wise below the main table with sorting.
     */
    public function getDailySummary(Request $request)
    {
        $query = $this->buildFilterQuery($request);

        // Group by Date and Count
        $data = $query->selectRaw("DATE(created_at) as date, count(*) as total_leads")
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        // We return full data here and let DataTables (client-side) handle sorting/paging 
        // for the summary table since daily rows are usually manageable (< 365/year).
        return response()->json(['data' => $data]);
    }

    /**
     * 5. URL-level Daily Stats (for heatmap grid)
     */
    public function getUrlDailyStats(Request $request)
    {
        $days = (int) $request->input('days', 30);
        $days = min(max($days, 7), 90);

        $from = Carbon::now()->subDays($days - 1)->startOfDay();

        // mode=new  → first-ever landing page per IP (user_locations, full history)
        // mode=all  → every visit incl. returning ones (cookie visitors, from 4 Dec 2026)
        $source = $request->input('mode') === 'all'
            ? UserVisit::query()->whereNotNull('visitor_id')
            : UserLocation::query();

        $rows = $source->select('page', DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as visits'))
            ->where('country', '=', 'IN')
            ->where('created_at', '>=', $from)
            ->groupBy('page', 'date')
            ->orderBy('page')
            ->get();

        // Column dates come from the server (app timezone = IST), not the
        // browser: the browser's toISOString() is UTC, which dropped "today"
        // before 05:30 IST.
        $dates = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dates[] = Carbon::today()->subDays($i)->toDateString();
        }

        return response()->json(['dates' => $dates, 'rows' => $rows]);
    }

    /**
     * 6. Returning visitors (India), by browser cookie: new vs returning visits
     *    per day, visit buckets, and the visitors who came back most with each
     *    visit's landing page, source and page count, plus any form they sent.
     *    Shows IPs and lead names, so it needs the same pass as /users.
     */
    public function getReturning(Request $request)
    {
        if ($request->input('pass') !== 'dsd26') {
            abort(403, 'Unauthorized');
        }

        $days = min(max((int) $request->input('days', 30), 1), 90);
        $from = Carbon::today()->subDays($days - 1);

        $daily = UserVisit::selectRaw("
                DATE(created_at) as date,
                COUNT(*) as visits,
                SUM(visit_no = 1) as new_visits,
                SUM(visit_no > 1) as returning_visits,
                COUNT(DISTINCT CASE WHEN visit_no > 1 THEN visitor_id END) as returning_people
            ")
            ->whereNotNull('visitor_id')
            ->where('country', 'IN')
            ->where('created_at', '>=', $from)
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        $buckets = Visitor::selectRaw("
                SUM(visit_count = 1) as once,
                SUM(visit_count = 2) as twice,
                SUM(visit_count BETWEEN 3 AND 4) as three_four,
                SUM(visit_count >= 5) as five_plus
            ")
            ->where('country', 'IN')
            ->first();

        $top = Visitor::select('id', 'last_ip', 'city', 'device', 'visit_count', 'first_seen_at', 'last_visit_at')
            ->where('country', 'IN')
            ->where('visit_count', '>', 1)
            ->where('last_visit_at', '>=', $from)
            ->orderByDesc('visit_count')
            ->orderByDesc('last_visit_at')
            ->limit(200)
            ->get();

        $ids = $top->pluck('id');

        $visits = UserVisit::whereIn('visitor_id', $ids)
            ->withCount('pageviews')
            ->orderBy('created_at')
            ->get(['id', 'visitor_id', 'page', 'referrer', 'visit_no', 'city', 'created_at'])
            ->groupBy('visitor_id');

        $leads = FormSubmission::whereIn('visitor_id', $ids)
            ->get(['id', 'visitor_id', 'name', 'source_form', 'created_at'])
            ->groupBy('visitor_id');

        $top->each(function ($row) use ($visits, $leads) {
            $row->visits_log = ($visits[$row->id] ?? collect())->map(fn ($v) => [
                'no'    => $v->visit_no,
                'at'    => $v->created_at->format('Y-m-d H:i:s'),
                'page'  => $v->page,
                'from'  => $v->referrer ? (parse_url($v->referrer, PHP_URL_HOST) ?: $v->referrer) : null,
                'pages' => $v->pageviews_count,
                'city'  => $v->city,
            ])->values();
            $row->leads = ($leads[$row->id] ?? collect())->map(fn ($l) => [
                'name' => $l->name,
                'form' => $l->form_label,
                'at'   => $l->created_at->format('Y-m-d H:i'),
            ])->values();
        });

        return response()->json([
            'daily'   => $daily,
            'buckets' => $buckets,
            'top'     => $top,
        ]);
    }

    /**
     * 7. Marketing sources (India): visits and leads per source / medium / campaign.
     *
     * Visits come from user_visits (source fields set by LogUserLocation from UTMs,
     * ad click ids or the referrer). Leads = form submissions + property inquiries
     * (visitor_id) + WhatsApp / phone / email clicks (visitor_events), each credited
     * to the visit it happened in; if that visit was direct, to the visitor's latest
     * non-direct visit in the 30 days before (GA's "last non-direct click").
     * WhatsApp taps inside the newsletter email itself (newsletter_clicks) are added
     * to the newsletter rows. Needs the /users pass.
     */
    public function getSources(Request $request)
    {
        if ($request->input('pass') !== 'dsd26') {
            abort(403, 'Unauthorized');
        }

        $days   = min(max((int) $request->input('days', 30), 1), 90);
        $from   = Carbon::today()->subDays($days - 1);
        $levels = [
            'source'        => ['source'],
            'source_medium' => ['source', 'medium'],
            'campaign'      => ['source', 'medium', 'campaign'],
            'content'       => ['source', 'medium', 'campaign', 'content'],
        ];
        $groupKey = array_key_exists($request->input('group'), $levels) ? $request->input('group') : 'source_medium';
        $cols     = $levels[$groupKey];
        $tagged   = $request->boolean('tagged');

        $none = fn ($c) => $c === 'source' || $c === 'medium' ? '(unknown)' : '(none)';
        $keyOf = function ($row) use ($cols, $none) {
            return implode("\x1f", array_map(fn ($c) => ($row->$c ?? null) === null || $row->$c === '' ? $none($c) : $row->$c, $cols));
        };

        // ── Visits ──
        $pv = DB::table('visitor_pageviews')->select('user_visit_id', DB::raw('COUNT(*) as n'))
            ->where('created_at', '>=', $from)->groupBy('user_visit_id');

        $visitRows = DB::table('user_visits as v')
            ->leftJoinSub($pv, 'pv', 'pv.user_visit_id', '=', 'v.id')
            ->whereNotNull('v.visitor_id')
            ->where('v.country', 'IN')
            ->where('v.created_at', '>=', $from)
            ->when($tagged, fn ($q) => $q->where('v.tagged', true))
            ->select(array_map(fn ($c) => "v.$c", $cols))
            ->selectRaw('COUNT(*) as visits, COUNT(DISTINCT v.visitor_id) as people, SUM(v.visit_no = 1) as new_visits, COALESCE(SUM(pv.n), 0) as pageviews')
            ->groupBy(array_map(fn ($c) => "v.$c", $cols))
            ->get();

        $rows = [];
        $blank = fn ($r) => [
            'visits' => 0, 'people' => 0, 'new_visits' => 0, 'pageviews' => 0,
            'forms' => 0, 'whatsapp' => 0, 'phone' => 0, 'email' => 0, 'email_wa' => 0, 'lead_people' => [],
        ] + array_combine($cols, array_map(fn ($c) => ($r->$c ?? null) ?: $none($c), $cols));

        foreach ($visitRows as $r) {
            $k = $keyOf($r);
            $rows[$k] = $blank($r);
            foreach (['visits', 'people', 'new_visits', 'pageviews'] as $f) {
                $rows[$k][$f] = (int) $r->$f;
            }
        }

        // ── Leads ──
        $leads = collect();
        foreach (FormSubmission::whereNotNull('visitor_id')->where('created_at', '>=', $from)->get(['visitor_id', 'created_at']) as $f) {
            $leads->push(['visitor_id' => (int) $f->visitor_id, 'visit_id' => null, 'type' => 'forms', 'at' => $f->created_at]);
        }
        foreach (\App\Models\PropertyInquiry::whereNotNull('visitor_id')->where('created_at', '>=', $from)->get(['visitor_id', 'created_at']) as $f) {
            $leads->push(['visitor_id' => (int) $f->visitor_id, 'visit_id' => null, 'type' => 'forms', 'at' => $f->created_at]);
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('visitor_events')) {
            foreach (DB::table('visitor_events')->where('created_at', '>=', $from)->get(['visitor_id', 'user_visit_id', 'type', 'created_at']) as $e) {
                $leads->push(['visitor_id' => (int) $e->visitor_id, 'visit_id' => $e->user_visit_id ? (int) $e->user_visit_id : null, 'type' => $e->type, 'at' => Carbon::parse($e->created_at)]);
            }
        }

        $visitsBy = UserVisit::whereIn('visitor_id', $leads->pluck('visitor_id')->unique()->values())
            ->where('created_at', '>=', $from->copy()->subDays(30))
            ->orderByDesc('created_at')
            ->get(['id', 'visitor_id', 'country', 'created_at', 'source', 'medium', 'campaign', 'content', 'tagged'])
            ->groupBy('visitor_id');

        foreach ($leads as $l) {
            $list = ($visitsBy[$l['visitor_id']] ?? collect())->filter(fn ($v) => $v->created_at->lte($l['at']->copy()->addSeconds(5)))->values();
            $visit = $l['visit_id'] ? ($list->firstWhere('id', $l['visit_id']) ?? $list->first()) : $list->first();
            if (!$visit || $visit->country !== 'IN') {
                continue;
            }
            if ($visit->medium === '(none)') {
                $visit = $list->first(fn ($v) => $v->medium !== '(none)' && $v->medium !== null
                    && $v->created_at->lt($visit->created_at) && $v->created_at->gte($l['at']->copy()->subDays(30))) ?? $visit;
            }
            if ($tagged && !$visit->tagged) {
                continue;
            }
            $k = $keyOf($visit);
            $rows[$k] ??= $blank($visit);
            $rows[$k][$l['type']]++;
            $rows[$k]['lead_people'][$l['visitor_id']] = true;
        }

        // WhatsApp taps inside the newsletter email (they skip the website)
        if (\Illuminate\Support\Facades\Schema::hasTable('newsletter_clicks')) {
            $nl = DB::table('newsletter_clicks as k')->join('newsletter_campaigns as c', 'c.id', '=', 'k.campaign_id')
                ->where('k.created_at', '>=', $from)->where('k.likely_bot', false)
                ->where('k.url', 'like', 'https://wa.me/%')
                ->select('c.week', 'k.label', DB::raw('COUNT(*) as n'))->groupBy('c.week', 'k.label')->get();
            foreach ($nl as $n) {
                $r = (object) ['source' => 'newsletter', 'medium' => 'email', 'campaign' => strtolower($n->week), 'content' => $n->label ?: null];
                $k = $keyOf($r);
                $rows[$k] ??= $blank($r);
                $rows[$k]['email_wa'] += (int) $n->n;
            }
        }

        $out = collect($rows)->map(function ($r) {
            $r['leads']       = $r['forms'] + $r['whatsapp'] + $r['phone'] + $r['email'] + $r['email_wa'];
            $r['lead_people'] = count($r['lead_people']);
            $r['lead_rate']   = $r['people'] ? round(100 * $r['lead_people'] / $r['people'], 2) : null;
            $r['pages_per_visit'] = $r['visits'] ? round($r['pageviews'] / $r['visits'], 1) : null;
            return $r;
        })->sortByDesc(fn ($r) => [$r['leads'], $r['visits']])->values();

        return response()->json([
            'columns' => $cols,
            'from'    => $from->toDateString(),
            'rows'    => $out,
        ]);
    }

    /**
     * Helper: Common Filter Logic
     */
    private function buildFilterQuery(Request $request)
    {
        // /users shows India only (user, 5 Dec 2026)
        $query = UserLocation::query()->where('country', 'IN');
        if ($request->region) {
            $query->where('region', $request->region);
        }
        if ($request->city) {
            $query->where('city', $request->city);
        }

        if ($request->date_range) {
            switch ($request->date_range) {
                case 'today':
                    $query->whereDate('created_at', Carbon::today());
                    break;
                case 'last_week':
                    $query->whereBetween('created_at', [Carbon::now()->subWeek(), Carbon::now()]);
                    break;
                case 'last_month':
                    $query->whereBetween('created_at', [Carbon::now()->subMonth(), Carbon::now()]);
                    break;
            }
        }
        
        // Search Logic
        if ($searchValue = $request->input('search.value')) {
             $query->where(function($q) use ($searchValue) {
                $q->where('city', 'like', "%{$searchValue}%")
                  ->orWhere('region', 'like', "%{$searchValue}%")
                  ->orWhere('page', 'like', "%{$searchValue}%")
                  ->orWhere('ip', 'like', "%{$searchValue}%");
            });
        }

        return $query;
    }
}