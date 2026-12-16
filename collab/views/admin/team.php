<?php
$tabs = [
    'all' => 'All accounts',
    'active' => 'Active',
    'suspended' => 'Disabled',
    'archived' => 'Archived',
];
$baseQuery = $q !== '' ? ['q' => $q] : [];
$statusDisplay = [
    'active' => ['Active', 'success'],
    'suspended' => ['Disabled', 'error'],
    'archived' => ['Archived', 'neutral'],
];
?>
<div class="admin-panel">
    <div class="admin-toolbar">
        <nav class="admin-tabs" aria-label="Team account status">
            <?php foreach ($tabs as $key => $label): ?>
                <a class="<?= $status === $key ? 'is-active' : '' ?>" href="<?= e(query_with(array_merge($baseQuery, ['status' => $key === 'all' ? null : $key, 'page' => null]))) ?>">
                    <?= e($label) ?>
                    <span><?= (int) ($counts[$key] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="form admin-search" method="get" action="<?= url('/admin/team') ?>">
            <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <span class="search-bar-icon"><?= svg_icon('search', 'icon', 17) ?></span>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or email" aria-label="Search team accounts">
            <button class="basic primary button small" type="submit">Search</button>
        </form>
    </div>

    <?php if ($accounts): ?>
        <div class="admin-table-wrap">
            <table class="green ui-table">
                <caption class="sr-only">Team account access</caption>
                <thead>
                    <tr>
                        <th scope="col">Team member</th>
                        <th scope="col">Profile</th>
                        <th scope="col">Account access</th>
                        <th scope="col">Joined</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $account): ?>
                        <?php [$statusLabel, $statusClass] = $statusDisplay[$account['status']] ?? ['Unknown', 'muted']; ?>
                        <tr>
                            <td>
                                <div class="admin-person">
                                    <span class="msg-avatar <?= e(avatar_tone((int) $account['id'])) ?>">
                                        <?php if (!empty($account['photo'])): ?>
                                            <img src="<?= e(upload_url($account['photo'])) ?>" alt="">
                                        <?php else: ?>
                                            <?= e(initials($account['name'])) ?>
                                        <?php endif; ?>
                                    </span>
                                    <div>
                                        <strong><?= e($account['name']) ?></strong>
                                        <span><?= e($account['email']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($account['profile_id'])): ?>
                                    <?php [$profileLabel] = status_meta($account['profile_status']); ?>
                                    <a class="text-link" href="<?= url('/admin/profiles/' . (int) $account['profile_id']) ?>">Manage profile</a>
                                    <span class="admin-muted"><?= e($profileLabel) ?></span>
                                <?php else: ?>
                                    <span class="admin-muted">No profile</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-status badge-<?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                            <td class="admin-nowrap admin-muted"><?= time_tag($account['created_at']) ?></td>
                            <td class="admin-actions-cell">
                                <?php if ($account['status'] === 'active'): ?>
                                    <form class="form inline-form" method="post" action="<?= url('/admin/team/' . (int) $account['id'] . '/action') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="disable">
                                        <button class="basic button btn-xs" type="submit">Disable access</button>
                                    </form>
                                <?php elseif ($account['status'] === 'suspended'): ?>
                                    <form class="form inline-form" method="post" action="<?= url('/admin/team/' . (int) $account['id'] . '/action') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="enable">
                                        <button class="basic primary button btn-xs" type="submit">Enable access</button>
                                    </form>
                                <?php else: ?>
                                    <form class="form inline-form" method="post" action="<?= url('/admin/team/' . (int) $account['id'] . '/action') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="restore">
                                        <button class="basic primary button btn-xs" type="submit">Restore</button>
                                    </form>
                                <?php endif; ?>

                                <?php if (in_array($account['status'], ['active', 'suspended'], true)): ?>
                                    <form class="form inline-form" method="post" action="<?= url('/admin/team/' . (int) $account['id'] . '/action') ?>" data-confirm="Archive this account? Sign-in will be blocked and the public profile hidden. The account and its data will be retained and can be restored.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="archive">
                                        <button class="basic button btn-xs" type="submit">Archive</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination pagination-admin" aria-label="Team account pages">
                <?php if ($page > 1): ?>
                    <a class="page-link" href="<?= e(query_with(['page' => $page - 1])) ?>"><?= svg_icon('arrow-left', 'icon', 15) ?> Prev</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a class="page-link <?= $i === $page ? 'is-active' : '' ?>" href="<?= e(query_with(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?>
                    <a class="page-link" href="<?= e(query_with(['page' => $page + 1])) ?>">Next <?= svg_icon('arrow', 'icon', 15) ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('users', 'icon', 26) ?></span>
            <h3>No team accounts found</h3>
            <p><?= $q !== '' || $status !== 'all' ? 'No accounts match these filters.' : 'Team accounts will appear here when someone registers.' ?></p>
            <?php if ($q !== '' || $status !== 'all'): ?>
                <a class="basic primary button" href="<?= url('/admin/team') ?>">Clear filters</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
