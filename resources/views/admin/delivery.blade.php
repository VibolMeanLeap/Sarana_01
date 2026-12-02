@extends('layout.admin')
@section('page_title', 'Deliveries')
@section('topbar_title', 'Delivery operations')

@push('styles')
<style>
    .cc-delivery-page{color:var(--cc-theme-text)}
    .cc-delivery-page .dl-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .cc-delivery-page .dl-kicker{font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase;color:var(--cc-theme-green)}
    .cc-delivery-page .dl-title{margin:4px 0;color:var(--cc-theme-text);font-size:clamp(24px,3vw,31px);font-weight:900;letter-spacing:-.04em}
    .cc-delivery-page .dl-subtitle{margin:0;max-width:760px;color:var(--cc-theme-muted);font-size:13px;line-height:1.6}
    .cc-delivery-page .dl-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;margin-bottom:15px}
    .cc-delivery-page .dl-stat{display:flex;justify-content:space-between;align-items:center;gap:9px;min-width:0;padding:14px;border:1px solid var(--cc-theme-border);border-radius:15px;background:var(--cc-theme-surface);box-shadow:var(--cc-theme-shadow)}
    .cc-delivery-page .dl-stat-label{color:var(--cc-theme-muted);font-size:9px;font-weight:900;letter-spacing:.07em;text-transform:uppercase}
    .cc-delivery-page .dl-stat-value{margin-top:4px;color:var(--cc-theme-text);font-size:23px;font-weight:900;letter-spacing:-.04em;line-height:1.15}
    .cc-delivery-page .dl-stat-note{margin-top:4px;color:var(--cc-theme-muted);font-size:9px}
    .cc-delivery-page .dl-stat-icon{display:grid;place-items:center;width:38px;height:38px;flex:0 0 38px;border-radius:12px;background:var(--cc-theme-green-soft);color:var(--cc-theme-green);font-size:17px}
    .cc-delivery-page .dl-panel{overflow:hidden;border:1px solid var(--cc-theme-border);border-radius:17px;background:var(--cc-theme-surface);box-shadow:var(--cc-theme-shadow)}
    .cc-delivery-page .dl-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:15px 18px;border-bottom:1px solid var(--cc-theme-border);background:var(--cc-theme-surface-raised)}
    .cc-delivery-page .dl-panel-title{margin:0;color:var(--cc-theme-text);font-size:15px;font-weight:900}
    .cc-delivery-page .dl-panel-hint{margin:3px 0 0;color:var(--cc-theme-muted);font-size:11px}
    .cc-delivery-page .dl-filter{padding:15px;border:1px solid var(--cc-theme-border);border-radius:15px;background:var(--cc-theme-surface-muted)}
    .cc-delivery-page .dl-filter-kicker{margin-bottom:11px;color:var(--cc-theme-green);font-size:10px;font-weight:900;letter-spacing:.09em;text-transform:uppercase}
    .cc-delivery-page .form-control,.cc-delivery-page .form-select{min-height:39px;border:1px solid var(--cc-theme-border);border-radius:10px;background:var(--cc-theme-input);color:var(--cc-theme-text);font-size:12px;box-shadow:none}
    .cc-delivery-page .form-control:focus,.cc-delivery-page .form-select:focus{border-color:var(--cc-theme-green);box-shadow:0 0 0 3px color-mix(in srgb,var(--cc-theme-green) 18%,transparent)}
    .cc-delivery-page .dl-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;padding:15px}
    .cc-delivery-page .dl-card{display:flex;flex-direction:column;min-width:0;overflow:hidden;border:1px solid var(--cc-theme-border);border-radius:16px;background:var(--cc-theme-surface);box-shadow:var(--cc-theme-shadow);transition:transform .16s ease,border-color .16s ease}
    .cc-delivery-page .dl-card:hover{transform:translateY(-2px);border-color:var(--cc-theme-green)}
    .cc-delivery-page .dl-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:14px 14px 11px;border-bottom:1px solid var(--cc-theme-border);background:var(--cc-theme-surface-raised)}
    .cc-delivery-page .dl-ref{color:var(--cc-theme-text);font-size:13px;font-weight:900}
    .cc-delivery-page .dl-order-link{display:inline-block;margin-top:4px;color:var(--cc-theme-green);font-size:10px;font-weight:850;text-decoration:none}
    .cc-delivery-page .dl-order-link:hover{text-decoration:underline}
    .cc-delivery-page .dl-status{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:99px;font-size:9px;font-weight:900;white-space:nowrap}
    .cc-delivery-page .dl-status.pending{background:#fff2d8;color:#94600e}.cc-delivery-page .dl-status.confirmed{background:#e7efff;color:#315da9}.cc-delivery-page .dl-status.preparing,.cc-delivery-page .dl-status.ready{background:#e7f5fb;color:#28718c}.cc-delivery-page .dl-status.out_for_delivery{background:#e8edff;color:#465bb5}.cc-delivery-page .dl-status.delivered{background:#e4f4e8;color:#237247}.cc-delivery-page .dl-status.cancelled{background:#fff0ef;color:#ad4945}
    .cc-delivery-page .dl-card-body{display:flex;flex:1;flex-direction:column;gap:12px;padding:14px}
    .cc-delivery-page .dl-person{display:flex;align-items:center;gap:10px;min-width:0}
    .cc-delivery-page .dl-avatar{display:grid;place-items:center;width:40px;height:40px;flex:0 0 40px;border-radius:13px;background:var(--cc-theme-green-soft);color:var(--cc-theme-green);font-size:16px;font-weight:900}
    .cc-delivery-page .dl-person-name{color:var(--cc-theme-text);font-size:12px;font-weight:850;overflow-wrap:anywhere}
    .cc-delivery-page .dl-person-phone{margin-top:3px;color:var(--cc-theme-muted);font-size:10px}
    .cc-delivery-page .dl-info{display:flex;align-items:flex-start;gap:8px;color:var(--cc-theme-muted);font-size:11px;line-height:1.55;overflow-wrap:anywhere}
    .cc-delivery-page .dl-info i{width:14px;flex:0 0 14px;margin-top:1px;color:var(--cc-theme-green);text-align:center}
    .cc-delivery-page .dl-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
    .cc-delivery-page .dl-fact{min-width:0;padding:9px 10px;border:1px solid var(--cc-theme-border);border-radius:11px;background:var(--cc-theme-surface-muted)}
    .cc-delivery-page .dl-fact-label{color:var(--cc-theme-muted);font-size:9px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
    .cc-delivery-page .dl-fact-value{margin-top:4px;color:var(--cc-theme-text);font-size:13px;font-weight:900;overflow-wrap:anywhere}
    .cc-delivery-page .dl-fact-value.fee{color:var(--cc-theme-green)}
    .cc-delivery-page .dl-payment{display:flex;justify-content:space-between;align-items:center;gap:9px;padding:10px 11px;border:1px solid var(--cc-theme-border);border-radius:11px;background:var(--cc-theme-surface-muted)}
    .cc-delivery-page .dl-payment-title{color:var(--cc-theme-text);font-size:10px;font-weight:850}
    .cc-delivery-page .dl-payment-sub{margin-top:3px;color:var(--cc-theme-muted);font-size:9px}
    .cc-delivery-page .dl-payment-amount{color:var(--cc-theme-text);font-size:12px;font-weight:900;text-align:right}
    .cc-delivery-page .dl-payment-state{display:inline-flex;margin-top:4px;padding:3px 7px;border-radius:99px;font-size:9px;font-weight:850}
    .cc-delivery-page .dl-payment-state.paid{background:#e4f4e8;color:#237247}.cc-delivery-page .dl-payment-state.unpaid{background:#fff2d8;color:#94600e}
    .cc-delivery-page .dl-progress{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:4px;margin-top:1px}
    .cc-delivery-page .dl-progress-step{height:5px;border-radius:99px;background:var(--cc-theme-surface-muted);border:1px solid var(--cc-theme-border)}
    .cc-delivery-page .dl-progress-step.done{background:var(--cc-theme-green);border-color:var(--cc-theme-green)}
    .cc-delivery-page .dl-progress-caption{display:flex;justify-content:space-between;gap:8px;color:var(--cc-theme-muted);font-size:9px}
    .cc-delivery-page .dl-card-foot{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-top:auto;padding:11px 14px;border-top:1px solid var(--cc-theme-border);background:var(--cc-theme-surface-raised)}
    .cc-delivery-page .dl-actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
    .cc-delivery-page .dl-action{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:32px;padding:0 10px;border:1px solid var(--cc-theme-border);border-radius:9px;background:var(--cc-theme-surface);color:var(--cc-theme-text);font-size:10px;font-weight:850;text-decoration:none}
    .cc-delivery-page .dl-action.update{background:var(--cc-theme-green-soft);color:var(--cc-theme-green)}
    .cc-delivery-page .dl-action.cancel{background:#fff5f4;border-color:#f0d7d5;color:#a94d48}
    .cc-delivery-page .dl-complete{display:inline-flex;align-items:center;gap:6px;color:var(--cc-theme-green);font-size:10px;font-weight:850}
    .cc-delivery-page .dl-empty{grid-column:1/-1;padding:48px 18px;text-align:center;color:var(--cc-theme-muted)}
    .cc-delivery-page .dl-empty i{display:block;margin-bottom:9px;color:var(--cc-theme-green);font-size:34px}
    .cc-delivery-page .dl-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:13px 17px;border-top:1px solid var(--cc-theme-border);color:var(--cc-theme-muted);font-size:11px}
    .cc-delivery-page .dl-pagination .pagination{gap:4px;margin:0}
    .cc-delivery-page .dl-pagination .page-link{border-color:var(--cc-theme-border);border-radius:9px!important;background:var(--cc-theme-surface);color:var(--cc-theme-text);font-size:11px}
    .cc-delivery-page .dl-pagination .page-item.active .page-link{border-color:var(--cc-theme-green);background:var(--cc-theme-green);color:#fff}
    html[data-cc-theme="dark"] .cc-delivery-page .dl-status.pending,html[data-cc-theme="dark"] .cc-delivery-page .dl-payment-state.unpaid{background:#4b3d24;color:#f5d18b}
    html[data-cc-theme="dark"] .cc-delivery-page .dl-status.confirmed,html[data-cc-theme="dark"] .cc-delivery-page .dl-status.out_for_delivery{background:#26395b;color:#adc8ff}
    html[data-cc-theme="dark"] .cc-delivery-page .dl-status.preparing,html[data-cc-theme="dark"] .cc-delivery-page .dl-status.ready{background:#1e3f4b;color:#a8e5f6}
    html[data-cc-theme="dark"] .cc-delivery-page .dl-status.delivered,html[data-cc-theme="dark"] .cc-delivery-page .dl-payment-state.paid{background:#1e4935;color:#9ce0b5}
    html[data-cc-theme="dark"] .cc-delivery-page .dl-status.cancelled,html[data-cc-theme="dark"] .cc-delivery-page .dl-action.cancel{background:#4a2a2b;border-color:#654044;color:#ffb7b4}
    @media(max-width:1100px){.cc-delivery-page .dl-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-delivery-page .dl-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:650px){.cc-delivery-page .dl-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-delivery-page .dl-grid{grid-template-columns:1fr;padding:11px}.cc-delivery-page .dl-stat{padding:12px}.cc-delivery-page .dl-stat-value{font-size:21px}.cc-delivery-page .dl-card-foot{align-items:flex-start}.cc-delivery-page .dl-actions{width:100%}.cc-delivery-page .dl-actions>*{flex:1}}
</style>
@endpush

@section('content')
<div class="cc-delivery-page">
    <div class="dl-hero">
        <div>
            <div class="dl-kicker"><i class="bi bi-truck me-1"></i> Order fulfillment</div>
            <h1 class="dl-title">Delivery Management</h1>
            <p class="dl-subtitle">Monitor delivery assignments, customer destinations, payment collection and fulfillment progress.</p>
        </div>
        @include('admin.partials.export-actions', ['exportType' => 'deliveries'])
    </div>

    <div class="dl-stats">
        <div class="dl-stat"><div><div class="dl-stat-label">Filtered deliveries</div><div class="dl-stat-value">{{ number_format($summary['count']) }}</div><div class="dl-stat-note">Matching records</div></div><span class="dl-stat-icon"><i class="bi bi-truck"></i></span></div>
        <div class="dl-stat"><div><div class="dl-stat-label">Pending</div><div class="dl-stat-value">{{ number_format($summary['pending']) }}</div><div class="dl-stat-note">Awaiting confirmation</div></div><span class="dl-stat-icon"><i class="bi bi-hourglass-split"></i></span></div>
        <div class="dl-stat"><div><div class="dl-stat-label">In progress</div><div class="dl-stat-value">{{ number_format($summary['preparing']) }}</div><div class="dl-stat-note">Preparing / ready</div></div><span class="dl-stat-icon"><i class="bi bi-box-seam"></i></span></div>
        <div class="dl-stat"><div><div class="dl-stat-label">Out for delivery</div><div class="dl-stat-value">{{ number_format($summary['on_way']) }}</div><div class="dl-stat-note">Driver dispatched</div></div><span class="dl-stat-icon"><i class="bi bi-bicycle"></i></span></div>
        <div class="dl-stat"><div><div class="dl-stat-label">Delivered</div><div class="dl-stat-value">{{ number_format($summary['delivered']) }}</div><div class="dl-stat-note">Completed handoffs</div></div><span class="dl-stat-icon"><i class="bi bi-check2-circle"></i></span></div>
        <div class="dl-stat"><div><div class="dl-stat-label">Delivery fees</div><div class="dl-stat-value">${{ number_format($summary['fees'], 2) }}</div><div class="dl-stat-note">Filtered records</div></div><span class="dl-stat-icon"><i class="bi bi-cash-coin"></i></span></div>
    </div>

    <section class="dl-panel">
        <div class="dl-panel-head"><div><h2 class="dl-panel-title">Delivery register</h2><p class="dl-panel-hint">COD deliveries remain unpaid until cash collection is confirmed at handoff.</p></div><span class="small" style="color:var(--cc-theme-muted)">{{ $deliveries->total() }} records</span></div>
        <div class="p-3">
            <form method="GET" action="{{ route('delivery.index') }}" class="mb-0">
                @include('admin.partials.date-filter-panel', [
                    'dateFilter' => $dateFilter,
                    'dateFromField' => 'start_date',
                    'dateToField' => 'end_date',
                    'dateFilterTitle' => 'Order date',
                    'dateFilterHint' => 'Filter delivery records by the linked order date.',
                ])
                <section class="dl-filter mt-3">
                    <div class="dl-filter-kicker"><i class="bi bi-funnel me-1"></i> Delivery filters</div>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-lg-4"><label class="form-label small fw-semibold">Search</label><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Delivery, order, customer or address"></div>
                        <div class="col-6 col-lg-2"><label class="form-label small fw-semibold">Fulfillment status</label><select name="status" class="form-select form-select-sm"><option value="">All statuses</option>@foreach (['pending'=>'Pending','confirmed'=>'Confirmed','preparing'=>'Preparing','ready'=>'Ready','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
                        <div class="col-6 col-lg-2"><label class="form-label small fw-semibold">Sort</label><select name="sort_dir" class="form-select form-select-sm"><option value="desc" @selected(request('sort_dir','desc') === 'desc')>Newest</option><option value="asc" @selected(request('sort_dir') === 'asc')>Oldest</option></select></div>
                        <div class="col-6 col-lg-2"><label class="form-label small fw-semibold">Per page</label><select name="per_page" class="form-select form-select-sm">@foreach ([10,15,25,50,100] as $size)<option value="{{ $size }}" @selected((string) request('per_page',15) === (string) $size)>{{ $size }}</option>@endforeach</select></div>
                        <div class="col-6 col-lg-2 d-flex gap-1"><button class="btn btn-cc btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Apply</button><a href="{{ route('delivery.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a></div>
                    </div>
                </section>
            </form>
        </div>

        <div class="dl-grid">
            @forelse ($deliveries as $delivery)
                @php
                    $state = strtolower((string) $delivery->status);
                    $paymentMethodName = strtolower(trim((string) $delivery->order?->paymentMethod?->payment_name));
                    $isCod = in_array($paymentMethodName, ['cash on delivery', 'cash-on-delivery', 'cod'], true);
                    $isPaid = (bool) ($delivery->order?->is_paid ?? false);
                    $statusLabels = ['pending'=>'Pending','confirmed'=>'Confirmed','preparing'=>'Preparing','ready'=>'Ready','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'];
                    $deliveryStages = ['pending','confirmed','preparing','ready','out_for_delivery','delivered'];
                    $stageIndex = array_search($state, $deliveryStages, true);
                    $customerName = $delivery->order?->customer?->name ?? 'Walk-in customer';
                    $customerPhone = $delivery->order?->customer?->phone ?? '—';
                @endphp
                <article class="dl-card">
                    <header class="dl-card-head">
                        <div><div class="dl-ref">Delivery #{{ $delivery->delivery_id }}</div><a class="dl-order-link" href="{{ route('admin.orders.index', ['search' => $delivery->order_id]) }}"><i class="bi bi-receipt me-1"></i>Order #{{ $delivery->order_id }}</a></div>
                        <span class="dl-status {{ $state }}"><i class="bi {{ $state === 'delivered' ? 'bi-check-circle-fill' : ($state === 'cancelled' ? 'bi-x-circle-fill' : 'bi-truck') }}"></i>{{ $statusLabels[$state] ?? str($state)->replace('_',' ')->title() }}</span>
                    </header>
                    <div class="dl-card-body">
                        <div class="dl-person"><span class="dl-avatar">{{ mb_strtoupper(mb_substr($customerName, 0, 1)) }}</span><div class="min-w-0"><div class="dl-person-name">{{ $customerName }}</div><div class="dl-person-phone"><i class="bi bi-telephone me-1"></i>{{ $customerPhone }}</div></div></div>
                        <div class="dl-info"><i class="bi bi-geo-alt-fill"></i><span>{{ $delivery->address }}</span></div>
                        <div class="dl-facts">
                            <div class="dl-fact"><div class="dl-fact-label">Order date</div><div class="dl-fact-value">{{ $delivery->order?->order_date?->format('d M Y') ?? '—' }}</div></div>
                            <div class="dl-fact"><div class="dl-fact-label">Delivery fee</div><div class="dl-fact-value fee">${{ number_format((float) $delivery->cost, 2) }}</div></div>
                        </div>
                        <div class="dl-payment">
                            <div><div class="dl-payment-title"><i class="bi bi-wallet2 me-1"></i>{{ $isCod ? 'Cash on Delivery' : ($delivery->order?->paymentMethod?->payment_name ?? 'Payment') }}</div><div class="dl-payment-sub">{{ $isCod ? ($isPaid && $delivery->order?->cod_collected_at ? 'Collected '.$delivery->order->cod_collected_at->format('d M, H:i') : 'Collected at customer handoff') : 'Order payment status' }}</div><span class="dl-payment-state {{ $isPaid ? 'paid' : 'unpaid' }}">{{ $isCod ? ($isPaid ? 'COD collected' : 'COD due') : ($isPaid ? 'Paid' : 'Unpaid') }}</span></div>
                            <div class="dl-payment-amount">${{ number_format((float) ($isCod ? ($delivery->order?->cod_collected_amount ?? $delivery->order?->final_price ?? 0) : ($delivery->order?->final_price ?? 0)), 2) }}</div>
                        </div>
                        @if ($state === 'cancelled')
                            <div class="dl-progress-caption"><span>Fulfillment cancelled</span><span>Final state</span></div>
                        @else
                            <div class="dl-progress" aria-label="Delivery progress">
                                @foreach ($deliveryStages as $stageIndexLoop => $stage)
                                    <span class="dl-progress-step {{ $stageIndex !== false && $stageIndex !== null && $stageIndexLoop <= $stageIndex ? 'done' : '' }}"></span>
                                @endforeach
                            </div>
                            <div class="dl-progress-caption"><span>Fulfillment progress</span><span>{{ $state === 'delivered' ? 'Completed' : ($statusLabels[$state] ?? 'In progress') }}</span></div>
                        @endif
                    </div>
                    <footer class="dl-card-foot">
                        @if ($state === 'delivered')
                            <span class="dl-complete"><i class="bi bi-check-circle-fill"></i> Delivery completed</span>
                        @else
                            <span class="small" style="color:var(--cc-theme-muted)">Update fulfillment</span>
                        @endif
                        <div class="dl-actions">
                            @if ($state !== 'delivered')
                                <a href="{{ route('delivery.edit', $delivery->delivery_id) }}" class="dl-action update"><i class="bi bi-pencil-square"></i>Update</a>
                            @endif
                            @if (!in_array($state, ['delivered','cancelled'], true))
                                <form action="{{ route('delivery.destroy', $delivery->delivery_id) }}" method="POST" class="m-0" onsubmit="return confirm('Cancel delivery #{{ $delivery->delivery_id }}? The record will be preserved.')">@csrf @method('DELETE')<button type="submit" class="dl-action cancel" title="Cancel delivery"><i class="bi bi-x-circle"></i>Cancel</button></form>
                            @endif
                        </div>
                    </footer>
                </article>
            @empty
                <div class="dl-empty"><i class="bi bi-truck"></i><div class="fw-bold">No deliveries found</div><div class="small">Try another filter or choose a paid, non-cancelled delivery order to create the first delivery record.</div></div>
            @endforelse
        </div>
        <div class="dl-pagination"><span>Showing {{ $deliveries->firstItem() ?? 0 }}–{{ $deliveries->lastItem() ?? 0 }} of {{ $deliveries->total() }} deliveries</span>{{ $deliveries->onEachSide(1)->links() }}</div>
    </section>
</div>
@endsection
