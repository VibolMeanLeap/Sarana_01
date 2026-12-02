@extends('layout.admin')
@section('page_title', 'Categories')
@section('topbar_title', 'Product categories')
@section('content')
<style>
    .cc-module{--g:#176b4b;--gd:#104d38;--gs:#e9f4ee;--gb:#d6e9dc;--ink:#20312a;--muted:#748178;--line:#e5eee8;background:linear-gradient(180deg,#edf5ef 0,#f5f8f5 260px,#f5f8f5 100%);border-radius:22px;padding:clamp(16px,2.2vw,28px);color:var(--ink)}
    .cc-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:20px}.cc-kicker{font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#4b8768}.cc-title{font-size:clamp(24px,3vw,30px);font-weight:800;letter-spacing:-.04em;margin:4px 0;color:#1d3529}.cc-subtitle{color:var(--muted);margin:0;font-size:13px}.cc-actions{display:flex;gap:9px;align-items:center;flex-wrap:wrap}.cc-btn-primary{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border:0;border-radius:12px;background:var(--g);color:#fff;text-decoration:none;font-weight:700;box-shadow:0 7px 16px #176b4b22}.cc-btn-primary:hover{background:var(--gd);color:#fff;transform:translateY(-1px)}
    .cc-stat{height:100%;border:1px solid var(--gb);border-radius:16px;padding:16px 18px;background:linear-gradient(135deg,#fff 0,#f2f8f3 100%);display:flex;align-items:center;justify-content:space-between;gap:12px;box-shadow:0 5px 15px #204b3010}.cc-stat-label{font-size:12px;color:#748178;font-weight:700}.cc-stat-value{font-size:25px;font-weight:800;letter-spacing:-.04em;color:#1b3f2e}.cc-stat-icon{width:44px;height:44px;border-radius:14px;background:#dff0e4;color:var(--g);display:grid;place-items:center;font-size:20px}
    .cc-filter{background:linear-gradient(120deg,#e4f1e7,#f0f7f1);border:1px solid #cfe4d4;border-radius:17px;padding:17px;margin:18px 0}.cc-filter-head{display:flex;align-items:center;gap:10px;margin-bottom:13px}.cc-filter-icon{width:34px;height:34px;display:grid;place-items:center;border-radius:11px;background:#cfe8d5;color:#176b4b}.cc-filter-title{font-weight:800;font-size:14px;margin:0;color:#214b35}.cc-filter-hint{font-size:12px;color:#688071;margin:2px 0 0}.cc-field label{font-size:11px;font-weight:800;letter-spacing:.04em;color:#53705e;margin:0 0 6px;display:block}.cc-module .form-control,.cc-module .form-select{height:42px;border:1px solid #d7e4da;border-radius:10px;background-color:#fff;color:#24382c;font-size:13px;box-shadow:none}.cc-module .form-control:focus,.cc-module .form-select:focus{border-color:#64a77b;box-shadow:0 0 0 3px #176b4b18}.cc-btn-filter{height:42px;border:0;border-radius:10px;background:#176b4b;color:white;padding:0 17px;font-weight:700}.cc-btn-filter:hover{background:#104d38}.cc-btn-reset{height:42px;display:inline-flex;align-items:center;justify-content:center;padding:0 14px;border:1px solid #cbdacf;border-radius:10px;background:#f8fbf8;color:#496452;text-decoration:none;font-weight:700}.cc-table-card{background:#fff;border:1px solid var(--line);border-radius:17px;overflow:hidden;box-shadow:0 8px 24px #204b300c}.cc-table-head{padding:16px 19px;display:flex;justify-content:space-between;align-items:center;gap:12px;border-bottom:1px solid var(--line);background:linear-gradient(90deg,#f3f8f4,#fff)}.cc-table-title{font-size:15px;font-weight:800;margin:0;color:#1d3d2c}.cc-table-meta{font-size:12px;color:#7b8980}.cc-table{width:100%;border-collapse:separate;border-spacing:0}.cc-table thead th{background:#edf5ef;color:#567362;text-transform:uppercase;letter-spacing:.07em;font-size:10px;font-weight:800;padding:12px 16px;white-space:nowrap;border-bottom:1px solid #dce9df}.cc-table tbody td{padding:14px 16px;border-bottom:1px solid #edf2ed;color:#2c3c32;font-size:13px;vertical-align:middle}.cc-table tbody tr:hover{background:#f6faf6}.cc-category-name{font-weight:800;color:#244a33}.cc-category-mark{width:34px;height:34px;border-radius:11px;display:inline-grid;place-items:center;background:#e5f2e8;color:#176b4b;margin-right:10px}.cc-action{width:34px;height:34px;border:1px solid #e2ece5;border-radius:10px;background:#fff;color:#527461;display:inline-grid;place-items:center;text-decoration:none}.cc-action:hover{background:#e9f4ee;color:#176b4b;border-color:#bddac5}.cc-action.danger{color:#b65353}.cc-action.danger:hover{background:#fff0f0;border-color:#f0caca}.cc-empty{padding:46px 20px;text-align:center;color:#829087}.cc-empty i{font-size:32px;color:#8ab99a}.cc-pagination{padding:14px 18px;display:flex;justify-content:flex-end}.cc-pagination nav p{display:none}.cc-pagination .pagination{margin:0;gap:4px}.cc-pagination .page-link{border-radius:9px!important;border-color:#dce8df;color:#3d664e}.cc-pagination .page-item.active .page-link{background:#176b4b;border-color:#176b4b}.cc-alert{border-radius:12px;border:1px solid #c8e4cf;background:#eef8f0;color:#285f3b;padding:11px 14px;margin-bottom:15px;font-size:13px}.cc-alert.error{border-color:#f1cccc;background:#fff3f3;color:#a53c3c}
    @media(max-width:767px){.cc-module{padding:14px;border-radius:16px}.cc-filter{padding:13px}.cc-table thead th,.cc-table tbody td{padding:11px 12px}}

    /* Responsive category cards */
    .cc-category-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;padding:17px}
    .cc-category-card{min-width:0;display:flex;flex-direction:column;padding:13px;border:1px solid #e2ebe4;border-radius:18px;background:#fff;box-shadow:0 8px 22px #204b3010;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
    .cc-category-card:hover{transform:translateY(-3px);border-color:#c7dfcd;box-shadow:0 14px 30px #204b3018}
    .cc-category-card-visual{position:relative;display:grid;place-items:center;min-height:112px;border:1px solid #e9f0e8;border-radius:13px;background:linear-gradient(145deg,#fbfaf0,#edf5ed);color:#4c8961}
    .cc-category-card-visual i{font-size:35px}
    .cc-category-card-id{position:absolute;top:9px;left:9px;padding:4px 8px;border:1px solid #fff;border-radius:999px;background:#ffffffd9;color:#718076;font-size:9px;font-weight:850}
    .cc-category-card-body{display:flex;flex:1;flex-direction:column;gap:8px;padding:13px 2px 11px}
    .cc-category-card-name{margin:0;color:#244a33;font-size:15px;font-weight:850;line-height:1.35;overflow-wrap:anywhere}
    .cc-category-card-description{display:-webkit-box;min-height:34px;margin:0;color:#79877e;font-size:11px;line-height:1.55;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .cc-category-card-meta{display:flex;align-items:center;gap:6px;color:#849087;font-size:10px;font-weight:750}
    .cc-category-card-footer{display:flex;gap:7px;margin-top:auto;padding-top:10px;border-top:1px solid #edf2ed}.cc-category-card-footer form{flex:0 0 38px;margin:0}.cc-category-card-footer form button{width:100%;height:35px;padding:0}
    .cc-category-card-footer a,.cc-category-card-footer button{min-height:35px;display:inline-flex;flex:1;align-items:center;justify-content:center;gap:6px;padding:0 10px;border:1px solid #e0eae3;border-radius:10px;background:#fff;color:#42664e;text-decoration:none;font-size:10px;font-weight:850}
    .cc-category-card-footer .cc-category-edit{border-color:#176b4b;background:#176b4b;color:#fff}
    .cc-category-card-footer .cc-category-edit:hover{background:#104d38;color:#fff}
    .cc-category-card-footer .cc-category-delete{flex:0 0 38px;color:#a94f4b;cursor:pointer}
    .cc-category-card-footer .cc-category-delete:hover{border-color:#f0caca;background:#fff3f2}
    .cc-category-grid-empty{grid-column:1/-1;padding:45px 20px;text-align:center;color:#829087}
    @media(max-width:1399px){.cc-category-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:1050px){.cc-category-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:520px){.cc-category-grid{grid-template-columns:1fr;padding:12px}}



/* Consolidated card bundle: Category page dark theme */
html[data-cc-theme="dark"] .cc-module {
    --g:#4cbd83; --gd:#279565; --gs:#1c3828; --gb:#365443; --ink:#e4eee7; --muted:#9fb2a5; --line:#344a3b;
    background:linear-gradient(180deg,#192b21 0,#121d17 260px,#121d17 100%);
    color:#e4eee7;
}
html[data-cc-theme="dark"] .cc-module .cc-title,
html[data-cc-theme="dark"] .cc-module .cc-table-title,
html[data-cc-theme="dark"] .cc-module .cc-category-name,
html[data-cc-theme="dark"] .cc-module .cc-category-card-name {color:#e4eee7;}
html[data-cc-theme="dark"] .cc-module .cc-subtitle,
html[data-cc-theme="dark"] .cc-module .cc-table-meta,
html[data-cc-theme="dark"] .cc-module .cc-category-card-description,
html[data-cc-theme="dark"] .cc-module .cc-category-card-meta {color:#9fb2a5;}
html[data-cc-theme="dark"] .cc-module .cc-stat,
html[data-cc-theme="dark"] .cc-module .cc-table-card,
html[data-cc-theme="dark"] .cc-module .cc-category-card {background:#19271f;border-color:#344a3b;box-shadow:0 8px 24px #0004;}
html[data-cc-theme="dark"] .cc-module .cc-stat-label {color:#a9bdb0;}
html[data-cc-theme="dark"] .cc-module .cc-stat-value {color:#e0eee5;}
html[data-cc-theme="dark"] .cc-module .cc-stat-icon,
html[data-cc-theme="dark"] .cc-module .cc-category-mark {background:#294433;color:#91d6a9;}
html[data-cc-theme="dark"] .cc-module .cc-filter {background:linear-gradient(120deg,#20372a,#1a2c21);border-color:#3b5945;}
html[data-cc-theme="dark"] .cc-module .cc-filter-title,
html[data-cc-theme="dark"] .cc-module .cc-field label {color:#c1d7c8;}
html[data-cc-theme="dark"] .cc-module .cc-filter-hint {color:#9bb4a3;}
html[data-cc-theme="dark"] .cc-module .form-control,
html[data-cc-theme="dark"] .cc-module .form-select {background:#111b16;color:#e1ece5;border-color:#3a5042;}
html[data-cc-theme="dark"] .cc-module .form-control::placeholder {color:#82958a;}
html[data-cc-theme="dark"] .cc-module .cc-table-head {background:#1d3025;border-color:#34483b;}
html[data-cc-theme="dark"] .cc-module .cc-category-card-visual {background:linear-gradient(145deg,#26392c,#1d3024);border-color:#3b5042;color:#9bcbaa;}
html[data-cc-theme="dark"] .cc-module .cc-category-card-id {background:#17251ddd;border-color:#405848;color:#bbd2c2;}
html[data-cc-theme="dark"] .cc-module .cc-category-card-footer {border-color:#34483b;}
html[data-cc-theme="dark"] .cc-module .cc-category-card-footer a,
html[data-cc-theme="dark"] .cc-module .cc-action {background:#223329;color:#c3d9ca;border-color:#3a5042;}
html[data-cc-theme="dark"] .cc-module .cc-pagination .page-link {background:#203329;color:#c9dbce;border-color:#3a5042;}
html[data-cc-theme="dark"] .cc-module .cc-empty,
html[data-cc-theme="dark"] .cc-module .cc-category-grid-empty {color:#9eb2a5;}

</style>
<div class="cc-module">
    @if(session('success'))<div class="cc-alert"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>@endif
    @if(session('error'))<div class="cc-alert error"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif
    <div class="cc-head">
        <div><div class="cc-kicker">Catalogue management</div><h1 class="cc-title">Categories</h1><p class="cc-subtitle">Organise products into clear groups and keep your catalogue easy to browse.</p></div>
        <div class="cc-actions">
            @include('admin.partials.export-actions', ['exportType' => 'categories'])
            <a href="{{ route('categories.create') }}" class="cc-btn-primary"><i class="bi bi-plus-lg"></i> Add category</a>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-4"><div class="cc-stat"><div><div class="cc-stat-label">Categories matching filters</div><div class="cc-stat-value">{{ number_format($categories->total()) }}</div></div><span class="cc-stat-icon"><i class="bi bi-collection"></i></span></div></div>
        <div class="col-12 col-sm-6 col-xl-4"><div class="cc-stat"><div><div class="cc-stat-label">Shown on this page</div><div class="cc-stat-value">{{ number_format($categories->count()) }}</div></div><span class="cc-stat-icon"><i class="bi bi-grid-3x3-gap"></i></span></div></div>
        <div class="col-12 col-xl-4"><div class="cc-stat"><div><div class="cc-stat-label">Catalogue organisation</div><div class="fw-bold fs-6 text-success mt-1">Clean & consistent</div><div class="small text-muted">Use simple names your team understands.</div></div><span class="cc-stat-icon"><i class="bi bi-tags"></i></span></div></div>
    </div>
    <section class="cc-filter">
        <div class="cc-filter-head"><span class="cc-filter-icon"><i class="bi bi-funnel"></i></span><div><h2 class="cc-filter-title">Find a category</h2><p class="cc-filter-hint">Search by name or description, then choose how results are arranged.</p></div></div>
        <form action="{{ route('categories.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-lg-5 cc-field"><label for="catSearch">SEARCH</label><input id="catSearch" type="search" name="search" class="form-control" placeholder="Category name or description..." value="{{ request('search') }}"></div>
            <div class="col-6 col-lg-3 cc-field"><label for="catSort">SORT BY</label><select id="catSort" name="sort_by" class="form-select"><option value="category_id" @selected(request('sort_by','category_id')==='category_id')>Recently added</option><option value="category_name" @selected(request('sort_by')==='category_name')>Category name</option></select></div>
            <div class="col-6 col-lg-2 cc-field"><label for="catDir">ORDER</label><select id="catDir" name="sort_dir" class="form-select"><option value="desc" @selected(request('sort_dir','desc')==='desc')>Descending</option><option value="asc" @selected(request('sort_dir')==='asc')>Ascending</option></select></div>
            <div class="col-12 col-lg-2 d-flex gap-2"><button class="cc-btn-filter flex-grow-1" type="submit"><i class="bi bi-search me-1"></i> Search</button><a href="{{ route('categories.index') }}" class="cc-btn-reset" title="Clear filters"><i class="bi bi-arrow-counterclockwise"></i></a></div>
        </form>
    </section>
    <section class="cc-table-card">
        <div class="cc-table-head"><div><h2 class="cc-table-title">Category collection</h2><div class="cc-table-meta">Showing {{ $categories->firstItem() ?? 0 }}–{{ $categories->lastItem() ?? 0 }} of {{ $categories->total() }} categories</div></div><span class="badge rounded-pill text-bg-light border"><i class="bi bi-grid-3x3-gap-fill text-success me-1"></i>Card view · {{ $categories->count() }} shown</span></div>
        <div class="cc-category-grid">
            @forelse($categories as $row)
                <article class="cc-category-card">
                    <div class="cc-category-card-visual">
                        <span class="cc-category-card-id">CATEGORY #{{ $row->category_id }}</span>
                        <i class="bi bi-collection-fill"></i>
                    </div>
                    <div class="cc-category-card-body">
                        <h3 class="cc-category-card-name">{{ $row->category_name }}</h3>
                        <p class="cc-category-card-description">{{ $row->description ?: 'No description added for this category yet.' }}</p>
                        <div class="cc-category-card-meta"><i class="bi bi-box-seam"></i> Product grouping</div>
                    </div>
                    <footer class="cc-category-card-footer">
                        <a href="{{ route('products.index', ['category' => $row->category_id]) }}"><i class="bi bi-box-seam"></i> View products</a>
                        <a href="{{ route('categories.edit', $row->category_id) }}" class="cc-category-edit"><i class="bi bi-pencil-square"></i> Edit</a>
                        <form action="{{ route('categories.destroy', $row->category_id) }}" method="POST" onsubmit="return confirm('Delete category {{ addslashes($row->category_name) }}? Categories that still contain products cannot be deleted.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="cc-category-delete" title="Delete category" aria-label="Delete {{ $row->category_name }}"><i class="bi bi-trash3"></i></button>
                        </form>
                    </footer>
                </article>
            @empty
                <div class="cc-category-grid-empty">
                    <i class="bi bi-collection d-block mb-2" style="font-size:32px;color:#8ab99a"></i>
                    <div class="fw-bold text-dark">No categories found</div>
                    <div class="small">Try another search or create your first category.</div>
                    <a href="{{ route('categories.create') }}" class="cc-btn-primary mt-3"><i class="bi bi-plus-lg"></i> Add category</a>
                </div>
            @endforelse
        </div>
        <div class="cc-pagination">{{ $categories->links('pagination::simple-bootstrap-5') }}</div>
    </section>
</div>
@endsection
