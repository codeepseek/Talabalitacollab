<?php
$isEdit = $isEdit ?? false;
$item = $item ?? ['title' => '', 'description' => '', 'outcome' => '', 'link' => '', 'image' => null];
?>
<?php if ($errors): ?>
    <div class="red message form-errors" role="alert">
        <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<form class="form" method="post" action="<?= $isEdit ? url('/dashboard/portfolio/' . (int) ($item['id'] ?? 0) . '/edit') : url('/dashboard/portfolio/new') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="dash-form-grid">
        <div class="dash-form-main">
            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2><?= $isEdit ? 'Edit case study' : 'New case study' ?></h2>
                        <p>Keep it specific and honest.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="title">Project title</label>
                    <input type="text" id="title" name="title" required minlength="3" maxlength="180" value="<?= e($item['title']) ?>" placeholder="e.g. Inbox zero for a 7-figure founder">
                </div>

                <div class="field">
                    <label for="description">What did you do?</label>
                    <textarea id="description" name="description" rows="7" maxlength="3000" data-counter data-counter-max="3000" placeholder="Describe the situation, the tasks you owned, and the tools you used."><?= e($item['description']) ?></textarea>
                    <div class="field-foot">
                        <p class="field-hint">A short paragraph is fine. Focus on your role, not the whole team’s.</p>
                        <span class="char-count" data-counter-output>0 / 3000</span>
                    </div>
                </div>

                <div class="field">
                    <label for="outcome">The result</label>
                    <input type="text" id="outcome" name="outcome" maxlength="255" value="<?= e($item['outcome']) ?>" placeholder="e.g. Response time cut from 3 days to under 4 hours">
                    <p class="field-hint">A number, a before-and-after, or a clear change. If you do not have a metric, describe the improvement.</p>
                </div>

                <div class="field">
                    <label for="link">Project link <span>(optional)</span></label>
                    <input type="url" id="link" name="link" maxlength="255" value="<?= e($item['link']) ?>" placeholder="https://...">
                </div>
            </section>
        </div>

        <aside class="dash-form-aside">
            <section class="dash-card">
                <div class="dash-card-head">
                    <div><h2>Cover image</h2></div>
                </div>

                <?php if (!empty($item['image'])): ?>
                    <div class="portfolio-upload-preview">
                        <img src="<?= e(upload_url($item['image'])) ?>" alt="">
                    </div>
                    <label class="checkbox-label">
                        <input type="checkbox" name="remove_image" value="1">
                        <span>Remove current image</span>
                    </label>
                <?php endif; ?>

                <div class="field">
                    <label class="basic primary button small file-button" for="image"><?= svg_icon('plus', 'icon', 15) ?> Upload an image</label>
                    <input class="sr-only" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                    <p class="field-hint">JPG, PNG, or WebP, max 3 MB. Optional — a gradient cover is used if you skip it.</p>
                </div>
            </section>

            <section class="dash-card dash-card-tips">
                <h2>Make it believable</h2>
                <ul class="tip-list">
                    <li><?= svg_icon('check', 'icon', 15) ?> Name the problem before the solution.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Use real numbers if you have them.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Redact client names and emails.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Keep screenshots readable.</li>
                </ul>
            </section>
        </aside>
    </div>

    <div class="dash-form-actions">
        <button class="primary button" type="submit"><?= $isEdit ? 'Save changes' : 'Add case study' ?></button>
        <a class="text-link" href="<?= url('/dashboard/portfolio') ?>">Cancel</a>
    </div>
</form>
