<?php
$roomName = (string) $room['room_name'];
$myId = (int) $user['id'];
?>
<div class="dash-card video-call-card">
    <div class="dash-card-head">
        <div>
            <h2>Call with <?= e($other['name']) ?></h2>
            <p>Talk face-to-face right here — no other app or account needed.</p>
        </div>
        <div class="video-call-actions">
            <a class="text-link text-link-sm" href="<?= url('/dashboard/community?with=' . (int) $otherId) ?>"><?= svg_icon('arrow-left', 'icon', 14) ?> Back to chat</a>
        </div>
    </div>

    <div class="video-call-invite">
        <?= svg_icon('info', 'icon', 16) ?>
        <p>
            <strong>Both team members sign in to Talabalita.</strong>
            The other team member sees a <strong>Join video call</strong> button in your chat — no other app or signup required.
        </p>
    </div>

    <div class="webrtc-stage">
        <div class="webrtc-remote">
            <video id="remote-video" autoplay playsinline></video>
            <span class="webrtc-label"><?= e($other['name']) ?></span>
            <span class="webrtc-status" id="call-status">Connecting…</span>
        </div>
        <div class="webrtc-local">
            <video id="local-video" autoplay playsinline muted></video>
            <span class="webrtc-label">You</span>
        </div>
    </div>

    <div class="webrtc-controls">
        <button class="primary button" id="call-start" type="button"><?= svg_icon('video', 'icon', 16) ?> Start call</button>
        <button class="basic primary button" id="call-end" type="button" disabled><?= svg_icon('x', 'icon', 16) ?> End call</button>
        <button class="basic button small" id="call-mic" type="button" disabled>Mute mic</button>
        <button class="basic button small" id="call-cam" type="button" disabled>Turn off camera</button>
    </div>

    <input type="hidden" id="call-token" value="<?= e(csrf_token()) ?>">
</div>

<div class="dash-note">
    <?= svg_icon('shield', 'icon', 18) ?>
    <p>Calls are direct and are not recorded or stored by Talabalita. Allow camera and microphone access when your browser asks, and use a stable internet connection for the best call quality.</p>
</div>

<script>
(function () {
    var room = <?= json_encode($roomName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var otherId = <?= (int) $otherId ?>;
    var myId = <?= (int) $myId ?>;
    var token = document.getElementById('call-token').value;

    var localVideo = document.getElementById('local-video');
    var remoteVideo = document.getElementById('remote-video');
    var statusEl = document.getElementById('call-status');
    var startBtn = document.getElementById('call-start');
    var endBtn = document.getElementById('call-end');
    var micBtn = document.getElementById('call-mic');
    var camBtn = document.getElementById('call-cam');

    var pc = null;
    var localStream = null;
    var lastId = 0;
    var pollTimer = null;
    var connecting = false;

    var rtcConfig = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' }
        ]
    };

    function setStatus(text) {
        statusEl.textContent = text;
    }

    function sendSignal(type, payload) {
        var fd = new FormData();
        fd.append('_token', token);
        fd.append('room', room);
        fd.append('to_user_id', String(otherId));
        fd.append('type', type);
        fd.append('payload', JSON.stringify(payload));

        return fetch('<?= url('/dashboard/community/call/signal') ?>', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        });
    }

    async function ensurePeer() {
        if (pc) { return pc; }

        pc = new RTCPeerConnection(rtcConfig);

        pc.onicecandidate = function (event) {
            if (event.candidate) {
                sendSignal('ice', event.candidate.toJSON());
            }
        };

        pc.ontrack = function (event) {
            remoteVideo.srcObject = event.streams[0];
            setStatus('Connected');
        };

        pc.onconnectionstatechange = function () {
            if (!pc) { return; }
            if (pc.connectionState === 'connected') {
                setStatus('Connected');
            } else if (pc.connectionState === 'failed' || pc.connectionState === 'disconnected') {
                setStatus('Connection lost');
            }
        };

        if (!localStream) {
            localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
            localVideo.srcObject = localStream;
            localStream.getTracks().forEach(function (track) {
                pc.addTrack(track, localStream);
            });
        }

        endBtn.disabled = false;
        micBtn.disabled = false;
        camBtn.disabled = false;
        return pc;
    }

    async function handleSignal(signal) {
        if (signal.type === 'hangup') {
            setStatus('Call ended');
            closeCall(false);
            return;
        }

        try {
            var peer = await ensurePeer();

            if (signal.type === 'offer') {
                setStatus('Incoming call — connecting…');
                await peer.setRemoteDescription(new RTCSessionDescription(signal.payload));
                var answer = await peer.createAnswer();
                await peer.setLocalDescription(answer);
                sendSignal('answer', answer);
            } else if (signal.type === 'answer') {
                await peer.setRemoteDescription(new RTCSessionDescription(signal.payload));
                setStatus('Connecting…');
            } else if (signal.type === 'ice') {
                await peer.addIceCandidate(new RTCIceCandidate(signal.payload));
            }
        } catch (error) {
            console.error('Call connection error:', error);
            setStatus('Could not connect — try again');
        }
    }

    async function poll() {
        try {
            var url = '<?= url('/dashboard/community/call/signal') ?>?room=' + encodeURIComponent(room) + '&after=' + lastId;
            var response = await fetch(url, { credentials: 'same-origin' });
            if (!response.ok) { return; }
            var data = await response.json();
            if (!data.ok || !data.signals) { return; }

            data.signals.forEach(function (signal) {
                lastId = Math.max(lastId, Number(signal.id));
                handleSignal(signal);
            });
        } catch (error) {
            /* keep polling — transient network errors are fine */
        }
    }

    startBtn.addEventListener('click', async function () {
        if (connecting || pc) { return; }
        connecting = true;
        setStatus('Requesting camera and microphone…');

        try {
            var peer = await ensurePeer();
            var offer = await peer.createOffer();
            await peer.setLocalDescription(offer);
            sendSignal('offer', offer);
            setStatus('Calling ' + '<?= e(explode(' ', $other['name'])[0]) ?>' + '…');
            startBtn.disabled = true;
        } catch (error) {
            console.error('Could not start call:', error);
            setStatus('Camera or microphone unavailable');
            connecting = false;
        }
    });

    function closeCall(notify) {
        if (notify) { sendSignal('hangup', {}); }
        if (pc) { pc.close(); pc = null; }
        if (localStream) { localStream.getTracks().forEach(function (t) { t.stop(); }); localStream = null; }
        localVideo.srcObject = null;
        remoteVideo.srcObject = null;
        startBtn.disabled = false;
        endBtn.disabled = true;
        micBtn.disabled = true;
        camBtn.disabled = true;
        connecting = false;
        setStatus('Call ended');
    }

    endBtn.addEventListener('click', function () { closeCall(true); });
    micBtn.addEventListener('click', function () {
        if (!localStream) { return; }
        var track = localStream.getAudioTracks()[0];
        if (!track) { return; }
        track.enabled = !track.enabled;
        micBtn.textContent = track.enabled ? 'Mute mic' : 'Unmute mic';
    });
    camBtn.addEventListener('click', function () {
        if (!localStream) { return; }
        var track = localStream.getVideoTracks()[0];
        if (!track) { return; }
        track.enabled = !track.enabled;
        camBtn.textContent = track.enabled ? 'Turn off camera' : 'Turn on camera';
    });

    window.addEventListener('beforeunload', function () { if (pc) { sendSignal('hangup', {}); } });

    setStatus('Ready — you can answer an incoming call, or start one.');
    pollTimer = setInterval(poll, 1200);
    poll();
})();
</script>
