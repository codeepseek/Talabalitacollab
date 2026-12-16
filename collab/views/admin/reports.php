<?php
$openCount = count(array_filter($reports, static fn ($r) => $r['status'] === 'open'));
?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Talent profile reports</h2>
            <p><?= $openCount ?> open · <?= count($reports) - $openCount ?> resolved</p>
        </div>
        <span class="badge badge-status badge-warning"><?= $openCount ?> need attention</span>
    </div>

    <?php if ($reports): ?>
        <div class="admin-report-list">
            <?php foreach ($reports as $report): ?>
                <article class="admin-report <?= $report['status'] === 'open' ? 'is-open' : '' ?>">
                    <div class="admin-report-main">
                        <div class="admin-report-top">
                            <div>
                                <span class="badge badge-status badge-<?= $report['status'] === 'open' ? 'danger' : 'success' ?>"><?= e(ucfirst($report['status'])) ?></span>
                                <strong><?= e($report['reason']) ?></strong>
                            </div>
                            <span class="admin-muted"><?= e(time_ago($report['created_at'])) ?></span>
                        </div>

                        <p class="admin-report-details"><?= nl2br(e($report['details'] ?? '')) ?></p>

                        <div class="admin-report-meta">
                            <span>Team application: <a href="<?= url('/admin/profiles/' . (int) $report['profile_id']) ?>"><?= e($report['profile_name']) ?></a></span>
                            <?php if (!empty($report['reporter_email'])): ?>
                                <span>Reporter: <a href="mailto:<?= e($report['reporter_email']) ?>"><?= e($report['reporter_email']) ?></a></span>
                            <?php else: ?>
                                <span>Reporter: anonymous</span>
                            <?php endif; ?>
                            <span>Received <?= time_tag($report['created_at']) ?></span>
                        </div>
                    </div>

                    <div class="admin-report-actions">
                        <a class="basic primary button small" href="<?= url('/admin/profiles/' . (int) $report['profile_id']) ?>">Open profile</a>
                        <form class="form" method="post" action="<?= url('/admin/reports/' . (int) $report['id'] . '/action') ?>">
                            <?= csrf_field() ?>
                            <button class="basic button small" type="submit"><?= svg_icon('check', 'icon', 14) ?> Mark as <?= $report['status'] === 'open' ? 'resolved' : 'open' ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('shield', 'icon', 26) ?></span>
            <h3>No reports</h3>
            <p>Nothing has been flagged. New reports will include the team profile and reporter details.</p>
        </div>
    <?php endif; ?>
</div>

<div class="admin-panel admin-panel-tips">
    <h2>When a report comes in</h2>
    <div class="admin-tip-grid">
        <div><?= svg_icon('eye', 'icon', 18) ?><p><strong>Check the claim.</strong> Open the profile and compare it with the report details before acting.</p></div>
        <div><?= svg_icon('alert', 'icon', 18) ?><p><strong>Act proportionally.</strong> A small issue may only need a note to the team member. Hide the profile if there is a safety concern.</p></div>
        <div><?= svg_icon('check', 'icon', 18) ?><p><strong>Close the loop.</strong> Mark the report resolved after action is taken, even if the profile stays up.</p></div>
    </div>
</div>
