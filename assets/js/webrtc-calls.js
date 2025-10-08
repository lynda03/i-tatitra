/**
 * Système d'appels audio/vidéo WebRTC pour I-Tatitra
 */

class WebRTCCaller {
    constructor() {
        this.localConnection = null;
        this.remoteConnection = null;
        this.localStream = null;
        this.remoteStream = null;
        this.signalingSocket = null;
        this.currentUserId = null;
        this.currentCall = null;
        this.isVideoCall = false;
        this.isCallActive = false;
        this.pendingIceCandidates = [];
        this.configuration = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' }
            ]
        };

        this.initializeSignaling();
        this.setupEventListeners();
    }

    async initializeSignaling() {
        // Pour cette démo, on va simuler la signalisation via l'API
        // Dans un vrai projet, on utiliserait WebSocket
        this.currentUserId = window.currentUserId;
        console.log('WebRTC initialisé pour l\'utilisateur:', this.currentUserId);
    }

    setupEventListeners() {
        // Écouteurs pour les boutons d'appel
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('audio-call-btn')) {
                const userId = e.target.dataset.userId;
                this.startAudioCall(userId);
            }

            if (e.target.classList.contains('video-call-btn')) {
                const userId = e.target.dataset.userId;
                this.startVideoCall(userId);
            }

            if (e.target.id === 'endCall') {
                this.endCall();
            }

            if (e.target.id === 'answerCall') {
                this.answerCall();
            }

            if (e.target.id === 'rejectCall') {
                this.rejectCall();
            }

            if (e.target.id === 'toggleMute') {
                this.toggleMute();
            }

            if (e.target.id === 'toggleVideo') {
                this.toggleVideo();
            }
        });
    }

    async startAudioCall(targetUserId) {
        try {
            this.isVideoCall = false;
            await this.initializeCall(targetUserId, false);
            this.showCallInterface(targetUserId, 'Appel audio en cours...', false);
        } catch (error) {
            console.error('Erreur lors de l\'appel audio:', error);
            this.showError('Impossible de démarrer l\'appel audio');
        }
    }

    async startVideoCall(targetUserId) {
        try {
            this.isVideoCall = true;
            await this.initializeCall(targetUserId, true);
            this.showCallInterface(targetUserId, 'Appel vidéo en cours...', true);
        } catch (error) {
            console.error('Erreur lors de l\'appel vidéo:', error);
            this.showError('Impossible de démarrer l\'appel vidéo');
        }
    }

    async initializeCall(targetUserId, withVideo = false) {
        try {
            // Enregistrer le début de l'appel
            this.currentCallStartTime = new Date();

            // Obtenir les médias locaux
            this.localStream = await navigator.mediaDevices.getUserMedia({
                audio: true,
                video: withVideo
            });

            // Créer la connexion peer
            this.localConnection = new RTCPeerConnection(this.configuration);
            this.setupPeerConnectionEvents();

            // Ajouter les tracks au peer connection
            this.localStream.getTracks().forEach(track => {
                this.localConnection.addTrack(track, this.localStream);
            });

            // Créer et envoyer l'offre
            const offer = await this.localConnection.createOffer();
            await this.localConnection.setLocalDescription(offer);

            this.sendSignalingMessage({
                type: 'call-offer',
                offer: offer,
                targetUserId: targetUserId,
                callType: withVideo ? 'video' : 'audio',
                callerName: window.currentUserName || 'Utilisateur'
            });

            this.currentCall = {
                targetUserId: targetUserId,
                type: withVideo ? 'video' : 'audio',
                status: 'calling',
                offer: null, // Pour les appels sortants
                startTime: this.currentCallStartTime
            };

            this.isCallActive = true;

        } catch (error) {
            console.error('Erreur lors de l\'initialisation de l\'appel:', error);
            throw error;
        }
    }

    async answerCall() {
        try {
            if (!this.currentCall) {
                throw new Error('Pas d\'appel à répondre');
            }

            // Créer une nouvelle connexion peer si nécessaire
            if (!this.localConnection) {
                this.localConnection = new RTCPeerConnection(this.configuration);
                this.setupPeerConnectionEvents();
            }

            // Obtenir les médias locaux
            this.localStream = await navigator.mediaDevices.getUserMedia({
                audio: true,
                video: this.currentCall.type === 'video'
            });

            // Ajouter les tracks
            this.localStream.getTracks().forEach(track => {
                this.localConnection.addTrack(track, this.localStream);
            });

            // Accepter l'offre et créer la réponse
            if (this.currentCall.offer) {
                await this.localConnection.setRemoteDescription(this.currentCall.offer);

                // Traiter les candidats ICE en attente après avoir défini la remote description
                await this.processPendingIceCandidates();

                const answer = await this.localConnection.createAnswer();
                await this.localConnection.setLocalDescription(answer);

                this.sendSignalingMessage({
                    type: 'call-answer',
                    answer: answer,
                    targetUserId: this.currentCall.targetUserId
                });
            }

            this.currentCall.status = 'connected';
            this.updateCallInterface('Appel en cours');
            this.displayLocalStream();

            // Masquer les boutons répondre/refuser et afficher les contrôles
            document.getElementById('answerCall').style.display = 'none';
            document.getElementById('rejectCall').style.display = 'none';
            document.getElementById('toggleMute').style.display = 'block';
            document.getElementById('endCall').style.display = 'block';
            if (this.currentCall.type === 'video') {
                document.getElementById('toggleVideo').style.display = 'block';
            }

        } catch (error) {
            console.error('Erreur lors de la réponse à l\'appel:', error);
            this.showError('Impossible de répondre à l\'appel: ' + error.message);
        }
    }

    setupPeerConnectionEvents() {
        if (!this.localConnection) return;

        this.localConnection.onicecandidate = (event) => {
            if (event.candidate && this.currentCall) {
                this.sendSignalingMessage({
                    type: 'ice-candidate',
                    candidate: event.candidate,
                    targetUserId: this.currentCall.targetUserId
                });
            }
        };

        this.localConnection.ontrack = (event) => {
            console.log('Stream distant reçu');
            this.remoteStream = event.streams[0];
            this.displayRemoteStream();
        };

        this.localConnection.onconnectionstatechange = () => {
            console.log('État de connexion WebRTC:', this.localConnection.connectionState);
            if (this.localConnection.connectionState === 'failed') {
                this.showError('Connexion échouée');
                this.endCall();
            }
        };
    }

    rejectCall() {
        if (this.currentCall) {
            this.sendSignalingMessage({
                type: 'call-reject',
                targetUserId: this.currentCall.targetUserId
            });
        }
        this.endCall();
    }

    endCall(sendSignal = true, callStatus = 'completed') {
        try {
            let duration = null;

            // Calculer la durée si l'appel était connecté
            if (this.currentCall && this.currentCall.status === 'connected' && this.currentCall.startTime) {
                duration = Math.floor((new Date() - this.currentCall.startTime) / 1000);
            }

            // Enregistrer l'historique de l'appel
            if (this.currentCall) {
                this.recordCallHistory(callStatus, duration);
            }

            // Arrêter les streams locaux
            if (this.localStream) {
                this.localStream.getTracks().forEach(track => track.stop());
                this.localStream = null;
            }

            // Fermer les connexions
            if (this.localConnection) {
                this.localConnection.close();
                this.localConnection = null;
            }

            // Envoyer signal de fin d'appel seulement si ce n'est pas déjà reçu
            if (this.currentCall && sendSignal) {
                this.sendSignalingMessage({
                    type: 'call-end',
                    targetUserId: this.currentCall.targetUserId
                });
            }

            // Réinitialiser l'état
            this.currentCall = null;
            this.isCallActive = false;
            this.remoteStream = null;
            this.pendingIceCandidates = [];
            this.currentCallStartTime = null;

            // Masquer l'interface d'appel
            this.hideCallInterface();

        } catch (error) {
            console.error('Erreur lors de la fin d\'appel:', error);
        }
    }

    toggleMute() {
        if (this.localStream) {
            const audioTrack = this.localStream.getAudioTracks()[0];
            if (audioTrack) {
                audioTrack.enabled = !audioTrack.enabled;
                const muteBtn = document.getElementById('toggleMute');
                if (muteBtn) {
                    muteBtn.innerHTML = audioTrack.enabled ? '<i class="fas fa-microphone"></i>' : '<i class="fas fa-microphone-slash"></i>';
                    muteBtn.title = audioTrack.enabled ? 'Couper le micro' : 'Activer le micro';
                    muteBtn.style.background = audioTrack.enabled ? 'rgba(255, 255, 255, 0.2)' : 'rgba(220, 38, 38, 0.8)';
                }
            }
        }
    }

    toggleVideo() {
        if (this.localStream && this.isVideoCall) {
            const videoTrack = this.localStream.getVideoTracks()[0];
            if (videoTrack) {
                videoTrack.enabled = !videoTrack.enabled;
                const videoBtn = document.getElementById('toggleVideo');
                if (videoBtn) {
                    videoBtn.innerHTML = videoTrack.enabled ? '<i class="fas fa-video"></i>' : '<i class="fas fa-video-slash"></i>';
                    videoBtn.title = videoTrack.enabled ? 'Couper la vidéo' : 'Activer la vidéo';
                    videoBtn.style.background = videoTrack.enabled ? 'rgba(255, 255, 255, 0.2)' : 'rgba(220, 38, 38, 0.8)';
                }
            }
        }
    }

    displayLocalStream() {
        const localVideo = document.getElementById('localVideo');
        if (localVideo && this.localStream) {
            localVideo.srcObject = this.localStream;
        }
    }

    displayRemoteStream() {
        const remoteVideo = document.getElementById('remoteVideo');
        if (remoteVideo && this.remoteStream) {
            remoteVideo.srcObject = this.remoteStream;
        }
    }

    async showCallInterface(targetUserId, status, isVideo = false) {
        // Créer ou afficher l'interface d'appel
        let callInterface = document.getElementById('callInterface');
        if (!callInterface) {
            callInterface = this.createCallInterface();
            document.body.appendChild(callInterface);
        }

        // Récupérer les informations utilisateur
        const userInfo = await this.getUserInfo(targetUserId);
        document.getElementById('callStatus').textContent = status;
        document.getElementById('callerName').textContent = userInfo.name;

        // Mettre à jour l'avatar avec la photo de profil
        const callerAvatar = document.getElementById('callerAvatar');
        if (userInfo.photo) {
            callerAvatar.innerHTML = `<img src="uploads/profile_photos/${userInfo.photo}" alt="Photo de profil" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">`;
        } else {
            callerAvatar.innerHTML = userInfo.initials;
        }

        // Afficher/masquer les éléments vidéo
        const videoElements = callInterface.querySelectorAll('.video-element');
        videoElements.forEach(el => {
            el.style.display = isVideo ? 'block' : 'none';
        });

        // Afficher l'interface
        callInterface.style.display = 'flex';

        // Afficher le stream local si disponible
        if (this.localStream) {
            this.displayLocalStream();
        }
    }

    createCallInterface() {
        const callInterface = document.createElement('div');
        callInterface.id = 'callInterface';
        callInterface.innerHTML = `
            <div style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: linear-gradient(135deg, rgba(20, 30, 50, 0.95), rgba(0, 0, 0, 0.95));
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                color: white;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                backdrop-filter: blur(10px);
            ">
                <!-- Avatar et informations -->
                <div style="text-align: center; margin-bottom: 40px;">
                    <div style="
                        width: 120px;
                        height: 120px;
                        border-radius: 50%;
                        background: linear-gradient(135deg, #667eea, #764ba2);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 48px;
                        font-weight: 500;
                        margin: 0 auto 20px auto;
                        box-shadow: 0 8px 32px rgba(0,0,0,0.3);
                    " id="callerAvatar">👤</div>
                    <h2 id="callerName" style="margin: 0 0 8px 0; font-size: 28px; font-weight: 300;">Utilisateur</h2>
                    <p id="callStatus" style="margin: 0; color: #ccc; font-size: 16px;">Appel en cours...</p>
                    <div id="callTimer" style="margin-top: 8px; color: #fff; font-size: 14px; opacity: 0.8; display: none;">00:00</div>
                </div>

                <!-- Container vidéo -->
                <div class="video-container" style="position: relative; margin-bottom: 40px;">
                    <video id="remoteVideo" class="video-element" autoplay playsinline style="
                        width: 400px;
                        height: 300px;
                        background: #1a1a1a;
                        border-radius: 12px;
                        display: none;
                        box-shadow: 0 8px 32px rgba(0,0,0,0.5);
                    "></video>

                    <video id="localVideo" class="video-element" autoplay playsinline muted style="
                        position: absolute;
                        bottom: 15px;
                        right: 15px;
                        width: 120px;
                        height: 90px;
                        background: #1a1a1a;
                        border-radius: 8px;
                        border: 2px solid white;
                        display: none;
                        box-shadow: 0 4px 16px rgba(0,0,0,0.4);
                    "></video>
                </div>

                <!-- Contrôles d'appel -->
                <div style="display: flex; gap: 20px; align-items: center;">
                    <button id="toggleMute" style="
                        width: 56px;
                        height: 56px;
                        border-radius: 50%;
                        border: none;
                        background: rgba(255, 255, 255, 0.2);
                        color: white;
                        font-size: 24px;
                        cursor: pointer;
                        transition: all 0.3s ease;
                        backdrop-filter: blur(10px);
                        border: 1px solid rgba(255, 255, 255, 0.3);
                    " title="Couper le micro" onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'">
                        <i class="fas fa-microphone"></i>
                    </button>

                    <button id="toggleVideo" class="video-element" style="
                        width: 56px;
                        height: 56px;
                        border-radius: 50%;
                        border: none;
                        background: rgba(255, 255, 255, 0.2);
                        color: white;
                        font-size: 24px;
                        cursor: pointer;
                        transition: all 0.3s ease;
                        backdrop-filter: blur(10px);
                        border: 1px solid rgba(255, 255, 255, 0.3);
                        display: none;
                    " title="Couper la vidéo" onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'">
                        <i class="fas fa-video"></i>
                    </button>

                    <button id="endCall" style="
                        width: 64px;
                        height: 64px;
                        border-radius: 50%;
                        border: none;
                        background: linear-gradient(135deg, #e53e3e, #c53030);
                        color: white;
                        font-size: 26px;
                        cursor: pointer;
                        transition: all 0.3s ease;
                        box-shadow: 0 4px 16px rgba(229, 62, 62, 0.4);
                    " title="Raccrocher" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                        <i class="fas fa-phone"></i>
                    </button>

                    <button id="answerCall" style="
                        width: 64px;
                        height: 64px;
                        border-radius: 50%;
                        border: none;
                        background: linear-gradient(135deg, #38a169, #2f855a);
                        color: white;
                        font-size: 26px;
                        cursor: pointer;
                        transition: all 0.3s ease;
                        box-shadow: 0 4px 16px rgba(56, 161, 105, 0.4);
                        display: none;
                        animation: pulse 2s infinite;
                    " title="Répondre" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                        <i class="fas fa-phone"></i>
                    </button>

                    <button id="rejectCall" style="
                        width: 56px;
                        height: 56px;
                        border-radius: 50%;
                        border: none;
                        background: linear-gradient(135deg, #e53e3e, #c53030);
                        color: white;
                        font-size: 20px;
                        cursor: pointer;
                        transition: all 0.3s ease;
                        box-shadow: 0 4px 16px rgba(229, 62, 62, 0.4);
                        display: none;
                    " title="Refuser" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <style>
                @keyframes pulse {
                    0% { transform: scale(1); }
                    50% { transform: scale(1.1); }
                    100% { transform: scale(1); }
                }
            </style>
        `;

        return callInterface;
    }

    hideCallInterface() {
        const callInterface = document.getElementById('callInterface');
        if (callInterface) {
            callInterface.style.display = 'none';
        }
    }

    updateCallInterface(status) {
        const statusEl = document.getElementById('callStatus');
        if (statusEl) {
            statusEl.textContent = status;
        }
    }

    showIncomingCall(callerUserId, callerName, callType, offer = null) {
        this.currentCall = {
            targetUserId: callerUserId,
            type: callType,
            status: 'incoming',
            offer: offer
        };

        // Créer la connexion peer pour recevoir l'appel
        this.localConnection = new RTCPeerConnection(this.configuration);
        this.setupPeerConnectionEvents();

        this.showCallInterface(callerUserId, `Appel ${callType} entrant de ${callerName}`, callType === 'video');

        // Masquer les boutons de contrôle et afficher répondre/refuser
        document.getElementById('toggleMute').style.display = 'none';
        document.getElementById('toggleVideo').style.display = 'none';
        document.getElementById('endCall').style.display = 'none';
        document.getElementById('answerCall').style.display = 'block';
        document.getElementById('rejectCall').style.display = 'block';

        // Jouer une sonnerie (optionnel)
        this.playRingtone();
    }

    playRingtone() {
        // Son de sonnerie simple
        const audioContext = new AudioContext();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();

        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);

        oscillator.frequency.setValueAtTime(440, audioContext.currentTime);
        gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);

        oscillator.start();
        oscillator.stop(audioContext.currentTime + 0.3);

        // Répéter la sonnerie
        setTimeout(() => {
            if (this.currentCall && this.currentCall.status === 'incoming') {
                this.playRingtone();
            }
        }, 1000);
    }

    async sendSignalingMessage(message) {
        try {
            // Détecter le chemin de base automatiquement
            const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
            const response = await fetch(`${basePath}/api/webrtc-signaling.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify(message)
            });

            if (!response.ok) {
                throw new Error('Erreur de signalisation');
            }

            const result = await response.json();
            console.log('Signal envoyé:', message.type, result);
        } catch (error) {
            console.error('Erreur lors de l\'envoi du signal:', error);
            this.showError('Erreur de signalisation: ' + error.message);
        }
    }

    async handleCallAnswer(answer) {
        try {
            if (!this.localConnection || !answer) {
                throw new Error('Pas de connexion ou de réponse valide');
            }

            // Vérifier l'état de la connexion avant de définir la remote description
            if (this.localConnection.signalingState === 'stable') {
                console.log('Connexion déjà stable, ignorer la réponse');
                return;
            }

            await this.localConnection.setRemoteDescription(answer);

            // Traiter les candidats ICE en attente
            await this.processPendingIceCandidates();

            this.currentCall.status = 'connected';
            this.updateCallInterface('Appel en cours');

            console.log('Appel connecté avec succès');
        } catch (error) {
            console.error('Erreur lors du traitement de la réponse:', error);
            this.showError('Erreur de connexion: ' + error.message);
        }
    }

    async processPendingIceCandidates() {
        if (this.pendingIceCandidates.length > 0 && this.localConnection && this.localConnection.remoteDescription) {
            console.log(`Traitement de ${this.pendingIceCandidates.length} candidats ICE en attente`);
            for (const candidate of this.pendingIceCandidates) {
                try {
                    await this.localConnection.addIceCandidate(candidate);
                } catch (error) {
                    console.error('Erreur ajout candidat ICE en attente:', error);
                }
            }
            this.pendingIceCandidates = [];
        }
    }

    async recordCallHistory(status, duration = null) {
        try {
            const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
            await fetch(`${basePath}/messages.php?action=record_call`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    targetUserId: this.currentCall.targetUserId,
                    callType: this.currentCall.type,
                    status: status,
                    duration: duration,
                    startTime: this.currentCall.startTime ? this.currentCall.startTime.toISOString() : new Date().toISOString()
                })
            });
        } catch (error) {
            console.error('Erreur enregistrement historique appel:', error);
        }
    }

    handleCallReject() {
        this.updateCallInterface('Appel refusé');
        setTimeout(() => {
            this.endCall(true, 'rejected');
        }, 2000);
    }

    async getUserInfo(userId) {
        try {
            // D'abord essayer de récupérer depuis la liste des conversations
            const userEl = document.querySelector(`[data-user-id="${userId}"]`);
            if (userEl) {
                const nameEl = userEl.querySelector('.user-name');
                const name = nameEl ? nameEl.textContent.trim() : `Utilisateur ${userId}`;
                return {
                    name: name,
                    photo: null,
                    initials: name.split(' ').map(n => n[0]).join('').toUpperCase()
                };
            }

            // Sinon, récupérer depuis l'API
            const response = await fetch(`?action=get_user_info&user_id=${userId}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success && data.user) {
                    return {
                        name: `${data.user.prenom} ${data.user.nom}`,
                        photo: data.user.photo_profil,
                        initials: `${data.user.prenom[0]}${data.user.nom[0]}`.toUpperCase()
                    };
                }
            }
        } catch (error) {
            console.error('Erreur récupération info utilisateur:', error);
        }

        // Valeur par défaut
        return {
            name: `Utilisateur ${userId}`,
            photo: null,
            initials: 'U'
        };
    }

    getUserName(userId) {
        // Ancienne méthode conservée pour compatibilité
        const userEl = document.querySelector(`[data-user-id="${userId}"]`);
        if (userEl) {
            const nameEl = userEl.querySelector('.user-name');
            if (nameEl) {
                return nameEl.textContent.trim();
            }
        }
        return `Utilisateur ${userId}`;
    }

    showError(message) {
        // Afficher une notification d'erreur simple
        const errorDiv = document.createElement('div');
        errorDiv.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #e53e3e;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            z-index: 10001;
            font-family: system-ui, -apple-system, sans-serif;
        `;
        errorDiv.textContent = message;

        document.body.appendChild(errorDiv);

        setTimeout(() => {
            if (errorDiv.parentNode) {
                errorDiv.parentNode.removeChild(errorDiv);
            }
        }, 5000);
    }
}

// Initialiser le système d'appels
window.webrtcCaller = null;

document.addEventListener('DOMContentLoaded', () => {
    if (window.currentUserId) {
        window.webrtcCaller = new WebRTCCaller();
        console.log('WebRTC Caller initialisé');
    }
});

// Exporter pour utilisation globale
window.WebRTCCaller = WebRTCCaller;