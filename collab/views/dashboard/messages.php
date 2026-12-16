<?php $unread = count(array_filter($messages, static fn ($m) => !$m['is_read'])); ?>
<div class="dash-card" id="messages-panel">
    <div class="dash-card-head">
        <div>
            <h2>Client messages</h2>
            <p><?= count($messages) ?> total · <?= $unread ?> unread</p>
        </div>
        <?php if ($unread > 0): ?>
            <form class="form" method="post" action="<?= url('/dashboard/messages/read') ?>" hx-post="<?= url('/dashboard/messages/read') ?>" hx-target="#messages-panel" hx-select="#messages-panel" hx-swap="outerHTML">
                <?= csrf_field() ?>
                <button class="basic primary button small" type="submit"><?= svg_icon('check', 'icon', 15) ?> Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($messages): ?>
        <div class="client-messages">
            <?php foreach ($messages as $message): ?>
                <article class="client-message <?= !$message['is_read'] ? 'is-unread' : '' ?>">
                    <div class="client-message-head">
                        <span class="msg-avatar msg-avatar-lg"><?= e(initials($message['name'])) ?></span>
                        <div class="client-message-from">
                            <strong><?= e($message['name']) ?><?= !$message['is_read'] ? '<span class="unread-dot" title="Unread"></span>' : '' ?></strong>
                            <span>
                                <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                                <?php if (!empty($message['company'])): ?> · <?= e($message['company']) ?><?php endif; ?>
                            </span>
                        </div>
                        <div class="client-message-meta">
                            <span><?= e(time_ago($message['created_at'])) ?></span>
                            <?php if (!empty($message['budget'])): ?><span class="budget-pill"><?= e($message['budget']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="client-message-body">
                        <?= nl2br(e($message['message'])) ?>
                    </div>
                    <?php if (!empty($message['reply_body'])): ?>
                        <div class="message-reply">
                            <strong><?= svg_icon('check', 'icon', 14) ?> You replied <?= e(time_ago($message['replied_at'])) ?></strong>
                            <p><?= nl2br(e($message['reply_body'])) ?></p>
                            <?php if (!empty($message['reply_token'])): ?>
                                <a class="text-link text-link-sm" href="<?= url('/reply/' . e($message['reply_token'])) ?>" target="_blank" rel="noopener">View client reply page <?= svg_icon('external', 'icon', 13) ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="client-message-actions">
                        <details class="reply-details">
                            <summary class="primary button small"><?= svg_icon('mail', 'icon', 15) ?> <?= !empty($message['reply_body']) ? 'Edit reply' : 'Reply here' ?></summary>
                            <form class="form" method="post" action="<?= url('/dashboard/messages/reply/' . (int) $message['id']) ?>" hx-post="<?= url('/dashboard/messages/reply/' . (int) $message['id']) ?>" hx-target="#messages-panel" hx-select="#messages-panel" hx-swap="outerHTML">
                                <?= csrf_field() ?>
                                <label class="sr-only" for="reply-<?= (int) $message['id'] ?>">Your reply</label>
                                <textarea id="reply-<?= (int) $message['id'] ?>" name="body" rows="4" maxlength="5000" required placeholder="Write your reply to <?= e(explode(' ', $message['name'])[0]) ?>…"><?= e($message['reply_body'] ?? '') ?></textarea>
                                <button class="primary button small" type="submit">Send reply</button>
                            </form>
                        </details>
                        <a class="basic primary button small" href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: your message via Talabalita') ?>"><?= svg_icon('external', 'icon', 14) ?> Reply by email</a>
                        <?php if (!empty($message['company'])): ?><span class="muted-small">From <?= e($message['company']) ?></span><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('mail', 'icon', 26) ?></span>
            <h3>No messages yet</h3>
            <p>Messages about potential project opportunities or team coordination will appear here.</p>
            <a class="primary button" href="<?= url('/dashboard/profile') ?>">Update application details <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    <?php endif; ?>
</div>

<div class="dash-note">
    <?= svg_icon('shield', 'icon', 18) ?>
    <p>Clients choose whether to share a budget. Never send money, equipment, or verification codes to a client. If a message feels suspicious, report it.</p>
</div>
