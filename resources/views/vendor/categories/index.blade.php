@extends('vendor.layout.app', [
    'title' => 'Product Categories',
    'sub_title' => '',
])

@push('css')
    <style>
        .vendor-category-page {
            --vc-ink: #1c2130;
            --vc-muted: #5c6475;
            --vc-border: #e2e7ef;
            --vc-accent: #00737a;
        }

        .vendor-category-header-button {
            min-height: 44px;
            padding: 10px 16px;
            border: 0;
            border-radius: 4px;
            background: var(--vc-accent);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .vendor-category-header-button:hover,
        .vendor-category-header-button:focus-visible {
            background: #005f65;
            color: #fff;
        }

        .vendor-category-card {
            overflow: hidden;
            padding: 20px;
            border: 0;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(28, 33, 48, .07);
        }

        .vendor-category-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }

        .vendor-category-description {
            margin: 0;
            color: var(--vc-muted);
            font-size: 13px;
        }

        .vendor-category-search {
            width: min(280px, 100%);
        }

        .vendor-category-search .form-control {
            min-height: 44px;
            border-color: #c9d0dc;
            border-radius: 4px;
            font-size: 14px;
        }

        .vendor-category-search .btn {
            border-color: #c9d0dc;
            background: #fff;
            color: var(--vc-muted);
        }

        .vendor-category-table {
            width: 100%;
            min-width: 700px;
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
            color: var(--vc-ink);
            font-size: 13px;
        }

        .vendor-category-table th,
        .vendor-category-table td {
            padding: 13px 14px;
            border: 0;
            border-bottom: 1px solid var(--vc-border);
            text-align: left;
            vertical-align: middle;
        }

        .vendor-category-table thead th {
            background: #f6f7f9;
            color: var(--vc-ink);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .vendor-category-name {
            color: var(--vc-ink);
            font-size: 14px;
        }

        .vendor-category-slug {
            display: block;
            margin-top: 2px;
            color: var(--vc-muted);
            font-size: 13px;
        }

        .vendor-category-modal .modal-header p,
        .vendor-category-modal .form-text,
        .vendor-category-review-note {
            font-size: 13px;
        }

        .vendor-category-source,
        .vendor-category-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
        }

        .vendor-category-source {
            background: #e5effc;
            color: #1d4a8a;
        }

        .vendor-category-source.is-vendor {
            background: #f0e8ff;
            color: #5934a2;
        }

        .vendor-category-status.is-pending {
            background: #fff0cc;
            color: #7a4a00;
        }

        .vendor-category-status.is-approved {
            background: #e0f4e8;
            color: #16703b;
        }

        .vendor-category-status.is-rejected {
            background: #fde7e9;
            color: #b42332;
        }

        .vendor-category-feedback {
            display: block;
            max-width: 250px;
            margin-top: 5px;
            color: var(--vc-muted);
            font-size: 12px;
            line-height: 1.45;
            white-space: normal;
        }

        .vendor-category-action {
            display: inline-block;
            padding: 6px 0;
            border: 0;
            background: transparent;
            color: #0b56b8;
            font-size: 13px;
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .vendor-category-action.is-danger {
            color: #b42332;
        }

        .vendor-category-action + .vendor-category-action {
            margin-left: 12px;
        }

        .vendor-category-inline-form + .vendor-category-action {
            margin-left: 12px;
        }

        .vendor-category-modal .modal-content {
            border: 0;
            border-radius: 8px;
        }

        .vendor-category-modal .form-control,
        .vendor-category-modal .form-select {
            min-height: 44px;
            border-color: #c9d0dc;
            border-radius: 4px;
            font-size: 14px;
        }

        .vendor-category-modal textarea.form-control {
            min-height: 112px;
        }

        .vendor-category-menu-count {
            display: inline-flex;
            min-width: 24px;
            height: 24px;
            align-items: center;
            justify-content: center;
            margin-left: auto;
            padding: 0 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .12);
            color: #f3f5f8;
            font-size: 11px;
            font-weight: 600;
            line-height: 1;
            flex: 0 0 auto;
        }

        .page-header .page-sub:empty {
            display: none;
        }

        .vendor-category-inline-form {
            display: inline;
        }

        @media (max-width: 767.98px) {
            .vendor-category-toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .vendor-category-search {
                width: 100%;
            }

            .vendor-category-header-button {
                padding: 8px 11px;
                font-size: 12px;
            }
        }
    </style>
@endpush

@section('page-actions')
    <button type="button" class="btn vendor-category-header-button"
        data-bs-toggle="modal" data-bs-target="#categoryRequestModal" data-category-new>
        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>
        Request category
    </button>
@endsection

@section('content')
    <div class="vendor-category-page">
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>We couldn’t save this request.</strong> Review the highlighted fields and try again.
        </div>
    @endif

    @php
        $categories = $activeTab === 'approved' ? $approvedCategories : $myRequests;
    @endphp

    <div class="card vendor-category-card">
        <div class="vendor-category-toolbar">
            <p class="vendor-category-description">
                @if ($activeTab === 'approved')
                    Approved and ready to use for your products. Only admin can edit these.
                @else
                    {{ $requestCounts->get('pending', 0) }} pending, {{ $requestCounts->get('approved', 0) }} approved,
                    {{ $requestCounts->get('rejected', 0) }} rejected. You can use a category once admin approves it.
                @endif
            </p>
            <form action="{{ route('vendor.categories.index') }}" method="GET" class="vendor-category-search" role="search">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="input-group">
                    <input type="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}"
                        placeholder="Search categories" aria-label="Search categories">
                    <button class="btn" type="submit" aria-label="Search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table vendor-category-table">
                <thead>
                    <tr>
                        <th scope="col">{{ $activeTab === 'approved' ? 'Category' : 'Requested category' }}</th>
                        <th scope="col">Parent</th>
                        @if ($activeTab === 'approved')
                            <th scope="col">Source</th>
                            <th scope="col">Your products</th>
                        @else
                            <th scope="col">Requested on</th>
                            <th scope="col">Status</th>
                        @endif
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <span class="vendor-category-name">{{ $category->name }}</span>
                                <span class="vendor-category-slug">{{ '/' . $category->slug }}</span>
                            </td>
                            <td>{{ $category->parent?->name ?? '—' }}</td>
                            @if ($activeTab === 'approved')
                                <td>
                                    <span class="vendor-category-source {{ $category->vendor_id ? 'is-vendor' : '' }}">
                                        {{ !$category->vendor_id ? 'Added by admin' : ($category->vendor_id === auth()->id() ? 'Your request' : 'Added by a vendor') }}
                                    </span>
                                </td>
                                <td>{{ number_format($category->products_count) }}</td>
                                <td>
                                    <a class="vendor-category-action"
                                        href="{{ route('vendor.products.index', ['category_id' => $category->id]) }}">
                                        Add product
                                    </a>
                                </td>
                            @else
                                <td>{{ format_date($category->created_at, 'j M Y') }}</td>
                                <td>
                                    <span class="vendor-category-status is-{{ $category->status }}">
                                        {{ $category->status === 'pending' ? 'Pending review' : ucfirst($category->status) }}
                                    </span>
                                    @if ($category->status === 'rejected' && $category->rejection_reason)
                                        <span class="vendor-category-feedback">Admin: {{ $category->rejection_reason }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($category->status === 'approved')
                                        <a class="vendor-category-action"
                                            href="{{ route('vendor.products.index', ['category_id' => $category->id]) }}">
                                            Add product
                                        </a>
                                    @elseif ($category->status === 'rejected')
                                        <button type="button" class="vendor-category-action" data-category-edit
                                            data-name="{{ $category->name }}"
                                            data-category-id="{{ $category->id }}"
                                            data-category-status="{{ $category->status }}"
                                            data-parent-id="{{ $category->parent_id }}"
                                            data-request-reason="{{ $category->request_reason }}"
                                            data-example-products="{{ $category->example_products }}"
                                            data-update-url="{{ route('vendor.categories.update', $category) }}">
                                            Edit and resubmit
                                        </button>
                                    @else
                                        <form method="POST" class="vendor-category-inline-form"
                                            action="{{ route('vendor.categories.destroy', $category) }}"
                                            onsubmit="return confirm('Cancel this category request?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="vendor-category-action is-danger">Cancel request</button>
                                        </form>
                                    @endif
                                    @if ($category->status === 'pending')
                                        <button type="button" class="vendor-category-action" data-category-edit
                                            data-name="{{ $category->name }}"
                                            data-category-id="{{ $category->id }}"
                                            data-category-status="{{ $category->status }}"
                                            data-parent-id="{{ $category->parent_id }}"
                                            data-request-reason="{{ $category->request_reason }}"
                                            data-example-products="{{ $category->example_products }}"
                                            data-update-url="{{ route('vendor.categories.update', $category) }}">
                                            Edit
                                        </button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted vendor-category-empty-cell">
                                <div class="vendor-category-empty-state">
                                    <i class="fa-solid {{ $activeTab === 'approved' ? 'fa-tags' : 'fa-paper-plane' }} vendor-category-empty-state-icon"
                                        aria-hidden="true"></i>
                                    <strong>{{ $activeTab === 'approved' ? 'No approved categories found' : 'No category requests found' }}</strong>
                                    <p>{{ $activeTab === 'approved' ? 'Request a category if you can’t find a suitable match.' : 'Submit a category request for admin review.' }}</p>
                                    <button type="button" class="btn vendor-category-header-button"
                                        data-bs-toggle="modal" data-bs-target="#categoryRequestModal" data-category-new>
                                        Request category
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer py-3">
            @include('vendor.layout.components.pagination', ['items' => $categories])
        </div>
    </div>
    </div>

    <div class="modal fade vendor-category-modal" tabindex="-1" id="categoryRequestModal"
        aria-labelledby="categoryRequestModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="vendor-category-eyebrow">CATEGORY REQUEST</span>
                        <h2 class="modal-title" id="categoryRequestModalLabel">
                            {{ !$editingRequest ? 'Request a category' : ($editingRequest->status === 'rejected' ? 'Resubmit category request' : 'Edit pending request') }}
                        </h2>
                        <p>Share a few details so our team can review your request.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST"
                        action="{{ $editingRequest ? route('vendor.categories.update', $editingRequest) : route('vendor.categories.store', ['tab' => 'requests']) }}"
                        id="categoryRequestForm" data-check-url="{{ route('vendor.categories.check-name') }}"
                        @if ($editingRequest) data-category-id="{{ $editingRequest->id }}" @endif>
                        @csrf
                        <input type="hidden" name="_method" id="categoryRequestMethod"
                            value="{{ $editingRequest ? 'PUT' : 'POST' }}">
                        @if ($editingRequest)
                            <input type="hidden" name="category_request_id" value="{{ $editingRequest->id }}">
                        @endif

                        <div class="mb-4">
                            <label class="form-label" for="categoryRequestName">Category name <span aria-hidden="true">*</span></label>
                            <input type="text" name="name" id="categoryRequestName"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}" maxlength="255" minlength="2" required
                                autocomplete="off" placeholder="e.g. Outdoor Lighting"
                                aria-describedby="categoryNameHelp categoryNameWarning @error('name') categoryNameError @enderror">
                            <div class="form-text" id="categoryNameHelp">Use a specific, customer-friendly name.</div>
                            <div class="vendor-category-name-warning" id="categoryNameWarning" role="status" aria-live="polite" hidden></div>
                            @error('name')
                                <div class="invalid-feedback d-block" id="categoryNameError">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="categoryParent">Parent category <span class="text-muted">(optional)</span></label>
                            <select class="form-select @error('parent_id') is-invalid @enderror" name="parent_id" id="categoryParent"
                                aria-describedby="@error('parent_id') categoryParentError @enderror">
                                <option value="">No parent — create a top-level category</option>
                                @foreach ($parentCategories as $parent)
                                    <option value="{{ $parent->id }}" @selected((string) old('parent_id') === (string) $parent->id)>
                                        {{ $parent->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('parent_id')
                                <div class="invalid-feedback d-block" id="categoryParentError">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Choose an approved top-level category to request a subcategory.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="categoryRequestReason">Why do you need it?</label>
                            <textarea name="request_reason" id="categoryRequestReason" class="form-control @error('request_reason') is-invalid @enderror"
                                rows="3" maxlength="1000" placeholder="What will you sell here?">{{ old('request_reason') }}</textarea>
                            @error('request_reason')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="categoryExampleProducts">Example products</label>
                            <input type="text" name="example_products" id="categoryExampleProducts"
                                class="form-control @error('example_products') is-invalid @enderror"
                                value="{{ old('example_products') }}" maxlength="500"
                                placeholder="e.g. Soy candle, scented jar candle">
                            @error('example_products')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-category-review-note">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            <span>Admin reviews the request. Its status will show under My Requests.</span>
                        </div>

                        <div class="vendor-category-modal-actions">
                            <button type="button" class="btn vendor-category-cancel" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn vendor-category-primary" id="categoryRequestSubmit">
                                {{ !$editingRequest ? 'Send request' : ($editingRequest->status === 'rejected' ? 'Resubmit request' : 'Save changes') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        (() => {
            const form = document.getElementById('categoryRequestForm');
            const nameInput = document.getElementById('categoryRequestName');
            const warning = document.getElementById('categoryNameWarning');
            const methodInput = document.getElementById('categoryRequestMethod');
            const modalElement = document.getElementById('categoryRequestModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
            let checkTimer;
            let checkController;

            const resetForm = () => {
                window.clearTimeout(checkTimer);
                if (checkController) checkController.abort();
                form.reset();
                form.action = @json(route('vendor.categories.store', ['tab' => 'requests']));
                form.dataset.categoryId = '';
                methodInput.value = 'POST';
                nameInput.value = '';
                document.getElementById('categoryParent').value = '';
                document.getElementById('categoryRequestReason').value = '';
                document.getElementById('categoryExampleProducts').value = '';
                document.getElementById('categoryRequestModalLabel').textContent = 'Request a category';
                document.getElementById('categoryRequestSubmit').textContent = 'Send request';
                warning.hidden = true;
                warning.textContent = '';
                const editingId = form.querySelector('[name="category_request_id"]');
                if (editingId) editingId.remove();
            };

            document.querySelectorAll('[data-category-new]').forEach((button) => {
                button.addEventListener('click', resetForm);
            });

            document.querySelectorAll('[data-category-edit]').forEach((button) => {
                button.addEventListener('click', () => {
                    resetForm();
                    form.action = button.dataset.updateUrl;
                    methodInput.value = 'PUT';
                    form.dataset.categoryId = button.dataset.categoryId;
                    const editingId = document.createElement('input');
                    editingId.type = 'hidden';
                    editingId.name = 'category_request_id';
                    editingId.value = button.dataset.categoryId;
                    form.append(editingId);
                    nameInput.value = button.dataset.name;
                    document.getElementById('categoryParent').value = button.dataset.parentId || '';
                    document.getElementById('categoryRequestReason').value = button.dataset.requestReason || '';
                    document.getElementById('categoryExampleProducts').value = button.dataset.exampleProducts || '';
                    const isRejected = button.dataset.categoryStatus === 'rejected';
                    document.getElementById('categoryRequestModalLabel').textContent =
                        isRejected ? 'Resubmit category request' : 'Edit pending request';
                    document.getElementById('categoryRequestSubmit').textContent =
                        isRejected ? 'Resubmit request' : 'Save changes';
                    modal.show();
                    checkName();
                });
            });

            const checkName = () => {
                window.clearTimeout(checkTimer);
                if (checkController) checkController.abort();

                const value = nameInput.value.trim();
                if (value.length < 2) {
                    warning.hidden = true;
                    warning.textContent = '';
                    return;
                }

                checkTimer = window.setTimeout(async () => {
                    checkController = new AbortController();
                    const url = new URL(form.dataset.checkUrl, window.location.origin);
                    url.searchParams.set('name', value);
                    if (methodInput.value === 'PUT' && form.dataset.categoryId) {
                        url.searchParams.set('exclude', form.dataset.categoryId);
                    }

                    try {
                        const response = await fetch(url, {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin',
                            signal: checkController.signal
                        });
                        if (!response.ok) throw new Error('Name availability could not be checked.');
                        const result = await response.json();
                        warning.textContent = result.message;
                        warning.classList.toggle('is-duplicate', !result.available);
                        warning.classList.toggle('is-available', result.available);
                        warning.hidden = false;
                    } catch (error) {
                        if (error.name !== 'AbortError') {
                            warning.textContent = error.message || 'Name availability could not be checked.';
                            warning.classList.remove('is-available');
                            warning.classList.add('is-duplicate');
                            warning.hidden = false;
                        }
                    }
                }, 300);
            };

            nameInput.addEventListener('input', checkName);

            @if ($errors->any())
                modal.show();
            @endif
        })();
    </script>
@endpush
