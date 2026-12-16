<?php
$status = $profile['status'];
$checkLinks = [
    '/dashboard/profile', '/dashboard/profile', '/dashboard/profile', '/dashboard/profile',
    '/dashboard/profile', '/dashboard/skills', '/dashboard/portfolio', '/dashboard/testimonials', '/dashboard/profile',
];
$firstName = explode(' ', $user['name'])[0];
?>
<?php if ($status === 'approved'): ?>
    <div class="dash-status-card dash-status-approved">
        <span class="dash-status-icon"><?= svg_icon('check', 'icon', 24) ?></span>
        <div class="dash-status-body">
            <span class="eyebrow">Application approved</span>
            <h2>Your application is in our talent roster, <?= e($firstName) ?>.</h2>
            <p>This is not a project offer. We’ll contact you if a client brief matches your experience and availability.</p>
        </div>
    </div>
<?php elseif ($status === 'pending'): ?>
    <div class="dash-status-card dash-status-pending">
        <span class="dash-status-icon"><?= svg_icon('clock', 'icon', 24) ?></span>
        <div class="dash-status-body">
            <span class="eyebrow">In review</span>
            <h2>Your application is with our team.</h2>
            <p>We review experience and work samples for potential project fit. We may contact you with follow-up questions.</p>
        </div>
    </div>
<?php elseif ($status === 'rejected'): ?>
    <div class="dash-status-card dash-status-rejected">
        <span class="dash-status-icon"><?= svg_icon('alert', 'icon', 24) ?></span>
        <div class="dash-status-body">
            <span class="eyebrow">Needs changes</span>
            <h2>Almost there — a few things to fix.</h2>
            <p>Read the note from our team above, update your profile, and submit it again. You do not need to start over.</p>
            <a class="primary button small" href="<?= url('/dashboard/profile') ?>">Edit my profile <?= svg_icon('arrow', 'icon', 15) ?></a>
        </div>
    </div>
<?php else: ?>
    <div class="dash-status-card dash-status-draft">
        <span class="dash-status-icon"><?= svg_icon('spark', 'icon', 24) ?></span>
        <div class="dash-status-body">
            <span class="eyebrow">Draft profile</span>
            <h2>Your application is not submitted yet.</h2>
            <p>Finish the basics, add relevant work samples, and submit your details for review. You are <strong><?= (int) $completeness['percent'] ?>%</strong> of the way there.</p>
            <div class="green ui-progress"><div class="bar"><div class="ui-progress" style="width: <?= (int) $completeness['percent'] ?>%"></div></div></div>
            <div class="dash-status-buttons">
                <a class="basic primary button small" href="<?= url('/dashboard/profile') ?>">Continue editing</a>
                <?php if ($completeness['percent'] >= 50): ?>
                    <form class="form" method="post" action="<?= url('/dashboard/submit') ?>">
                        <?= csrf_field() ?>
                        <button class="primary button small" type="submit">Submit for review <?= svg_icon('arrow', 'icon', 15) ?></button>
                    </form>
                <?php else: ?>
                    <span class="muted-small">Reach 50% to submit for review.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="dash-stat-grid">
    <a class="dash-stat" href="<?= url('/dashboard/messages') ?>">
        <span class="dash-stat-icon"><?= svg_icon('mail', 'icon', 20) ?></span>
        <div><strong><?= (int) $counts['messages_total'] ?></strong><span>Project messages</span></div>
        <?php if ($counts['messages_unread'] > 0): ?><span class="stat-flag"><?= (int) $counts['messages_unread'] ?> new</span><?php endif; ?>
    </a>
    <a class="dash-stat" href="<?= url('/dashboard/portfolio') ?>">
        <span class="dash-stat-icon"><?= svg_icon('briefcase', 'icon', 20) ?></span>
        <div><strong><?= (int) $counts['portfolio'] ?></strong><span>Case studies</span></div>
    </a>
</div>

<div class="dash-columns">
    <section class="dash-card">
        <div class="dash-card-head">
            <div>
                <h2>Application checklist</h2>
                <p>Small additions make a big difference.</p>
            </div>
            <span class="percent-pill"><?= (int) $completeness['percent'] ?>%</span>
        </div>

        <div class="green ui-progress"><div class="bar"><div class="ui-progress" style="width: <?= (int) $completeness['percent'] ?>%"></div></div></div>

        <ul class="checklist">
            <?php foreach ($completeness['checks'] as $index => $check): ?>
                <li class="<?= $check['done'] ? 'is-done' : '' ?>">
                    <span class="checklist-mark"><?= $check['done'] ? svg_icon('check', 'icon', 15) : '<span></span>' ?></span>
                    <span class="checklist-label"><?= e($check['label']) ?></span>
                    <?php if ($check['done']): ?>
                        <span class="checklist-points">+<?= (int) $check['points'] ?></span>
                    <?php else: ?>
                        <a class="checklist-link" href="<?= url($checkLinks[$index] ?? '/dashboard/profile') ?>">Add <?= svg_icon('arrow', 'icon', 13) ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="dash-card">
        <div class="dash-card-head">
            <div>
                <h2>Recent messages</h2>
                <p>Messages related to potential work opportunities.</p>
            </div>
            <a class="text-link text-link-sm" href="<?= url('/dashboard/messages') ?>">All messages</a>
        </div>

        <?php if ($recentMessages): ?>
            <div class="message-list-compact">
                <?php foreach ($recentMessages as $message): ?>
                    <a class="message-compact <?= !$message['is_read'] ? 'is-unread' : '' ?>" href="<?= url('/dashboard/messages') ?>">
                        <span class="msg-avatar"><?= e(initials($message['name'])) ?></span>
                        <span class="msg-compact-body">
                            <span class="msg-compact-top">
                                <strong><?= e($message['name']) ?></strong>
                                <small><?= e(time_ago($message['created_at'])) ?></small>
                            </span>
                            <span class="msg-snippet"><?= e(excerpt_text($message['message'], 90)) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="inline-empty">
                <?= svg_icon('mail', 'icon', 22) ?>
                <p>No project messages yet. If we have an opportunity to discuss, it will appear here.</p>
            </div>
        <?php endif; ?>

        <div class="dash-quick-links">
            <a href="<?= url('/dashboard/profile') ?>"><?= svg_icon('user', 'icon', 17) ?> Edit application</a>
            <a href="<?= url('/dashboard/portfolio/new') ?>"><?= svg_icon('plus', 'icon', 17) ?> Add work sample</a>
        </div>
    </section>
</div>

<?php if ($status === 'pending' || $status === 'approved'): ?>
    <div class="dash-note">
        <?= svg_icon('info', 'icon', 18) ?>
        <p><?= $status === 'pending' ? 'You can update your application while it is in review.' : 'Keep your experience, availability, and work samples current for future opportunities.' ?></p>
    </div>
<?php endif; ?>
