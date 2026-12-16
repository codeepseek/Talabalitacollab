<section class="page-hero case-study-hero">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Case studies', 'url' => '/case-studies'], ['label' => $caseStudy['title']]]]); ?>
        <div class="case-study-hero-copy">
            <?php if (!empty($caseStudy['service'])): ?>
                <span class="eyebrow"><?= e($caseStudy['service']) ?></span>
            <?php endif; ?>
            <h1><?= e($caseStudy['title']) ?></h1>
            <p class="hero-lede"><?= e($caseStudy['summary']) ?></p>
        </div>
    </div>
</section>

<section class="section case-study-detail">
    <div class="app-container case-study-detail-grid">
        <div class="case-study-sections">
            <section>
                <span class="eyebrow">The challenge</span>
                <h2>What the client needed</h2>
                <p><?= nl2br(e(trim((string) $caseStudy['challenge']))) ?></p>
            </section>
            <section>
                <span class="eyebrow">The approach</span>
                <h2>How Talabalita helped</h2>
                <p><?= nl2br(e(trim((string) $caseStudy['approach']))) ?></p>
            </section>
            <?php if (!empty($caseStudy['results'])): ?>
                <section>
                    <span class="eyebrow">The outcome</span>
                    <h2>What changed</h2>
                    <p><?= nl2br(e(trim((string) $caseStudy['results']))) ?></p>
                </section>
            <?php endif; ?>
        </div>

        <aside class="case-study-detail-aside">
            <?php if (!empty($caseStudy['cover'])): ?>
                <img class="case-study-detail-cover" src="<?= e(upload_url($caseStudy['cover'])) ?>" alt="<?= e($caseStudy['title']) ?>" fetchpriority="high">
            <?php endif; ?>
            <dl>
                <?php if (!empty($caseStudy['client_label'])): ?>
                    <div><dt>Client</dt><dd><?= e($caseStudy['client_label']) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($caseStudy['service'])): ?>
                    <div><dt>Service</dt><dd><?= e($caseStudy['service']) ?></dd></div>
                <?php endif; ?>
            </dl>
            <a class="primary button" href="<?= url('/contact') ?>">Discuss your project <?= svg_icon('arrow', 'icon', 16) ?></a>
        </aside>
    </div>
</section>

<section class="section case-study-next">
    <div class="app-container">
        <a class="text-link" href="<?= url('/case-studies') ?>"><?= svg_icon('arrow-left', 'icon', 16) ?> All case studies</a>
    </div>
</section>
