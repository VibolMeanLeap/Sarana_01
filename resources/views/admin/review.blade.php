@extends('layout.admin')
@section('page_title', 'Customer reviews')
@section('topbar_title', 'Customer feedback')

@push('styles')
<style>
    .cc-review-page{--rv-gap:14px;color:var(--cc-theme-text);}
    .cc-review-page .rv-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .cc-review-page .rv-kicker{font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase;color:var(--cc-theme-green)}
    .cc-review-page .rv-title{margin:4px 0;color:var(--cc-theme-text);font-size:clamp(24px,3vw,31px);font-weight:900;letter-spacing:-.04em}
    .cc-review-page .rv-subtitle{margin:0;max-width:760px;color:var(--cc-theme-muted);font-size:13px;line-height:1.6}
    .cc-review-page .rv-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:15px}
    .cc-review-page .rv-stat{display:flex;justify-content:space-between;align-items:center;gap:12px;min-width:0;padding:16px;border:1px solid var(--cc-theme-border);border-radius:16px;background:var(--cc-theme-surface);box-shadow:var(--cc-theme-shadow)}
    .cc-review-page .rv-stat-label{color:var(--cc-theme-muted);font-size:10px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}
    .cc-review-page .rv-stat-value{margin-top:4px;color:var(--cc-theme-text);font-size:25px;font-weight:900;letter-spacing:-.04em;line-height:1.15}
    .cc-review-page .rv-stat-note{margin-top:4px;color:var(--cc-theme-muted);font-size:10px}
    .cc-review-page .rv-stat-icon{display:grid;place-items:center;width:43px;height:43px;flex:0 0 43px;border-radius:13px;background:var(--cc-theme-green-soft);color:var(--cc-theme-green);font-size:19px}
    .cc-review-page .rv-panel{margin-bottom:15px;overflow:hidden;border:1px solid var(--cc-theme-border);border-radius:17px;background:var(--cc-theme-surface);box-shadow:var(--cc-theme-shadow)}
    .cc-review-page .rv-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:15px 17px;border-bottom:1px solid var(--cc-theme-border);background:var(--cc-theme-surface-raised)}
    .cc-review-page .rv-panel-title{margin:0;color:var(--cc-theme-text);font-size:14px;font-weight:850}
    .cc-review-page .rv-panel-hint{margin:3px 0 0;color:var(--cc-theme-muted);font-size:11px}
    .cc-review-page .rv-distribution{padding:15px 18px}
    .cc-review-page .rv-dist-row{display:grid;grid-template-columns:46px minmax(0,1fr) 34px;align-items:center;gap:12px;margin:0 0 9px}
    .cc-review-page .rv-dist-row:last-child{margin-bottom:0}
    .cc-review-page .rv-dist-rating{color:var(--cc-theme-text);font-size:11px;font-weight:800;white-space:nowrap}
    .cc-review-page .rv-progress{height:9px;overflow:hidden;border-radius:99px;background:var(--cc-theme-surface-muted)}
    .cc-review-page .rv-progress-fill{height:100%;border-radius:inherit;background:linear-gradient(90deg,#c58a29,#f0c66d)}
    .cc-review-page .rv-dist-count{color:var(--cc-theme-muted);font-size:10px;text-align:right}
    .cc-review-page .rv-filter{padding:15px;border:1px solid var(--cc-theme-border);border-radius:15px;background:var(--cc-theme-surface-muted)}
    .cc-review-page .rv-filter-kicker{margin-bottom:11px;color:var(--cc-theme-green);font-size:10px;font-weight:900;letter-spacing:.09em;text-transform:uppercase}
    .cc-review-page .form-control,.cc-review-page .form-select{min-height:39px;border:1px solid var(--cc-theme-border);border-radius:10px;background:var(--cc-theme-input);color:var(--cc-theme-text);font-size:12px;box-shadow:none}
    .cc-review-page .form-control:focus,.cc-review-page .form-select:focus{border-color:var(--cc-theme-green);box-shadow:0 0 0 3px color-mix(in srgb,var(--cc-theme-green) 18%,transparent)}
    .cc-review-page .rv-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;padding:15px}
    .cc-review-page .rv-card{display:flex;flex-direction:column;min-width:0;overflow:hidden;border:1px solid var(--cc-theme-border);border-radius:16px;background:var(--cc-theme-surface);box-shadow:var(--cc-theme-shadow);transition:transform .16s ease,border-color .16s ease}
    .cc-review-page .rv-card:hover{transform:translateY(-2px);border-color:var(--cc-theme-green)}
    .cc-review-page .rv-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:14px 14px 10px}
    .cc-review-page .rv-customer{display:flex;align-items:center;gap:10px;min-width:0}
    .cc-review-page .rv-avatar{display:grid;place-items:center;width:42px;height:42px;flex:0 0 42px;border-radius:13px;background:var(--cc-theme-green-soft);color:var(--cc-theme-green);font-size:16px;font-weight:900}
    .cc-review-page .rv-customer-name{min-width:0;color:var(--cc-theme-text);font-size:13px;font-weight:850;overflow-wrap:anywhere}
    .cc-review-page .rv-customer-phone{margin-top:3px;color:var(--cc-theme-muted);font-size:10px}
    .cc-review-page .rv-status{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:99px;font-size:9px;font-weight:900;white-space:nowrap}
    .cc-review-page .rv-status.published{background:#e4f4e8;color:#237247}
    .cc-review-page .rv-status.pending{background:#fff2d8;color:#94600e}
    .cc-review-page .rv-card-body{display:flex;flex:1;flex-direction:column;gap:11px;padding:0 14px 14px}
    .cc-review-page .rv-rating{display:flex;align-items:center;gap:8px;color:#e4ad39}
    .cc-review-page .rv-stars{font-size:16px;letter-spacing:1px;line-height:1}
    .cc-review-page .rv-rating-number{color:var(--cc-theme-muted);font-size:10px;font-weight:750}
    .cc-review-page .rv-comment{min-height:72px;padding:11px 12px;border:1px solid var(--cc-theme-border);border-radius:12px;background:var(--cc-theme-surface-muted);color:var(--cc-theme-text);font-size:12px;line-height:1.65;white-space:pre-line;overflow-wrap:anywhere}
    .cc-review-page .rv-meta{display:flex;justify-content:space-between;gap:9px;flex-wrap:wrap;color:var(--cc-theme-muted);font-size:10px}
    .cc-review-page .rv-order-link{color:var(--cc-theme-green);font-weight:850;text-decoration:none}
    .cc-review-page .rv-order-link:hover{text-decoration:underline}
    .cc-review-page .rv-card-footer{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-top:auto;padding:11px 14px;border-top:1px solid var(--cc-theme-border);background:var(--cc-theme-surface-raised)}
    .cc-review-page .rv-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
    .cc-review-page .rv-action{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:32px;padding:0 9px;border:1px solid var(--cc-theme-border);border-radius:9px;background:var(--cc-theme-surface);color:var(--cc-theme-text);font-size:10px;font-weight:800;text-decoration:none}
    .cc-review-page .rv-action:hover{border-color:var(--cc-theme-green);color:var(--cc-theme-green)}
    .cc-review-page .rv-action.publish{background:var(--cc-theme-green-soft);border-color:var(--cc-theme-border);color:var(--cc-theme-green)}
    .cc-review-page .rv-action.delete{background:#fff5f4;border-color:#f0d7d5;color:#a94d48}
    .cc-review-page .rv-empty{grid-column:1/-1;padding:48px 18px;text-align:center;color:var(--cc-theme-muted)}
    .cc-review-page .rv-empty i{display:block;margin-bottom:9px;color:var(--cc-theme-green);font-size:34px}
    .cc-review-page .rv-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:13px 17px;border-top:1px solid var(--cc-theme-border);color:var(--cc-theme-muted);font-size:11px}
    .cc-review-page .rv-pagination .pagination{gap:4px;margin:0}
    .cc-review-page .rv-pagination .page-link{border-color:var(--cc-theme-border);border-radius:9px!important;background:var(--cc-theme-surface);color:var(--cc-theme-text);font-size:11px}
    .cc-review-page .rv-pagination .page-item.active .page-link{border-color:var(--cc-theme-green);background:var(--cc-theme-green);color:#fff}
    html[data-cc-theme="dark"] .cc-review-page .rv-status.published{background:#1e4935;color:#9ce0b5}
    html[data-cc-theme="dark"] .cc-review-page .rv-status.pending{background:#4b3d24;color:#f5d18b}
    html[data-cc-theme="dark"] .cc-review-page .rv-action.delete{background:#42282a;border-color:#654044;color:#ffb7b4}
    @media(max-width:1199px){.cc-review-page .rv-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-review-page .rv-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:650px){.cc-review-page .rv-grid{grid-template-columns:1fr;padding:11px}.cc-review-page .rv-stats{grid-template-columns:1fr 1fr}.cc-review-page .rv-stat{padding:12px}.cc-review-page .rv-stat-value{font-size:21px}.cc-review-page .rv-card-footer{align-items:flex-start}.cc-review-page .rv-actions{width:100%}.cc-review-page .rv-actions>*{flex:1}}
</style>
@endpush

@section('content')
<div class="cc-review-page">
    <div class="rv-hero">
        <div>
            <div class="rv-kicker"><i class="bi bi-chat-square-heart-fill me-1"></i> Customer experience</div>
            <h1 class="rv-title">Customer Reviews</h1>
            <p class="rv-subtitle">Review customer feedback, approve public testimonials and keep inappropriate content off your storefront.</p>
        </div>
        @include('admin.partials.export-actions', ['exportType' => 'reviews'])
    </div>

    <div class="rv-stats">
        <div class="rv-stat"><div><div class="rv-stat-label">Matching reviews</div><div class="rv-stat-value">{{ number_format($stats['count']) }}</div><div class="rv-stat-note">For selected filters</div></div><span class="rv-stat-icon"><i class="bi bi-chat-square-text"></i></span></div>
        <div class="rv-stat"><div><div class="rv-stat-label">Average rating</div><div class="rv-stat-value">{{ number_format($stats['average'], 1) }} <small class="text-warning" style="font-size:14px">★</small></div><div class="rv-stat-note">Out of 5 stars</div></div><span class="rv-stat-icon"><i class="bi bi-star-half"></i></span></div>
        <div class="rv-stat"><div><div class="rv-stat-label">5-star reviews</div><div class="rv-stat-value">{{ number_format($stats['five_star']) }}</div><div class="rv-stat-note">Excellent feedback</div></div><span class="rv-stat-icon"><i class="bi bi-stars"></i></span></div>
        <div class="rv-stat"><div><div class="rv-stat-label">Awaiting approval</div><div class="rv-stat-value">{{ number_format($stats['pending']) }}</div><div class="rv-stat-note">Not shown on the website</div></div><span class="rv-stat-icon"><i class="bi bi-hourglass-split"></i></span></div>
    </div>

    <section class="rv-panel">
        <div class="rv-panel-head"><div><h2 class="rv-panel-title">Rating distribution</h2><p class="rv-panel-hint">Based on the currently matching reviews</p></div><span class="small" style="color:var(--cc-theme-muted)">{{ number_format($stats['count']) }} reviews</span></div>
        <div class="rv-distribution">
            @foreach ($distribution as $rating => $count)
                <div class="rv-dist-row">
                    <div class="rv-dist-rating">{{ $rating }} <i class="bi bi-star-fill text-warning"></i></div>
                    <div class="rv-progress"><div class="rv-progress-fill" style="width:{{ $stats['count'] ? ($count / $stats['count']) * 100 : 0 }}%"></div></div>
                    <div class="rv-dist-count">{{ number_format($count) }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="rv-panel">
        <div class="rv-panel-head"><div><h2 class="rv-panel-title">Review register</h2><p class="rv-panel-hint">Customer reviews are linked to their paid orders. Approve a review to publish it on the storefront.</p></div><span class="small" style="color:var(--cc-theme-muted)">{{ $reviews->total() }} records</span></div>
        <div class="p-3">
            <form method="GET" action="{{ route('reviews.index') }}" class="mb-0">
                @include('admin.partials.date-filter-panel', [
                    'dateFilter' => $dateFilter,
                    'dateFromField' => 'start_date',
                    'dateToField' => 'end_date',
                    'dateFilterTitle' => 'Review order date',
                    'dateFilterHint' => 'Filter reviews by the date of the order they belong to.',
                ])
                <section class="rv-filter mt-3">
                    <div class="rv-filter-kicker"><i class="bi bi-funnel me-1"></i> Review filters</div>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4"><label class="form-label small fw-semibold">Search</label><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Customer, phone, order or comment"></div>
                        <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Rating</label><select name="rating" class="form-select form-select-sm"><option value="">All ratings</option>@foreach ([5,4,3,2,1] as $rating)<option value="{{ $rating }}" @selected((string) request('rating') === (string) $rating)>{{ $rating }} stars</option>@endforeach</select></div>
                        <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Publication</label><select name="visibility" class="form-select form-select-sm"><option value="">All reviews</option><option value="published" @selected(request('visibility') === 'published')>Published</option><option value="pending" @selected(request('visibility') === 'pending')>Pending</option></select></div>
                        <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Sort</label><select name="sort_dir" class="form-select form-select-sm"><option value="desc" @selected(request('sort_dir','desc') === 'desc')>Newest first</option><option value="asc" @selected(request('sort_dir') === 'asc')>Oldest first</option></select></div>
                        <div class="col-6 col-md-1"><label class="form-label small fw-semibold">Per page</label><select name="per_page" class="form-select form-select-sm">@foreach ([10,15,25,50] as $size)<option value="{{ $size }}" @selected((int) request('per_page',15) === $size)>{{ $size }}</option>@endforeach</select></div>
                        <div class="col-12 col-md-1 d-flex gap-1"><button class="btn btn-success btn-sm flex-grow-1"><i class="bi bi-search"></i></button><a href="{{ route('reviews.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a></div>
                    </div>
                </section>
            </form>
        </div>
        <div class="rv-grid">
            @forelse ($reviews as $review)
                @php
                    $customerName = $review->customer?->name ?? 'Unknown customer';
                    $customerPhone = $review->customer?->phone ?? '—';
                    $approved = (bool) $review->is_approved;
                @endphp
                <article class="rv-card">
                    <header class="rv-card-top">
                        <div class="rv-customer">
                            <span class="rv-avatar">{{ mb_strtoupper(mb_substr($customerName, 0, 1)) }}</span>
                            <div class="min-w-0"><div class="rv-customer-name">{{ $customerName }}</div><div class="rv-customer-phone">{{ $customerPhone }}</div></div>
                        </div>
                        <span class="rv-status {{ $approved ? 'published' : 'pending' }}"><i class="bi {{ $approved ? 'bi-check-circle-fill' : 'bi-clock-fill' }}"></i>{{ $approved ? 'Published' : 'Pending' }}</span>
                    </header>
                    <div class="rv-card-body">
                        <div class="rv-rating"><span class="rv-stars">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $review->rating)) }}</span><span class="rv-rating-number">{{ (int) $review->rating }}/5</span></div>
                        <div class="rv-comment">{{ $review->comment ?: 'No written comment was provided.' }}</div>
                        <div class="rv-meta"><a class="rv-order-link" href="{{ route('admin.orders.index', ['search' => $review->order_id]) }}"><i class="bi bi-receipt me-1"></i>Order #{{ $review->order_id }}</a><span><i class="bi bi-calendar3 me-1"></i>{{ $review->order?->order_date?->format('d M Y') ?? '—' }}</span></div>
                    </div>
                    <footer class="rv-card-footer">
                        <span class="small" style="color:var(--cc-theme-muted)">Review #{{ $review->review_id }}</span>
                        <div class="rv-actions">
                            <form action="{{ route('reviews.approval', $review->review_id) }}" method="POST" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="is_approved" value="{{ $approved ? 0 : 1 }}"><button class="rv-action publish" type="submit" title="{{ $approved ? 'Hide from website' : 'Publish on website' }}"><i class="bi {{ $approved ? 'bi-eye-slash' : 'bi-check2-circle' }}"></i>{{ $approved ? 'Hide' : 'Publish' }}</button></form>
                            <a href="{{ route('reviews.show', $review->review_id) }}" class="rv-action" title="View review"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('reviews.edit', $review->review_id) }}" class="rv-action" title="Edit review"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('reviews.destroy', $review->review_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove review #{{ $review->review_id }}?')">@csrf @method('DELETE')<button class="rv-action delete" type="submit" title="Delete review"><i class="bi bi-trash"></i></button></form>
                        </div>
                    </footer>
                </article>
            @empty
                <div class="rv-empty"><i class="bi bi-chat-square-heart"></i><div class="fw-bold">No reviews found</div><div class="small">Try changing your rating, publication, search or date filters.</div></div>
            @endforelse
        </div>
        <div class="rv-pagination"><span>Showing {{ $reviews->firstItem() ?? 0 }}–{{ $reviews->lastItem() ?? 0 }} of {{ $reviews->total() }} reviews</span>{{ $reviews->onEachSide(1)->links() }}</div>
    </section>
</div>
@endsection
