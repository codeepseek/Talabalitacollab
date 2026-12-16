<div class="admin-columns admin-columns-editor">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Team stories</h2>
                <p>Articles shared by team members. Published articles appear on the public Insights page.</p>
            </div>
        </div>

        <?php if ($articles): ?>
            <div class="client-messages">
                <?php foreach ($articles as $article): ?>
                    <article class="client-message">
                        <div class="client-message-head">
                            <span class="msg-avatar msg-avatar-lg"><?= e(initials($article['author_name'])) ?></span>
                            <div class="client-message-from">
                                <strong><?= e($article['title']) ?></strong>
                                <span>By <?= e($article['author_name']) ?> · <?= e(time_ago($article['created_at'])) ?></span>
                            </div>
                            <div class="client-message-meta">
                                <span class="chip chip-sm <?= $article['status'] === 'published' ? 'chip-success' : '' ?>"><?= e(ucfirst($article['status'])) ?></span>
                            </div>
                        </div>
                        <div class="client-message-actions">
                            <?php if ($article['status'] === 'published'): ?>
                                <form class="form" method="post" action="<?= url('/admin/articles/' . (int) $article['id'] . '/action') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="hide">
                                    <button class="basic button small" type="submit">Hide</button>
                                </form>
                            <?php else: ?>
                                <form class="form" method="post" action="<?= url('/admin/articles/' . (int) $article['id'] . '/action') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="publish">
                                    <button class="basic primary button small" type="submit">Publish</button>
                                </form>
                            <?php endif; ?>
                            <form class="form inline-form" method="post" action="<?= url('/admin/articles/' . (int) $article['id'] . '/action') ?>" data-confirm="Delete this article?">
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
                <span class="empty-icon"><?= svg_icon('pen', 'icon', 26) ?></span>
                <h3>No team insights yet</h3>
                <p>Articles submitted by team members will appear here for moderation.</p>
            </div>
        <?php endif; ?>
    </section>
</div>
