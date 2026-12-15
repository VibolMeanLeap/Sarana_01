@php
    $receiptIsPaid = (bool) $order->is_paid;
    $receiptPaymentName = trim((string) ($order->paymentMethod?->payment_name ?: 'Payment method'));
    $receiptPaymentKey = strtolower($receiptPaymentName);
    $receiptIsCod = in_array($receiptPaymentKey, ['cash on delivery', 'cash-on-delivery', 'cod'], true);
    $receiptPaymentState = $receiptIsPaid
        ? 'Paid'
        : ($receiptIsCod ? 'Due on delivery' : (trim((string) $order->payment_status) ?: 'Unpaid'));

    $receiptOrderType = trim((string) ($order->orderType?->order_name ?: 'POS order'));
    $receiptNormalizedType = preg_replace('/[\\s_-]+/u', '', strtolower($receiptOrderType));
    $receiptIsDelivery = $receiptNormalizedType === 'delivery';

    $receiptExchangeRate = (float) ($order->exchange_rate ?: $shopSettings?->exchange_rate ?: 4100);
    $receiptExchangeRate = $receiptExchangeRate > 0 ? $receiptExchangeRate : 4100;
    $receiptManualDiscount = $order->discount_amount !== null
        ? (float) $order->discount_amount
        : round((float) $order->total_amount * (float) $order->discount / 100, 2);
    $receiptDeliveryFee = $receiptIsDelivery ? (float) ($order->delivery?->cost ?? 0) : 0.0;
    $receiptItemsSubtotal = max(0, (float) $order->total_amount - $receiptDeliveryFee);
    $receiptGrandTotal = max(0, (float) ($order->final_price ?? ((float) $order->total_amount - $receiptManualDiscount)));
    $receiptOfferSavings = $order->orderItems->sum(function ($line) {
        if ($line->applied_offer_discount_amount !== null) {
            return (float) $line->applied_offer_discount_amount;
        }

        $regularPrice = (float) ($line->applied_offer_regular_price ?? 0);
        return $regularPrice > (float) $line->price
            ? round(($regularPrice - (float) $line->price) * (int) $line->quantity, 2)
            : 0;
    });

    $receiptHeading = $receiptIsPaid ? 'Payment completed' : ($receiptIsCod ? 'Order saved · payment due on delivery' : 'Order saved · payment pending');
    $receiptSubheading = $receiptIsPaid
        ? 'Payment has been recorded for this POS order.'
        : ($receiptIsCod
            ? 'Collect the amount from the customer when the delivery is completed.'
            : 'This order is awaiting payment confirmation.');
    $receiptDocumentTitle = $receiptIsPaid ? $receiptOrderType.' receipt' : $receiptOrderType.' order slip';
    $receiptDocumentLabel = $receiptIsPaid ? 'SALES RECEIPT' : 'ORDER SLIP';
    $receiptTotalLabel = $receiptIsPaid ? 'Total paid' : ($receiptIsCod ? 'Total to collect' : 'Total due');
    $receiptStatusClass = $receiptIsPaid ? 'is-paid' : 'is-due';
@endphp

<style>
    .pos-receipt-dialog { max-width: 760px; }
    .pos-receipt-paper {
        max-width: 680px;
        margin: 0 auto;
        padding: 26px;
        background: #fff;
        color: #22352a;
        border: 1px solid #dce8df;
        border-radius: 16px;
        font: 13px/1.45 Arial, sans-serif;
    }
    .pos-receipt-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        padding-bottom: 16px;
        border-bottom: 2px solid #e6efe8;
    }
    .pos-receipt-brand { color: #176b4b; font-size: 20px; font-weight: 800; }
    .pos-receipt-muted { color: #718078; }
    .pos-receipt-queue {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin-top: 9px;
        padding: 7px 12px;
        border: 1px solid #cce6d3;
        border-radius: 999px;
        background: #edf8f0;
        color: #176b4b;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .04em;
    }
    .pos-receipt-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        margin-top: 9px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
    }
    .pos-receipt-status.is-paid { color: #176b4b; background: #e9f7ed; border: 1px solid #ccebd5; }
    .pos-receipt-status.is-due { color: #875900; background: #fff5dd; border: 1px solid #f0dda8; }
    .pos-receipt-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px 18px;
        margin: 17px 0;
    }
    .pos-receipt-meta > div { min-width: 0; }
    .pos-receipt-meta .wide { grid-column: 1 / -1; }
    .pos-receipt-meta span { display: block; color: #718078; font-size: 11px; }
    .pos-receipt-meta strong { display: block; color: #22352a; font-size: 12px; overflow-wrap: anywhere; }
    .pos-receipt-table { width: 100%; border-collapse: collapse; margin: 16px 0; }
    .pos-receipt-table th, .pos-receipt-table td { padding: 9px 6px; border-bottom: 1px solid #e8efea; text-align: left; }
    .pos-receipt-table th { background: #edf5ef; color: #315b43; font-size: 10px; text-transform: uppercase; }
    .pos-receipt-table .num { text-align: right; white-space: nowrap; }
    .pos-receipt-totals { width: min(340px, 100%); margin-left: auto; }
    .pos-receipt-totals div { display: flex; justify-content: space-between; gap: 14px; padding: 4px 0; }
    .pos-receipt-grand { margin-top: 7px; padding-top: 11px !important; border-top: 2px solid #dce9df; color: #176b4b; font-size: 17px; font-weight: 800; }
    .pos-receipt-due { color: #875900; border-top-color: #f0dda8; }
    .pos-receipt-thanks { margin: 22px 0 0; text-align: center; color: #718078; }
    .pos-receipt-note { margin-top: 14px; padding: 10px 12px; border-radius: 10px; background: #fff8e8; color: #74520c; font-size: 11px; }
    @media (max-width: 575.98px) {
        .pos-receipt-paper { padding: 16px; }
        .pos-receipt-head { flex-direction: column; }
        .pos-receipt-order-ref { text-align: left !important; }
        .pos-receipt-meta { grid-template-columns: 1fr 1fr; gap: 8px 10px; }
        .pos-receipt-table th, .pos-receipt-table td { padding: 7px 4px; font-size: 11px; }
    }
    @media print {
        @page { margin: 10mm; }
        html, body { background: #fff !important; }
        body * { visibility: hidden !important; }
        #posReceiptModal, #posReceiptModal * { visibility: visible !important; }
        #posReceiptModal {
            position: absolute !important;
            inset: 0 !important;
            display: block !important;
            width: 100% !important;
            height: auto !important;
            overflow: visible !important;
            background: #fff !important;
        }
        #posReceiptModal .modal-dialog { width: 100% !important; max-width: none !important; margin: 0 !important; transform: none !important; }
        #posReceiptModal .modal-content { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
        #posReceiptModal .modal-header, #posReceiptModal .modal-footer, #posReceiptModal .pos-receipt-actions { display: none !important; }
        #posReceiptModal .modal-body { padding: 0 !important; }
        .pos-receipt-paper { max-width: none !important; margin: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
        .modal-backdrop { display: none !important; }
    }
</style>

<div class="modal fade" id="posReceiptModal" tabindex="-1" aria-labelledby="posReceiptTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable pos-receipt-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <div>
                    <div class="mini-label">
                        <i class="bi {{ $receiptIsPaid ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }} me-1"></i>
                        {{ $receiptHeading }}
                    </div>
                    <h2 class="modal-title fs-5 fw-bold" id="posReceiptTitle">{{ $receiptDocumentTitle }}</h2>
                    <p class="small text-muted mb-0">{{ $receiptSubheading }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close receipt"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <article class="pos-receipt-paper">
                    <header class="pos-receipt-head">
                        <div>
                            <div class="pos-receipt-brand">{{ $shopSettings?->shop_name ?: config('app.name', 'Sarana') }}</div>
                            @if (filled($shopSettings?->address))
                                <div class="pos-receipt-muted">{{ $shopSettings->address }}</div>
                            @endif
                            @if (filled($shopSettings?->tel))
                                <div class="pos-receipt-muted">{{ $shopSettings->tel }}</div>
                            @endif
                            @if ($order->waiting_num !== null)
                                <div class="pos-receipt-queue"><i class="bi bi-ticket-perforated-fill"></i> QUEUE #{{ str_pad((string) $order->waiting_num, 2, '0', STR_PAD_LEFT) }}</div>
                            @endif
                            <div class="pos-receipt-status {{ $receiptStatusClass }}">
                                <i class="bi {{ $receiptIsPaid ? 'bi-check-circle-fill' : 'bi-clock-fill' }}"></i>
                                {{ $receiptPaymentState }}
                            </div>
                        </div>
                        <div class="pos-receipt-order-ref text-end">
                            <div class="pos-receipt-muted small fw-bold">{{ $receiptDocumentLabel }}</div>
                            <div class="fs-3 fw-bold">#{{ $order->order_id }}</div>
                            <div class="pos-receipt-muted">{{ $order->order_date?->format('d M Y, h:i A') ?: now()->format('d M Y, h:i A') }}</div>
                        </div>
                    </header>

                    <section class="pos-receipt-meta">
                        <div><span>Customer</span><strong>{{ $order->customer?->name ?: 'Walk-in customer' }}</strong></div>
                        <div><span>Cashier</span><strong>{{ $order->cashier?->name ?: auth()->user()?->name ?: 'POS Staff' }}</strong></div>
                        <div><span>Order type</span><strong>{{ $receiptOrderType }}</strong></div>
                        <div><span>Payment</span><strong>{{ $receiptPaymentName }} · {{ $receiptPaymentState }}</strong></div>
                        @if (filled($order->customer?->phone))
                            <div><span>Customer phone</span><strong>{{ $order->customer->phone }}</strong></div>
                        @endif
                        @if ($receiptIsDelivery)
                            <div><span>Delivery status</span><strong>{{ ucfirst(str_replace('_', ' ', (string) ($order->delivery?->status ?: 'pending'))) }}</strong></div>
                            @if (filled($order->delivery?->address))
                                <div class="wide"><span>Delivery address</span><strong>{{ $order->delivery->address }}</strong></div>
                            @endif
                        @endif
                        @if (filled($order->customer_note))
                            <div class="wide"><span>Order note</span><strong>{{ $order->customer_note }}</strong></div>
                        @endif
                    </section>

                    <table class="pos-receipt-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="num">Qty</th>
                                <th class="num">Price</th>
                                <th class="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($order->orderItems as $line)
                                @php
                                    $lineQuantity = (int) $line->quantity;
                                    $lineUnitPrice = (float) $line->price;
                                    $lineGross = round($lineUnitPrice * $lineQuantity, 2);
                                    $lineManualDiscount = (float) ($line->discount_amount ?? 0);
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $line->applied_offer_product_name ?: $line->product?->product_name ?: ('Item #'.$line->product_id) }}</strong>
                                        @if ($line->applied_offer_discount_amount !== null && (float) $line->applied_offer_discount_amount > 0)
                                            <small class="d-block text-success">Offer applied · Saved ${{ number_format((float) $line->applied_offer_discount_amount, 2) }}</small>
                                        @elseif ((float) ($line->applied_offer_regular_price ?? 0) > $lineUnitPrice)
                                            <small class="d-block text-success">Offer applied · Saved ${{ number_format(((float) $line->applied_offer_regular_price - $lineUnitPrice) * $lineQuantity, 2) }}</small>
                                        @endif
                                        @if ($lineManualDiscount > 0)
                                            <small class="d-block text-muted">Manual discount · −${{ number_format($lineManualDiscount, 2) }}</small>
                                        @endif
                                    </td>
                                    <td class="num">{{ $lineQuantity }}</td>
                                    <td class="num">
                                        @if ($line->applied_offer_regular_price !== null && (float) $line->applied_offer_regular_price > $lineUnitPrice)
                                            <span class="d-block pos-receipt-muted text-decoration-line-through">${{ number_format((float) $line->applied_offer_regular_price, 2) }}</span>
                                        @endif
                                        ${{ number_format($lineUnitPrice, 2) }}
                                    </td>
                                    <td class="num fw-semibold">${{ number_format(max(0, $lineGross - $lineManualDiscount), 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="pos-receipt-muted text-center">No item lines were recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <section class="pos-receipt-totals">
                        <div><span class="pos-receipt-muted">Items subtotal</span><strong>${{ number_format($receiptItemsSubtotal, 2) }}</strong></div>
                        @if ($receiptDeliveryFee > 0)
                            <div><span class="pos-receipt-muted">Delivery fee</span><strong>${{ number_format($receiptDeliveryFee, 2) }}</strong></div>
                        @endif
                        @if ($receiptOfferSavings > 0)
                            <div><span class="pos-receipt-muted">Offer savings <small>(included above)</small></span><strong class="text-success">${{ number_format($receiptOfferSavings, 2) }}</strong></div>
                        @endif
                        @if ($receiptManualDiscount > 0)
                            <div><span class="pos-receipt-muted">Manual discount</span><strong>−${{ number_format($receiptManualDiscount, 2) }}</strong></div>
                        @endif
                        <div class="pos-receipt-grand {{ $receiptIsPaid ? '' : 'pos-receipt-due' }}"><span>{{ $receiptTotalLabel }}</span><span>${{ number_format($receiptGrandTotal, 2) }}</span></div>
                        <div class="pt-1"><span class="pos-receipt-muted">KHR equivalent</span><strong>៛{{ number_format($receiptGrandTotal * $receiptExchangeRate, 0) }}</strong></div>
                    </section>

                    @if (! $receiptIsPaid)
                        <div class="pos-receipt-note">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            {{ $receiptIsCod ? 'Payment has not been collected. Please collect the total when the delivery is completed.' : 'This order is not marked as paid. Confirm payment before recording it as revenue.' }}
                        </div>
                    @else
                        <p class="pos-receipt-thanks">Thank you for visiting {{ $shopSettings?->shop_name ?: 'our store' }}!</p>
                    @endif
                </article>
            </div>
            <div class="modal-footer border-0 pt-0 pos-receipt-actions">
                <button type="button" class="btn btn-pos-outline" data-bs-dismiss="modal">Close / New sale</button>
                <button type="button" class="btn btn-pos" id="printPosReceiptBtn">
                    <i class="bi bi-printer me-2"></i>{{ $receiptIsPaid ? 'Print receipt' : 'Print order slip' }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const receiptModalElement = document.getElementById('posReceiptModal');
        if (!receiptModalElement || typeof bootstrap === 'undefined') return;

        const receiptModal = bootstrap.Modal.getOrCreateInstance(receiptModalElement);
        receiptModal.show();

        document.getElementById('printPosReceiptBtn')?.addEventListener('click', function () {
            window.print();
        });
    });
</script>
