@extends('layout.admin')
@section('page_title', 'Purchases')
@section('topbar_title', 'Purchasing & suppliers')
@section('content')
    <style>
        .cc-purchase {
            --g: #176b4b;
            --gd: #104d38;
            --gs: #e9f4ee;
            --line: #e1ebe4;
            background: linear-gradient(180deg, #edf5ef 0, #f5f8f5 270px, #f5f8f5 100%);
            border-radius: 22px;
            padding: clamp(16px, 2.2vw, 28px);
            color: #20312a
        }

        .cc-p-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px
        }

        .cc-p-kicker {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #4b8768
        }

        .cc-p-title {
            font-size: clamp(24px, 3vw, 30px);
            font-weight: 800;
            letter-spacing: -.04em;
            margin: 4px 0;
            color: #1d3529
        }

        .cc-p-sub {
            color: #748178;
            font-size: 13px;
            margin: 0
        }

        .cc-p-add {
            background: #176b4b;
            color: #fff;
            border-radius: 12px;
            padding: 10px 16px;
            text-decoration: none;
            font-weight: 800;
            box-shadow: 0 7px 16px #176b4b22
        }

        .cc-p-add:hover {
            background: #104d38;
            color: #fff
        }

        .cc-p-stat {
            height: 100%;
            border: 1px solid #d6e9dc;
            border-radius: 16px;
            padding: 17px;
            background: linear-gradient(135deg, #fff, #eff7f0);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 5px 15px #204b3010
        }

        .cc-p-stat-label {
            font-size: 11px;
            font-weight: 800;
            color: #748178
        }

        .cc-p-stat-value {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -.04em;
            color: #1b3f2e;
            margin-top: 3px
        }

        .cc-p-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: #dff0e4;
            color: #176b4b;
            display: grid;
            place-items: center;
            font-size: 20px
        }

        .cc-p-panel {
            background: linear-gradient(120deg, #e4f1e7, #f1f8f2);
            border: 1px solid #cfe4d4;
            border-radius: 17px;
            padding: 17px;
            margin: 18px 0
        }

        .cc-p-panel.secondary {
            background: linear-gradient(120deg, #f0f6f0, #f8fbf8);
            border-color: #dce9df
        }

        .cc-p-panel-head {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 13px
        }

        .cc-p-panel-icon {
            width: 34px;
            height: 34px;
            border-radius: 11px;
            background: #cfe8d5;
            color: #176b4b;
            display: grid;
            place-items: center
        }

        .cc-p-panel-title {
            font-size: 14px;
            font-weight: 800;
            color: #214b35;
            margin: 0
        }

        .cc-p-panel-hint {
            font-size: 12px;
            color: #688071;
            margin: 2px 0 0
        }

        .cc-p-field label {
            display: block;
            font-size: 10px;
            letter-spacing: .06em;
            font-weight: 800;
            color: #53705e;
            margin-bottom: 6px
        }

        .cc-purchase .form-control,
        .cc-purchase .form-select {
            height: 42px;
            border: 1px solid #d7e4da;
            border-radius: 10px;
            font-size: 13px;
            box-shadow: none
        }

        .cc-purchase .form-control:focus,
        .cc-purchase .form-select:focus {
            border-color: #64a77b;
            box-shadow: 0 0 0 3px #176b4b18
        }

        .cc-p-apply {
            height: 42px;
            border: 0;
            border-radius: 10px;
            background: #176b4b;
            color: #fff;
            padding: 0 17px;
            font-weight: 800
        }

        .cc-p-reset {
            height: 42px;
            border: 1px solid #cbdacf;
            border-radius: 10px;
            background: #fff;
            color: #496452;
            padding: 0 14px;
            display: inline-flex;
            align-items: center;
            text-decoration: none
        }

        .cc-preset-row {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            margin-bottom: 12px
        }

        .cc-preset {
            border: 1px solid #bcd5c3;
            background: #f9fcfa;
            color: #346149;
            padding: 7px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800
        }

        .cc-preset:hover,
        .cc-preset.active {
            background: #176b4b;
            border-color: #176b4b;
            color: #fff
        }

        .cc-p-table {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 17px;
            overflow: hidden;
            box-shadow: 0 8px 24px #204b300c
        }

        .cc-p-table-head {
            padding: 16px 19px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: linear-gradient(90deg, #f3f8f4, #fff);
            border-bottom: 1px solid var(--line)
        }

        .cc-p-table-title {
            font-size: 15px;
            font-weight: 800;
            color: #1d3d2c;
            margin: 0
        }

        .cc-p-table-meta {
            font-size: 12px;
            color: #7b8980
        }

        .cc-p-table table {
            margin: 0
        }

        .cc-p-table thead th {
            background: #edf5ef;
            color: #567362;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-size: 10px;
            font-weight: 800;
            padding: 13px 14px;
            white-space: nowrap;
            border-bottom: 1px solid #dce9df
        }

        .cc-p-table tbody td {
            padding: 13px 14px;
            border-bottom: 1px solid #edf2ed;
            font-size: 13px;
            vertical-align: middle;
            color: #2c3c32
        }

        .cc-p-table tbody tr:hover {
            background: #f7faf7
        }

        .cc-p-id {
            font-weight: 800;
            color: #315d42
        }

        .cc-p-product {
            font-weight: 800;
            color: #0b0
        }

        .cc-p-total {
            font-weight: 800;
            color: #176b4b
        }

        .cc-p-iconbtn {
            width: 33px;
            height: 33px;
            display: inline-grid;
            place-items: center;
            border-radius: 10px;
            background: #f3f8f4;
            border: 1px solid #dce9df;
            color: #416d50;
            text-decoration: none
        }

        .cc-p-iconbtn:hover {
            background: #e0f0e4;
            color: #176b4b
        }

        .cc-p-iconbtn.danger {
            color: #b65353;
            background: #fffafa;
            border-color: #f1d8d8
        }

        .cc-p-empty {
            padding: 46px 20px;
            text-align: center;
            color: #829087
        }

        .cc-p-empty i {
            font-size: 32px;
            color: #8ab99a
        }

        .cc-p-pagination {
            padding: 14px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .cc-p-pagination .pagination {
            margin: 0;
            gap: 4px
        }

        .cc-p-pagination .page-link {
            border-radius: 9px !important;
            border-color: #dce8df;
            color: #3d664e
        }

        .cc-p-pagination .page-item.active .page-link {
            background: #176b4b;
            border-color: #176b4b
        }

        .cc-p-alert {
            border-radius: 12px;
            padding: 11px 14px;
            border: 1px solid #c8e4cf;
            background: #eef8f0;
            color: #285f3b;
            margin-bottom: 14px;
            font-size: 13px
        }

        .cc-p-alert.error {
            border-color: #f1cccc;
            background: #fff3f3;
            color: #a53c3c
        }


        /* Purchase register: one purchase per card */
        .cc-p-card-section {
            margin-top: 18px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 24px #204b300c;
        }
        .cc-p-card-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            padding: 16px;
        }
        .cc-p-record {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 13px;
            padding: 16px;
            border: 1px solid #e1ebe4;
            border-radius: 16px;
            background: linear-gradient(155deg, #fff 0%, #fbfdfb 100%);
            box-shadow: 0 4px 14px #204b3009;
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .cc-p-record:hover {
            transform: translateY(-2px);
            border-color: #c5ddcb;
            box-shadow: 0 10px 24px #204b3013;
        }
        .cc-p-record-head, .cc-p-record-foot, .cc-p-record-product,
        .cc-p-record-meta, .cc-p-record-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .cc-p-record-head { align-items: flex-start; }
        .cc-p-record-ref { font-size: 12px; font-weight: 900; color: #315d42; }
        .cc-p-record-date { margin-top: 3px; font-size: 11px; color: #829087; }
        .cc-p-record-icon {
            width: 42px; height: 42px; flex: 0 0 42px;
            display: grid; place-items: center; border-radius: 13px;
            color: #176b4b; background: #e9f4ec; font-size: 19px;
        }
        .cc-p-record-product { justify-content: flex-start; align-items: flex-start; }
        .cc-p-record-product-name { min-width: 0; font-size: 14px; line-height: 1.35; font-weight: 850; color: #203b2b; overflow-wrap: anywhere; }
        .cc-p-record-product-sub { margin-top: 4px; font-size: 11px; color: #7a897f; }
        .cc-p-record-data {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px;
        }
        .cc-p-record-cell {
            min-width: 0; padding: 11px 12px; border: 1px solid #edf2ed;
            border-radius: 12px; background: #f8fbf8;
        }
        .cc-p-record-label { font-size: 9px; font-weight: 850; letter-spacing: .08em; color: #839087; text-transform: uppercase; }
        .cc-p-record-value { margin-top: 4px; font-size: 14px; font-weight: 850; color: #294734; overflow-wrap: anywhere; }
        .cc-p-record-value.total { color: #176b4b; font-size: 17px; }
        .cc-p-record-supplier { padding: 10px 12px; border-radius: 11px; background: #f2f7f3; color: #496452; font-size: 12px; }
        .cc-p-record-supplier strong { color: #294734; }
        .cc-p-record-foot { padding-top: 11px; border-top: 1px solid #edf2ed; margin-top: auto; }
        .cc-p-record-user { min-width: 0; color: #7a897f; font-size: 10px; overflow-wrap: anywhere; }
        .cc-p-record-actions { justify-content: flex-end; flex-wrap: wrap; }
        .cc-p-record-actions form { display: inline-flex; margin: 0; }
        .cc-p-card-empty { grid-column: 1 / -1; padding: 44px 18px; text-align: center; color: #829087; }
        .cc-p-card-empty i { display: block; margin-bottom: 9px; color: #8ab99a; font-size: 34px; }
        @media (max-width: 1199px) { .cc-p-card-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575px) {
            .cc-p-card-grid { grid-template-columns: minmax(0, 1fr); padding: 12px; gap: 11px; }
            .cc-p-record { padding: 14px; }
        }

        @media(max-width:767px) {
            .cc-purchase {
                padding: 14px;
                border-radius: 16px
            }

            .cc-p-panel {
                padding: 13px
            }
        }
    

        /* SK Coffee Aura dark-mode support for Purchase cards */
        html[data-cc-theme="dark"] .cc-purchase {
            --g: var(--cc-theme-green);
            --gd: #174b35;
            --gs: var(--cc-theme-green-soft);
            --line: var(--cc-theme-border);
            background: linear-gradient(180deg, var(--cc-theme-surface-muted), var(--cc-theme-bg) 320px) !important;
            color: var(--cc-theme-text) !important;
        }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-title,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table-title,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-panel-title,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-ref,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-product-name,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-value,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-supplier strong { color: var(--cc-theme-text) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-sub,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-stat-label,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-panel-hint,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table-meta,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-date,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-product-sub,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-label,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-user { color: var(--cc-theme-muted) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-stat,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-panel,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-panel.secondary,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-card-section,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record {
            background: var(--cc-theme-surface) !important;
            border-color: var(--cc-theme-border) !important;
            color: var(--cc-theme-text) !important;
            box-shadow: var(--cc-theme-shadow);
        }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table-head { background: var(--cc-theme-surface-raised) !important; border-color: var(--cc-theme-border) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-cell,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-supplier,
        html[data-cc-theme="dark"] .cc-purchase .cc-preset,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-reset { background: var(--cc-theme-surface-muted) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-text) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-record-icon,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-stat-icon,
        html[data-cc-theme="dark"] .cc-purchase .cc-p-panel-icon { background: var(--cc-theme-green-soft) !important; color: var(--cc-theme-green) !important; }
        html[data-cc-theme="dark"] .cc-purchase .form-control,
        html[data-cc-theme="dark"] .cc-purchase .form-select { background: var(--cc-theme-input) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-text) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table thead th { background: var(--cc-theme-surface-muted) !important; color: var(--cc-theme-muted) !important; border-color: var(--cc-theme-border) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table tbody td { color: var(--cc-theme-text) !important; border-color: var(--cc-theme-border) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-table tbody tr:hover { background: var(--cc-theme-hover) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-pagination .page-link { background: var(--cc-theme-surface-muted); border-color: var(--cc-theme-border); color: var(--cc-theme-text); }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-pagination .page-item.active .page-link { background: var(--cc-theme-green) !important; border-color: var(--cc-theme-green) !important; color: #102118 !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-iconbtn { background: var(--cc-theme-surface-muted) !important; border-color: var(--cc-theme-border) !important; color: var(--cc-theme-green) !important; }
        html[data-cc-theme="dark"] .cc-purchase .cc-p-iconbtn.danger { background: #42282a !important; border-color: #654044 !important; color: #ffb7b4 !important; }

    </style>
    <div class="cc-purchase">
        @if (session('success'))
            <div class="cc-p-alert"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="cc-p-alert error"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="cc-p-alert error"><strong>Please review:</strong> {{ $errors->first() }}</div>
        @endif
        <div class="cc-p-head">
            <div>
                <div class="cc-p-kicker">Inventory operations</div>
                <h1 class="cc-p-title">Purchases</h1>
                <p class="cc-p-sub">Receive supplier stock, track unit costs and keep purchase expenses linked.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">@include('admin.partials.export-actions', ['exportType' => 'purchases'])<a href="{{ route('purchase.create') }}"
                    class="cc-p-add"><i class="bi bi-plus-lg me-1"></i> Record purchase</a></div>
        </div>
        <div class="row g-3 mb-2">
            <div class="col-12 col-md-4">
                <div class="cc-p-stat">
                    <div>
                        <div class="cc-p-stat-label">MATCHING PURCHASES</div>
                        <div class="cc-p-stat-value">{{ number_format($summary['count']) }}</div>
                    </div><span class="cc-p-stat-icon"><i class="bi bi-receipt"></i></span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="cc-p-stat">
                    <div>
                        <div class="cc-p-stat-label">UNITS RECEIVED</div>
                        <div class="cc-p-stat-value">{{ number_format($summary['quantity']) }}</div>
                    </div><span class="cc-p-stat-icon"><i class="bi bi-box-seam"></i></span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="cc-p-stat">
                    <div>
                        <div class="cc-p-stat-label">FILTERED PURCHASE OUTFLOW</div>
                        <div class="cc-p-stat-value">${{ number_format($summary['spend'], 2) }}</div>
                    </div><span class="cc-p-stat-icon"><i class="bi bi-cash-stack"></i></span>
                </div>
            </div>
        </div>
        <form method="GET" action="{{ route('purchase.index') }}" id="purchaseFilterForm">
            @include('admin.partials.date-filter-panel', [
                'dateFilter' => $dateFilter,
                'dateFromField' => 'date_from',
                'dateToField' => 'date_to',
                'dateFilterTitle' => 'Purchase date',
                'dateFilterHint' => 'Filter purchase records and matching totals by purchase date.',
            ])
            <section class="cc-p-panel secondary">
                <div class="cc-p-panel-head"><span class="cc-p-panel-icon"><i class="bi bi-funnel"></i></span>
                    <div>
                        <h2 class="cc-p-panel-title">Purchase filters</h2>
                        <p class="cc-p-panel-hint">Narrow records by product, supplier or purchase reference.</p>
                    </div>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-lg-3 cc-p-field"><label for="purchaseSearch">SEARCH</label><input
                            id="purchaseSearch" type="search" name="search" value="{{ request('search') }}"
                            class="form-control" placeholder="ID, product or supplier"></div>
                    <div class="col-6 col-lg-2 cc-p-field"><label for="purchaseProduct">PRODUCT</label><select
                            id="purchaseProduct" name="product_id" class="form-select">
                            <option value="">All products</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->product_id }}" @selected(request('product_id') == $product->product_id)>
                                    {{ $product->product_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2 cc-p-field"><label for="purchaseSupplier">SUPPLIER</label><select
                            id="purchaseSupplier" name="supplier_id" class="form-select">
                            <option value="">All suppliers</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->supplier_id }}" @selected(request('supplier_id') == $supplier->supplier_id)>
                                    {{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2 cc-p-field"><label for="purchaseSort">SORT</label><select id="purchaseSort"
                            name="sort_dir" class="form-select">
                            <option value="desc" @selected(request('sort_dir', 'desc') === 'desc')>Newest first</option>
                            <option value="asc" @selected(request('sort_dir') === 'asc')>Oldest first</option>
                        </select></div>
                    <div class="col-6 col-lg-1 cc-p-field"><label for="purchaseRows">ROWS</label><select id="purchaseRows"
                            name="per_page" class="form-select">
                            @foreach ([10, 15, 25, 50, 100] as $size)
                                <option value="{{ $size }}" @selected((string) request('per_page', 15) === (string) $size)>{{ $size }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-2 d-flex gap-2"><button class="cc-p-apply flex-grow-1" type="submit"><i
                                class="bi bi-search me-1"></i> Apply</button><a href="{{ route('purchase.index') }}"
                            class="cc-p-reset" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a></div>
                </div>
            </section>
        </form>
        <section class="cc-p-card-section">
            <div class="cc-p-table-head">
                <div>
                    <h2 class="cc-p-table-title">Purchase register</h2>
                    <div class="cc-p-table-meta">{{ $purchases->total() }} matching records · Filtered outflow
                        <strong class="text-success">${{ number_format($summary['spend'], 2) }}</strong>
                    </div>
                </div>
                <span class="badge rounded-pill text-bg-light border"><i class="bi bi-journal-check text-success me-1"></i>Stock-linked records</span>
            </div>
            <div class="cc-p-card-grid">
                @forelse ($purchases as $purchase)
                    <article class="cc-p-record">
                        <div class="cc-p-record-head">
                            <div>
                                <div class="cc-p-record-ref">PURCHASE #{{ $purchase->purchase_id }}</div>
                                <div class="cc-p-record-date"><i class="bi bi-calendar3 me-1"></i>{{ $purchase->purchase_date?->format('d M Y') ?? 'Date unavailable' }}</div>
                            </div>
                            @if ($purchase->receipt_path)
                                <a href="{{ route('purchase.receipt', $purchase->purchase_id) }}" class="cc-p-iconbtn" title="Download purchase receipt" aria-label="Download purchase receipt">
                                    <i class="bi bi-file-earmark-arrow-down"></i>
                                </a>
                            @else
                                <span class="badge rounded-pill text-bg-light border text-secondary">No receipt</span>
                            @endif
                        </div>

                        <div class="cc-p-record-product">
                            <span class="cc-p-record-icon"><i class="bi bi-box-seam"></i></span>
                            <div class="min-w-0">
                                <div class="cc-p-record-product-name">{{ $purchase->product?->product_name ?? 'Deleted product' }}</div>
                                <div class="cc-p-record-product-sub">
                                    {{ $purchase->product?->isStockTracked() ? 'Stock-tracked product' : 'Product unavailable' }}
                                </div>
                            </div>
                        </div>

                        <div class="cc-p-record-supplier"><i class="bi bi-truck me-2"></i>Supplier: <strong>{{ $purchase->supplier?->name ?? 'Unknown supplier' }}</strong></div>

                        <div class="cc-p-record-data">
                            <div class="cc-p-record-cell">
                                <div class="cc-p-record-label">Quantity received</div>
                                <div class="cc-p-record-value">{{ number_format((float) $purchase->quantity) }} units</div>
                            </div>
                            <div class="cc-p-record-cell">
                                <div class="cc-p-record-label">Unit cost</div>
                                <div class="cc-p-record-value">${{ number_format((float) $purchase->cost_price, 2) }}</div>
                            </div>
                            <div class="cc-p-record-cell" style="grid-column:1/-1">
                                <div class="cc-p-record-label">Purchase total</div>
                                <div class="cc-p-record-value total">${{ number_format((float) $purchase->total_cost, 2) }}</div>
                            </div>
                        </div>

                        <div class="cc-p-record-foot">
                            <div class="cc-p-record-user"><i class="bi bi-person-circle me-1"></i>{{ $purchase->user?->name ?? 'System / unavailable' }}</div>
                            <div class="cc-p-record-actions">
                                <a href="{{ route('purchase.edit', $purchase->purchase_id) }}" class="cc-p-iconbtn" title="Edit purchase" aria-label="Edit purchase"><i class="bi bi-pencil-square"></i></a>
                                <form action="{{ route('purchase.destroy', $purchase->purchase_id) }}" method="POST" onsubmit="return confirm('Reverse and remove purchase #{{ $purchase->purchase_id }}? This is allowed only when sufficient stock remains.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="cc-p-iconbtn danger" type="submit" title="Reverse purchase" aria-label="Reverse purchase"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="cc-p-card-empty">
                        <i class="bi bi-receipt-cutoff"></i>
                        <div class="fw-bold text-dark">No purchase records found</div>
                        <div class="small">Adjust the filters or record a supplier purchase.</div>
                        <a href="{{ route('purchase.create') }}" class="cc-p-add d-inline-block mt-3"><i class="bi bi-plus-lg me-1"></i>Record purchase</a>
                    </div>
                @endforelse
            </div>
            <div class="cc-p-pagination">
                <div class="small text-muted">Showing {{ $purchases->firstItem() ?? 0 }}–{{ $purchases->lastItem() ?? 0 }} of {{ $purchases->total() }} records</div>
                {{ $purchases->onEachSide(1)->links() }}
            </div>
        </section>
    </div>
@endsection
