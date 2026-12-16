<?php
/** @var array $caseStudy */
?>
<a class="case-study-card" href="<?= url('/case-studies/' . $caseStudy['slug']) ?>">
    <span class="case-study-cover">
        <?php if (!empty($caseStudy['cover'])): ?>
            <img src="<?= e(upload_url($caseStudy['cover'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="case-study-cover-label"><?= e($caseStudy['service']) ?></span>
        <?php endif; ?>
    </span>
    <span class="case-study-body">
        <?php if (!empty($caseStudy['client_label'])): ?>
            <span class="case-study-client"><?= e($caseStudy['client_label']) ?></span>
        <?php endif; ?>
        <span class="case-study-title"><?= e($caseStudy['title']) ?></span>
        <?php if (!empty($caseStudy['service'])): ?>
            <span class="case-study-service"><?= e($caseStudy['service']) ?></span>
        <?php endif; ?>
        <span class="case-study-summary"><?= e($caseStudy['summary']) ?></span>
        <span class="case-study-more">Read case study <?= svg_icon('arrow', 'icon', 15) ?></span>
    </span>
</a>
