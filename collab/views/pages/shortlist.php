<section class="page-hero page-hero-compact">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Shortlist']]]); ?>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Your shortlist</span>
                <h1>VAs worth a second look</h1>
                <p>Saved profiles stay in this browser session. Send a message when you are ready — no account needed.</p>
            </div>
            <div class="result-count">
                <strong><?= count($profiles) ?></strong>
                <span><?= count($profiles) === 1 ? 'saved profile' : 'saved profiles' ?></span>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <?php if ($profiles): ?>
            <div class="va-grid va-grid-3">
                <?php foreach ($profiles as $profile): ?>
                    <?php partial('va-card', ['profile' => $profile]); ?>
                <?php endforeach; ?>
            </div>

            <div class="shortlist-note">
                <?= svg_icon('info', 'icon', 18) ?>
                <p>Your shortlist is stored in this browser session for privacy. Refreshing the page keeps it; closing the browser may clear it. VAs do not see who saved them.</p>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state-large">
                <span class="empty-icon"><?= svg_icon('bookmark', 'icon', 28) ?></span>
                <h2>Your shortlist is empty</h2>
                <p>Tap the bookmark on any profile to keep it here while you compare.</p>
                <div class="empty-actions">
                    <a class="primary button" href="<?= url('/browse') ?>">Browse talent <?= svg_icon('arrow', 'icon', 16) ?></a>
                    <a class="basic primary button" href="<?= url('/guides') ?>">Read hiring guides</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
