<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead Data Management</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.2.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap5.min.css" rel="stylesheet">

    <style>
        body { background-color: #f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); margin-bottom: 1.5rem; }
        .card-header { background-color: #fff; border-bottom: 1px solid #e2e8f0; font-weight: 600; }
        .chart-container { position: relative; height: 300px; width: 100%; }
        .filter-label { font-size: 0.85rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem; }
        /* Select2 Tweaks */
        .select2-container .select2-selection--single { height: 38px !important; border: 1px solid #ced4da; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px !important; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px !important; }
    </style>
</head>
<body class="p-3">

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-primary fw-bold">Analytics Dashboard</h3>
        <div>
            <span class="badge bg-white text-dark border px-3 py-2 rounded-pill shadow-sm">
                Total Filtered: <span id="filtered_count_display" class="fw-bold text-primary">0</span>
            </span>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body bg-white rounded">
            <div class="row g-3">
                <div class="col-md-4 col-sm-6">
                    <label class="filter-label">State (India Only)</label>
                    <select id="filter_region" class="form-select select2">
                        <option value="">All States</option>
                        @foreach($regions as $region) <option value="{{ $region }}">{{ $region }}</option> @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-sm-6">
                    <label class="filter-label">City (Famous + UP)</label>
                    <select id="filter_city" class="form-select select2">
                        <option value="">All Cities</option>
                        @foreach($cities as $city) <option value="{{ $city }}">{{ $city }}</option> @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-sm-6">
                    <label class="filter-label">Date Range</label>
                    <select id="filter_date" class="form-select select2">
                        <option value="">All Time</option>
                        <option value="today">Today</option>
                        <option value="last_week">Last Week</option>
                        <option value="last_month">Last Month</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Lead Trends (India)</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="chart_view" id="view_day" value="day" checked>
                        <label class="btn btn-outline-primary" for="view_day">Daily</label>

                        <input type="radio" class="btn-check" name="chart_view" id="view_month" value="month">
                        <label class="btn btn-outline-primary" for="view_month">Monthly</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">Detailed Lead Data (India)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="locations_table" class="table table-hover table-bordered nowrap w-100">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>IP Address</th>
                            <th>Page URL</th> <th>City</th>
                            <th>Region</th>
                            <th>Country</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Date-wise Summary (India)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="summary_table" class="table table-striped table-bordered w-100">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Total Leads</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ── URL Traffic Heatmap ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">📊 Page URL Daily Traffic</span>
            <div class="d-flex align-items-center gap-2">
                <select id="heatmap_mode" class="form-select form-select-sm" style="width:auto;" title="New visitors = first visit of an IP. All visits = every visit of a browser (4 h+ gap), incl. returning ones, recorded from 4 Dec 2026.">
                    <option value="new" selected>New visitors</option>
                    <option value="all">All visits (incl. returning)</option>
                </select>
                <select id="heatmap_days" class="form-select form-select-sm" style="width:auto;">
                    <option value="7">Last 7 days</option>
                    <option value="14">Last 14 days</option>
                    <option value="30" selected>Last 30 days</option>
                    <option value="60">Last 60 days</option>
                    <option value="90">Last 90 days</option>
                </select>
                <button id="reload_heatmap" class="btn btn-sm btn-outline-primary">↻ Refresh</button>
                <span class="badge bg-secondary" id="heatmap_url_count"></span>
            </div>
        </div>
        <div class="card-body p-0">
            <div id="heatmap_loading" class="text-center py-4 text-muted">Loading heatmap…</div>
            <div id="heatmap_container" style="overflow-x:auto;display:none;max-height:600px;overflow-y:auto;">
                <table id="heatmap_table" class="table table-bordered table-sm mb-0" style="font-size:12px;border-collapse:separate;border-spacing:0;"></table>
            </div>
            <div class="px-3 py-2 border-top" style="font-size:11px;color:#94a3b8;">
                ↑ going up (last 7d vs prev 7d) &nbsp;·&nbsp; ↓ going down &nbsp;·&nbsp; – no change &nbsp;·&nbsp; cells coloured by visit intensity &nbsp;·&nbsp; India only
            </div>
        </div>
    </div>

    {{-- ── Returning visitors ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">🔁 Returning Visitors (India)</span>
            <div class="d-flex align-items-center gap-2">
                <select id="ret_days" class="form-select form-select-sm" style="width:auto;">
                    <option value="7">Last 7 days</option>
                    <option value="30" selected>Last 30 days</option>
                    <option value="90">Last 90 days</option>
                </select>
                <button id="reload_ret" class="btn btn-sm btn-outline-primary">↻ Refresh</button>
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted mb-3" style="font-size:12px;">
                Visitors are counted by a browser cookie (not IP), so a person who travels or whose mobile IP changes is still the same visitor.
                A new visit starts 4 hours or more after the previous one began. Location comes from the stored IP table (ipinfo only for unseen IPs).
                Recording started 4 Dec 2026. Phone + laptop, incognito, cleared cookies and in-app browsers (WhatsApp/Instagram) count as separate visitors.
            </p>
            <div id="ret_buckets" class="d-flex flex-wrap gap-2 mb-3"></div>
            <div class="row g-3">
                <div class="col-lg-5">
                    <h6 class="fw-bold">Per day</h6>
                    <div style="max-height:420px;overflow-y:auto;">
                        <table class="table table-sm table-bordered mb-0" style="font-size:12.5px;">
                            <thead class="table-light" style="position:sticky;top:0;">
                                <tr><th>Date</th><th>Visits</th><th>New</th><th>Returning</th><th>Returning people</th></tr>
                            </thead>
                            <tbody id="ret_daily"><tr><td colspan="5" class="text-muted">Loading…</td></tr></tbody>
                        </table>
                    </div>
                </div>
                <div class="col-lg-7">
                    <h6 class="fw-bold">Who came back most <span class="text-muted fw-normal" id="ret_top_count"></span></h6>
                    <div style="max-height:420px;overflow-y:auto;">
                        <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                            <thead class="table-light" style="position:sticky;top:0;">
                                <tr><th>Visitor</th><th>Visits</th><th>Last visit</th><th>Each visit: landing page · source · pages seen</th></tr>
                            </thead>
                            <tbody id="ret_top"><tr><td colspan="5" class="text-muted">Loading…</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Marketing sources (UTM) ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">🎯 Marketing Sources &amp; Leads (India)</span>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="src_group" class="form-select form-select-sm" style="width:auto;">
                    <option value="source">By source</option>
                    <option value="source_medium" selected>By source / medium</option>
                    <option value="campaign">By campaign</option>
                    <option value="content">By campaign + content</option>
                </select>
                <select id="src_days" class="form-select form-select-sm" style="width:auto;">
                    <option value="1">Today</option>
                    <option value="7">Last 7 days</option>
                    <option value="30" selected>Last 30 days</option>
                    <option value="90">Last 90 days</option>
                </select>
                <label class="form-check-label small d-flex align-items-center gap-1" style="white-space:nowrap;">
                    <input type="checkbox" id="src_tagged" class="form-check-input m-0"> UTM links only
                </label>
                <button id="reload_src" class="btn btn-sm btn-outline-primary">↻ Refresh</button>
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted mb-2" style="font-size:12px;">
                Source = the UTM tags on the link people came in by; without UTMs it is guessed from the referrer (google / organic, chatgpt / ai, instagram / social…).
                WhatsApp and Instagram app browsers often send no referrer, so untagged links shared there show as <b>(direct)</b> — tag every link you share.
                <b>Leads</b> = forms + WhatsApp, phone and email clicks, credited to the visit they happened in (a direct visit passes the lead to the person's last non-direct visit in the 30 days before).
                <b>Lead %</b> = people with a lead ÷ people. Recording started 4 Dec 2026 (forms), 5 Dec 2026 (WhatsApp / phone clicks).
            </p>
            <div style="max-height:520px;overflow:auto;">
                <table class="table table-sm table-bordered table-hover mb-0" style="font-size:12.5px;">
                    <thead class="table-light" style="position:sticky;top:0;" id="src_head"></thead>
                    <tbody id="src_body"><tr><td class="text-muted">Loading…</td></tr></tbody>
                    <tfoot id="src_foot" style="font-weight:700;background:#f1f5f9;"></tfoot>
                </table>
            </div>

            <details class="mt-3">
                <summary class="fw-bold" style="cursor:pointer;">🔗 UTM link builder — make every marketing link here</summary>
                <div class="row g-2 mt-1" style="font-size:13px;">
                    <div class="col-md-4"><label class="filter-label">Page URL *</label><input id="utm_url" class="form-control form-control-sm" placeholder="https://dsdproperties.in/..." value="https://dsdproperties.in/"></div>
                    <div class="col-md-2"><label class="filter-label">Source * (where)</label><input id="utm_source" class="form-control form-control-sm" list="utm_sources" placeholder="instagram"></div>
                    <div class="col-md-2"><label class="filter-label">Medium * (type)</label><input id="utm_medium" class="form-control form-control-sm" list="utm_mediums" placeholder="social"></div>
                    <div class="col-md-2"><label class="filter-label">Campaign * (what)</label><input id="utm_campaign" class="form-control form-control-sm" placeholder="saumitra-launch-dec"></div>
                    <div class="col-md-2"><label class="filter-label">Content (which post / button)</label><input id="utm_content" class="form-control form-control-sm" placeholder="reel-1"></div>
                    <datalist id="utm_sources"><option>instagram</option><option>facebook</option><option>youtube</option><option>whatsapp</option><option>newsletter</option><option>google</option><option>linkedin</option><option>quora</option><option>sms</option><option>qr</option></datalist>
                    <datalist id="utm_mediums"><option>social</option><option>paid_social</option><option>cpc</option><option>email</option><option>broadcast</option><option>bio</option><option>story</option><option>print</option><option>referral</option></datalist>
                    <div class="col-12 d-flex gap-2 align-items-center">
                        <input id="utm_out" class="form-control form-control-sm" readonly placeholder="Fill the * fields">
                        <button id="utm_copy" class="btn btn-sm btn-primary" type="button">Copy</button>
                    </div>
                    <div class="col-12 text-muted" style="font-size:11.5px;">
                        Use small letters and hyphens, and keep the same words every time (instagram, not Insta / IG), or the report splits one source into many rows.
                        Examples — Instagram bio: instagram / bio / profile · Reel: instagram / social / it-city-reel-dec · WhatsApp broadcast: whatsapp / broadcast / wellness-dec-2 · Google Ads: google / cpc / saumitra-search.
                    </div>
                </div>
            </details>
        </div>
    </div>

    <div>
        <h3>Valuation Leads</h3>
        <p>Total Valuation Leads: <b>{{ $valuation_leads->count() }}</b></p>
       <table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Whatsapp</th>
            <th>Address</th>
            <th>Locality</th>
            <th>Type</th>
            <th>Area</th>
            <th>BHK</th>
            <th>Floor</th>
            <th>Year</th>
            <th>Min Price</th>
            <th>Max Price</th>
            <th>Mid Price</th>
            <th>Device</th>
            <th>Source</th>
            <th>Date</th>
        </tr>
    </thead>
    <tbody>
        @foreach($valuation_leads as $lead)
        @php
            $data = $lead->form_data ?? [];
            $valuation = $data['valuation'] ?? [];

            // Detect device
            $ua = $data['ua'] ?? '';
            $device = 'Desktop';
            if(stripos($ua, 'mobile') !== false) $device = 'Mobile';
            if(stripos($ua, 'iphone') !== false) $device = 'iPhone';

            // Extract source page
            $source = $data['page_url'] ?? '';
            
            // Highlight premium leads
            $isPremium = ($valuation['midTotal'] ?? 0) > 5000000;
        @endphp

        <tr style="{{ $isPremium ? 'background:#e6ffed;' : '' }}">
            <td>{{ $lead->id }}</td>

            <!-- WhatsApp Click -->
            <td>
                @if(!empty($lead->whatsapp_no))
                    @php
                        $message = "Hi 👋\n\n*Dheer this side from DSD Properties.*\n\nThanks for using our AI price estimation tool.\n\nCould you share your quick *feedback*? It helps us improve accuracy 🙏\n\nAlso, are you planning to *buy or sell property in Lucknow* right now?\n\nI can guide you with best options 👍";
                    @endphp

                    <a href="https://wa.me/{{ $lead->whatsapp_no }}?text={{ urlencode($message) }}" target="_blank">
                        {{ $lead->whatsapp_no }}
                    </a>
                @else
                    -
                @endif
            </td>

            <td>{{ $data['address'] ?? '-' }}</td>
            <td>{{ $valuation['localityName'] ?? '-' }}</td>
            <td>{{ ucfirst($data['type'] ?? '-') }}</td>
            <td>{{ $data['area'] ?? '-' }} sqft</td>

            <td>{{ $data['bhk'] ?? '-' }}</td>
            <td>{{ $data['flatFloor'] ?? ($data['floor'] ?? '-') }}</td>
            <td>{{ $data['flatYear'] ?? ($data['year'] ?? '-') }}</td>

         <td>
    ₹{{ ($valuation['minTotal'] ?? 0) >= 10000000 
        ? round($valuation['minTotal'] / 10000000, 2) . ' Cr' 
        : (($valuation['minTotal'] ?? 0) >= 100000 
            ? round($valuation['minTotal'] / 100000, 2) . ' Lakh' 
            : number_format($valuation['minTotal'] ?? 0)
        ) 
    }}
    <small style="color:#666;">
        (₹{{ preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", substr(($valuation['minTotal'] ?? 0), 0, -3)) . ',' . substr(($valuation['minTotal'] ?? 0), -3) }})
    </small>
</td>

<td>
    ₹{{ ($valuation['maxTotal'] ?? 0) >= 10000000 
        ? round($valuation['maxTotal'] / 10000000, 2) . ' Cr' 
        : (($valuation['maxTotal'] ?? 0) >= 100000 
            ? round($valuation['maxTotal'] / 100000, 2) . ' Lakh' 
            : number_format($valuation['maxTotal'] ?? 0)
        ) 
    }}
    <small style="color:#666;">
        (₹{{ preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", substr(($valuation['maxTotal'] ?? 0), 0, -3)) . ',' . substr(($valuation['maxTotal'] ?? 0), -3) }})
    </small>
</td>

<td>
    <strong>
        ₹{{ ($valuation['midTotal'] ?? 0) >= 10000000 
            ? round($valuation['midTotal'] / 10000000, 2) . ' Cr' 
            : (($valuation['midTotal'] ?? 0) >= 100000 
                ? round($valuation['midTotal'] / 100000, 2) . ' Lakh' 
                : number_format($valuation['midTotal'] ?? 0)
            ) 
        }}
        <small style="color:#666;">
            (₹{{ preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", substr(($valuation['midTotal'] ?? 0), 0, -3)) . ',' . substr(($valuation['midTotal'] ?? 0), -3) }})
        </small>
    </strong>
</td>

            <!-- Device -->
            <td>{{ $device }}</td>

            <!-- Source Page -->
            <td>
                @if(!empty($source))
                    <a href="{{ $source }}" target="_blank">View</a>
                @else
                    -
                @endif
            </td>

            <td>{{ $lead->created_at->format('d M Y, h:i A') }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

<script>
$(document).ready(function() {
    
    // 1. Initialize Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // 2. Main DataTable Configuration
    var table = $('#locations_table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: "{{ route('locations.data') }}",
            data: function (d) {
                d.region = $('#filter_region').val();
                d.city = $('#filter_city').val();
                d.date_range = $('#filter_date').val();
            }
        },
        columns: [
            {data: 'id', name: 'id'},
            {data: 'ip', name: 'ip'},
            {data: 'page', name: 'page'}, // Sorting works automatically
            {data: 'city', name: 'city'},
            {data: 'region', name: 'region'},
            {data: 'country', name: 'country'},
            {data: 'created_at', name: 'created_at'},
        ],
        dom: "<'row mb-2'<'col-md-6'l><'col-md-6 text-end'B>>" +
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            { extend: 'csv', className: 'btn btn-sm btn-outline-secondary' },
            { extend: 'excel', className: 'btn btn-sm btn-outline-secondary' },
            { extend: 'pdf', className: 'btn btn-sm btn-outline-secondary' }
        ],
        lengthMenu: [[10, 50, 100, 500, -1], [10, 50, 100, 500, "All"]],
        pageLength: 10,
        order: [[6, 'desc']], // Default sort by Date
        drawCallback: function(settings) {
            // Update Filtered Count Badge
            $('#filtered_count_display').text(settings.json.recordsFiltered);
        }
    });

    // 3. Date-wise Summary Table (Client-side sorting/paging is sufficient for daily rows)
    var summaryTable = $('#summary_table').DataTable({
        ajax: {
            url: "{{ route('locations.summary') }}",
            data: function (d) {
                // Pass filters to summary table as well
                d.region = $('#filter_region').val();
                d.city = $('#filter_city').val();
                d.date_range = $('#filter_date').val();
            }
        },
        columns: [
            { data: 'date' },
            { data: 'total_leads' }
        ],
        order: [[0, 'desc']], // Sort by Date by default
        dom: 'tp' // Only Table and Pagination
    });

    // 4. Filter Event Listeners (Triggers both tables and charts)
    $('.select2').on('change', function() {
        table.draw();        // Reload Main Table
        summaryTable.ajax.reload(); // Reload Summary Table
        loadCharts();        // Reload Charts
    });

    // 5. Charts Configuration
    var trendCtx = document.getElementById('trendChart').getContext('2d');
    var trendChart;

    function loadCharts() {
        var viewMode = $('input[name="chart_view"]:checked').val(); // day or month

        $.ajax({
            url: "{{ route('locations.charts') }}",
            method: 'GET',
            data: {
                region: $('#filter_region').val(),
                city: $('#filter_city').val(),
                date_range: $('#filter_date').val(),
                group_by: viewMode
            },
            success: function(response) {
                // --- Trend Chart ---
                var labels = response.time_data.map(item => item.date);
                var counts = response.time_data.map(item => item.count);
                
                if(trendChart) trendChart.destroy();
                trendChart = new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Leads',
                            data: counts,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            fill: true,
                            tension: 0.3
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });

            }
        });
    }

    // Chart Granularity Toggle Event
    $('input[name="chart_view"]').change(function(){
        loadCharts();
    });

    // Initial Load
    loadCharts();

    // ── URL Heatmap ──
    function heatColor(val, max) {
        if (val === 0) return { bg: '#f8fafc', fg: '#cbd5e1' };
        var r = val / max;
        if (r < 0.10) return { bg: '#dcfce7', fg: '#374151' };
        if (r < 0.25) return { bg: '#86efac', fg: '#374151' };
        if (r < 0.45) return { bg: '#4ade80', fg: '#fff' };
        if (r < 0.70) return { bg: '#22c55e', fg: '#fff' };
        return { bg: '#15803d', fg: '#fff' };
    }

    function buildHeatmap(rows, dates) {
        // Date list (oldest → newest) comes from the server in IST
        var days = dates.length;

        // Build url → date → count map
        var urlMap = {};
        rows.forEach(function(r) {
            if (!urlMap[r.page]) urlMap[r.page] = {};
            urlMap[r.page][r.date] = parseInt(r.visits);
        });

        // Sort URLs by total desc
        var urlList = Object.keys(urlMap).sort(function(a, b) {
            var sa = dates.reduce(function(s,d){ return s+(urlMap[a][d]||0); }, 0);
            var sb = dates.reduce(function(s,d){ return s+(urlMap[b][d]||0); }, 0);
            return sb - sa;
        });

        $('#heatmap_url_count').text(urlList.length + ' URLs');

        // Max value for colour scale
        var maxVal = 1;
        rows.forEach(function(r){ if (parseInt(r.visits) > maxVal) maxVal = parseInt(r.visits); });

        var stickyTh = 'position:sticky;top:0;z-index:12;background:#f1f5f9;white-space:nowrap;padding:6px 8px;';
        var stickyUrl = 'position:sticky;top:0;left:0;z-index:13;background:#f1f5f9;min-width:230px;padding:6px 8px;';
        var stickyTot = 'position:sticky;top:0;right:0;z-index:12;background:#e2e8f0;padding:6px 8px;text-align:center;';

        // Header
        var html = '<thead><tr>';
        html += '<th style="' + stickyUrl + '">Page URL</th>';
        dates.forEach(function(d) {
            var p = d.split('-');
            html += '<th style="' + stickyTh + 'min-width:44px;text-align:center;">' + p[2] + '/' + p[1] + '</th>';
        });
        html += '<th style="' + stickyTot + 'min-width:55px;">Total</th>';
        html += '</tr></thead><tbody>';

        var dateTotals = {};
        dates.forEach(function(d){ dateTotals[d] = 0; });
        var grandTotal = 0;

        urlList.forEach(function(url) {
            var urlTotal = dates.reduce(function(s,d){ return s+(urlMap[url][d]||0); },0);
            grandTotal += urlTotal;

            // Trend: last 7d vs prev 7d
            var last7 = 0, prev7 = 0, half = Math.min(7, Math.floor(days/2));
            for (var i = dates.length - half; i < dates.length; i++) last7 += (urlMap[url][dates[i]]||0);
            for (var i = Math.max(0, dates.length - half*2); i < dates.length - half; i++) prev7 += (urlMap[url][dates[i]]||0);
            var trendSym, trendClr;
            if      (last7 > prev7) { trendSym = '↑'; trendClr = '#16a34a'; }
            else if (last7 < prev7) { trendSym = '↓'; trendClr = '#dc2626'; }
            else                    { trendSym = '–'; trendClr = '#94a3b8'; }

            var disp = url.length > 55 ? url.substring(0,52)+'…' : url;

            html += '<tr>';
            html += '<td style="position:sticky;left:0;z-index:5;background:#fff;white-space:nowrap;padding:5px 8px;" title="'+url+'">';
            html += '<span style="font-weight:700;color:'+trendClr+';margin-right:5px;">'+trendSym+'</span>';
            html += '<a href="'+url+'" target="_blank" style="color:#1e293b;text-decoration:none;font-size:11.5px;">'+disp+'</a>';
            html += '</td>';

            dates.forEach(function(d) {
                var cnt = urlMap[url][d] || 0;
                dateTotals[d] += cnt;
                var c = heatColor(cnt, maxVal);
                html += '<td style="text-align:center;background:'+c.bg+';color:'+c.fg+';padding:4px 2px;">'+(cnt||'')+'</td>';
            });

            html += '<td style="text-align:center;font-weight:700;background:#e2e8f0;position:sticky;right:0;">'+urlTotal+'</td>';
            html += '</tr>';
        });

        // Footer totals row
        html += '</tbody><tfoot><tr style="background:#e2e8f0;font-weight:700;">';
        html += '<td style="position:sticky;left:0;background:#e2e8f0;padding:5px 8px;">Daily Total</td>';
        dates.forEach(function(d){
            html += '<td style="text-align:center;padding:4px 2px;">'+(dateTotals[d]||'')+'</td>';
        });
        html += '<td style="text-align:center;position:sticky;right:0;background:#cbd5e1;">'+grandTotal+'</td>';
        html += '</tr></tfoot>';

        $('#heatmap_table').html(html);
        $('#heatmap_loading').hide();
        $('#heatmap_container').show();
    }

    function loadHeatmap() {
        var days = parseInt($('#heatmap_days').val());
        $('#heatmap_loading').show().text('Loading…');
        $('#heatmap_container').hide();
        $('#heatmap_url_count').text('');
        $.getJSON('{{ route('locations.url-stats') }}', { days: days, mode: $('#heatmap_mode').val(), _: Date.now() }, function(res) {
            buildHeatmap(res.rows, res.dates);
        }).fail(function(xhr){ $('#heatmap_loading').text('Error loading data. Status: ' + xhr.status); });
    }

    $('#heatmap_mode').on('change', loadHeatmap);

    $('#reload_heatmap, #heatmap_days').on('click change', function(e){
        if (e.type === 'click' && this.id !== 'reload_heatmap') return;
        loadHeatmap();
    });

    loadHeatmap();

    // ── Returning visitors ──
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function shortUrl(u) {
        var p = String(u || '').replace(/^https?:\/\/[^\/]+/, '') || '/';
        return p.length > 60 ? p.substring(0, 57) + '…' : p;
    }

    function loadReturning() {
        $('#ret_daily, #ret_top').html('<tr><td colspan="5" class="text-muted">Loading…</td></tr>');
        $.getJSON('{{ route('locations.returning') }}', {
            days: $('#ret_days').val(),
            pass: new URLSearchParams(location.search).get('pass') || '',
            _: Date.now()
        }, function(res) {
            var b = res.buckets || {};
            var chip = function(label, n, cls) {
                return '<span class="badge ' + cls + ' px-3 py-2" style="font-size:12.5px;">' + label + ': ' + (parseInt(n) || 0).toLocaleString('en-IN') + '</span>';
            };
            $('#ret_buckets').html(
                '<span class="text-muted me-1" style="font-size:12px;align-self:center;">Indian visitors since 4 Dec, by visits →</span>' +
                chip('1 visit', b.once, 'bg-light text-dark border') +
                chip('2 visits', b.twice, 'bg-info text-dark') +
                chip('3–4 visits', b.three_four, 'bg-primary') +
                chip('5+ visits', b.five_plus, 'bg-success')
            );

            var d = '';
            (res.daily || []).forEach(function(r) {
                d += '<tr><td>' + esc(r.date) + '</td><td>' + r.visits + '</td><td>' + r.new_visits + '</td><td class="fw-bold text-success">' + r.returning_visits + '</td><td>' + r.returning_people + '</td></tr>';
            });
            $('#ret_daily').html(d || '<tr><td colspan="5" class="text-muted">No visits recorded yet.</td></tr>');

            var t = '';
            (res.top || []).forEach(function(r) {
                var log = (r.visits_log || []).map(function(v) {
                    return '<div style="white-space:nowrap;"><span class="text-muted">#' + v.no + ' ' + esc(String(v.at).substring(5, 16)) + '</span> ' +
                        '<a href="' + esc(v.page) + '" target="_blank" title="' + esc(v.page) + '">' + esc(shortUrl(v.page)) + '</a>' +
                        ' <span class="text-muted">· ' + esc(v.from || 'direct') + ' · ' + v.pages + ' pg' + (v.city ? ' · ' + esc(v.city) : '') + '</span></div>';
                }).join('');
                var leads = (r.leads || []).map(function(l) {
                    return '<div><span class="badge bg-success">Lead</span> ' + esc(l.name || '') + ' <span class="text-muted">' + esc(l.form) + ' · ' + esc(l.at) + '</span></div>';
                }).join('');
                t += '<tr><td style="white-space:nowrap;">' + esc(r.city || '—') + ' <span class="text-muted">' + esc(r.device || '') + '</span><br><span class="text-muted" style="font-size:11px;">' + esc(r.last_ip || '') + '</span></td>' +
                     '<td class="fw-bold text-center">' + r.visit_count + '</td>' +
                     '<td style="white-space:nowrap;">' + esc(r.last_visit_at || '') + '</td><td>' + leads + log + '</td></tr>';
            });
            $('#ret_top').html(t || '<tr><td colspan="4" class="text-muted">No returning visitors yet in this period.</td></tr>');
            $('#ret_top_count').text((res.top || []).length ? '(' + res.top.length + ')' : '');
        }).fail(function(xhr) {
            $('#ret_daily, #ret_top').html('<tr><td colspan="5" class="text-danger">Error loading data. Status: ' + xhr.status + '</td></tr>');
        });
    }

    $('#ret_days').on('change', loadReturning);
    $('#reload_ret').on('click', loadReturning);
    loadReturning();

    // ── Marketing sources ──
    function loadSources() {
        $('#src_body').html('<tr><td class="text-muted">Loading…</td></tr>');
        $('#src_foot').html('');
        $.getJSON('{{ route('locations.sources') }}', {
            days: $('#src_days').val(),
            group: $('#src_group').val(),
            tagged: $('#src_tagged').is(':checked') ? 1 : 0,
            pass: new URLSearchParams(location.search).get('pass') || '',
            _: Date.now()
        }, function(res) {
            var cols = res.columns || [];
            var names = { source: 'Source', medium: 'Medium', campaign: 'Campaign', content: 'Content' };
            var h = '<tr>' + cols.map(function(c){ return '<th>' + names[c] + '</th>'; }).join('') +
                '<th>Visits</th><th>People</th><th>Pages / visit</th><th>Forms</th><th>WhatsApp</th><th>Phone</th><th>Email</th><th class="table-success">Leads</th><th>Lead %</th></tr>';
            $('#src_head').html(h);

            var tot = { visits: 0, people: 0, pageviews: 0, forms: 0, whatsapp: 0, phone: 0, email: 0, leads: 0, lead_people: 0 };
            var b = '';
            (res.rows || []).forEach(function(r) {
                var wa = r.whatsapp + r.email_wa;
                Object.keys(tot).forEach(function(k){ tot[k] += (k === 'whatsapp' ? wa : (parseInt(r[k]) || 0)); });
                b += '<tr>' + cols.map(function(c){ return '<td>' + esc(r[c]) + '</td>'; }).join('') +
                    '<td>' + r.visits + '</td><td>' + r.people + '</td><td>' + (r.pages_per_visit == null ? '–' : r.pages_per_visit) + '</td>' +
                    '<td>' + (r.forms || '') + '</td>' +
                    '<td' + (r.email_wa ? ' title="' + r.email_wa + ' tapped inside the email"' : '') + '>' + (wa || '') + (r.email_wa ? '<sup>✉</sup>' : '') + '</td>' +
                    '<td>' + (r.phone || '') + '</td><td>' + (r.email || '') + '</td>' +
                    '<td class="fw-bold text-success">' + (r.leads || '') + '</td>' +
                    '<td>' + (r.lead_rate == null ? '–' : (r.lead_rate ? r.lead_rate + '%' : '')) + '</td></tr>';
            });
            $('#src_body').html(b || '<tr><td colspan="' + (cols.length + 9) + '" class="text-muted">No visits in this period.</td></tr>');
            if (b) {
                $('#src_foot').html('<tr><td colspan="' + cols.length + '">Total</td><td>' + tot.visits + '</td><td>' + tot.people + '*</td><td>' +
                    (tot.visits ? (tot.pageviews / tot.visits).toFixed(1) : '–') + '</td><td>' + tot.forms + '</td><td>' + tot.whatsapp + '</td><td>' +
                    tot.phone + '</td><td>' + tot.email + '</td><td class="text-success">' + tot.leads + '</td><td title="* a person who came from two sources is counted in both rows"></td></tr>');
            }
        }).fail(function(xhr) {
            $('#src_body').html('<tr><td class="text-danger">Error loading data. Status: ' + xhr.status + '</td></tr>');
        });
    }
    $('#src_days, #src_group, #src_tagged').on('change', loadSources);
    $('#reload_src').on('click', loadSources);
    loadSources();

    // UTM link builder
    function slug(s) { return String(s || '').trim().toLowerCase().replace(/\s+/g, '-'); }
    function buildUtm() {
        var url = $('#utm_url').val().trim(), s = slug($('#utm_source').val()), m = slug($('#utm_medium').val()), c = slug($('#utm_campaign').val()), ct = slug($('#utm_content').val());
        if (!url || !s || !m || !c) { $('#utm_out').val(''); return; }
        try {
            var u = new URL(url);
            u.searchParams.set('utm_source', s); u.searchParams.set('utm_medium', m); u.searchParams.set('utm_campaign', c);
            if (ct) u.searchParams.set('utm_content', ct); else u.searchParams.delete('utm_content');
            $('#utm_out').val(u.toString());
        } catch (e) { $('#utm_out').val('Page URL must start with https://'); }
    }
    $('#utm_url, #utm_source, #utm_medium, #utm_campaign, #utm_content').on('input change', buildUtm);
    $('#utm_copy').on('click', function() {
        var v = $('#utm_out').val();
        if (!v || v.indexOf('http') !== 0) return;
        (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function(){ $('#utm_copy').text('Copied ✓'); setTimeout(function(){ $('#utm_copy').text('Copy'); }, 1500); },
            function(){ $('#utm_out').select(); document.execCommand('copy'); });
    });
});
</script>
</body>
</html>