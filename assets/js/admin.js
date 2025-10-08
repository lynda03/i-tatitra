/**
 * I-Tatitra - Administration JavaScript
 * Fonctionnalités spécifiques à l'administration
 */

class AdminDashboard {
    constructor() {
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadDashboardStats();
        this.setupDataTables();
        this.setupCharts();
    }
    
    setupEventListeners() {
        // Gestion des modales
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-modal-open]')) {
                const modalId = e.target.getAttribute('data-modal-open');
                this.openModal(modalId);
            }
            
            if (e.target.matches('[data-modal-close]')) {
                const modalId = e.target.getAttribute('data-modal-close');
                this.closeModal(modalId);
            }
        });
        
        // Gestion des formulaires AJAX
        document.addEventListener('submit', (e) => {
            if (e.target.matches('[data-ajax-form]')) {
                e.preventDefault();
                this.handleAjaxForm(e.target);
            }
        });
        
        // Gestion des actions utilisateur
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-user-action]')) {
                e.preventDefault();
                this.handleUserAction(e.target);
            }
        });
        
        // Filtres en temps réel
        document.addEventListener('input', (e) => {
            if (e.target.matches('[data-filter]')) {
                this.applyFilter(e.target);
            }
        });
    }
    
    async loadDashboardStats() {
        try {
            const response = await ITatitra.api.get('/api/admin.php?action=stats');
            if (response.success) {
                this.updateStatsDisplay(response.data);
            }
        } catch (error) {
            console.error('Erreur lors du chargement des statistiques:', error);
        }
    }
    
    updateStatsDisplay(stats) {
        // Mettre à jour les compteurs avec animation
        Object.keys(stats).forEach(key => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) {
                this.animateCounter(element, stats[key]);
            }
        });
        
        // Mettre à jour les graphiques
        this.updateCharts(stats);
    }
    
    animateCounter(element, targetValue) {
        const startValue = parseInt(element.textContent) || 0;
        const increment = (targetValue - startValue) / 50;
        let currentValue = startValue;
        
        const timer = setInterval(() => {
            currentValue += increment;
            if (currentValue >= targetValue) {
                element.textContent = targetValue.toLocaleString();
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(currentValue).toLocaleString();
            }
        }, 20);
    }
    
    setupDataTables() {
        const tables = document.querySelectorAll('[data-table]');
        tables.forEach(table => {
            this.initializeTable(table);
        });
    }
    
    initializeTable(table) {
        const tableType = table.getAttribute('data-table');
        
        // Ajouter la fonctionnalité de tri
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, header.getAttribute('data-sort'));
            });
        });
        
        // Charger les données
        this.loadTableData(table, tableType);
    }
    
    async loadTableData(table, type) {
        try {
            const response = await ITatitra.api.get(`/api/admin.php?action=${type}`);
            if (response.success) {
                this.populateTable(table, response.data);
            }
        } catch (error) {
            console.error(`Erreur lors du chargement des données ${type}:`, error);
        }
    }
    
    populateTable(table, data) {
        const tbody = table.querySelector('tbody');
        if (!tbody || !data.length) return;
        
        tbody.innerHTML = '';
        
        data.forEach(row => {
            const tr = document.createElement('tr');
            tr.className = 'border-b border-slate-100 hover:bg-slate-50';
            tr.innerHTML = this.generateTableRow(row, table.getAttribute('data-table'));
            tbody.appendChild(tr);
        });
    }
    
    generateTableRow(data, type) {
        switch (type) {
            case 'users':
                return `
                    <td class="py-3 px-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center">
                                <span class="text-white text-sm font-medium">${data.prenom[0]}${data.nom[0]}</span>
                            </div>
                            <div>
                                <div class="font-medium text-slate-900">${data.prenom} ${data.nom}</div>
                                <div class="text-sm text-slate-500">Permis ${data.type_permis}</div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 px-4 text-sm text-slate-900">${data.email}</td>
                    <td class="py-3 px-4">
                        <span class="badge badge-${this.getRoleBadgeClass(data.role)}">${this.getRoleLabel(data.role)}</span>
                    </td>
                    <td class="py-3 px-4">
                        <span class="badge badge-${data.actif ? 'success' : 'error'}">${data.actif ? 'Actif' : 'Inactif'}</span>
                    </td>
                    <td class="py-3 px-4 text-sm text-slate-600">${this.formatDate(data.created_at)}</td>
                    <td class="py-3 px-4">
                        <div class="flex space-x-2">
                            <button class="text-indigo-600 hover:text-indigo-700 text-sm" data-user-action="edit" data-user-id="${data.id}">Modifier</button>
                            <button class="text-${data.actif ? 'red' : 'green'}-600 hover:text-${data.actif ? 'red' : 'green'}-700 text-sm" data-user-action="toggle" data-user-id="${data.id}">
                                ${data.actif ? 'Désactiver' : 'Activer'}
                            </button>
                        </div>
                    </td>
                `;
                
            case 'courses':
                return `
                    <td class="py-3 px-4">
                        <div class="font-medium text-slate-900">${data.titre}</div>
                        <div class="text-sm text-slate-500">${data.description.substring(0, 50)}...</div>
                    </td>
                    <td class="py-3 px-4">
                        <span class="badge badge-primary">Permis ${data.type_permis}</span>
                    </td>
                    <td class="py-3 px-4">
                        <span class="badge badge-${this.getNiveauBadgeClass(data.niveau)}">${this.getNiveauLabel(data.niveau)}</span>
                    </td>
                    <td class="py-3 px-4 text-sm text-slate-600">${data.duree_estimee} min</td>
                    <td class="py-3 px-4">
                        <span class="badge badge-${data.actif ? 'success' : 'error'}">${data.actif ? 'Actif' : 'Inactif'}</span>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex space-x-2">
                            <button class="text-indigo-600 hover:text-indigo-700 text-sm">Modifier</button>
                            <button class="text-red-600 hover:text-red-700 text-sm">Supprimer</button>
                        </div>
                    </td>
                `;
                
            default:
                return '';
        }
    }
    
    async handleUserAction(button) {
        const action = button.getAttribute('data-user-action');
        const userId = button.getAttribute('data-user-id');
        
        switch (action) {
            case 'toggle':
                await this.toggleUserStatus(userId);
                break;
            case 'edit':
                this.openEditUserModal(userId);
                break;
            case 'delete':
                if (confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')) {
                    await this.deleteUser(userId);
                }
                break;
        }
    }
    
    async toggleUserStatus(userId) {
        try {
            const response = await ITatitra.api.put(`/api/admin.php?action=toggle_user_status&id=${userId}`, {
                _token: this.getCSRFToken()
            });
            
            if (response.success) {
                ITatitra.notifications.show(response.message, 'success');
                this.refreshTable('users');
            } else {
                ITatitra.notifications.show(response.message, 'error');
            }
        } catch (error) {
            ITatitra.notifications.show('Erreur lors de la mise à jour', 'error');
        }
    }
    
    async handleAjaxForm(form) {
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        data._token = this.getCSRFToken();
        
        const action = form.getAttribute('data-action');
        
        try {
            const response = await ITatitra.api.post(`/api/admin.php?action=${action}`, data);
            
            if (response.success) {
                ITatitra.notifications.show(response.message, 'success');
                form.reset();
                this.closeAllModals();
                this.refreshCurrentView();
            } else {
                ITatitra.notifications.show(response.message, 'error');
            }
        } catch (error) {
            ITatitra.notifications.show('Erreur lors de la soumission', 'error');
        }
    }
    
    setupCharts() {
        // Configuration des graphiques avec Chart.js ou une alternative légère
        this.initUserChart();
        this.initExamChart();
        this.initActivityChart();
    }
    
    initUserChart() {
        const canvas = document.getElementById('userChart');
        if (!canvas) return;
        
        // Implémentation simple sans Chart.js
        this.drawSimpleChart(canvas, 'users');
    }
    
    drawSimpleChart(canvas, type) {
        const ctx = canvas.getContext('2d');
        const width = canvas.width;
        const height = canvas.height;
        
        // Données d'exemple
        const data = [10, 15, 25, 30, 35, 40, 45];
        const max = Math.max(...data);
        
        // Nettoyer le canvas
        ctx.clearRect(0, 0, width, height);
        
        // Dessiner les barres
        const barWidth = width / data.length;
        data.forEach((value, index) => {
            const barHeight = (value / max) * height * 0.8;
            const x = index * barWidth;
            const y = height - barHeight;
            
            ctx.fillStyle = '#6366f1';
            ctx.fillRect(x + 5, y, barWidth - 10, barHeight);
        });
    }
    
    applyFilter(filterElement) {
        const filterType = filterElement.getAttribute('data-filter');
        const filterValue = filterElement.value.toLowerCase();
        const table = document.querySelector(`[data-table="${filterType}"]`);
        
        if (!table) return;
        
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filterValue) ? '' : 'none';
        });
    }
    
    sortTable(table, column) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        rows.sort((a, b) => {
            const aValue = a.querySelector(`[data-sort-value="${column}"]`)?.textContent || '';
            const bValue = b.querySelector(`[data-sort-value="${column}"]`)?.textContent || '';
            return aValue.localeCompare(bValue);
        });
        
        rows.forEach(row => tbody.appendChild(row));
    }
    
    async exportData(type, format = 'csv') {
        try {
            const response = await fetch(`/api/admin.php?action=export&type=${type}&format=${format}`);
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `i-tatitra-${type}-${new Date().toISOString().split('T')[0]}.${format}`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
                
                ITatitra.notifications.show('Export réussi', 'success');
            } else {
                throw new Error('Erreur lors de l\'export');
            }
        } catch (error) {
            ITatitra.notifications.show('Erreur lors de l\'export', 'error');
        }
    }
    
    // Méthodes utilitaires
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }
    
    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }
    
    closeAllModals() {
        const modals = document.querySelectorAll('[id$="Modal"]');
        modals.forEach(modal => {
            modal.classList.add('hidden');
        });
        document.body.style.overflow = '';
    }
    
    refreshTable(type) {
        const table = document.querySelector(`[data-table="${type}"]`);
        if (table) {
            this.loadTableData(table, type);
        }
    }
    
    refreshCurrentView() {
        // Recharger la vue actuelle
        window.location.reload();
    }
    
    getCSRFToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }
    
    getRoleBadgeClass(role) {
        const classes = {
            'admin': 'error',
            'instructeur': 'warning',
            'apprenant': 'success'
        };
        return classes[role] || 'primary';
    }
    
    getRoleLabel(role) {
        const labels = {
            'admin': 'Administrateur',
            'instructeur': 'Instructeur',
            'apprenant': 'Apprenant'
        };
        return labels[role] || role;
    }
    
    getNiveauBadgeClass(niveau) {
        const classes = {
            'debutant': 'success',
            'intermediaire': 'warning',
            'avance': 'error'
        };
        return classes[niveau] || 'primary';
    }
    
    getNiveauLabel(niveau) {
        const labels = {
            'debutant': 'Débutant',
            'intermediaire': 'Intermédiaire',
            'avance': 'Avancé'
        };
        return labels[niveau] || niveau;
    }
    
    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('fr-FR');
    }
}

// Initialiser l'administration au chargement
document.addEventListener('DOMContentLoaded', () => {
    if (document.body.classList.contains('admin-page') || window.location.pathname.includes('admin')) {
        new AdminDashboard();
    }
});

// Export global
window.AdminDashboard = AdminDashboard;