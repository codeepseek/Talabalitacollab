<div class="admin-columns admin-columns-editor">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Appreciation rewards</h2>
                <p>Record a thank-you payment for a team contributor, then mark it paid when sent.</p>
            </div>
        </div>

        <div class="viewer-summary">
            <div><strong><?= number_format($totalAmount, 2) ?></strong><span>Total awarded</span></div>
            <div><strong><?= number_format($paidAmount, 2) ?></strong><span>Paid</span></div>
            <div><strong><?= number_format($pendingAmount, 2) ?></strong><span>Pending</span></div>
        </div>

        <?php if ($rewards): ?>
            <div class="client-messages">
                <?php foreach ($rewards as $reward): ?>
                    <article class="client-message">
                        <div class="client-message-head">
                            <span class="msg-avatar msg-avatar-lg"><?= e(initials($reward['va_name'])) ?></span>
                            <div class="client-message-from">
                                <strong><?= e($reward['va_name']) ?> — <?= e(number_format((float) $reward['amount'], 2)) ?> <?= e($reward['currency']) ?></strong>
                                <span><?= !empty($reward['note']) ? e($reward['note']) : 'No note' ?></span>
                                <span class="muted-small">Awarded by <?= e($reward['awarded_by_name'] ?? 'Admin') ?> · <?= e(time_ago($reward['created_at'])) ?></span>
                                <?php if (!empty($reward['admin_message'])): ?>
                                    <span class="reward-msg reward-msg-admin">You asked: <?= e($reward['admin_message']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($reward['va_reply'])): ?>
                                    <span class="reward-msg reward-msg-va">Team member replied: <?= e($reward['va_reply']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($reward['payment_details'])): ?>
                                    <span class="reward-msg reward-msg-private">Payment details (private): <?= e($reward['payment_details']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="client-message-meta">
                                <span class="chip chip-sm <?= $reward['status'] === 'paid' ? 'chip-success' : '' ?>"><?= e(ucfirst($reward['status'])) ?></span>
                            </div>
                        </div>
                        <div class="client-message-actions">
                            <?php if ($reward['status'] === 'pending'): ?>
                                <form class="form" method="post" action="<?= url('/admin/rewards/' . (int) $reward['id'] . '/action') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="paid">
                                    <button class="basic primary button small" type="submit">Mark as paid</button>
                                </form>
                            <?php else: ?>
                                <form class="form" method="post" action="<?= url('/admin/rewards/' . (int) $reward['id'] . '/action') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="pending">
                                    <button class="basic button small" type="submit">Undo paid</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!empty($reward['va_slug'])): ?>
                            <?php endif; ?>
                            <form class="form inline-form" method="post" action="<?= url('/admin/rewards/' . (int) $reward['id'] . '/action') ?>" data-confirm="Remove this reward record?">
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
                <span class="empty-icon"><?= svg_icon('award', 'icon', 26) ?></span>
                <h3>No rewards recorded</h3>
                <p>Use the form to record a thank-you payment for a team contributor.</p>
            </div>
        <?php endif; ?>
    </section>

    <aside class="admin-side-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Award a reward</h2></div></div>

            <form class="form" method="post" action="<?= url('/admin/rewards/award') ?>">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="reward-va">Team contributor</label>
                    <select id="reward-va" name="user_id" required>
                        <option value="">Choose a team contributor…</option>
                        <?php foreach ($vas as $va): ?>
                            <option value="<?= (int) $va['id'] ?>"><?= e($va['name']) ?> — <?= e($va['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="reward-amount">Amount</label>
                        <input type="number" id="reward-amount" name="amount" required min="0.01" step="0.01" placeholder="e.g. 500">
                    </div>
                    <div class="field">
                        <label for="reward-currency">Currency</label>
                        <input type="text" id="reward-currency" name="currency" value="PHP" maxlength="3" required>
                    </div>
                </div>

                <div class="field">
                    <label for="reward-note">Note <span>(optional)</span></label>
                    <textarea id="reward-note" name="note" rows="3" maxlength="1000" placeholder="e.g. Thank you for supporting a team project."></textarea>
                </div>

                <div class="field">
                    <label for="reward-message">Message to the team member <span>(optional)</span></label>
                    <textarea id="reward-message" name="admin_message" rows="3" maxlength="2000" placeholder="e.g. Congratulations! Please tell me your preferred payment method so I can send this."></textarea>
                    <p class="field-hint">The team member sees this in their Rewards page and can reply there.</p>
                </div>

                <div class="field">
                    <label for="reward-payment">Payment details <span>(private — only admins see this)</span></label>
                    <textarea id="reward-payment" name="payment_details" rows="2" maxlength="2000" placeholder="e.g. GCash number, PayPal email, bank account — noted from your chat."></textarea>
                </div>

                <button class="primary fluid button" type="submit">Record reward</button>
            </form>
        </section>

        <section class="admin-panel admin-panel-tips">
            <h2>Important</h2>
            <ul class="tip-list">
                <li><?= svg_icon('check', 'icon', 15) ?> Rewards are voluntary thank-you gifts, never pay-to-work.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Recording a reward does not send money; follow the agreed internal payout process.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Mark it paid once you have sent it.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Request only the details needed to arrange the reward through the approved process.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Payment details you record stay private to admins.</li>
            </ul>
        </section>
    </aside>
</div>
