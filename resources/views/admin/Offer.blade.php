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
.offer-channel-pill{display:inline-flex;margin-top:6px;padding:4px 7px;border-radius:999px;background:#edf6ef;color:#236b45;font-size:9px;font-weight:850;letter-spacing:.02em}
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
html[data-cc-theme="dark"] .offer-admin-page .offer-channel-pill {background:#263d2d;color:#a9e0bb;}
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
            <p class="text-muted mb-0">Create a discount once and choose whether it applies to the website only or both the website and POS.</p>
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
        <a href="{{ route('offer.list', ['tab' => 'offers']) }}" class="active">
            <i class="bi bi-tags"></i> Offers
        </a>
        <a href="{{ route('offer.list', ['tab' => 'performance']) }}" >
            <i class="bi bi-graph-up-arrow"></i> Offer Performance
        </a>
    </nav>
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body p-3 p-md-4">
                <div class="d-flex align-items-center justify-content-between"><span class="small text-muted fw-semibold">Total offers</span><span class="rounded-circle bg-light text-success d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px"><i class="bi bi-tags fs-5"></i></span></div>
                <div class="fs-2 fw-bold mt-2">{{ $offers->total() }}</div>
                <div class="small text-muted">All scheduled promotions</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body p-3 p-md-4">
                <div class="d-flex align-items-center justify-content-between"><span class="small text-muted fw-semibold">On this page · Live</span><span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px"><i class="bi bi-lightning-charge-fill fs-5"></i></span></div>
                <div class="fs-2 fw-bold mt-2">{{ $offers->getCollection()->where('display_status', 'Active')->count() }}</div>
                <div class="small text-muted">Visible on the public shop now</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body p-3 p-md-4">
                <div class="d-flex align-items-center justify-content-between"><span class="small text-muted fw-semibold">On this page · Upcoming</span><span class="rounded-circle bg-warning-subtle text-warning d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px"><i class="bi bi-calendar-event fs-5"></i></span></div>
                <div class="fs-2 fw-bold mt-2">{{ $offers->getCollection()->where('display_status', 'Upcoming')->count() }}</div>
                <div class="small text-muted">Scheduled to appear later</div>
            </div></div>
        </div>
    </div>

    <form method="GET" action="{{ route('offer.list') }}" class="mb-3">
        @include('admin.partials.date-filter-panel', [
            'dateFilter' => $dateFilter,
            'dateFromField' => 'date_from',
            'dateToField' => 'date_to',
            'dateFilterTitle' => 'Offer schedule',
            'dateFilterHint' => 'Filter offers by their scheduled start and end dates.',
        ])
        <section class="border rounded-4 bg-white shadow-sm p-3 mb-3">
            <div class="small text-success fw-bold text-uppercase mb-2" style="letter-spacing:.08em"><i class="bi bi-funnel me-1"></i>Offer filters</div>
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3"><label class="form-label small fw-semibold">Search</label><input class="form-control form-control-sm" name="search" value="{{ request('search') }}" placeholder="Search product name..."></div>
                <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Category</label><select name="category_id" class="form-select form-select-sm"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->category_id }}" @selected(request('category_id') == $category->category_id)>{{ $category->category_name }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Product</label><select name="product_id" class="form-select form-select-sm"><option value="">All products</option>@foreach($products as $product)<option value="{{ $product->product_id }}" @selected(request('product_id') == $product->product_id)>{{ $product->product_name }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="upcoming" @selected(request('status') === 'upcoming')>Upcoming</option><option value="expired" @selected(request('status') === 'expired')>Expired</option></select></div>
                <div class="col-6 col-md-1"><label class="form-label small fw-semibold">Sort</label><select name="sort_by" class="form-select form-select-sm"><option value="start_date" @selected(request('sort_by', 'start_date') === 'start_date')>Start</option><option value="end_date" @selected(request('sort_by') === 'end_date')>End</option><option value="discount" @selected(request('sort_by') === 'discount')>Discount</option></select></div>
                <div class="col-6 col-md-1"><label class="form-label small fw-semibold">Order</label><select name="sort_dir" class="form-select form-select-sm"><option value="desc" @selected(request('sort_dir', 'desc') === 'desc')>Desc</option><option value="asc" @selected(request('sort_dir') === 'asc')>Asc</option></select></div>
                <div class="col-6 col-md-1 d-flex gap-1"><button type="submit" class="btn btn-success btn-sm flex-grow-1">Apply</button><a href="{{ route('offer.list') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a></div>
            </div>
        </section>
    </form>
    <div class="d-flex justify-content-end mb-3">@include('admin.partials.export-actions', ['exportType' => 'offers'])</div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-0 px-3 px-md-4 pt-4 pb-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div><h2 class="h5 fw-bold mb-1">Promotion collection</h2><p class="small text-muted mb-0">Each offer has its own card with price, discount, schedule and status.</p></div>
                <span class="badge rounded-pill text-bg-light border px-3 py-2">{{ $offers->total() }} records</span>
            </div>
        </div>
        <div class="offer-card-grid">
            @forelse($offers as $offer)
                @php
                    $statusKey = strtolower((string) $offer->display_status);
                    $product = $offer->product;
                @endphp
                <article class="offer-item-card">
                    <div class="offer-item-visual">
                        @if($product?->image && file_exists(public_path('images/'.$product->image)))
                            <img src="{{ asset('images/'.$product->image) }}" alt="{{ $product->product_name ?? 'Offer product' }}" loading="lazy">
                        @else
                            <i class="bi bi-megaphone offer-placeholder"></i>
                        @endif
                        <span class="offer-item-number">OFFER #{{ $offer->offer_id }}</span>
                        <span class="offer-item-discount">{{ rtrim(rtrim(number_format((float)$offer->discount, 2), '0'), '.') }}% OFF</span>
                    </div>
                    <div class="offer-item-card-body">
                        <div class="offer-item-heading">
                            <div class="min-w-0">
                                <h3 class="offer-item-name">{{ $product->product_name ?? 'Product removed' }}</h3>
                                <div class="offer-item-product-id">{{ $product?->category?->category_name ?? 'Uncategorised' }}</div>
                                <span class="offer-channel-pill"><i class="bi bi-{{ ($offer->application_scope ?? 'website') === 'both' ? 'globe2' : 'globe' }} me-1"></i>{{ ($offer->application_scope ?? 'website') === 'both' ? 'WEBSITE + POS' : 'WEBSITE ONLY' }}</span>
                            </div>
                            <span class="offer-item-status {{ in_array($statusKey, ['active', 'upcoming', 'expired'], true) ? $statusKey : 'expired' }}">{{ $offer->display_status }}</span>
                        </div>
                        <div class="offer-item-price-row">
                            <div><div class="offer-item-price-label">Offer price</div><div class="offer-item-new-price">${{ number_format((float)$offer->new_price, 2) }}</div></div>
                            <div class="offer-item-regular">Regular price<br><del>${{ number_format((float)($product->price ?? 0), 2) }}</del></div>
                        </div>
                        <div class="offer-item-schedule">
                            <div class="offer-item-date"><span><i class="bi bi-calendar-check me-1"></i>Starts</span><strong>{{ \Carbon\Carbon::parse($offer->start_date)->format('M d, Y') }}</strong></div>
                            <div class="offer-item-date"><span><i class="bi bi-calendar-x me-1"></i>Ends</span><strong>{{ \Carbon\Carbon::parse($offer->end_date)->format('M d, Y') }}</strong></div>
                        </div>
                    </div>
                    <footer class="offer-item-footer">
                        <a href="{{ route('offer.edit', $offer->offer_id) }}"><i class="bi bi-pencil-square"></i> Edit offer</a>
                        <form action="{{ route('offer.destroy', $offer->offer_id) }}" method="POST" onsubmit="return confirm('Delete this offer? Its banner will disappear from the shop.');">
                            @csrf @method('DELETE')
                            <button type="submit" title="Delete offer" aria-label="Delete offer #{{ $offer->offer_id }}"><i class="bi bi-trash3"></i></button>
                        </form>
                    </footer>
                </article>
            @empty
                <div class="offer-card-empty">
                    <div class="text-success mb-2"><i class="bi bi-megaphone fs-1"></i></div>
                    <h3 class="h6 fw-bold">No offers yet</h3>
                    <p class="small text-muted mb-3">Create your first promotion and choose whether it applies to the website only or both sales channels.</p>
                    <a href="{{ route('offer.create') }}" class="btn btn-success rounded-pill px-4">Create first offer</a>
                </div>
            @endforelse
        </div>
        @if($offers->hasPages())<div class="card-footer bg-white border-0 py-3">{{ $offers->links() }}</div>@endif
    </div>
</div>
@endsection
