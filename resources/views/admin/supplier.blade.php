@extends('layout.admin')

@section('page_title', 'Suppliers')
@section('topbar_title', 'Supplier management')

@push('styles')
<style>
    .cc-suppliers{--cs-ink:#20372a;--cs-muted:#78867d;--cs-line:#e3ece5;--cs-green:#176b4b;background:linear-gradient(180deg,#edf5ef 0,#f5f8f5 270px,#f5f8f5 100%);border-radius:22px;padding:clamp(14px,2vw,25px);color:var(--cs-ink)}
    .cc-suppliers *{box-sizing:border-box}
    .cs-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .cs-kicker{font-size:10px;font-weight:850;letter-spacing:.15em;text-transform:uppercase;color:#4b8768}
    .cs-title{margin:4px 0;color:#1d3529;font-size:clamp(24px,3vw,31px);font-weight:850;letter-spacing:-.045em}
    .cs-subtitle{max-width:680px;margin:0;color:var(--cs-muted);font-size:13px;line-height:1.65}
    .cs-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
    .cs-add{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 16px;border:0;border-radius:12px;background:#176b4b;color:#fff;text-decoration:none;font-size:13px;font-weight:800;box-shadow:0 7px 16px #176b4b22;transition:transform .15s ease,background .15s ease}.cs-add:hover{background:#104d38;color:#fff;transform:translateY(-1px)}
    .cs-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px}
    .cs-stat{display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;padding:15px 17px;border:1px solid #d5e7d9;border-radius:15px;background:linear-gradient(135deg,#fff,#f1f8f3);box-shadow:0 5px 15px #204b3010}
    .cs-stat-label{color:#77857b;font-size:10px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}.cs-stat-value{margin-top:3px;color:#1b3f2e;font-size:24px;font-weight:850;letter-spacing:-.04em;line-height:1.15}.cs-stat-note{margin-top:3px;color:#89968d;font-size:10px}.cs-stat-icon{display:grid;place-items:center;width:41px;height:41px;flex:0 0 41px;border-radius:13px;background:#dff0e4;color:#176b4b;font-size:19px}
    .cs-filter{margin-bottom:16px;padding:16px 17px;border:1px solid #cfe4d4;border-radius:17px;background:linear-gradient(120deg,#e4f1e7,#f0f7f1);box-shadow:inset 0 1px 0 #ffffffbf}
    .cs-filter-head{display:flex;align-items:center;gap:10px;margin-bottom:13px}.cs-filter-icon{display:grid;place-items:center;width:34px;height:34px;border-radius:11px;background:#cfe8d5;color:#176b4b}.cs-filter-title{margin:0;color:#214b35;font-size:14px;font-weight:850}.cs-filter-hint{margin:2px 0 0;color:#688071;font-size:11px}
    .cs-filter-grid{display:grid;grid-template-columns:minmax(220px,2fr) minmax(140px,1fr) minmax(140px,1fr) auto;gap:9px;align-items:end}.cs-field{min-width:0}.cs-field label{display:block;margin:0 0 6px;color:#53705e;font-size:9px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}
    .cc-suppliers .form-control,.cc-suppliers .form-select{width:100%;height:41px;min-width:0;border:1px solid #d7e4da;border-radius:10px;background:#fff;color:#24382c;font-size:12px;box-shadow:none}.cc-suppliers .form-control:focus,.cc-suppliers .form-select:focus{border-color:#64a77b;box-shadow:0 0 0 3px #176b4b18}
    .cs-filter-actions{display:flex;gap:7px}.cs-apply,.cs-reset{height:41px;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:0 13px;border-radius:10px;font-size:11px;font-weight:800;white-space:nowrap;text-decoration:none}.cs-apply{border:0;background:#176b4b;color:#fff}.cs-apply:hover{background:#104d38;color:#fff}.cs-reset{border:1px solid #cbdacf;background:#f8fbf8;color:#496452}.cs-reset:hover{background:#e7f2e9;color:#176b4b}
    .cs-directory{overflow:hidden;border:1px solid var(--cs-line);border-radius:17px;background:#fff;box-shadow:0 8px 24px #204b300c}.cs-directory-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:15px 18px;border-bottom:1px solid var(--cs-line);background:linear-gradient(90deg,#f1f7f2,#fff)}.cs-directory-title{margin:0;color:#1d3d2c;font-size:15px;font-weight:850}.cs-directory-meta{margin-top:3px;color:#7b8980;font-size:11px}
    .cs-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;padding:16px}.cs-card{display:flex;flex-direction:column;min-width:0;overflow:hidden;border:1px solid #e2ebe4;border-radius:18px;background:#fff;box-shadow:0 7px 20px #204b300c;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}.cs-card:hover{transform:translateY(-2px);border-color:#c7dfcd;box-shadow:0 13px 28px #204b3017}
    .cs-card-head{display:flex;align-items:center;gap:12px;padding:15px 15px 12px}.cs-avatar{display:grid;place-items:center;width:48px;height:48px;flex:0 0 48px;border:1px solid #dcebe0;border-radius:15px;background:linear-gradient(145deg,#e8f4eb,#dcefe1);color:#176b4b;font-size:18px;font-weight:900}.cs-card-title-wrap{min-width:0}.cs-name{margin:0;color:#203b2b;font-size:14px;font-weight:850;line-height:1.35;overflow-wrap:anywhere}.cs-id{margin-top:4px;color:#89958d;font-size:10px;font-weight:750;letter-spacing:.04em}
    .cs-card-body{display:grid;gap:10px;padding:0 15px 15px}.cs-info{display:flex;align-items:flex-start;gap:9px;min-width:0;color:#526258;font-size:11px;line-height:1.5}.cs-info i{width:15px;flex:0 0 15px;margin-top:1px;color:#83a18d;text-align:center}.cs-info span,.cs-info a{min-width:0;overflow-wrap:anywhere;color:inherit;text-decoration:none}.cs-info a:hover{color:#176b4b;text-decoration:underline}.cs-info.muted{color:#98a39b}
    .cs-card-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:auto;padding:12px 15px;border-top:1px solid #edf2ed;background:#fbfdfb}.cs-record-type{display:inline-flex;align-items:center;gap:5px;color:#829087;font-size:10px;font-weight:750}.cs-card-actions{display:flex;gap:7px}.cs-action{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:34px;padding:0 11px;border:1px solid #cbded0;border-radius:10px;background:#eef6f0;color:#276344;text-decoration:none;font-size:10px;font-weight:800}.cs-action:hover{border-color:#a9cfb3;background:#e3f1e6;color:#176b4b}.cs-action.danger{border-color:#f0d9d7;background:#fff8f7;color:#a94d48}.cs-action.danger:hover{border-color:#e9bcb8;background:#fff0ef;color:#963a35}.cs-delete-form{margin:0}
    .cs-empty{grid-column:1/-1;padding:48px 18px;text-align:center;color:#829087}.cs-empty i{display:block;margin-bottom:9px;color:#8ab99a;font-size:34px}
    .cs-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 17px;border-top:1px solid #edf2ed;background:#fbfdfb}.cs-pagination .pagination{gap:4px;margin:0}.cs-pagination .page-link{border-color:#dce8df;border-radius:9px!important;color:#3d664e;font-size:11px}.cs-pagination .page-item.active .page-link{border-color:#176b4b;background:#176b4b;color:#fff}.cs-pagination nav p{display:none}
    @media(max-width:1199px){.cs-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cs-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cs-field.search-field{grid-column:1/-1}}
    @media(max-width:767px){.cc-suppliers{padding:13px;border-radius:16px}.cs-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.cs-grid{grid-template-columns:1fr;padding:12px}.cs-filter{padding:13px}.cs-filter-grid{grid-template-columns:1fr}.cs-field.search-field{grid-column:auto}.cs-filter-actions>*{flex:1}.cs-pagination{align-items:flex-start}}


    /* SK Coffee Aura dark-mode support for Supplier cards */
    html[data-cc-theme="dark"] .cc-suppliers {
        --cs-ink: var(--cc-theme-text);
        --cs-muted: var(--cc-theme-muted);
        --cs-line: var(--cc-theme-border);
        background: linear-gradient(180deg, var(--cc-theme-surface-muted), var(--cc-theme-bg) 300px) !important;
        color: var(--cc-theme-text) !important;
    }
    html[data-cc-theme="dark"] .cc-suppliers .cs-title,
    html[data-cc-theme="dark"] .cc-suppliers .cs-directory-title,
    html[data-cc-theme="dark"] .cc-suppliers .cs-name,
    html[data-cc-theme="dark"] .cc-suppliers .cs-stat-value,
    html[data-cc-theme="dark"] .cc-suppliers .cs-filter-title,
    html[data-cc-theme="dark"] .cc-suppliers .cs-info,
    html[data-cc-theme="dark"] .cc-suppliers .cs-field label { color: var(--cc-theme-text) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-subtitle,
    html[data-cc-theme="dark"] .cc-suppliers .cs-stat-label,
    html[data-cc-theme="dark"] .cc-suppliers .cs-stat-note,
    html[data-cc-theme="dark"] .cc-suppliers .cs-directory-meta,
    html[data-cc-theme="dark"] .cc-suppliers .cs-id,
    html[data-cc-theme="dark"] .cc-suppliers .cs-record-type,
    html[data-cc-theme="dark"] .cc-suppliers .cs-filter-hint { color: var(--cc-theme-muted) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-stat,
    html[data-cc-theme="dark"] .cc-suppliers .cs-filter,
    html[data-cc-theme="dark"] .cc-suppliers .cs-directory,
    html[data-cc-theme="dark"] .cc-suppliers .cs-card,
    html[data-cc-theme="dark"] .cc-suppliers .cs-card-footer,
    html[data-cc-theme="dark"] .cc-suppliers .cs-pagination {
        background: var(--cc-theme-surface) !important;
        border-color: var(--cc-theme-border) !important;
        color: var(--cc-theme-text) !important;
        box-shadow: var(--cc-theme-shadow);
    }
    html[data-cc-theme="dark"] .cc-suppliers .cs-directory-head { background: var(--cc-theme-surface-raised) !important; border-color: var(--cc-theme-border) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-avatar,
    html[data-cc-theme="dark"] .cc-suppliers .cs-stat-icon,
    html[data-cc-theme="dark"] .cc-suppliers .cs-filter-icon { background: var(--cc-theme-green-soft) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-green) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .form-control,
    html[data-cc-theme="dark"] .cc-suppliers .form-select { background: var(--cc-theme-input) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-text) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-reset { background: var(--cc-theme-surface-raised) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-text) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-action { background: var(--cc-theme-green-soft) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-green) !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-action.danger { background: #42282a !important; border-color: #654044 !important; color: #ffb7b4 !important; }
    html[data-cc-theme="dark"] .cc-suppliers .cs-pagination .page-link { background: var(--cc-theme-surface-raised); border-color: var(--cc-theme-border); color: var(--cc-theme-text); }
    html[data-cc-theme="dark"] .cc-suppliers .cs-pagination .page-item.active .page-link { background: var(--cc-theme-green) !important; border-color: var(--cc-theme-green) !important; color: #102118 !important; }

    </style>
@endpush

@section('content')
<div class="cc-suppliers">
    <div class="cs-heading">
        <div><div class="cs-kicker"><i class="bi bi-diagram-3 me-1"></i> Procurement & supply network</div><h1 class="cs-title">Suppliers</h1><p class="cs-subtitle">Manage vendor contacts and keep purchasing relationships organized in one place.</p></div>
        <div class="cs-actions">
            @include('admin.partials.export-actions', ['exportType' => 'suppliers'])
            <a href="{{ route('supplier.create') }}" class="cs-add"><i class="bi bi-plus-lg"></i> Add supplier</a>
        </div>
    </div>

    <div class="cs-stats">
        <div class="cs-stat"><div><div class="cs-stat-label">Total suppliers</div><div class="cs-stat-value">{{ number_format($totalSupplier) }}</div><div class="cs-stat-note">Registered supply partners</div></div><span class="cs-stat-icon"><i class="bi bi-buildings"></i></span></div>
        <div class="cs-stat"><div><div class="cs-stat-label">Email contacts</div><div class="cs-stat-value">{{ number_format($suppliersWithEmail) }}</div><div class="cs-stat-note">Available email addresses</div></div><span class="cs-stat-icon"><i class="bi bi-envelope"></i></span></div>
        <div class="cs-stat"><div><div class="cs-stat-label">Phone contacts</div><div class="cs-stat-value">{{ number_format($suppliersWithPhone) }}</div><div class="cs-stat-note">Available phone numbers</div></div><span class="cs-stat-icon"><i class="bi bi-telephone"></i></span></div>
        <div class="cs-stat"><div><div class="cs-stat-label">Locations covered</div><div class="cs-stat-value">{{ number_format($supplierLocations) }}</div><div class="cs-stat-note">Distinct supplier locations</div></div><span class="cs-stat-icon"><i class="bi bi-geo-alt"></i></span></div>
    </div>

    @include('admin.message.message')
    @if(session('error'))<div class="alert alert-warning border-0 rounded-3 d-flex align-items-start gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill mt-1"></i><div>{{ session('error') }}</div></div>@endif
    @if(session('supplier_update'))<div class="alert alert-success border-0 rounded-3 d-flex align-items-start gap-2" role="alert"><i class="bi bi-check-circle-fill mt-1"></i><div>{{ session('supplier_update') }}</div></div>@endif

    <section class="cs-filter">
        <div class="cs-filter-head"><span class="cs-filter-icon"><i class="bi bi-funnel-fill"></i></span><div><h2 class="cs-filter-title">Find suppliers</h2><p class="cs-filter-hint">Search by supplier name or contact detail, then choose the display order.</p></div></div>
        <form method="GET" action="{{ route('supplier.list') }}" class="cs-filter-grid">
            <div class="cs-field search-field"><label for="supplierSearch">Search suppliers</label><input id="supplierSearch" class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Name, email, phone or location..."></div>
            <div class="cs-field"><label for="supplierSort">Sort by</label><select id="supplierSort" name="sort_by" class="form-select"><option value="supplier_id" @selected(request('sort_by', 'supplier_id') === 'supplier_id')>Recently added</option><option value="name" @selected(request('sort_by') === 'name')>Supplier name</option><option value="address" @selected(request('sort_by') === 'address')>Location</option></select></div>
            <div class="cs-field"><label for="supplierDirection">Order</label><select id="supplierDirection" name="sort_dir" class="form-select"><option value="desc" @selected(request('sort_dir', 'desc') === 'desc')>Descending</option><option value="asc" @selected(request('sort_dir') === 'asc')>Ascending</option></select></div>
            <div class="cs-filter-actions"><button type="submit" class="cs-apply"><i class="bi bi-search"></i> Apply filters</button><a href="{{ route('supplier.list') }}" class="cs-reset" title="Clear filters" aria-label="Clear filters"><i class="bi bi-arrow-counterclockwise"></i></a></div>
        </form>
    </section>

    <section class="cs-directory">
        <header class="cs-directory-head"><div><h2 class="cs-directory-title">Supplier directory</h2><div class="cs-directory-meta">Showing {{ $supp_key->firstItem() ?? 0 }}–{{ $supp_key->lastItem() ?? 0 }} of {{ number_format($supp_key->total()) }} suppliers</div></div><span class="badge rounded-pill text-bg-light border"><i class="bi bi-grid-3x3-gap-fill text-success me-1"></i>Card view · {{ $supp_key->count() }} shown</span></header>
        <div class="cs-grid">
            @forelse($supp_key as $supp)
                @php
                    $supplierName = trim((string) ($supp->name ?? '')) ?: 'Unnamed supplier';
                    $supplierInitial = function_exists('mb_substr') ? mb_substr($supplierName, 0, 1) : substr($supplierName, 0, 1);
                    $phoneLink = preg_replace('/[^0-9+]/', '', (string) ($supp->phone ?? ''));
                @endphp
                <article class="cs-card">
                    <header class="cs-card-head"><span class="cs-avatar">{{ strtoupper($supplierInitial ?: 'S') }}</span><div class="cs-card-title-wrap"><h3 class="cs-name">{{ $supplierName }}</h3><div class="cs-id">SUP-{{ str_pad((string) $supp->supplier_id, 4, '0', STR_PAD_LEFT) }}</div></div></header>
                    <div class="cs-card-body">
                        @if($supp->phone)<div class="cs-info"><i class="bi bi-telephone"></i><a href="tel:{{ $phoneLink }}">{{ $supp->phone }}</a></div>@else<div class="cs-info muted"><i class="bi bi-telephone"></i><span>No phone number</span></div>@endif
                        @if($supp->email)<div class="cs-info"><i class="bi bi-envelope"></i><a href="mailto:{{ $supp->email }}">{{ $supp->email }}</a></div>@else<div class="cs-info muted"><i class="bi bi-envelope"></i><span>No email address</span></div>@endif
                        <div class="cs-info"><i class="bi bi-geo-alt-fill"></i><span>{{ $supp->address ?: 'Location not provided' }}</span></div>
                    </div>
                    <footer class="cs-card-footer">
                        <span class="cs-record-type"><i class="bi bi-box-seam"></i> Supply partner</span>
                        <div class="cs-card-actions"><a href="{{ route('supplier.edit', $supp->supplier_id) }}" class="cs-action" title="Edit supplier"><i class="bi bi-pencil-square"></i> Edit</a>
                            <form action="{{ route('supplier.delete', $supp->supplier_id) }}" method="POST" class="cs-delete-form" onsubmit="return confirm('Delete this supplier? This is only possible when the supplier is not linked to products or purchase history.')">
                                @csrf @method('DELETE')<button type="submit" class="cs-action danger" title="Delete supplier"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    </footer>
                </article>
            @empty
                <div class="cs-empty"><i class="bi bi-buildings"></i>@if(request()->filled('search'))<h3 class="h6 fw-bold mb-2">No suppliers match your search</h3><p class="small mb-3">Try another name, email, phone number or location.</p><a href="{{ route('supplier.list') }}" class="btn btn-cc-light btn-sm">Clear search</a>@else<h3 class="h6 fw-bold mb-2">No suppliers added yet</h3><p class="small mb-3">Add your first supplier to organize purchasing contacts.</p><a href="{{ route('supplier.create') }}" class="cs-add"><i class="bi bi-plus-lg"></i> Add first supplier</a>@endif</div>
            @endforelse
        </div>
        @if($supp_key->hasPages())<footer class="cs-pagination"><span class="small text-muted">Page {{ $supp_key->currentPage() }} of {{ max(1, $supp_key->lastPage()) }}</span>{{ $supp_key->links('pagination::simple-bootstrap-5') }}</footer>@endif
    </section>
</div>
@endsection
