<section class="page-hero page-hero-contact">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Client support']]]); ?>
        <span class="eyebrow">Client support</span>
        <h1>Your private support session</h1>
        <p>Hi <?= e($request['name']) ?>. We’ll keep this session available in this browser.</p>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <div class="client-support-session" data-support-watch data-initial-status="<?= e($request['status']) ?>" data-status-url="<?= e(url('/support/status')) ?>">
            <?php if ($request['status'] === 'pending'): ?>
                <div class="client-support-state">
                    <span class="client-support-state-icon"><?= svg_icon('clock', 'icon', 24) ?></span>
                    <span class="client-collaboration-status">Waiting for admin approval</span>
                    <h2>Your <?= $request['mode'] === 'chat' ? 'chat' : 'video call' ?> request is in the queue.</h2>
                    <p>An administrator will review your request. This page will update once it’s approved. Keep this browser open so you can continue the session.</p>
                </div>
            <?php elseif ($request['status'] === 'approved' && $request['mode'] === 'chat'): ?>
                <?php partial('live-support-chat', [
                    'side' => 'visitor',
                    'apiBase' => url('/support'),
                    'messages' => $messages,
                ]); ?>
            <?php elseif ($request['status'] === 'approved' && $request['mode'] === 'video'): ?>
                <?php partial('live-support-call', [
                    'side' => 'visitor',
                    'apiBase' => url('/support'),
                ]); ?>
            <?php elseif ($request['status'] === 'declined'): ?>
                <div class="client-support-state">
                    <span class="client-support-state-icon"><?= svg_icon('info', 'icon', 24) ?></span>
                    <h2>This request wasn’t approved.</h2>
                    <p>You can contact our team by email or submit another request from the homepage.</p>
                    <a class="primary button" href="<?= url('/#live-support') ?>">Return to support options</a>
                </div>
            <?php else: ?>
                <div class="client-support-state">
                    <span class="client-support-state-icon"><?= svg_icon('check', 'icon', 24) ?></span>
                    <h2>This support session has ended.</h2>
                    <p>Thank you for contacting Talabalita. You can start another session from the homepage.</p>
                    <a class="primary button" href="<?= url('/#live-support') ?>">Start another request</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script src="<?= e(asset('js/live-support.js')) ?>" defer></script>
<script src="<?= e(asset('js/live-support-call.js')) ?>" defer></script>
