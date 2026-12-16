<section class="page-hero case-studies-hero">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Case studies']]]); ?>
        <div class="case-studies-intro">
            <span class="eyebrow">Our work</span>
            <h1>Case studies</h1>
            <p class="hero-lede">Client challenges, the work Talabalita coordinated, and outcomes we’re able to share.</p>
        </div>
    </div>
</section>

<section class="section case-studies-list">
    <div class="app-container">
        <?php if ($caseStudies): ?>
            <div class="case-study-grid">
                <?php foreach ($caseStudies as $caseStudy): ?>
                    <?php partial('case-study-card', ['caseStudy' => $caseStudy]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="case-studies-empty">
                <h2>No published case studies yet</h2>
                <p>Contact us to discuss the kind of work your business needs.</p>
                <a class="primary button" href="<?= url('/contact') ?>">Discuss your project <?= svg_icon('arrow', 'icon', 16) ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>
