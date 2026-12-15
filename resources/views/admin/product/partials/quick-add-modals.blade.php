{{-- Quick-add modals shared by the product create and edit forms. --}}
<div class="modal fade" id="quickAddCategoryModal" tabindex="-1" aria-labelledby="quickAddCategoryTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('categories.quick-store') }}" method="POST" data-skip-validation data-quick-add-form data-target-select="category_id">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="quickAddCategoryTitle">Quick add category</h5>
                        <p class="small text-muted mb-0">Create a category and select it in this product form.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none small" role="alert" data-quick-add-error></div>
                    <label for="quick_category_name" class="form-label fw-semibold">Category name</label>
                    <input type="text" name="category_name" id="quick_category_name" class="form-control" minlength="2" maxlength="255" placeholder="e.g. Coffee Beans" required>
                    <small class="text-muted d-block mt-2">The category will be available immediately after saving.</small>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-plus me-1"></i> Add category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="quickAddSupplierModal" tabindex="-1" aria-labelledby="quickAddSupplierTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('suppliers.quick-store') }}" method="POST" data-skip-validation data-quick-add-form data-target-select="supplier_id">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="quickAddSupplierTitle">Quick add supplier</h5>
                        <p class="small text-muted mb-0">Only the supplier name is required. Contact details can be added later.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none small" role="alert" data-quick-add-error></div>
                    <div class="mb-3">
                        <label for="quick_supplier_name" class="form-label fw-semibold">Supplier name</label>
                        <input type="text" name="name" id="quick_supplier_name" class="form-control" minlength="2" maxlength="255" placeholder="e.g. Lotus Beverage Supply" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="quick_supplier_phone" class="form-label fw-semibold">Phone <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" name="phone" id="quick_supplier_phone" class="form-control" data-optional maxlength="50" placeholder="Phone number">
                        </div>
                        <div class="col-sm-6">
                            <label for="quick_supplier_email" class="form-label fw-semibold">Email <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="email" name="email" id="quick_supplier_email" class="form-control" data-optional maxlength="255" placeholder="Email address">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label for="quick_supplier_address" class="form-label fw-semibold">Address <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="address" id="quick_supplier_address" class="form-control" data-optional maxlength="255" placeholder="Supplier address">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-plus me-1"></i> Add supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    document.querySelectorAll('[data-quick-add-form]').forEach((form) => {
        if (form.dataset.quickAddBound === 'true') return;
        form.dataset.quickAddBound = 'true';

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const errorBox = form.querySelector('[data-quick-add-error]');
            const submitButton = form.querySelector('button[type="submit"]');
            const originalButtonHtml = submitButton.innerHTML;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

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
                        'X-CSRF-TOKEN': csrfToken || ''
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
                    const messages = Object.values(payload.errors || {}).flat();
                    throw new Error(messages.join(' ') || payload.message || 'Could not save this record.');
                }

                const select = document.getElementById(form.dataset.targetSelect);
                if (!select) throw new Error('The related product dropdown could not be found.');

                select.add(new Option(payload.name, String(payload.id), true, true));
                select.dispatchEvent(new Event('change', { bubbles: true }));

                const modalElement = form.closest('.modal');
                bootstrap.Modal.getOrCreateInstance(modalElement).hide();
                form.reset();
            } catch (error) {
                errorBox.textContent = error.message || 'Something went wrong. Please try again.';
                errorBox.classList.remove('d-none');
            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = originalButtonHtml;
            }
        });
    });
})();
</script>
