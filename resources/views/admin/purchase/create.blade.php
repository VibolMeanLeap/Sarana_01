@extends('layout.admin')
@section('page_title', 'Record purchase')
@section('topbar_title', 'Record purchase')
@section('content')

<style>
.cc-p-form{--g:#176b4b;--gd:#104d38;background:linear-gradient(180deg,#edf5ef 0,#f5f8f5 100%);border-radius:22px;padding:clamp(16px,2.2vw,28px);min-height:calc(100vh - 140px)}.cc-p-form-wrap{max-width:1120px;margin:0 auto}.cc-p-form-head{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}.cc-p-form-head h1{font-size:28px;font-weight:800;letter-spacing:-.04em;color:#1d3529;margin:4px 0}.cc-p-form-head p{font-size:13px;color:#748178;margin:0}.cc-p-form-card{background:#fff;border:1px solid #dfeae2;border-radius:18px;overflow:hidden;box-shadow:0 12px 32px #204b3010}.cc-p-form-card-head{padding:19px 23px;background:linear-gradient(100deg,#e6f2e9,#f7fbf7);border-bottom:1px solid #dce9df;display:flex;align-items:center;gap:13px}.cc-p-form-icon{width:44px;height:44px;display:grid;place-items:center;border-radius:14px;background:#cfe8d5;color:#176b4b;font-size:20px}.cc-p-form-card-head h2{font-size:16px;font-weight:800;color:#214b35;margin:0}.cc-p-form-card-head p{font-size:12px;color:#6d8575;margin:3px 0 0}.cc-p-form .form-label{font-size:12px;font-weight:800;color:#496553;margin-bottom:7px}.cc-p-form .form-control,.cc-p-form .form-select,.cc-p-form .input-group-text{border-color:#d7e4da;border-radius:10px;min-height:44px;font-size:13px;box-shadow:none}.cc-p-form .form-control:focus,.cc-p-form .form-select:focus{border-color:#64a77b;box-shadow:0 0 0 3px #176b4b18}.cc-p-form .input-group .input-group-text{background:#f1f7f2;color:#53705e;font-weight:800}.cc-p-form-body{padding:24px}.cc-p-form-footer{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap;padding:16px 24px;background:#f2f8f3;border-top:1px solid #e0ece3}.cc-p-save{border:0;border-radius:11px;padding:10px 18px;background:#176b4b;color:#fff;font-weight:800}.cc-p-save:hover{background:#104d38}.cc-p-cancel{border:1px solid #d5e2d8;border-radius:11px;padding:10px 18px;background:#fff;color:#476450;text-decoration:none;font-weight:700}.cc-p-aside{background:linear-gradient(150deg,#e5f2e8,#f7faf7);border:1px solid #d4e7d8;border-radius:17px;padding:22px;height:100%}.cc-p-aside-icon{width:44px;height:44px;display:grid;place-items:center;border-radius:14px;background:#cfe8d5;color:#176b4b;font-size:20px;margin-bottom:13px}.cc-p-aside h2{font-size:16px;font-weight:800;color:#214b35}.cc-p-aside p,.cc-p-aside li{font-size:12px;color:#62776a}.cc-p-aside ul{padding-left:18px}.cc-p-total-preview{margin-top:16px;padding:15px;border:1px dashed #a7cbb0;border-radius:13px;background:#f6fbf7}.cc-p-total-preview span{font-size:11px;font-weight:800;letter-spacing:.06em;color:#698373}.cc-p-total-preview strong{display:block;font-size:27px;color:#176b4b;letter-spacing:-.04em}.cc-p-alert{border-radius:12px;padding:12px 15px;border:1px solid #f0cccc;background:#fff3f3;color:#a53c3c;margin-bottom:14px;font-size:13px}.cc-p-form .invalid-feedback{font-size:11px}.cc-p-form .form-control.is-invalid,.cc-p-form .form-select.is-invalid{border-color:#dc6b6b}
</style>

<div class="cc-p-form"><div class="cc-p-form-wrap">
    <div class="cc-p-form-head"><div><div class="small text-success fw-bold text-uppercase" style="letter-spacing:.14em">Inventory operations</div><h1>Record a purchase</h1><p>Add received stock and link its cost to your expense records.</p></div><a href="{{ route('purchase.index') }}" class="cc-p-cancel"><i class="bi bi-arrow-left me-1"></i> Back to purchases</a></div>
    @if($errors->any())<div class="cc-p-alert"><strong>Please correct the highlighted information.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(session('error'))<div class="cc-p-alert">{{ session('error') }}</div>@endif
    <div class="row g-3"><div class="col-12 col-xl-8"><section class="cc-p-form-card"><div class="cc-p-form-card-head"><span class="cc-p-form-icon"><i class="bi bi-box-seam"></i></span><div><h2>Purchase details</h2><p>Fields marked with * are required.</p></div></div>
        <form action="{{ route('purchase.store') }}" method="POST" enctype="multipart/form-data">@csrf
            <div class="cc-p-form-body"><div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <label for="supplier_id" class="form-label mb-0">SUPPLIER <span class="text-danger">*</span></label>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#quickAddPurchaseSupplierModal">
                            <i class="bi bi-plus-circle me-1"></i> Quick add
                        </button>
                    </div>
                    <select id="supplier_id" name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                        <option value="">Choose a supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->supplier_id }}" @selected((string)old('supplier_id')===(string)$supplier->supplier_id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                    @error('supplier_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6"><label for="product_id" class="form-label">PRODUCT <span class="text-danger">*</span></label><select id="product_id" name="product_id" class="form-select @error('product_id') is-invalid @enderror" required><option value="">Choose a stock product</option>@foreach($products as $product)<option value="{{ $product->product_id }}" @selected((string)old('product_id')===(string)$product->product_id)>{{ $product->product_name }}</option>@endforeach</select>@error('product_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6"><label for="quantity" class="form-label">QUANTITY RECEIVED <span class="text-danger">*</span></label><div class="input-group"><input id="quantity" type="number" name="quantity" min="1" max="1000000" step="1" inputmode="numeric" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" placeholder="e.g. 24" required><span class="input-group-text">units</span></div>@error('quantity')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6"><label for="cost_price" class="form-label">UNIT COST PRICE <span class="text-danger">*</span></label><div class="input-group"><span class="input-group-text">$</span><input id="cost_price" type="number" name="cost_price" min="0" step="0.01" inputmode="decimal" class="form-control @error('cost_price') is-invalid @enderror" value="{{ old('cost_price') }}" placeholder="0.00" required></div>@error('cost_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6"><label for="purchase_date" class="form-label">PURCHASE DATE <span class="text-danger">*</span></label><input id="purchase_date" type="date" name="purchase_date" class="form-control @error('purchase_date') is-invalid @enderror" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required>@error('purchase_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-12">
                    <label for="receipt" class="form-label">PURCHASE RECEIPT <span class="text-muted fw-normal">(Optional)</span></label>
                    <input id="receipt" type="file" name="receipt" data-optional accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" class="form-control @error('receipt') is-invalid @enderror">
                    <div class="form-text">You can save the purchase without attaching a receipt. Attach a supplier invoice or receipt when available (PDF or image, up to 5 MB).</div>
                    @error('receipt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div><div class="cc-p-total-preview"><span>ESTIMATED PURCHASE TOTAL</span><strong id="purchaseTotalPreview">$0.00</strong><div class="small text-muted">Quantity × unit cost. This amount is linked to the purchase expense after saving.</div></div></div>
            <div class="cc-p-form-footer"><a href="{{ route('purchase.index') }}" class="cc-p-cancel">Cancel</a><button type="submit" class="cc-p-save"><i class="bi bi-check2-circle me-1"></i> Save purchase</button></div>
        </form>
    </section></div><div class="col-12 col-xl-4"><aside class="cc-p-aside"><span class="cc-p-aside-icon"><i class="bi bi-shield-check"></i></span><h2>What happens after saving?</h2><p>SK Coffee updates linked records together in a database transaction.</p><ul><li><strong>Stock increases</strong> by the received quantity.</li><li><strong>Stock history</strong> gets an IN movement linked to this purchase.</li><li><strong>Expense records</strong> receive the matching purchase cost.</li></ul><div class="small text-success fw-semibold mt-3"><i class="bi bi-lock-fill me-1"></i> Purchase, stock and expense updates are kept in sync.</div></aside></div></div>
</div></div>
<script>
document.addEventListener('DOMContentLoaded',()=>{const q=document.getElementById('quantity'),c=document.getElementById('cost_price'),o=document.getElementById('purchaseTotalPreview');const update=()=>{const n=Math.max(0,Number(q.value)||0),v=Math.max(0,Number(c.value)||0);o.textContent=new Intl.NumberFormat('en-US',{style:'currency',currency:'USD'}).format(n*v)};q.addEventListener('input',update);c.addEventListener('input',update);update();});
</script>
@include('admin.purchase.partials.quick-add-supplier-modal')
@endsection
