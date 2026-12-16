<p class="live-support-back"><a class="text-link" href="<?= url('/admin/live-support') ?>"><?= svg_icon('arrow-left', 'icon', 15) ?> All live support requests</a></p>

<section class="admin-panel live-support-request-detail">
    <div class="admin-panel-head">
        <div>
            <h2><?= e($request['name']) ?></h2>
            <p><a href="mailto:<?= e($request['email']) ?>"><?= e($request['email']) ?></a> · <?= $request['mode'] === 'chat' ? 'Live chat' : 'Video call' ?></p>
        </div>
        <span class="badge badge-status badge-muted"><?= e(ucfirst($request['status'])) ?></span>
    </div>

    <?php if ($request['status'] === 'pending'): ?>
        <p>The visitor is waiting for approval. Approve to open their requested support mode, or decline the request.</p>
        <div class="admin-inbox-actions">
            <form method="post" action="<?= url('/admin/live-support/' . (int) $request['id'] . '/action') ?>">
                <?= csrf_field() ?>
                <button class="primary button" type="submit" name="action" value="approve">Approve request</button>
            </form>
            <form method="post" action="<?= url('/admin/live-support/' . (int) $request['id'] . '/action') ?>">
                <?= csrf_field() ?>
                <button class="basic button" type="submit" name="action" value="decline">Decline</button>
            </form>
        </div>
    <?php elseif ($request['status'] === 'approved' && $request['mode'] === 'chat'): ?>
        <?php partial('live-support-chat', [
            'side' => 'admin',
            'apiBase' => url('/admin/live-support/' . (int) $request['id']),
            'messages' => $messages,
        ]); ?>
        <form class="live-support-close-form" method="post" action="<?= url('/admin/live-support/' . (int) $request['id'] . '/action') ?>">
            <?= csrf_field() ?>
            <button class="basic button small" type="submit" name="action" value="close">Close session</button>
        </form>
    <?php elseif ($request['status'] === 'approved' && $request['mode'] === 'video'): ?>
        <?php partial('live-support-call', [
            'side' => 'admin',
            'apiBase' => url('/admin/live-support/' . (int) $request['id']),
        ]); ?>
        <form class="live-support-close-form" method="post" action="<?= url('/admin/live-support/' . (int) $request['id'] . '/action') ?>">
            <?= csrf_field() ?>
            <button class="basic button small" type="submit" name="action" value="close">Close session</button>
        </form>
    <?php elseif ($request['status'] === 'declined'): ?>
        <p>This request was declined. No chat or video connection was opened.</p>
    <?php else: ?>
        <p>This support session is closed.</p>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/live-support.js')) ?>" defer></script>
<script src="<?= e(asset('js/live-support-call.js')) ?>" defer></script>
