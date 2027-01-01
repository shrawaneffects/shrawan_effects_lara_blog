/**
 * Summernote Media Library & Image Caption Plugin
 * Shrawan Effects - 2026 CMS Suite
 */

let activeEditorImg = null;
let activePickerItem = null;
let currentPickerType = '';
let currentPickerPage = 1;

function initSummernoteWithMedia(editorSelector, options = {}) {
    const $editor = $(editorSelector);
    if (!$editor.length) return;

    // Define Custom Button: Media Library
    const MediaLibraryButton = function (context) {
        const ui = $.summernote.ui;
        const button = ui.button({
            contents: '<i class="bi bi-collection-play-fill text-primary me-1"></i> <span class="fw-semibold small">Media</span>',
            tooltip: 'Insert Image, Audio, Video, or Document from Media Library',
            click: function () {
                openEditorMediaPicker();
            }
        });
        return button.render();
    };

    // Define Custom Button: Image Caption / Alt SEO
    const ImageCaptionButton = function (context) {
        const ui = $.summernote.ui;
        const button = ui.button({
            contents: '<i class="bi bi-chat-quote-fill text-warning me-1"></i> <span class="fw-semibold small">Caption & Alt</span>',
            tooltip: 'Add or Edit Image Caption & Alt SEO Tags',
            click: function () {
                // If an image is selected, edit it. Otherwise prompt user to select an image.
                const $editable = $editor.next('.note-editor').find('.note-editable');
                let $selectedImg = $editable.find('img:hover, img.active, img.selected');
                if (!$selectedImg.length) {
                    $selectedImg = $editable.find('img').last();
                }
                if ($selectedImg.length) {
                    openImageCaptionModal($selectedImg[0]);
                } else {
                    alert('Please click on an image in the editor first, or insert one from the Media Library.');
                }
            }
        });
        return button.render();
    };

    const hasMediaModal = $('#editorMediaPickerModal').length > 0;

    // Define Custom Button: Keyboard Shortcuts Cheatsheet
    const ShortcutsButton = function () {
        const ui = $.summernote.ui;
        return ui.button({
            contents: '<i class="bi bi-keyboard me-1"></i> <span class="fw-semibold small">Shortcuts</span>',
            tooltip: 'View All Rich Editor Keyboard Shortcuts (Ctrl + /)',
            click: function () {
                showEditorShortcutsModal();
            }
        }).render();
    };

    // Define Custom Button: Quick 3x3 Header Table
    const QuickTableButton = function (context) {
        const ui = $.summernote.ui;
        return ui.button({
            contents: '<i class="bi bi-table me-1"></i> <span class="fw-semibold small">Quick Table</span>',
            tooltip: 'Insert Styled 3x3 Table with Header (Ctrl + Shift + T)',
            click: function () {
                insertStyledTable($editor);
            }
        }).render();
    };

    // Merge Options
    const defaultToolbar = [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['table', ['table', 'quickTableBtn']],
        ['insert', ['link', 'picture', 'video', 'hr']],
        ...(hasMediaModal ? [['mediaSuite', ['mediaLibraryBtn', 'imageCaptionBtn']]] : []),
        ['view', ['fullscreen', 'codeview', 'shortcutsBtn', 'help']]
    ];

    const summernoteConfig = Object.assign({
        height: 400,
        shortcuts: true,
        tabDisable: false,
        tabsize: 4,
        toolbar: defaultToolbar,
        popover: {
            table: [
                ['add', ['addRowDown', 'addRowUp', 'addColLeft', 'addColRight']],
                ['delete', ['deleteRow', 'deleteCol', 'deleteTable']]
            ],
            image: [
                ['image', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'resizeNone']],
                ['float', ['floatLeft', 'floatRight', 'floatNone']],
                ['remove', ['removeMedia']]
            ],
            link: [
                ['link', ['linkDialogShow', 'unlink']]
            ]
        },
        buttons: {
            mediaLibraryBtn: MediaLibraryButton,
            imageCaptionBtn: ImageCaptionButton,
            quickTableBtn: QuickTableButton,
            shortcutsBtn: ShortcutsButton
        },
        callbacks: {
            onInit: function () {
                const $editable = $editor.next('.note-editor').find('.note-editable');
                setupEditorImageClickHandlers($editor);
                normalizeEditorTables($editable);
                bindRichEditorShortcuts($editor, $editable);
            },
            onPaste: function () {
                const $editable = $editor.next('.note-editor').find('.note-editable');
                setTimeout(function () {
                    normalizeEditorTables($editable);
                }, 40);
            },
            onChange: function (contents) {
                if (typeof updateDetectedHeadings === 'function') {
                    updateDetectedHeadings(contents);
                }
            },
            onImageUpload: function (files) {
                uploadSummernoteFiles(files, $editor);
            }
        }
    }, options);

    $editor.summernote(summernoteConfig);
}

function normalizeEditorTables($editable) {
    $editable.find('table').each(function () {
        const tbl = this;
        tbl.classList.add('table', 'table-bordered');
        if (tbl.style && tbl.style.minWidth) {
            tbl.style.minWidth = '100%';
        }
        tbl.querySelectorAll('col').forEach(function (col) {
            if (col.style && col.style.minWidth) {
                col.style.minWidth = '';
            }
        });
        if (!tbl.tHead && tbl.tBodies.length > 0 && tbl.tBodies[0].rows.length > 0) {
            const firstRow = tbl.tBodies[0].rows[0];
            const cells = Array.from(firstRow.cells || []);
            if (cells.length > 0 && cells.every(function (c) { return c.tagName === 'TH'; })) {
                const thead = tbl.createTHead();
                thead.appendChild(firstRow);
            }
        }
    });
}

function insertStyledTable($editor) {
    const html = '<table class="table table-bordered"><thead><tr><th>Column 1</th><th>Column 2</th><th>Column 3</th></tr></thead><tbody><tr><td>Data 1</td><td>Data 2</td><td>Data 3</td></tr><tr><td>Data 4</td><td>Data 5</td><td>Data 6</td></tr></tbody></table><p><br></p>';
    $editor.summernote('pasteHTML', html);
    const $editable = $editor.next('.note-editor').find('.note-editable');
    normalizeEditorTables($editable);
}

function focusTableCell(cell) {
    if (!cell) return;
    cell.focus();
    const sel = window.getSelection();
    if (!sel) return;
    const range = document.createRange();
    range.selectNodeContents(cell);
    range.collapse(false);
    sel.removeAllRanges();
    sel.addRange(range);
}

function bindRichEditorShortcuts($editor, $editable) {
    $editable.off('keydown.richShortcuts').on('keydown.richShortcuts', function (e) {
        const mod = e.ctrlKey || e.metaKey;
        const code = e.code || '';
        const key = (e.key || '').toLowerCase();

        // Tab / Shift+Tab navigation inside table cells
        if (e.key === 'Tab') {
            const sel = window.getSelection();
            const anchorNode = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
            const currentCell = anchorNode ? anchorNode.closest('td, th') : null;
            if (currentCell) {
                const table = currentCell.closest('table');
                if (table) {
                    e.preventDefault();
                    e.stopPropagation();
                    const cells = Array.from(table.querySelectorAll('th, td'));
                    const idx = cells.indexOf(currentCell);
                    if (e.shiftKey) {
                        if (idx > 0) focusTableCell(cells[idx - 1]);
                    } else {
                        if (idx >= 0 && idx + 1 < cells.length) {
                            focusTableCell(cells[idx + 1]);
                        } else if (currentCell.closest('tbody')) {
                            const currentRow = currentCell.closest('tr');
                            const newRow = document.createElement('tr');
                            for (let i = 0; i < currentRow.cells.length; i++) {
                                const td = document.createElement('td');
                                td.innerHTML = '<br>';
                                newRow.appendChild(td);
                            }
                            currentRow.parentNode.appendChild(newRow);
                            focusTableCell(newRow.cells[0]);
                            $editor.trigger('summernote.change');
                        }
                    }
                    return;
                }
            }
        }

        if (!mod) return;

        // Open Shortcuts Modal: Ctrl + /
        if (key === '/' || code === 'Slash') {
            e.preventDefault();
            e.stopPropagation();
            showEditorShortcutsModal();
            return;
        }

        // Save Admin Form: Ctrl + S
        if (key === 's' && !e.shiftKey && !e.altKey) {
            e.preventDefault();
            e.stopPropagation();
            $editor.val($editor.summernote('code'));
            const form = $editor.closest('form')[0];
            if (form) {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
            return;
        }

        // Link Dialog: Ctrl + K
        if (key === 'k' && !e.shiftKey && !e.altKey) {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('linkDialog.show');
            return;
        }

        // Redo: Ctrl + Y or Ctrl + Shift + Z
        if ((key === 'y' && !e.shiftKey) || (key === 'z' && e.shiftKey)) {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('redo');
            return;
        }

        // Undo: Ctrl + Z
        if (key === 'z' && !e.shiftKey) {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('undo');
            return;
        }

        // Strikethrough: Ctrl + Shift + S or Ctrl + Shift + X
        if (e.shiftKey && (key === 's' || key === 'x')) {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('strikethrough');
            return;
        }

        // Headings & Paragraph: Ctrl + Alt + 0..6 OR Ctrl + 0..6
        const digitMatch = code.match(/^(?:Digit|Numpad)([0-6])$/);
        if (digitMatch && (e.altKey || !e.shiftKey)) {
            e.preventDefault();
            e.stopPropagation();
            const level = digitMatch[1];
            if (level === '0') {
                $editor.summernote('formatPara');
            } else {
                $editor.summernote('formatH' + level);
            }
            return;
        }

        // Lists: Ctrl + Shift + 7 (Ordered) & Ctrl + Shift + 8 (Unordered)
        if (e.shiftKey && (code === 'Digit7' || code === 'Numpad7')) {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('insertOrderedList');
            return;
        }
        if (e.shiftKey && (code === 'Digit8' || code === 'Numpad8')) {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('insertUnorderedList');
            return;
        }

        // Blockquote (Ctrl + Shift + Q), Code Block (Ctrl + Shift + C), Quick Table (Ctrl + Shift + T)
        if (e.shiftKey && code === 'KeyQ') {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('formatBlock', 'BLOCKQUOTE');
            return;
        }
        if (e.shiftKey && code === 'KeyC') {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('formatBlock', 'PRE');
            return;
        }
        if (e.shiftKey && code === 'KeyT') {
            e.preventDefault();
            e.stopPropagation();
            insertStyledTable($editor);
            return;
        }

        // Text Alignment: Ctrl + Shift + L / E / R / J
        if (e.shiftKey && code === 'KeyL') { e.preventDefault(); e.stopPropagation(); $editor.summernote('justifyLeft'); return; }
        if (e.shiftKey && code === 'KeyE') { e.preventDefault(); e.stopPropagation(); $editor.summernote('justifyCenter'); return; }
        if (e.shiftKey && code === 'KeyR') { e.preventDefault(); e.stopPropagation(); $editor.summernote('justifyRight'); return; }
        if (e.shiftKey && code === 'KeyJ') { e.preventDefault(); e.stopPropagation(); $editor.summernote('justifyFull'); return; }

        // Clear formatting: Ctrl + \
        if (code === 'Backslash' || key === '\\') {
            e.preventDefault();
            e.stopPropagation();
            $editor.summernote('removeFormat');
        }
    });
}

function showEditorShortcutsModal() {
    let modalEl = document.getElementById('editorKeyboardShortcutsModal');
    if (!modalEl) {
        modalEl = document.createElement('div');
        modalEl.id = 'editorKeyboardShortcutsModal';
        modalEl.className = 'modal fade';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-hidden', 'true');
        const shortcuts = [
            ['Ctrl + B / I / U', 'Bold / Italic / Underline'],
            ['Ctrl + Shift + S / X', 'Strikethrough'],
            ['Ctrl + K', 'Insert or Edit Link'],
            ['Ctrl + \\', 'Clear Text Formatting'],
            ['Ctrl + Z / Ctrl + Y', 'Undo / Redo'],
            ['Ctrl + 1..6 (or Ctrl + Alt + 1..6)', 'Headings H1 to H6'],
            ['Ctrl + 0 (or Ctrl + Alt + 0)', 'Normal Paragraph'],
            ['Ctrl + Shift + 7 / 8', 'Ordered List / Bullet List'],
            ['Ctrl + Shift + L / E / R / J', 'Align Left / Center / Right / Justify'],
            ['Ctrl + ] / [', 'Indent / Outdent'],
            ['Ctrl + Shift + Q / C', 'Blockquote / Code Block'],
            ['Ctrl + Enter', 'Insert Horizontal Divider'],
            ['Ctrl + Shift + T', 'Insert 3x3 Table with Header'],
            ['Tab / Shift + Tab (in Table)', 'Next / Previous Cell (Tab at end adds row)'],
            ['Ctrl + S', 'Save Article / Tool / Page'],
            ['Ctrl + /', 'Open Shortcuts Guide']
        ];
        const rowsHtml = shortcuts.map(function (row) {
            return '<tr><td><kbd>' + row[0] + '</kbd></td><td>' + row[1] + '</td></tr>';
        }).join('');
        modalEl.innerHTML =
            '<div class="modal-dialog modal-dialog-centered modal-lg">' +
              '<div class="modal-content rounded-4 border-0 shadow-lg bg-body">' +
                '<div class="modal-header border-bottom py-3">' +
                  '<h6 class="modal-title fw-bold mb-0"><i class="bi bi-keyboard text-primary me-2"></i>Rich Editor Keyboard Shortcuts</h6>' +
                  '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>' +
                '</div>' +
                '<div class="modal-body p-3 p-md-4">' +
                  '<div class="table-responsive">' +
                    '<table class="table table-sm table-bordered align-middle mb-0">' +
                      '<thead><tr><th>Shortcut</th><th>Action</th></tr></thead>' +
                      '<tbody>' + rowsHtml + '</tbody>' +
                    '</table>' +
                  '</div>' +
                '</div>' +
                '<div class="modal-footer border-top py-2">' +
                  '<button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>' +
                '</div>' +
              '</div>' +
            '</div>';
        document.body.appendChild(modalEl);
        modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const inst = bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            });
        });
    }
    bootstrap.Modal.getOrCreateInstance(modalEl, { backdrop: true, keyboard: true }).show();
}

// ---------------------------------------------------------------------------
// Image Click & Double-Click Handlers (Inside Editor)
// ---------------------------------------------------------------------------
function setupEditorImageClickHandlers($editor) {
    const $editable = $editor.next('.note-editor').find('.note-editable');

    // Double click on any image opens caption editor
    $editable.on('dblclick', 'img', function (e) {
        e.preventDefault();
        e.stopPropagation();
        openImageCaptionModal(this);
    });

    // Also support clicking on existing figcaption to edit
    $editable.on('dblclick', 'figcaption.post-image-caption', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const img = $(this).closest('figure').find('img')[0];
        if (img) openImageCaptionModal(img);
    });
}

// ---------------------------------------------------------------------------
// Image Caption / Alt SEO Modal Logic
// ---------------------------------------------------------------------------
function openImageCaptionModal(imgElement) {
    if (!imgElement) return;
    activeEditorImg = imgElement;

    const $img = $(imgElement);
    const $figure = $img.closest('figure.post-image-figure');
    const existingCaption = $figure.length ? $figure.find('figcaption.post-image-caption').text().trim() : '';

    // Populate modal fields
    $('#captionModalPreviewImg').attr('src', $img.attr('src') || '');
    $('#captionModalAltInput').val($img.attr('alt') || '');
    $('#captionModalTitleInput').val($img.attr('title') || '');
    $('#captionModalCaptionInput').val(existingCaption);

    // Update count indicator
    $('#captionModalAltCount').text(($img.attr('alt') || '').length + ' / 125');

    // Determine layout alignment
    if ($figure.hasClass('align-left')) {
        $('#alignLeft').prop('checked', true);
    } else if ($figure.hasClass('align-right')) {
        $('#alignRight').prop('checked', true);
    } else if ($figure.hasClass('align-full')) {
        $('#alignFull').prop('checked', true);
    } else {
        $('#alignCenter').prop('checked', true);
    }

    const modalEl = document.getElementById('editorImageCaptionModal');
    if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

// Alt text character counter
$(document).on('input', '#captionModalAltInput', function () {
    $('#captionModalAltCount').text($(this).val().length + ' / 125');
});

// Apply Caption, Alt & Title to Image
$(document).on('click', '#btnApplyImageCaption', function () {
    if (!activeEditorImg) return;

    const $img = $(activeEditorImg);
    const altText = $('#captionModalAltInput').val().trim();
    const titleText = $('#captionModalTitleInput').val().trim();
    const captionText = $('#captionModalCaptionInput').val().trim();
    const alignment = $('input[name="captionModalAlign"]:checked').val() || 'center';

    // Update img attributes
    if (altText) {
        $img.attr('alt', altText);
    } else {
        $img.removeAttr('alt');
    }

    if (titleText) {
        $img.attr('title', titleText);
    } else {
        $img.removeAttr('title');
    }

    $img.addClass('img-fluid rounded-3 shadow-sm');

    let $figure = $img.closest('figure.post-image-figure');

    if (captionText) {
        // If caption provided, ensure image is wrapped in <figure>
        if (!$figure.length) {
            $figure = $('<figure class="post-image-figure my-3"></figure>');
            $img.wrap($figure);
            $figure = $img.closest('figure.post-image-figure');
        }

        // Apply alignment class
        $figure.removeClass('align-left align-right align-full text-center');
        if (alignment === 'left') {
            $figure.addClass('align-left');
        } else if (alignment === 'right') {
            $figure.addClass('align-right');
        } else if (alignment === 'full') {
            $figure.addClass('align-full text-center');
        } else {
            $figure.addClass('text-center');
        }

        // Update or insert <figcaption>
        let $figcaption = $figure.find('figcaption.post-image-caption');
        if (!$figcaption.length) {
            $figcaption = $('<figcaption class="post-image-caption text-muted small mt-1"></figcaption>');
            $figure.append($figcaption);
        }
        $figcaption.html(`<em>${captionText}</em>`);
    } else {
        // If caption was cleared, remove <figcaption>
        if ($figure.length) {
            $figure.find('figcaption.post-image-caption').remove();
            // If alignment is center, keep or unwrap
            $figure.removeClass('align-left align-right align-full').addClass('text-center');
        }
    }

    // Trigger Summernote change event
    $('#summernoteEditor').summernote('saveRange');
    $('#summernoteEditor').trigger('summernote.change');

    // Close modal
    const modalEl = document.getElementById('editorImageCaptionModal');
    if (modalEl) {
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
});

// ---------------------------------------------------------------------------
// Media Library Picker Modal Logic
// ---------------------------------------------------------------------------
function openEditorMediaPicker() {
    activePickerItem = null;
    $('#pickerSelectedEmpty').removeClass('d-none');
    $('#pickerSelectedDetails').addClass('d-none');

    loadPickerMedia(1);

    const modalEl = document.getElementById('editorMediaPickerModal');
    if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

// Fetch Media Items via AJAX
function loadPickerMedia(page = 1) {
    currentPickerPage = page;
    const search = $('#pickerSearchInput').val() || '';
    const type = currentPickerType;

    const $grid = $('#pickerMediaGrid');
    $grid.html(`
        <div class="col-12 text-center py-5 text-muted">
            <div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>
            <div>Loading Media Library...</div>
        </div>
    `);

    let url = `/admin/media-picker-api?page=${page}`;
    if (type) url += `&type=${encodeURIComponent(type)}`;
    if (search) url += `&search=${encodeURIComponent(search)}`;

    fetch(url, {
        headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
        const items = data.data || [];
        if (items.length === 0) {
            $grid.html(`
                <div class="col-12 text-center py-5 text-muted">
                    <i class="bi bi-folder2-open display-4 text-secondary mb-2 d-inline-block"></i>
                    <p class="mb-1">No media files found matching criteria.</p>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill mt-2" onclick="$('#tab-upload-btn').tab('show')">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Upload First Asset
                    </button>
                </div>
            `);
            $('#pickerPagination').html('');
            return;
        }

        let html = '';
        items.forEach(item => {
            let preview = '';
            if (item.media_type === 'image') {
                preview = `<img src="${item.url}" alt="${item.alt_text || ''}" class="w-100 h-100 object-fit-cover rounded-2">`;
            } else if (item.media_type === 'video') {
                preview = `<div class="d-flex flex-column align-items-center justify-content-center h-100 text-danger"><i class="bi bi-play-btn-fill fs-2"></i><span class="small" style="font-size:0.65rem">VIDEO</span></div>`;
            } else if (item.media_type === 'audio') {
                preview = `<div class="d-flex flex-column align-items-center justify-content-center h-100 text-success"><i class="bi bi-music-note-beamed fs-2"></i><span class="small" style="font-size:0.65rem">AUDIO</span></div>`;
            } else {
                preview = `<div class="d-flex flex-column align-items-center justify-content-center h-100 text-primary"><i class="bi bi-file-earmark-text-fill fs-2"></i><span class="small" style="font-size:0.65rem">DOC</span></div>`;
            }

            html += `
                <div class="col-6 col-sm-4 col-md-3">
                    <div class="card h-100 border shadow-sm rounded-3 media-picker-item p-1" data-item='${JSON.stringify(item).replace(/'/g, "&apos;")}'>
                        <div class="bg-body-tertiary rounded-2 overflow-hidden position-relative" style="height: 90px;">
                            ${preview}
                        </div>
                        <div class="p-1 text-truncate small fw-semibold" style="font-size: 0.72rem;" title="${item.title || item.original_name}">
                            ${item.title || item.original_name}
                        </div>
                    </div>
                </div>
            `;
        });
        $grid.html(html);

        // Render Pagination buttons
        renderPickerPagination(data);
    })
    .catch(err => {
        $grid.html(`<div class="col-12 text-center py-5 text-danger">Failed to load media files.</div>`);
    });
}

function renderPickerPagination(data) {
    const $p = $('#pickerPagination');
    if (!data.last_page || data.last_page <= 1) {
        $p.html('');
        return;
    }
    let html = '<div class="btn-group btn-group-sm">';
    if (data.prev_page_url) {
        html += `<button type="button" class="btn btn-outline-secondary" onclick="loadPickerMedia(${data.current_page - 1})">&laquo; Prev</button>`;
    }
    html += `<span class="btn btn-outline-secondary disabled">${data.current_page} of ${data.last_page}</span>`;
    if (data.next_page_url) {
        html += `<button type="button" class="btn btn-outline-secondary" onclick="loadPickerMedia(${data.current_page + 1})">Next &raquo;</button>`;
    }
    html += '</div>';
    $p.html(html);
}

// Filter button clicks
$(document).on('click', '[data-picker-type]', function () {
    $('[data-picker-type]').removeClass('active');
    $(this).addClass('active');
    currentPickerType = $(this).data('picker-type');
    loadPickerMedia(1);
});

// Search input
let pickerSearchTimer = null;
$(document).on('input', '#pickerSearchInput', function () {
    clearTimeout(pickerSearchTimer);
    pickerSearchTimer = setTimeout(() => {
        loadPickerMedia(1);
    }, 350);
});

// Click item in grid
$(document).on('click', '.media-picker-item', function () {
    $('.media-picker-item').removeClass('selected');
    $(this).addClass('selected');

    const item = $(this).data('item');
    activePickerItem = item;

    $('#pickerSelectedEmpty').addClass('d-none');
    $('#pickerSelectedDetails').removeClass('d-none');

    // Details sidebar
    let preview = '';
    if (item.media_type === 'image') {
        preview = `<img src="${item.url}" class="img-fluid rounded-2" style="max-height: 130px; object-fit: contain;">`;
        $('#pickerSelectedAltGroup').removeClass('d-none');
    } else if (item.media_type === 'video') {
        preview = `<div class="p-3 text-center"><i class="bi bi-play-circle-fill text-danger fs-1"></i><div class="small mt-1">${item.original_name}</div></div>`;
        $('#pickerSelectedAltGroup').addClass('d-none');
    } else if (item.media_type === 'audio') {
        preview = `<div class="p-3 text-center"><i class="bi bi-music-note-beamed text-success fs-1"></i><div class="small mt-1">${item.original_name}</div></div>`;
        $('#pickerSelectedAltGroup').addClass('d-none');
    } else {
        preview = `<div class="p-3 text-center"><i class="bi bi-file-earmark-pdf text-danger fs-1"></i><div class="small mt-1">${item.original_name}</div></div>`;
        $('#pickerSelectedAltGroup').addClass('d-none');
    }

    $('#pickerSelectedPreview').html(preview);
    $('#pickerSelectedTitle').val(item.title || item.original_name);
    $('#pickerSelectedAlt').val(item.alt_text || item.title || '');
    $('#pickerSelectedCaption').val(item.caption || '');
});

// Confirm Insert into Summernote
$(document).on('click', '#btnConfirmPickerInsert', function () {
    if (!activePickerItem) return;

    const item = activePickerItem;
    const title = $('#pickerSelectedTitle').val().trim() || item.original_name;
    const alt = $('#pickerSelectedAlt').val().trim() || title;
    const caption = $('#pickerSelectedCaption').val().trim();

    let nodeHtml = '';

    if (item.media_type === 'image') {
        nodeHtml = `
            <figure class="post-image-figure text-center my-3">
                <img src="${item.url}" alt="${alt}" title="${title}" class="img-fluid rounded-3 shadow-sm">
                ${caption ? `<figcaption class="post-image-caption text-muted small mt-1"><em>${caption}</em></figcaption>` : ''}
            </figure>
            <p><br></p>
        `;
    } else if (item.media_type === 'document') {
        nodeHtml = `
            <div class="my-3 p-3 border rounded-3 bg-body-tertiary d-inline-flex align-items-center gap-3">
                <i class="bi bi-file-earmark-arrow-down-fill fs-2 text-danger"></i>
                <div>
                    <div class="fw-bold">${title}</div>
                    <small class="text-muted">${item.formatted_size || ''} &bull; Document Download</small>
                </div>
                <a href="${item.url}" target="_blank" download="${item.original_name}" class="btn btn-sm btn-primary rounded-pill px-3 ms-2">
                    <i class="bi bi-download me-1"></i> Download
                </a>
            </div>
            <p><br></p>
        `;
    } else if (item.media_type === 'audio') {
        nodeHtml = `
            <div class="my-3 p-3 border rounded-3 bg-body-tertiary">
                <div class="fw-semibold small mb-2"><i class="bi bi-music-note-beamed text-success me-1"></i> ${title}</div>
                <audio controls class="w-100" preload="metadata">
                    <source src="${item.url}" type="${item.mime_type}">
                    Your browser does not support audio playback.
                </audio>
            </div>
            <p><br></p>
        `;
    } else if (item.media_type === 'video') {
        nodeHtml = `
            <div class="my-3 text-center">
                <video controls class="w-100 rounded-3 shadow-sm" preload="metadata" style="max-height: 480px;">
                    <source src="${item.url}" type="${item.mime_type}">
                    Your browser does not support the video tag.
                </video>
                ${caption ? `<div class="text-muted small mt-1"><em>${caption}</em></div>` : ''}
            </div>
            <p><br></p>
        `;
    }

    // Insert into Summernote
    $('#summernoteEditor').summernote('pasteHTML', nodeHtml);

    // Hide Modal
    const modalEl = document.getElementById('editorMediaPickerModal');
    if (modalEl) {
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
});

// Quick Upload Files from Editor Modal
$(document).on('change', '#pickerQuickFileInput', function () {
    const files = this.files;
    if (!files || !files.length) return;

    const formData = new FormData();
    for (let i = 0; i < files.length; i++) {
        formData.append('files[]', files[i]);
    }

    $('#pickerUploadProgress').removeClass('d-none');
    $('#pickerUploadStatus').html('<span class="text-primary fw-semibold">Uploading asset(s)...</span>');

    fetch('/admin/media', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        $('#pickerUploadProgress').addClass('d-none');
        if (data.success) {
            $('#pickerUploadStatus').html('<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i> Upload complete! Switching to library...</span>');
            setTimeout(() => {
                $('#pickerUploadStatus').html('');
                $('#tab-library-btn').tab('show');
                loadPickerMedia(1);
            }, 800);
        } else {
            $('#pickerUploadStatus').html(`<span class="text-danger">${data.message || 'Upload failed.'}</span>`);
        }
    })
    .catch(err => {
        $('#pickerUploadProgress').addClass('d-none');
        $('#pickerUploadStatus').html('<span class="text-danger">Upload error. Please try again.</span>');
    });
});

// Intercept drag-and-drop or default picture upload into Summernote
function uploadSummernoteFiles(files, $editor) {
    if (!files || !files.length) return;

    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        const formData = new FormData();
        formData.append('file', file);

        fetch('/admin/media', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.media && data.media.length) {
                const item = data.media[0];
                const nodeHtml = `
                    <figure class="post-image-figure text-center my-3">
                        <img src="${item.url}" alt="${item.alt_text || item.title}" title="${item.title}" class="img-fluid rounded-3 shadow-sm">
                        <figcaption class="post-image-caption text-muted small mt-1"><em>${item.title}</em></figcaption>
                    </figure>
                    <p><br></p>
                `;
                $editor.summernote('pasteHTML', nodeHtml);
            }
        })
        .catch(err => {
            console.error('Summernote image upload error:', err);
        });
    }
}
