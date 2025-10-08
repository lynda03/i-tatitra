// Variables globales
let currentConversationUser = null;
let conversations = [];
let messages = [];
let pollingInterval = null;
let searchTimeout = null;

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

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    loadConversations();
    
    // Polling pour les nouvelles conversations et messages
    pollingInterval = setInterval(() => {
        if (currentConversationUser) {
            loadMessages(currentConversationUser, false);
        }
        loadConversations(false);
    }, 30000); // Toutes les 30 secondes
    
    // Recherche de conversations
    const searchConv = document.getElementById('searchConversations');
    if (searchConv) {
        searchConv.addEventListener('input', function(e) {
            filterConversations(e.target.value);
        });
    }
    
    // Recherche d'utilisateurs
    const searchUsersInput = document.getElementById('searchUsers');
    if (searchUsersInput) {
        searchUsersInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            
            if (query.length < 2) {
                document.getElementById('userSearchResults').innerHTML = 
                    '<p class="text-gray-500 text-center py-4">Tapez au moins 2 caractères pour rechercher</p>';
                return;
            }
            
            searchTimeout = setTimeout(() => searchUsers(query), 300);
        });
    }
    
    // Auto-resize du textarea
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }
});
// Charger les conversations
async function loadConversations(showLoader = true) {
    if (showLoader) {
        const container = document.getElementById('conversationsList');
        if (container) {
            container.innerHTML = 
                '<div class="p-4 text-center text-gray-500">' +
                '<i class="fas fa-spinner fa-spin text-2xl mb-2"></i>' +
                '<p>Chargement des conversations...</p></div>';
        }
    }
    
    try {
        const response = await fetch('api/messages/get-conversations.php');
        const data = await response.json();
        
        if (data.success) {
            conversations = data.conversations;
            displayConversations(conversations);
        } else {
            console.error('Erreur:', data.message);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des conversations:', error);
    }
}

// Afficher les conversations
function displayConversations(convs) {
    const container = document.getElementById('conversationsList');
    if (!container) return;
    
    if (convs.length === 0) {
        container.innerHTML = 
            '<div class="p-4 text-center text-gray-500">' +
            '<i class="fas fa-comments-slash text-3xl mb-2"></i>' +
            '<p>Aucune conversation</p>' +
            '<button onclick="openNewConversationModal()" class="mt-2 text-purple-600 hover:text-purple-700">' +
            'Démarrer une conversation</button></div>';
        return;
    }
    
    let html = '';
    convs.forEach(conv => {
        const isActive = currentConversationUser === conv.other_user_id;
        const unreadBadge = conv.unread_count > 0 ? 
            `<span class="bg-purple-600 text-white text-xs px-2 py-1 rounded-full">${conv.unread_count}</span>` : '';
        
        html += `
            <div class="conversation-item p-4 cursor-pointer border-b border-gray-100 ${isActive ? 'active' : ''}" 
                 onclick="openConversation(${conv.other_user_id}, '${escapeHtml(conv.other_user_name)}', '${conv.other_user_avatar || ''}')">
                <div class="flex items-center">
                    <div class="flex-shrink-0 mr-3">
                        ${conv.other_user_avatar ? 
                            `<img src="${conv.other_user_avatar}" alt="${escapeHtml(conv.other_user_name)}" 
                                 class="w-12 h-12 rounded-full object-cover">` :
                            `<div class="w-12 h-12 rounded-full bg-gradient-to-br from-purple-400 to-indigo-600 
                                    flex items-center justify-center text-white font-semibold">
                                ${conv.other_user_name.charAt(0).toUpperCase()}
                            </div>`
                        }
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(conv.other_user_name)}</p>
                            ${unreadBadge}
                        </div>
                        <p class="text-sm text-gray-500 truncate">${conv.last_message ? escapeHtml(conv.last_message) : 'Aucun message'}</p>
                        <p class="text-xs text-gray-400 mt-1">${formatTime(conv.last_message_time)}</p>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// Filtrer les conversations
function filterConversations(query) {
    const filtered = conversations.filter(conv => 
        conv.other_user_name.toLowerCase().includes(query.toLowerCase()) ||
        (conv.last_message && conv.last_message.toLowerCase().includes(query.toLowerCase()))
    );
    displayConversations(filtered);
}

// Ouvrir une conversation
async function openConversation(userId, userName, userAvatar) {
    currentConversationUser = userId;
    
    // Mettre à jour l'UI
    document.querySelectorAll('.conversation-item').forEach(item => {
        item.classList.remove('active');
    });
    if (event && event.currentTarget) {
        event.currentTarget.classList.add('active');
    }
    
    // Mettre à jour le header du chat
    const chatUserInfo = document.getElementById('chatUserInfo');
    if (chatUserInfo) {
        chatUserInfo.innerHTML = `
            ${userAvatar ? 
                `<img src="${userAvatar}" alt="${escapeHtml(userName)}" 
                     class="w-10 h-10 rounded-full object-cover mr-3">` :
                `<div class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-400 to-indigo-600 
                        flex items-center justify-center text-white font-semibold mr-3">
                    ${userName.charAt(0).toUpperCase()}
                </div>`
            }
            <div>
                <p class="font-semibold">${escapeHtml(userName)}</p>
                <p class="text-xs text-gray-500">En ligne</p>
            </div>
        `;
    }
    
    const chatActions = document.getElementById('chatActions');
    const messageInputArea = document.getElementById('messageInputArea');
    if (chatActions) chatActions.classList.remove('hidden');
    if (messageInputArea) messageInputArea.classList.remove('hidden');
    
    // Charger les messages
    await loadMessages(userId);
}

// Charger les messages
async function loadMessages(userId, showLoader = true) {
    if (showLoader) {
        const container = document.getElementById('messagesContainer');
        if (container) {
            container.innerHTML = 
                '<div class="flex items-center justify-center h-full">' +
                '<i class="fas fa-spinner fa-spin text-3xl text-gray-400"></i></div>';
        }
    }
    
    try {
        const response = await fetch(`api/messages/get-messages.php?user_id=${userId}`);
        const data = await response.json();
        
        if (data.success) {
            messages = data.messages;
            displayMessages(messages);
        } else {
            console.error('Erreur:', data.message);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des messages:', error);
    }
}

// Afficher les messages
function displayMessages(msgs) {
    const container = document.getElementById('messagesContainer');
    if (!container) return;
    
    if (msgs.length === 0) {
        container.innerHTML = 
            '<div class="flex items-center justify-center h-full text-gray-400">' +
            '<div class="text-center">' +
            '<i class="fas fa-comment-dots text-5xl mb-3"></i>' +
            '<p>Aucun message pour le moment</p>' +
            '<p class="text-sm mt-1">Envoyez le premier message!</p>' +
            '</div></div>';
        return;
    }
    
    let html = '';
    let lastDate = '';
    
    msgs.forEach(msg => {
        const msgDate = new Date(msg.created_at).toLocaleDateString();
        const isSent = msg.is_sent;
        
        // Séparateur de date
        if (msgDate !== lastDate) {
            html += `
                <div class="text-center my-4">
                    <span class="bg-gray-200 text-gray-600 px-3 py-1 rounded-full text-xs">
                        ${msgDate === new Date().toLocaleDateString() ? "Aujourd'hui" : msgDate}
                    </span>
                </div>
            `;
            lastDate = msgDate;
        }
        
        // Message
        html += `
            <div class="flex ${isSent ? 'justify-end' : 'justify-start'} mb-4">
                <div class="message-bubble ${isSent ? 'sent' : 'received'} p-3 rounded-lg">
                    <p class="text-sm">${escapeHtml(msg.message)}</p>
                    <p class="text-xs ${isSent ? 'text-purple-200' : 'text-gray-500'} mt-1">
                        ${formatTime(msg.created_at)}
                        ${isSent && msg.is_read ? ' <i class="fas fa-check-double"></i>' : ''}
                    </p>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    
    // Scroll vers le bas
    container.scrollTop = container.scrollHeight;
}

// Envoyer un message
async function sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    
    if (!message || !currentConversationUser) return;
    
    const sendButton = document.getElementById('sendButton');
    if (sendButton) sendButton.disabled = true;
    
    try {
        const response = await fetch('api/messages/send-message.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                receiver_id: currentConversationUser,
                message: message
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            input.value = '';
            input.style.height = 'auto';
            
            // Recharger les messages et conversations
            await loadMessages(currentConversationUser);
            await loadConversations(false);
        } else {
            alert('Erreur: ' + data.message);
        }
    } catch (error) {
        console.error('Erreur lors de l\'envoi du message:', error);
        alert('Erreur lors de l\'envoi du message');
    } finally {
        if (sendButton) sendButton.disabled = false;
    }
}

// Gérer la touche Enter
function handleMessageKeyPress(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

// Rechercher des utilisateurs
async function searchUsers(query) {
    const resultsContainer = document.getElementById('userSearchResults');
    if (!resultsContainer) return;
    
    resultsContainer.innerHTML = 
        '<div class="text-center py-4">' +
        '<i class="fas fa-spinner fa-spin text-gray-400"></i>' +
        '</div>';
    
    try {
        const response = await fetch(`api/messages/search-users.php?query=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success) {
            if (data.users.length === 0) {
                resultsContainer.innerHTML = 
                    '<p class="text-gray-500 text-center py-4">Aucun utilisateur trouvé</p>';
            } else {
                let html = '';
                data.users.forEach(user => {
                    html += `
                        <div class="p-3 hover:bg-gray-50 cursor-pointer rounded" 
                             onclick="startConversation(${user.id}, '${escapeHtml(user.name)}')">
                            <div class="flex items-center">
                                ${user.avatar ? 
                                    `<img src="${user.avatar}" alt="${escapeHtml(user.name)}" 
                                         class="w-10 h-10 rounded-full object-cover mr-3">` :
                                    `<div class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-400 to-indigo-600 
                                            flex items-center justify-center text-white font-semibold mr-3">
                                        ${user.name.charAt(0).toUpperCase()}
                                    </div>`
                                }
                                <div>
                                    <p class="font-medium">${escapeHtml(user.name)}</p>
                                    <p class="text-sm text-gray-500">${escapeHtml(user.email)}</p>
                                </div>
                            </div>
                        </div>
                    `;
                });
                resultsContainer.innerHTML = html;
            }
        } else {
            resultsContainer.innerHTML = 
                '<p class="text-red-500 text-center py-4">Erreur lors de la recherche</p>';
        }
    } catch (error) {
        console.error('Erreur lors de la recherche d\'utilisateurs:', error);
        resultsContainer.innerHTML = 
            '<p class="text-red-500 text-center py-4">Erreur lors de la recherche</p>';
    }
}

// Démarrer une nouvelle conversation
function startConversation(userId, userName) {
    closeNewConversationModal();
    
    // Vérifier si la conversation existe déjà
    const existingConv = conversations.find(c => c.other_user_id === userId);
    if (existingConv) {
        openConversation(userId, userName, existingConv.other_user_avatar || '');
    } else {
        // Ouvrir directement la conversation
        openConversation(userId, userName, '');
        // Recharger les conversations pour inclure la nouvelle
        setTimeout(() => loadConversations(false), 1000);
    }
}

// Modal functions
function openNewConversationModal() {
    const modal = document.getElementById('newConversationModal');
    if (modal) {
        modal.classList.remove('hidden');
        const searchInput = document.getElementById('searchUsers');
        if (searchInput) searchInput.focus();
    }
}

function closeNewConversationModal() {
    const modal = document.getElementById('newConversationModal');
    if (modal) {
        modal.classList.add('hidden');
        const searchInput = document.getElementById('searchUsers');
        if (searchInput) searchInput.value = '';
        const resultsContainer = document.getElementById('userSearchResults');
        if (resultsContainer) {
            resultsContainer.innerHTML = 
                '<p class="text-gray-500 text-center py-4">Tapez au moins 2 caractères pour rechercher</p>';
        }
    }
}
