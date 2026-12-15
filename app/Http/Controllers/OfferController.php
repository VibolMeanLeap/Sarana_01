<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Support\AdminDateFilter;

class OfferController extends Controller
{
    public function index(Request $request)
    {
        $offerTab = $request->query('tab') === 'performance' ? 'performance' : 'offers';

        if ($offerTab === 'performance') {
            return $this->performanceIndex($request);
        }

        $dateFilter = AdminDateFilter::resolve($request, 'date_from', 'date_to');
        $today = now()->toDateString();
        $offersQuery = Offer::with(['product', 'product.category'])
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->input('product_id')))
            ->when($request->filled('category_id'), fn ($query) => $query->whereHas('product', fn ($productQuery) => $productQuery->where('category_id', $request->input('category_id'))))
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = trim((string) $request->input('search'));
                $query->whereHas('product', fn ($productQuery) => $productQuery->where('product_name', 'like', "%{$term}%"));
            });

        if ($request->input('status') === 'active') {
            $offersQuery->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today);
        } elseif ($request->input('status') === 'upcoming') {
            $offersQuery->whereDate('start_date', '>', $today);
        } elseif ($request->input('status') === 'expired') {
            $offersQuery->whereDate('end_date', '<', $today);
        }

        // Include offers whose scheduled window overlaps the selected period.
        if ($dateFilter['from'] && $dateFilter['to']) {
            $offersQuery->whereDate('start_date', '<=', $dateFilter['to'])
                ->whereDate('end_date', '>=', $dateFilter['from']);
        } elseif ($dateFilter['from']) {
            $offersQuery->whereDate('end_date', '>=', $dateFilter['from']);
        } elseif ($dateFilter['to']) {
            $offersQuery->whereDate('start_date', '<=', $dateFilter['to']);
        }

        $sortBy = in_array($request->input('sort_by'), ['start_date', 'end_date', 'discount', 'offer_id'], true) ? $request->input('sort_by') : 'start_date';
        $sortDirection = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $offers = $offersQuery->orderBy($sortBy, $sortDirection)->paginate(15)->withQueryString();

        $offers->getCollection()->transform(function (Offer $offer) use ($today) {
            $start = Carbon::parse($offer->start_date)->toDateString();
            $end = Carbon::parse($offer->end_date)->toDateString();
            $offer->display_status = $today < $start ? 'Upcoming' : ($today <= $end ? 'Active' : 'Expired');
            return $offer;
        });

        $products = Product::orderBy('product_name')->get();
        $categories = \App\Models\Category::orderBy('category_name')->get();
        return view('admin.Offer', compact('offers', 'products', 'categories', 'dateFilter', 'offerTab'));
    }

    /**
     * Website and POS promotion analytics. Sales are attributed from immutable
     * order-item snapshots, never inferred from when an order happened.
     */
    private function performanceIndex(Request $request)
    {
        // Use the same shared date presets as the other administrator reports.
        // Preserve the existing Offer Performance default: All time until a preset is chosen.
        // The selected range is applied to each order's date, not offer schedule dates.
        if (! $request->filled('date_preset')
            && ! $request->filled('performance_from')
            && ! $request->filled('performance_to')) {
            $request->query->set('date_preset', 'all');
        }
        $dateFilter = AdminDateFilter::resolve($request, 'performance_from', 'performance_to');
        $filters = $request->validate([
            'performance_offer_id' => ['nullable', 'integer', 'exists:offers,offer_id'],
            'performance_channel' => ['nullable', 'in:all,website,pos'],
        ]);

        $from = $dateFilter['from'];
        $to = $dateFilter['to'];
        $selectedOfferId = isset($filters['performance_offer_id']) ? (int) $filters['performance_offer_id'] : null;
        $selectedChannel = $filters['performance_channel'] ?? 'all';

        $makeBaseQuery = function () use ($from, $to, $selectedOfferId, $selectedChannel) {
            return DB::table('order_items as oi')
                ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
                ->whereIn('o.order_source', ['website', 'pos'])
                ->when($selectedChannel !== 'all', fn ($query) => $query->where('o.order_source', $selectedChannel))
                ->where(function ($query): void {
                    $query->whereNull('o.order_status')->orWhere('o.order_status', '<>', 'cancelled');
                })
                ->whereNotNull('oi.applied_offer_id')
                ->when($from, fn ($query) => $query->whereDate('o.order_date', '>=', $from))
                ->when($to, fn ($query) => $query->whereDate('o.order_date', '<=', $to))
                ->when($selectedOfferId, fn ($query) => $query->where('oi.applied_offer_id', $selectedOfferId));
        };

        $paidQuery = $makeBaseQuery()->where('o.is_paid', true);
        $pendingQuery = $makeBaseQuery()->where(function ($query): void {
            $query->where('o.is_paid', false)->orWhereNull('o.is_paid');
        });

        $paidTotals = (clone $paidQuery)->selectRaw('
            COUNT(DISTINCT o.order_id) AS order_count,
            COALESCE(SUM(oi.quantity), 0) AS unit_count,
            COALESCE(SUM(COALESCE(oi.applied_offer_regular_price, oi.price) * oi.quantity), 0) AS gross_sales,
            COALESCE(SUM(oi.applied_offer_discount_amount), 0) AS discount_given,
            COALESCE(SUM(oi.price * oi.quantity), 0) AS net_sales
        ')->first();

        $pendingTotals = (clone $pendingQuery)->selectRaw('
            COUNT(DISTINCT o.order_id) AS order_count,
            COALESCE(SUM(oi.quantity), 0) AS unit_count
        ')->first();

        $paidByOffer = (clone $paidQuery)
            ->selectRaw('
                oi.applied_offer_id,
                MAX(oi.applied_offer_product_name) AS product_name,
                MAX(oi.applied_offer_discount_percent) AS discount_percent,
                COUNT(DISTINCT o.order_id) AS order_count,
                COALESCE(SUM(oi.quantity), 0) AS unit_count,
                COALESCE(SUM(COALESCE(oi.applied_offer_regular_price, oi.price) * oi.quantity), 0) AS gross_sales,
                COALESCE(SUM(oi.applied_offer_discount_amount), 0) AS discount_given,
                COALESCE(SUM(oi.price * oi.quantity), 0) AS net_sales
            ')
            ->groupBy('oi.applied_offer_id')
            ->get()
            ->keyBy('applied_offer_id');

        $pendingByOffer = (clone $pendingQuery)
            ->selectRaw('oi.applied_offer_id, COUNT(DISTINCT o.order_id) AS order_count, COALESCE(SUM(oi.quantity), 0) AS unit_count')
            ->groupBy('oi.applied_offer_id')
            ->get()
            ->keyBy('applied_offer_id');

        // Keep channel attribution visible while using the same immutable order-item snapshots.
        $paidByOfferChannel = (clone $paidQuery)
            ->selectRaw('oi.applied_offer_id, LOWER(o.order_source) AS source_name, COUNT(DISTINCT o.order_id) AS order_count, COALESCE(SUM(oi.quantity), 0) AS unit_count')
            ->groupBy('oi.applied_offer_id', 'source_name')
            ->get()
            ->groupBy('applied_offer_id');

        $pendingByOfferChannel = (clone $pendingQuery)
            ->selectRaw('oi.applied_offer_id, LOWER(o.order_source) AS source_name, COUNT(DISTINCT o.order_id) AS order_count, COALESCE(SUM(oi.quantity), 0) AS unit_count')
            ->groupBy('oi.applied_offer_id', 'source_name')
            ->get()
            ->groupBy('applied_offer_id');

        $paidByChannel = (clone $paidQuery)
            ->selectRaw('LOWER(o.order_source) AS source_name, COUNT(DISTINCT o.order_id) AS order_count, COALESCE(SUM(oi.quantity), 0) AS unit_count, COALESCE(SUM(COALESCE(oi.applied_offer_regular_price, oi.price) * oi.quantity), 0) AS gross_sales, COALESCE(SUM(oi.applied_offer_discount_amount), 0) AS discount_given, COALESCE(SUM(oi.price * oi.quantity), 0) AS net_sales')
            ->groupBy('source_name')
            ->get()
            ->keyBy('source_name');

        $pendingByChannel = (clone $pendingQuery)
            ->selectRaw('LOWER(o.order_source) AS source_name, COUNT(DISTINCT o.order_id) AS order_count, COALESCE(SUM(oi.quantity), 0) AS unit_count')
            ->groupBy('source_name')
            ->get()
            ->keyBy('source_name');

        $channelPerformance = collect(['website' => 'Website', 'pos' => 'POS'])->map(function (string $label, string $source) use ($paidByChannel, $pendingByChannel) {
            $paid = $paidByChannel->get($source);
            $pending = $pendingByChannel->get($source);
            return [
                'source' => $source,
                'label' => $label,
                'order_count' => (int) ($paid->order_count ?? 0),
                'unit_count' => (int) ($paid->unit_count ?? 0),
                'gross_sales' => (float) ($paid->gross_sales ?? 0),
                'discount_given' => (float) ($paid->discount_given ?? 0),
                'net_sales' => (float) ($paid->net_sales ?? 0),
                'pending_order_count' => (int) ($pending->order_count ?? 0),
            ];
        })->values();

        // The channel filter is applied to the source queries above. Keep the
        // breakdown compact and consistent with the selected report scope.
        if ($selectedChannel !== 'all') {
            $channelPerformance = $channelPerformance->where('source', $selectedChannel)->values();
        }

        $offers = Offer::with(['product', 'product.category'])->orderByDesc('offer_id')->get();
        $offerPerformance = $offers->map(function (Offer $offer) use ($paidByOffer, $pendingByOffer, $paidByOfferChannel, $pendingByOfferChannel) {
            $paid = $paidByOffer->get($offer->offer_id);
            $pending = $pendingByOffer->get($offer->offer_id);
            $paidChannels = $paidByOfferChannel->get($offer->offer_id, collect())->keyBy('source_name');
            $pendingChannels = $pendingByOfferChannel->get($offer->offer_id, collect())->keyBy('source_name');
            $websitePaid = $paidChannels->get('website');
            $posPaid = $paidChannels->get('pos');
            $websitePending = $pendingChannels->get('website');
            $posPending = $pendingChannels->get('pos');

            $offer->performance = [
                'product_name' => $paid->product_name ?? $offer->product?->product_name ?? 'Product removed',
                'order_count' => (int) ($paid->order_count ?? 0),
                'unit_count' => (int) ($paid->unit_count ?? 0),
                'gross_sales' => (float) ($paid->gross_sales ?? 0),
                'discount_given' => (float) ($paid->discount_given ?? 0),
                'net_sales' => (float) ($paid->net_sales ?? 0),
                'pending_order_count' => (int) ($pending->order_count ?? 0),
                'pending_unit_count' => (int) ($pending->unit_count ?? 0),
                'website_order_count' => (int) ($websitePaid->order_count ?? 0),
                'website_unit_count' => (int) ($websitePaid->unit_count ?? 0),
                'pos_order_count' => (int) ($posPaid->order_count ?? 0),
                'pos_unit_count' => (int) ($posPaid->unit_count ?? 0),
                'website_pending_order_count' => (int) ($websitePending->order_count ?? 0),
                'pos_pending_order_count' => (int) ($posPending->order_count ?? 0),
            ];
            return $offer;
        });

        // If an older installation already has attributed rows for an offer
        // whose master record is absent, keep the usage visible as an archived row.
        $knownOfferIds = $offers->pluck('offer_id')->map(fn ($id) => (int) $id)->all();
        foreach ($paidByOffer as $offerId => $paid) {
            if (in_array((int) $offerId, $knownOfferIds, true)) {
                continue;
            }
            $archived = new Offer();
            $archived->offer_id = (int) $offerId;
            $archived->discount = $paid->discount_percent;
            $archived->product = null;
            $archivedPaidChannels = $paidByOfferChannel->get($offerId, collect())->keyBy('source_name');
            $archivedPendingChannels = $pendingByOfferChannel->get($offerId, collect())->keyBy('source_name');
            $archivedWebsitePaid = $archivedPaidChannels->get('website');
            $archivedPosPaid = $archivedPaidChannels->get('pos');
            $archivedWebsitePending = $archivedPendingChannels->get('website');
            $archivedPosPending = $archivedPendingChannels->get('pos');
            $archivedPendingTotals = $pendingByOffer->get($offerId);
            $archived->application_scope = null;
            $archived->performance = [
                'product_name' => $paid->product_name ?: 'Archived offer product',
                'order_count' => (int) $paid->order_count,
                'unit_count' => (int) $paid->unit_count,
                'gross_sales' => (float) $paid->gross_sales,
                'discount_given' => (float) $paid->discount_given,
                'net_sales' => (float) $paid->net_sales,
                'pending_order_count' => (int) ($archivedPendingTotals->order_count ?? 0),
                'pending_unit_count' => (int) ($archivedPendingTotals->unit_count ?? 0),
                'website_order_count' => (int) ($archivedWebsitePaid->order_count ?? 0),
                'website_unit_count' => (int) ($archivedWebsitePaid->unit_count ?? 0),
                'pos_order_count' => (int) ($archivedPosPaid->order_count ?? 0),
                'pos_unit_count' => (int) ($archivedPosPaid->unit_count ?? 0),
                'website_pending_order_count' => (int) ($archivedWebsitePending->order_count ?? 0),
                'pos_pending_order_count' => (int) ($archivedPosPending->order_count ?? 0),
            ];
            $archived->is_archived_performance_row = true;
            $offerPerformance->push($archived);
        }

        $transactions = (clone $paidQuery)
            ->leftJoin('customer as c', 'c.customer_id', '=', 'o.customer_id')
            ->select([
                'o.order_id', 'o.order_date', 'o.order_status', 'o.payment_status', 'o.order_source',
                'c.name as customer_name',
                'oi.order_item_id', 'oi.applied_offer_id', 'oi.applied_offer_product_name',
                'oi.quantity', 'oi.price', 'oi.applied_offer_regular_price',
                'oi.applied_offer_discount_percent', 'oi.applied_offer_discount_amount',
            ])
            ->orderByDesc('o.order_date')
            ->orderByDesc('oi.order_item_id')
            ->paginate(20, ['*'], 'performance_page')
            ->withQueryString();

        $products = Product::orderBy('product_name')->get();
        $categories = \App\Models\Category::orderBy('category_name')->get();
        // Render analytics in its own Blade view. Keeping this separate from
        // the Offers card view prevents the card loop from running on the
        // performance route, regardless of stale view variables or caches.
        return view('admin.offer-performance', compact(
            'offers', 'offerPerformance', 'paidTotals', 'pendingTotals',
            'transactions', 'from', 'to', 'selectedOfferId', 'selectedChannel', 'dateFilter', 'channelPerformance'
        ));
    }

    public function create()
    {
        $products = Product::query()
            ->where('status', 'Active')
            ->orderBy('product_name')
            ->get();

        return view('admin.offer.Add', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedOffer($request);
        Offer::create($validated);

        $destination = $validated['application_scope'] === 'both' ? 'website shop and POS' : 'website shop';
        return redirect()->route('offer.list')
            ->with('success', 'Offer created. It will apply to the '.$destination.' during its scheduled dates.');
    }

    public function edit($id)
    {
        $offer = Offer::findOrFail($id);
        $products = Product::query()->orderBy('product_name')->get();

        return view('admin.offer.Edit', compact('offer', 'products'));
    }

    public function update(Request $request, $id)
    {
        $offer = Offer::findOrFail($id);
        $validated = $this->validatedOffer($request, $offer->offer_id);

        $hasRecordedSales = DB::table('order_items')->where('applied_offer_id', $offer->offer_id)->exists();
        if ($hasRecordedSales && (int) $validated['product_id'] !== (int) $offer->product_id) {
            throw ValidationException::withMessages([
                'product_id' => 'This offer already has sales-channel order history. Its product cannot be changed because that would make the historical performance report misleading. Create a new offer for a different product.',
            ]);
        }

        $offer->update($validated);

        $destination = $validated['application_scope'] === 'both' ? 'website and POS' : 'website only';
        return redirect()->route('offer.list')
            ->with('success', 'Offer updated successfully. It now applies to '.$destination.' during its scheduled dates.');
    }

    public function destroy($id)
    {
        $offer = Offer::findOrFail($id);
        $hasRecordedSales = DB::table('order_items')->where('applied_offer_id', $offer->offer_id)->exists();
        if ($hasRecordedSales) {
            return redirect()->route('offer.list')->with('error', 'This offer has recorded sales-channel orders and cannot be deleted. Set its end date in the past to stop the promotion while keeping its performance history.');
        }

        $offer->delete();

        return redirect()->route('offer.list')->with('success', 'Offer deleted successfully.');
    }

    /**
     * Validate the schedule and calculate the sale price on the server.
     * The browser preview is only a convenience; it is never trusted for pricing.
     */
    private function validatedOffer(Request $request, ?int $ignoreOfferId = null): array
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:product,product_id'],
            'discount' => ['required', 'numeric', 'gt:0', 'lt:100'],
            'application_scope' => ['required', 'in:website,both'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        if ((float) $product->price <= 0) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected product must have a price greater than zero before an offer can be created.',
            ]);
        }

        $discount = (float) $validated['discount'];
        $newPrice = round((float) $product->price * (1 - ($discount / 100)), 2);
        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->endOfDay();

        // Avoid two overlapping offers for the same product: checkout must have one clear price.
        $overlap = Offer::query()
            ->where('product_id', $product->product_id)
            ->where('start_date', '<=', $end->format('Y-m-d H:i:s'))
            ->where('end_date', '>=', $start->format('Y-m-d H:i:s'))
            ->when($ignoreOfferId, fn ($query) => $query->where('offer_id', '<>', $ignoreOfferId))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'product_id' => 'This product already has an offer that overlaps those dates. Edit that offer or choose a different date range.',
            ]);
        }

        return [
            'product_id' => $product->product_id,
            'discount' => round($discount, 2),
            'new_price' => $newPrice,
            'application_scope' => $validated['application_scope'],
            // Keep the whole final day eligible. A DATE input saved directly into DATETIME
            // would otherwise expire at 00:00 at the start of the selected end date.
            'start_date' => $start->format('Y-m-d H:i:s'),
            'end_date' => $end->format('Y-m-d H:i:s'),
        ];
    }
}
