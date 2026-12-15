@forelse($orders as $row)
    @php
        $orderStatus = strtolower((string) ($row->order_status ?: ($row->is_paid ? 'completed' : 'pending')));
        $payment = $row->payments->sortByDesc('id')->first();
        $paymentStatus = $row->is_paid ? 'paid' : strtolower((string) ($payment?->status ?: 'unpaid'));
        $orderTypeName = strtolower(trim((string) ($row->orderType?->order_name ?? '')));
        $isDeliveryOrder = $orderTypeName === 'delivery';
        $isTakeawayOrder = in_array(preg_replace('/[\s_-]+/u', ' ', $orderTypeName), ['takeaway', 'take away', 'pickup', 'pick up', 'store pickup'], true);
        $isFulfillmentOrder = $isDeliveryOrder || $isTakeawayOrder;
        $discountAmount = $row->discount_amount !== null
            ? (float) $row->discount_amount
            : round((float) $row->total_amount * (float) $row->discount / 100, 2);
        $paymentMethodLabel = $row->paymentMethod?->payment_name ?: ($payment?->provider === 'aba_payway' ? 'ABA KHQR' : '—');
        $orderStatusLabel = ucfirst(str_replace('_', ' ', $orderStatus));
        $paymentStatusLabel = ucfirst(str_replace('_', ' ', $paymentStatus));
        $sourceLabel = ucfirst($row->order_source ?: 'pos');
    @endphp

    <article class="order-card" data-order-card data-order-status="{{ $orderStatus }}">
        <div class="order-card-summary" data-order-row="{{ $row->order_id }}"
            data-current-order-status="{{ $orderStatus }}" tabindex="0" role="button"
            aria-expanded="false" aria-haspopup="dialog" aria-controls="order-items-{{ $row->order_id }}"
            title="Open order details and fulfilment controls">
            <div class="order-card-head">
                <div class="order-card-reference">
                    <span class="order-card-reference-label">ORDER REFERENCE</span>
                    <strong>#{{ $row->order_id }}</strong>
                    @if($row->waiting_num !== null && $row->waiting_num !== '')
                        <span class="order-card-queue-badge" title="Customer queue number"><i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i> QUEUE #{{ $row->waiting_num }}</span>
                    @endif
                    <span class="order-card-date"><i class="bi bi-calendar3 me-1"></i>{{ $row->order_date?->format('d M Y') ?: '—' }} <span class="mx-1">·</span> {{ $row->order_date?->format('h:i A') ?: '—' }}</span>
                </div>
                <div class="order-card-state">
                    <span data-payment-status-cell="{{ $row->order_id }}">
                        <span data-payment-status-label class="status-pill compact {{ $paymentStatus }}"
                            title="Payment: {{ $paymentStatusLabel }}" aria-label="Payment: {{ $paymentStatusLabel }}">{{ strtoupper(substr($paymentStatus, 0, 5)) }}</span>
                    </span>
                    <span data-order-status-cell="{{ $row->order_id }}">
                        <span data-order-status-label class="status-pill compact {{ in_array($orderStatus, $orderStatuses, true) ? $orderStatus : 'pending' }}"
                            title="Order status: {{ $orderStatusLabel }}" aria-label="Order status: {{ $orderStatusLabel }}">{{ strtoupper(substr($orderStatus, 0, 5)) }}</span>
                    </span>
                </div>
            </div>

            <div class="order-card-customer-row">
                <span class="order-card-avatar"><i class="bi bi-person-fill"></i></span>
                <div class="order-card-customer-copy">
                    <strong>{{ $row->customer?->name ?: 'Walk-in customer' }}</strong>
                    <span>{{ $row->customer?->phone ?: 'No phone recorded' }}</span>
                </div>
                <span class="order-card-expand-label"><span>{{ (int) ($row->order_items_count ?? $row->orderItems->count()) }} item(s)</span><i class="bi bi-chevron-down"></i></span>
            </div>

            <div class="order-card-metrics">
                <div class="order-card-metric">
                    <span>Subtotal</span>
                    <strong>${{ number_format((float) $row->total_amount, 2) }}</strong>
                </div>
                <div class="order-card-metric discount">
                    <span>Discount</span>
                    <strong>−${{ number_format($discountAmount, 2) }}</strong>
                </div>
                <div class="order-card-metric final">
                    <span>Final total</span>
                    <strong>${{ number_format((float) ($row->final_price ?? $row->total_amount), 2) }}</strong>
                </div>
            </div>

            <div class="order-card-context">
                <span><i class="bi bi-bag me-1"></i>{{ $row->orderType?->order_name ?: 'Order type unavailable' }}</span>
                <span class="order-source-chip {{ strtolower($row->order_source ?: 'pos') === 'website' ? 'website' : 'pos' }}"><i class="bi {{ strtolower($row->order_source ?: 'pos') === 'website' ? 'bi-globe2' : 'bi-shop' }} me-1"></i>{{ $sourceLabel }}</span>
                <span><i class="bi bi-credit-card me-1"></i>{{ $paymentMethodLabel }}</span>
                <span><i class="bi bi-person-badge me-1"></i>{{ $row->cashier?->name ?: 'Website / customer' }}@if($row->cashier?->role?->role_name) · {{ ucfirst($row->cashier->role->role_name) }}@endif</span>
            </div>
        </div>

        <div class="order-card-actions" data-order-actions-cell="{{ $row->order_id }}">
            <div class="order-card-review-state">
                @if(($row->open_review_flags_count ?? 0) > 0)
                    <span class="badge rounded-pill text-bg-warning"><i class="bi bi-flag-fill me-1"></i>{{ $row->open_review_flags_count }} open review(s)</span>
                @else
                    <span class="badge rounded-pill order-no-review"><i class="bi bi-shield-check me-1"></i>No open reviews</span>
                @endif
            </div>
            <div class="order-card-action-buttons">
                @if($row->can_correct_receipt ?? false)
                    <a class="btn btn-sm btn-success" href="{{ route('pos.corrections.edit', ['orderId' => $row->order_id, 'return_to' => request()->getRequestUri()]) }}" title="Open the protected receipt-correction workflow">
                        <i class="bi bi-receipt-cutoff me-1"></i>{{ (int) ($row->corrections_count ?? 0) > 0 ? 'Review / correct' : 'Correct receipt' }}
                    </a>
                    @if((int) ($row->corrections_count ?? 0) > 0)
                        <span class="order-correction-count" title="{{ (int) $row->corrections_count }} previous correction(s)"><i class="bi bi-clock-history me-1"></i>{{ (int) $row->corrections_count }}</span>
                    @endif
                @elseif($row->can_settle_correction_adjustment ?? false)
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('pos.corrections.edit', ['orderId' => $row->order_id, 'return_to' => request()->getRequestUri()]) }}" title="{{ $row->correction_block_reason ?: 'Confirm the pending cash collection or refund' }}">
                        <i class="bi bi-cash-coin me-1"></i>Confirm cash adjustment
                    </a>
                @else
                    <span class="badge rounded-pill text-bg-light border text-secondary" title="{{ $row->correction_block_reason ?: 'Correction eligibility could not be verified.' }}"><i class="bi bi-lock-fill me-1"></i>Correction unavailable</span>
                @endif
                <a class="btn btn-sm btn-outline-secondary order-receipt-button" href="{{ route('admin.orders.receipt', $row->order_id) }}" target="_blank" rel="noopener" title="View receipt"><i class="bi bi-printer me-1"></i>Receipt</a>
                <button type="button" class="btn btn-sm btn-outline-success order-details-button" data-toggle-order-details="{{ $row->order_id }}" aria-haspopup="dialog" aria-controls="order-items-{{ $row->order_id }}"><i class="bi bi-list-ul me-1"></i>Details</button>
            </div>
        </div>

        <dialog class="order-card-details order-details-dialog" id="order-items-{{ $row->order_id }}"
            aria-labelledby="order-detail-title-{{ $row->order_id }}">
            <div class="order-details-modal-shell">
                <header class="order-details-modal-top">
                    <div class="order-details-modal-heading">
                        <span class="order-details-eyebrow"><i class="bi bi-receipt-cutoff me-1"></i>ORDER DETAILS</span>
                        <h2 id="order-detail-title-{{ $row->order_id }}">Order #{{ $row->order_id }}@if($row->waiting_num !== null && $row->waiting_num !== '') <span class="order-details-queue-label">· Queue #{{ $row->waiting_num }}</span>@endif</h2>
                        <p>{{ $row->order_date?->format('d M Y, h:i A') ?: 'Date unavailable' }} <span>·</span> {{ $row->orderItems->count() }} product line(s)</p>
                    </div>
                    <button type="button" class="order-details-close" data-close-order-details
                        aria-label="Close order details" title="Close details"><i class="bi bi-x-lg"></i></button>
                </header>

                <div class="order-details-modal-summary">
                    <div class="order-details-total-tile">
                        <span>Subtotal</span>
                        <strong>${{ number_format((float) $row->total_amount, 2) }}</strong>
                    </div>
                    <div class="order-details-total-tile discount">
                        <span>Discount</span>
                        <strong>−${{ number_format($discountAmount, 2) }}</strong>
                    </div>
                    <div class="order-details-total-tile final">
                        <span>Final total</span>
                        <strong>${{ number_format((float) ($row->final_price ?? $row->total_amount), 2) }}</strong>
                    </div>
                </div>

                <div class="order-details-modal-body">
                    <div class="order-items-panel">

                @if($row->orderItems->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 order-line-table">
                            <thead><tr><th>Product</th><th>Type</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Discount</th><th class="text-end">Line total</th></tr></thead>
                            <tbody>
                            @foreach($row->orderItems as $line)
                                <tr>
                                    <td>{{ $line->product?->product_name ?? ('Deleted product #'.($line->product_id ?? '')) }}</td>
                                    <td><span class="badge {{ $line->product && $line->product->isStockTracked() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $line->product ? ($line->product->isStockTracked() ? 'Stock' : 'Non-stock') : 'Archived' }}</span></td>
                                    <td class="text-end">{{ number_format((int) $line->quantity) }}</td>
                                    <td class="text-end">${{ number_format((float) $line->price, 2) }}</td>
                                    <td class="text-end text-danger">@if((float) ($line->discount_amount ?? 0) > 0)−${{ number_format((float) $line->discount_amount, 2) }}@else—@endif</td>
                                    <td class="text-end fw-semibold">${{ number_format(max(0, ((float) $line->price * (int) $line->quantity) - (float) ($line->discount_amount ?? 0)), 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-muted small py-3">No line items were recorded for this order.</div>
                @endif

                @if($row->reviewFlags->isNotEmpty())
                    <div class="order-review-history mt-3">
                        <div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-shield-exclamation text-success"></i><strong class="small">Order review history</strong></div>
                        @foreach($row->reviewFlags as $flag)
                            <div class="order-review-event {{ !$loop->last ? 'has-divider' : '' }}">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2"><strong class="small">{{ \Illuminate\Support\Str::headline($flag->reason) }}</strong><span class="badge {{ $flag->status === 'open' ? 'text-bg-warning' : 'text-bg-success' }}">{{ ucfirst($flag->status) }}</span></div>
                                    <div class="small mt-1">{{ $flag->notes }}</div>
                                    <div class="small text-muted mt-1">Marked {{ $flag->created_at?->format('d M Y, h:i A') ?: '' }}@if($flag->related_order_id) · Related order: <a href="{{ route('admin.orders.receipt', $flag->related_order_id) }}" target="_blank" rel="noopener">#{{ $flag->related_order_id }}</a>@endif</div>
                                </div>
                                @if($flag->status === 'open')
                                    <form method="POST" action="{{ route('admin.orders.flags.resolve', [$row->order_id, $flag->flag_id]) }}" onsubmit="return confirm('Resolve this marker? The audit note will remain in the order history.')">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-success">Resolve</button></form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($isFulfillmentOrder)
                    @include('admin.partials.delivery-management', ['row' => $row])
                @endif
                    </div>
                </div>
            </div>
        </dialog>
    </article>
@empty
    <div class="orders-empty-state">
        <span><i class="bi bi-receipt"></i></span>
        <strong>No orders match these filters</strong>
        <p>Try a different date range or remove one of the filters.</p>
    </div>
@endforelse
