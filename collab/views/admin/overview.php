<?php
$statCards = [
    ['label' => 'Unread project inquiries', 'value' => (int) $stats['messages_unread'], 'sub' => (int) $stats['site_messages_total'] . ' total inquiries', 'icon' => 'mail', 'href' => '/admin/messages#site-messages'],
    ['label' => 'Team applications to review', 'value' => (int) $stats['pending_profiles'], 'sub' => (int) $stats['total_profiles'] . ' total applications', 'icon' => 'clock', 'href' => '/admin/profiles?status=pending'],
    ['label' => 'Approved talent profiles', 'value' => (int) $stats['approved_profiles'], 'sub' => 'Available in the agency talent pool', 'icon' => 'users', 'href' => '/admin/profiles?status=approved'],
    ['label' => 'Published agency guides', 'value' => (int) $stats['published_guides'], 'sub' => 'Helpful resources for clients and talent', 'icon' => 'pen', 'href' => '/admin/guides'],
];
?>
<div class="admin-stat-grid">
    <?php foreach ($statCards as $card): ?>
        <a class="admin-stat-card" href="<?= url($card['href']) ?>">
            <span class="admin-stat-icon"><?= svg_icon($card['icon'], 'icon', 20) ?></span>
            <span class="admin-stat-value"><?= $card['value'] ?></span>
            <span class="admin-stat-label"><?= e($card['label']) ?></span>
            <span class="admin-stat-sub"><?= e($card['sub']) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="admin-columns">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Team applications to review</h2>
                <p>New applications waiting for your decision.</p>
            </div>
            <a class="text-link text-link-sm" href="<?= url('/admin/profiles?status=pending') ?>">View all <?= svg_icon('arrow', 'icon', 14) ?></a>
        </div>

        <?php if ($pending): ?>
            <div class="admin-queue">
                <?php foreach ($pending as $profile): ?>
                    <a class="admin-queue-item" href="<?= url('/admin/profiles/' . (int) $profile['id']) ?>">
                        <span class="msg-avatar <?= e(avatar_tone((int) $profile['id'])) ?>"><?= e(initials($profile['name'])) ?></span>
                        <span class="admin-queue-body">
                            <strong><?= e($profile['name']) ?></strong>
                            <span><?= e($profile['headline']) ?></span>
                            <span class="admin-queue-meta"><?= e($profile['category_name'] ?? 'No category') ?> · updated <?= e(time_ago($profile['updated_at'])) ?></span>
                        </span>
                        <span class="badge badge-status badge-warning">Review</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="inline-empty">
                <?= svg_icon('check', 'icon', 22) ?>
                <p>All caught up. No team applications are waiting for review.</p>
            </div>
        <?php endif; ?>
    </section>

    <div class="admin-side-stack">
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Recent project inquiries</h2>
                    <p><?= (int) $stats['messages_unread'] ?> unread · <?= (int) $stats['site_messages_total'] ?> total</p>
                </div>
                <a class="text-link text-link-sm" href="<?= url('/admin/messages') ?>">Open inbox</a>
            </div>

            <?php if ($messages): ?>
                <div class="admin-mini-list">
                    <?php foreach ($messages as $message): ?>
                        <a href="<?= url('/admin/messages#site-messages') ?>" class="admin-mini-item <?= !$message['is_read'] ? 'is-unread' : '' ?>">
                            <div class="admin-mini-top">
                                <strong><?= e($message['name']) ?></strong>
                                <span><?= e(time_ago($message['created_at'])) ?></span>
                            </div>
                            <p><?= e($message['subject'] ?: excerpt_text($message['message'], 80)) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted-small">New client project inquiries will appear here.</p>
            <?php endif; ?>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Open talent reports</h2>
                    <p><?= (int) $stats['open_reports'] ?> unresolved</p>
                </div>
                <a class="text-link text-link-sm" href="<?= url('/admin/reports') ?>">View reports</a>
            </div>

            <?php if ($reports): ?>
                <div class="admin-mini-list">
                    <?php foreach ($reports as $report): ?>
                        <a href="<?= url('/admin/reports') ?>" class="admin-mini-item">
                            <div class="admin-mini-top">
                                <strong><?= e($report['profile_name']) ?></strong>
                                <span><?= e(time_ago($report['created_at'])) ?></span>
                            </div>
                            <p><?= e($report['reason']) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="inline-empty inline-empty-compact">
                    <?= svg_icon('shield', 'icon', 20) ?>
                    <p>No open reports. Nothing has been flagged for review.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>At a glance</h2></div>
            </div>
            <div class="admin-glance">
                <div><span>Pending team applications</span><strong><?= (int) $stats['pending_profiles'] ?></strong></div>
                <div><span>Client inquiries</span><strong><?= (int) $stats['site_messages_total'] ?></strong></div>
                <div><span>Agency guides published</span><strong><?= (int) $stats['published_guides'] ?></strong></div>
            </div>
        </section>
    </div>
</div>
