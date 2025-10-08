/**
 * Système de Badges pour I-Tatitra
 * Gestion des badges avec animations et notifications
 */

class BadgeSystem {
    constructor() {
        this.badges = [];
        this.userBadges = [];
        this.newBadgeQueue = [];
        this.isShowingBadge = false;
        this.init();
    }

    /**
     * Initialise le système de badges
     */
    async init() {
        await this.loadBadges();
        await this.loadUserBadges();
        this.checkForNewBadges();
        this.initEventListeners();
    }

    /**
     * Charge la liste de tous les badges disponibles
     */
    async loadBadges() {
        try {
            const response = await fetch('/api/badges/list.php');
            const data = await response.json();
            if (data.success) {
                this.badges = data.badges;
            }
        } catch (error) {
            console.error('Erreur lors du chargement des badges:', error);
        }
    }

    /**
     * Charge les badges de l'utilisateur
     */
    async loadUserBadges() {
        try {
            const response = await fetch('/api/badges/user.php');
            const data = await response.json();
            if (data.success) {
                this.userBadges = data.badges;
            }
        } catch (error) {
            console.error('Erreur lors du chargement des badges utilisateur:', error);
        }
    }

    /**
     * Vérifie si l'utilisateur a débloqué de nouveaux badges
     */
    async checkForNewBadges() {
        try {
            const response = await fetch('/api/badges/check.php');
            const data = await response.json();
            if (data.success && data.newBadges) {
                data.newBadges.forEach(badge => {
                    this.newBadgeQueue.push(badge);
                });
                this.processNewBadgeQueue();
            }
        } catch (error) {
            console.error('Erreur lors de la vérification des nouveaux badges:', error);
        }
    }

    /**
     * Traite la file d'attente des nouveaux badges
     */
    processNewBadgeQueue() {
        if (this.newBadgeQueue.length > 0 && !this.isShowingBadge) {
            const badge = this.newBadgeQueue.shift();
            this.showNewBadgeAnimation(badge);
        }
    }

    /**
     * Affiche l'animation d'obtention d'un nouveau badge
     */
    showNewBadgeAnimation(badge) {
        this.isShowingBadge = true;

        // Créer l'overlay
        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 badge-overlay';
        overlay.style.opacity = '0';
        
        // Créer le conteneur du badge
        const badgeContainer = document.createElement('div');
        badgeContainer.className = 'bg-white rounded-2xl p-8 max-w-md mx-4 transform scale-0 badge-container';
        
        // Contenu du badge
        badgeContainer.innerHTML = `
            <div class="text-center">
                <div class="mb-4">
                    <div class="inline-block relative">
                        <div class="absolute inset-0 bg-gradient-to-r ${this.getBadgeGradient(badge.rarity)} rounded-full blur-xl opacity-75 animate-pulse"></div>
                        <div class="relative bg-white rounded-full p-4 shadow-2xl">
                            <i class="${badge.icon} text-6xl ${this.getBadgeColor(badge.rarity)}"></i>
                        </div>
                    </div>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Nouveau Badge Débloqué!</h2>
                <h3 class="text-xl font-semibold ${this.getBadgeTextColor(badge.rarity)} mb-2">${badge.name}</h3>
                <p class="text-gray-600 mb-4">${badge.description}</p>
                <div class="flex justify-center gap-2 mb-4">
                    ${this.getRarityStars(badge.rarity)}
                </div>
                <div class="flex gap-4 justify-center">
                    <button onclick="badgeSystem.shareNewBadge('${badge.id}')" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                        <i class="fas fa-share-alt mr-2"></i>Partager
                    </button>
                    <button onclick="badgeSystem.closeNewBadgeAnimation()" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                        Continuer
                    </button>
                </div>
            </div>
        `;
        
        overlay.appendChild(badgeContainer);
        document.body.appendChild(overlay);
        
        // Animation d'apparition
        requestAnimationFrame(() => {
            overlay.style.transition = 'opacity 0.3s ease-out';
            overlay.style.opacity = '1';
            
            setTimeout(() => {
                badgeContainer.style.transition = 'transform 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
                badgeContainer.style.transform = 'scale(1)';
                
                // Effet de particules
                this.createParticleEffect(badgeContainer);
                
                // Son de notification (si activé)
                this.playBadgeSound();
                
                // Confettis
                if (badge.rarity === 'legendary' || badge.rarity === 'epic') {
                    this.launchConfetti();
                }
            }, 100);
        });

        // Auto-fermeture après 10 secondes
        setTimeout(() => {
            if (this.isShowingBadge) {
                this.closeNewBadgeAnimation();
            }
        }, 10000);
    }

    /**
     * Ferme l'animation du nouveau badge
     */
    closeNewBadgeAnimation() {
        const overlay = document.querySelector('.badge-overlay');
        if (overlay) {
            overlay.style.opacity = '0';
            setTimeout(() => {
                overlay.remove();
                this.isShowingBadge = false;
                // Traiter le badge suivant s'il y en a
                this.processNewBadgeQueue();
            }, 300);
        }
    }

    /**
     * Partage un badge
     */
    shareNewBadge(badgeId) {
        const badge = this.badges.find(b => b.id === badgeId);
        if (badge) {
            // Créer le message de partage
            const message = `J'ai débloqué le badge "${badge.name}" sur I-Tatitra! 🏆`;
            
            // Si l'API Web Share est disponible
            if (navigator.share) {
                navigator.share({
                    title: 'Nouveau Badge Débloqué!',
                    text: message,
                    url: window.location.origin + '/badges/' + badgeId
                }).catch(err => console.log('Erreur de partage:', err));
            } else {
                // Copier dans le presse-papier
                navigator.clipboard.writeText(message).then(() => {
                    this.showToast('Message copié dans le presse-papier!', 'success');
                });
            }
        }
    }

    /**
     * Crée un effet de particules
     */
    createParticleEffect(container) {
        const particleCount = 30;
        const particles = [];
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.cssText = `
                position: absolute;
                width: 8px;
                height: 8px;
                background: ${this.getRandomColor()};
                border-radius: 50%;
                pointer-events: none;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
            `;
            container.appendChild(particle);
            particles.push(particle);
            
            // Animation de la particule
            const angle = (Math.PI * 2 * i) / particleCount;
            const velocity = 150 + Math.random() * 150;
            const duration = 1000 + Math.random() * 500;
            
            particle.animate([
                { 
                    transform: 'translate(-50%, -50%) scale(1)',
                    opacity: 1
                },
                { 
                    transform: `translate(calc(-50% + ${Math.cos(angle) * velocity}px), calc(-50% + ${Math.sin(angle) * velocity}px)) scale(0)`,
                    opacity: 0
                }
            ], {
                duration: duration,
                easing: 'cubic-bezier(0, .9, .57, 1)',
                fill: 'forwards'
            });
            
            // Supprimer la particule après l'animation
            setTimeout(() => particle.remove(), duration);
        }
    }

    /**
     * Lance des confettis
     */
    launchConfetti() {
        if (typeof confetti !== 'undefined') {
            confetti({
                particleCount: 100,
                spread: 70,
                origin: { y: 0.6 }
            });
        }
    }

    /**
     * Joue le son d'obtention de badge
     */
    playBadgeSound() {
        const audio = new Audio('/assets/sounds/badge-unlock.mp3');
        audio.volume = 0.5;
        audio.play().catch(e => console.log('Impossible de jouer le son:', e));
    }

    /**
     * Obtient le gradient selon la rareté
     */
    getBadgeGradient(rarity) {
        const gradients = {
            common: 'from-gray-400 to-gray-600',
            uncommon: 'from-green-400 to-green-600',
            rare: 'from-blue-400 to-blue-600',
            epic: 'from-purple-400 to-purple-600',
            legendary: 'from-yellow-400 to-orange-500'
        };
        return gradients[rarity] || gradients.common;
    }

    /**
     * Obtient la couleur selon la rareté
     */
    getBadgeColor(rarity) {
        const colors = {
            common: 'text-gray-500',
            uncommon: 'text-green-500',
            rare: 'text-blue-500',
            epic: 'text-purple-500',
            legendary: 'text-yellow-500'
        };
        return colors[rarity] || colors.common;
    }

    /**
     * Obtient la couleur de texte selon la rareté
     */
    getBadgeTextColor(rarity) {
        const colors = {
            common: 'text-gray-700',
            uncommon: 'text-green-700',
            rare: 'text-blue-700',
            epic: 'text-purple-700',
            legendary: 'text-yellow-700'
        };
        return colors[rarity] || colors.common;
    }

    /**
     * Génère les étoiles de rareté
     */
    getRarityStars(rarity) {
        const starCounts = {
            common: 1,
            uncommon: 2,
            rare: 3,
            epic: 4,
            legendary: 5
        };
        const count = starCounts[rarity] || 1;
        let stars = '';
        for (let i = 0; i < count; i++) {
            stars += '<i class="fas fa-star text-yellow-400"></i>';
        }
        return stars;
    }

    /**
     * Obtient une couleur aléatoire
     */
    getRandomColor() {
        const colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FECA57', '#DDA0FF', '#FF9FF3'];
        return colors[Math.floor(Math.random() * colors.length)];
    }

    /**
     * Affiche un toast de notification
     */
    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg text-white z-50 transform translate-y-full transition-transform duration-300 ${
            type === 'success' ? 'bg-green-500' : 
            type === 'error' ? 'bg-red-500' : 
            'bg-blue-500'
        }`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        requestAnimationFrame(() => {
            toast.style.transform = 'translateY(0)';
        });
        
        setTimeout(() => {
            toast.style.transform = 'translateY(100%)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    /**
     * Affiche la collection de badges
     */
    showBadgeCollection() {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-40 p-4';
        
        const content = document.createElement('div');
        content.className = 'bg-white rounded-xl max-w-4xl w-full max-h-[80vh] overflow-hidden';
        
        content.innerHTML = `
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h2 class="text-2xl font-bold text-gray-800">Ma Collection de Badges</h2>
                    <button onclick="badgeSystem.closeBadgeCollection()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6 overflow-y-auto" style="max-height: calc(80vh - 80px);">
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    ${this.renderBadgeGrid()}
                </div>
            </div>
        `;
        
        modal.appendChild(content);
        document.body.appendChild(modal);
    }

    /**
     * Ferme la collection de badges
     */
    closeBadgeCollection() {
        const modal = document.querySelector('.fixed.inset-0.bg-black');
        if (modal) {
            modal.remove();
        }
    }

    /**
     * Rend la grille de badges
     */
    renderBadgeGrid() {
        return this.badges.map(badge => {
            const isUnlocked = this.userBadges.some(ub => ub.id === badge.id);
            return `
                <div class="relative group cursor-pointer ${!isUnlocked ? 'opacity-50' : ''}" onclick="badgeSystem.showBadgeDetails('${badge.id}')">
                    <div class="bg-white rounded-xl p-4 shadow-md hover:shadow-xl transition-shadow">
                        <div class="text-center">
                            <div class="mb-2">
                                <i class="${badge.icon} text-4xl ${isUnlocked ? this.getBadgeColor(badge.rarity) : 'text-gray-400'}"></i>
                            </div>
                            <p class="text-sm font-semibold ${isUnlocked ? 'text-gray-800' : 'text-gray-500'}">${badge.name}</p>
                            ${!isUnlocked ? '<i class="fas fa-lock text-gray-400 text-xs mt-1"></i>' : ''}
                        </div>
                    </div>
                    ${isUnlocked ? `
                        <div class="absolute -top-2 -right-2 bg-green-500 rounded-full p-1">
                            <i class="fas fa-check text-white text-xs"></i>
                        </div>
                    ` : ''}
                </div>
            `;
        }).join('');
    }

    /**
     * Affiche les détails d'un badge
     */
    showBadgeDetails(badgeId) {
        const badge = this.badges.find(b => b.id === badgeId);
        const userBadge = this.userBadges.find(ub => ub.id === badgeId);
        
        if (!badge) return;
        
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4';
        
        const content = document.createElement('div');
        content.className = 'bg-white rounded-xl max-w-md w-full p-6';
        
        content.innerHTML = `
            <div class="text-center">
                <div class="mb-4">
                    <i class="${badge.icon} text-6xl ${userBadge ? this.getBadgeColor(badge.rarity) : 'text-gray-400'}"></i>
                </div>
                <h3 class="text-xl font-bold ${userBadge ? 'text-gray-800' : 'text-gray-500'} mb-2">${badge.name}</h3>
                <div class="flex justify-center gap-1 mb-3">
                    ${this.getRarityStars(badge.rarity)}
                </div>
                <p class="text-gray-600 mb-4">${badge.description}</p>
                ${userBadge ? `
                    <div class="bg-green-50 rounded-lg p-3 mb-4">
                        <p class="text-sm text-green-700">
                            <i class="fas fa-calendar-check mr-2"></i>
                            Débloqué le ${new Date(userBadge.unlockedAt).toLocaleDateString('fr-FR')}
                        </p>
                    </div>
                ` : `
                    <div class="bg-gray-50 rounded-lg p-3 mb-4">
                        <p class="text-sm text-gray-600">
                            <i class="fas fa-lock mr-2"></i>
                            ${badge.requirement || 'Continuez vos efforts pour débloquer ce badge!'}
                        </p>
                    </div>
                `}
                <button onclick="this.closest('.fixed').remove()" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                    Fermer
                </button>
            </div>
        `;
        
        modal.appendChild(content);
        document.body.appendChild(modal);
    }

    /**
     * Initialise les écouteurs d'événements
     */
    initEventListeners() {
        // Écouter les événements de progression pour vérifier les nouveaux badges
        document.addEventListener('progressionUpdated', () => {
            this.checkForNewBadges();
        });
        
        document.addEventListener('examCompleted', () => {
            this.checkForNewBadges();
        });
        
        document.addEventListener('courseCompleted', () => {
            this.checkForNewBadges();
        });
    }

    /**
     * Met à jour le compteur de badges dans le header
     */
    updateBadgeCounter() {
        const counter = document.querySelector('.badge-counter');
        if (counter) {
            counter.textContent = this.userBadges.length;
            counter.classList.add('animate-bounce');
            setTimeout(() => {
                counter.classList.remove('animate-bounce');
            }, 1000);
        }
    }
}

// Initialiser le système de badges
let badgeSystem;
document.addEventListener('DOMContentLoaded', () => {
    badgeSystem = new BadgeSystem();
});
