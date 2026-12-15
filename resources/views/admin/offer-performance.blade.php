@extends('layout.admin')

@section('content')
<style>
.offer-card-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;padding:18px}
.offer-item-card{min-width:0;display:flex;flex-direction:column;overflow:hidden;border:1px solid #e4ebe5;border-radius:19px;background:#fff;box-shadow:0 8px 24px #203c2b10;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
.offer-item-card:hover{transform:translateY(-3px);border-color:#c8dfce;box-shadow:0 15px 32px #203c2b19}
.offer-item-visual{position:relative;display:grid;place-items:center;height:155px;margin:10px;overflow:hidden;border:1px solid #edf0e5;border-radius:14px;background:linear-gradient(145deg,#fbfaf0,#eff5ec);color:#7d9a83}
.offer-item-visual img{width:100%;height:100%;object-fit:cover}
.offer-item-visual .offer-placeholder{font-size:38px}
.offer-item-number{position:absolute;top:9px;left:9px;padding:5px 8px;border:1px solid #fff;border-radius:999px;background:#ffffffdf;color:#63776a;font-size:9px;font-weight:850}
.offer-item-discount{position:absolute;right:9px;bottom:9px;padding:7px 11px;border-radius:999px;background:#b83e39;color:#fff;font-size:11px;font-weight:900;box-shadow:0 6px 15px #70231f35}
.offer-item-card-body{display:flex;flex:1;flex-direction:column;gap:10px;padding:4px 15px 14px}
.offer-item-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
.offer-item-name{margin:0;color:#203b2b;font-size:14px;font-weight:850;line-height:1.4;overflow-wrap:anywhere}
.offer-item-product-id{margin-top:3px;color:#87948b;font-size:10px}
.offer-item-status{flex:0 0 auto;display:inline-flex;align-items:center;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:850}
.offer-item-status.active{background:#e4f4e8;color:#237247}
.offer-item-status.upcoming{background:#fff5df;color:#91651b}
.offer-item-status.expired{background:#eef1ef;color:#65716a}
.offer-item-price-row{display:flex;align-items:flex-end;justify-content:space-between;gap:8px;padding:10px 0;border-top:1px solid #edf2ed;border-bottom:1px solid #edf2ed}
.offer-item-price-label{color:#87948b;font-size:9px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
.offer-item-new-price{color:#176b4b;font-size:22px;font-weight:900;letter-spacing:-.04em;line-height:1.15}
.offer-item-regular{text-align:right;color:#8b968f;font-size:10px}
.offer-item-regular del{color:#a0aaa3}
.offer-item-schedule{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.offer-item-date{padding:8px 9px;border-radius:10px;background:#f6f9f6}
.offer-item-date span{display:block;color:#8a968e;font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.05em}
.offer-item-date strong{display:block;margin-top:3px;color:#52685a;font-size:10px;font-weight:850}
.offer-item-footer{display:flex;gap:8px;margin-top:auto;padding:0 15px 15px}.offer-item-footer form{flex:0 0 42px;margin:0}.offer-item-footer form button{width:100%;height:36px;padding:0}
.offer-item-footer a,.offer-item-footer button{min-height:36px;display:inline-flex;flex:1;align-items:center;justify-content:center;gap:6px;border:1px solid #176b4b;border-radius:11px;background:#176b4b;color:#fff;text-decoration:none;font-size:10px;font-weight:850}
.offer-item-footer a:hover{background:#104d38;color:#fff}
.offer-item-footer button{flex:0 0 42px;border-color:#efd5d3;background:#fff;color:#ad4c47;cursor:pointer}
.offer-item-footer button:hover{background:#fff1f0;border-color:#e8bdb9}
.offer-card-empty{grid-column:1/-1;padding:48px 18px;text-align:center;color:#829087}
@media(max-width:1250px){.offer-card-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.offer-card-grid{grid-template-columns:1fr;padding:12px}.offer-item-visual{height:185px}}

.offer-tab-nav{display:flex;gap:8px;flex-wrap:wrap;padding:6px;border:1px solid #e6ece7;border-radius:15px;background:#f7faf7;width:max-content;max-width:100%}
.offer-tab-nav a{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:11px;color:#617067;text-decoration:none;font-size:12px;font-weight:800;transition:.18s ease}
.offer-tab-nav a.active{background:#176b4b;color:#fff;box-shadow:0 5px 14px #176b4b25}
.offer-tab-nav a:not(.active):hover{background:#eaf3ec;color:#176b4b}
.offer-performance-kpi{height:100%;border:1px solid #e8eee9;border-radius:17px;background:#fff;box-shadow:0 7px 22px #203c2b09}
.offer-performance-kpi .kpi-label{color:#839087;font-size:10px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}
.offer-performance-kpi .kpi-value{margin-top:8px;color:#1e3a2a;font-size:clamp(22px,2.4vw,30px);font-weight:900;letter-spacing:-.04em;line-height:1.1}
.offer-performance-kpi .kpi-note{margin-top:5px;color:#91a097;font-size:10px}
.offer-performance-table th{white-space:nowrap;color:#7f8b83;font-size:9px;font-weight:900;letter-spacing:.06em;text-transform:uppercase;background:#f7faf7}
.offer-performance-table td{font-size:11px;vertical-align:middle}
.offer-performance-product{font-weight:850;color:#294633}
.offer-performance-muted{font-size:10px;color:#8a968e}
.offer-performance-section{border:1px solid #e7eee8;border-radius:18px;background:#fff;box-shadow:0 8px 24px #203c2b09;overflow:hidden}
.offer-performance-section-header{padding:18px 20px;border-bottom:1px solid #edf2ee}
.offer-performance-pending{border:1px solid #f0e4c8;border-radius:13px;background:#fffaf0;padding:12px 15px;color:#80622b;font-size:11px}
@media(max-width:650px){.offer-tab-nav{width:100%}.offer-tab-nav a{flex:1;justify-content:center;padding:9px 10px}.offer-performance-table{min-width:850px}}



/* Consolidated card bundle: Offers and Offer Performance dark theme */
html[data-cc-theme="dark"] .offer-admin-page {color:#e2ece5;}
html[data-cc-theme="dark"] .offer-admin-page h1,
html[data-cc-theme="dark"] .offer-admin-page h2,
html[data-cc-theme="dark"] .offer-admin-page h3,
html[data-cc-theme="dark"] .offer-admin-page .offer-item-name,
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-product {color:#e2ece5;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-card,
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-kpi,
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-section,
html[data-cc-theme="dark"] .offer-admin-page .card,
html[data-cc-theme="dark"] .offer-admin-page #offerPerformanceFilters {background:#19271f !important;border-color:#344a3b !important;color:#e2ece5;box-shadow:0 8px 24px #0004;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-visual {background:linear-gradient(145deg,#26392c,#1d3024);border-color:#3b5042;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-number {background:#17251ddd;border-color:#405848;color:#c2d4c8;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-product-id,
html[data-cc-theme="dark"] .offer-admin-page .offer-item-price-label,
html[data-cc-theme="dark"] .offer-admin-page .offer-item-regular,
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-muted,
html[data-cc-theme="dark"] .offer-admin-page .text-muted {color:#9fb2a5 !important;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-price-row,
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-section-header {border-color:#344a3b;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-date {background:#24372b;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-date span {color:#9fb2a5;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-date strong {color:#d0e0d5;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-new-price {color:#87d5a5;}
html[data-cc-theme="dark"] .offer-admin-page .offer-tab-nav {background:#17251d;border-color:#354b3c;}
html[data-cc-theme="dark"] .offer-admin-page .offer-tab-nav a {color:#b7c9bd;}
html[data-cc-theme="dark"] .offer-admin-page .offer-tab-nav a:not(.active):hover {background:#263d2e;color:#a9e0bb;}
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-table {--bs-table-bg:transparent;--bs-table-color:#d7e4dc;--bs-table-border-color:#344a3b;--bs-table-striped-bg:#1e3025;--bs-table-hover-bg:#24392b;}
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-table th {background:#24392c;color:#bad0c1;border-color:#3b5042;}
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-table td {color:#d7e4dc;background:transparent;border-color:#314638;}
html[data-cc-theme="dark"] .offer-admin-page .offer-performance-pending {background:#3b3020;border-color:#665330;color:#f0d59a;}
html[data-cc-theme="dark"] .offer-admin-page .form-control,
html[data-cc-theme="dark"] .offer-admin-page .form-select {background:#111b16;color:#e1ece5;border-color:#3a5042;}
html[data-cc-theme="dark"] .offer-admin-page .form-control::placeholder {color:#82958a;}
html[data-cc-theme="dark"] .offer-admin-page .offer-item-footer button {background:#2c2525;border-color:#684342;color:#ffc3be;}
html[data-cc-theme="dark"] .offer-admin-page .badge.text-bg-light {background:#26372d !important;color:#d6e5dc !important;border-color:#405648 !important;}

</style>
<div class="container-fluid py-4 offer-admin-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="small fw-bold text-uppercase text-success mb-1" style="letter-spacing:.12em">Marketing studio</div>
            <h1 class="h3 fw-bold mb-1">Offers & promotions</h1>
            <p class="text-muted mb-0">Review promotion results across the website and POS sales channels.</p>
        </div>
        <a href="{{ route('offer.create') }}" class="btn btn-success rounded-pill px-4 py-2 shadow-sm">
            <i class="bi bi-stars me-2"></i>Create new offer
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3">{{ session('error') }}</div>
    @endif

    <nav class="offer-tab-nav mb-4" aria-label="Offer sections">
        <a href="{{ route('offer.list', ['tab' => 'offers']) }}" >
            <i class="bi bi-tags"></i> Offers
        </a>
        <a href="{{ route('offer.list', ['tab' => 'performance']) }}" class="active">
            <i class="bi bi-graph-up-arrow"></i> Offer Performance
        </a>
    </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">
                    @if ($selectedChannel === 'pos') POS promotion performance
                    @elseif ($selectedChannel === 'website') Website promotion performance
                    @else Website & POS promotion performance @endif
                </h2>
                <p class="small text-muted mb-0">
                    @if ($selectedChannel === 'pos') Showing paid, non-cancelled POS order lines with a recorded offer.
                    @elseif ($selectedChannel === 'website') Showing paid, non-cancelled Website order lines with a recorded offer.
                    @else Only paid, non-cancelled Website and POS order lines with a recorded offer are included in sales totals. @endif
                </p>
            </div>
            <span class="badge rounded-pill text-bg-light border px-3 py-2">USD · {{ $selectedChannel === 'pos' ? 'POS' : ($selectedChannel === 'website' ? 'Website' : 'All channels') }}</span>
        </div>

        @php
            $activePerformancePreset = $dateFilter['preset'] ?? 'today';
            $performancePresetLabels = [
                'today' => 'Today',
                'week' => 'This week',
                'month' => 'This month',
                'all' => 'All time',
                'custom' => 'Custom range',
            ];
        @endphp
        <form id="offerPerformanceFilters" method="GET" action="{{ route('offer.list') }}" class="border rounded-4 bg-white shadow-sm p-3 mb-3">
            <input type="hidden" name="tab" value="performance">
            <input id="offerPerformanceDatePreset" type="hidden" name="date_preset" value="{{ $activePerformancePreset }}">

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <div class="small fw-bold text-uppercase text-muted mb-1" style="letter-spacing:.07em">Purchase period</div>
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Offer performance date presets">
                        @foreach($performancePresetLabels as $presetKey => $presetLabel)
                            @if($presetKey !== 'custom')
                                <button type="button"
                                    class="btn btn-sm rounded-pill px-3 {{ $activePerformancePreset === $presetKey ? 'btn-success' : 'btn-outline-secondary' }}"
                                    data-offer-performance-preset="{{ $presetKey }}"
                                    aria-pressed="{{ $activePerformancePreset === $presetKey ? 'true' : 'false' }}">
                                    {{ $presetLabel }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
                <span class="badge rounded-pill text-bg-light border px-3 py-2">
                    <i class="bi bi-calendar3 me-1"></i>{{ $performancePresetLabels[$activePerformancePreset] ?? 'Purchase period' }}
                    @if($from || $to)
                        · {{ $from ? \Carbon\Carbon::parse($from)->format('M d, Y') : 'Any date' }}
                        @if($to) – {{ \Carbon\Carbon::parse($to)->format('M d, Y') }} @endif
                    @endif
                </span>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label small fw-semibold" for="performanceFrom">Purchase date from</label>
                    <input id="performanceFrom" type="date" name="performance_from" class="form-control form-control-sm" value="{{ $from }}">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label small fw-semibold" for="performanceTo">Purchase date to</label>
                    <input id="performanceTo" type="date" name="performance_to" class="form-control form-control-sm" value="{{ $to }}">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label small fw-semibold" for="performanceChannel">Sales channel</label>
                    <select id="performanceChannel" name="performance_channel" class="form-select form-select-sm">
                        <option value="all" @selected($selectedChannel === 'all')>All channels</option>
                        <option value="website" @selected($selectedChannel === 'website')>Website</option>
                        <option value="pos" @selected($selectedChannel === 'pos')>POS</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label small fw-semibold" for="performanceOffer">Offer</label>
                    <select id="performanceOffer" name="performance_offer_id" class="form-select form-select-sm">
                        <option value="">All offers</option>
                        @foreach($offers as $filterOffer)
                            <option value="{{ $filterOffer->offer_id }}" @selected($selectedOfferId === (int) $filterOffer->offer_id)>
                                #{{ $filterOffer->offer_id }} · {{ $filterOffer->product?->product_name ?? 'Product removed' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 flex-grow-1"><i class="bi bi-funnel me-1"></i>Apply filters</button>
                    <a href="{{ route('offer.list', ['tab' => 'performance']) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Reset</a>
                </div>
            </div>
            <div class="small text-muted mt-2">Choose a sales channel, date range, and offer. All filters work together.</div>
        </form>

        <div class="d-flex justify-content-end mb-4">
            @include('admin.partials.export-actions', ['exportType' => 'offer-performance'])
        </div>

        <script>
        (() => {
            const form = document.getElementById('offerPerformanceFilters');
            if (!form) return;
            const presetInput = document.getElementById('offerPerformanceDatePreset');
            const fromInput = document.getElementById('performanceFrom');
            const toInput = document.getElementById('performanceTo');

            form.querySelectorAll('[data-offer-performance-preset]').forEach((button) => {
                button.addEventListener('click', () => {
                    presetInput.value = button.dataset.offerPerformancePreset;
                    form.requestSubmit();
                });
            });

            [fromInput, toInput].forEach((input) => {
                input.addEventListener('change', () => {
                    presetInput.value = 'custom';
                });
            });
        })();
        </script>

        <div class="row g-3 mb-3">
            <div class="col-6 col-xl"><div class="offer-performance-kpi p-3 p-md-4"><div class="d-flex justify-content-between align-items-center"><span class="kpi-label">Paid orders</span><i class="bi bi-receipt text-primary"></i></div><div class="kpi-value">{{ number_format((int) ($paidTotals->order_count ?? 0)) }}</div><div class="kpi-note">{{ $selectedChannel === 'all' ? 'Distinct orders across both sales channels' : ($selectedChannel === 'pos' ? 'Distinct POS orders' : 'Distinct website orders') }}</div></div></div>
            <div class="col-6 col-xl"><div class="offer-performance-kpi p-3 p-md-4"><div class="d-flex justify-content-between align-items-center"><span class="kpi-label">Units sold</span><i class="bi bi-cup-hot text-success"></i></div><div class="kpi-value">{{ number_format((int) ($paidTotals->unit_count ?? 0)) }}</div><div class="kpi-note">Offer-priced product units</div></div></div>
            <div class="col-6 col-xl"><div class="offer-performance-kpi p-3 p-md-4"><div class="d-flex justify-content-between align-items-center"><span class="kpi-label">Gross sales</span><i class="bi bi-bar-chart-line text-primary"></i></div><div class="kpi-value">${{ number_format((float) ($paidTotals->gross_sales ?? 0), 2) }}</div><div class="kpi-note">Before offer discounts</div></div></div>
            <div class="col-6 col-xl"><div class="offer-performance-kpi p-3 p-md-4"><div class="d-flex justify-content-between align-items-center"><span class="kpi-label">Discount given</span><i class="bi bi-ticket-perforated text-danger"></i></div><div class="kpi-value">${{ number_format((float) ($paidTotals->discount_given ?? 0), 2) }}</div><div class="kpi-note">Actual savings on paid order lines</div></div></div>
            <div class="col-6 col-xl"><div class="offer-performance-kpi p-3 p-md-4"><div class="d-flex justify-content-between align-items-center"><span class="kpi-label">Net offer sales</span><i class="bi bi-cash-stack text-success"></i></div><div class="kpi-value">${{ number_format((float) ($paidTotals->net_sales ?? 0), 2) }}</div><div class="kpi-note">After discounts, before delivery fees</div></div></div>
        </div>

        <div class="offer-performance-pending mb-4">
            <i class="bi bi-hourglass-split me-2"></i>
            <strong>{{ number_format((int) ($pendingTotals->order_count ?? 0)) }} pending offer orders</strong>
            · {{ number_format((int) ($pendingTotals->unit_count ?? 0)) }} units are awaiting verified payment and are excluded from paid sales totals.
        </div>

        <section class="offer-performance-section mb-4">
            <div class="offer-performance-section-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div><h3 class="h6 fw-bold mb-1">{{ $selectedChannel === 'all' ? 'Performance by sales channel' : 'Performance for ' . ($selectedChannel === 'pos' ? 'POS' : 'Website') }}</h3><p class="small text-muted mb-0">{{ $selectedChannel === 'all' ? 'Website and POS results are separated so you can compare where each promotion performs.' : 'Metrics below are limited to the selected sales channel.' }}</p></div>
            </div>
            <div class="table-responsive">
                <table class="table offer-performance-table align-middle mb-0">
                    <thead><tr><th class="ps-3">Channel</th><th>Paid orders</th><th>Units</th><th>Gross sales</th><th>Discount</th><th>Net sales</th><th>Pending orders</th></tr></thead>
                    <tbody>
                        @foreach($channelPerformance as $channel)
                            <tr>
                                <td class="ps-3 fw-bold">{{ $channel['label'] }}</td>
                                <td>{{ number_format($channel['order_count']) }}</td>
                                <td>{{ number_format($channel['unit_count']) }}</td>
                                <td>${{ number_format($channel['gross_sales'], 2) }}</td>
                                <td class="text-danger">-${{ number_format($channel['discount_given'], 2) }}</td>
                                <td class="fw-bold text-success">${{ number_format($channel['net_sales'], 2) }}</td>
                                <td>{{ number_format($channel['pending_order_count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="offer-performance-section mb-4">
            <div class="offer-performance-section-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div><h3 class="h6 fw-bold mb-1">Performance by offer</h3><p class="small text-muted mb-0">Each order is counted once per offer and channel, even when it contains multiple discounted units.</p></div>
                <span class="badge rounded-pill text-bg-light border">{{ $offerPerformance->count() }} offers</span>
            </div>
            <div class="table-responsive">
                <table class="table offer-performance-table align-middle mb-0">
                    <thead><tr>
                        <th class="ps-3">Offer / product</th>
                        @if ($selectedChannel === 'all')
                            <th>Web orders</th><th>Web units</th><th>POS orders</th><th>POS units</th>
                        @else
                            <th>{{ $selectedChannel === 'pos' ? 'POS' : 'Web' }} orders</th><th>Units</th>
                        @endif
                        <th>Gross sales</th><th>Discount</th><th>Net sales</th><th>Pending</th>
                    </tr></thead>
                    <tbody>
                    @forelse($offerPerformance as $performanceOffer)
                        @php($stats = $performanceOffer->performance)
                        <tr>
                            <td class="ps-3"><div class="offer-performance-product">{{ $stats['product_name'] }}</div><div class="offer-performance-muted">Offer #{{ $performanceOffer->offer_id }} · {{ number_format((float) ($performanceOffer->discount ?? 0), 2) }}% scheduled · @if($performanceOffer->is_archived_performance_row ?? false) Archived · scope unavailable @else {{ ($performanceOffer->application_scope ?? 'website') === 'both' ? 'Website + POS' : 'Website only' }} @endif</div></td>
                            @if ($selectedChannel === 'all')
                                <td class="fw-bold">{{ number_format($stats['website_order_count']) }}</td>
                                <td>{{ number_format($stats['website_unit_count']) }}</td>
                                <td class="fw-bold">{{ number_format($stats['pos_order_count']) }}</td>
                                <td>{{ number_format($stats['pos_unit_count']) }}</td>
                            @elseif ($selectedChannel === 'pos')
                                <td class="fw-bold">{{ number_format($stats['pos_order_count']) }}</td>
                                <td>{{ number_format($stats['pos_unit_count']) }}</td>
                            @else
                                <td class="fw-bold">{{ number_format($stats['website_order_count']) }}</td>
                                <td>{{ number_format($stats['website_unit_count']) }}</td>
                            @endif
                            <td>${{ number_format($stats['gross_sales'], 2) }}</td>
                            <td class="text-danger">-${{ number_format($stats['discount_given'], 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($stats['net_sales'], 2) }}</td>
                            <td>{{ number_format($stats['pending_order_count']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $selectedChannel === 'all' ? 9 : 7 }}" class="text-center py-5 text-muted">No offer records are available for this report.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="offer-performance-section">
            <div class="offer-performance-section-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div><h3 class="h6 fw-bold mb-1">Offer order details</h3><p class="small text-muted mb-0">{{ $selectedChannel === 'all' ? 'Paid Website and POS order lines attributed to each promotion.' : 'Paid ' . ($selectedChannel === 'pos' ? 'POS' : 'Website') . ' order lines attributed to each promotion.' }}</p></div>
                <span class="badge rounded-pill text-bg-light border">{{ number_format($transactions->total()) }} lines</span>
            </div>
            <div class="table-responsive">
                <table class="table offer-performance-table align-middle mb-0">
                    <thead><tr><th class="ps-3">Order</th><th>Channel</th><th>Date</th><th>Customer</th><th>Offer / product</th><th>Qty</th><th>Regular unit</th><th>Offer unit</th><th>Discount</th><th>Net line</th></tr></thead>
                    <tbody>
                    @forelse($transactions as $line)
                        <tr>
                            <td class="ps-3 fw-bold">#{{ $line->order_id }}</td>
                            <td><span class="badge {{ strtolower((string) $line->order_source) === 'pos' ? 'text-bg-primary' : 'text-bg-success' }}">{{ strtoupper((string) $line->order_source) }}</span></td>
                            <td>{{ \Carbon\Carbon::parse($line->order_date)->format('M d, Y H:i') }}</td>
                            <td>{{ $line->customer_name ?: 'Customer' }}</td>
                            <td><div class="offer-performance-product">{{ $line->applied_offer_product_name ?: 'Offer product' }}</div><div class="offer-performance-muted">Offer #{{ $line->applied_offer_id }}</div></td>
                            <td>{{ number_format((int) $line->quantity) }}</td>
                            <td>${{ number_format((float) $line->applied_offer_regular_price, 2) }}</td>
                            <td>${{ number_format((float) $line->price, 2) }}</td>
                            <td class="text-danger">-${{ number_format((float) $line->applied_offer_discount_amount, 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format((float) $line->price * (int) $line->quantity, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center py-5"><i class="bi bi-graph-up fs-2 d-block text-muted mb-2"></i><strong>No paid offer orders found</strong><div class="small text-muted mt-1">When an active offer is used in {{ $selectedChannel === 'all' ? 'Website or POS' : ($selectedChannel === 'pos' ? 'POS' : 'the Website') }} and payment is verified, its performance will appear here.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())<div class="p-3 border-top">{{ $transactions->links() }}</div>@endif
        </section>

        <div class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Tracking starts with website/POS orders created after the offer-tracking migration is installed. Older orders are not guessed from promotion dates because the original applied offer cannot be verified.</div>
</div>
@endsection
