<?php
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../utils/Security.php';

// Démarrer la session sécurisée et vérifier l'authentification admin
SessionManager::start();
if (!SessionManager::isLoggedIn() || SessionManager::getUserRole() !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = "Gestion des Certificats";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin I-Tatitra</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-gray-800 text-white">
            <div class="p-4">
                <h2 class="text-2xl font-bold">I-Tatitra Admin</h2>
            </div>
            <nav class="mt-8">
                <a href="dashboard.php" class="block px-4 py-2 hover:bg-gray-700">
                    <i class="fas fa-dashboard mr-2"></i> Dashboard
                </a>
                <a href="users.php" class="block px-4 py-2 hover:bg-gray-700">
                    <i class="fas fa-users mr-2"></i> Utilisateurs
                </a>
                <a href="courses.php" class="block px-4 py-2 hover:bg-gray-700">
                    <i class="fas fa-book mr-2"></i> Cours
                </a>
                <a href="certificates-management.php" class="block px-4 py-2 bg-gray-700">
                    <i class="fas fa-certificate mr-2"></i> Certificats
                </a>
                <a href="settings.php" class="block px-4 py-2 hover:bg-gray-700">
                    <i class="fas fa-cog mr-2"></i> Paramètres
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Header -->
            <header class="bg-white shadow-sm p-6">
                <div class="flex justify-between items-center">
                    <h1 class="text-3xl font-bold text-gray-800">
                        <i class="fas fa-certificate text-indigo-600 mr-3"></i>
                        Gestion des Certificats
                    </h1>
                    <button onclick="openTemplateModal()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">
                        <i class="fas fa-plus mr-2"></i>Nouveau Template
                    </button>
                </div>
            </header>

            <div class="p-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-green-100 rounded-full">
                                <i class="fas fa-award text-green-600 text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-600">Total Émis</p>
                                <p class="text-2xl font-bold" id="stat-total">0</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-blue-100 rounded-full">
                                <i class="fas fa-check-circle text-blue-600 text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-600">Valides</p>
                                <p class="text-2xl font-bold text-green-600" id="stat-valid">0</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-red-100 rounded-full">
                                <i class="fas fa-ban text-red-600 text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-600">Révoqués</p>
                                <p class="text-2xl font-bold text-red-600" id="stat-revoked">0</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-yellow-100 rounded-full">
                                <i class="fas fa-clock text-yellow-600 text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-600">Expirés</p>
                                <p class="text-2xl font-bold text-yellow-600" id="stat-expired">0</p>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Tabs -->
                <div class="bg-white rounded-lg shadow">
                    <div class="border-b">
                        <nav class="flex -mb-px">
                            <button onclick="switchTab('certificates')" class="tab-btn active px-6 py-3 border-b-2 border-indigo-600 text-indigo-600 font-medium">
                                <i class="fas fa-list mr-2"></i>Certificats
                            </button>
                            <button onclick="switchTab('templates')" class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800">
                                <i class="fas fa-file-alt mr-2"></i>Templates
                            </button>
                            <button onclick="switchTab('criteria')" class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800">
                                <i class="fas fa-tasks mr-2"></i>Critères
                            </button>
                            <button onclick="switchTab('analytics')" class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800">
                                <i class="fas fa-chart-line mr-2"></i>Analytiques
                            </button>
                        </nav>
                    </div>

                    <!-- Certificates Tab -->
                    <div id="certificates-tab" class="tab-content p-6">
                        <!-- Filters -->
                        <div class="flex flex-wrap gap-4 mb-6">
                            <input type="text" id="search-cert" placeholder="Rechercher..." class="px-4 py-2 border rounded-lg flex-1 min-w-0">
                            <select id="filter-status" class="px-4 py-2 border rounded-lg">
                                <option value="">Tous les statuts</option>
                                <option value="valid">Valide</option>
                                <option value="revoked">Révoqué</option>
                                <option value="expired">Expiré</option>
                            </select>
                            <select id="filter-course" class="px-4 py-2 border rounded-lg">
                                <option value="">Tous les cours</option>
                            </select>
                            <button onclick="loadCertificates()" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                                <i class="fas fa-filter mr-2"></i>Filtrer
                            </button>
                            <button onclick="exportCertificates()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                                <i class="fas fa-download mr-2"></i>Exporter
                            </button>
                        </div>

                        <!-- Certificates Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Utilisateur</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cours</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date Émission</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="certificates-tbody" class="bg-white divide-y divide-gray-200">
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-4 flex justify-between items-center">
                            <div class="text-sm text-gray-700">
                                Affichage <span id="cert-start">1</span>-<span id="cert-end">10</span> sur <span id="cert-total">0</span>
                            </div>
                            <div class="flex gap-2">
                                <button onclick="loadCertificates(currentPage - 1)" id="prev-btn" class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" disabled>
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <span id="page-info" class="px-3 py-1">Page 1</span>
                                <button onclick="loadCertificates(currentPage + 1)" id="next-btn" class="px-3 py-1 border rounded hover:bg-gray-100">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Templates Tab -->
                    <div id="templates-tab" class="tab-content hidden p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="templates-grid">
                        </div>
                    </div>

                    <!-- Criteria Tab -->
                    <div id="criteria-tab" class="tab-content hidden p-6">
                        <div class="mb-4">
                            <button onclick="openCriteriaModal()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">
                                <i class="fas fa-plus mr-2"></i>Ajouter des Critères
                            </button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cours</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Score Min (%)</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Complétion Min (%)</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Temps Min (min)</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="criteria-tbody" class="bg-white divide-y divide-gray-200">
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Analytics Tab -->
                    <div id="analytics-tab" class="tab-content hidden p-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <div class="bg-white p-6 rounded-lg border">
                                <h3 class="text-lg font-bold mb-4">Émissions Mensuelles</h3>
                                <canvas id="monthly-chart"></canvas>
                            </div>
                            <div class="bg-white p-6 rounded-lg border">
                                <h3 class="text-lg font-bold mb-4">Répartition par Cours</h3>
                                <canvas id="course-chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Revoke Modal -->
    <div id="revoke-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4">Révoquer le Certificat</h3>
                <p class="text-gray-600 mb-4">Êtes-vous sûr de vouloir révoquer ce certificat ? Cette action est irréversible.</p>
                <form id="revoke-form">
                    <input type="hidden" id="revoke-cert-id">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Raison de la révocation</label>
                        <textarea id="revoke-reason" rows="3" class="w-full px-3 py-2 border rounded-lg" required></textarea>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" onclick="closeRevokeModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800">
                            Annuler
                        </button>
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                            Révoquer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Template Modal -->
    <div id="template-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl max-h-screen overflow-y-auto">
                <h3 class="text-xl font-bold mb-4">Nouveau Template de Certificat</h3>
                <form id="template-form">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nom du Template</label>
                            <input type="text" id="template-name" class="w-full px-3 py-2 border rounded-lg" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                            <select id="template-type" class="w-full px-3 py-2 border rounded-lg">
                                <option value="completion">Achèvement</option>
                                <option value="excellence">Excellence</option>
                                <option value="participation">Participation</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Design HTML</label>
                        <textarea id="template-html" rows="10" class="w-full px-3 py-2 border rounded-lg font-mono text-sm" placeholder="Code HTML du template..."></textarea>
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Variables disponibles</label>
                        <div class="text-sm text-gray-600">
                            {{user_name}}, {{course_title}}, {{date}}, {{certificate_code}}, {{instructor_name}}
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" onclick="closeTemplateModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800">
                            Annuler
                        </button>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">
                            Créer Template
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Criteria Modal -->
    <div id="criteria-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4">Critères de Certification</h3>
                <form id="criteria-form">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cours</label>
                        <select id="criteria-course" class="w-full px-3 py-2 border rounded-lg" required>
                            <option value="">Sélectionner un cours</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Score Minimum (%)</label>
                        <input type="number" id="criteria-score" min="0" max="100" class="w-full px-3 py-2 border rounded-lg" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Complétion Minimum (%)</label>
                        <input type="number" id="criteria-completion" min="0" max="100" class="w-full px-3 py-2 border rounded-lg" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Temps Minimum (minutes)</label>
                        <input type="number" id="criteria-time" min="0" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" onclick="closeCriteriaModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800">
                            Annuler
                        </button>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        let totalPages = 1;
        let monthlyChart = null;
        let courseChart = null;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadStats();
            loadCertificates();
            loadCourses();
            initCharts();
        });

        // Tab switching
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.add('hidden');
            });
            // Remove active from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('border-indigo-600', 'text-indigo-600');
                btn.classList.add('border-transparent', 'text-gray-600');
            });
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.remove('hidden');
            // Set active button
            event.target.classList.remove('border-transparent', 'text-gray-600');
            event.target.classList.add('border-indigo-600', 'text-indigo-600');
            
            // Load tab-specific data
            if (tabName === 'templates') {
                loadTemplates();
            } else if (tabName === 'criteria') {
                loadCriteria();
            } else if (tabName === 'analytics') {
                loadAnalytics();
            }
        }

        // Load statistics
        function loadStats() {
            fetch('../api/certificates/admin-stats.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('stat-total').textContent = data.total || 0;
                    document.getElementById('stat-valid').textContent = data.valid || 0;
                    document.getElementById('stat-revoked').textContent = data.revoked || 0;
                    document.getElementById('stat-expired').textContent = data.expired || 0;
                });
        }

        // Load certificates
        function loadCertificates(page = 1) {
            currentPage = page;
            const search = document.getElementById('search-cert').value;
            const status = document.getElementById('filter-status').value;
            const course = document.getElementById('filter-course').value;
            
            const params = new URLSearchParams({
                page: page,
                search: search,
                status: status,
                course_id: course
            });
            
            fetch('../api/certificates/admin-list.php?' + params)
                .then(response => response.json())
                .then(data => {
                    displayCertificates(data.certificates);
                    updatePagination(data.pagination);
                });
        }

        // Display certificates in table
        function displayCertificates(certificates) {
            const tbody = document.getElementById('certificates-tbody');
            tbody.innerHTML = '';
            
            certificates.forEach(cert => {
                const statusClass = cert.status === 'valid' ? 'text-green-600' : 
                                   cert.status === 'revoked' ? 'text-red-600' : 'text-yellow-600';
                const statusIcon = cert.status === 'valid' ? 'fa-check-circle' : 
                                  cert.status === 'revoked' ? 'fa-ban' : 'fa-clock';
                
                tbody.innerHTML += `
                    <tr>
                        <td class="px-6 py-4 text-sm font-mono">${cert.certificate_code}</td>
                        <td class="px-6 py-4 text-sm">${cert.user_name}</td>
                        <td class="px-6 py-4 text-sm">${cert.course_title}</td>
                        <td class="px-6 py-4 text-sm">${new Date(cert.issued_at).toLocaleDateString('fr-FR')}</td>
                        <td class="px-6 py-4 text-sm">
                            <span class="${statusClass}">
                                <i class="fas ${statusIcon} mr-1"></i>${cert.status}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <button onclick="viewCertificate('${cert.certificate_code}')" class="text-blue-600 hover:text-blue-800 mr-2">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${cert.status === 'valid' ? `
                                <button onclick="openRevokeModal('${cert.id}')" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-ban"></i>
                                </button>
                            ` : ''}
                        </td>
                    </tr>
                `;
            });
        }

        // Update pagination
        function updatePagination(pagination) {
            totalPages = pagination.total_pages;
            document.getElementById('cert-start').textContent = pagination.start;
            document.getElementById('cert-end').textContent = pagination.end;
            document.getElementById('cert-total').textContent = pagination.total;
            document.getElementById('page-info').textContent = `Page ${pagination.current_page}`;
            
            document.getElementById('prev-btn').disabled = pagination.current_page === 1;
            document.getElementById('next-btn').disabled = pagination.current_page === totalPages;
        }

        // View certificate
        function viewCertificate(code) {
            window.open('../certificat.php?code=' + code, '_blank');
        }

        // Revoke certificate
        function openRevokeModal(certId) {
            document.getElementById('revoke-cert-id').value = certId;
            document.getElementById('revoke-modal').classList.remove('hidden');
        }

        function closeRevokeModal() {
            document.getElementById('revoke-modal').classList.add('hidden');
            document.getElementById('revoke-form').reset();
        }

        document.getElementById('revoke-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const certId = document.getElementById('revoke-cert-id').value;
            const reason = document.getElementById('revoke-reason').value;
            
            fetch('../api/certificates/revoke.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({certificate_id: certId, reason: reason})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeRevokeModal();
                    loadCertificates(currentPage);
                    loadStats();
                    showToast('Certificat révoqué avec succès', 'success');
                }
            });
        });

        // Template management
        function openTemplateModal() {
            document.getElementById('template-modal').classList.remove('hidden');
        }

        function closeTemplateModal() {
            document.getElementById('template-modal').classList.add('hidden');
            document.getElementById('template-form').reset();
        }

        function loadTemplates() {
            fetch('../api/certificates/templates.php')
                .then(response => response.json())
                .then(data => {
                    const grid = document.getElementById('templates-grid');
                    grid.innerHTML = '';
                    
                    data.templates.forEach(template => {
                        grid.innerHTML += `
                            <div class="border rounded-lg p-4 hover:shadow-lg transition">
                                <h4 class="font-bold text-lg mb-2">${template.name}</h4>
                                <p class="text-sm text-gray-600 mb-3">Type: ${template.type}</p>
                                <div class="flex justify-between">
                                    <button onclick="previewTemplate(${template.id})" class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-eye mr-1"></i>Aperçu
                                    </button>
                                    <button onclick="editTemplate(${template.id})" class="text-green-600 hover:text-green-800">
                                        <i class="fas fa-edit mr-1"></i>Éditer
                                    </button>
                                    <button onclick="deleteTemplate(${template.id})" class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-trash mr-1"></i>Supprimer
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                });
        }

        // Load courses for filters
        function loadCourses() {
            fetch('../api/courses/list.php')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('filter-course');
                    const criteriaSelect = document.getElementById('criteria-course');
                    
                    data.courses.forEach(course => {
                        select.innerHTML += `<option value="${course.id}">${course.title}</option>`;
                        criteriaSelect.innerHTML += `<option value="${course.id}">${course.title}</option>`;
                    });
                });
        }

        // Toast notification
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
            toast.className = `fixed bottom-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50`;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
    </script>
</body>
</html>
// Criteria management functions
function openCriteriaModal() {
    document.getElementById('criteria-modal').classList.remove('hidden');
}

function closeCriteriaModal() {
    document.getElementById('criteria-modal').classList.add('hidden');
    document.getElementById('criteria-form').reset();
}

function loadCriteria() {
    fetch('../api/certificates/criteria.php')
        .then(response => response.json())
        .then(data => {
            const tbody = document.getElementById('criteria-tbody');
            tbody.innerHTML = '';
            
            data.criteria.forEach(criterion => {
                tbody.innerHTML += `
                    <tr>
                        <td class="px-6 py-4 text-sm">${criterion.course_title}</td>
                        <td class="px-6 py-4 text-sm">${criterion.min_score}%</td>
                        <td class="px-6 py-4 text-sm">${criterion.min_completion}%</td>
                        <td class="px-6 py-4 text-sm">${criterion.min_time_minutes || 'N/A'}</td>
                        <td class="px-6 py-4 text-sm">
                            <button onclick="editCriteria(${criterion.id})" class="text-blue-600 hover:text-blue-800 mr-2">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteCriteria(${criterion.id})" class="text-red-600 hover:text-red-800">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
        });
}

// Submit criteria form
document.getElementById('criteria-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const data = {
        course_id: document.getElementById('criteria-course').value,
        min_score: document.getElementById('criteria-score').value,
        min_completion: document.getElementById('criteria-completion').value,
        min_time_minutes: document.getElementById('criteria-time').value || null
    };
    
    fetch('../api/certificates/criteria.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeCriteriaModal();
            loadCriteria();
            showToast('Critères enregistrés avec succès', 'success');
        }
    });
});

function deleteCriteria(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ces critères ?')) {
        fetch('../api/certificates/criteria.php?id=' + id, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadCriteria();
                showToast('Critères supprimés avec succès', 'success');
            }
        });
    }
}

// Analytics functions
function loadAnalytics() {
    fetch('../api/certificates/analytics.php')
        .then(response => response.json())
        .then(data => {
            updateMonthlyChart(data.monthly);
            updateCourseChart(data.by_course);
        });
}

function initCharts() {
    // Monthly emissions chart
    const monthlyCtx = document.getElementById('monthly-chart').getContext('2d');
    monthlyChart = new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Certificats émis',
                data: [],
                borderColor: 'rgb(79, 70, 229)',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    
    // Course distribution chart
    const courseCtx = document.getElementById('course-chart').getContext('2d');
    courseChart = new Chart(courseCtx, {
        type: 'doughnut',
        data: {
            labels: [],
            datasets: [{
                data: [],
                backgroundColor: [
                    'rgba(79, 70, 229, 0.8)',
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(251, 146, 60, 0.8)',
                    'rgba(244, 63, 94, 0.8)',
                    'rgba(59, 130, 246, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function updateMonthlyChart(data) {
    if (monthlyChart) {
        monthlyChart.data.labels = data.map(d => d.month);
        monthlyChart.data.datasets[0].data = data.map(d => d.count);
        monthlyChart.update();
    }
}

function updateCourseChart(data) {
    if (courseChart) {
        courseChart.data.labels = data.map(d => d.course_title);
        courseChart.data.datasets[0].data = data.map(d => d.count);
        courseChart.update();
    }
}

// Export certificates
function exportCertificates() {
    const search = document.getElementById('search-cert').value;
    const status = document.getElementById('filter-status').value;
    const course = document.getElementById('filter-course').value;
    
    const params = new URLSearchParams({
        export: 'csv',
        search: search,
        status: status,
        course_id: course
    });
    
    window.location.href = '../api/certificates/export.php?' + params;
}

// Template functions
function previewTemplate(id) {
    window.open('../api/certificates/preview-template.php?id=' + id, '_blank');
}

function editTemplate(id) {
    fetch('../api/certificates/templates.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            const template = data.template;
            document.getElementById('template-name').value = template.name;
            document.getElementById('template-type').value = template.type;
            document.getElementById('template-html').value = template.html_template;
            document.getElementById('template-modal').classList.remove('hidden');
        });
}

function deleteTemplate(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce template ?')) {
        fetch('../api/certificates/templates.php?id=' + id, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadTemplates();
                showToast('Template supprimé avec succès', 'success');
            }
        });
    }
}

// Template form submission
document.getElementById('template-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const data = {
        name: document.getElementById('template-name').value,
        type: document.getElementById('template-type').value,
        html_template: document.getElementById('template-html').value,
        css_styles: ''
    };
    
    fetch('../api/certificates/templates.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeTemplateModal();
            loadTemplates();
            showToast('Template créé avec succès', 'success');
        }
    });
});
</script></body></html>
