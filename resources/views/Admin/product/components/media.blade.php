@php
    $media = $media ?? [];
    $deleteUrl = $deleteUrl ?? null;
    $mediaItems = collect($media)
        ->map(
            fn($m) => [
                'id' => (string) data_get($m, 'id'),
                'name' => data_get($m, 'name') ?? (data_get($m, 'original_name') ?? basename((string) data_get($m, 'path'))),
                'url' => asset('storage/' . data_get($m, 'path')),
                'type' => data_get($m, 'type', 'image'),
            ],
        )
        ->values();
@endphp

<div class="offcanvas offcanvas-end" tabindex="-1" id="mediaLibraryModal" aria-labelledby="mediaLibraryModalLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="mediaLibraryModalLabel">Media</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body">
        <div class="card p-4 mb-3">
            <p class="fs-6 fw-semibold">Upload</p>
            <div class="mm-dropzone" id="mediaLibDropzone">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <div class="mm-drop-title">Drag and drop images here</div>
                <div class="mm-drop-sub">or click to browse from your computer</div>
            </div>
            <input type="file" id="mediaLibFileInput" accept="image/*" multiple>
        </div>

        <div class="card p-4 mb-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <p class="fs-6 fw-semibold mb-0">Library</p>
                <label class="ml-select-all d-flex align-items-center gap-2 mb-0" for="mediaSelectAll">
                    <input type="checkbox" class="form-check-input check-black m-0" id="mediaSelectAll">
                    <span>Select all</span>
                </label>
            </div>
            <div class="ml-grid" id="mediaLibGrid"></div>
        </div>
    </div>

    <div class="offcanvas-footer">
        <span class="me-auto small text-muted align-self-center" id="mediaSelectedCount">0 selected</span>
        <button type="button" class="btn btn-outline-danger" id="mediaDeleteSelectedBtn" disabled>
            Delete selected
        </button>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Close</button>
    </div>
</div>

<div class="alert-overlay" id="lightboxOverlay">
    <div class="alert-popup lightbox-popup">
        <button type="button" class="alert-btn-close" id="lightboxClose" aria-label="Close">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <img src="" alt="" id="lightboxImage">
    </div>
</div>

@push('js')
    <script>
        $(function() {
            'use strict';

            const CONFIG = {
                uploadUrl: @json(route('admin.products.add.media')),
                deleteUrl: @json($deleteUrl),
                csrf: @json(csrf_token()),
            };

            const items = @json($mediaItems);
            const selected = new Set();

            const $doc = $(document);
            const $grid = $('#mediaLibGrid');
            const $selectAll = $('#mediaSelectAll');
            const $count = $('#mediaSelectedCount');
            const $deleteSelected = $('#mediaDeleteSelectedBtn');

            const getProductId = () => $('#productIdInput').val() || null;

            window.MediaLibrary = {
                items: () => items,
                productId: getProductId,
            };

            const findItem = id => items.find(i => i.id === id);
            const imageFiles = list => Array.from(list || []).filter(f => f.type.startsWith('image/'));

            const uploadUrl = () => getProductId() ?
                CONFIG.uploadUrl.replace(/\/+$/, '') + '/' + encodeURIComponent(getProductId()) :
                CONFIG.uploadUrl;

            function removeItem(id) {
                const idx = items.findIndex(i => i.id === id);
                if (idx > -1) items.splice(idx, 1);
                selected.delete(id);
            }

            function syncToolbar() {
                const total = items.length;
                $count.text(selected.size + ' selected');
                $deleteSelected.prop('disabled', !selected.size);
                $selectAll
                    .prop('disabled', !total)
                    .prop('checked', total > 0 && selected.size === total)
                    .prop('indeterminate', selected.size > 0 && selected.size < total);
            }

            function buildItem(item) {
                const isSelected = selected.has(item.id);
                const $thumb = $('<div class="ml-thumb"></div>').append(
                    $('<img loading="lazy">').attr({
                        src: item.url,
                        alt: item.name
                    }),
                    $('<label class="ml-check"></label>')
                    .attr('aria-label', 'Select ' + item.name)
                    .append($('<input type="checkbox">').prop('checked', isSelected), '<span></span>'),
                    $('<div class="ml-actions"></div>').append(
                        $('<button type="button" data-act="edit" title="Rename"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>')
                        .attr('aria-label', 'Rename ' + item.name),
                        $('<button type="button" data-act="delete" title="Delete"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>')
                        .attr('aria-label', 'Delete ' + item.name)
                    )
                );

                return $('<div class="ml-item"></div>')
                    .attr('data-id', item.id)
                    .toggleClass('is-selected', isSelected)
                    .append($thumb, $('<span class="ml-name"></span>').text(item.name).attr('title', item.name));
            }

            function renderGrid() {
                $grid.empty().append(
                    items.length ?
                    items.map(buildItem) :
                    '<div class="ml-empty">No images yet. Upload some above.</div>'
                );
                syncToolbar();
                $doc.trigger('media:changed');
            }

            function destroy(ids) {
                if (!CONFIG.deleteUrl) {
                    ids.forEach(removeItem);
                    renderGrid();
                    return;
                }

                Promise.allSettled(ids.map(id =>
                    Promise.resolve($.ajax({
                        url: CONFIG.deleteUrl.replace('__ID__', encodeURIComponent(id)),
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CONFIG.csrf
                        }
                    })).then(() => id)
                )).then(results => {
                    let failed = 0;
                    results.forEach(r => r.status === 'fulfilled' ? removeItem(r.value) : failed++);
                    renderGrid();
                    if (failed) alert(failed + ' image(s) could not be deleted.');
                });
            }

            function uploadFiles(files) {
                const queue = imageFiles(files);

                const uploadNext = () => {
                    const file = queue.shift();
                    if (!file) return;

                    const fd = new FormData();
                    fd.append('media', file);
                    const pid = getProductId();
                    if (pid) fd.append('product_id', pid);

                    $.ajax({
                        url: uploadUrl(),
                        method: 'POST',
                        data: fd,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': CONFIG.csrf
                        }
                    }).done(res => {
                        if (res.product_id) $('#productIdInput').val(res.product_id);
                        items.unshift({
                            id: String(res.media.id),
                            name: res.media.name || file.name,
                            url: res.media.url,
                            type: res.media.type || 'image'
                        });
                        renderGrid();
                    }).fail(xhr => {
                        console.error(xhr.status, xhr.responseText);
                        alert('Upload failed: ' + file.name);
                    }).always(uploadNext);
                };

                uploadNext();
            }

            const $input = $('#mediaLibFileInput');

            $('#mediaLibDropzone')
                .on('click', () => $input.trigger('click'))
                .on('dragover', function(e) {
                    e.preventDefault();
                    $(this).addClass('drag-over');
                })
                .on('dragleave', function() {
                    $(this).removeClass('drag-over');
                })
                .on('drop', function(e) {
                    e.preventDefault();
                    $(this).removeClass('drag-over');
                    uploadFiles(e.originalEvent.dataTransfer.files);
                });

            $input.on('change', function() {
                uploadFiles(this.files);
                $(this).val('');
            });

            $grid.on('change', '.ml-check input', function() {
                const $item = $(this).closest('.ml-item');
                const id = $item.attr('data-id');
                this.checked ? selected.add(id) : selected.delete(id);
                $item.toggleClass('is-selected', this.checked);
                syncToolbar();
            });

            $selectAll.on('change', function() {
                selected.clear();
                if (this.checked) items.forEach(i => selected.add(i.id));
                renderGrid();
            });

            $grid.on('click', '.ml-item', function(e) {
                const id = $(this).attr('data-id');
                const item = findItem(id);
                if (!item) return;

                const $action = $(e.target).closest('[data-act]');
                if ($action.length) {
                    if ($action.attr('data-act') === 'delete') {
                        destroy([id]);
                    } else {
                        const name = window.prompt('Rename image', item.name);
                        if (!name || !name.trim()) return;
                        item.name = name.trim();
                        renderGrid();
                    }
                    return;
                }

                if ($(e.target).closest('.ml-check').length || !$(e.target).closest('.ml-thumb').length) return;
                $('#lightboxImage').attr('src', item.url);
                $('#lightboxOverlay').addClass('open');
            });

            $deleteSelected.on('click', function() {
                const n = selected.size;
                if (!n || !window.confirm('Delete ' + n + ' selected image' + (n > 1 ? 's' : '') + '?')) return;
                destroy(Array.from(selected));
            });

            $('#lightboxClose').on('click', function() {
                $('#lightboxOverlay').removeClass('open');
                $('#lightboxImage').attr('src', '');
            });

            $('#lightboxOverlay').on('click', function(e) {
                if (e.target === this) $('#lightboxClose').trigger('click');
            });

            renderGrid();
        });
    </script>
@endpush