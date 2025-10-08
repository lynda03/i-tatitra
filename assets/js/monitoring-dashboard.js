/**
 * Dashboard de Monitoring JavaScript pour I-Tatitra
 * Gestion des graphiques et interactions en temps réel
 */
class MonitoringDashboard {
    constructor() {
        this.performanceChart = null;
        this.refreshInterval = null;
        this.isAutoRefresh = true;
        
        this.init();
    }
    
    init() {
        this.initializeCharts();
        this.bindEvents();
        this.startAutoRefresh();
        this.initializeRealTimeUpdates();
    }
    
    /**
     * Initialiser les graphiques
     */
    initializeCharts() {
        this.createPerformanceChart();
    }
    
    /**
     * Créer le graphique de performance
     */
    createPerformanceChart() {
        const ctx = document.getElementById('performance-chart');
        if (!ctx) return;
        
        this.performanceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'Temps de réponse (ms)',
                        data: [],
                        borderColor: 'rgb(99, 102, 241)',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Utilisation mémoire (%)',
                        data: [],
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        display: true,
                        title: {
                            display: true,
                            text: 'Temps'
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Temps de réponse (ms)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Mémoire (%)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                }
            }
        });
        
        // Charger les données initiales
        this.loadPerformanceData();
    }
    
    /**
     * Charger les données de performance
     */
    async loadPerformanceData() {
        try {
            const response = await fetch('/api/monitoring/performance-data.php?hours=1');
            const data = await response.json();
            
            if (data.success) {
                this.updatePerformanceChart(data.metrics);
            }
        } catch (error) {
            console.error('Erreur lors du chargement des données:', error);
        }
    }
    
    /**
     * Mettre à jour le graphique de performance
     */
    updatePerformanceChart(metrics) {
        if (!this.performanceChart) return;
        
        const labels = metrics.map(m => new Date(m.timestamp).toLocaleTimeString());
        const responseTime = metrics.map(m => m.response_time || 0);
        const memoryUsage = metrics.map(m => m.memory_usage_percent || 0);
        
        this.performanceChart.data.labels = labels;
        this.performanceChart.data.datasets[0].data = responseTime;
        this.performanceChart.data.datasets[1].data = memoryUsage;
        
        this.performanceChart.update('none');
    }
    
    /**
     * Lier les événements
     */
    bindEvents() {
        // Bouton d'actualisation
        const refreshBtn = document.getElementById('refresh-data');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.refreshDashboard());
        }
        
        // Bouton d'export
        const exportBtn = document.getElementById('export-report');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => this.exportReport());
        }
        
        // Toggle auto-refresh
        document.addEventListener('keydown', (e) => {
            if (e.key === 'r' && e.ctrlKey) {
                e.preventDefault();
                this.toggleAutoRefresh();
            }
        });
    }
    
    /**
     * Actualiser le dashboard
     */
    async refreshDashboard() {
        const refreshBtn = document.getElementById('refresh-data');
        const originalText = refreshBtn.innerHTML;
        
        refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Actualisation...';
        refreshBtn.disabled = true;
        
        try {
            // Actualiser les métriques principales
            await this.updateMainMetrics();
            
            // Actualiser les graphiques
            await this.loadPerformanceData();
            
            // Actualiser les alertes
            await this.updateAlerts();
            
            // Actualiser les tableaux
            await this.updateTables();
            
            this.showNotification('Dashboard actualisé avec succès', 'success');
            
        } catch (error) {
            console.error('Erreur lors de l\'actualisation:', error);
            this.showNotification('Erreur lors de l\'actualisation', 'error');
        } finally {
            refreshBtn.innerHTML = originalText;
            refreshBtn.disabled = false;
        }
    }
    
    /**
     * Mettre à jour les métriques principales
     */
    async updateMainMetrics() {
        try {
            const response = await fetch('/api/monitoring/main-metrics.php');
            const data = await response.json();
            
            if (data.success) {
                // Mettre à jour les valeurs affichées
                const healthScore = document.getElementById('health-score');
                const activeSessions = document.getElementById('active-sessions');
                const criticalAlerts = document.getElementById('critical-alerts');
                const avgResponseTime = document.getElementById('avg-response-time');
                
                if (healthScore) {
                    healthScore.textContent = data.metrics.health_score + '%';
                    this.updateHealthScoreColor(healthScore.parentElement, data.metrics.health_score);
                }
                
                if (activeSessions) activeSessions.textContent = data.metrics.active_sessions;
                if (criticalAlerts) criticalAlerts.textContent = data.metrics.critical_alerts;
                if (avgResponseTime) avgResponseTime.textContent = data.metrics.avg_response_time + 'ms';
            }
        } catch (error) {
            console.error('Erreur mise à jour métriques:', error);
        }
    }
    
    /**
     * Mettre à jour la couleur du score de santé
     */
    updateHealthScoreColor(container, score) {
        const icon = container.querySelector('i');
        const text = container.querySelector('p:last-child');
        
        // Supprimer les anciennes classes
        container.querySelector('.p-3').className = 'p-3 rounded-full';
        icon.className = 'fas fa-heartbeat text-xl';
        text.className = 'text-2xl font-bold';
        
        // Ajouter les nouvelles classes selon le score
        if (score >= 80) {
            container.querySelector('.p-3').classList.add('bg-green-100');
            icon.classList.add('text-green-600');
            text.classList.add('text-green-600');
        } else if (score >= 60) {
            container.querySelector('.p-3').classList.add('bg-yellow-100');
            icon.classList.add('text-yellow-600');
            text.classList.add('text-yellow-600');
        } else {
            container.querySelector('.p-3').classList.add('bg-red-100');
            icon.classList.add('text-red-600');
            text.classList.add('text-red-600');
        }
    }
    
    /**
     * Mettre à jour les alertes
     */
    async updateAlerts() {
        try {
            const response = await fetch('/api/monitoring/active-alerts.php');
            const data = await response.json();
            
            if (data.success) {
                // Mettre à jour la section des alertes
                // Implementation dépendante de la structure HTML
            }
        } catch (error) {
            console.error('Erreur mise à jour alertes:', error);
        }
    }
    
    /**
     * Mettre à jour les tableaux
     */
    async updateTables() {
        try {
            const response = await fetch('/api/monitoring/table-data.php');
            const data = await response.json();
            
            if (data.success) {
                // Mettre à jour les tableaux des pages lentes et erreurs JS
                // Implementation dépendante de la structure HTML
            }
        } catch (error) {
            console.error('Erreur mise à jour tableaux:', error);
        }
    }
    
    /**
     * Démarrer l'actualisation automatique
     */
    startAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
        
        this.refreshInterval = setInterval(() => {
            if (this.isAutoRefresh) {
                this.updateMainMetrics();
                this.loadPerformanceData();
            }
        }, 30000); // Toutes les 30 secondes
    }
    
    /**
     * Basculer l'actualisation automatique
     */
    toggleAutoRefresh() {
        this.isAutoRefresh = !this.isAutoRefresh;
        
        const status = this.isAutoRefresh ? 'activée' : 'désactivée';
        this.showNotification(`Actualisation automatique ${status}`, 'info');
    }
    
    /**
     * Initialiser les mises à jour en temps réel via SSE
     */
    initializeRealTimeUpdates() {
        if (typeof EventSource !== 'undefined') {
            const eventSource = new EventSource('/api/monitoring/real-time-stream.php');
            
            eventSource.onmessage = (event) => {
                try {
                    const data = JSON.parse(event.data);
                    this.handleRealTimeUpdate(data);
                } catch (error) {
                    console.error('Erreur parsing SSE:', error);
                }
            };
            
            eventSource.onerror = (error) => {
                console.error('Erreur SSE:', error);
                // Reconnexion automatique après 5 secondes
                setTimeout(() => {
                    this.initializeRealTimeUpdates();
                }, 5000);
            };
        }
    }
    
    /**
     * Gérer les mises à jour en temps réel
     */
    handleRealTimeUpdate(data) {
        switch (data.type) {
            case 'alert':
                this.handleNewAlert(data.alert);
                break;
            case 'metric':
                this.handleNewMetric(data.metric);
                break;
            case 'system_status':
                this.handleSystemStatusUpdate(data.status);
                break;
        }
    }
    
    /**
     * Gérer une nouvelle alerte
     */
    handleNewAlert(alert) {
        // Afficher une notification pour les alertes critiques
        if (alert.severity === 'critical') {
            this.showNotification(`Alerte critique: ${alert.message}`, 'error', 10000);
        }
        
        // Mettre à jour le compteur d'alertes
        const criticalAlertsElement = document.getElementById('critical-alerts');
        if (criticalAlertsElement && alert.severity === 'critical') {
            const currentCount = parseInt(criticalAlertsElement.textContent);
            criticalAlertsElement.textContent = currentCount + 1;
        }
    }
    
    /**
     * Gérer une nouvelle métrique
     */
    handleNewMetric(metric) {
        // Mettre à jour les graphiques si nécessaire
        if (metric.type === 'request' && metric.name === 'total_execution_time') {
            // Ajouter le point au graphique
            this.addDataPointToChart(metric);
        }
    }
    
    /**
     * Ajouter un point de données au graphique
     */
    addDataPointToChart(metric) {
        if (!this.performanceChart) return;
        
        const now = new Date().toLocaleTimeString();
        const chart = this.performanceChart;
        
        // Limiter à 20 points
        if (chart.data.labels.length >= 20) {
            chart.data.labels.shift();
            chart.data.datasets.forEach(dataset => dataset.data.shift());
        }
        
        chart.data.labels.push(now);
        chart.data.datasets[0].data.push(metric.value);
        
        chart.update('none');
    }
    
    /**
     * Exporter un rapport
     */
    async exportReport() {
        try {
            const response = await fetch('/api/monitoring/export-report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    format: 'pdf',
                    period: '24h'
                })
            });
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `monitoring-report-${new Date().toISOString().split('T')[0]}.pdf`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                this.showNotification('Rapport exporté avec succès', 'success');
            } else {
                throw new Error('Erreur lors de l\'export');
            }
        } catch (error) {
            console.error('Erreur export:', error);
            this.showNotification('Erreur lors de l\'export du rapport', 'error');
        }
    }
    
    /**
     * Afficher une notification
     */
    showNotification(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-300 translate-x-full`;
        
        const styles = {
            success: 'bg-green-500 text-white',
            error: 'bg-red-500 text-white',
            warning: 'bg-yellow-500 text-black',
            info: 'bg-blue-500 text-white'
        };
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        
        notification.className += ' ' + (styles[type] || styles.info);
        
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${icons[type] || icons.info} mr-3"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-4 hover:opacity-75">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Auto-suppression
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 300);
        }, duration);
    }
}

/**
 * Fonctions globales
 */
function acknowledgeAlert(alertId) {
    fetch('/api/monitoring/acknowledge-alert.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ alert_id: alertId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Supprimer l'alerte de l'affichage
            const alertElement = document.querySelector(`[data-alert-id="${alertId}"]`);
            if (alertElement) {
                alertElement.remove();
            }
            
            window.monitoringDashboard.showNotification('Alerte acquittée', 'success');
        } else {
            window.monitoringDashboard.showNotification('Erreur lors de l\'acquittement', 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        window.monitoringDashboard.showNotification('Erreur réseau', 'error');
    });
}

// Initialiser le dashboard
document.addEventListener('DOMContentLoaded', function() {
    window.monitoringDashboard = new MonitoringDashboard();
});
