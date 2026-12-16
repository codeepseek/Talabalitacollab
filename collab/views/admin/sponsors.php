<div class="admin-columns admin-columns-editor">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Agency partners</h2>
                <p>Manage partner names and links associated with the agency.</p>
            </div>
            <a class="text-link text-link-sm" href="<?= url('/') ?>" target="_blank" rel="noopener">View homepage <?= svg_icon('external', 'icon', 14) ?></a>
        </div>

        <?php if ($sponsors): ?>
            <div class="client-messages">
                <?php foreach ($sponsors as $sponsor): ?>
                    <article class="client-message">
                        <div class="client-message-head">
                            <span class="msg-avatar msg-avatar-lg"><?= e(initials($sponsor['name'])) ?></span>
                            <div class="client-message-from">
                                <strong><?= e($sponsor['name']) ?></strong>
                                <span><a href="<?= e($sponsor['url']) ?>" target="_blank" rel="noopener nofollow"><?= e($sponsor['url']) ?></a></span>
                                <?php if (!empty($sponsor['description'])): ?><span class="muted-small"><?= e($sponsor['description']) ?></span><?php endif; ?>
                                <span class="muted-small">Order: <?= (int) $sponsor['sort_order'] ?> · <?= (int) $sponsor['is_active'] ? 'Visible' : 'Hidden' ?></span>
                            </div>
                            <div class="client-message-meta">
                                <span class="chip chip-sm <?= (int) $sponsor['is_active'] ? 'chip-success' : '' ?>"><?= (int) $sponsor['is_active'] ? 'Active' : 'Hidden' ?></span>
                            </div>
                        </div>
                        <div class="client-message-actions">
                            <details class="reply-details">
                                <summary class="basic primary button small"><?= svg_icon('pen', 'icon', 14) ?> Edit</summary>
                                <form class="form" method="post" action="<?= url('/admin/sponsors') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $sponsor['id'] ?>">
                                    <div class="field">
                                        <label for="sname-<?= (int) $sponsor['id'] ?>">Name</label>
                                        <input type="text" id="sname-<?= (int) $sponsor['id'] ?>" name="name" value="<?= e($sponsor['name']) ?>" required maxlength="120">
                                    </div>
                                    <div class="field">
                                        <label for="surl-<?= (int) $sponsor['id'] ?>">Website URL</label>
                                        <input type="url" id="surl-<?= (int) $sponsor['id'] ?>" name="url" value="<?= e($sponsor['url']) ?>" required maxlength="255">
                                    </div>
                                    <div class="field">
                                        <label for="sdesc-<?= (int) $sponsor['id'] ?>">Description</label>
                                        <textarea id="sdesc-<?= (int) $sponsor['id'] ?>" name="description" rows="3" maxlength="300" placeholder="A trusted organization we work with."><?= e($sponsor['description'] ?? '') ?></textarea>
                                        <p class="field-hint">Shown on the homepage carousel. Max 300 characters.</p>
                                    </div>
                                    <div class="field">
                                        <label for="sorder-<?= (int) $sponsor['id'] ?>">Sort order</label>
                                        <input type="number" id="sorder-<?= (int) $sponsor['id'] ?>" name="sort_order" value="<?= (int) $sponsor['sort_order'] ?>">
                                    </div>
                                    <button class="primary button small" type="submit">Save changes</button>
                                </form>
                            </details>
                            <form class="form" method="post" action="<?= url('/admin/sponsors/' . (int) $sponsor['id'] . '/action') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <button class="basic button small" type="submit"><?= (int) $sponsor['is_active'] ? 'Hide' : 'Show' ?></button>
                            </form>
                            <form class="form inline-form" method="post" action="<?= url('/admin/sponsors/' . (int) $sponsor['id'] . '/action') ?>" data-confirm="Remove this partner?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <button class="link-button link-button-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state-dash">
                <span class="empty-icon"><?= svg_icon('users', 'icon', 26) ?></span>
                <h3>No partners yet</h3>
                <p>Add a partner using the form to include it in your site listings.</p>
            </div>
        <?php endif; ?>
    </section>

    <aside class="admin-side-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Add a partner</h2></div></div>

            <form class="form" method="post" action="<?= url('/admin/sponsors') ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="new-sponsor-name">Name</label>
                    <input type="text" id="new-sponsor-name" name="name" required maxlength="120" placeholder="e.g. Talabalita Partner">
                </div>
                <div class="field">
                    <label for="new-sponsor-url">Website URL</label>
                    <input type="url" id="new-sponsor-url" name="url" required maxlength="255" placeholder="https://example.com">
                </div>
                <div class="field">
                    <label for="new-sponsor-description">Description</label>
                    <textarea id="new-sponsor-description" name="description" rows="3" maxlength="300" placeholder="A trusted organization we work with."></textarea>
                    <p class="field-hint">Max 300 characters.</p>
                </div>
                <div class="field">
                    <label for="new-sponsor-order">Sort order</label>
                    <input type="number" id="new-sponsor-order" name="sort_order" value="0">
                    <p class="field-hint">Lower numbers appear first.</p>
                </div>
                <button class="primary fluid button" type="submit">Add partner</button>
            </form>
        </section>

        <section class="admin-panel admin-panel-tips">
            <h2>Tips</h2>
            <ul class="tip-list">
                <li><?= svg_icon('check', 'icon', 15) ?> Only active partners are available to display on the site.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Each slide shows a website preview, your description, and an Explore button.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Descriptions help visitors understand who they are working with.</li>
            </ul>
        </section>
    </aside>
</div>
