<?php
/** @var string $content */
$user = $user ?? current_user();
$profile = $profile ?? null;
$completeness = $completeness ?? ['percent' => 0, 'checks' => []];
$activeNav = $activeNav ?? '';
$dashTitle = $dashTitle ?? 'Team portal';
$dashSubtitle = $dashSubtitle ?? '';
$flashes = $flashes ?? [];
$counts = $profile ? dash_counts((int) $profile['id'], (int) ($user['id'] ?? 0)) : ['messages_unread' => 0, 'chat_unread' => 0];

$notifications = [];
$notificationUnread = 0;
if (!empty($user['id'])) {
    $nStmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8');
    $nStmt->execute([(int) $user['id']]);
    $notifications = $nStmt->fetchAll();

    $uStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $uStmt->execute([(int) $user['id']]);
    $notificationUnread = (int) $uStmt->fetchColumn();
}
$status = status_meta($profile['status'] ?? 'draft');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? ($dashTitle . ' — ' . APP_NAME)) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <?php partial('fonts'); ?>
    <?php partial('styles'); ?>
</head>
<body class="dash-body" x-data="{ dashOpen: false }" :class="{ 'dash-open': dashOpen }" @keydown.escape.window="dashOpen = false">
<a class="skip-link" href="#dash-main">Skip to content</a>

<div class="dash-overlay" @click="dashOpen = false" x-show="dashOpen" x-cloak></div>

<div class="dash-shell">
    <aside class="dash-sidebar" id="dash-sidebar">
        <a class="brand brand-light dash-brand" href="<?= url('/') ?>"><?php partial('logo'); ?></a>

        <div class="dash-user">
            <span class="dash-avatar <?= e(avatar_tone((int) $profile['id'])) ?>">
                <?php if (!empty($profile['photo'])): ?>
                    <img src="<?= e(upload_url($profile['photo'])) ?>" alt="">
                <?php else: ?>
                    <?= e(initials($user['name'])) ?>
                <?php endif; ?>
            </span>
            <div class="dash-user-meta">
                <strong><?= e($user['name']) ?></strong>
                <span class="status-pill status-<?= e($status[1]) ?>"><?= e($status[0]) ?></span>
            </div>
        </div>

        <nav class="dash-nav" aria-label="Dashboard">
            <a class="<?= $activeNav === 'overview' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'overview' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard') ?>">
                <?= svg_icon('chart', 'icon', 19) ?><span>Overview</span>
            </a>
            <a class="<?= $activeNav === 'profile' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'profile' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/profile') ?>">
                <?= svg_icon('user', 'icon', 19) ?><span>Application profile</span>
            </a>
            <a class="<?= $activeNav === 'skills' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'skills' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/skills') ?>">
                <?= svg_icon('spark', 'icon', 19) ?><span>Skills</span>
            </a>
            <a class="<?= $activeNav === 'portfolio' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'portfolio' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/portfolio') ?>">
                <?= svg_icon('briefcase', 'icon', 19) ?><span>Work samples</span>
            </a>
            <a class="<?= $activeNav === 'certificates' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'certificates' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/certificates') ?>">
                <?= svg_icon('award', 'icon', 19) ?><span>Credentials</span>
            </a>
            <a class="<?= $activeNav === 'articles' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'articles' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/articles') ?>">
                <?= svg_icon('pen', 'icon', 19) ?><span>Insights</span>
            </a>
            <a class="<?= $activeNav === 'messages' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'messages' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/messages') ?>">
                <?= svg_icon('mail', 'icon', 19) ?><span>Project messages</span>
                <?php if ($counts['messages_unread'] > 0): ?>
                    <span class="nav-badge"><?= (int) $counts['messages_unread'] ?></span>
                <?php endif; ?>
            </a>
            <a class="<?= $activeNav === 'community' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'community' ? 'aria-current="page"' : '' ?> href="<?= url('/dashboard/community') ?>">
                <?= svg_icon('users', 'icon', 19) ?><span>Team community</span>
                <span class="nav-badge" data-chat-nav-badge <?= ($counts['chat_unread'] ?? 0) > 0 ? '' : 'hidden' ?>><?= (int) ($counts['chat_unread'] ?? 0) ?></span>
            </a>
        </nav>

        <div class="dash-progress">
            <div class="dash-progress-head">
                <span>Application completeness</span>
                <strong><?= (int) $completeness['percent'] ?>%</strong>
            </div>
            <div class="green ui-progress"><div class="bar"><div class="ui-progress" style="width: <?= (int) $completeness['percent'] ?>%"></div></div></div>
            <p>Complete applications give our team a clearer view of your experience.</p>
        </div>

        <div class="dash-sidebar-foot">
            <a href="<?= url('/dashboard/profile') ?>">
                <?= svg_icon('user', 'icon', 17) ?> Update application
            </a>
            <form class="form" method="post" action="<?= url('/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button"><?= svg_icon('logout', 'icon', 17) ?> Log out</button>
            </form>
        </div>
    </aside>

    <main class="dash-main" id="dash-main">
        <header class="dash-topbar">
            <button class="icon button dash-menu" type="button" aria-controls="dash-sidebar" @click="dashOpen = !dashOpen" :aria-expanded="dashOpen.toString()">
                <?= svg_icon('menu', 'icon', 21) ?><span class="sr-only">Open menu</span>
            </button>
            <div class="dash-title">
                <h1><?= e($dashTitle) ?></h1>
                <?php if ($dashSubtitle): ?><p><?= e($dashSubtitle) ?></p><?php endif; ?>
            </div>

            <details class="notif-menu">
                <summary class="notif-trigger" aria-label="Notifications">
                    <?= svg_icon('bell', 'icon', 19) ?>
                    <?php if ($notificationUnread > 0): ?><span class="notif-count"><?= (int) $notificationUnread ?></span><?php endif; ?>
                </summary>
                <div class="notif-panel">
                    <div class="notif-head">
                        <strong>Notifications</strong>
                        <?php if ($notificationUnread > 0): ?>
                            <form class="form inline-form" method="post" action="<?= url('/dashboard/notifications/read') ?>">
                                <?= csrf_field() ?>
                                <button class="text-link text-link-sm" type="submit">Mark all read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if (!$notifications): ?>
                        <p class="muted-small">Nothing yet.</p>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <a class="notif-item <?= $notification['is_read'] ? '' : 'is-unread' ?>" href="<?= url('/dashboard/notifications/' . (int) $notification['id'] . '/read?to=' . rawurlencode((string) ($notification['link'] ?? '/dashboard'))) ?>">
                                <span class="notif-icon"><?= svg_icon($notification['type'] === 'reward' ? 'award' : 'info', 'icon', 16) ?></span>
                                <span>
                                    <strong><?= e($notification['title']) ?></strong>
                                    <small><?= e(excerpt_text((string) ($notification['body'] ?? ''), 90)) ?></small>
                                    <small><time datetime="<?= e(date('c', strtotime((string) $notification['created_at']))) ?>"><?= e(time_ago($notification['created_at'])) ?></time></small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </details>

            <a class="basic primary button small dash-topbar-cta" href="<?= url('/dashboard/profile') ?>">
                <?= svg_icon('user', 'icon', 16) ?> <span>Update application</span>
            </a>
        </header>

        <?php if ($profile['status'] === 'rejected' && !empty($profile['rejection_note'])): ?>
            <div class="dash-alert">
                <?= svg_icon('alert', 'icon', 20) ?>
                <div>
                    <strong>Changes requested by our team</strong>
                    <p><?= e($profile['rejection_note']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="dash-content">
            <?php if ($flashes): ?>
                <?php foreach ($flashes as $flash): ?>
                    <div class="message alert alert-<?= e($flash['type']) ?>" role="status" x-data="{ open: true }" x-show="open" x-transition @click="open = false">
                        <?= svg_icon($flash['type'] === 'error' ? 'alert' : ($flash['type'] === 'success' ? 'check' : 'info'), 'icon', 18) ?>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>
</div>

<button class="icon button back-to-top" type="button" data-back-to-top aria-label="Back to top"><?= svg_icon('arrow-up', 'icon', 18) ?></button>

<?php partial('scripts'); ?>
</body>
</html>
