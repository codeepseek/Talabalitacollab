<section class="testimonial-page">
    <div class="app-container testimonial-container testimonial-thanks">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Thank you']]]); ?>
        <div class="thanks-card">
            <span class="thanks-icon"><?= svg_icon('check', 'icon', 30) ?></span>
            <span class="eyebrow">Thank you</span>
            <h1>Your testimonial is on its way.</h1>
            <p>We have received your feedback for <strong><?= e($profile['name']) ?></strong>. It will appear on their profile after they review and approve it.</p>
            <div class="thanks-profile">
                <span class="testimonial-profile-avatar <?= e(avatar_tone((int) $profile['id'])) ?>"><?= e(initials($profile['name'])) ?></span>
                <div>
                    <strong><?= e($profile['name']) ?></strong>
                    <p><?= e($profile['headline']) ?></p>
                </div>
            </div>
            <div class="thanks-actions">
                <a class="primary button" href="<?= url('/va/' . $profile['slug']) ?>">View profile <?= svg_icon('arrow', 'icon', 16) ?></a>
                <a class="basic primary button" href="<?= url('/browse') ?>">Browse more VAs</a>
            </div>
        </div>
    </div>
</section>
