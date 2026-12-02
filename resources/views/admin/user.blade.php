@extends('layout.admin')

@section('page_title', 'Customer accounts')
@section('topbar_title', 'Customer accounts')

@push('styles')
<style>
    .cc-customer-accounts{--cca-ink:#20372a;--cca-muted:#78867d;--cca-line:#e3ece5;--cca-green:#176b4b;--cca-soft:#edf6ef;background:linear-gradient(180deg,#edf5ef 0,#f5f8f5 270px,#f5f8f5 100%);border-radius:22px;padding:clamp(14px,2vw,25px);color:var(--cca-ink)}
    .cc-customer-accounts *{box-sizing:border-box}
    .cca-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .cca-kicker{font-size:10px;font-weight:850;letter-spacing:.15em;text-transform:uppercase;color:#4b8768}
    .cca-title{margin:4px 0;color:#1d3529;font-size:clamp(24px,3vw,31px);font-weight:850;letter-spacing:-.045em}
    .cca-subtitle{max-width:780px;margin:0;color:var(--cca-muted);font-size:13px;line-height:1.65}
    .cca-heading-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
    .cca-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:16px}
    .cca-stat{display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;padding:15px 17px;border:1px solid #d5e7d9;border-radius:15px;background:linear-gradient(135deg,#fff,#f1f8f3);box-shadow:0 5px 15px #204b3010}
    .cca-stat-label{color:#77857b;font-size:10px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}
    .cca-stat-value{margin-top:3px;color:#1b3f2e;font-size:24px;font-weight:850;letter-spacing:-.04em;line-height:1.15}
    .cca-stat-note{margin-top:3px;color:#89968d;font-size:10px}
    .cca-stat-icon{display:grid;place-items:center;width:41px;height:41px;flex:0 0 41px;border-radius:13px;background:#dff0e4;color:var(--cca-green);font-size:19px}
    .cca-filter{margin-bottom:16px;padding:16px 17px;border:1px solid #cfe4d4;border-radius:17px;background:linear-gradient(120deg,#e4f1e7,#f0f7f1);box-shadow:inset 0 1px 0 #ffffffbf}
    .cca-filter-head{display:flex;align-items:center;gap:10px;margin-bottom:13px}
    .cca-filter-icon{display:grid;place-items:center;width:34px;height:34px;border-radius:11px;background:#cfe8d5;color:var(--cca-green)}
    .cca-filter-title{margin:0;color:#214b35;font-size:14px;font-weight:850}
    .cca-filter-hint{margin:2px 0 0;color:#688071;font-size:11px}
    .cca-filter-fields{display:grid;grid-template-columns:minmax(220px,2fr) minmax(140px,1fr) minmax(150px,1fr) auto;gap:9px;align-items:end}
    .cca-field{min-width:0}.cca-field label{display:block;margin:0 0 6px;color:#53705e;font-size:9px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}
    .cc-customer-accounts .form-control,.cc-customer-accounts .form-select{width:100%;height:41px;min-width:0;border:1px solid #d7e4da;border-radius:10px;background:#fff;color:#24382c;font-size:12px;box-shadow:none}
    .cc-customer-accounts .form-control:focus,.cc-customer-accounts .form-select:focus{border-color:#64a77b;box-shadow:0 0 0 3px #176b4b18}
    .cca-filter-actions{display:flex;gap:7px}
    .cca-apply,.cca-reset{height:41px;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:0 13px;border-radius:10px;font-size:11px;font-weight:800;white-space:nowrap;text-decoration:none}
    .cca-apply{border:0;background:var(--cca-green);color:#fff}.cca-apply:hover{background:#104d38;color:#fff}
    .cca-reset{border:1px solid #cbdacf;background:#f8fbf8;color:#496452}.cca-reset:hover{background:#e7f2e9;color:#176b4b}
    .cca-directory{overflow:hidden;border:1px solid var(--cca-line);border-radius:17px;background:#fff;box-shadow:0 8px 24px #204b300c}
    .cca-directory-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:15px 18px;border-bottom:1px solid var(--cca-line);background:linear-gradient(90deg,#f1f7f2,#fff)}
    .cca-directory-title{margin:0;color:#1d3d2c;font-size:15px;font-weight:850}.cca-directory-meta{margin-top:3px;color:#7b8980;font-size:11px}
    .cca-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;padding:16px}
    .cca-card{display:flex;flex-direction:column;min-width:0;overflow:hidden;border:1px solid #e2ebe4;border-radius:17px;background:#fff;box-shadow:0 7px 20px #204b300c;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
    .cca-card:hover{transform:translateY(-2px);border-color:#c7dfcd;box-shadow:0 13px 28px #204b3017}
    .cca-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:14px 14px 10px}
    .cca-person{display:flex;align-items:center;gap:11px;min-width:0}
    .cca-avatar{display:grid;place-items:center;width:45px;height:45px;flex:0 0 45px;border:1px solid #dcebe0;border-radius:14px;background:linear-gradient(145deg,#e8f4eb,#dcefe1);color:#176b4b;font-size:17px;font-weight:900}
    .cca-person-copy{min-width:0}.cca-name{margin:0;color:#203b2b;font-size:14px;font-weight:850;line-height:1.35;overflow-wrap:anywhere}.cca-id{margin-top:4px;color:#89958d;font-size:10px;font-weight:750;letter-spacing:.035em}
    .cca-status{display:inline-flex;align-items:center;gap:5px;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:850;white-space:nowrap}
    .cca-status.active{background:#e4f4e8;color:#237247}.cca-status.inactive{background:#fff0ef;color:#ad4945}
    .cca-card-body{display:grid;gap:9px;padding:0 14px 13px}
    .cca-info{display:flex;align-items:flex-start;gap:9px;min-width:0;color:#526258;font-size:11px;line-height:1.5}
    .cca-info i{width:14px;flex:0 0 14px;margin-top:1px;color:#83a18d;text-align:center}
    .cca-info span,.cca-info a{min-width:0;overflow-wrap:anywhere;color:inherit;text-decoration:none}.cca-info a:hover{color:#176b4b;text-decoration:underline}
    .cca-metrics{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:2px}
    .cca-metric{padding:9px 10px;border:1px solid #e7efe8;border-radius:11px;background:#f8fbf8}
    .cca-metric-label{color:#8a968e;font-size:9px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .cca-metric-value{margin-top:3px;color:#2a573b;font-size:14px;font-weight:850}
    .cca-card-footer{display:grid;grid-template-columns:1fr;gap:8px;margin-top:auto;padding:12px 14px 14px;border-top:1px solid #edf2ed;background:#fbfdfb}
    .cca-card-actions{display:flex;gap:7px;align-items:center}
    .cca-edit{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:34px;padding:0 12px;border:1px solid #cbded0;border-radius:10px;background:#eef6f0;color:#276344;text-decoration:none;font-size:11px;font-weight:800}
    .cca-edit:hover{border-color:#a9cfb3;background:#e3f1e6;color:#176b4b}
    .cca-status-form{display:flex;flex:1;gap:6px;min-width:0}.cca-status-form .form-select{height:34px;min-width:0;border-radius:9px;border-color:#dce8df;font-size:10px}
    .cca-status-save{display:inline-grid;place-items:center;width:35px;height:34px;flex:0 0 35px;border:1px solid #cde2d2;border-radius:9px;background:#fff;color:#287347}
    .cca-status-save:hover{background:#eaf5ed}
    .cca-archive-form{margin:0}.cca-archive{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;min-height:33px;border:1px solid #f0d9d7;border-radius:9px;background:#fff8f7;color:#a94d48;font-size:10px;font-weight:800}
    .cca-archive:hover:not(:disabled){border-color:#e9bcb8;background:#fff0ef;color:#963a35}.cca-archive:disabled{opacity:.45;cursor:not-allowed}
    .cca-empty{grid-column:1/-1;padding:48px 18px;text-align:center;color:#829087}.cca-empty i{display:block;margin-bottom:9px;color:#8ab99a;font-size:34px}
    .cca-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 17px;border-top:1px solid #edf2ed;background:#fbfdfb}.cca-pagination .pagination{gap:4px;margin:0}.cca-pagination .page-link{border-color:#dce8df;border-radius:9px!important;color:#3d664e;font-size:11px}.cca-pagination .page-item.active .page-link{border-color:#176b4b;background:#176b4b;color:#fff}.cca-pagination nav p{display:none}
    @media(max-width:1199px){.cca-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cca-filter-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.cca-field.search-field{grid-column:1/-1}}
    @media(max-width:767px){.cc-customer-accounts{padding:13px;border-radius:16px}.cca-stats{grid-template-columns:1fr}.cca-grid{grid-template-columns:1fr;padding:12px}.cca-filter{padding:13px}.cca-filter-fields{grid-template-columns:1fr}.cca-field.search-field{grid-column:auto}.cca-filter-actions>*{flex:1}.cca-pagination{align-items:flex-start}}


    /* SK Coffee Aura dark-mode support for Customer Account cards */
    html[data-cc-theme="dark"] .cc-customer-accounts {
        --cca-ink: var(--cc-theme-text);
        --cca-muted: var(--cc-theme-muted);
        --cca-line: var(--cc-theme-border);
        --cca-soft: var(--cc-theme-surface-muted);
        background: linear-gradient(180deg, var(--cc-theme-surface-muted), var(--cc-theme-bg) 300px) !important;
        color: var(--cc-theme-text) !important;
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-title,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-directory-title,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-name,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-metric-value,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-stat-value,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-filter-title,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-info,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-field label { color: var(--cc-theme-text) !important; }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-subtitle,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-stat-label,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-stat-note,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-directory-meta,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-id,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-metric-label,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-filter-hint { color: var(--cc-theme-muted) !important; }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-stat,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-filter,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-directory,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-card,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-metric,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-card-footer,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-pagination { 
        background: var(--cc-theme-surface) !important;
        border-color: var(--cc-theme-border) !important;
        color: var(--cc-theme-text) !important;
        box-shadow: var(--cc-theme-shadow);
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-directory-head {
        background: var(--cc-theme-surface-raised) !important;
        border-color: var(--cc-theme-border) !important;
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-avatar,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-stat-icon,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-filter-icon {
        background: var(--cc-theme-green-soft) !important;
        border-color: var(--cc-theme-border) !important;
        color: var(--cc-theme-green) !important;
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .form-control,
    html[data-cc-theme="dark"] .cc-customer-accounts .form-select,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-status-form .form-select {
        background: var(--cc-theme-input) !important;
        border-color: var(--cc-theme-border) !important;
        color: var(--cc-theme-text) !important;
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-reset,
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-status-save {
        background: var(--cc-theme-surface-raised) !important;
        border-color: var(--cc-theme-border) !important;
        color: var(--cc-theme-text) !important;
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-edit {
        background: var(--cc-theme-green-soft) !important;
        border-color: var(--cc-theme-border) !important;
        color: var(--cc-theme-green) !important;
    }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-status.active { background: #1e4935 !important; color: #9ce0b5 !important; }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-status.inactive { background: #4a2a2b !important; color: #ffb7b4 !important; }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-archive { background: #42282a !important; border-color: #654044 !important; color: #ffb7b4 !important; }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-pagination .page-link { background: var(--cc-theme-surface-raised); border-color: var(--cc-theme-border); color: var(--cc-theme-text); }
    html[data-cc-theme="dark"] .cc-customer-accounts .cca-pagination .page-item.active .page-link { background: var(--cc-theme-green) !important; border-color: var(--cc-theme-green) !important; color: #102118 !important; }

    </style>
@endpush

@section('content')
<div class="cc-customer-accounts">
    <div class="cca-heading">
        <div>
            <div class="cca-kicker"><i class="bi bi-people-fill me-1"></i> People & relationships</div>
            <h1 class="cca-title">Customer accounts</h1>
            <p class="cca-subtitle">Manage website customer sign-ins, account access and customer relationships. Walk-in customer records remain available to existing orders and reports.</p>
        </div>
        <div class="cca-heading-actions">
            @include('admin.partials.export-actions', ['exportType' => 'customer-accounts'])
        </div>
    </div>

    <div class="cca-stats">
        <div class="cca-stat"><div><div class="cca-stat-label">Registered accounts</div><div class="cca-stat-value">{{ number_format($totalCustomerAccounts) }}</div><div class="cca-stat-note">Website customer logins</div></div><span class="cca-stat-icon"><i class="bi bi-people-fill"></i></span></div>
        <div class="cca-stat"><div><div class="cca-stat-label">Active accounts</div><div class="cca-stat-value">{{ number_format($activeCustomerAccounts) }}</div><div class="cca-stat-note">Can sign in to the store</div></div><span class="cca-stat-icon"><i class="bi bi-person-check-fill"></i></span></div>
        <div class="cca-stat"><div><div class="cca-stat-label">Inactive accounts</div><div class="cca-stat-value">{{ number_format($inactiveCustomerAccounts) }}</div><div class="cca-stat-note">Sign-in currently disabled</div></div><span class="cca-stat-icon"><i class="bi bi-person-x-fill"></i></span></div>
    </div>

    <div class="cca-filter">
        <div class="cca-filter-head"><span class="cca-filter-icon"><i class="bi bi-funnel-fill"></i></span><div><h2 class="cca-filter-title">Find customer accounts</h2><p class="cca-filter-hint">Search contact details, filter account status and choose registration order.</p></div></div>
        <form method="GET" action="{{ route('auth.list') }}">
            @include('admin.partials.date-filter-panel', [
                'dateFilter' => $dateFilter,
                'dateFromField' => 'start_date',
                'dateToField' => 'end_date',
                'dateFilterTitle' => 'Registration date',
                'dateFilterHint' => 'Filter website customer accounts by registration date.',
            ])
            <div class="cca-filter-fields">
                <div class="cca-field search-field"><label for="customerSearch">Search customers</label><input id="customerSearch" type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, phone, email or username"></div>
                <div class="cca-field"><label for="customerStatus">Status</label><select id="customerStatus" name="status" class="form-select"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
                <div class="cca-field"><label for="customerSortDir">Registration order</label><input type="hidden" name="sort_by" value="created_at"><select id="customerSortDir" name="sort_dir" class="form-select"><option value="desc" @selected(request('sort_dir', 'desc') === 'desc')>Newest first</option><option value="asc" @selected(request('sort_dir') === 'asc')>Oldest first</option></select></div>
                <div class="cca-filter-actions"><button class="cca-apply" type="submit"><i class="bi bi-search"></i> Apply filters</button><a href="{{ route('auth.list') }}" class="cca-reset" title="Reset filters" aria-label="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a></div>
            </div>
        </form>
    </div>

    @if(session('success'))<div class="cca-alert alert alert-success border-0 rounded-3 py-2 px-3 small">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="cca-alert alert alert-warning border-0 rounded-3 py-2 px-3 small">{{ session('error') }}</div>@endif

    <section class="cca-directory">
        <header class="cca-directory-head">
            <div><h2 class="cca-directory-title">Website customer directory</h2><div class="cca-directory-meta">Showing {{ $customerAccounts->firstItem() ?? 0 }}–{{ $customerAccounts->lastItem() ?? 0 }} of {{ number_format($customerAccounts->total()) }} accounts</div></div>
            <span class="badge rounded-pill text-bg-light border"><i class="bi bi-grid-3x3-gap-fill text-success me-1"></i>Card view · {{ $customerAccounts->count() }} shown</span>
        </header>
        <div class="cca-grid">
            @forelse($customerAccounts as $account)
                @php
                    $accountName = trim((string) ($account->name ?? '')) ?: 'Unnamed customer';
                    $isActive = strtolower((string) ($account->status ?? '')) === 'active';
                    $ordersCount = $account->customer?->orders?->count() ?? 0;
                    $initial = function_exists('mb_substr') ? mb_substr($accountName, 0, 1) : substr($accountName, 0, 1);
                @endphp
                <article class="cca-card">
                    <div class="cca-card-top">
                        <div class="cca-person"><span class="cca-avatar">{{ strtoupper($initial ?: 'C') }}</span><div class="cca-person-copy"><h3 class="cca-name">{{ $accountName }}</h3><div class="cca-id">CUSTOMER #{{ $account->customer?->customer_id ?? $account->user_id }}</div></div></div>
                        <span class="cca-status {{ $isActive ? 'active' : 'inactive' }}"><i class="bi {{ $isActive ? 'bi-check-circle-fill' : 'bi-pause-circle-fill' }}"></i>{{ $isActive ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <div class="cca-card-body">
                        <div class="cca-info"><i class="bi bi-telephone"></i><span>{{ $account->phone ?: 'No phone number' }}</span></div>
                        <div class="cca-info"><i class="bi bi-envelope"></i><span>{{ $account->email ?: 'No email address' }}</span></div>
                        <div class="cca-metrics">
                            <div class="cca-metric"><div class="cca-metric-label">Orders</div><div class="cca-metric-value"><i class="bi bi-bag-check me-1"></i>{{ number_format($ordersCount) }}</div></div>
                            <div class="cca-metric"><div class="cca-metric-label">Registered</div><div class="cca-metric-value" style="font-size:12px">{{ $account->created_at?->format('d M Y') ?? '—' }}</div></div>
                        </div>
                    </div>
                    <footer class="cca-card-footer">
                        <div class="cca-card-actions">
                            <a href="{{ route('customer.accounts.edit', $account->user_id) }}" class="cca-edit"><i class="bi bi-pencil-square"></i> Edit</a>
                            <form method="POST" action="{{ route('customer.accounts.status', $account->user_id) }}" class="cca-status-form">
                                @csrf @method('PATCH')
                                <select name="status" class="form-select" aria-label="Account status for {{ $accountName }}" required>
                                    <option value="active" @selected($isActive)>Active</option>
                                    <option value="inactive" @selected(!$isActive)>Inactive</option>
                                </select>
                                <button type="submit" class="cca-status-save" title="Save account status" aria-label="Save account status"><i class="bi bi-check2"></i></button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('customer.accounts.archive', $account->user_id) }}" class="cca-archive-form" onsubmit="return confirm('Archive this customer account? Sign-in will be disabled and the phone/Telegram identity released. Existing customer and order history will be preserved. The email remains reserved.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="cca-archive" title="Archive account and release phone" {{ empty($account->phone) ? 'disabled' : '' }}><i class="bi bi-archive"></i> Archive &amp; release phone</button>
                        </form>
                    </footer>
                </article>
            @empty
                <div class="cca-empty"><i class="bi bi-person-lines-fill"></i><h3 class="h6 fw-bold mt-2">No customer accounts found</h3><p class="small mb-0">Try changing the filters. New website registrations will appear here.</p></div>
            @endforelse
        </div>
        <footer class="cca-pagination"><span class="small text-muted">Page {{ $customerAccounts->currentPage() }} of {{ max(1, $customerAccounts->lastPage()) }}</span>{{ $customerAccounts->links('pagination::simple-bootstrap-5') }}</footer>
    </section>
</div>
@endsection
