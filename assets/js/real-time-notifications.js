/**
 * I-Tatitra - Gestionnaire de notifications temps réel
 * Utilise Server-Sent Events (SSE) pour les notifications en temps réel
 */

class RealTimeNotificationManager {
    constructor() {
        this.eventSource = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 1000;
        this.lastNotificationId = 0;
        this.lastMessageCheck = new Date().toISOString();
        this.lastGamificationCheck = new Date().toISOString();
        
        this.init();
    }
    
    init() {
        this.setupUI();
        this.connect();
        this.setupEventHandlers();
    }
    
    connect() {
        if (this.eventSource) {
            this.eventSource.close();
        }
        
        const url = `/I-Tatitra/api/notifications/real-time-stream.php?` +
                   `lastNotificationId=${this.lastNotificationId}&` +
                   `lastMessageCheck=${encodeURIComponent(this.lastMessageCheck)}&` +
                   `lastGamificationCheck=${encodeURIComponent(this.lastGamificationCheck)}`;
        
        this.eventSource = new EventSource(url);
        
        this.eventSource.onopen = () => {
            this.isConnected = true;
            this.reconnectAttempts = 0;
            this.updateConnectionStatus('connected');
            console.log('Connexion SSE établie');
        };
        
        this.eventSource.onerror = (error) => {
            this.isConnected = false;
            this.updateConnectionStatus('disconnected');
            console.error('Erreur SSE:', error);
            
            if (this.reconnectAttempts < this.maxReconnectAttempts) {
                setTimeout(() => {
                    this.reconnectAttempts++;
                    this.connect();
                }, this.reconnectDelay * this.reconnectAttempts);
            }
        };
        
        this.eventSource.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                this.handleGenericMessage(data);
            } catch (e) {
                console.error('Erreur parsing message SSE:', e);
            }
        };
        
        // Événements spécifiques
        this.eventSource.addEventListener('connected', (event) => {
            const data = JSON.parse(event.data);
            this.handleConnection(data);
        });
        
        this.eventSource.addEventListener('notification', (event) => {
            const data = JSON.parse(event.data);
            this.handleNotification(data);
            this.lastNotificationId = Math.max(this.lastNotificationId, data.id);
        });
        
        this.eventSource.addEventListener('new_messages', (event) => {
            const data = JSON.parse(event.data);
            this.handleNewMessages(data);
            this.lastMessageCheck = new Date().toISOString();
        });
        
        this.eventSource.addEventListener('badge_unlocked', (event) => {
            const data = JSON.parse(event.data);
            this.handleBadgeUnlocked(data);
            this.lastGamificationCheck = new Date().toISOString();
        });
        
        this.eventSource.addEventListener('level_up', (event) => {
            const data = JSON.parse(event.data);
            this.handleLevelUp(data);
            this.lastGamificationCheck = new Date().toISOString();
        });
        
        this.eventSource.addEventListener('security_alerts', (event) => {
            const data = JSON.parse(event.data);
            this.handleSecurityAlerts(data);
        });
        
        this.eventSource.addEventListener('heartbeat', (event) => {
            const data = JSON.parse(event.data);
            this.handleHeartbeat(data);
        });
        
        this.eventSource.addEventListener('error', (event) => {
            const data = JSON.parse(event.data);
            this.handleError(data);
        });
    }
    
    setupUI() {
        // Créer le conteneur de notifications
        if (!document.getElementById('notification-container')) {
            const container = document.createElement('div');
            container.id = 'notification-container';
            container.className = 'fixed top-4 right-4 z-50 space-y-2 max-w-sm';
            document.body.appendChild(container);
        }
        
        // Créer l'indicateur de connexion
        if (!document.getElementById('connection-status')) {
            const status = document.createElement('div');
            status.id = 'connection-status';
            status.className = 'fixed bottom-4 right-4 z-40 px-3 py-1 rounded-full text-xs font-medium';
            document.body.appendChild(status);
        }
        
        // Créer le compteur de notifications
        this.updateNotificationBadge();
    }
    
    setupEventHandlers() {
        // Gérer la fermeture de la page
        window.addEventListener('beforeunload', () => {
            if (this.eventSource) {
                this.eventSource.close();
            }
        });
        
        // Gérer la perte/reprise de focus
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                // Page cachée - réduire la fréquence
            } else {
                // Page visible - reprendre la fréquence normale
                if (!this.isConnected) {
                    this.connect();
                }
            }
        });
    }
    
    handleConnection(data) {
        console.log('Connexion SSE confirmée:', data);
        this.showToast('Notifications temps réel activées', 'success', 3000);
    }
    
    handleNotification(data) {
        // Mettre à jour le badge de notifications
        this.updateNotificationBadge();
        
        // Afficher la notification
        this.showNotificationToast(data);
        
        // Jouer un son si autorisé
        this.playNotificationSound();
        
        // Mettre à jour la liste des notifications si visible
        this.updateNotificationsList(data);
    }
    
    handleNewMessages(data) {
        // Mettre à jour le badge de messages
        this.updateMessagesBadge(data.count);
        
        // Afficher une notification groupée
        this.showToast(
            `${data.count} nouveau${data.count > 1 ? 'x' : ''} message${data.count > 1 ? 's' : ''}`,
            'info',
            5000,
            () => {
                window.location.href = '/I-Tatitra/messages.php';
            }
        );
        
        // Jouer un son différent pour les messages
        this.playMessageSound();
    }
    
    handleBadgeUnlocked(data) {
        // Animation spéciale pour les badges
        this.showBadgeUnlockedAnimation(data);
        
        // Toast de félicitations
        this.showToast(
            `🏆 Badge débloqué: ${data.name}!`,
            'success',
            8000,
            null,
            'badge-unlock'
        );
        
        // Son de réussite
        this.playAchievementSound();
        
        // Mettre à jour l'affichage des badges
        this.updateBadgesDisplay();
    }
    
    handleLevelUp(data) {
        // Animation de montée de niveau
        this.showLevelUpAnimation(data);
        
        // Toast de félicitations
        this.showToast(
            `🎉 Niveau ${data.new_level} atteint!`,
            'success',
            10000,
            null,
            'level-up'
        );
        
        // Son de montée de niveau
        this.playLevelUpSound();
        
        // Mettre à jour l'affichage du niveau
        this.updateLevelDisplay(data.new_level);
    }
    
    handleSecurityAlerts(data) {
        data.alerts.forEach(alert => {
            const severity = alert.severity;
            const type = severity === 'critical' ? 'error' : 'warning';
            
            this.showToast(
                `🔒 ${alert.title}`,
                type,
                15000,
                null,
                'security-alert'
            );
        });
    }
    
    handleHeartbeat(data) {
        // Mettre à jour l'indicateur de connexion
        this.updateConnectionStatus('connected');
    }
    
    handleError(data) {
        console.error('Erreur SSE:', data);
        this.showToast('Erreur de connexion temps réel', 'error', 5000);
    }
    
    handleGenericMessage(data) {
        // Gérer les messages génériques
        console.log('Message SSE générique:', data);
    }
    
    showNotificationToast(notification) {
        const typeColors = {
            'grade': 'bg-blue-500',
            'assignment': 'bg-green-500',
            'deadline': 'bg-amber-500',
            'quiz': 'bg-purple-500',
            'course': 'bg-indigo-500',
            'badge': 'bg-yellow-500',
            'message': 'bg-pink-500',
            'system': 'bg-gray-500',
            'forum': 'bg-teal-500',
            'certificate': 'bg-emerald-500'
        };
        
        const bgColor = typeColors[notification.type] || 'bg-blue-500';
        
        this.showToast(
            notification.title,
            'info',
            7000,
            () => {
                // Rediriger vers la notification ou marquer comme lue
                this.markNotificationAsRead(notification.id);
            },
            'notification',
            bgColor
        );
    }
    
    showToast(message, type = 'info', duration = 5000, onClick = null, category = 'general', customBg = null) {
        const container = document.getElementById('notification-container');
        const toast = document.createElement('div');
        
        const colors = {
            success: customBg || 'bg-green-500',
            error: customBg || 'bg-red-500',
            warning: customBg || 'bg-amber-500',
            info: customBg || 'bg-blue-500'
        };
        
        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };
        
        toast.className = `${colors[type]} text-white px-4 py-3 rounded-lg shadow-lg cursor-pointer transform transition-all duration-300 hover:scale-105`;
        toast.innerHTML = `
            <div class="flex items-center space-x-2">
                <span class="text-lg">${icons[type]}</span>
                <span class="font-medium">${message}</span>
                <button class="ml-auto text-white hover:text-gray-200" onclick="this.parentElement.parentElement.remove()">
                    ✕
                </button>
            </div>
        `;
        
        // Animation d'entrée
        toast.style.transform = 'translateX(100%)';
        container.appendChild(toast);
        
        setTimeout(() => {
            toast.style.transform = 'translateX(0)';
        }, 10);
        
        // Gestionnaire de clic
        if (onClick) {
            toast.addEventListener('click', (e) => {
                if (e.target.tagName !== 'BUTTON') {
                    onClick();
                }
            });
        }
        
        // Suppression automatique
        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (toast.parentElement) {
                        toast.remove();
                    }
                }, 300);
            }
        }, duration);
    }
    
    showBadgeUnlockedAnimation(badge) {
        // Créer une animation de badge débloqué
        const animation = document.createElement('div');
        animation.className = 'fixed inset-0 z-50 flex items-center justify-center pointer-events-none';
        animation.innerHTML = `
            <div class="bg-white rounded-xl shadow-2xl p-8 text-center transform animate-bounce">
                <div class="text-6xl mb-4">🏆</div>
                <h3 class="text-2xl font-bold text-gray-900 mb-2">Badge Débloqué!</h3>
                <p class="text-lg text-${badge.color}-600 font-semibold">${badge.name}</p>
                <p class="text-gray-600 mt-2">${badge.description}</p>
            </div>
        `;
        
        document.body.appendChild(animation);
        
        setTimeout(() => {
            animation.remove();
        }, 4000);
    }
    
    showLevelUpAnimation(data) {
        // Créer une animation de montée de niveau
        const animation = document.createElement('div');
        animation.className = 'fixed inset-0 z-50 flex items-center justify-center pointer-events-none';
        animation.innerHTML = `
            <div class="bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-xl shadow-2xl p-8 text-center transform animate-pulse">
                <div class="text-6xl mb-4">🎉</div>
                <h3 class="text-3xl font-bold mb-2">Niveau ${data.new_level}!</h3>
                <p class="text-xl">${data.points} points XP</p>
                <div class="mt-4 text-sm opacity-90">Continuez comme ça!</div>
            </div>
        `;
        
        document.body.appendChild(animation);
        
        setTimeout(() => {
            animation.remove();
        }, 5000);
    }
    
    updateConnectionStatus(status) {
        const statusElement = document.getElementById('connection-status');
        if (!statusElement) return;
        
        if (status === 'connected') {
            statusElement.className = 'fixed bottom-4 right-4 z-40 px-3 py-1 rounded-full text-xs font-medium bg-green-500 text-white';
            statusElement.textContent = '● En ligne';
        } else {
            statusElement.className = 'fixed bottom-4 right-4 z-40 px-3 py-1 rounded-full text-xs font-medium bg-red-500 text-white';
            statusElement.textContent = '● Hors ligne';
        }
    }
    
    updateNotificationBadge() {
        // Mettre à jour le badge de notifications dans la navigation
        fetch('/I-Tatitra/api/notifications/get-unread-count.php')
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector('#notification-badge');
                if (badge && data.success) {
                    if (data.count > 0) {
                        badge.textContent = data.count > 99 ? '99+' : data.count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
            })
            .catch(error => console.error('Erreur mise à jour badge:', error));
    }
    
    updateMessagesBadge(count) {
        const badge = document.querySelector('#messages-badge');
        if (badge) {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
    }
    
    updateBadgesDisplay() {
        // Recharger l'affichage des badges si on est sur la page appropriée
        if (window.location.pathname.includes('badges') || window.location.pathname.includes('dashboard')) {
            // Déclencher un événement personnalisé pour recharger les badges
            window.dispatchEvent(new CustomEvent('badgesUpdated'));
        }
    }
    
    updateLevelDisplay(newLevel) {
        // Mettre à jour l'affichage du niveau dans l'interface
        const levelElements = document.querySelectorAll('.user-level');
        levelElements.forEach(element => {
            element.textContent = newLevel;
        });
    }
    
    updateNotificationsList(notification) {
        // Mettre à jour la liste des notifications si elle est visible
        const notificationsList = document.querySelector('#notifications-list');
        if (notificationsList) {
            // Ajouter la nouvelle notification en haut de la liste
            const notificationElement = this.createNotificationElement(notification);
            notificationsList.insertBefore(notificationElement, notificationsList.firstChild);
        }
    }
    
    createNotificationElement(notification) {
        const element = document.createElement('div');
        element.className = 'notification-item p-4 border-b border-gray-200 hover:bg-gray-50 cursor-pointer';
        element.innerHTML = `
            <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                    <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                </div>
                <div class="flex-1">
                    <h4 class="font-medium text-gray-900">${notification.title}</h4>
                    <p class="text-sm text-gray-600">${notification.message}</p>
                    <p class="text-xs text-gray-400 mt-1">${this.formatDate(notification.created_at)}</p>
                </div>
            </div>
        `;
        
        element.addEventListener('click', () => {
            this.markNotificationAsRead(notification.id);
        });
        
        return element;
    }
    
    async markNotificationAsRead(notificationId) {
        try {
            const response = await fetch('/I-Tatitra/api/notifications/mark-read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            if (response.ok) {
                this.updateNotificationBadge();
            }
        } catch (error) {
            console.error('Erreur marquage notification:', error);
        }
    }
    
    playNotificationSound() {
        if (this.canPlaySound()) {
            const audio = new Audio('/I-Tatitra/assets/sounds/notification.mp3');
            audio.volume = 0.3;
            audio.play().catch(() => {
                // Ignorer les erreurs de lecture audio
            });
        }
    }
    
    playMessageSound() {
        if (this.canPlaySound()) {
            const audio = new Audio('/I-Tatitra/assets/sounds/message.mp3');
            audio.volume = 0.4;
            audio.play().catch(() => {});
        }
    }
    
    playAchievementSound() {
        if (this.canPlaySound()) {
            const audio = new Audio('/I-Tatitra/assets/sounds/achievement.mp3');
            audio.volume = 0.5;
            audio.play().catch(() => {});
        }
    }
    
    playLevelUpSound() {
        if (this.canPlaySound()) {
            const audio = new Audio('/I-Tatitra/assets/sounds/levelup.mp3');
            audio.volume = 0.6;
            audio.play().catch(() => {});
        }
    }
    
    canPlaySound() {
        // Vérifier les préférences utilisateur et les autorisations
        return localStorage.getItem('notifications_sound') !== 'false';
    }
    
    formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) return 'À l\'instant';
        if (diff < 3600000) return `${Math.floor(diff / 60000)}m`;
        if (diff < 86400000) return `${Math.floor(diff / 3600000)}h`;
        return date.toLocaleDateString('fr-FR');
    }
    
    disconnect() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
        this.isConnected = false;
        this.updateConnectionStatus('disconnected');
    }
    
    reconnect() {
        this.disconnect();
        this.reconnectAttempts = 0;
        this.connect();
    }
}

// Initialisation automatique
document.addEventListener('DOMContentLoaded', () => {
    // Vérifier si l'utilisateur est connecté
    if (document.body.dataset.userId) {
        window.realTimeNotifications = new RealTimeNotificationManager();
    }
});

// Export pour utilisation globale
window.RealTimeNotificationManager = RealTimeNotificationManager;
