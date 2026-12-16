<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <h2>Appreciation rewards</h2>
            <p>Optional recognition from the Talabalita team for people who support shared work and team collaboration.</p>
        </div>
    </div>

    <div class="viewer-summary">
        <div><strong><?= number_format($total, 2) ?></strong><span>Total awarded</span></div>
        <div><strong><?= number_format($paid, 2) ?></strong><span>Paid out</span></div>
    </div>

    <?php if (!$rewards): ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('award', 'icon', 26) ?></span>
            <h3>No rewards yet</h3>
            <p>Recognition is optional and separate from any agreed project compensation. There is nothing you need to do to request a reward.</p>
        </div>
    <?php else: ?>
        <div class="client-messages">
            <?php foreach ($rewards as $reward): ?>
                <article class="client-message">
                    <div class="client-message-head">
                        <span class="msg-avatar msg-avatar-lg"><?= svg_icon('award', 'icon', 20) ?></span>
                        <div class="client-message-from">
                            <strong><?= e(number_format((float) $reward['amount'], 2)) ?> <?= e($reward['currency']) ?></strong>
                            <span><?= !empty($reward['note']) ? e($reward['note']) : 'Thank you for being part of Talabalita.' ?></span>
                            <?php if (!empty($reward['admin_message'])): ?>
                                <span class="reward-msg reward-msg-admin">Message from the team: <?= e($reward['admin_message']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($reward['va_reply'])): ?>
                                <span class="reward-msg reward-msg-va">Your reply: <?= e($reward['va_reply']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="client-message-meta">
                            <span class="chip chip-sm <?= $reward['status'] === 'paid' ? 'chip-success' : '' ?>"><?= e(ucfirst($reward['status'])) ?></span>
                            <span><?= e(time_ago($reward['created_at'])) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($reward['admin_message'])): ?>
                        <details class="reply-details reward-reply">
                            <summary class="basic primary button small"><?= $reward['va_reply'] ? 'Edit reply' : 'Reply to the team' ?></summary>
                            <form class="form" method="post" action="<?= url('/dashboard/rewards/' . (int) $reward['id'] . '/reply') ?>">
                                <?= csrf_field() ?>
                                <label class="sr-only" for="reward-reply-<?= (int) $reward['id'] ?>">Your reply</label>
                                <textarea id="reward-reply-<?= (int) $reward['id'] ?>" name="reply" rows="4" maxlength="2000" required placeholder="e.g. My GCash number is 09…"><?= e($reward['va_reply'] ?? '') ?></textarea>
                                <button class="primary button small" type="submit">Send reply</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="dash-note">
    <?= svg_icon('shield', 'icon', 18) ?>
    <p>Optional recognition is separate from project compensation. Discuss the scope and engagement terms with Talabalita before accepting project work.</p>
</div>
