/**
 * Analytics Dashboard JavaScript
 * Gestion complète du dashboard analytics
 */

class AnalyticsManager {
    constructor() {
        this.charts = {};
        this.currentPeriod = 30;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadData();
    }

    setupEventListeners() {
        // Filtre de période
        const periodFilter = document.getElementById('periodFilter');
        if (periodFilter) {
            periodFilter.addEventListener('change', (e) => {
                if (e.target.value === 'custom') {
                    document.getElementById('customDateRange').classList.remove('hidden');
                } else {
                    document.getElementById('customDateRange').classList.add('hidden');
                    this.currentPeriod = parseInt(e.target.value);
                    this.loadData();
                }
            });
        }

        // Dates personnalisées
        const endDate = document.getElementById('endDate');
        if (endDate) {
            endDate.addEventListener('change', () => {
                const startDate = document.getElementById('startDate').value;
                if (startDate && endDate.value) {
                    this.loadData();
                }
            });
        }
    }

    async loadData() {
        try {
            const params = new URLSearchParams();
            const periodFilter = document.getElementById('periodFilter');
            
            if (periodFilter && periodFilter.value === 'custom') {
                const startDate = document.getElementById('startDate').value;
                const endDate = document.getElementById('endDate').value;
                if (startDate) params.append('start_date', startDate);
                if (endDate) params.append('end_date', endDate);
            } else {
                params.append('period', this.currentPeriod);
            }

            const response = await fetch(`/I-Tatitra/api/analytics/dashboard.php?${params}`);
            const data = await response.json();

            if (data.success) {
                this.updateKPIs(data.data.kpis);
                this.updateCharts(data.data.charts);
                this.updateHeatmap(data.data.heatmap);
                this.updateModules(data.data.modules);
                this.updateRecommendations(data.data.recommendations);
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showToast('Erreur lors du chargement des données', 'error');
        }
    }

    updateKPIs(kpis) {
        // Temps total
        const totalTime = document.getElementById('totalTime');
        if (totalTime) {
            const hours = Math.floor(kpis.total_time / 60);
            const minutes = kpis.total_time % 60;
            totalTime.textContent = `${hours}h ${minutes}m`;
        }

        // Cours complétés
        const completedCourses = document.getElementById('completedCourses');
        if (completedCourses) {
            completedCourses.textContent = kpis.completed_courses || 0;
        }

        // Score moyen
        const avgScore = document.getElementById('avgScore');
        if (avgScore) {
            avgScore.textContent = `${Math.round(kpis.avg_score || 0)}%`;
        }

        // Séquence
        const currentStreak = document.getElementById('currentStreak');
        if (currentStreak) {
            currentStreak.textContent = `${kpis.current_streak || 0} jours`;
        }
    }

    updateCharts(chartData) {
        // Graphique de progression
        const progressionCtx = document.getElementById('progressionChart');
        if (progressionCtx) {
            if (this.charts.progression) {
                this.charts.progression.destroy();
            }

            this.charts.progression = new Chart(progressionCtx, {
                type: 'line',
                data: {
                    labels: chartData.progression?.labels || [],
                    datasets: [{
                        label: 'Activité',
                        data: chartData.progression?.data || [],
                        borderColor: 'rgb(99, 102, 241)',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        // Graphique d'activité
        const activityCtx = document.getElementById('activityChart');
        if (activityCtx) {
            if (this.charts.activity) {
                this.charts.activity.destroy();
            }

            this.charts.activity = new Chart(activityCtx, {
                type: 'doughnut',
                data: {
                    labels: chartData.activity?.labels || [],
                    datasets: [{
                        data: chartData.activity?.data || [],
                        backgroundColor: [
                            'rgba(99, 102, 241, 0.8)',
                            'rgba(34, 197, 94, 0.8)',
                            'rgba(251, 146, 60, 0.8)',
                            'rgba(147, 51, 234, 0.8)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }
    }

    updateHeatmap(heatmapData) {
        const container = document.getElementById('activityHeatmap');
        if (!container) return;

        // Créer une grille simple pour le heatmap
        container.innerHTML = '';
        const wrapper = document.createElement('div');
        wrapper.className = 'grid grid-cols-7 gap-1';

        // Générer 30 jours de données
        for (let i = 29; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            const dateStr = date.toISOString().split('T')[0];
            
            const dayData = heatmapData?.find(d => d.date === dateStr);
            const value = dayData?.value || 0;
            
            const cell = document.createElement('div');
            cell.className = `w-8 h-8 rounded ${this.getHeatmapColor(value)}`;
            cell.title = `${dateStr}: ${value} activités`;
            
            wrapper.appendChild(cell);
        }

        container.appendChild(wrapper);
    }

    getHeatmapColor(value) {
        if (value === 0) return 'bg-gray-100';
        if (value <= 2) return 'bg-indigo-200';
        if (value <= 5) return 'bg-indigo-400';
        if (value <= 10) return 'bg-indigo-600';
        return 'bg-indigo-800';
    }

    updateModules(modules) {
        const tbody = document.getElementById('modulePerformanceTable');
        if (!tbody) return;

        tbody.innerHTML = '';
        
        if (!modules || modules.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-gray-500">
                        Aucune donnée disponible
                    </td>
                </tr>
            `;
            return;
        }

        modules.forEach(module => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="px-6 py-4">
                    <div class="font-medium">${module.name}</div>
                    <div class="text-sm text-gray-500">${module.lessons_completed}/${module.total_lessons} leçons</div>
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center">
                        <div class="w-full bg-gray-200 rounded-full h-2 mr-2">
                            <div class="bg-indigo-600 h-2 rounded-full" style="width: ${module.progress}%"></div>
                        </div>
                        <span class="text-sm">${module.progress}%</span>
                    </div>
                </td>
                <td class="px-6 py-4">${module.avg_score}%</td>
                <td class="px-6 py-4">${this.formatTime(module.time_spent)}</td>
                <td class="px-6 py-4 text-sm text-gray-500">${this.formatDate(module.last_activity)}</td>
            `;
            tbody.appendChild(row);
        });
    }

    updateRecommendations(recommendations) {
        const container = document.getElementById('recommendations');
        if (!container) return;

        container.innerHTML = '';

        if (!recommendations || recommendations.length === 0) {
            container.innerHTML = '<p class="text-white/80">Aucune recommandation disponible</p>';
            return;
        }

        recommendations.forEach(rec => {
            const card = document.createElement('div');
            card.className = 'bg-white/10 backdrop-blur rounded-lg p-4';
            card.innerHTML = `
                <h4 class="font-semibold text-white mb-2">${rec.title}</h4>
                <p class="text-white/80 text-sm">${rec.description}</p>
            `;
            container.appendChild(card);
        });
    }

    formatTime(minutes) {
        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;
        return hours > 0 ? `${hours}h ${mins}m` : `${mins}m`;
    }

    formatDate(dateStr) {
        if (!dateStr) return 'Jamais';
        const date = new Date(dateStr);
        const now = new Date();
        const diff = Math.floor((now - date) / (1000 * 60 * 60 * 24));
        
        if (diff === 0) return "Aujourd'hui";
        if (diff === 1) return "Hier";
        if (diff < 7) return `Il y a ${diff} jours`;
        return date.toLocaleDateString('fr-FR');
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${
            type === 'error' ? 'bg-red-600' : 'bg-green-600'
        } text-white`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => toast.remove(), 5000);
    }
}

// Fonction d'export
function exportData(format) {
    const manager = window.analyticsManager;
    if (!manager) return;

    const params = new URLSearchParams();
    params.append('format', format);
    params.append('period', manager.currentPeriod);

    // Créer un lien de téléchargement
    const link = document.createElement('a');
    link.href = `/I-Tatitra/api/analytics/export.php?${params}`;
    link.download = `analytics_${format}_${new Date().toISOString().split('T')[0]}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    manager.showToast(`Export ${format.toUpperCase()} en cours...`, 'info');
}

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
    window.analyticsManager = new AnalyticsManager();
});
