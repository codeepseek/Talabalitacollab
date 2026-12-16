<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>All guides</h2>
            <p><?= count($posts) ?> total · published and drafts</p>
        </div>
        <a class="primary button small" href="<?= url('/admin/guides/new') ?>"><?= svg_icon('plus', 'icon', 15) ?> New guide</a>
    </div>

    <?php if ($posts): ?>
        <div class="admin-table-wrap" id="admin-table">
            <table class="green ui-table">
                <caption class="sr-only">Guides</caption>
                <thead>
                    <tr>
                        <th scope="col">Guide</th>
                        <th scope="col">Author</th>
                        <th scope="col">Read time</th>
                        <th scope="col">Status</th>
                        <th scope="col">Updated</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td>
                                <div class="admin-table-profile">
                                    <a href="<?= url('/guides/' . $post['slug']) ?>" target="_blank" rel="noopener"><strong><?= e($post['title']) ?></strong></a>
                                    <small>/guides/<?= e($post['slug']) ?></small>
                                </div>
                            </td>
                            <td class="admin-muted"><?= e($post['author']) ?></td>
                            <td class="admin-nowrap admin-muted"><?= (int) $post['read_time'] ?> min</td>
                            <td><span class="badge badge-status badge-<?= $post['status'] === 'published' ? 'success' : 'muted' ?>"><?= e(ucfirst($post['status'])) ?></span></td>
                            <td class="admin-nowrap admin-muted"><time datetime="<?= e(date('c', strtotime((string) $post['updated_at']))) ?>"><?= e(time_ago($post['updated_at'])) ?></time></td>
                            <td class="admin-actions-cell">
                                <div class="admin-row-actions">
                                    <a class="basic primary button btn-xs" href="<?= url('/admin/guides/' . (int) $post['id'] . '/edit') ?>">Edit</a>
                                    <form class="form inline-form" method="post" action="<?= url('/admin/guides/' . (int) $post['id'] . '/delete') ?>" data-confirm="<?= e('Delete "' . $post['title'] . '" permanently?') ?>">
                                        <?= csrf_field() ?>
                                        <button class="link-button link-button-danger" type="submit"><?= svg_icon('trash', 'icon', 14) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('pen', 'icon', 26) ?></span>
            <h3>No guides yet</h3>
            <p>Write practical guidance to help clients scope projects and team applicants prepare for agency work.</p>
            <a class="primary button" href="<?= url('/admin/guides/new') ?>">Write a guide <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    <?php endif; ?>
</div>

<div class="admin-panel admin-panel-tips">
    <h2>How guides work</h2>
    <div class="admin-tip-grid">
        <div><?= svg_icon('pen', 'icon', 18) ?><p><strong>Markdown-lite.</strong> Use <code>## headings</code>, <code>- lists</code>, <strong>**bold**</strong>, and <code>[links](https://…)</code>. HTML is escaped automatically.</p></div>
        <div><?= svg_icon('search', 'icon', 18) ?><p><strong>Useful, not fluffy.</strong> Target a real question a client or team applicant would search for.</p></div>
        <div><?= svg_icon('eye', 'icon', 18) ?><p><strong>Draft freely.</strong> Only published guides appear on the public site.</p></div>
    </div>
</div>
