<?php
$isEdit = $isEdit ?? false;
$cert = $certificate ?? ['title' => '', 'issuer' => '', 'file' => null, 'link' => ''];
?>
<?php if ($errors): ?>
    <div class="red message form-errors" role="alert">
        <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<form class="form" method="post" action="<?= $isEdit ? url('/dashboard/certificates/' . (int) $cert['id'] . '/edit') : url('/dashboard/certificates/new') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="dash-form-grid">
        <div class="dash-form-main">
            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2><?= $isEdit ? 'Edit certificate' : 'New certificate' ?></h2>
                        <p>Add the credential and any proof you have.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="title">Certificate title</label>
                    <input type="text" id="title" name="title" required minlength="2" maxlength="180" value="<?= e($cert['title']) ?>" placeholder="e.g. Google Analytics Certification">
                </div>

                <div class="field">
                    <label for="issuer">Issued by <span>(optional)</span></label>
                    <input type="text" id="issuer" name="issuer" maxlength="180" value="<?= e($cert['issuer'] ?? '') ?>" placeholder="e.g. Google, Coursera, TESDA">
                </div>

                <div class="field">
                    <label for="link">Verification link <span>(optional)</span></label>
                    <input type="url" id="link" name="link" maxlength="255" value="<?= e($cert['link'] ?? '') ?>" placeholder="https://...">
                    <p class="field-hint">A verification URL our team can use to check the credential.</p>
                </div>
            </section>
        </div>

        <aside class="dash-form-aside">
            <section class="dash-card">
                <div class="dash-card-head">
                    <div><h2>Certificate image</h2></div>
                </div>

                <?php if (!empty($cert['file'])): ?>
                    <div class="portfolio-upload-preview">
                        <img src="<?= e(upload_url($cert['file'])) ?>" alt="">
                    </div>
                    <label class="checkbox-label">
                        <input type="checkbox" name="remove_file" value="1">
                        <span>Remove current image</span>
                    </label>
                <?php endif; ?>

                <div class="field">
                    <label class="basic primary button small file-button" for="file"><?= svg_icon('plus', 'icon', 15) ?> Upload an image</label>
                    <input class="sr-only" type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">
                    <p class="field-hint">JPG, PNG, or WebP, max 3 MB. Optional if you have a verification link instead.</p>
                </div>
            </section>

            <section class="dash-card dash-card-tips">
                <h2>Tips</h2>
                <ul class="tip-list">
                    <li><?= svg_icon('check', 'icon', 15) ?> Use the exact credential name.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Add the issuing organization.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Crop the image so the name is readable.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> You can add more certificates later.</li>
                </ul>
            </section>
        </aside>
    </div>

    <div class="dash-form-actions">
        <button class="primary button" type="submit"><?= $isEdit ? 'Save changes' : 'Add certificate' ?></button>
        <a class="text-link" href="<?= url('/dashboard/certificates') ?>">Back to certificates</a>
    </div>
</form>
