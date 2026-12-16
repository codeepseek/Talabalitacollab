<?php
$side = $side ?? 'visitor';
$apiBase = $apiBase ?? url('/support');
?>
<section class="live-support-call" data-live-support-call data-api-base="<?= e($apiBase) ?>" data-side="<?= e($side) ?>" data-csrf="<?= e(csrf_token()) ?>">
    <div class="live-support-chat-head">
        <div>
            <h2>Video call</h2>
            <p>Audio and video connect directly between participants and aren’t recorded by Talabalita.</p>
        </div>
        <span class="live-support-approval-badge">Approved</span>
    </div>
    <div class="webrtc-stage">
        <div class="webrtc-remote">
            <video autoplay playsinline data-support-remote></video>
            <span class="webrtc-label"><?= $side === 'admin' ? 'Visitor' : 'Talabalita admin' ?></span>
        </div>
        <div class="webrtc-local">
            <video autoplay playsinline muted data-support-local></video>
            <span class="webrtc-label">You</span>
        </div>
    </div>
    <p class="live-support-call-status" data-support-call-status role="status">Your session is approved. Start or accept a call when you’re ready.</p>
    <div class="webrtc-controls">
        <button class="primary button" type="button" data-call-start><?= svg_icon('video', 'icon', 16) ?> Start video call</button>
        <button class="primary button" type="button" data-call-accept hidden>Accept call</button>
        <button class="basic primary button" type="button" data-call-end disabled>End call</button>
        <button class="basic button small" type="button" data-call-mic disabled>Mute mic</button>
        <button class="basic button small" type="button" data-call-camera disabled>Turn off camera</button>
    </div>
</section>
