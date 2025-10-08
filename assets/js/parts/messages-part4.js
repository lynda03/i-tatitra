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
