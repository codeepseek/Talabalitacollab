<?php
$unreadSite = count(array_filter($siteMessages, static fn ($m) => !$m['is_read']));
$unreadContact = count(array_filter($contactMessages, static fn ($m) => !$m['is_read']));
?>
<div class="admin-message-columns">
    <section class="admin-panel" id="site-messages">
        <div class="admin-panel-head">
            <div>
                <h2>Project inquiries</h2>
                <p><?= count($siteMessages) ?> total · <?= $unreadSite ?> unread · submitted through the project inquiry form</p>
            </div>
            <span class="badge badge-status badge-muted"><?= count($siteMessages) ?></span>
        </div>

        <?php if ($siteMessages): ?>
            <div class="admin-inbox">
                <?php foreach ($siteMessages as $message): ?>
                    <article class="admin-inbox-item <?= !$message['is_read'] ? 'is-unread' : '' ?>">
                        <div class="admin-inbox-head">
                            <span class="msg-avatar"><?= e(initials($message['name'])) ?></span>
                            <div class="admin-inbox-from">
                                <strong><?= e($message['name']) ?><?= !$message['is_read'] ? '<span class="unread-dot" title="Unread"></span>' : '' ?></strong>
                                <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                            </div>
                            <span class="admin-inbox-time"><?= e(time_ago($message['created_at'])) ?></span>
                        </div>
                        <?php if (!empty($message['subject'])): ?>
                            <h3><?= e($message['subject']) ?></h3>
                        <?php endif; ?>
                        <?php if (!empty($message['pricing_service']) || !empty($message['pricing_estimate'])): ?>
                            <div class="admin-inbox-pricing">
                                <?= svg_icon('calculator', 'icon', 14) ?>
                                <div>
                                    <strong>
                                        <?= e($message['pricing_service'] ?: 'Pricing estimate') ?>
                                        <?= !empty($message['pricing_package']) ? ' · ' . e($message['pricing_package']) : '' ?>
                                    </strong>
                                    <?php if (!empty($message['pricing_estimate'])): ?>
                                        <span class="admin-inbox-pricing-amount">₱<?= number_format((int) $message['pricing_estimate']) ?><?= ($message['pricing_unit'] ?? '') === 'month' ? '/month' : '' ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($message['pricing_addons'])): ?>
                                        <small>Extras: <?= e($message['pricing_addons']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="admin-inbox-body"><?= nl2br(e($message['message'])) ?></div>
                        <div class="admin-inbox-actions">
                            <a class="primary button small" href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: ' . ($message['subject'] ?: 'Your message via Talabalita')) ?>"><?= svg_icon('mail', 'icon', 14) ?> Reply by email</a>
                            <?php if (!$message['is_read']): ?>
                                <form class="form" method="post" action="<?= url('/admin/messages/site/' . (int) $message['id'] . '/read') ?>" hx-post="<?= url('/admin/messages/site/' . (int) $message['id'] . '/read') ?>" hx-target="#site-messages" hx-select="#site-messages" hx-swap="outerHTML">
                                    <?= csrf_field() ?>
                                    <button class="basic button small" type="submit"><?= svg_icon('check', 'icon', 14) ?> Mark read</button>
                                </form>
                            <?php endif; ?>
                            <span class="muted-small">Received <?= time_tag($message['created_at'], 'M j, Y g:ia') ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state-dash">
                <span class="empty-icon"><?= svg_icon('mail', 'icon', 26) ?></span>
                <h3>No project inquiries yet</h3>
                <p>Requests sent through the agency inquiry form will appear here.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-panel" id="client-messages">
        <div class="admin-panel-head">
            <div>
                <h2>Historical profile messages</h2>
                <p><?= count($contactMessages) ?> total · <?= $unreadContact ?> unread · from the previous directory</p>
            </div>
            <span class="badge badge-status badge-muted"><?= count($contactMessages) ?></span>
        </div>

        <?php if ($contactMessages): ?>
            <div class="admin-inbox">
                <?php foreach ($contactMessages as $message): ?>
                    <article class="admin-inbox-item <?= !$message['is_read'] ? 'is-unread' : '' ?>">
                        <div class="admin-inbox-head">
                            <span class="msg-avatar <?= e(avatar_tone((int) $message['id'])) ?>"><?= e(initials($message['name'])) ?></span>
                            <div class="admin-inbox-from">
                                <strong><?= e($message['name']) ?><?= !$message['is_read'] ? '<span class="unread-dot" title="Unread"></span>' : '' ?></strong>
                                <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                            </div>
                            <span class="admin-inbox-time"><?= e(time_ago($message['created_at'])) ?></span>
                        </div>

                        <div class="admin-inbox-to">
                            Applicant: <a href="<?= url('/admin/profiles/' . (int) $message['profile_id']) ?>"><?= e($message['va_name']) ?></a>
                            <?php if (!empty($message['company'])): ?> · <?= e($message['company']) ?><?php endif; ?>
                            <?php if (!empty($message['budget'])): ?> · <span class="budget-pill"><?= e($message['budget']) ?></span><?php endif; ?>
                        </div>

                        <div class="admin-inbox-body"><?= nl2br(e($message['message'])) ?></div>

                        <div class="admin-inbox-actions">
                            <a class="primary button small" href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: your message via Talabalita') ?>"><?= svg_icon('mail', 'icon', 14) ?> Reply by email</a>
                            <?php if (!$message['is_read']): ?>
                                <form class="form" method="post" action="<?= url('/admin/messages/contact/' . (int) $message['id'] . '/read') ?>" hx-post="<?= url('/admin/messages/contact/' . (int) $message['id'] . '/read') ?>" hx-target="#client-messages" hx-select="#client-messages" hx-swap="outerHTML">
                                    <?= csrf_field() ?>
                                    <button class="basic button small" type="submit"><?= svg_icon('check', 'icon', 14) ?> Mark read</button>
                                </form>
                            <?php endif; ?>
                            <span class="muted-small">Received <?= time_tag($message['created_at'], 'M j, Y g:ia') ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state-dash">
                <span class="empty-icon"><?= svg_icon('send', 'icon', 26) ?></span>
                <h3>No historical messages</h3>
                <p>Direct messages from the former talent directory appear here if any remain.</p>
            </div>
        <?php endif; ?>
    </section>
</div>
