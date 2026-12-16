<?php
$pendingCount = count(array_filter($requests, static fn ($request) => $request['status'] === 'pending'));
$approvedCount = count(array_filter($requests, static fn ($request) => $request['status'] === 'approved'));
?>
<div class="admin-stat-grid live-support-stats">
    <article class="admin-stat-card"><span>Waiting for approval</span><strong><?= $pendingCount ?></strong></article>
    <article class="admin-stat-card"><span>Active sessions</span><strong><?= $approvedCount ?></strong></article>
</div>

<section class="admin-panel live-support-queue">
    <div class="admin-panel-head">
        <div>
            <h2>Visitor requests</h2>
            <p>Approve a request before the visitor can start a private chat or video call.</p>
        </div>
    </div>
    <?php if ($requests): ?>
        <div class="admin-inbox">
            <?php foreach ($requests as $supportRequest): ?>
                <article class="admin-inbox-item">
                    <div class="admin-inbox-head">
                        <div class="admin-inbox-from">
                            <strong><?= e($supportRequest['name']) ?></strong>
                            <a href="mailto:<?= e($supportRequest['email']) ?>"><?= e($supportRequest['email']) ?></a>
                        </div>
                        <span class="badge badge-status badge-muted"><?= e(ucfirst($supportRequest['status'])) ?></span>
                    </div>
                    <div class="admin-inbox-to">
                        Request: <strong><?= $supportRequest['mode'] === 'chat' ? 'Live chat' : 'Video call' ?></strong>
                        · Received <?= e(time_ago($supportRequest['created_at'])) ?>
                        <?php if (!empty($supportRequest['approved_by_name'])): ?> · Approved by <?= e($supportRequest['approved_by_name']) ?><?php endif; ?>
                    </div>
                    <div class="admin-inbox-actions">
                        <a class="primary button small" href="<?= url('/admin/live-support/' . (int) $supportRequest['id']) ?>">
                            <?= $supportRequest['status'] === 'pending' ? 'Review request' : 'Open session' ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('chat', 'icon', 26) ?></span>
            <h3>No visitor requests</h3>
            <p>New chat and video-call requests will appear here for approval.</p>
        </div>
    <?php endif; ?>
</section>
