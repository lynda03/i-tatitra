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
