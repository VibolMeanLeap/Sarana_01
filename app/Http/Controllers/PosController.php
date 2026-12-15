<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Costumer;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Offer;
use App\Support\SecurePublicImageUpload;
use App\Models\OrderType;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Settings;
use App\Models\Supplier;
use App\Services\PayWayService;
use App\Services\TelegramOrderNotificationService;
use App\Support\StoreDeliveryFee;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class PosController extends Controller
{
    public function index()
    {
        $categories = Category::query()->orderBy('category_name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $products = Product::query()
            ->leftJoinSub($this->salesByProductQuery(), 'product_sales', function ($join) {
                $join->on('product.product_id', '=', 'product_sales.product_id');
            })
            ->select('product.*')
            ->selectRaw('COALESCE(product_sales.units_sold, 0) AS units_sold')
            ->with('category')
            ->where('product.status', 'Active')
            ->orderBy('product.product_name')
            ->get();
        $products = $this->attachPosOfferPricing($products);
        $customers = Costumer::query()
            ->activeForPos()
            ->orderBy('name')
            ->get();
        $orderTypes = OrderType::query()->orderBy('order_name')->get();
        $paymentMethods = PaymentMethod::query()
            ->whereIn(DB::raw('LOWER(TRIM(payment_name))'), ['cash', 'khqr', 'cash on delivery', 'cash-on-delivery', 'cod'])
            ->orderBy('payment_method_id')
            ->get();
        $deliveryFee = StoreDeliveryFee::current();
        $isAdmin = strtolower((string) auth()->user()?->role?->role_name) === 'admin';
        $maxDiscountPercent = (float) config(
            $isAdmin ? 'pos.admin_max_discount_percent' : 'pos.cashier_max_discount_percent',
            $isAdmin ? 100 : 0
        );
        $maxDiscountPercent = min(100, max(0, $maxDiscountPercent));

        // A successful POS checkout flashes its order ID once. Load the saved
        // order (not browser cart data) so the same receipt modal can render
        // Dine-in, Takeaway and Delivery, including unpaid Cash-on-Delivery slips.
        // Cashiers can only open their own receipt; administrators retain their
        // existing access to POS orders.
        $receiptOrder = null;
        $receiptOrderId = (int) session('pos_receipt_order_id', 0);
        if ($receiptOrderId > 0) {
            $receiptOrderQuery = Order::query()
                ->with(['customer', 'cashier', 'orderType', 'paymentMethod', 'delivery', 'orderItems.product'])
                ->where('order_id', $receiptOrderId)
                ->where('order_source', 'pos')
                ->where(function ($query) {
                    $query->whereNull('order_status')
                        ->orWhere('order_status', '<>', 'cancelled');
                });

            if (strtolower((string) auth()->user()?->role?->role_name) === 'cashier') {
                $receiptOrderQuery->where('cashier_id', auth()->id());
            }

            $receiptOrder = $receiptOrderQuery->first();
        }

        return view('pos.dashboard', compact(
            'categories', 'suppliers', 'products', 'customers', 'orderTypes', 'paymentMethods',
            'deliveryFee', 'isAdmin', 'maxDiscountPercent', 'receiptOrder'
        ));
    }

    /**
     * Aggregate sold quantities from paid orders, excluding cancelled orders.
     * Shared by the initial POS render and the catalogue-only refresh endpoint.
     */
    private function salesByProductQuery()
    {
        return DB::table('order_items')
            ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
            ->where('orders.is_paid', 1)
            ->where(function ($query) {
                $query->whereNull('orders.order_status')
                    ->orWhere('orders.order_status', '<>', 'cancelled');
            })
            ->select('order_items.product_id')
            ->selectRaw('SUM(COALESCE(order_items.quantity, 0)) AS units_sold')
            ->groupBy('order_items.product_id');
    }

    /**
     * Attach currently active Website + POS offer pricing to POS catalogue products.
     * Website-only offers are deliberately excluded from this query.
     */
    private function attachPosOfferPricing($products)
    {
        $productIds = $products->pluck('product_id')->map(fn ($id) => (int) $id)->all();
        if ($productIds === []) {
            return $products;
        }

        $offers = Offer::query()
            ->forPos()
            ->activeNow()
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        return $products->each(function (Product $product) use ($offers): void {
            $offer = $offers->get((int) $product->product_id);
            $regularPrice = round((float) $product->price, 2);
            $offerPrice = $offer ? round((float) $offer->new_price, 2) : null;

            if ($offer && $offerPrice !== null && $offerPrice < $regularPrice) {
                $product->setAttribute('pos_offer_id', (int) $offer->offer_id);
                $product->setAttribute('pos_offer_price', $offerPrice);
                $product->setAttribute('pos_offer_discount', $regularPrice > 0
                    ? round((($regularPrice - $offerPrice) / $regularPrice) * 100, 2)
                    : (float) $offer->discount);
            } else {
                $product->setAttribute('pos_offer_id', null);
                $product->setAttribute('pos_offer_price', null);
                $product->setAttribute('pos_offer_discount', null);
            }
        });
    }

    /**
     * Return the latest active catalogue without reloading the POS page.
     * The browser updates only the product grid and leaves the in-progress cart intact.
     */
    public function refreshCatalog()
    {
        $products = Product::query()
            ->leftJoinSub($this->salesByProductQuery(), 'product_sales', function ($join) {
                $join->on('product.product_id', '=', 'product_sales.product_id');
            })
            ->select('product.*')
            ->selectRaw('COALESCE(product_sales.units_sold, 0) AS units_sold')
            ->with('category')
            ->where('product.status', 'Active')
            ->orderBy('product.product_name')
            ->get();
        $products = $this->attachPosOfferPricing($products)->map(function (Product $product) {
                return [
                    'id' => (int) $product->product_id,
                    'name' => (string) $product->product_name,
                    'category_id' => (string) ($product->category_id ?? 'none'),
                    'category_name' => (string) ($product->category?->category_name ?? 'General'),
                    'price' => (float) $product->price,
                    'offer_id' => $product->pos_offer_id ? (int) $product->pos_offer_id : null,
                    'offer_price' => $product->pos_offer_price !== null ? (float) $product->pos_offer_price : null,
                    'offer_discount' => $product->pos_offer_discount !== null ? (float) $product->pos_offer_discount : null,
                    'qty' => (int) $product->qty,
                    'stock_tracked' => $product->isStockTracked(),
                    'units_sold' => (int) ($product->units_sold ?? 0),
                    'image_url' => $product->image ? asset('images/'.$product->image) : null,
                ];
            });

        return response()->json([
            'success' => true,
            'count' => $products->count(),
            'products' => $products->values(),
        ]);
    }

    /**
     * Create a POS catalogue product using the same product-only policy as the
     * Admin Product tab. Inventory always starts at zero; received quantities are
     * recorded only through Purchases or Inventory Adjustments. Any client-supplied
     * qty field is deliberately ignored. Product images use the existing
     * public/images storage convention.
     */
    public function storeQuickProduct(Request $request)
    {
        abort_unless(strtolower((string) auth()->user()?->role?->role_name) === 'admin', 403, 'Only administrators can add catalogue products.');

        $request->merge([
            'product_name' => trim((string) $request->input('product_name', '')),
        ]);

        $validated = $request->validate([
            'product_name' => 'required|string|max:255|unique:product,product_name',
            'category_id' => 'required|integer|exists:category,category_id',
            'supplier_id' => 'nullable|integer|exists:suppliers,supplier_id',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'cost' => 'required|numeric|min:0|max:99999999.99',
            'product_type' => 'required|in:stock,non-stock',
            'status' => 'required|in:Active,Inactive',
            'description' => 'nullable|string|max:2000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:4096|dimensions:max_width=6000,max_height=6000',
        ]);

        // Never accept opening inventory through the POS quick-create form.
        // The qty field is not validated or read from the request, so a forged
        // qty value cannot be used to inflate stock.
        $imageName = null;

        if ($request->hasFile('image')) {
            $imageName = SecurePublicImageUpload::store($request->file('image'), 'images');
        }

        try {
            $product = DB::transaction(function () use ($validated, $imageName) {
                $product = Product::create([
                    'product_name' => trim($validated['product_name']),
                    'category_id' => (int) $validated['category_id'],
                    'supplier_id' => ! empty($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
                    'price' => round((float) $validated['price'], 2),
                    'cost' => round((float) $validated['cost'], 2),
                    'qty' => 0,
                    'product_type' => $validated['product_type'],
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'],
                    'image' => $imageName,
                ]);


                return $product->load(['category', 'supplier']);
            }, 3);
        } catch (Throwable $exception) {
            SecurePublicImageUpload::delete('images', $imageName);
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => $product->status === 'Active'
                ? 'Product created successfully. Stock starts at zero; record received quantities through Purchases or Inventory Adjustments.'
                : 'Product created successfully as inactive. It will not appear in the POS catalogue until activated. Stock starts at zero.',
            'product' => [
                'id' => (int) $product->product_id,
                'name' => (string) $product->product_name,
                'category_id' => (string) ($product->category_id ?? 'none'),
                'category_name' => (string) ($product->category?->category_name ?? 'General'),
                'price' => (float) $product->price,
                'qty' => (int) $product->qty,
                'stock_tracked' => $product->isStockTracked(),
                'units_sold' => 0,
                'status' => (string) $product->status,
                'image_url' => $product->image ? asset('images/'.$product->image) : null,
            ],
        ], 201);
    }

    /**
     * Create a POS order. Staff can record walk-in, social-page, Telegram,
     * phone and referral orders. Delivery orders require recipient details and
     * an address. Cash-on-delivery is collected when staff mark the delivery
     * completed; KHQR is verified server-to-server by ABA.
     */
    public function checkout(Request $request, PayWayService $payWay)
    {
        $validated = $request->validate([
            'cart' => 'required|string|max:20000',
            'customer_id' => 'nullable|integer|exists:customer,customer_id',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:50',
            'delivery_address' => 'nullable|string|max:255',
            'customer_note' => 'nullable|string|max:500',
            'order_channel' => 'nullable|in:walk_in,facebook,instagram,telegram,phone,referral,other',
            'order_type_id' => 'required|integer|exists:order_type,order_type_id',
            'payment_method_id' => 'required|integer|exists:payment_method,payment_method_id',
            // The old order-wide discount field is accepted only as zero so a stale
            // browser cannot silently apply a ticket-wide discount. Discounts now
            // arrive on individual cart lines as items.*.discount_percent.
            'discount' => 'nullable|numeric|min:0|max:100',
            'discount_reason' => 'nullable|string|max:500',
        ]);

        $orderType = OrderType::query()->findOrFail($validated['order_type_id']);
        $orderTypeName = Str::lower(trim((string) $orderType->order_name));
        $isDelivery = $orderTypeName === 'delivery';

        if ($isDelivery) {
            $hasSelectedCustomer = ! empty($validated['customer_id'] ?? null);
            $request->validate([
                'delivery_address' => 'required|string|max:255',
                'customer_name' => $hasSelectedCustomer ? 'nullable|string|max:255' : 'required|string|max:255',
                'customer_phone' => $hasSelectedCustomer ? 'nullable|string|max:50' : 'required|string|max:50',
            ]);
        }

        $items = json_decode($validated['cart'], true);
        if (! is_array($items) || count($items) < 1 || count($items) > 50) {
            throw ValidationException::withMessages([
                'cart' => 'Your cart is empty or contains too many items. Please rebuild the order.',
            ]);
        }

        $items = Validator::make(['items' => $items], [
            'items' => 'required|array|min:1|max:50',
            'items.*.product_id' => 'required|integer|distinct|exists:product,product_id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.price_override' => 'sometimes|boolean',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:99999999.99',
            'items.*.override_reason' => 'nullable|string|max:500',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ])->validate()['items'];

        $isAdministrator = strtolower((string) auth()->user()?->role?->role_name) === 'admin';
        $maximumDiscount = (float) config(
            $isAdministrator ? 'pos.admin_max_discount_percent' : 'pos.cashier_max_discount_percent',
            $isAdministrator ? 100 : 0
        );
        $maximumDiscount = min(100, max(0, $maximumDiscount));
        $discountReason = trim((string) ($validated['discount_reason'] ?? ''));

        // Ticket-wide discounts are intentionally disabled. Every discount must
        // be attached to a selected product line so it cannot affect other items.
        if ((float) ($validated['discount'] ?? 0) > 0) {
            throw ValidationException::withMessages([
                'discount' => 'Please apply the discount to the specific product line(s), not to the whole order.',
            ]);
        }

        $hasLineDiscount = collect($items)->contains(fn (array $item): bool => (float) ($item['discount_percent'] ?? 0) > 0);
        foreach ($items as $item) {
            $lineDiscountPercent = round((float) ($item['discount_percent'] ?? 0), 2);
            if ($lineDiscountPercent > $maximumDiscount) {
                throw ValidationException::withMessages([
                    'cart' => 'Your staff role is not allowed to apply this discount. Ask an administrator to approve it.',
                ]);
            }
        }

        if ($hasLineDiscount && $discountReason === '') {
            throw ValidationException::withMessages([
                'discount_reason' => 'Enter a reason before applying a discount to any product.',
            ]);
        }

        foreach ($items as $item) {
            if (! empty($item['price_override'])) {
                if (! $isAdministrator) {
                    abort(403, 'Only administrators can override product prices.');
                }
                if (! array_key_exists('unit_price', $item) || $item['unit_price'] === null || $item['unit_price'] === '') {
                    throw ValidationException::withMessages([
                        'cart' => 'An adjusted product price is missing. Please review the cart and try again.',
                    ]);
                }
                if (trim((string) ($item['override_reason'] ?? '')) === '') {
                    throw ValidationException::withMessages([
                        'cart' => 'Enter a reason for every adjusted product price.',
                    ]);
                }
            }
        }

        $paymentMethod = PaymentMethod::query()->findOrFail($validated['payment_method_id']);
        $methodName = Str::lower(trim((string) $paymentMethod->payment_name));
        $isCash = $methodName === 'cash';
        $isKhqr = $methodName === 'khqr';
        $isCashOnDelivery = in_array($methodName, ['cash on delivery', 'cash-on-delivery', 'cod'], true);

        if (! $isCash && ! $isKhqr && ! $isCashOnDelivery) {
            return back()->withInput()->with('error', 'This payment method is not connected yet. Please choose Cash, KHQR, or Cash on Delivery.');
        }

        if ($isCashOnDelivery && ! $isDelivery) {
            return back()->withInput()->with('error', 'Cash on Delivery is available only for home-delivery orders.');
        }

        if ($isKhqr && ! $payWay->isConfigured()) {
            return back()->withInput()->with('error', 'ABA PayWay is not configured. Add your sandbox merchant ID and API key to the local .env file first.');
        }

        $deliveryFee = $isDelivery ? StoreDeliveryFee::current() : 0.0;
        $orderChannel = $validated['order_channel'] ?? 'walk_in';

        try {
            $result = DB::transaction(function () use (
                $validated, $items, $methodName, $isCash, $isKhqr, $isCashOnDelivery,
                $isDelivery, $deliveryFee, $orderChannel, $orderType, $paymentMethod, $payWay,
                $maximumDiscount, $discountReason
            ) {
                $productIds = collect($items)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
                $products = Product::query()
                    ->whereIn('product_id', $productIds)
                    ->where('status', 'Active')
                    ->orderBy('product_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                if ($products->count() !== count($productIds)) {
                    throw ValidationException::withMessages([
                        'cart' => 'One or more products are no longer available. Please refresh the POS screen.',
                    ]);
                }

                // Lock the current POS-eligible promotions and re-evaluate them on the server.
                // The browser never supplies an authoritative offer ID or discounted unit price.
                $activePosOffers = Offer::query()
                    ->forPos()
                    ->activeNow()
                    ->whereIn('product_id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                $subtotal = 0.0;
                $discountAmount = 0.0;
                $salePrices = [];
                $lineDiscounts = [];
                $priceOverrideAudits = [];
                $selectedDiscountLines = [];
                $offerSnapshots = [];
                foreach ($items as $item) {
                    $product = $products->get((int) $item['product_id']);
                    $quantity = (int) $item['quantity'];

                    if (! $product || ($product->isStockTracked() && (int) $product->qty < $quantity)) {
                        throw ValidationException::withMessages([
                            'cart' => 'Not enough stock for '.($product?->product_name ?? 'one of the selected products').'. Please refresh and try again.',
                        ]);
                    }

                    // Resolve the promotion from the database. A price override replaces
                    // the automatic offer for this line and remains administrator-only.
                    $cataloguePrice = round((float) $product->price, 2);
                    $offer = $activePosOffers->get((int) $product->product_id);
                    $candidateOfferPrice = $offer ? round((float) $offer->new_price, 2) : null;
                    $eligibleOffer = $offer && $candidateOfferPrice !== null && $candidateOfferPrice < $cataloguePrice
                        ? $offer
                        : null;
                    $defaultUnitPrice = $eligibleOffer ? $candidateOfferPrice : $cataloguePrice;
                    $hasPriceOverride = ! empty($item['price_override']);
                    $salePrice = $hasPriceOverride
                        ? round((float) $item['unit_price'], 2)
                        : $defaultUnitPrice;
                    $appliedOffer = $hasPriceOverride ? null : $eligibleOffer;

                    if ($hasPriceOverride && abs($salePrice - $defaultUnitPrice) >= 0.005) {
                        $priceOverrideAudits[] = [
                            'product_id' => (int) $product->product_id,
                            'product_name' => (string) $product->product_name,
                            'catalogue_unit_price' => $cataloguePrice,
                            'promotional_unit_price' => $eligibleOffer ? $candidateOfferPrice : null,
                            'charged_unit_price' => round($salePrice, 2),
                            'replaced_offer_id' => $eligibleOffer ? (int) $eligibleOffer->offer_id : null,
                            'quantity' => $quantity,
                            'reason' => trim((string) $item['override_reason']),
                        ];
                    }
                    $salePrices[$product->product_id] = $salePrice;
                    $lineSubtotal = round($salePrice * $quantity, 2);
                    $subtotal += $lineSubtotal;

                    $lineDiscountPercent = round((float) ($item['discount_percent'] ?? 0), 2);
                    if ($lineDiscountPercent > $maximumDiscount) {
                        throw ValidationException::withMessages([
                            'cart' => 'A product discount exceeds the maximum allowed for your staff role.',
                        ]);
                    }
                    if ($appliedOffer && $lineDiscountPercent > 0) {
                        throw ValidationException::withMessages([
                            'cart' => 'This product already has an automatic offer. Remove the offer by using an administrator price override before applying a separate manual discount.',
                        ]);
                    }
                    $lineDiscountAmount = round($lineSubtotal * ($lineDiscountPercent / 100), 2);
                    if ($appliedOffer) {
                        $offerSnapshots[$product->product_id] = [
                            'offer_id' => (int) $appliedOffer->offer_id,
                            'product_name' => (string) $product->product_name,
                            'regular_price' => $cataloguePrice,
                            'offer_price' => $salePrice,
                            'discount_percent' => $cataloguePrice > 0
                                ? round((($cataloguePrice - $salePrice) / $cataloguePrice) * 100, 2)
                                : (float) $appliedOffer->discount,
                            'discount_amount' => round(($cataloguePrice - $salePrice) * $quantity, 2),
                            'quantity' => $quantity,
                        ];
                    }
                    $discountAmount += $lineDiscountAmount;
                    $lineDiscounts[$product->product_id] = [
                        'percent' => $lineDiscountPercent,
                        'amount' => $lineDiscountAmount,
                    ];
                    if ($lineDiscountPercent > 0) {
                        $selectedDiscountLines[] = [
                            'product_id' => (int) $product->product_id,
                            'product_name' => (string) $product->product_name,
                            'quantity' => $quantity,
                            'discount_percent' => $lineDiscountPercent,
                            'discount_amount' => $lineDiscountAmount,
                        ];
                    }
                }

                $customer = null;
                if (! empty($validated['customer_id'])) {
                    $customer = Costumer::query()
                        ->activeForPos()
                        ->where('customer_id', $validated['customer_id'])
                        ->lockForUpdate()
                        ->first();

                    if (! $customer) {
                        throw ValidationException::withMessages([
                            'customer_id' => 'Only active customer accounts can be selected. Please choose an active customer or use Walk-in / no linked customer.',
                        ]);
                    }
                } elseif ($isDelivery) {
                    $customer = Costumer::create([
                        'user_id' => null,
                        'name' => trim((string) $validated['customer_name']),
                        'phone' => trim((string) $validated['customer_phone']),
                    ]);
                }

                if ($isDelivery && (! $customer || blank($customer->name) || blank($customer->phone))) {
                    throw ValidationException::withMessages([
                        'customer_name' => 'Delivery orders require a customer name and phone number.',
                    ]);
                }

                $subtotal = round($subtotal, 2);
                $discountAmount = round($discountAmount, 2);
                $totalAmount = round($subtotal + $deliveryFee, 2);
                // Keep orders.discount as the legacy effective percentage so
                // existing database triggers still calculate final_price correctly.
                // The true customer-facing discount is stored in discount_amount.
                $discount = $totalAmount > 0
                    ? round(($discountAmount / $totalAmount) * 100, 4)
                    : 0.0000;
                $finalPrice = max(0, round($totalAmount - $discountAmount, 2));
                $isPaidAtCreation = $isCash;
                $initialStatus = $isDelivery ? 'pending' : ($isPaidAtCreation ? 'completed' : 'pending');

                $order = Order::create([
                    'customer_id' => $customer?->customer_id,
                    'cashier_id' => auth()->id(),
                    'order_type_id' => $orderType->order_type_id,
                    'total_amount' => $totalAmount,
                    'discount' => $discount,
                    'discount_amount' => $discountAmount,
                    'final_price' => $finalPrice,
                    'exchange_rate' => Settings::query()->value('exchange_rate') ?: 4100,
                    'payment_method_id' => $paymentMethod->payment_method_id,
                    'is_paid' => $isPaidAtCreation,
                    'payment_status' => $isPaidAtCreation ? 'Paid' : 'Unpaid',
                    'order_status' => $initialStatus,
                    'order_source' => 'pos',
                    'order_channel' => $orderChannel,
                    'customer_note' => $validated['customer_note'] ?? null,
                ]);

                foreach ($items as $item) {
                    $product = $products->get((int) $item['product_id']);
                    OrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $product->product_id,
                        'quantity' => (int) $item['quantity'],
                        'price' => $salePrices[$product->product_id] ?? (float) $product->price,
                        'discount_percent' => $lineDiscounts[$product->product_id]['percent'] ?? 0,
                        'discount_amount' => $lineDiscounts[$product->product_id]['amount'] ?? 0,
                        'unit_cost' => (float) $product->cost,
                        'applied_offer_id' => $offerSnapshots[$product->product_id]['offer_id'] ?? null,
                        'applied_offer_product_name' => $offerSnapshots[$product->product_id]['product_name'] ?? null,
                        'applied_offer_regular_price' => $offerSnapshots[$product->product_id]['regular_price'] ?? null,
                        'applied_offer_discount_percent' => $offerSnapshots[$product->product_id]['discount_percent'] ?? null,
                        'applied_offer_discount_amount' => $offerSnapshots[$product->product_id]['discount_amount'] ?? null,
                    ]);
                }

                if ($isDelivery) {
                    Delivery::create([
                        'order_id' => $order->order_id,
                        'address' => trim((string) $validated['delivery_address']),
                        'cost' => $deliveryFee,
                        'status' => 'pending',
                    ]);
                }

                OrderStatusHistory::create([
                    'order_id' => $order->order_id,
                    'event_type' => 'order_created',
                    'from_status' => null,
                    'to_status' => $initialStatus,
                    'actor_type' => 'staff',
                    'actor_id' => auth()->id(),
                    'actor_label' => auth()->user()?->name ?? 'POS Staff',
                    'note' => 'POS order received via '.str_replace('_', ' ', $orderChannel).($isDelivery ? '; home delivery requested.' : '.'),
                    'created_at' => now(),
                ]);

                foreach ($priceOverrideAudits as $overrideAudit) {
                    OrderStatusHistory::create([
                        'order_id' => $order->order_id,
                        'event_type' => 'pos_price_override',
                        'from_status' => null,
                        'to_status' => null,
                        'actor_type' => 'staff',
                        'actor_id' => auth()->id(),
                        'actor_label' => auth()->user()?->name ?? 'POS Staff',
                        'note' => json_encode($overrideAudit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                    ]);
                }

                foreach ($offerSnapshots as $offerSnapshot) {
                    OrderStatusHistory::create([
                        'order_id' => $order->order_id,
                        'event_type' => 'pos_offer_applied',
                        'from_status' => null,
                        'to_status' => null,
                        'actor_type' => 'staff',
                        'actor_id' => auth()->id(),
                        'actor_label' => auth()->user()?->name ?? 'POS Staff',
                        'note' => json_encode($offerSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                    ]);
                }

                if ($discountAmount > 0) {
                    $weightedProductDiscount = $subtotal > 0
                        ? round(($discountAmount / $subtotal) * 100, 2)
                        : 0;
                    OrderStatusHistory::create([
                        'order_id' => $order->order_id,
                        'event_type' => 'pos_discount_applied',
                        'from_status' => null,
                        'to_status' => null,
                        'actor_type' => 'staff',
                        'actor_id' => auth()->id(),
                        'actor_label' => auth()->user()?->name ?? 'POS Staff',
                        'note' => json_encode([
                            'discount_percent' => $weightedProductDiscount,
                            'effective_order_discount_percent' => $discount,
                            'discount_amount' => $discountAmount,
                            'discounted_products' => $selectedDiscountLines,
                            'reason' => $discountReason,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                    ]);
                }

                // Cash on Delivery does not become revenue until the delivery is
                // marked completed (and cash collected) by an authorised admin.
                if (! $isKhqr) {
                    return ['order' => $order->fresh(['customer', 'orderType', 'delivery', 'paymentMethod']), 'payment' => null];
                }

                $customerName = trim((string) ($customer?->name ?: auth()->user()?->name ?: 'POS Customer'));
                $nameParts = preg_split('/\s+/', $customerName, 2) ?: ['POS Customer'];
                $lineItems = $order->orderItems()->with('product')->get()->take(10)->map(fn ($line) => [
                    'name' => (string) ($line->product?->product_name ?? 'Store item'),
                    'quantity' => (int) $line->quantity,
                    'price' => (float) $line->price,
                ])->values()->all();

                $transactionId = 'CC'.now('UTC')->format('ymdHis').Str::upper(Str::random(4));
                $currency = strtoupper((string) config('services.payway.currency', 'USD'));
                $qr = $payWay->generateQr([
                    'tran_id' => $transactionId,
                    'amount' => $finalPrice,
                    'currency' => $currency,
                    'first_name' => function_exists('mb_substr') ? mb_substr((string) ($nameParts[0] ?? 'POS'), 0, 20) : substr((string) ($nameParts[0] ?? 'POS'), 0, 20),
                    'last_name' => function_exists('mb_substr') ? mb_substr((string) ($nameParts[1] ?? ''), 0, 20) : substr((string) ($nameParts[1] ?? ''), 0, 20),
                    'email' => (string) ($customer?->user?->email ?: auth()->user()?->email ?: ''),
                    'phone' => (string) ($customer?->phone ?: auth()->user()?->phone ?: ''),
                    'items' => $lineItems,
                    'callback_url' => config('services.payway.callback_url') ?: route('web.payments.payway.callback'),
                    'return_params' => ['order_id' => $order->order_id, 'source' => 'pos'],
                ]);

                $payment = Payment::create([
                    'order_id' => $order->order_id,
                    'provider' => 'aba_payway',
                    'tran_id' => $transactionId,
                    'amount' => $finalPrice,
                    'currency' => $currency,
                    'status' => 'pending',
                    'qr_string' => $qr['qrString'] ?? null,
                    'qr_image' => $qr['qrImage'] ?? null,
                    'abapay_deeplink' => $qr['abapay_deeplink'] ?? null,
                    'app_store' => $qr['app_store'] ?? null,
                    'play_store' => $qr['play_store'] ?? null,
                    'expires_at' => $qr['_expires_at'] ?? now()->addMinutes((int) config('services.payway.lifetime', 15)),
                    'raw_response' => $qr,
                ]);

                return ['order' => $order->fresh(['customer', 'orderType', 'delivery', 'paymentMethod']), 'payment' => $payment];
            }, 3);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (QueryException $exception) {
            Log::error('POS checkout database error.', [
                'cashier_id' => auth()->id(),
                'message' => $exception->getMessage(),
            ]);

            return back()->withInput()->with('error', 'The order could not be saved. No changes should be committed; refresh the POS screen and try again.');
        } catch (Throwable $exception) {
            Log::error('POS checkout failed.', [
                'cashier_id' => auth()->id(),
                'message' => $exception->getMessage(),
            ]);

            return back()->withInput()->with('error', 'The order or KHQR request failed. Check the server log and your PayWay configuration before retrying.');
        }

        if ($result['payment']) {
            return redirect()->route('pos.payments.show', $result['payment']->id)
                ->with('success', 'Order #'.$result['order']->order_id.' was created. Scan KHQR; it remains unpaid until ABA verifies it.');
        }

        $telegramNotified = null;
        if ($isDelivery && ($isCash || $isCashOnDelivery)) {
            $telegramNotified = app(TelegramOrderNotificationService::class)->notifyPaidWebsiteOrder($result['order']);
        }

        if ($isCashOnDelivery) {
            $confirmation = 'Delivery order #'.$result['order']->order_id.' was saved. Collect payment when the delivery is completed.';
        } elseif ($isDelivery) {
            $confirmation = 'Paid delivery order #'.$result['order']->order_id.' was saved.';
        } else {
            $confirmation = 'Cash sale completed. Receipt / order #'.$result['order']->order_id.' has been saved.';
        }

        if ($isDelivery && $telegramNotified === true) {
            $confirmation .= ' Telegram notification sent to the administrator group.';
        } elseif ($isDelivery && $telegramNotified === false) {
            $confirmation .= ' However, the Telegram notification could not be sent. Check Telegram configuration and Laravel logs.';
        }

        return redirect()->route('pos.dashboard')
            ->with('success', $confirmation)
            ->with('pos_receipt_order_id', (int) $result['order']->order_id);
    }
}
