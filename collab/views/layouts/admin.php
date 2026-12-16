<?php
/** @var string $content */
$user = $user ?? current_user();
$adminBadges = $adminBadges ?? ['pending' => 0, 'reports' => 0, 'messages' => 0, 'contact_messages' => 0, 'support_pending' => 0];
$activeNav = $activeNav ?? '';
$adminTitle = $adminTitle ?? 'Admin';
$adminSubtitle = $adminSubtitle ?? '';
$flashes = $flashes ?? [];
$messageBadge = (int) $adminBadges['messages'] + (int) $adminBadges['contact_messages'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? ($adminTitle . ' — ' . APP_NAME)) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <?php partial('fonts'); ?>
    <?php partial('styles'); ?>
</head>
<body class="admin-body" x-data="{ dashOpen: false }" :class="{ 'dash-open': dashOpen }" @keydown.escape.window="dashOpen = false">
<a class="skip-link" href="#admin-main">Skip to content</a>

<div class="dash-overlay" @click="dashOpen = false" x-show="dashOpen" x-cloak></div>

<div class="dash-shell admin-shell">
    <aside class="dash-sidebar admin-sidebar" id="dash-sidebar">
        <a class="brand brand-light dash-brand" href="<?= url('/') ?>"><?php partial('logo'); ?></a>

        <div class="dash-user">
            <span class="dash-avatar admin-avatar">
                <?php if (!empty($user['photo'])): ?>
                    <img src="<?= e(upload_url($user['photo'])) ?>" alt="">
                <?php else: ?>
                    <?= e(initials($user['name'])) ?>
                <?php endif; ?>
            </span>
            <div class="dash-user-meta">
                <strong><?= e($user['name']) ?></strong>
                <span class="admin-role">Agency administrator</span>
            </div>
        </div>

        <nav class="dash-nav" aria-label="Admin">
            <a class="<?= $activeNav === 'overview' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'overview' ? 'aria-current="page"' : '' ?> href="<?= url('/admin') ?>">
                <?= svg_icon('chart', 'icon', 19) ?><span>Overview</span>
            </a>
            <a class="<?= $activeNav === 'messages' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'messages' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/messages') ?>">
                <?= svg_icon('mail', 'icon', 19) ?><span>Project inquiries</span>
                <?php if ($messageBadge > 0): ?><span class="nav-badge"><?= $messageBadge ?></span><?php endif; ?>
            </a>
            <a class="<?= $activeNav === 'live-support' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'live-support' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/live-support') ?>">
                <?= svg_icon('chat', 'icon', 19) ?><span>Live support</span>
                <?php if ($adminBadges['support_pending'] > 0): ?><span class="nav-badge"><?= (int) $adminBadges['support_pending'] ?></span><?php endif; ?>
            </a>
            <a class="<?= $activeNav === 'profiles' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'profiles' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/profiles') ?>">
                <?= svg_icon('users', 'icon', 19) ?><span>Team applications</span>
                <?php if ($adminBadges['pending'] > 0): ?><span class="nav-badge"><?= (int) $adminBadges['pending'] ?></span><?php endif; ?>
            </a>
            <a class="<?= $activeNav === 'team' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'team' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/team') ?>">
                <?= svg_icon('users', 'icon', 19) ?><span>Team accounts</span>
            </a>
            <a class="<?= $activeNav === 'categories' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'categories' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/categories') ?>">
                <?= svg_icon('grid', 'icon', 19) ?><span>Talent categories</span>
            </a>
            <a class="<?= $activeNav === 'guides' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'guides' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/guides') ?>">
                <?= svg_icon('pen', 'icon', 19) ?><span>Agency guides</span>
            </a>
            <a class="<?= $activeNav === 'case-studies' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'case-studies' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/case-studies') ?>">
                <?= svg_icon('briefcase', 'icon', 19) ?><span>Case studies</span>
            </a>
            <a class="<?= $activeNav === 'reports' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'reports' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/reports') ?>">
                <?= svg_icon('flag', 'icon', 19) ?><span>Talent reports</span>
                <?php if ($adminBadges['reports'] > 0): ?><span class="nav-badge"><?= (int) $adminBadges['reports'] ?></span><?php endif; ?>
            </a>
            <a class="<?= $activeNav === 'sponsors' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'sponsors' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/sponsors') ?>">
                <?= svg_icon('users', 'icon', 19) ?><span>Partners</span>
            </a>
            <a class="<?= $activeNav === 'rewards' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'rewards' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/rewards') ?>">
                <?= svg_icon('award', 'icon', 19) ?><span>Team rewards</span>
            </a>
            <a class="<?= $activeNav === 'articles' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'articles' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/articles') ?>">
                <?= svg_icon('pen', 'icon', 19) ?><span>Team stories</span>
            </a>
            <a class="<?= $activeNav === 'settings' ? 'is-active' : '' ?>" @click="dashOpen = false" <?= $activeNav === 'settings' ? 'aria-current="page"' : '' ?> href="<?= url('/admin/settings') ?>">
                <?= svg_icon('user', 'icon', 19) ?><span>Account &amp; site settings</span>
            </a>
        </nav>

        <div class="dash-sidebar-foot">
            <a href="<?= url('/') ?>" target="_blank" rel="noopener">
                <?= svg_icon('external', 'icon', 17) ?> View site
            </a>
            <form class="form" method="post" action="<?= url('/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button"><?= svg_icon('logout', 'icon', 17) ?> Log out</button>
            </form>
        </div>
    </aside>

    <main class="dash-main" id="admin-main">
        <header class="dash-topbar">
            <button class="icon button dash-menu" type="button" aria-controls="dash-sidebar" @click="dashOpen = !dashOpen" :aria-expanded="dashOpen.toString()">
                <?= svg_icon('menu', 'icon', 21) ?><span class="sr-only">Open menu</span>
            </button>
            <div class="dash-title">
                <h1><?= e($adminTitle) ?></h1>
                <?php if ($adminSubtitle): ?><p><?= e($adminSubtitle) ?></p><?php endif; ?>
            </div>
            <a class="basic primary button small dash-topbar-cta" href="<?= url('/') ?>" target="_blank" rel="noopener">
                <?= svg_icon('external', 'icon', 16) ?> <span>View site</span>
            </a>
        </header>

        <div class="dash-content admin-content">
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
