<?php
$side = $side ?? 'visitor';
$apiBase = $apiBase ?? url('/support');
$messages = $messages ?? [];
$lastMessage = $messages ? $messages[count($messages) - 1] : null;
$lastMessageId = $lastMessage ? (int) $lastMessage['id'] : 0;
?>
<section class="live-support-chat" data-live-support data-api-base="<?= e($apiBase) ?>" data-side="<?= e($side) ?>" data-last-id="<?= $lastMessageId ?>">
    <div class="live-support-chat-head">
        <div>
            <h2>Live chat</h2>
            <p>Messages refresh automatically while this page is open.</p>
        </div>
        <span class="live-support-online"><span></span> Connected</span>
    </div>
    <div class="live-support-thread" data-support-thread aria-live="polite">
        <?php if (!$messages): ?>
            <p class="live-support-empty" data-support-empty>Say hello to start the conversation.</p>
        <?php else: ?>
            <?php foreach ($messages as $message): ?>
                <?php $mine = ($side === 'visitor' && $message['sender_type'] === 'visitor') || ($side === 'admin' && $message['sender_type'] === 'admin'); ?>
                <article class="live-support-message <?= $mine ? 'is-mine' : '' ?>" data-message-id="<?= (int) $message['id'] ?>">
                    <strong><?= e($message['sender_name']) ?></strong>
                    <p><?= nl2br(e($message['body'])) ?></p>
                    <time><?= e(time_ago($message['created_at'])) ?></time>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <p class="live-support-chat-status" data-support-chat-status role="status">You’re connected to the support conversation.</p>
    <form class="live-support-compose" data-support-chat-form>
        <?= csrf_field() ?>
        <label class="sr-only" for="support-chat-message">Your message</label>
        <textarea id="support-chat-message" name="body" rows="2" maxlength="2000" required placeholder="Write a message…"></textarea>
        <button class="primary button" type="submit"><?= svg_icon('send', 'icon', 16) ?> Send</button>
    </form>
</section>
