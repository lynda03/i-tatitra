/**
 * I-Tatitra - Système de sécurité avancée pour les examens
 * Mode examen sécurisé avec détection anti-triche
 */

class SecureExamManager {
    constructor(examId, userId, securityLevel = 'standard') {
        this.examId = examId;
        this.userId = userId;
        this.securityLevel = securityLevel;
        this.violations = 0;
        this.maxViolations = 3;
        this.isFullscreen = false;
        this.tabSwitchCount = 0;
        this.startTime = Date.now();
        this.lastActivity = Date.now();
        this.sessionToken = null;
        
        this.init();
    }
    
    async init() {
        try {
            // Initialiser la session sécurisée
            await this.initSecureSession();
            
            // Configurer les mesures de sécurité
            this.setupSecurityMeasures();
            
            // Démarrer le monitoring
            this.startMonitoring();
            
            // Interface utilisateur
            this.setupSecurityUI();
            
            console.log('Mode examen sécurisé activé');
        } catch (error) {
            console.error('Erreur lors de l\'initialisation de la sécurité:', error);
            this.handleSecurityError(error);
        }
    }
    
    async initSecureSession() {
        const fingerprint = await this.generateBrowserFingerprint();
        
        const response = await fetch('/I-Tatitra/api/quiz/init-secure-session.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                exam_id: this.examId,
                user_id: this.userId,
                security_level: this.securityLevel,
                browser_fingerprint: fingerprint,
                screen_width: screen.width,
                screen_height: screen.height,
                timezone: Intl.DateTimeFormat().resolvedOptions().timeZone
            })
        });
        
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || 'Impossible d\'initialiser la session sécurisée');
        }
        
        this.sessionToken = result.session_token;
        this.maxViolations = result.max_violations || 3;
    }
    
    setupSecurityMeasures() {
        // Désactiver le clic droit
        document.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            this.reportViolation('RIGHT_CLICK', { timestamp: Date.now() });
        });
        
        // Désactiver les raccourcis clavier dangereux
        document.addEventListener('keydown', (e) => {
            const forbiddenKeys = [
                'F12', // DevTools
                'F5',  // Refresh
                'F11', // Fullscreen toggle
            ];
            
            const forbiddenCombos = [
                { ctrl: true, key: 'u' },      // View source
                { ctrl: true, key: 'i' },      // DevTools
                { ctrl: true, key: 'j' },      // Console
                { ctrl: true, key: 'k' },      // Console
                { ctrl: true, key: 's' },      // Save
                { ctrl: true, key: 'a' },      // Select all
                { ctrl: true, key: 'c' },      // Copy
                { ctrl: true, key: 'v' },      // Paste
                { ctrl: true, key: 'x' },      // Cut
                { ctrl: true, shift: true, key: 'i' }, // DevTools
                { ctrl: true, shift: true, key: 'j' }, // Console
                { ctrl: true, shift: true, key: 'c' }, // DevTools
                { alt: true, key: 'Tab' },     // Alt+Tab
            ];
            
            if (forbiddenKeys.includes(e.key)) {
                e.preventDefault();
                this.reportViolation('KEYBOARD_SHORTCUT', { key: e.key });
                return false;
            }
            
            for (const combo of forbiddenCombos) {
                if (
                    (combo.ctrl && e.ctrlKey) &&
                    (combo.shift ? e.shiftKey : true) &&
                    (combo.alt ? e.altKey : true) &&
                    e.key.toLowerCase() === combo.key.toLowerCase()
                ) {
                    e.preventDefault();
                    this.reportViolation('KEYBOARD_SHORTCUT', { 
                        combo: `${combo.ctrl ? 'Ctrl+' : ''}${combo.shift ? 'Shift+' : ''}${combo.alt ? 'Alt+' : ''}${combo.key}` 
                    });
                    return false;
                }
            }
        });
        
        // Détecter la perte de focus
        window.addEventListener('blur', () => {
            this.reportViolation('WINDOW_BLUR', { timestamp: Date.now() });
        });
        
        // Détecter le changement d'onglet
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.tabSwitchCount++;
                this.reportViolation('TAB_SWITCH', { 
                    count: this.tabSwitchCount,
                    timestamp: Date.now() 
                });
            }
        });
        
        // Détecter la sortie du mode plein écran
        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement) {
                this.isFullscreen = false;
                this.reportViolation('FULLSCREEN_EXIT', { timestamp: Date.now() });
            } else {
                this.isFullscreen = true;
            }
        });
        
        // Détecter l'ouverture des DevTools
        this.detectDevTools();
        
        // Détecter les tentatives de copier-coller
        document.addEventListener('copy', (e) => {
            e.preventDefault();
            this.reportViolation('COPY_PASTE', { action: 'copy' });
        });
        
        document.addEventListener('paste', (e) => {
            e.preventDefault();
            this.reportViolation('COPY_PASTE', { action: 'paste' });
        });
        
        document.addEventListener('cut', (e) => {
            e.preventDefault();
            this.reportViolation('COPY_PASTE', { action: 'cut' });
        });
        
        // Détecter la sortie de la souris de la fenêtre
        document.addEventListener('mouseleave', () => {
            this.reportViolation('MOUSE_LEAVE', { timestamp: Date.now() });
        });
    }
    
    detectDevTools() {
        let devtools = {
            open: false,
            orientation: null
        };
        
        const threshold = 160;
        
        setInterval(() => {
            if (window.outerHeight - window.innerHeight > threshold || 
                window.outerWidth - window.innerWidth > threshold) {
                if (!devtools.open) {
                    devtools.open = true;
                    this.reportViolation('DEVTOOLS_OPEN', { 
                        timestamp: Date.now(),
                        windowSize: {
                            outer: { width: window.outerWidth, height: window.outerHeight },
                            inner: { width: window.innerWidth, height: window.innerHeight }
                        }
                    });
                }
            } else {
                devtools.open = false;
            }
        }, 500);
    }
    
    async reportViolation(type, data = {}) {
        this.violations++;
        
        try {
            const response = await fetch('/I-Tatitra/api/quiz/report-violation.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    exam_id: this.examId,
                    user_id: this.userId,
                    session_token: this.sessionToken,
                    violation_type: type,
                    violation_data: data
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.handleViolationResponse(result.action, result.message);
            }
        } catch (error) {
            console.error('Erreur lors du signalement de violation:', error);
        }
    }
    
    handleViolationResponse(action, message) {
        switch (action) {
            case 'TERMINATE':
                this.terminateExam(message);
                break;
            case 'WARNING':
                this.showWarning(message, 'error');
                break;
            case 'ALERT':
                this.showWarning(message, 'warning');
                break;
        }
    }
    
    terminateExam(message) {
        // Bloquer l'interface
        document.body.style.pointerEvents = 'none';
        document.body.style.opacity = '0.5';
        
        // Afficher le message de terminaison
        this.showModal('Examen Terminé', message, 'error', false);
        
        // Rediriger après 5 secondes
        setTimeout(() => {
            window.location.href = '/I-Tatitra/dashboard.php';
        }, 5000);
    }
    
    async enterFullscreen() {
        try {
            if (document.documentElement.requestFullscreen) {
                await document.documentElement.requestFullscreen();
            } else if (document.documentElement.webkitRequestFullscreen) {
                await document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) {
                await document.documentElement.msRequestFullscreen();
            }
            
            this.isFullscreen = true;
            return true;
        } catch (error) {
            console.error('Impossible d\'activer le mode plein écran:', error);
            return false;
        }
    }
    
    startMonitoring() {
        // Vérifier périodiquement l'état de la session
        setInterval(async () => {
            await this.validateSession();
        }, 30000); // Toutes les 30 secondes
        
        // Surveiller l'activité utilisateur
        setInterval(() => {
            this.checkUserActivity();
        }, 60000); // Toutes les minutes
        
        // Envoyer un heartbeat
        setInterval(async () => {
            await this.sendHeartbeat();
        }, 10000); // Toutes les 10 secondes
    }
    
    async validateSession() {
        try {
            const response = await fetch('/I-Tatitra/api/quiz/validate-session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    exam_id: this.examId,
                    user_id: this.userId,
                    session_token: this.sessionToken
                })
            });
            
            const result = await response.json();
            
            if (!result.valid) {
                this.terminateExam('Session invalide: ' + result.reason);
            }
        } catch (error) {
            console.error('Erreur lors de la validation de session:', error);
        }
    }
    
    checkUserActivity() {
        const now = Date.now();
        const inactiveTime = now - this.lastActivity;
        
        // Si inactif pendant plus de 10 minutes
        if (inactiveTime > 600000) {
            this.reportViolation('SUSPICIOUS_TIME', { 
                inactive_duration: inactiveTime,
                last_activity: this.lastActivity 
            });
        }
    }
    
    async sendHeartbeat() {
        try {
            await fetch('/I-Tatitra/api/quiz/heartbeat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    session_token: this.sessionToken,
                    timestamp: Date.now()
                })
            });
        } catch (error) {
            console.error('Erreur heartbeat:', error);
        }
    }
    
    setupSecurityUI() {
        // Créer l'indicateur de sécurité
        const securityIndicator = document.createElement('div');
        securityIndicator.id = 'security-indicator';
        securityIndicator.className = 'fixed top-4 right-4 z-50 bg-primary-600 text-white px-4 py-2 rounded-lg shadow-lg';
        securityIndicator.innerHTML = `
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                <span class="text-sm font-medium">Mode Sécurisé</span>
                <span class="text-xs bg-primary-700 px-2 py-1 rounded">
                    Violations: <span id="violation-count">0</span>/${this.maxViolations}
                </span>
            </div>
        `;
        document.body.appendChild(securityIndicator);
        
        // Créer le conteneur des alertes
        const alertContainer = document.createElement('div');
        alertContainer.id = 'security-alerts';
        alertContainer.className = 'fixed top-20 right-4 z-50 space-y-2';
        document.body.appendChild(alertContainer);
    }
    
    showWarning(message, type = 'warning') {
        const alertContainer = document.getElementById('security-alerts');
        const alert = document.createElement('div');
        
        const colors = {
            warning: 'bg-amber-500',
            error: 'bg-red-500',
            info: 'bg-blue-500'
        };
        
        alert.className = `${colors[type]} text-white px-4 py-3 rounded-lg shadow-lg max-w-sm animate-slide-in`;
        alert.innerHTML = `
            <div class="flex items-start space-x-2">
                <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <p class="font-medium text-sm">${message}</p>
                </div>
            </div>
        `;
        
        alertContainer.appendChild(alert);
        
        // Mettre à jour le compteur de violations
        document.getElementById('violation-count').textContent = this.violations;
        
        // Supprimer l'alerte après 5 secondes
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
    
    showModal(title, message, type = 'info', closable = true) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50';
        
        const colors = {
            info: 'border-blue-500',
            warning: 'border-amber-500',
            error: 'border-red-500'
        };
        
        modal.innerHTML = `
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 ${colors[type]} border-t-4">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">${title}</h3>
                    <p class="text-gray-600 mb-6">${message}</p>
                    ${closable ? `
                        <div class="flex justify-end">
                            <button onclick="this.closest('.fixed').remove()" 
                                    class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg transition-colors">
                                Compris
                            </button>
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        if (!closable) {
            // Empêcher la fermeture du modal
            modal.addEventListener('click', (e) => {
                e.stopPropagation();
                e.preventDefault();
            });
        }
    }
    
    async generateBrowserFingerprint() {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        ctx.textBaseline = 'top';
        ctx.font = '14px Arial';
        ctx.fillText('I-Tatitra Security Check', 2, 2);
        
        const fingerprint = {
            userAgent: navigator.userAgent,
            language: navigator.language,
            platform: navigator.platform,
            cookieEnabled: navigator.cookieEnabled,
            doNotTrack: navigator.doNotTrack,
            screenResolution: `${screen.width}x${screen.height}`,
            colorDepth: screen.colorDepth,
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
            canvas: canvas.toDataURL(),
            plugins: Array.from(navigator.plugins).map(p => p.name).join(',')
        };
        
        const encoder = new TextEncoder();
        const data = encoder.encode(JSON.stringify(fingerprint));
        const hashBuffer = await crypto.subtle.digest('SHA-256', data);
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    }
    
    // Méthodes publiques pour l'intégration avec l'interface de quiz
    updateActivity() {
        this.lastActivity = Date.now();
    }
    
    async endSecureSession() {
        try {
            await fetch('/I-Tatitra/api/quiz/end-secure-session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    session_token: this.sessionToken,
                    end_reason: 'completed'
                })
            });
        } catch (error) {
            console.error('Erreur lors de la fermeture de session:', error);
        }
    }
}

// Styles CSS pour les animations
const securityStyles = `
    @keyframes slide-in {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .animate-slide-in {
        animation: slide-in 0.3s ease-out;
    }
    
    #security-indicator {
        user-select: none;
        pointer-events: none;
    }
    
    .security-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.9);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        font-weight: bold;
    }
`;

// Injecter les styles
const styleSheet = document.createElement('style');
styleSheet.textContent = securityStyles;
document.head.appendChild(styleSheet);

// Export pour utilisation globale
window.SecureExamManager = SecureExamManager;
