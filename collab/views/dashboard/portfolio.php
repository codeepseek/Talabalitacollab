<?php $count = count($items); ?>
<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <h2>Your case studies</h2>
            <p>Each one should answer: what was the problem, what did you do, and what changed?</p>
        </div>
        <?php if ($count < 6): ?>
            <a class="primary button small" href="<?= url('/dashboard/portfolio/new') ?>"><?= svg_icon('plus', 'icon', 15) ?> Add case study</a>
        <?php else: ?>
            <span class="muted-small">Maximum of 6 reached</span>
        <?php endif; ?>
    </div>

    <?php if ($items): ?>
        <div class="portfolio-admin-list">
            <?php foreach ($items as $index => $item): ?>
                <article class="portfolio-admin-item">
                    <div class="portfolio-admin-thumb <?= e(avatar_tone($index + 2)) ?>">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= e(upload_url($item['image'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <?= svg_icon('briefcase', 'icon', 22) ?>
                        <?php endif; ?>
                    </div>
                    <div class="portfolio-admin-body">
                        <div class="portfolio-admin-top">
                            <strong><?= e($item['title']) ?></strong>
                            <?php if (!empty($item['outcome'])): ?><span class="outcome-pill"><?= svg_icon('chart', 'icon', 13) ?> <?= e($item['outcome']) ?></span><?php endif; ?>
                        </div>
                        <p><?= e(excerpt_text((string) $item['description'], 150)) ?></p>
                        <div class="portfolio-admin-actions">
                            <a class="text-link text-link-sm" href="<?= url('/dashboard/portfolio/' . (int) $item['id'] . '/edit') ?>"><?= svg_icon('pen', 'icon', 14) ?> Edit</a>
                            <?php if (!empty($item['link'])): ?>
                                <a class="text-link text-link-sm" href="<?= e($item['link']) ?>" target="_blank" rel="noopener nofollow"><?= svg_icon('external', 'icon', 14) ?> View link</a>
                            <?php endif; ?>
                            <form class="form inline-form" method="post" action="<?= url('/dashboard/portfolio/' . (int) $item['id'] . '/delete') ?>" data-confirm="Remove this case study? This cannot be undone.">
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
            <span class="empty-icon"><?= svg_icon('briefcase', 'icon', 26) ?></span>
            <h3>No case studies yet</h3>
            <p>Start with one project you are proud of. Even a small before-and-after is enough to show how you work.</p>
            <a class="primary button" href="<?= url('/dashboard/portfolio/new') ?>">Add your first case study <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    <?php endif; ?>
</div>

<div class="dash-note">
    <?= svg_icon('info', 'icon', 18) ?>
    <p>You can add up to 6 case studies. Two or three detailed examples beat six one-line samples. Remove client names or sensitive data before uploading screenshots.</p>
</div>
