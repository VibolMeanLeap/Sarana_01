@extends('layout.admin')

@section('content')
<style>
    .price-history-page{min-height:100vh;padding:24px;background:#f3f6f4}
    .price-history-wrap{max-width:1180px;margin:0 auto}
    .price-history-top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
    .price-history-eyebrow{font-size:10px;font-weight:900;letter-spacing:.12em;color:#658171;text-transform:uppercase}
    .price-history-title{margin:4px 0 5px;color:#203b2b;font-size:24px;font-weight:900}
    .price-history-subtitle{margin:0;color:#718078;font-size:13px}
    .price-history-actions{display:flex;gap:8px;flex-wrap:wrap}
    .price-history-action{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid #dce7df;border-radius:10px;background:#fff;color:#345b42;text-decoration:none;font-size:12px;font-weight:800}
    .price-history-action.primary{background:#176b4b;border-color:#176b4b;color:#fff}
    .price-history-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:16px}
    .price-history-card,.price-history-panel{border:1px solid #e5ece7;border-radius:15px;background:#fff;box-shadow:0 4px 18px rgba(30,60,42,.04)}
    .price-history-card{padding:18px}
    .price-history-card-label{color:#7b8980;font-size:10px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
    .price-history-card-value{margin-top:7px;color:#174f36;font-size:26px;font-weight:900;letter-spacing:-.04em}
    .price-history-card-note{margin-top:3px;color:#89958d;font-size:11px}
    .price-history-panel{overflow:hidden}
    .price-history-panel-head{padding:18px 20px;border-bottom:1px solid #edf2ee}
    .price-history-panel-head h2{margin:0;color:#244431;font-size:16px;font-weight:900}
    .price-history-panel-head p{margin:5px 0 0;color:#7b8980;font-size:12px}
    .price-history-note{margin:16px 20px 0;padding:12px 14px;border:1px solid #dce9df;border-radius:10px;background:#f6faf7;color:#536d5c;font-size:12px;line-height:1.55}
    .price-history-table-wrap{overflow-x:auto;padding:12px 20px 18px}
    .price-history-table{width:100%;border-collapse:collapse;min-width:760px}
    .price-history-table th{padding:11px 10px;color:#859188;font-size:10px;font-weight:900;letter-spacing:.06em;text-align:left;text-transform:uppercase;border-bottom:1px solid #e9efeb;white-space:nowrap}
    .price-history-table td{padding:13px 10px;color:#53665a;font-size:12px;border-bottom:1px solid #f0f3f1;vertical-align:middle}
    .price-history-table tr:last-child td{border-bottom:0}
    .price-history-price{color:#1c5137;font-weight:900;white-space:nowrap}
    .price-history-type{display:inline-flex;padding:5px 8px;border-radius:999px;background:#f0f6f1;color:#3e684d;font-size:10px;font-weight:850;white-space:nowrap}
    .price-history-change{color:#6e7c73;font-size:11px}
    .price-history-empty{padding:32px 20px;text-align:center;color:#829087;font-size:13px}
    .price-history-pagination{display:flex;justify-content:flex-end;padding:0 20px 18px}
    @media(max-width:640px){.price-history-page{padding:16px}.price-history-summary{grid-template-columns:1fr}.price-history-title{font-size:20px}}
</style>

<div class="price-history-page">
    <div class="price-history-wrap">
        <div class="price-history-top">
            <div>
                <div class="price-history-eyebrow">Product price audit</div>
                <h1 class="price-history-title">{{ $product->product_name }}</h1>
                <p class="price-history-subtitle">
                    Product #{{ $product->product_id }}
                    <span class="mx-1">·</span>{{ $product->category?->category_name ?? 'Uncategorised' }}
                    <span class="mx-1">·</span>{{ $product->supplier?->name ?? 'No supplier' }}
                </p>
            </div>
            <div class="price-history-actions">
                <a href="{{ route('products.edit', $product->product_id) }}" class="price-history-action primary"><i class="bi bi-pencil-square"></i> Edit product</a>
                <a href="{{ route('products.index') }}" class="price-history-action"><i class="bi bi-arrow-left"></i> Back to products</a>
            </div>
        </div>

        <div class="price-history-summary">
            <div class="price-history-card">
                <div class="price-history-card-label">Current selling price</div>
                <div class="price-history-card-value">${{ number_format((float) $product->price, 2) }}</div>
                <div class="price-history-card-note">The regular customer-facing product price</div>
            </div>
            <div class="price-history-card">
                <div class="price-history-card-label">Current unit cost</div>
                <div class="price-history-card-value">${{ number_format((float) $product->cost, 2) }}</div>
                <div class="price-history-card-note">The current recorded cost per unit</div>
            </div>
        </div>

        <section class="price-history-panel">
            <div class="price-history-panel-head">
                <h2><i class="bi bi-clock-history me-2"></i>Price history timeline</h2>
                <p>Every tracked selling-price and unit-cost change, including the previous and new amount.</p>
            </div>

            <div class="price-history-note">
                Existing products start with a snapshot from the date price tracking was installed. Price changes from before that date were not recorded in the old system and cannot be reconstructed. Changes made from now on will show both amounts and the administrator who saved them.
            </div>

            @if($history->count())
                <div class="price-history-table-wrap">
                    <table class="price-history-table">
                        <thead>
                            <tr>
                                <th>Date &amp; time</th>
                                <th>Price field</th>
                                <th>Previous price</th>
                                <th>New price</th>
                                <th>Event</th>
                                <th>Changed by</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($history as $entry)
                                <tr>
                                    <td>{{ $entry->changed_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                    <td><span class="price-history-type">{{ $entry->price_type === 'selling_price' ? 'Selling price' : 'Unit cost' }}</span></td>
                                    <td>{{ $entry->previous_price !== null ? '$'.number_format((float) $entry->previous_price, 2) : '—' }}</td>
                                    <td class="price-history-price">${{ number_format((float) $entry->new_price, 2) }}</td>
                                    <td class="price-history-change">
                                        @switch($entry->change_type)
                                            @case('created') Initial price @break
                                            @case('baseline') Tracking started @break
                                            @default Price updated
                                        @endswitch
                                    </td>
                                    <td>{{ $entry->changedBy?->name ?? ($entry->change_type === 'baseline' ? 'System snapshot' : 'Unknown user') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="price-history-pagination">{{ $history->links('pagination::simple-bootstrap-5') }}</div>
            @else
                <div class="price-history-empty">No price history has been recorded for this product yet.</div>
            @endif
        </section>
    </div>
</div>
@endsection
