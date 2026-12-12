(function () {
    'use strict';

    window.initFleetPeerCall = function initFleetPeerCall(config) {
        const root = document.getElementById(config.rootId || 'fleet-peer-widget');
        if (!root || typeof window.SimplePeer === 'undefined') {
            return null;
        }

        const ui = {
            connBadge: root.querySelector('[data-peer="conn-badge"]'),
            selfLabel: root.querySelector('[data-peer="self-label"]'),
            onlineCount: root.querySelector('[data-peer="online-count"]'),
            adminList: root.querySelector('[data-peer="admin-list"]'),
            driverList: root.querySelector('[data-peer="driver-list"]'),
            videoToggle: root.querySelector('[data-peer="video-toggle"]'),
            muteBtn: root.querySelector('[data-peer="mute-btn"]'),
            endBtn: root.querySelector('[data-peer="end-btn"]'),
            callTimer: root.querySelector('[data-peer="call-timer"]'),
            statusText: root.querySelector('[data-peer="status-text"]'),
            incomingBox: root.querySelector('[data-peer="incoming-box"]'),
            incomingName: root.querySelector('[data-peer="incoming-name"]'),
            incomingMeta: root.querySelector('[data-peer="incoming-meta"]'),
            acceptBtn: root.querySelector('[data-peer="accept-btn"]'),
            rejectBtn: root.querySelector('[data-peer="reject-btn"]'),
            mediaWrap: root.querySelector('[data-peer="media-wrap"]'),
            localVideo: root.querySelector('[data-peer="local-video"]'),
            remoteVideo: root.querySelector('[data-peer="remote-video"]'),
            remoteAudio: root.querySelector('[data-peer="remote-audio"]'),
            chatWrap: root.querySelector('[data-peer="chat-wrap"]'),
            chatLog: root.querySelector('[data-peer="chat-log"]'),
            chatInput: root.querySelector('[data-peer="chat-input"]'),
            chatSend: root.querySelector('[data-peer="chat-send"]'),
        };

        const textDecoder = typeof TextDecoder !== 'undefined' ? new TextDecoder() : null;

        const state = {
            ws: null,
            reconnectTimer: null,
            selfId: null,
            peers: [],
            peer: null,
            localStream: null,
            isInitiator: false,
            selectedPeerId: null,
            incomingFromId: null,
            isMuted: false,
            timerInterval: null,
            callStartedAt: null,
        };

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        function setConnBadge(label, tone) {
            if (!ui.connBadge) return;
            const styles = {
                ok: 'inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-emerald-800',
                warn: 'inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-amber-800',
                err: 'inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-rose-800',
                idle: 'inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-blue-800',
            };
            ui.connBadge.className = styles[tone] || styles.idle;
            ui.connBadge.textContent = label;
        }

        function setStatus(msg) {
            if (ui.statusText) {
                ui.statusText.textContent = msg || '';
            }
        }

        function buildWsUrl() {
            const proto = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            return `${proto}//${window.location.host}/peer-call/ws`;
        }

        function getRegistrationName() {
            const baseName = String(config.name || 'Fleet User').trim();
            if (config.role === 'driver' && config.vehicleCode) {
                return `${baseName} [${config.vehicleCode}]`.slice(0, 64);
            }
            return baseName.slice(0, 64);
        }

        function sendWs(payload) {
            if (!state.ws || state.ws.readyState !== WebSocket.OPEN) {
                setStatus('Signaling disconnected. Reconnecting...');
                connect();
                return false;
            }
            state.ws.send(JSON.stringify(payload));
            return true;
        }

        function connect() {
            if (state.ws && (state.ws.readyState === WebSocket.OPEN || state.ws.readyState === WebSocket.CONNECTING)) {
                return;
            }

            setConnBadge('Connecting', 'idle');
            const ws = new WebSocket(buildWsUrl());
            state.ws = ws;

            ws.addEventListener('open', () => {
                sendWs({
                    type: 'register',
                    name: getRegistrationName(),
                    role: config.role || 'driver',
                    vehicleCode: config.vehicleCode || null,
                    userId: config.userId || null,
                });
            });

            ws.addEventListener('message', (event) => {
                let msg;
                try {
                    msg = JSON.parse(event.data);
                } catch (_err) {
                    return;
                }
                handleMessage(msg);
            });

            ws.addEventListener('close', (ev) => {
                state.selfId = null;
                state.peers = [];
                renderPeers();
                if (ev.code === 4000) {
                    setConnBadge('Replaced by newer tab', 'warn');
                    setStatus('Session moved to another active browser tab.');
                    return;
                }
                setConnBadge('Offline', 'err');
                setStatus('Call server disconnected. Reconnecting in 2s...');
                if (state.reconnectTimer) {
                    clearTimeout(state.reconnectTimer);
                }
                state.reconnectTimer = setTimeout(connect, 2000);
            });

            ws.addEventListener('error', () => {
                setConnBadge('Error', 'err');
            });
        }

        async function handleMessage(msg) {
            switch (msg.type) {
                case 'registered':
                    state.selfId = msg.id;
                    state.peers = Array.isArray(msg.peers) ? msg.peers : [];
                    setConnBadge('Online', 'ok');
                    if (ui.selfLabel) {
                        ui.selfLabel.textContent = msg.name || getRegistrationName();
                    }
                    setStatus('Ready to initiate or receive calls.');
                    renderPeers();
                    break;

                case 'peers:update':
                    state.peers = Array.isArray(msg.peers) ? msg.peers : [];
                    renderPeers();
                    break;

                case 'call:initiated':
                    state.selectedPeerId = msg.targetId;
                    updateCallButtons(true, false);
                    setStatus('Ringing peer... Waiting for answer.');
                    break;

                case 'call:incoming':
                    state.incomingFromId = msg.fromId;
                    state.selectedPeerId = msg.fromId;
                    if (ui.incomingName) {
                        ui.incomingName.textContent = msg.fromName || 'Unknown Caller';
                    }
                    if (ui.incomingMeta) {
                        const roleBadge = msg.fromRole === 'admin' ? 'Admin Dispatch' : 'Fleet Driver';
                        ui.incomingMeta.textContent = msg.fromVehicleCode
                            ? `${roleBadge} · ${msg.fromVehicleCode}`
                            : roleBadge;
                    }
                    if (ui.incomingBox) {
                        ui.incomingBox.classList.remove('hidden');
                    }
                    setStatus(`Incoming call from ${msg.fromName || 'peer'}...`);
                    if (typeof config.onIncomingCall === 'function') {
                        config.onIncomingCall(msg);
                    }
                    break;

                case 'call:accepted':
                    if (msg.fromId !== state.selectedPeerId || state.peer) {
                        break;
                    }
                    if (ui.incomingBox) {
                        ui.incomingBox.classList.add('hidden');
                    }
                    await beginPeerSession(msg.fromId);
                    break;

                case 'call:rejected':
                    if (msg.fromId === state.selectedPeerId) {
                        tearDownPeer();
                        setStatus('Call was declined.');
                    }
                    break;

                case 'call:ended':
                    if (msg.fromId === state.selectedPeerId || msg.fromId === state.incomingFromId) {
                        tearDownPeer();
                        setStatus('Call ended by remote party.');
                    }
                    break;

                case 'signal':
                    if (state.peer) {
                        state.peer.signal(msg.data);
                    }
                    break;

                case 'call:error':
                    tearDownPeer();
                    setStatus(msg.message || 'Unable to place call.');
                    break;

                default:
                    if (msg.error) {
                        setStatus(msg.message || msg.error);
                    }
            }
        }

        function renderPeerGroup(container, list, emptyText) {
            if (!container) return;
            if (!list.length) {
                container.innerHTML = `<div class="rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">${escapeHtml(emptyText)}</div>`;
                return;
            }

            container.innerHTML = list.map((peer) => {
                const isBusy = Boolean(peer.busyWith);
                const isInThisCall = state.selectedPeerId === peer.id && (state.peer || state.isInitiator);
                const badge = peer.role === 'admin'
                    ? '<span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-blue-800">Admin</span>'
                    : (peer.vehicleCode
                        ? `<span class="rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-800">${escapeHtml(peer.vehicleCode)}</span>`
                        : '<span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800">Driver</span>');

                const statusDot = isBusy
                    ? '<span class="text-[11px] font-semibold text-amber-600">In Call</span>'
                    : '<span class="text-[11px] font-semibold text-emerald-600">Available</span>';

                const btnHtml = isInThisCall
                    ? '<span class="rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white">Connected</span>'
                    : `<button type="button" data-call-target="${escapeHtml(peer.id)}" ${isBusy || state.peer ? 'disabled' : ''} class="cursor-pointer rounded-md bg-blue-600 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-40">Call</button>`;

                return `
                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="truncate text-xs font-bold text-slate-900">${escapeHtml(peer.name)}</span>
                                ${badge}
                            </div>
                            <div class="mt-0.5">${statusDot}</div>
                        </div>
                        <div class="shrink-0">${btnHtml}</div>
                    </div>
                `;
            }).join('');

            container.querySelectorAll('[data-call-target]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('data-call-target');
                    initiateCall(targetId);
                });
            });
        }

        function renderPeers() {
            const others = state.peers.filter((p) => p && p.id && p.id !== state.selfId);
            const admins = others.filter((p) => p.role === 'admin');
            const drivers = others.filter((p) => p.role !== 'admin');

            if (ui.onlineCount) {
                ui.onlineCount.textContent = `${others.length} online`;
            }

            renderPeerGroup(ui.adminList, admins, 'No Admin Dispatch online right now.');
            renderPeerGroup(ui.driverList, drivers, 'No other fleet drivers online right now.');
            if (typeof config.onPeersUpdate === 'function') {
                config.onPeersUpdate({ onlineCount: others.length, admins: admins.length, drivers: drivers.length });
            }
        }

        async function ensureLocalStream() {
            if (state.localStream) {
                return true;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                setStatus('Microphone/camera API unavailable (HTTPS required).');
                return false;
            }

            const wantVideo = Boolean(ui.videoToggle && ui.videoToggle.checked);
            try {
                state.localStream = await navigator.mediaDevices.getUserMedia({
                    audio: true,
                    video: wantVideo,
                });
            } catch (err) {
                if (wantVideo) {
                    if (ui.videoToggle) ui.videoToggle.checked = false;
                    setStatus('Camera busy or unavailable, falling back to audio-only...');
                    try {
                        state.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
                    } catch (_audioErr) {
                        setStatus('Microphone permission is required for fleet calls.');
                        return false;
                    }
                } else {
                    setStatus(`Microphone unavailable: ${err.message || 'permission denied'}`);
                    return false;
                }
            }

            state.isMuted = false;
            if (ui.muteBtn) {
                ui.muteBtn.textContent = 'Mute Mic';
            }

            if (ui.localVideo) {
                const hasVideo = state.localStream.getVideoTracks().length > 0;
                ui.localVideo.srcObject = hasVideo ? state.localStream : null;
                ui.localVideo.classList.toggle('hidden', !hasVideo);
            }
            return true;
        }

        async function initiateCall(targetId) {
            if (!state.selfId) {
                setStatus('Connecting to call server...');
                return false;
            }
            if (!targetId || targetId === state.selfId) {
                setStatus('Select a valid online peer to call.');
                return false;
            }
            if (state.peer) {
                setStatus('End the current call before starting a new one.');
                return false;
            }

            const ready = await ensureLocalStream();
            if (!ready) return false;

            state.isInitiator = true;
            state.selectedPeerId = targetId;
            updateCallButtons(true, false);
            return sendWs({ type: 'call:request', targetId });
        }

        async function acceptIncomingCall() {
            const fromId = state.incomingFromId;
            if (!fromId) return;

            const ready = await ensureLocalStream();
            if (!ready) return;

            state.isInitiator = false;
            state.selectedPeerId = fromId;
            state.incomingFromId = null;
            if (ui.incomingBox) {
                ui.incomingBox.classList.add('hidden');
            }
            sendWs({ type: 'call:accept', fromId });
            setStatus('Connecting voice/video session...');
        }

        function rejectIncomingCall() {
            const fromId = state.incomingFromId;
            if (!fromId) return;
            state.incomingFromId = null;
            state.selectedPeerId = null;
            if (ui.incomingBox) {
                ui.incomingBox.classList.add('hidden');
            }
            sendWs({ type: 'call:reject', fromId });
            setStatus('Incoming call rejected.');
        }

        async function beginPeerSession(remoteId) {
            const ready = await ensureLocalStream();
            if (!ready) return;

            if (state.peer) {
                state.peer.destroy();
            }

            const peer = new window.SimplePeer({
                initiator: Boolean(state.isInitiator),
                trickle: false,
                stream: state.localStream,
            });
            state.peer = peer;
            updateCallButtons(true, true);

            if (ui.mediaWrap) {
                ui.mediaWrap.classList.remove('hidden');
            }
            if (ui.chatWrap) {
                ui.chatWrap.classList.remove('hidden');
            }

            peer.on('signal', (data) => {
                sendWs({ type: 'signal', targetId: remoteId, data });
            });

            peer.on('stream', (remoteStream) => {
                const hasRemoteVideo = remoteStream.getVideoTracks && remoteStream.getVideoTracks().length > 0;
                if (ui.remoteVideo) {
                    ui.remoteVideo.srcObject = hasRemoteVideo ? remoteStream : null;
                    ui.remoteVideo.classList.toggle('hidden', !hasRemoteVideo);
                }
                if (ui.remoteAudio) {
                    ui.remoteAudio.srcObject = remoteStream;
                    ui.remoteAudio.play().catch(() => {});
                }
            });

            peer.on('connect', () => {
                startTimer();
                setStatus('Call connected (WebRTC).');
                renderPeers();
            });

            peer.on('data', (chunk) => {
                let raw = '';
                if (typeof chunk === 'string') {
                    raw = chunk;
                } else if (textDecoder && (chunk instanceof ArrayBuffer || ArrayBuffer.isView(chunk))) {
                    raw = textDecoder.decode(chunk);
                }
                if (!raw) return;
                try {
                    const parsed = JSON.parse(raw);
                    if (parsed && parsed.kind === 'chat' && parsed.text) {
                        appendChat(parsed.name || 'Peer', parsed.text, false);
                    }
                } catch (_err) {
                    // ignore non-JSON chunks
                }
            });

            peer.on('close', () => {
                tearDownPeer();
                setStatus('Call closed.');
            });

            peer.on('error', (err) => {
                console.error('SimplePeer error:', err);
                tearDownPeer();
                setStatus('Peer connection error.');
            });
        }

        function endCall() {
            if (state.selectedPeerId) {
                sendWs({ type: 'call:end', targetId: state.selectedPeerId });
            }
            tearDownPeer();
            setStatus('Call ended.');
        }

        function tearDownPeer() {
            if (state.peer) {
                try {
                    state.peer.destroy();
                } catch (_err) {
                    // ignore
                }
                state.peer = null;
            }
            if (state.localStream) {
                state.localStream.getTracks().forEach((t) => t.stop());
                state.localStream = null;
            }
            state.isInitiator = false;
            state.selectedPeerId = null;
            state.incomingFromId = null;
            state.isMuted = false;

            if (ui.incomingBox) ui.incomingBox.classList.add('hidden');
            if (ui.mediaWrap) ui.mediaWrap.classList.add('hidden');
            if (ui.chatWrap) ui.chatWrap.classList.add('hidden');
            if (ui.chatLog) ui.chatLog.innerHTML = '';
            if (ui.localVideo) ui.localVideo.srcObject = null;
            if (ui.remoteVideo) ui.remoteVideo.srcObject = null;
            if (ui.remoteAudio) ui.remoteAudio.srcObject = null;

            stopTimer();
            updateCallButtons(false, false);
            renderPeers();
        }

        function updateCallButtons(ringingOrActive, connected) {
            if (ui.endBtn) {
                ui.endBtn.classList.toggle('hidden', !ringingOrActive);
                ui.endBtn.disabled = !ringingOrActive;
            }
            if (ui.muteBtn) {
                ui.muteBtn.classList.toggle('hidden', !connected);
                ui.muteBtn.disabled = !connected;
            }
            if (typeof config.onCallStateChange === 'function') {
                config.onCallStateChange({ ringingOrActive, connected });
            }
        }

        function toggleMute() {
            if (!state.localStream) return;
            state.isMuted = !state.isMuted;
            state.localStream.getAudioTracks().forEach((t) => {
                t.enabled = !state.isMuted;
            });
            if (ui.muteBtn) {
                ui.muteBtn.textContent = state.isMuted ? 'Unmute Mic' : 'Mute Mic';
            }
        }

        function appendChat(author, text, isSelf) {
            if (!ui.chatLog || !text) return;
            const row = document.createElement('div');
            row.className = isSelf
                ? 'ml-auto max-w-[85%] rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs text-white'
                : 'mr-auto max-w-[85%] rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs text-slate-800';
            row.innerHTML = `<div class="text-[10px] font-bold opacity-80">${escapeHtml(author)}</div><div>${escapeHtml(text)}</div>`;
            ui.chatLog.appendChild(row);
            ui.chatLog.scrollTop = ui.chatLog.scrollHeight;
        }

        function sendChat() {
            if (!state.peer || !state.peer.connected || !ui.chatInput) return;
            const text = ui.chatInput.value.trim();
            if (!text) return;
            try {
                state.peer.send(JSON.stringify({
                    kind: 'chat',
                    name: getRegistrationName(),
                    text,
                    ts: Date.now(),
                }));
                appendChat('You', text, true);
                ui.chatInput.value = '';
            } catch (_err) {
                setStatus('Failed to send chat message.');
            }
        }

        function startTimer() {
            stopTimer();
            state.callStartedAt = Date.now();
            if (ui.callTimer) {
                ui.callTimer.classList.remove('hidden');
            }
            state.timerInterval = setInterval(() => {
                if (!ui.callTimer || !state.callStartedAt) return;
                const s = Math.max(0, Math.floor((Date.now() - state.callStartedAt) / 1000));
                const mm = String(Math.floor(s / 60)).padStart(2, '0');
                const ss = String(s % 60).padStart(2, '0');
                ui.callTimer.textContent = `${mm}:${ss}`;
            }, 1000);
        }

        function stopTimer() {
            if (state.timerInterval) {
                clearInterval(state.timerInterval);
                state.timerInterval = null;
            }
            state.callStartedAt = null;
            if (ui.callTimer) {
                ui.callTimer.textContent = '00:00';
                ui.callTimer.classList.add('hidden');
            }
        }

        function callByMatch(vehicleCode, driverName) {
            const vUpper = String(vehicleCode || '').trim().toUpperCase();
            const dLower = String(driverName || '').trim().toLowerCase();
            const match = state.peers.find((p) => {
                if (!p || p.id === state.selfId || p.busyWith) return false;
                if (vUpper && String(p.vehicleCode || '').trim().toUpperCase() === vUpper) return true;
                if (dLower && String(p.name || '').toLowerCase().includes(dLower)) return true;
                return false;
            });
            if (!match) {
                setStatus(`Driver ${vehicleCode || driverName || ''} is not currently logged in for calls.`);
                return false;
            }
            return initiateCall(match.id);
        }

        if (ui.acceptBtn) ui.acceptBtn.addEventListener('click', acceptIncomingCall);
        if (ui.rejectBtn) ui.rejectBtn.addEventListener('click', rejectIncomingCall);
        if (ui.endBtn) ui.endBtn.addEventListener('click', endCall);
        if (ui.muteBtn) ui.muteBtn.addEventListener('click', toggleMute);
        if (ui.chatSend) ui.chatSend.addEventListener('click', sendChat);
        if (ui.chatInput) {
            ui.chatInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendChat();
                }
            });
        }

        window.addEventListener('beforeunload', () => {
            if (state.ws && state.ws.readyState === WebSocket.OPEN) {
                state.ws.close(1000, 'unload');
            }
        });

        connect();

        return {
            initiateCall,
            callByMatch,
            endCall,
            getPeers: () => state.peers.slice(),
        };
    };
})();
