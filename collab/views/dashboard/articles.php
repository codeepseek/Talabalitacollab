<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <h2>My articles</h2>
            <p>Share useful perspectives on digital work and team collaboration.</p>
        </div>
        <a class="primary button small" href="<?= url('/dashboard/articles/new') ?>"><?= svg_icon('plus', 'icon', 15) ?> Write article</a>
    </div>

    <?php if ($articles): ?>
        <div class="portfolio-admin-list">
            <?php foreach ($articles as $index => $article): ?>
                <article class="portfolio-admin-item">
                    <div class="portfolio-admin-thumb <?= e(avatar_tone($index + 2)) ?>">
                        <?php if (!empty($article['cover'])): ?>
                            <img src="<?= e(upload_url($article['cover'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <?= svg_icon('pen', 'icon', 22) ?>
                        <?php endif; ?>
                    </div>
                    <div class="portfolio-admin-body">
                        <div class="portfolio-admin-top">
                            <strong><?= e($article['title']) ?></strong>
                            <span class="chip chip-sm"><?= e(ucfirst($article['status'])) ?></span>
                        </div>
                        <p><?= e(excerpt_text((string) ($article['excerpt'] ?? ''), 150)) ?></p>
                        <div class="portfolio-admin-actions">
                            <a class="text-link text-link-sm" href="<?= url('/dashboard/articles/' . (int) $article['id'] . '/edit') ?>"><?= svg_icon('pen', 'icon', 14) ?> Edit</a>
                            <span class="muted-small"><?= (int) $article['views'] ?> views</span>
                            <form class="form inline-form" method="post" action="<?= url('/dashboard/articles/' . (int) $article['id'] . '/delete') ?>" data-confirm="Delete this article?">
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
            <span class="empty-icon"><?= svg_icon('pen', 'icon', 26) ?></span>
            <h3>No articles yet</h3>
            <p>Write about digital projects, creative work, or your experience collaborating with a team. Published articles appear on the public Insights page.</p>
            <a class="primary button" href="<?= url('/dashboard/articles/new') ?>">Write your first article</a>
        </div>
    <?php endif; ?>
</div>

<div class="dash-note">
    <?= svg_icon('info', 'icon', 18) ?>
    <p>Keep articles useful, respectful, and free of confidential client information. The admin reviews submissions before they appear publicly.</p>
</div>
