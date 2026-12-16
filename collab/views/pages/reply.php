<section class="section">
    <div class="app-container narrow-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Your reply']]]); ?>
        <div class="panel reply-panel">
            <span class="eyebrow">Your private reply link</span>
            <h1>Message to <?= e($message['va_name']) ?></h1>
            <p class="muted">Only you can open this page. Keep the link private.</p>

            <div class="reply-thread">
                <div class="reply-block">
                    <span class="reply-label">Your message · <?= time_tag($message['created_at']) ?></span>
                    <p><?= nl2br(e($message['message'])) ?></p>
                </div>

                <?php if (!empty($message['reply_body'])): ?>
                    <div class="reply-block reply-block-va">
                        <span class="reply-label">Reply from <?= e($message['va_name']) ?> · <?= time_tag($message['replied_at']) ?></span>
                        <p><?= nl2br(e($message['reply_body'])) ?></p>
                    </div>
                <?php else: ?>
                    <div class="reply-block reply-block-pending">
                        <span class="reply-label">No reply yet</span>
                        <p><?= e($message['va_name']) ?> hasn't replied through Talabalita yet. Bookmark this link and check back — you don't need an account.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="reply-actions">
                <a class="basic primary button" href="<?= url('/va/' . e($message['va_slug'])) ?>">View <?= e($message['va_name']) ?>'s profile</a>
                <a class="text-link" href="<?= url('/') ?>">Back to Talabalita</a>
            </div>
        </div>
    </div>
</section>
