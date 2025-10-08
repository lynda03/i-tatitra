/**
 * Gestionnaire de mode sombre pour I-Tatitra
 */
class DarkModeManager {
    constructor() {
        this.storageKey = 'i-tatitra-dark-mode';
        this.darkClass = 'dark';
        this.init();
    }

    /**
     * Initialiser le mode sombre
     */
    init() {
        // Récupérer la préférence sauvegardée
        const savedMode = localStorage.getItem(this.storageKey);
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        // Déterminer si on doit activer le mode sombre
        let shouldBeDark = false;
        if (savedMode !== null) {
            shouldBeDark = savedMode === 'true';
        } else {
            shouldBeDark = systemPrefersDark;
        }

        // Appliquer le mode
        this.setDarkMode(shouldBeDark, false);

        // Écouter les changements de préférence système
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (localStorage.getItem(this.storageKey) === null) {
                this.setDarkMode(e.matches, false);
            }
        });

        // Écouter les toggles
        this.bindEvents();
    }

    /**
     * Lier les événements aux éléments de toggle
     */
    bindEvents() {
        // Tous les toggles de mode sombre
        const toggles = document.querySelectorAll('[data-toggle="dark-mode"]');
        toggles.forEach(toggle => {
            toggle.addEventListener('click', () => {
                this.toggle();
            });
        });

        // Checkboxes spécifiques (dans les paramètres)
        const checkboxes = document.querySelectorAll('input[name="mode_sombre"]');
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', (e) => {
                this.setDarkMode(e.target.checked);
            });
        });
    }

    /**
     * Toggle le mode sombre
     */
    toggle() {
        const isDark = this.isDarkMode();
        this.setDarkMode(!isDark);
    }

    /**
     * Définir le mode sombre
     */
    setDarkMode(isDark, savePreference = true) {
        const html = document.documentElement;

        if (isDark) {
            html.classList.add(this.darkClass);
        } else {
            html.classList.remove(this.darkClass);
        }

        // Sauvegarder la préférence
        if (savePreference) {
            localStorage.setItem(this.storageKey, isDark.toString());
        }

        // Mettre à jour les checkboxes
        this.updateCheckboxes(isDark);

        // Émettre un événement pour d'autres composants
        window.dispatchEvent(new CustomEvent('darkModeChanged', {
            detail: { isDark }
        }));
    }

    /**
     * Vérifier si le mode sombre est actif
     */
    isDarkMode() {
        return document.documentElement.classList.contains(this.darkClass);
    }

    /**
     * Mettre à jour l'état des checkboxes
     */
    updateCheckboxes(isDark) {
        const checkboxes = document.querySelectorAll('input[name="mode_sombre"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = isDark;
        });
    }

    /**
     * Synchroniser avec les préférences serveur
     */
    async syncWithServer() {
        try {
            const isDark = this.isDarkMode();
            const response = await fetch('/api/user/preferences.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    mode_sombre: isDark ? 1 : 0
                })
            });

            if (!response.ok) {
                console.error('Erreur lors de la synchronisation du mode sombre');
            }
        } catch (error) {
            console.error('Erreur de connexion:', error);
        }
    }
}

// Initialiser quand le DOM est prêt
document.addEventListener('DOMContentLoaded', () => {
    window.darkModeManager = new DarkModeManager();
});

// Fonction globale pour compatibilité
function toggleDarkMode() {
    if (window.darkModeManager) {
        window.darkModeManager.toggle();
    }
}