// Variables globales
let currentConversationUserId = null;
let typingTimer = null;
let isTyping = false;
let isRecording = false;
let mediaRecorder = null;
let recordedChunks = [];
let selectedFiles = [];

// Fonction d'initialisation
document.addEventListener('DOMContentLoaded', function() {
    console.log('Messages page loaded');

    // Initialiser les événements
    initializeEventListeners();
});

function initializeEventListeners() {
    // Événement pour l'input de message
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        messageInput.addEventListener('input', handleTyping);
    }

    // Fermer l'emoji picker si on clique ailleurs
    document.addEventListener('click', function(event) {
        const emojiPicker = document.getElementById('emojiPicker');
        const emojiButton = document.querySelector('[onclick="toggleEmojiPicker()"]');

        if (emojiPicker && emojiButton &&
            !emojiPicker.contains(event.target) &&
            !emojiButton.contains(event.target)) {
            emojiPicker.classList.add('hidden');
        }
    });
}

// Ouvrir une nouvelle conversation
function openNewConversation() {
    const modal = document.getElementById('newConversationModal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}

// Fermer le modal de nouvelle conversation
function closeNewConversation() {
    const modal = document.getElementById('newConversationModal');
    const searchInput = document.getElementById('searchUsersInput');

    if (modal) modal.classList.add('hidden');
    if (searchInput) searchInput.value = '';
    filterUsers();
}

// Filtrer les utilisateurs
function filterUsers() {
    const searchTerm = document.getElementById('searchUsersInput')?.value.toLowerCase() || '';
    const userItems = document.querySelectorAll('.user-item');

    userItems.forEach(item => {
        const userName = item.querySelector('.user-name');
        if (userName) {
            const nameText = userName.textContent.toLowerCase();
            if (nameText.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        }
    });
}

// Filtrer les conversations
function filterConversations() {
    const searchTerm = document.getElementById('searchConversations')?.value.toLowerCase() || '';
    const convItems = document.querySelectorAll('.conversation-item');

    convItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// Démarrer une conversation
function startConversation(userId, userName) {
    closeNewConversation();
    loadConversation(userId, userName);
}

// Charger une conversation
function loadConversation(userId, userName) {
    currentConversationUserId = userId;

    console.log('Loading conversation with user:', userId, userName);

    // Masquer l'état vide et afficher le chat
    const emptyState = document.getElementById('emptyState');
    const chatContainer = document.getElementById('chatContainer');

    if (emptyState) emptyState.classList.add('hidden');
    if (chatContainer) chatContainer.classList.remove('hidden');

    // Mettre à jour l'en-tête
    const chatUserName = document.getElementById('chatUserName');
    const chatUserInitials = document.getElementById('chatUserInitials');

    if (chatUserName) chatUserName.textContent = userName;
    if (chatUserInitials) {
        const initials = userName.split(' ').map(n => n[0]).join('').toUpperCase();
        chatUserInitials.textContent = initials;
    }

    // Charger les messages
    loadMessages(userId);

    // Marquer la conversation comme active
    document.querySelectorAll('.conversation-item').forEach(item => {
        item.classList.remove('active');
    });
}

// Charger les messages
function loadMessages(userId) {
    const messagesList = document.getElementById('messagesList');
    if (!messagesList) return;

    messagesList.innerHTML = `
        <div class="text-center py-4 text-slate-500">
            <i class="fas fa-spinner fa-spin text-2xl"></i>
            <p class="mt-2">Chargement des messages...</p>
        </div>
    `;

    fetch(`api/messages.php?action=messages&user_id=${userId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Messages loaded:', data);
            if (data.messages) {
                displayMessages(data.messages);
                markAsRead(userId);
            } else {
                messagesList.innerHTML = `
                    <div class="text-center py-8 text-slate-400">
                        <p>Début de la conversation</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Erreur chargement messages:', error);
            messagesList.innerHTML = `
                <div class="text-center py-8 text-red-400">
                    <p>Erreur de chargement</p>
                    <p class="text-sm mt-1">Vérifiez votre connexion</p>
                </div>
            `;
        });
}

// Afficher les messages
function displayMessages(messages) {
    const messagesList = document.getElementById('messagesList');
    if (!messagesList) return;

    if (messages.length === 0) {
        messagesList.innerHTML = `
            <div class="text-center py-8 text-slate-400">
                <p>Début de la conversation</p>
            </div>
        `;
        return;
    }

    let messagesHtml = '';
    const currentUserId = window.CURRENT_USER_ID;

    messages.forEach(message => {
        const isSent = message.sender_id == currentUserId;
        const messageTime = new Date(message.created_at).toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit'
        });

        messagesHtml += `
            <div class="flex ${isSent ? 'justify-end' : 'justify-start'} mb-4">
                <div class="message-bubble ${isSent ? 'sent' : 'received'} px-4 py-2 rounded-2xl">
                    ${renderMessageContent(message)}
                    <p class="text-xs mt-1 ${isSent ? 'opacity-70' : 'text-slate-500'}">${messageTime}</p>
                </div>
            </div>
        `;
    });

    messagesList.innerHTML = messagesHtml;
    messagesList.scrollTop = messagesList.scrollHeight;
}

// Rendre le contenu du message selon son type
function renderMessageContent(message) {
    switch(message.message_type) {
        case 'image':
            return `<img src="${message.file_path}" alt="Image" class="max-w-xs rounded-lg mb-2">
                    <p>${escapeHtml(message.content)}</p>`;
        case 'file':
            return `<div class="flex items-center bg-white bg-opacity-20 rounded-lg p-2 mb-2">
                        <i class="fas fa-file mr-2"></i>
                        <a href="${message.file_path}" target="_blank" class="hover:underline">${message.content}</a>
                    </div>`;
        case 'voice':
            return `<div class="flex items-center bg-white bg-opacity-20 rounded-lg p-2 mb-2">
                        <i class="fas fa-play mr-2"></i>
                        <audio controls class="max-w-xs">
                            <source src="${message.file_path}" type="audio/mpeg">
                        </audio>
                    </div>`;
        default:
            return `<p>${escapeHtml(message.content)}</p>`;
    }
}

// Marquer les messages comme lus
function markAsRead(otherUserId) {
    fetch('api/messages.php', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'mark_read',
            other_user_id: otherUserId
        })
    }).catch(error => console.error('Erreur marquage lu:', error));
}

// Envoyer un message
function sendMessage(event) {
    event.preventDefault();

    const input = document.getElementById('messageInput');
    const message = input?.value.trim() || '';

    if ((!message && selectedFiles.length === 0) || !currentConversationUserId) {
        console.log('No message content or no conversation selected');
        return;
    }

    const sendButton = document.getElementById('sendButton');
    if (sendButton) sendButton.disabled = true;

    // Créer FormData pour envoyer fichiers et texte
    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('recipient_id', currentConversationUserId);
    formData.append('content', message);
    formData.append('message_type', selectedFiles.length > 0 ? 'file' : 'text');

    // Ajouter les fichiers
    selectedFiles.forEach((file, index) => {
        formData.append(`file_${index}`, file);
    });

    console.log('Sending message:', message, 'to user:', currentConversationUserId);

    fetch('api/messages.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        console.log('Message sent response:', data);
        if (data.success && data.message) {
            const messagesList = document.getElementById('messagesList');
            if (messagesList) {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'flex justify-end mb-4';
                const messageTime = new Date(data.message.created_at).toLocaleTimeString('fr-FR', {
                    hour: '2-digit',
                    minute: '2-digit'
                });

                messageDiv.innerHTML = `
                    <div class="message-bubble sent px-4 py-2 rounded-2xl">
                        ${renderMessageContent(data.message)}
                        <p class="text-xs mt-1 opacity-70">${messageTime}</p>
                    </div>
                `;
                messagesList.appendChild(messageDiv);
                messagesList.scrollTop = messagesList.scrollHeight;
            }

            if (input) input.value = '';
            clearSelectedFiles();
        } else {
            console.error('Erreur envoi message:', data.error);
            alert('Erreur lors de l\'envoi du message: ' + (data.error || 'Erreur inconnue'));
        }
    })
    .catch(error => {
        console.error('Erreur réseau:', error);
        alert('Erreur de connexion: ' + error.message);
    })
    .finally(() => {
        if (sendButton) sendButton.disabled = false;
    });
}

// Gestion des fichiers
function handleFileSelect(event) {
    const files = Array.from(event.target.files);
    selectedFiles = [...selectedFiles, ...files];
    displayFilePreview();
}

function displayFilePreview() {
    const previewArea = document.getElementById('filePreviewArea');
    const previewContainer = document.getElementById('filePreviews');

    if (!previewArea || !previewContainer) return;

    if (selectedFiles.length === 0) {
        previewArea.classList.add('hidden');
        return;
    }

    previewArea.classList.remove('hidden');
    previewContainer.innerHTML = '';

    selectedFiles.forEach((file, index) => {
        const filePreview = document.createElement('div');
        filePreview.className = 'file-preview';

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                filePreview.innerHTML = `
                    <img src="${e.target.result}" alt="Preview">
                    <button class="file-preview-remove" onclick="removeFile(${index})">×</button>
                `;
            };
            reader.readAsDataURL(file);
        } else {
            filePreview.innerHTML = `
                <div class="bg-slate-200 p-4 rounded-lg flex items-center">
                    <i class="fas fa-file mr-2"></i>
                    <span class="text-sm">${file.name}</span>
                    <button class="file-preview-remove" onclick="removeFile(${index})">×</button>
                </div>
            `;
        }

        previewContainer.appendChild(filePreview);
    });
}

function removeFile(index) {
    selectedFiles.splice(index, 1);
    displayFilePreview();
}

function clearSelectedFiles() {
    selectedFiles = [];
    displayFilePreview();
    const fileInput = document.getElementById('fileInput');
    if (fileInput) fileInput.value = '';
}

// Emoji picker
function toggleEmojiPicker() {
    const picker = document.getElementById('emojiPicker');
    if (picker) {
        picker.classList.toggle('hidden');
    }
}

function insertEmoji(emoji) {
    const input = document.getElementById('messageInput');
    if (input) {
        input.value += emoji;
        input.focus();
    }
}

// Enregistrement vocal
function toggleVoiceRecording() {
    if (isRecording) {
        stopRecording();
    } else {
        startRecording();
    }
}

function startRecording() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert('Votre navigateur ne supporte pas l\'enregistrement audio');
        return;
    }

    navigator.mediaDevices.getUserMedia({ audio: true })
        .then(stream => {
            isRecording = true;
            const voiceButton = document.getElementById('voiceButton');
            const voiceRecorder = document.getElementById('voiceRecorder');

            if (voiceButton) voiceButton.classList.add('text-red-600');
            if (voiceRecorder) voiceRecorder.classList.remove('hidden');

            mediaRecorder = new MediaRecorder(stream);
            recordedChunks = [];

            mediaRecorder.ondataavailable = event => {
                if (event.data.size > 0) {
                    recordedChunks.push(event.data);
                }
            };

            mediaRecorder.onstop = () => {
                const blob = new Blob(recordedChunks, { type: 'audio/wav' });
                sendVoiceMessage(blob);
                stream.getTracks().forEach(track => track.stop());
            };

            mediaRecorder.start();
        })
        .catch(error => {
            console.error('Erreur accès microphone:', error);
            alert('Impossible d\'accéder au microphone: ' + error.message);
        });
}

function stopRecording() {
    if (mediaRecorder && isRecording) {
        mediaRecorder.stop();
        isRecording = false;
        const voiceButton = document.getElementById('voiceButton');
        const voiceRecorder = document.getElementById('voiceRecorder');

        if (voiceButton) voiceButton.classList.remove('text-red-600');
        if (voiceRecorder) voiceRecorder.classList.add('hidden');
    }
}

function sendVoiceMessage(blob) {
    if (!currentConversationUserId) return;

    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('recipient_id', currentConversationUserId);
    formData.append('content', 'Message vocal');
    formData.append('message_type', 'voice');
    formData.append('voice_file', blob, 'voice-message.wav');

    fetch('api/messages.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadMessages(currentConversationUserId);
        } else {
            console.error('Erreur envoi vocal:', data.error);
            alert('Erreur lors de l\'envoi du message vocal');
        }
    })
    .catch(error => {
        console.error('Erreur envoi vocal:', error);
        alert('Erreur de connexion lors de l\'envoi vocal');
    });
}

// Appels audio/vidéo
function startAudioCall() {
    if (!currentConversationUserId) return;
    alert('Démarrage de l\'appel audio... (Fonctionnalité en développement)');
    // TODO: Intégrer WebRTC pour les appels
}

function startVideoCall() {
    if (!currentConversationUserId) return;
    alert('Démarrage de l\'appel vidéo... (Fonctionnalité en développement)');
    // TODO: Intégrer WebRTC pour les appels vidéo
}

function toggleChatInfo() {
    alert('Informations du chat (Fonctionnalité en développement)');
}

// Fonction pour échapper le HTML
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Gérer la frappe
function handleTyping() {
    if (!isTyping) {
        isTyping = true;
        // TODO: Envoyer l'événement de frappe via WebSocket
    }

    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => {
        isTyping = false;
        // TODO: Arrêter l'événement de frappe
    }, 1000);
}