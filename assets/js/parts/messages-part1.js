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
