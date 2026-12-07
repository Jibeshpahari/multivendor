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

@push('css')
    <style>
        /* ── Upload progress line (sits directly under the image card) ── */
        .ml-item.is-uploading .ml-thumb {
            pointer-events: none;
        }

        .ml-item.is-uploading .ml-thumb img {
            opacity: .55;
            filter: saturate(.75);
            transition: opacity .3s ease, filter .3s ease;
        }

        .ml-bar {
            height: 3px;
            margin-top: 8px;
            border-radius: 99px;
            background: #e4e6f0;
            overflow: hidden;
        }

        .ml-bar i {
            display: block;
            height: 100%;
            width: 0;
            border-radius: 99px;
            background: var(--accent-dark, #0a4a6e);
            box-shadow: 0 0 8px rgba(194, 238, 255, .9);
            transition: width .25s cubic-bezier(.4, 0, .2, 1), background .25s ease;
        }

        .ml-item[data-state="uploading"] .ml-bar i {
            min-width: 6%;
        }

        .ml-item[data-state="done"] .ml-bar i {
            background: #16a34a;
            box-shadow: 0 0 8px rgba(22, 163, 74, .35);
        }

        .ml-item[data-state="error"] .ml-bar i {
            width: 100% !important;
            background: #dc2626;
            box-shadow: none;
        }

        .ml-status {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            line-height: 1.3;
            color: #8c8fa5;
            white-space: nowrap;
        }

        .ml-item[data-state="error"] .ml-status {
            color: #dc2626;
        }

        .ml-status a {
            color: var(--accent-dark, #0a4a6e);
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 2px;
            cursor: pointer;
        }

        .ml-status a:hover {
            color: #0f1117;
        }

        @media (prefers-reduced-motion: reduce) {

            .ml-bar i,
            .ml-item.is-uploading .ml-thumb img {
                transition: none;
            }
        }
    </style>
@endpush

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

            // Upload state: files shown as placeholder cards while they upload
            const pending = [];
            const queue = [];
            let running = false;
            let tidSeq = 0;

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
            const findPending = tid => pending.find(p => p.tid === tid);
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

            /* ── Library cards ── */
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

            /* ── Upload placeholder cards (progress line under the card) ── */
            function statusHtml(p) {
                switch (p.state) {
                    case 'waiting':
                        return 'Waiting…';
                    case 'uploading':
                        return 'Uploading ' + p.progress + '%';
                    case 'done':
                        return 'Uploaded';
                    case 'error':
                        return 'Failed · <a data-pact="retry">Retry</a> · <a data-pact="remove">Remove</a>';
                    default:
                        return '';
                }
            }

            function buildPending(p) {
                const $thumb = $('<div class="ml-thumb"></div>').append(
                    $('<img>').attr({
                        src: p.preview,
                        alt: p.file.name
                    })
                );
                const $bar = $('<div class="ml-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100"></div>')
                    .attr('aria-valuenow', p.progress)
                    .append($('<i></i>').css('width', p.progress + '%'));

                return $('<div class="ml-item is-uploading"></div>')
                    .attr({
                        'data-tid': p.tid,
                        'data-state': p.state
                    })
                    .append(
                        $thumb,
                        $bar,
                        $('<span class="ml-name"></span>').text(p.file.name).attr('title', p.file.name),
                        $('<span class="ml-status"></span>').html(statusHtml(p))
                    );
            }

            // Update one placeholder in place (no full re-render, so the bar animates smoothly)
            function paint(p) {
                const $el = $grid.find('[data-tid="' + p.tid + '"]');
                if (!$el.length) return;
                $el.attr('data-state', p.state);
                $el.find('.ml-bar').attr('aria-valuenow', p.progress)
                    .find('i').css('width', p.progress + '%');
                $el.find('.ml-status').html(statusHtml(p));
            }

            function removePending(p) {
                const idx = pending.indexOf(p);
                if (idx > -1) pending.splice(idx, 1);
                const qIdx = queue.indexOf(p);
                if (qIdx > -1) queue.splice(qIdx, 1);
                if (p.preview) URL.revokeObjectURL(p.preview);
            }

            function renderGrid() {
                $grid.empty();

                if (!items.length && !pending.length) {
                    $grid.append('<div class="ml-empty">No images yet. Upload some above.</div>');
                } else {
                    $grid.append(pending.map(buildPending), items.map(buildItem));
                }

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

            /* ── Upload queue (one at a time, so the first upload can create the product id) ── */
            function processQueue() {
                if (running) return;
                const p = queue.shift();
                if (!p) return;

                running = true;
                p.state = 'uploading';
                p.progress = 0;
                paint(p);

                const fd = new FormData();
                fd.append('media', p.file);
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
                    },
                    xhr: function() {
                        const xhr = $.ajaxSettings.xhr();
                        if (xhr.upload) {
                            xhr.upload.addEventListener('progress', function(e) {
                                if (!e.lengthComputable) return;
                                // hold at 99% until the server confirms
                                p.progress = Math.min(99, Math.round((e.loaded / e.total) * 100));
                                paint(p);
                            });
                        }
                        return xhr;
                    }
                }).done(res => {
                    if (res.product_id) $('#productIdInput').val(res.product_id);

                    p.progress = 100;
                    p.state = 'done';
                    paint(p);

                    const item = {
                        id: String(res.media.id),
                        name: res.media.name || p.file.name,
                        url: res.media.url,
                        type: res.media.type || 'image'
                    };

                    // let the finished line show briefly, then swap in the real card
                    setTimeout(() => {
                        removePending(p);
                        items.unshift(item);
                        renderGrid();
                    }, 350);
                }).fail(xhr => {
                    console.error(xhr.status, xhr.responseText);
                    p.state = 'error';
                    paint(p);
                }).always(() => {
                    running = false;
                    processQueue();
                });
            }

            function uploadFiles(files) {
                const list = imageFiles(files);
                if (!list.length) return;

                list.forEach(file => {
                    const p = {
                        tid: 't' + (++tidSeq),
                        file: file,
                        preview: URL.createObjectURL(file),
                        state: 'waiting',
                        progress: 0
                    };
                    pending.push(p);
                    queue.push(p);
                });

                renderGrid();
                processQueue();
            }

            /* ── Events ── */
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

            // Retry / remove on a failed upload
            $grid.on('click', '[data-pact]', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const p = findPending($(this).closest('.ml-item').attr('data-tid'));
                if (!p) return;

                if ($(this).attr('data-pact') === 'retry') {
                    p.state = 'waiting';
                    p.progress = 0;
                    queue.push(p);
                    paint(p);
                    processQueue();
                } else {
                    removePending(p);
                    renderGrid();
                }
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