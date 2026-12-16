<section class="page-hero">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Guides']]]); ?>
        <span class="eyebrow">Talabalita guides</span>
        <h1>Practical guides for better digital work</h1>
        <p>Explore guidance on working with Filipino talent, coordinating remote projects, and building effective online operations.</p>
        <ul class="check-list check-list-light hero-points">
            <li><?= svg_icon('check', 'icon', 16) ?> Practical ideas for client and team collaboration</li>
            <li><?= svg_icon('check', 'icon', 16) ?> Guidance for remote and digital workflows</li>
            <li><?= svg_icon('check', 'icon', 16) ?> Clear, useful information from Talabalita</li>
        </ul>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <?php if ($posts): ?>
            <div class="guide-grid guide-grid-all">
                <?php foreach ($posts as $index => $post): ?>
                    <a class="guide-card <?= $index === 0 ? 'guide-card-featured' : '' ?>" data-reveal href="<?= url('/guides/' . $post['slug']) ?>">
                        <?php if (upload_exists($post['cover'] ?? null)): ?>
                            <span class="guide-cover <?= e(avatar_tone($index + 1)) ?>">
                                <img class="guide-cover-img" src="<?= e(upload_url($post['cover'])) ?>" alt="" loading="lazy">
                                <span class="guide-cover-label">Talabalita guide</span>
                            </span>
                        <?php endif; ?>
                        <span class="guide-body">
                            <span class="guide-meta"><?= (int) $post['read_time'] ?> min read · <?= time_tag($post['published_at']) ?></span>
                            <strong><?= e($post['title']) ?></strong>
                            <span class="guide-excerpt"><?= e($post['excerpt']) ?></span>
                            <span class="text-link">Read the guide <?= svg_icon('arrow', 'icon', 15) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>Guides are on the way</h2>
                <p>We are preparing practical resources for digital projects, agency collaboration, and remote work. Check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-cta">
    <div class="app-container">
        <div class="cta-panel">
            <div class="cta-sun" aria-hidden="true"></div>
            <div class="cta-copy">
                <span class="eyebrow eyebrow-light">Put it into practice</span>
                <h2>Have digital work you want to move forward?</h2>
                <p>Tell us what you need and we’ll follow up about project fit, scope, and next steps.</p>
            </div>
            <div class="cta-actions">
                <a class="yellow button" href="<?= url('/contact') ?>">Discuss a project <?= svg_icon('arrow', 'icon', 17) ?></a>
                <a class="basic primary button button-light" href="<?= url('/join-team') ?>">Join the team <?= svg_icon('arrow', 'icon', 17) ?></a>
            </div>
        </div>
    </div>
</section>
