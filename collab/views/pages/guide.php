<?php
$authorUser = $authorUser ?? [];
$takeaways = takeaway_items($post['takeaways'] ?? '', [
    $post['excerpt'],
    'Practical guidance on digital projects, team collaboration, and remote work from the ' . APP_NAME . ' team.',
    'Free to read, with clear next steps you can use right away.',
]);
?>
<article class="guide-page">
    <section class="page-hero guide-hero">
        <div class="app-container guide-hero-inner">
            <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Guides', 'url' => '/guides'], ['label' => $post['title']]]]); ?>

            <span class="eyebrow"><?= svg_icon('pen', 'icon', 14) ?> Talabalita guide</span>
            <h1><?= e($post['title']) ?></h1>
            <p class="guide-lede"><?= e($post['excerpt']) ?></p>
            <div class="article-meta">
                <span class="article-author-avatar">
                    <?php if (!empty($authorUser['photo'])): ?>
                        <img src="<?= e(upload_url($authorUser['photo'])) ?>" alt="">
                    <?php else: ?>
                        <?= e(initials($post['author'])) ?>
                    <?php endif; ?>
                </span>
                <span class="article-author-meta">
                    <strong><?= e($post['author']) ?></strong>
                    <span class="dot-sep" aria-hidden="true"></span>
                    <small>Updated <?= time_tag($post['updated_at']) ?></small>
                </span>
                <span class="dot-sep"></span>
                <span><?= svg_icon('clock', 'icon', 15) ?> <?= (int) $post['read_time'] ?> min read</span>
            </div>
        </div>
    </section>

    <div class="app-container article-layout">
        <div class="article-main">
            <?php if (upload_exists($post['cover'] ?? null)): ?>
                <figure class="article-cover <?= e(avatar_tone((int) $post['id'] + 2)) ?>">
                    <img class="article-cover-img" src="<?= e(upload_url($post['cover'])) ?>" alt="<?= e($post['title']) ?>">
                    <figcaption>Talabalita · <?= time_tag($post['published_at'], 'Y') ?></figcaption>
                </figure>
            <?php endif; ?>

            <div class="article-body prose">
                <?= render_guide_body($post['body']) ?>
            </div>

            <section class="article-takeaways" aria-labelledby="guide-takeaways-title">
                <h2 id="guide-takeaways-title">Quick takeaways</h2>
                <ul>
                    <?php foreach ($takeaways as $takeaway): ?>
                        <li><?= e($takeaway) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <div class="article-footer">
                <div class="article-author">
                    <span class="article-author-avatar article-author-avatar-lg">
                        <?php if (!empty($authorUser['photo'])): ?>
                            <img src="<?= e(upload_url($authorUser['photo'])) ?>" alt="">
                        <?php else: ?>
                            <?= e(initials($post['author'])) ?>
                        <?php endif; ?>
                    </span>
                    <div>
                        <strong><?= e($post['author']) ?></strong>
                        <p>Practical writing on digital projects, team collaboration, and remote work — from the team at <?= e(APP_NAME) ?>.</p>
                    </div>
                </div>
                <div class="article-actions">
                    <a class="basic primary button small" href="<?= url('/guides') ?>"><?= svg_icon('arrow-left', 'icon', 15) ?> All guides</a>
                    <button class="basic button small" type="button" data-copy="<?= e(app_url('/guides/' . $post['slug'])) ?>"><?= svg_icon('external', 'icon', 15) ?> Copy link</button>
                </div>
            </div>
        </div>

        <aside class="article-aside">
            <section class="article-facts" aria-labelledby="guide-facts-title">
                <h2 id="guide-facts-title">At a glance</h2>
                <table>
                    <tbody>
                        <tr><th scope="row">Written by</th><td><?= e($post['author']) ?></td></tr>
                        <tr><th scope="row">Published</th><td><?= time_tag($post['published_at']) ?></td></tr>
                        <tr><th scope="row">Last updated</th><td><?= time_tag($post['updated_at']) ?></td></tr>
                        <tr><th scope="row">Reading time</th><td><?= (int) $post['read_time'] ?> min read</td></tr>
                        <tr><th scope="row">Source</th><td><?= e(APP_NAME) ?> team</td></tr>
                    </tbody>
                </table>
            </section>

            <div class="aside-guides aside-guides-card">
                <h3>Keep reading</h3>
                <?php foreach ($related as $index => $item): ?>
                    <a href="<?= url('/guides/' . $item['slug']) ?>">
                        <span class="guide-number <?= e(avatar_tone($index + 5)) ?>"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <span><?= e($item['title']) ?></span>
                        <?= svg_icon('arrow', 'icon', 14) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="article-cta">
                <span class="eyebrow">Put it into practice</span>
                <h3>Need help with digital work?</h3>
                <p>Tell us what you’re trying to accomplish and we’ll discuss whether our team is a fit.</p>
                <a class="primary fluid button" href="<?= url('/contact') ?>">Discuss a project <?= svg_icon('arrow', 'icon', 16) ?></a>
                <a class="text-link" href="<?= url('/join-team') ?>">Join the team <?= svg_icon('arrow', 'icon', 14) ?></a>
            </div>
        </aside>
    </div>
</article>
