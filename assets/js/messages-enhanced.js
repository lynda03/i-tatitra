// Variables globales
let currentConversationUser = null;
let conversations = [];
let messages = [];
let pollingInterval = null;
let typingCheckInterval = null;
let searchTimeout = null;
let typingTimeout = null;
let isTyping = false;
let selectedFile = null;

// Configuration
const CONFIG = {
    POLLING_INTERVAL: 30000, // 30 secondes
    TYPING_TIMEOUT: 2000, // 2 secondes
    TYPING_CHECK_INTERVAL: 3000, // 3 secondes
    MAX_FILE_SIZE: 10 * 1024 * 1024, // 10MB
    ALLOWED_FILE_TYPES: [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'application/msword', 
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain', 'application/zip'
    ]
};

// Fonctions utilitaires
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function formatTime(datetime) {
    if (!datetime) return '';
    
    const date = new Date(datetime);
    const now = new Date();
    const diff = now - date;
    const seconds = Math.floor(diff / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);
    
    if (days > 0) {
        return days === 1 ? 'Hier' : date.toLocaleDateString();
    } else if (hours > 0) {
        return `il y a ${hours}h`;
    } else if (minutes > 0) {
        return `il y a ${minutes}min`;
    } else {
        return 'À l\'instant';
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function getFileIcon(fileType) {
    if (!fileType) return 'fas fa-file';
    
    if (fileType.includes('pdf')) return 'fas fa-file-pdf';
    if (fileType.includes('word') || fileType.includes('document')) return 'fas fa-file-word';
    if (fileType.includes('excel') || fileType.includes('spreadsheet')) return 'fas fa-file-excel';
    if (fileType.includes('zip')) return 'fas fa-file-archive';
    if (fileType.includes('text')) return 'fas fa-file-alt';
    
    return 'fas fa-file';
}
// Gestion des conversations
async function loadConversations(showLoader = true) {
    if (showLoader) {
        const container = document.getElementById('conversationsList');
        if (container) {
            container.innerHTML = `
                <div class="flex justify-center items-center py-8">
                    <i class="fas fa-spinner fa-spin text-2xl text-purple-600"></i>
                </div>
            `;
        }
    }
    
    try {
        const response = await fetch('api/messages/get-conversations.php');
        const data = await response.json();
        
        if (data.success) {
            conversations = data.conversations || [];
            displayConversations(conversations);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des conversations:', error);
    }
}

function displayConversations(convs) {
    const container = document.getElementById('conversationsList');
    if (!container) return;
    
    if (!convs || convs.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-comments text-4xl mb-4"></i>
                <p>Aucune conversation</p>
                <button onclick="openNewConversationModal()" 
                        class="mt-4 text-purple-600 hover:text-purple-700">
                    <i class="fas fa-plus-circle"></i> Nouvelle conversation
                </button>
            </div>
        `;
        return;
    }
    
    let html = '';
    convs.forEach(conv => {
        const isActive = currentConversationUser == conv.user_id;
        const unreadBadge = conv.unread_count > 0 ? 
            `<span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">${conv.unread_count}</span>` : '';
        
        html += `
            <div onclick="openConversation(${conv.user_id}, '${escapeHtml(conv.user_name)}', '${conv.user_avatar || '/assets/images/default-avatar.png'}')" 
                 class="flex items-center p-3 hover:bg-gray-50 cursor-pointer transition ${isActive ? 'bg-purple-50 border-l-4 border-purple-600' : ''}">
                <img src="${conv.user_avatar || '/assets/images/default-avatar.png'}" 
                     alt="${escapeHtml(conv.user_name)}" 
                     class="w-12 h-12 rounded-full mr-3 object-cover">
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between items-start">
                        <p class="font-semibold text-gray-900 truncate">${escapeHtml(conv.user_name)}</p>
                        <span class="text-xs text-gray-500">${formatTime(conv.last_message_time)}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <p class="text-sm text-gray-600 truncate">${escapeHtml(conv.last_message || 'Aucun message')}</p>
                        ${unreadBadge}
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

function filterConversations(searchTerm) {
    if (!searchTerm) {
        displayConversations(conversations);
        return;
    }
    
    const filtered = conversations.filter(conv => 
        conv.user_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
        (conv.last_message && conv.last_message.toLowerCase().includes(searchTerm.toLowerCase()))
    );
    displayConversations(filtered);
}

async function openConversation(userId, userName, userAvatar) {
    currentConversationUser = userId;
    
    // Mettre à jour l'interface
    const emptyState = document.getElementById('emptyState');
    const chatContainer = document.getElementById('chatContainer');
    
    if (emptyState) emptyState.classList.add('hidden');
    if (chatContainer) chatContainer.classList.remove('hidden');
    
    // Mettre à jour le header du chat
    const chatUserAvatar = document.getElementById('chatUserAvatar');
    const chatUserName = document.getElementById('chatUserName');
    
    if (chatUserAvatar) chatUserAvatar.src = userAvatar;
    if (chatUserName) chatUserName.textContent = userName;
    
    // Actualiser la liste des conversations pour marquer active
    displayConversations(conversations);
    
    // Charger les messages
    await loadMessages(userId);
}
// Gestion des messages
async function loadMessages(userId) {
    const container = document.getElementById('messagesList');
    if (!container) return;
    
    container.innerHTML = `
        <div class="flex justify-center items-center py-8">
            <i class="fas fa-spinner fa-spin text-2xl text-purple-600"></i>
        </div>
    `;
    
    try {
        const response = await fetch(`api/messages/get-messages.php?user_id=${userId}`);
        const data = await response.json();
        
        if (data.success) {
            messages = data.messages || [];
            displayMessages(messages);
            scrollToBottom();
        }
    } catch (error) {
        console.error('Erreur lors du chargement des messages:', error);
        container.innerHTML = `
            <div class="text-center py-8 text-red-500">
                <i class="fas fa-exclamation-circle text-2xl mb-2"></i>
                <p>Erreur lors du chargement des messages</p>
            </div>
        `;
    }
}

function displayMessages(msgs) {
    const container = document.getElementById('messagesList');
    if (!container) return;
    
    if (!msgs || msgs.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-comments text-4xl mb-4"></i>
                <p>Aucun message. Commencez la conversation!</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    let lastDate = null;
    
    msgs.forEach(msg => {
        const msgDate = new Date(msg.created_at).toLocaleDateString();
        
        // Afficher un séparateur de date si nouveau jour
        if (msgDate !== lastDate) {
            html += `
                <div class="flex justify-center my-4">
                    <span class="bg-gray-200 text-gray-600 text-xs px-3 py-1 rounded-full">
                        ${msgDate}
                    </span>
                </div>
            `;
            lastDate = msgDate;
        }
        
        // Rendu du message selon le type
        html += renderMessage(msg);
    });
    
    container.innerHTML = html;
}

function renderMessage(msg) {
    const isMe = msg.sender_id == currentUserId;
    const time = new Date(msg.created_at).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    
    let content = '';
    
    switch(msg.message_type) {
        case 'text':
            content = `<p class="break-words">${escapeHtml(msg.message)}</p>`;
            break;
            
        case 'file':
            const fileData = msg.file_data ? JSON.parse(msg.file_data) : {};
            content = `
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="flex items-center space-x-3">
                        <i class="${getFileIcon(fileData.type)} text-2xl"></i>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold truncate">${escapeHtml(fileData.name || 'Fichier')}</p>
                            <p class="text-xs opacity-80">${formatFileSize(fileData.size || 0)}</p>
                        </div>
                        <a href="${fileData.path}" download class="text-white hover:opacity-80">
                            <i class="fas fa-download"></i>
                        </a>
                    </div>
                    ${fileData.caption ? `<p class="mt-2 text-sm">${escapeHtml(fileData.caption)}</p>` : ''}
                </div>
            `;
            break;
            
        case 'image':
            const imageData = msg.file_data ? JSON.parse(msg.file_data) : {};
            content = `
                <div class="max-w-sm">
                    <img src="${imageData.path}" alt="Image" 
                         class="rounded-lg cursor-pointer hover:opacity-90 transition"
                         onclick="openImageModal('${imageData.path}')">
                    ${imageData.caption ? `<p class="mt-2 text-sm">${escapeHtml(imageData.caption)}</p>` : ''}
                </div>
            `;
            break;
            
        default:
            content = `<p class="break-words">${escapeHtml(msg.message)}</p>`;
    }
    
    return `
        <div class="flex ${isMe ? 'justify-end' : 'justify-start'} mb-4">
            <div class="max-w-xs lg:max-w-md">
                <div class="${isMe ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-900'} 
                            rounded-2xl px-4 py-2 ${msg.message_type !== 'text' ? 'p-3' : ''}">
                    ${content}
                </div>
                <div class="flex items-center space-x-2 mt-1 ${isMe ? 'justify-end' : 'justify-start'}">
                    <span class="text-xs text-gray-500">${time}</span>
                    ${isMe && msg.is_read ? '<i class="fas fa-check-double text-xs text-blue-500"></i>' : ''}
                </div>
            </div>
        </div>
    `;
}

async function sendMessage(message, type = 'text', fileData = null) {
    if (!currentConversationUser) return;
    
    if (type === 'text' && !message.trim()) return;
    
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');
    
    // Désactiver l'interface
    if (messageInput) messageInput.disabled = true;
    if (sendButton) sendButton.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('receiver_id', currentConversationUser);
        formData.append('message', message);
        
        const response = await fetch('api/messages/send.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Vider le champ
            if (messageInput) messageInput.value = '';
            
            // Ajouter le message à la liste
            messages.push({
                id: data.message_id,
                sender_id: currentUserId,
                receiver_id: currentConversationUser,
                message: message,
                message_type: type,
                file_data: fileData ? JSON.stringify(fileData) : null,
                created_at: new Date().toISOString(),
                is_read: false
            });
            
            displayMessages(messages);
            scrollToBottom();
            
            // Actualiser les conversations
            await loadConversations(false);
        } else {
            showToast('Erreur lors de l\'envoi du message', 'error');
        }
    } catch (error) {
        console.error('Erreur lors de l\'envoi du message:', error);
        showToast('Erreur lors de l\'envoi du message', 'error');
    } finally {
        // Réactiver l'interface
        if (messageInput) messageInput.disabled = false;
        if (sendButton) sendButton.disabled = false;
        if (messageInput) messageInput.focus();
    }
}

function scrollToBottom() {
    const container = document.getElementById('messagesList');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }
}
// Typing indicators
async function handleTyping() {
    if (!currentConversationUser || isTyping) return;
    
    isTyping = true;
    
    try {
        await fetch('api/messages/typing.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                receiver_id: currentConversationUser,
                is_typing: true 
            })
        });
    } catch (error) {
        console.error('Erreur lors de l\'envoi du statut de frappe:', error);
    }
    
    // Arrêter après 2 secondes
    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(() => {
        stopTyping();
    }, CONFIG.TYPING_TIMEOUT);
}

async function stopTyping() {
    if (!currentConversationUser || !isTyping) return;
    
    isTyping = false;
    
    try {
        await fetch('api/messages/typing.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                receiver_id: currentConversationUser 
            })
        });
    } catch (error) {
        console.error('Erreur lors de l\'arrêt du statut de frappe:', error);
    }
}

async function checkTypingStatus() {
    if (!currentConversationUser) return;
    
    try {
        const response = await fetch(`api/messages/typing.php?user_id=${currentConversationUser}`);
        const data = await response.json();
        
        const typingIndicator = document.getElementById('typingIndicator');
        if (!typingIndicator) return;
        
        if (data.is_typing) {
            typingIndicator.classList.remove('hidden');
            typingIndicator.innerHTML = `
                <div class="flex items-center space-x-2 text-gray-500 text-sm px-4 py-2">
                    <div class="flex space-x-1">
                        <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
                        <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
                        <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
                    </div>
                    <span>En train d'écrire...</span>
                </div>
            `;
        } else {
            typingIndicator.classList.add('hidden');
        }
    } catch (error) {
        console.error('Erreur lors de la vérification du statut de frappe:', error);
    }
}

// Upload de fichiers
function openFileUploadModal() {
    const modal = document.getElementById('fileUploadModal');
    if (modal) {
        modal.classList.remove('hidden');
        resetFileUpload();
    }
}

function closeFileUploadModal() {
    const modal = document.getElementById('fileUploadModal');
    if (modal) {
        modal.classList.add('hidden');
        resetFileUpload();
    }
}

function resetFileUpload() {
    selectedFile = null;
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const fileCaption = document.getElementById('fileCaption');
    
    if (fileInput) fileInput.value = '';
    if (filePreview) filePreview.innerHTML = '';
    if (fileCaption) fileCaption.value = '';
}

function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    // Vérifier la taille
    if (file.size > CONFIG.MAX_FILE_SIZE) {
        showToast('Le fichier est trop volumineux (max 10MB)', 'error');
        event.target.value = '';
        return;
    }
    
    // Vérifier le type
    if (!CONFIG.ALLOWED_FILE_TYPES.includes(file.type)) {
        showToast('Type de fichier non autorisé', 'error');
        event.target.value = '';
        return;
    }
    
    selectedFile = file;
    displayFilePreview(file);
}

function displayFilePreview(file) {
    const preview = document.getElementById('filePreview');
    if (!preview) return;
    
    // Si c'est une image, afficher la prévisualisation
    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div class="relative">
                    <img src="${e.target.result}" alt="Aperçu" class="max-h-64 mx-auto rounded-lg">
                    <div class="mt-2 text-center text-sm text-gray-600">
                        <p>${escapeHtml(file.name)}</p>
                        <p>${formatFileSize(file.size)}</p>
                    </div>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    } else {
        // Afficher l'icône du fichier
        preview.innerHTML = `
            <div class="text-center py-8">
                <i class="${getFileIcon(file.type)} text-6xl text-gray-400 mb-4"></i>
                <p class="font-semibold">${escapeHtml(file.name)}</p>
                <p class="text-sm text-gray-600">${formatFileSize(file.size)}</p>
            </div>
        `;
    }
}

async function sendFile() {
    if (!selectedFile || !currentConversationUser) return;
    
    const sendButton = document.getElementById('sendFileButton');
    const caption = document.getElementById('fileCaption');
    
    if (sendButton) {
        sendButton.disabled = true;
        sendButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Envoi...';
    }
    
    try {
        const formData = new FormData();
        formData.append('file', selectedFile);
        formData.append('receiver_id', currentConversationUser);
        formData.append('caption', caption ? caption.value : '');
        
        const response = await fetch('api/messages/send-file.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Ajouter le message
            messages.push({
                id: data.message_id,
                sender_id: currentUserId,
                receiver_id: currentConversationUser,
                message: caption ? caption.value : '',
                message_type: selectedFile.type.startsWith('image/') ? 'image' : 'file',
                file_data: JSON.stringify({
                    name: selectedFile.name,
                    size: selectedFile.size,
                    type: selectedFile.type,
                    path: data.file_path,
                    caption: caption ? caption.value : ''
                }),
                created_at: new Date().toISOString(),
                is_read: false
            });
            
            displayMessages(messages);
            scrollToBottom();
            closeFileUploadModal();
            await loadConversations(false);
            
            showToast('Fichier envoyé avec succès', 'success');
        } else {
            showToast(data.message || 'Erreur lors de l\'envoi du fichier', 'error');
        }
    } catch (error) {
        console.error('Erreur lors de l\'envoi du fichier:', error);
        showToast('Erreur lors de l\'envoi du fichier', 'error');
    } finally {
        if (sendButton) {
            sendButton.disabled = false;
            sendButton.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Envoyer';
        }
    }
}
// Polling et actualisation
function startPolling() {
    // Polling des messages
    pollingInterval = setInterval(async () => {
        if (currentConversationUser) {
            await loadMessages(currentConversationUser);
        }
        await loadConversations(false);
    }, CONFIG.POLLING_INTERVAL);
    
    // Polling des indicateurs de frappe
    typingCheckInterval = setInterval(() => {
        checkTypingStatus();
    }, CONFIG.TYPING_CHECK_INTERVAL);
}

function stopPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
    
    if (typingCheckInterval) {
        clearInterval(typingCheckInterval);
        typingCheckInterval = null;
    }
}

// Notifications et toasts
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        info: 'fas fa-info-circle',
        warning: 'fas fa-exclamation-triangle'
    };
    
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    
    toast.className = `fixed bottom-4 right-4 ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg flex items-center space-x-3 z-50 transition-all`;
    toast.innerHTML = `
        <i class="${icons[type]}"></i>
        <span>${escapeHtml(message)}</span>
    `;
    
    document.body.appendChild(toast);
    
    // Animation d'entrée
    setTimeout(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
    }, 100);
    
    // Suppression après 3 secondes
    setTimeout(() => {
        toast.style.transform = 'translateY(100%)';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Modal de nouvelle conversation
function openNewConversationModal() {
    const modal = document.getElementById('newConversationModal');
    if (modal) {
        modal.classList.remove('hidden');
        loadUsers();
    }
}

function closeNewConversationModal() {
    const modal = document.getElementById('newConversationModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

async function loadUsers() {
    const container = document.getElementById('usersList');
    if (!container) return;
    
    container.innerHTML = `
        <div class="flex justify-center py-4">
            <i class="fas fa-spinner fa-spin text-xl text-purple-600"></i>
        </div>
    `;
    
    try {
        const response = await fetch('api/messages/get-users.php');
        const data = await response.json();
        
        if (data.success && data.users) {
            let html = '';
            data.users.forEach(user => {
                html += `
                    <div onclick="startNewConversation(${user.id}, '${escapeHtml(user.name)}', '${user.avatar || '/assets/images/default-avatar.png'}')"
                         class="flex items-center p-3 hover:bg-gray-50 cursor-pointer rounded-lg transition">
                        <img src="${user.avatar || '/assets/images/default-avatar.png'}" 
                             alt="${escapeHtml(user.name)}"
                             class="w-10 h-10 rounded-full mr-3 object-cover">
                        <div>
                            <p class="font-semibold">${escapeHtml(user.name)}</p>
                            <p class="text-sm text-gray-600">${escapeHtml(user.role || 'Utilisateur')}</p>
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des utilisateurs:', error);
        container.innerHTML = `
            <div class="text-center py-4 text-red-500">
                <i class="fas fa-exclamation-circle"></i>
                <p>Erreur lors du chargement</p>
            </div>
        `;
    }
}

function startNewConversation(userId, userName, userAvatar) {
    closeNewConversationModal();
    openConversation(userId, userName, userAvatar);
}

// Modal d'image
function openImageModal(imageSrc) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-90 flex items-center justify-center z-50 p-4';
    modal.onclick = () => modal.remove();
    
    modal.innerHTML = `
        <div class="relative max-w-4xl max-h-full">
            <button onclick="this.parentElement.parentElement.remove()" 
                    class="absolute top-4 right-4 text-white text-2xl hover:text-gray-300">
                <i class="fas fa-times"></i>
            </button>
            <img src="${imageSrc}" alt="Image" class="max-w-full max-h-screen rounded-lg">
        </div>
    `;
    
    document.body.appendChild(modal);
}

// Event listeners
function initializeEventListeners() {
    // Message input
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage(messageInput.value);
            }
        });
        
        messageInput.addEventListener('input', () => {
            handleTyping();
        });
    }
    
    // Send button
    const sendButton = document.getElementById('sendButton');
    if (sendButton) {
        sendButton.addEventListener('click', () => {
            const input = document.getElementById('messageInput');
            if (input) sendMessage(input.value);
        });
    }
    
    // File upload button
    const attachButton = document.getElementById('attachButton');
    if (attachButton) {
        attachButton.addEventListener('click', openFileUploadModal);
    }
    
    // File input
    const fileInput = document.getElementById('fileInput');
    if (fileInput) {
        fileInput.addEventListener('change', handleFileSelect);
    }
    
    // Send file button
    const sendFileButton = document.getElementById('sendFileButton');
    if (sendFileButton) {
        sendFileButton.addEventListener('click', sendFile);
    }
    
    // Search conversations
    const searchInput = document.getElementById('searchConversations');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                filterConversations(e.target.value);
            }, 300);
        });
    }
    
    // Close modals on click outside
    const modals = ['fileUploadModal', 'newConversationModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        }
    });
    
    // Window events
    window.addEventListener('beforeunload', () => {
        stopPolling();
        stopTyping();
    });
}

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    initializeEventListeners();
    loadConversations();
    startPolling();
});
