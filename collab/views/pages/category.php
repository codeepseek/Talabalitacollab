<?php
$from = $total > 0 ? (($page - 1) * 9) + 1 : 0;
$to = min($page * 9, $total);
?>
<section class="page-hero category-hero">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Find talent', 'url' => '/browse'], ['label' => $category['name']]]]); ?>

        <div class="category-hero-grid">
            <div>
                <span class="category-icon category-icon-lg"><?= svg_icon($category['icon'], 'icon', 30) ?></span>
                <h1>Hire a <?= e($category['name']) ?> Filipino VA</h1>
                <?php if ($category['tagline']): ?><p class="category-tagline"><?= e($category['tagline']) ?></p><?php endif; ?>
                <p class="category-intro"><?= e($category['intro']) ?></p>
                <div class="hero-cta-row">
                    <a class="primary button" href="<?= url('/browse?category=' . $category['slug']) ?>">Browse with filters <?= svg_icon('arrow', 'icon', 16) ?></a>
                    <a class="basic primary button" href="<?= url('/contact') ?>">Ask us for help</a>
                </div>
            </div>
            <div class="category-side-card">
                <span class="eyebrow">Quick facts</span>
                <div class="quick-stat"><strong><?= (int) $total ?></strong><span>reviewed <?= e($category['name']) ?> profiles</span></div>
                <ul class="check-list check-list-dark">
                    <li><?= svg_icon('check', 'icon', 17) ?> Every portfolio checked by a human</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Message directly — no placement fees</li>
                    <li><?= svg_icon('check', 'icon', 17) ?> Free for clients and VAs</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section category-list-section">
    <div class="app-container">
        <div class="results-toolbar results-toolbar-bare">
            <p class="results-summary">
                <?php if ($total): ?>
                    Showing <strong><?= $from ?>–<?= $to ?></strong> of <strong><?= (int) $total ?></strong> <?= e($category['name']) ?> VAs
                <?php else: ?>
                    No approved profiles in this category yet
                <?php endif; ?>
            </p>
            <a class="text-link" href="<?= url('/browse?category=' . $category['slug']) ?>">Add filters <?= svg_icon('arrow', 'icon', 15) ?></a>
        </div>

        <?php if ($profiles): ?>
            <div class="va-grid va-grid-3">
                <?php foreach ($profiles as $profile): ?>
                    <?php partial('va-card', ['profile' => $profile]); ?>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Category pages">
                    <?php if ($page > 1): ?>
                        <a class="item" href="<?= e(query_with(['page' => $page - 1])) ?>"><?= svg_icon('arrow-left', 'icon', 16) ?> Prev</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="<?= $i === $page ? 'active ' : '' ?> item" href="<?= e(query_with(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $pages): ?>
                        <a class="item" href="<?= e(query_with(['page' => $page + 1])) ?>">Next <?= svg_icon('arrow', 'icon', 16) ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon"><?= svg_icon('users', 'icon', 26) ?></span>
                <h2>This specialty is just getting started</h2>
                <p>We are reviewing new profiles. In the meantime, browse all talent or tell us what you need.</p>
                <div class="empty-actions">
                    <a class="primary button" href="<?= url('/browse') ?>">Browse all VAs</a>
                    <a class="basic primary button" href="<?= url('/contact') ?>">Contact us</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-category-guide">
    <div class="app-container category-guide-grid">
        <div>
            <span class="eyebrow">Hiring smarter</span>
            <h2>What to look for in a <?= e(strtolower($category['name'])) ?> VA</h2>
            <div class="advice-grid">
                <article class="advice-card">
                    <span class="advice-num">01</span>
                    <h3>Relevant proof</h3>
                    <p>Look for a case study close to your actual work, not just a list of tools. Ask what they personally owned and what changed.</p>
                </article>
                <article class="advice-card">
                    <span class="advice-num">02</span>
                    <h3>Communication habits</h3>
                    <p>Check their English level, response style, and time zone overlap. A great VA who communicates clearly is worth more than a cheap one you have to chase.</p>
                </article>
                <article class="advice-card">
                    <span class="advice-num">03</span>
                    <h3>A clear first test</h3>
                    <p>Start with a small paid task. It is the fastest way to see how they think, how they document work, and how they handle feedback.</p>
                </article>
            </div>
        </div>

        <aside class="category-guides-list">
            <h3>Keep reading</h3>
            <?php foreach ($guides as $index => $guide): ?>
                <a href="<?= url('/guides/' . $guide['slug']) ?>">
                    <span class="guide-number <?= e(avatar_tone($index + 3)) ?>"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <span><?= e($guide['title']) ?></span>
                    <?= svg_icon('arrow', 'icon', 15) ?>
                </a>
            <?php endforeach; ?>
            <a class="text-link" href="<?= url('/guides') ?>">All hiring guides <?= svg_icon('arrow', 'icon', 15) ?></a>
        </aside>
    </div>
</section>

<section class="section section-categories">
    <div class="app-container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Keep exploring</span>
                <h2>Other specialties</h2>
            </div>
            <a class="text-link" href="<?= url('/browse') ?>">Browse all <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
        <ul class="category-grid category-grid-compact" aria-label="Other specialties" role="list">
            <?php foreach ($otherCategories as $cat): ?>
                <li>
                    <a class="category-tile" href="<?= url('/category/' . $cat['slug']) ?>">
                        <span class="category-icon"><?= svg_icon($cat['icon'], 'icon', 22) ?></span>
                        <span class="category-info">
                            <strong><?= e($cat['name']) ?></strong>
                            <span><?= (int) $cat['va_count'] ?> <?= (int) $cat['va_count'] === 1 ? 'VA' : 'VAs' ?></span>
                        </span>
                        <?= svg_icon('chevron-right', 'icon category-arrow', 16) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section section-cta">
    <div class="app-container">
        <div class="cta-panel">
            <div class="cta-sun" aria-hidden="true"></div>
            <div class="cta-copy">
                <span class="eyebrow eyebrow-light">Free to start</span>
                <h2>Need a <?= e(strtolower($category['name'])) ?> VA you can trust?</h2>
                <p>Browse portfolios, shortlist your favorites, and send a message. No placement fees.</p>
            </div>
            <div class="cta-actions">
                <a class="yellow button" href="<?= url('/browse?category=' . $category['slug']) ?>">Browse talent <?= svg_icon('arrow', 'icon', 17) ?></a>
                <a class="basic primary button button-light" href="<?= url('/how-it-works') ?>">How it works</a>
            </div>
        </div>
    </div>
</section>
