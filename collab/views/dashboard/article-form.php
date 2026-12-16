<?php
$isEdit = $isEdit ?? false;
$article = $article ?? ['title' => '', 'excerpt' => '', 'takeaways' => '', 'body' => '', 'cover' => null, 'status' => 'published'];
?>
<div class="app-container">
    <?php if ($errors): ?>
        <div class="red message form-errors" role="alert">
            <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form class="form" method="post" action="<?= $isEdit ? url('/dashboard/articles/' . (int) $article['id'] . '/edit') : url('/dashboard/articles/new') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="grid gap-5 dash-form-grid">
            <div class="dash-form-main">
                <div class="ui-card dash-card">
                    <div class="header"><?= $isEdit ? 'Edit article' : 'New article' ?></div>
                    <p>Share something genuinely useful with the community.</p>
                    <hr>

                    <div class="field">
                        <label for="title">Title</label>
                        <input type="text" id="title" name="title" required minlength="10" maxlength="200" value="<?= e($article['title']) ?>" placeholder="e.g. A checklist for a smoother website handoff">
                    </div>

                    <div class="field">
                        <label for="excerpt">Excerpt <span>(optional)</span></label>
                        <textarea id="excerpt" name="excerpt" rows="3" maxlength="300" placeholder="A short summary for the homepage card."><?= e($article['excerpt'] ?? '') ?></textarea>
                    </div>

                    <div class="field">
                        <label for="takeaways">Quick takeaways <span>(optional)</span></label>
                        <textarea id="takeaways" name="takeaways" rows="4" placeholder="One takeaway per line"><?= e($article['takeaways'] ?? '') ?></textarea>
                        <p class="field-hint">One per line, up to 6. Leave blank to use the excerpt plus the default takeaways.</p>
                    </div>

                    <div class="field">
                        <label for="cover">Feature image <span>(optional)</span></label>
                        <?php if (!empty($article['cover'])): ?>
                            <div class="portfolio-upload-preview">
                                <img class="fluid image" src="<?= e(upload_url($article['cover'])) ?>" alt="Current feature image">
                            </div>
                            <div class="ui-checkbox field">
                                <input type="checkbox" name="remove_cover" value="1">
                                <label>Remove current image</label>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
                        <p class="field-hint">JPG, PNG, or WebP, max 3 MB.</p>
                    </div>

                    <div class="field">
                        <label for="article-body">Body</label>
                        <textarea id="article-body" name="body" rows="20" placeholder="Start with the problem, then share what worked for you."><?= e($article['body']) ?></textarea>
                        <p class="field-hint">Use the toolbar to format. You can insert images directly into the content (JPG, PNG, or WebP, max <?= e(upload_max_mb()) ?> MB).</p>
                    </div>

                    <div class="field">
                        <label for="status">Visibility</label>
                        <select id="status" name="status">
                            <option value="published" <?= ($article['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published — visible on Insights</option>
                            <option value="hidden" <?= ($article['status'] ?? '') === 'hidden' ? 'selected' : '' ?>>Hidden — only I can see it</option>
                        </select>
                    </div>
                </div>
            </div>

            <aside class="dash-form-aside">
                <div class="ui-card dash-card dash-card-tips">
                    <div class="header">Writing tips</div>
                    <hr>
                    <ul class="list">
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Answer one clear question.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Use real examples, not buzzwords.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Keep paragraphs short.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Add an image if it helps explain.</li>
                    </ul>
                </div>
            </aside>
        </div>

        <div class="buttons dash-form-actions">
            <button class="primary button" type="submit"><?= $isEdit ? 'Save article' : 'Publish article' ?></button>
            <a class="basic primary button" href="<?= url('/dashboard/articles') ?>">Back to articles</a>
        </div>
    </form>
</div>

<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/super-build/ckeditor.js"></script>
<script>
(function () {
    var textarea = document.getElementById('article-body');
    var EditorClass = window.CKEDITOR && window.CKEDITOR.ClassicEditor
        ? window.CKEDITOR.ClassicEditor
        : (typeof ClassicEditor !== 'undefined' ? ClassicEditor : null);
    if (!textarea || !EditorClass) { return; }

    var form = textarea.closest('form');
    var editorInstance = null;
    var csrfToken = form && form.querySelector('[name="_token"]') ? form.querySelector('[name="_token"]').value : '';
    var uploadUrl = <?= json_encode(url('/dashboard/upload-image'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    if (form) {
        form.addEventListener('submit', function () {
            textarea.value = editorInstance ? editorInstance.getData() : textarea.value;
        }, true);
    }

    var MAX_UPLOAD_BYTES = <?= (int) UPLOAD_MAX_BYTES ?>;
    var ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    // The super build ships collaboration plugins that require a channel ID.
    // Limit it to the plugins this editor actually uses.
    var pluginNames = [
        'Essentials', 'Paragraph', 'Bold', 'Italic', 'Heading', 'Link',
        'Image', 'ImageUpload', 'AutoImage', 'PictureEditing', 'List', 'BlockQuote',
        'Table', 'TableToolbar', 'TableProperties', 'TableCellProperties', 'TableColumnResize'
    ];
    var builtinPlugins = EditorClass.builtinPlugins || [];
    var plugins = pluginNames.map(function (name) {
        return builtinPlugins.filter(function (plugin) { return plugin.pluginName === name; })[0];
    }).filter(Boolean);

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
                return fetch(uploadUrl, { method: 'POST', body: data, credentials: 'same-origin' })
                    .then(readJsonResponse)
                    .then(function (result) {
                        if (!result.uploaded) { throw new Error(result.error ? result.error.message : 'Upload failed.'); }
                        return { default: result.url };
                    });
            });
        };
        this.abort = function () { return Promise.resolve(); };
    }
    function UploadPlugin(editor) {
        editor.plugins.get('FileRepository').createUploadAdapter = function (loader) { return new UploadAdapter(loader); };
    }

    function hideCkeditorBranding() {
        var nodes = document.querySelectorAll('.ck-powered-by, [class*="powered-by"], [data-ck-powered-by]');
        Array.prototype.forEach.call(nodes, function (node) { node.style.display = 'none'; });

        Array.prototype.forEach.call(document.querySelectorAll('span, div, a'), function (node) {
            if (node.children.length === 0 && /powered by\s*ckeditor/i.test(node.textContent || '')) {
                node.style.display = 'none';
                if (node.parentElement) {
                    node.parentElement.style.display = 'none';
                }
            }
        });
    }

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
            link: { addTargetToExternalLinks: true, defaultProtocol: 'https://' }
        })
        .then(function (editor) {
            editorInstance = editor;
            editor.model.document.on('change:data', function () { textarea.value = editor.getData(); });
            textarea.value = editor.getData();
            hideCkeditorBranding();
            window.setTimeout(hideCkeditorBranding, 400);
            window.setTimeout(hideCkeditorBranding, 2000);
        })
        .catch(function (error) { console.error('CKEditor could not start:', error); });
})();
</script>
