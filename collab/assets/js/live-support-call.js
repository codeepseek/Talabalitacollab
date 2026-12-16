(() => {
    document.querySelectorAll('[data-live-support-call]').forEach((call) => {
        const apiBase = call.dataset.apiBase;
        const side = call.dataset.side;
        const status = call.querySelector('[data-support-call-status]');
        const startButton = call.querySelector('[data-call-start]');
        const acceptButton = call.querySelector('[data-call-accept]');
        const endButton = call.querySelector('[data-call-end]');
        const micButton = call.querySelector('[data-call-mic]');
        const cameraButton = call.querySelector('[data-call-camera]');
        const localVideo = call.querySelector('[data-support-local]');
        const remoteVideo = call.querySelector('[data-support-remote]');
        let peer = null;
        let localStream = null;
        let pendingOffer = null;
        let pendingCandidates = [];
        let signalCursor = 0;
        let polling = false;

        const sendSignal = async (type, payload) => {
            const body = new URLSearchParams({
                _token: call.dataset.csrf,
                type,
                payload: JSON.stringify(payload),
            });
            const response = await fetch(`${apiBase}/signals`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body,
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.error || 'Unable to send call signal.');
        };

        const setCallControls = (active) => {
            startButton.disabled = active;
            endButton.disabled = !active;
            micButton.disabled = !active;
            cameraButton.disabled = !active;
        };

        const createPeer = () => {
            peer = new RTCPeerConnection({
                iceServers: [{ urls: 'stun:stun.l.google.com:19302' }],
            });
            peer.onicecandidate = (event) => {
                if (!event.candidate) return;
                sendSignal('ice', event.candidate.toJSON()).catch((error) => {
                    status.textContent = error.message;
                });
            };
            peer.ontrack = (event) => {
                remoteVideo.srcObject = event.streams[0];
                remoteVideo.play().catch(() => {});
            };
            peer.onconnectionstatechange = () => {
                if (!peer) return;
                if (peer.connectionState === 'connected') {
                    status.textContent = 'Video call connected.';
                } else if (peer.connectionState === 'failed') {
                    status.textContent = 'The connection failed. A TURN relay may be needed on this network.';
                } else if (peer.connectionState === 'disconnected') {
                    status.textContent = 'Connection interrupted. Trying to reconnect…';
                }
            };
            localStream.getTracks().forEach((track) => peer.addTrack(track, localStream));
            return peer;
        };

        const acquireMedia = async () => {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('This browser does not support video calls.');
            }
            localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true });
            localVideo.srcObject = localStream;
            setCallControls(true);
        };

        const endCall = (notifyPeer) => {
            if (notifyPeer) {
                sendSignal('hangup', {}).catch((error) => {
                    status.textContent = error.message;
                });
            }
            if (peer) {
                peer.onconnectionstatechange = null;
                peer.close();
                peer = null;
            }
            if (localStream) {
                localStream.getTracks().forEach((track) => track.stop());
                localStream = null;
            }
            localVideo.srcObject = null;
            remoteVideo.srcObject = null;
            pendingCandidates = [];
            pendingOffer = null;
            acceptButton.hidden = true;
            startButton.hidden = false;
            startButton.disabled = false;
            setCallControls(false);
            status.textContent = 'Call ended. You can start another call while this session remains open.';
        };

        const applyCandidate = async (candidate) => {
            if (!peer || !peer.remoteDescription) {
                pendingCandidates.push(candidate);
                return;
            }
            await peer.addIceCandidate(new RTCIceCandidate(candidate));
        };

        const flushCandidates = async () => {
            const candidates = pendingCandidates;
            pendingCandidates = [];
            for (const candidate of candidates) {
                await peer.addIceCandidate(new RTCIceCandidate(candidate));
            }
        };

        startButton.addEventListener('click', async () => {
            startButton.disabled = true;
            status.textContent = 'Requesting camera and microphone access…';
            try {
                await acquireMedia();
                const connection = createPeer();
                const offer = await connection.createOffer();
                await connection.setLocalDescription(offer);
                await sendSignal('offer', connection.localDescription.toJSON());
                startButton.hidden = true;
                status.textContent = 'Calling the other participant…';
            } catch (error) {
                endCall(false);
                status.textContent = error.name === 'NotAllowedError' ? 'Camera and microphone access was denied.' : error.message;
            }
        });

        acceptButton.addEventListener('click', async () => {
            acceptButton.disabled = true;
            status.textContent = 'Requesting camera and microphone access…';
            try {
                await acquireMedia();
                const connection = createPeer();
                await connection.setRemoteDescription(new RTCSessionDescription(pendingOffer));
                await flushCandidates();
                const answer = await connection.createAnswer();
                await connection.setLocalDescription(answer);
                await sendSignal('answer', connection.localDescription.toJSON());
                acceptButton.hidden = true;
                startButton.hidden = true;
                status.textContent = 'Joining the video call…';
            } catch (error) {
                endCall(false);
                status.textContent = error.name === 'NotAllowedError' ? 'Camera and microphone access was denied.' : error.message;
            } finally {
                acceptButton.disabled = false;
            }
        });

        endButton.addEventListener('click', () => endCall(true));
        micButton.addEventListener('click', () => {
            const track = localStream && localStream.getAudioTracks()[0];
            if (!track) return;
            track.enabled = !track.enabled;
            micButton.textContent = track.enabled ? 'Mute mic' : 'Unmute mic';
        });
        cameraButton.addEventListener('click', () => {
            const track = localStream && localStream.getVideoTracks()[0];
            if (!track) return;
            track.enabled = !track.enabled;
            cameraButton.textContent = track.enabled ? 'Turn off camera' : 'Turn on camera';
        });

        const pollSignals = async () => {
            if (polling) return;
            polling = true;
            try {
                const response = await fetch(`${apiBase}/signals?after=${signalCursor}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.error || 'Unable to check call signals.');

                for (const signal of result.signals) {
                    signalCursor = Math.max(signalCursor, Number(signal.id));
                    if (signal.type === 'offer' && !peer) {
                        pendingOffer = signal.payload;
                        startButton.hidden = true;
                        acceptButton.hidden = false;
                        status.textContent = side === 'admin' ? 'A visitor is calling. Accept to join.' : 'An administrator is calling. Accept to join.';
                    } else if (signal.type === 'answer' && peer && !peer.remoteDescription) {
                        await peer.setRemoteDescription(new RTCSessionDescription(signal.payload));
                        await flushCandidates();
                        status.textContent = 'Call connected. Waiting for video…';
                    } else if (signal.type === 'ice') {
                        await applyCandidate(signal.payload);
                    } else if (signal.type === 'hangup') {
                        endCall(false);
                    }
                }
            } catch (error) {
                status.textContent = error.message;
            } finally {
                polling = false;
            }
        };

        setCallControls(false);
        window.setInterval(pollSignals, 900);
        pollSignals();
    });
})();
