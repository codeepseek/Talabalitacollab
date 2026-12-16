<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <h2>Who viewed your profile</h2>
            <p>When a client opens your public page, it shows up here. Repeat visits from the same browser are grouped within 30 minutes.</p>
        </div>
        <span class="percent-pill"><?= (int) $totalViews ?> total</span>
    </div>

    <div class="viewer-summary">
        <div><strong><?= (int) $totalViews ?></strong><span>Total views</span></div>
        <div><strong><?= (int) $uniqueViews ?></strong><span>Unique visitors</span></div>
    </div>

    <?php if (!$viewers): ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('eye', 'icon', 26) ?></span>
            <h3>No views yet</h3>
            <p>Share your public profile link with clients. Once someone opens it, you will see them here.</p>
            <a class="primary button" href="<?= url('/va/' . $profile['slug']) ?>" target="_blank" rel="noopener">View my public profile <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    <?php else: ?>
        <div class="client-messages">
            <?php foreach ($viewers as $view): ?>
                <?php $isRegistered = !empty($view['viewer_id']) && !empty($view['viewer_name']); ?>
                <article class="client-message">
                    <div class="client-message-head">
                        <span class="msg-avatar msg-avatar-lg <?= e(avatar_tone((int) ($view['viewer_id'] ?? crc32($view['visitor_key'])))) ?>">
                            <?= $isRegistered ? e(initials($view['viewer_name'])) : '?' ?>
                        </span>
                        <div class="client-message-from">
                            <strong><?= $isRegistered ? e($view['viewer_name']) : 'A client' ?></strong>
                            <span><?= $isRegistered ? 'Registered member' : 'Guest visitor — no account needed' ?></span>
                        </div>
                        <div class="client-message-meta">
                            <span><?= e(time_ago($view['created_at'])) ?></span>
                            <span class="chip chip-sm"><?= $isRegistered ? 'Registered' : 'Guest' ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="dash-note">
    <?= svg_icon('shield', 'icon', 18) ?>
    <p>Viewers are shown only to you. Clients stay anonymous unless they log in — we never show their email or personal details.</p>
</div>
