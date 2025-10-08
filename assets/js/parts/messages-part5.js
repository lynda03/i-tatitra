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
