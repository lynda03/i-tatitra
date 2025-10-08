/**
 * Gestionnaire de notifications en temps réel avec Server-Sent Events
 */
class RealtimeNotifications {
    constructor() {
        this.eventSource = null;
        this.reconnectInterval = 5000;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 10;
        this.listeners = new Map();
        this.isConnected = false;
    }

    /**
     * Initialise la connexion SSE
     */
    connect() {
        // TEMPORAIREMENT DÉSACTIVÉ - Le fichier realtime.php n'existe pas encore
        console.log('Notifications temps réel temporairement désactivées');
        return;

        /*
        if (this.eventSource) {
            this.disconnect();
        }

        try {
            // Utiliser le chemin complet avec /I-Tatitra
            const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
            this.eventSource = new EventSource(basePath + '/api/notifications/realtime.php');
            
            // Événement de connexion
            this.eventSource.addEventListener('connected', (e) => {
                console.log('Connected to notification stream');
                this.isConnected = true;
                this.reconnectAttempts = 0;
                this.emit('connected', JSON.parse(e.data));
            });

            // Nouvelles notifications
            this.eventSource.addEventListener('notification', (e) => {
                const notification = JSON.parse(e.data);
                this.handleNotification(notification);
            });

            // Indicateurs de frappe
            this.eventSource.addEventListener('typing', (e) => {
                const data = JSON.parse(e.data);
                this.emit('typing', data.users);
            });

            // Nouveaux messages
            this.eventSource.addEventListener('new_messages', (e) => {
                const data = JSON.parse(e.data);
                this.emit('new_messages', data.messages);
            });

            // Heartbeat
            this.eventSource.addEventListener('heartbeat', (e) => {
                // Keep connection alive
                this.emit('heartbeat', JSON.parse(e.data));
            });

            // Gestion des erreurs
            this.eventSource.addEventListener('error', (e) => {
                console.error('SSE Error:', e);
                this.isConnected = false;
                
                if (this.eventSource.readyState === EventSource.CLOSED) {
                    this.reconnect();
                }
            });

            // Erreur de connexion
            this.eventSource.onerror = (error) => {
                console.error('EventSource failed:', error);
                this.isConnected = false;
                this.eventSource.close();
                this.reconnect();
            };

        } catch (error) {
            console.error('Failed to create EventSource:', error);
            this.reconnect();
        }
        */
    }

    /**
     * Reconnexion automatique
     */
    reconnect() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts) {
            console.error('Max reconnection attempts reached');
            this.emit('max_reconnect_failed');
            return;
        }

        this.reconnectAttempts++;
        console.log(`Reconnecting in ${this.reconnectInterval}ms... (Attempt ${this.reconnectAttempts})`);
        
        setTimeout(() => {
            this.connect();
        }, this.reconnectInterval);
    }

    /**
     * Déconnexion
     */
    disconnect() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
            this.isConnected = false;
        }
    }

    /**
     * Gère une nouvelle notification
     */
    handleNotification(notification) {
        // Afficher un toast
        this.showToast(notification);
        
        // Jouer un son
        this.playNotificationSound();
        
        // Mettre à jour le compteur de notifications
        this.updateNotificationCount();
        
        // Émettre l'événement
        this.emit('notification', notification);
        
        // Si c'est un message, émettre un événement spécifique
        if (notification.type === 'message') {
            this.emit('new_message_notification', notification);
        }
    }

    /**
     * Affiche un toast de notification
     */
    showToast(notification) {
        // Créer le toast si la fonction existe
        if (typeof window.showToast === 'function') {
            window.showToast(notification.message, notification.type === 'error' ? 'error' : 'success');
            return;
        }

        // Sinon, créer un toast simple
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 animate-slide-in';
        toast.innerHTML = `
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    ${this.getNotificationIcon(notification.type)}
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-gray-900">${notification.titre || 'Nouvelle notification'}</p>
                    <p class="mt-1 text-sm text-gray-500">${notification.message}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-4 flex-shrink-0">
                    <i class="fas fa-times text-gray-400 hover:text-gray-500"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Supprimer automatiquement après 5 secondes
        setTimeout(() => {
            toast.remove();
        }, 5000);
    }

    /**
     * Retourne l'icône selon le type de notification
     */
    getNotificationIcon(type) {
        const icons = {
            'message': '<i class="fas fa-envelope text-blue-500"></i>',
            'exam': '<i class="fas fa-clipboard-check text-green-500"></i>',
            'course': '<i class="fas fa-book text-purple-500"></i>',
            'badge': '<i class="fas fa-trophy text-yellow-500"></i>',
            'system': '<i class="fas fa-info-circle text-gray-500"></i>',
            'error': '<i class="fas fa-exclamation-triangle text-red-500"></i>'
        };
        
        return icons[type] || icons['system'];
    }

    /**
     * Joue un son de notification
     */
    playNotificationSound() {
        try {
            const audio = new Audio('/assets/sounds/notification.mp3');
            audio.volume = 0.3;
            audio.play().catch(e => {
                // Silently fail if autoplay is blocked
            });
        } catch (e) {
            // No sound file or audio not supported
        }
    }

    /**
     * Met à jour le compteur de notifications
     */
    updateNotificationCount() {
        const badge = document.querySelector('#notification-count');
        if (badge) {
            const currentCount = parseInt(badge.textContent) || 0;
            badge.textContent = currentCount + 1;
            badge.classList.remove('hidden');
        }
    }

    /**
     * Ajoute un écouteur d'événement
     */
    on(event, callback) {
        if (!this.listeners.has(event)) {
            this.listeners.set(event, []);
        }
        this.listeners.get(event).push(callback);
    }

    /**
     * Supprime un écouteur d'événement
     */
    off(event, callback) {
        if (this.listeners.has(event)) {
            const callbacks = this.listeners.get(event);
            const index = callbacks.indexOf(callback);
            if (index > -1) {
                callbacks.splice(index, 1);
            }
        }
    }

    /**
     * Émet un événement
     */
    emit(event, data) {
        if (this.listeners.has(event)) {
            this.listeners.get(event).forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    console.error(`Error in event listener for ${event}:`, error);
                }
            });
        }
    }

    /**
     * Demande la permission pour les notifications du navigateur
     */
    async requestBrowserNotificationPermission() {
        if (!('Notification' in window)) {
            console.log('Browser does not support notifications');
            return false;
        }

        if (Notification.permission === 'granted') {
            return true;
        }

        if (Notification.permission !== 'denied') {
            const permission = await Notification.requestPermission();
            return permission === 'granted';
        }

        return false;
    }

    /**
     * Affiche une notification du navigateur
     */
    showBrowserNotification(title, options = {}) {
        if (Notification.permission === 'granted') {
            const notification = new Notification(title, {
                icon: '/assets/images/logo.jpg',
                badge: '/assets/images/logo.jpg',
                ...options
            });

            notification.onclick = () => {
                window.focus();
                notification.close();
            };

            setTimeout(() => notification.close(), 5000);
        }
    }
}

// Instance globale
window.realtimeNotifications = new RealtimeNotifications();

// Initialisation automatique au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
    // Connecter si l'utilisateur est authentifié
    if (document.querySelector('meta[name="user-id"]')) {
        window.realtimeNotifications.connect();
        
        // Demander la permission pour les notifications
        window.realtimeNotifications.requestBrowserNotificationPermission();
        
        // Écouter les nouvelles notifications pour les afficher dans le navigateur
        window.realtimeNotifications.on('notification', (notification) => {
            if (document.hidden) {
                window.realtimeNotifications.showBrowserNotification(
                    notification.titre || 'Nouvelle notification',
                    {
                        body: notification.message,
                        tag: 'notification-' + notification.id
                    }
                );
            }
        });
    }
});

// Déconnexion lors de la fermeture de la page
window.addEventListener('beforeunload', () => {
    if (window.realtimeNotifications) {
        window.realtimeNotifications.disconnect();
    }
});
