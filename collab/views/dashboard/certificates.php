<?php $count = count($certificates); ?>
<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <h2>Your certificates</h2>
            <p>Courses, training, and credentials — add as many as you like.</p>
        </div>
        <a class="primary button small" href="<?= url('/dashboard/certificates/new') ?>"><?= svg_icon('plus', 'icon', 15) ?> Add certificate</a>
    </div>

    <?php if ($certificates): ?>
        <div class="portfolio-admin-list">
            <?php foreach ($certificates as $index => $cert): ?>
                <article class="portfolio-admin-item">
                    <div class="portfolio-admin-thumb <?= e(avatar_tone($index + 3)) ?>">
                        <?php if (!empty($cert['file'])): ?>
                            <img src="<?= e(upload_url($cert['file'])) ?>" alt="<?= e($cert['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <?= svg_icon('award', 'icon', 22) ?>
                        <?php endif; ?>
                    </div>
                    <div class="portfolio-admin-body">
                        <div class="portfolio-admin-top">
                            <strong><?= e($cert['title']) ?></strong>
                            <?php if (!empty($cert['issuer'])): ?><span class="chip chip-sm"><?= e($cert['issuer']) ?></span><?php endif; ?>
                        </div>
                        <p><?= !empty($cert['file']) ? 'Certificate image uploaded' : (!empty($cert['link']) ? 'Verification link added' : 'No file yet — add an image or link.') ?></p>
                        <div class="portfolio-admin-actions">
                            <a class="text-link text-link-sm" href="<?= url('/dashboard/certificates/' . (int) $cert['id'] . '/edit') ?>"><?= svg_icon('pen', 'icon', 14) ?> Edit</a>
                            <?php if (!empty($cert['file'])): ?>
                                <a class="text-link text-link-sm" href="<?= e(upload_url($cert['file'])) ?>" target="_blank" rel="noopener"><?= svg_icon('external', 'icon', 14) ?> View file</a>
                            <?php endif; ?>
                            <?php if (!empty($cert['link'])): ?>
                                <a class="text-link text-link-sm" href="<?= e($cert['link']) ?>" target="_blank" rel="noopener nofollow"><?= svg_icon('external', 'icon', 14) ?> Verify</a>
                            <?php endif; ?>
                            <form class="form inline-form" method="post" action="<?= url('/dashboard/certificates/' . (int) $cert['id'] . '/delete') ?>" data-confirm="Remove this certificate? This cannot be undone.">
                                <?= csrf_field() ?>
                                <button class="link-button link-button-danger" type="submit"><?= svg_icon('trash', 'icon', 14) ?> Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('award', 'icon', 26) ?></span>
            <h3>No certificates yet</h3>
            <p>Add relevant proof of training or credentials for our internal team review.</p>
            <a class="primary button" href="<?= url('/dashboard/certificates/new') ?>">Add your first certificate <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    <?php endif; ?>
</div>

<div class="dash-note">
    <?= svg_icon('shield', 'icon', 18) ?>
    <p>You can add multiple certificates. Upload a JPG, PNG, or WebP image (max 3 MB), add a verification link, or both. Only share credentials you are authorized to display.</p>
</div>
