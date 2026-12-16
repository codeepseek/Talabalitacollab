<?php
$isEdit = $isEdit ?? false;
$post = $post ?? [];
?>
<div class="app-container">
    <div class="grid gap-5 dash-form-grid">
        <div class="dash-form-main">
            <div class="ui-card">
                <div class="content">
                    <div class="header"><?= $isEdit ? 'Edit guide' : 'Write a new guide' ?></div>
                    <p>Long-form guidance for digital agency clients and team applicants.</p>
                    <div class="right aligned basic ui-segment">
                        <a class="basic primary button small" href="<?= url('/admin/guides') ?>"><?= svg_icon('arrow-left', 'icon icon-sm', 16) ?> All guides</a>
                    </div>
                    <hr>

                    <form class="form" method="post" action="<?= $isEdit ? url('/admin/guides/' . (int) $post['id'] . '/save') : url('/admin/guides/save') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>

                        <div class="field">
                            <label for="guide-title">Title</label>
                            <input type="text" id="guide-title" name="title" required minlength="10" maxlength="200" value="<?= e($post['title'] ?? '') ?>" placeholder="e.g. How to scope a digital agency project">
                        </div>

                        <div class="field">
                            <label for="guide-excerpt">Excerpt</label>
                            <textarea id="guide-excerpt" name="excerpt" rows="3" maxlength="300" data-counter data-counter-max="300" placeholder="A one or two sentence summary for cards and search results."><?= e($post['excerpt'] ?? '') ?></textarea>
                            <div class="field-foot">
                                <p class="small">Leave blank to generate one from the body.</p>
                                <span class="char-count" data-counter-output>0 / 300</span>
                            </div>
                        </div>

                        <div class="field">
                            <label for="guide-takeaways">Quick takeaways <span class="text-muted">(optional)</span></label>
                            <textarea id="guide-takeaways" name="takeaways" rows="4" placeholder="One takeaway per line"><?= e($post['takeaways'] ?? '') ?></textarea>
                            <p class="small mt-1">One per line, up to 6. Leave blank to use the excerpt plus the default takeaways.</p>
                        </div>

                        <div class="field">
                            <label for="cover">Feature image <span class="text-muted">(optional)</span></label>
                            <?php if (!empty($post['cover'])): ?>
                                <div class="mb-2">
                                    <img class="fluid rounded image" src="<?= e(upload_url($post['cover'])) ?>" alt="Current feature image">
                                </div>
                                <label>
                                    <input type="checkbox" name="remove_cover" value="1">
                                    <span>Remove current image</span>
                                </label>
                            <?php endif; ?>
                            <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
                            <p class="small mt-1">JPG, PNG, or WebP, max 3 MB. Shown on guide cards and the article header.</p>
                        </div>

                        <div class="field">
                            <label for="guide-body">Body</label>
                            <textarea id="guide-body" name="body" rows="22" data-counter data-counter-max="60000" placeholder="Start with the problem, then give clear steps."><?= e($post['body'] ?? '') ?></textarea>
                            <div class="field-foot">
                                <p class="small">Use the toolbar to format. You can also insert images directly into the content with the image button (JPG, PNG, or WebP, max <?= e(upload_max_mb()) ?> MB).</p>
                                <span class="char-count" data-counter-output>0 words</span>
                            </div>
                        </div>

                        <div class="three column stackable grid">
                            <div class="column">
                                <div class="field">
                                    <label for="guide-author">Author</label>
                                    <input type="text" id="guide-author" name="author" required maxlength="120" value="<?= e($post['author'] ?? 'Talabalita Editorial') ?>">
                                </div>
                            </div>
                            <div class="column">
                                <div class="field">
                                    <label for="guide-read-time">Read time (minutes)</label>
                                    <input type="number" id="guide-read-time" name="read_time" min="0" max="120" value="<?= (int) ($post['read_time'] ?? 5) ?>">
                                    <p class="small mt-1">Set 0 to estimate automatically.</p>
                                </div>
                            </div>
                            <div class="column">
                                <div class="field">
                                    <label for="guide-status">Status</label>
                                    <select id="guide-status" name="status">
                                        <option value="draft" <?= ($post['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="published" <?= ($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="buttons">
                            <button class="primary button" type="submit"><?= $isEdit ? 'Save guide' : 'Create guide' ?></button>
                            <a class="basic primary button" href="<?= url('/admin/guides') ?>">Cancel</a>
                            <?php if ($isEdit && ($post['status'] ?? '') === 'published'): ?>
                                <a class="basic primary button" href="<?= url('/guides/' . $post['slug']) ?>" target="_blank" rel="noopener"><?= svg_icon('external', 'icon icon-sm', 16) ?> View live</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <aside class="dash-form-aside">
            <div class="ui-card">
                <div class="content">
                    <div class="header">Writing checklist</div>
                    <ul class="list">
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Answer one clear question.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Put the useful part near the top.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Use examples with numbers.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Keep paragraphs short.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> End with one clear next step.</li>
                    </ul>
                </div>
            </div>

            <?php if ($isEdit): ?>
                <div class="ui-card">
                    <div class="content">
                        <div class="header">Details</div>
                        <ul class="list">
                            <li><b>Guide ID</b> #<?= (int) $post['id'] ?></li>
                            <li><b>Slug</b> <?= e($post['slug']) ?></li>
                            <li><b>Created</b> <?= time_tag($post['created_at']) ?></li>
                            <li><b>Published</b> <?= $post['published_at'] ? time_tag($post['published_at']) : '—' ?></li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/super-build/ckeditor.js"></script>
<script>
(function () {
    var textarea = document.getElementById('guide-body');
    var EditorClass = window.CKEDITOR && window.CKEDITOR.ClassicEditor
        ? window.CKEDITOR.ClassicEditor
        : (typeof ClassicEditor !== 'undefined' ? ClassicEditor : null);
    if (!textarea || !EditorClass) { return; }

    var form = textarea.closest('form');

    // Keep the hidden textarea in sync so the server receives the editor content.
    if (form) {
        form.addEventListener('submit', function () {
            textarea.value = editorInstance ? editorInstance.getData() : textarea.value;
        }, true);
    }

    var editorInstance = null;
    var csrfToken = form && form.querySelector('[name="_token"]') ? form.querySelector('[name="_token"]').value : '';
    var uploadUrl = <?= json_encode(url('/admin/upload-image'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    var MAX_UPLOAD_BYTES = <?= (int) UPLOAD_MAX_BYTES ?>;
    var ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    function readJsonResponse(response) {
        var contentType = response.headers.get('content-type') || '';
        if (contentType.indexOf('application/json') === -1) {
            if (response.redirected || response.status === 401 || response.status === 403 || response.status === 419) {
                throw new Error('Your session expired. Reload the page and try again.');
            }
            throw new Error('The upload server returned an unexpected response (' + response.status + '). Please try again.');
        }
        return response.text().then(function (body) {
            try {
                return JSON.parse(body);
            } catch (error) {
                throw new Error('The upload server returned an invalid response (' + response.status + '). Please reload the page and try again.');
            }
        });
    }

    function UploadAdapter(loader) {
        this.upload = function () {
            return loader.file.then(function (file) {
                if (file.type && ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
                    throw new Error('Please upload a JPG, PNG, or WebP image.');
                }
                if (file.size > MAX_UPLOAD_BYTES) {
                    throw new Error('The image is too large. Maximum size is ' + (MAX_UPLOAD_BYTES / (1024 * 1024)) + ' MB.');
                }

                var data = new FormData();
                data.append('_token', csrfToken);
                data.append('upload', file);

                return fetch(uploadUrl, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin'
                })
                    .then(readJsonResponse)
                    .then(function (result) {
                        if (!result.uploaded) {
                            throw new Error(result.error ? result.error.message : 'Image upload failed.');
                        }
                        return { default: result.url };
                    });
            });
        };
        this.abort = function () { return Promise.resolve(); };
    }

    function UploadPlugin(editor) {
        editor.plugins.get('FileRepository').createUploadAdapter = function (loader) {
            return new UploadAdapter(loader);
        };
    }

    function hideCkeditorBranding() {
        var nodes = document.querySelectorAll('.ck-powered-by, [class*="powered-by"], [data-ck-powered-by]');
        Array.prototype.forEach.call(nodes, function (node) { node.style.display = 'none'; });
    }

    // The super build includes collaboration plugins that need a channel ID.
    // Keep only what this editor actually uses, including tables (like the VA editor).
    var pluginNames = [
        'Essentials', 'Paragraph', 'Bold', 'Italic', 'Heading', 'Link',
        'Image', 'ImageUpload', 'AutoImage', 'PictureEditing', 'List', 'BlockQuote',
        'Table', 'TableToolbar', 'TableProperties', 'TableCellProperties', 'TableColumnResize'
    ];
    var builtinPlugins = EditorClass.builtinPlugins || [];
    var plugins = pluginNames.map(function (name) {
        return builtinPlugins.filter(function (plugin) { return plugin.pluginName === name; })[0];
    }).filter(Boolean);

    EditorClass
        .create(textarea, {
            plugins: plugins,
            extraPlugins: [UploadPlugin],
            toolbar: [
                'heading', '|', 'bold', 'italic', '|', 'link', 'imageUpload', '|',
                'bulletedList', 'numberedList', '|',
                'insertTable', 'tableProperties', 'tableCellProperties', 'tableColumn', 'tableRow', 'mergeTableCells', '|',
                'blockQuote', '|', 'undo', 'redo'
            ],
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                    { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' }
                ]
            },
            link: {
                addTargetToExternalLinks: true,
                defaultProtocol: 'https://'
            }
        })
        .then(function (editor) {
            editorInstance = editor;

            editor.model.document.on('change:data', function () {
                textarea.value = editor.getData();
            });
            textarea.value = editor.getData();
            hideCkeditorBranding();
            window.setTimeout(hideCkeditorBranding, 400);

            var field = textarea.closest('.field');
            var output = field ? field.querySelector('[data-counter-output]') : null;

            function updateCount() {
                if (!output) { return; }
                var text = editor.getData().replace(/<[^>]*>/g, ' ');
                var words = text.trim().split(/\s+/).filter(Boolean).length;
                output.textContent = words + ' words';
            }

            editor.model.document.on('change:data', updateCount);
            updateCount();
        })
        .catch(function (error) {
            console.error('CKEditor could not start:', error);
        });
})();
</script>
