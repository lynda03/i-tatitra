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
