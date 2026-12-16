<?php
$tabs = [
    'all' => 'All',
    'pending' => 'Pending',
    'approved' => 'Approved',
    'draft' => 'Drafts',
    'rejected' => 'Needs changes',
    'hidden' => 'Hidden',
];
$baseQuery = $q !== '' ? ['q' => $q] : [];
?>
<div class="admin-panel">
    <div class="admin-toolbar">
        <nav class="admin-tabs" aria-label="Profile status">
            <?php foreach ($tabs as $key => $label): ?>
                <a class="<?= $status === $key ? 'is-active' : '' ?>" href="<?= e(query_with(array_merge($baseQuery, ['status' => $key === 'all' ? null : $key, 'page' => null]))) ?>">
                    <?= e($label) ?>
                    <span><?= (int) ($counts[$key] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="form admin-search" method="get" action="<?= url('/admin/profiles') ?>" hx-get="" hx-target="#admin-table" hx-select="#admin-table" hx-swap="outerHTML" hx-trigger="change, submit">
            <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <span class="search-bar-icon"><?= svg_icon('search', 'icon', 17) ?></span>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, or headline" aria-label="Search profiles">
            <button class="basic primary button small" type="submit">Search</button>
        </form>
    </div>

    <?php if ($profiles): ?>
        <div class="admin-table-wrap" id="admin-table">
            <table class="green ui-table">
                <caption class="sr-only">Team applications</caption>
                <thead>
                    <tr>
                        <th scope="col">Applicant</th>
                        <th scope="col">Experience</th>
                        <th scope="col">Preferred rate</th>
                        <th scope="col">Status</th>
                        <th scope="col">Updated</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($profiles as $profile): ?>
                        <?php $statusInfo = status_meta($profile['status']); ?>
                        <tr>
                            <td>
                                <div class="admin-person">
                                    <span class="msg-avatar <?= e(avatar_tone((int) $profile['id'])) ?>">
                                        <?php if (!empty($profile['photo'])): ?>
                                            <img src="<?= e(upload_url($profile['photo'])) ?>" alt="">
                                        <?php else: ?>
                                            <?= e(initials($profile['name'])) ?>
                                        <?php endif; ?>
                                    </span>
                                    <div>
                                        <strong><?= e($profile['name']) ?></strong>
                                        <span><?= e($profile['email']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="admin-table-profile">
                                    <span><?= e(excerpt_text($profile['headline'], 70)) ?></span>
                                    <small><?= e($profile['category_name'] ?? 'No category') ?></small>
                                </div>
                            </td>
                            <td class="admin-nowrap"><?= e(rate_display($profile['hourly_rate_min'], $profile['hourly_rate_max'])) ?></td>
                            <td>
                                <span class="badge badge-status badge-<?= e($statusInfo[1]) ?>"><?= e($statusInfo[0]) ?></span>
                                <?php if (!empty($profile['is_featured'])): ?><span class="badge badge-featured badge-xs"><?= svg_icon('spark', 'icon', 11) ?> Featured</span><?php endif; ?>
                            </td>
                            <td class="admin-nowrap admin-muted"><time datetime="<?= e(date('c', strtotime((string) $profile['updated_at']))) ?>"><?= e(time_ago($profile['updated_at'])) ?></time></td>
                            <td class="admin-actions-cell">
                                <a class="basic primary button btn-xs" href="<?= url('/admin/profiles/' . (int) $profile['id']) ?>">Review</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination pagination-admin" aria-label="Profile pages">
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
            <h3>No profiles found</h3>
            <p><?= $q !== '' ? 'Nothing matches “' . e($q) . '”. Try a different search.' : 'Profiles will appear here as team applications are reviewed.' ?></p>
            <a class="basic primary button" href="<?= url('/admin/profiles') ?>">Clear filters</a>
        </div>
    <?php endif; ?>
</div>
