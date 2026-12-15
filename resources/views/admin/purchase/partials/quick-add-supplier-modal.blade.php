{{-- Supplier quick-add modal shared by the purchase create and edit forms. --}}
<div class="modal fade" id="quickAddPurchaseSupplierModal" tabindex="-1" aria-labelledby="quickAddPurchaseSupplierTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('suppliers.quick-store') }}" method="POST" data-purchase-quick-supplier-form>
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="quickAddPurchaseSupplierTitle">Quick add supplier</h5>
                        <p class="small text-muted mb-0">Create a supplier and select it in this purchase immediately.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none small" role="alert" data-purchase-quick-supplier-error></div>
                    <div class="mb-3">
                        <label for="purchase_quick_supplier_name" class="form-label fw-semibold">Supplier name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="purchase_quick_supplier_name" class="form-control" minlength="2" maxlength="255" placeholder="e.g. Lotus Beverage Supply" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="purchase_quick_supplier_phone" class="form-label fw-semibold">Phone <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" name="phone" id="purchase_quick_supplier_phone" class="form-control" data-optional maxlength="50" placeholder="Phone number">
                        </div>
                        <div class="col-sm-6">
                            <label for="purchase_quick_supplier_email" class="form-label fw-semibold">Email <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="email" name="email" id="purchase_quick_supplier_email" class="form-control" data-optional maxlength="255" placeholder="Email address">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label for="purchase_quick_supplier_address" class="form-label fw-semibold">Address <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="address" id="purchase_quick_supplier_address" class="form-control" data-optional maxlength="255" placeholder="Supplier address">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i> Add supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.querySelector('[data-purchase-quick-supplier-form]');
    if (!form || form.dataset.bound === 'true') return;
    form.dataset.bound = 'true';

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const errorBox = form.querySelector('[data-purchase-quick-supplier-error]');
        const submitButton = form.querySelector('button[type="submit"]');
        const originalButtonHtml = submitButton.innerHTML;
        const csrfToken = form.querySelector('input[name="_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || '';

        errorBox.textContent = '';
        errorBox.classList.add('d-none');
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: new FormData(form)
            });

            let payload = {};
            try {
                payload = await response.json();
            } catch (parseError) {
                throw new Error('The server returned an unreadable response. Please try again.');
            }

            if (!response.ok) {
                const validationMessages = Object.values(payload.errors || {}).flat();
                throw new Error(validationMessages.join(' ') || payload.message || 'Could not create the supplier.');
            }

            if (!payload.id || !payload.name) {
                throw new Error('The supplier was saved, but the response did not include its ID and name.');
            }

            const supplierSelect = document.getElementById('supplier_id');
            if (!supplierSelect) throw new Error('The supplier dropdown could not be found.');

            supplierSelect.add(new Option(payload.name, String(payload.id), true, true));
            supplierSelect.dispatchEvent(new Event('change', { bubbles: true }));
            supplierSelect.classList.remove('is-invalid');

            bootstrap.Modal.getOrCreateInstance(form.closest('.modal')).hide();
            form.reset();
        } catch (error) {
            errorBox.textContent = error.message || 'Something went wrong. Please try again.';
            errorBox.classList.remove('d-none');
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = originalButtonHtml;
        }
    });
})();
</script>
