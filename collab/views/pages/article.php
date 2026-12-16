<?php
$wordCount = str_word_count(strip_tags((string) $article['body']));
$readMinutes = max(1, (int) ceil($wordCount / 220));
$takeaways = takeaway_items($article['takeaways'] ?? '', [
    excerpt_text((string) ($article['excerpt'] ?? $article['body']), 160),
    'First-hand perspective from ' . $article['author_name'] . ', a Filipino digital professional in the Talabalita community.',
    'Practical experience shared by a Filipino digital professional.',
]);
?>
<article class="guide-page">
    <section class="page-hero guide-hero">
        <div class="app-container guide-hero-inner">
            <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Community article']]]); ?>
            <span class="eyebrow"><?= svg_icon('pen', 'icon', 14) ?> From the Talabalita community</span>
            <h1><?= e($article['title']) ?></h1>
            <?php if (!empty($article['excerpt'])): ?><p class="guide-lede"><?= e($article['excerpt']) ?></p><?php endif; ?>
            <div class="article-meta">
                <span class="article-author-avatar">
                    <?php if (upload_exists($article['author_photo'] ?? null)): ?>
                        <img src="<?= e(upload_url($article['author_photo'])) ?>" alt="<?= e($article['author_name']) ?>">
                    <?php else: ?>
                        <?= e(initials($article['author_name'])) ?>
                    <?php endif; ?>
                </span>
                <span class="article-author-meta">
                    <strong><?= e($article['author_name']) ?></strong>
                    <span class="dot-sep" aria-hidden="true"></span>
                    <small><?= time_tag($article['published_at']) ?></small>
                </span>
            </div>
        </div>
    </section>

    <div class="app-container article-layout">
        <div class="article-main">
            <?php if (upload_exists($article['cover'] ?? null)): ?>
                <figure class="article-cover">
                    <img class="article-cover-img" src="<?= e(upload_url($article['cover'])) ?>" alt="<?= e($article['title']) ?>">
                </figure>
            <?php endif; ?>

            <div class="article-body prose">
                <?= render_guide_body($article['body']) ?>
            </div>

            <section class="article-takeaways" aria-labelledby="article-takeaways-title">
                <h2 id="article-takeaways-title">Quick takeaways</h2>
                <ul>
                    <?php foreach ($takeaways as $takeaway): ?>
                        <li><?= e($takeaway) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <div class="article-footer">
                <div class="article-author">
                    <span class="article-author-avatar article-author-avatar-lg">
                        <?php if (upload_exists($article['author_photo'] ?? null)): ?>
                            <img src="<?= e(upload_url($article['author_photo'])) ?>" alt="<?= e($article['author_name']) ?>">
                        <?php else: ?>
                            <?= e(initials($article['author_name'])) ?>
                        <?php endif; ?>
                    </span>
                    <div>
                        <strong><?= e($article['author_name']) ?></strong>
                        <p>A Filipino digital professional sharing practical experience with the Talabalita community.</p>
                    </div>
                </div>
                <div class="article-actions">
                    <a class="basic primary button small" href="<?= url('/') ?>"><?= svg_icon('arrow-left', 'icon', 15) ?> Back home</a>
                </div>
            </div>
        </div>

        <aside class="article-aside">
            <section class="article-facts" aria-labelledby="article-facts-title">
                <h2 id="article-facts-title">At a glance</h2>
                <table>
                    <tbody>
                        <tr>
                            <th scope="row">Written by</th>
                            <td>
                                <?= e($article['author_name']) ?>
                            </td>
                        </tr>
                        <tr><th scope="row">Published</th><td><?= time_tag($article['published_at']) ?></td></tr>
                        <tr><th scope="row">Reading time</th><td><?= $readMinutes ?> min read</td></tr>
                        <tr><th scope="row">Source</th><td>Talabalita community</td></tr>
                    </tbody>
                </table>
            </section>

            <div class="article-cta">
                <span class="eyebrow">Put it into practice</span>
                <h3>Need help with digital work?</h3>
                <p>Tell us about the outcome you’re looking for and we’ll follow up.</p>
                <a class="primary fluid button" href="<?= url('/contact') ?>">Discuss a project</a>
            </div>
        </aside>
    </div>
</article>
