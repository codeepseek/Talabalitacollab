<section class="page-hero">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Team insights']]]); ?>
        <span class="eyebrow">From Filipino digital professionals</span>
        <h1>Field notes from people doing the work</h1>
        <p>Perspectives on remote work, useful tools, client collaboration, and delivering digital projects.</p>
        <ul class="check-list check-list-light hero-points">
            <li><?= svg_icon('check', 'icon', 16) ?> First-hand experience from Filipino professionals</li>
            <li><?= svg_icon('check', 'icon', 16) ?> Practical ideas for collaborative digital work</li>
            <li><?= svg_icon('check', 'icon', 16) ?> Useful notes for clients and contributors</li>
        </ul>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <?php if ($articles): ?>
            <div class="guide-grid guide-grid-all">
                <?php foreach ($articles as $index => $article): ?>
                    <a class="article-card <?= $index === 0 ? 'article-card-featured' : '' ?>" data-reveal href="<?= url('/articles/' . $article['slug']) ?>" aria-label="<?= e($article['title']) ?>">
                        <span class="article-card-cover <?= e(avatar_tone($index + 1)) ?>">
                            <?php if (upload_exists($article['cover'] ?? null)): ?>
                                <img class="article-card-img" src="<?= e(upload_url($article['cover'])) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <?= svg_icon(['pen', 'briefcase', 'users', 'chart', 'star', 'badge'][$index % 6], 'article-card-icon', 34) ?>
                            <?php endif; ?>
                            <span class="article-card-label">Team insight</span>
                            <span class="article-card-title"><?= e($article['title']) ?></span>
                        </span>
                        <span class="article-card-foot">
                            <span class="article-card-arrow"><?= svg_icon('arrow', 'icon', 15) ?></span>
                        </span>
                        <span class="sr-only">
                            <?= e($article['title']) ?> — <?= e(excerpt_text((string) ($article['excerpt'] ?? $article['body']), 150)) ?>
                            By <?= e($article['author_name']) ?> · <?= time_tag($article['published_at']) ?> · <?= (int) $article['views'] ?> reads
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>Team insights are on the way</h2>
                <p>Our team is preparing practical notes on digital projects, creative work, and collaboration. Check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
</section>
