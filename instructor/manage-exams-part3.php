    <!-- Modal de sélection aléatoire -->
    <div id="randomSelectionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="px-6 py-4 border-b flex justify-between items-center">
                    <h2 class="text-xl font-bold">Sélection Aléatoire</h2>
                    <button onclick="closeRandomSelection()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="p-6">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nombre de questions
                        </label>
                        <input type="number" id="randomCount" min="1" value="10"
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Catégorie (optionnel)
                        </label>
                        <select id="randomCategory" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les catégories</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Difficulté (optionnel)
                        </label>
                        <select id="randomDifficulty" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les difficultés</option>
                            <option value="facile">Facile</option>
                            <option value="moyen">Moyen</option>
                            <option value="difficile">Difficile</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button onclick="closeRandomSelection()" 
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </button>
                        <button onclick="applyRandomSelection()" 
                                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            <i class="fas fa-random mr-2"></i>
                            Sélectionner
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des examens -->
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <h2 class="text-lg font-semibold">Examens et Quiz</h2>
            <button onclick="openExamModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>
                Nouvel Examen
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <input type="checkbox" id="selectAll" class="rounded">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Titre
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Cours
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Type
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Questions
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Durée
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Participants
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody id="examsList" class="bg-white divide-y divide-gray-200">
                    <!-- Les examens seront chargés ici -->
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="px-6 py-4 border-t flex justify-between items-center">
            <div class="text-sm text-gray-700">
                Affichage de <span id="startRecord">1</span> à <span id="endRecord">10</span> sur <span id="totalRecords">0</span> examens
            </div>
            <div class="flex space-x-2" id="pagination">
                <!-- Pagination sera générée ici -->
            </div>
        </div>
    </div>
</div>

<!-- Scripts JavaScript -->
<script>
// Variables globales
let currentPage = 1;
let totalPages = 1;
let selectedExamQuestions = [];
let tempSelectedQuestions = [];
let editingExamId = null;

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    loadExams();
    loadCategories();
    
    // Event listeners pour les filtres
    document.getElementById('filterType').addEventListener('change', loadExams);
    document.getElementById('filterStatus').addEventListener('change', loadExams);
    document.getElementById('filterCourse').addEventListener('change', loadExams);
    document.getElementById('searchInput').addEventListener('input', debounce(loadExams, 500));
    
    // Event listener pour sélectionner tout
    document.getElementById('selectAll').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('#examsList input[type="checkbox"]');
        checkboxes.forEach(cb => cb.checked = this.checked);
    });
});

// Fonction de debounce
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Charger les examens
async function loadExams(page = 1) {
    currentPage = page;
    
    const filters = {
        type: document.getElementById('filterType').value,
        status: document.getElementById('filterStatus').value,
        course_id: document.getElementById('filterCourse').value,
        search: document.getElementById('searchInput').value,
        page: page
    };
    
    try {
        const params = new URLSearchParams(filters);
        const response = await fetch(`/api/quiz/exams.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            renderExams(data.exams);
            updatePagination(data.pagination);
            updateStats(data.stats);
        } else {
            showToast('Erreur lors du chargement des examens', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors du chargement des examens', 'error');
    }
}

// Afficher les examens
function renderExams(exams) {
    const tbody = document.getElementById('examsList');
    
    if (exams.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                    <i class="fas fa-clipboard-list text-4xl mb-2"></i>
                    <p>Aucun examen trouvé</p>
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = exams.map(exam => `
        <tr>
            <td class="px-6 py-4">
                <input type="checkbox" value="${exam.id}" class="rounded">
            </td>
            <td class="px-6 py-4">
                <div class="text-sm font-medium text-gray-900">
                    ${escapeHtml(exam.title)}
                </div>
                <div class="text-sm text-gray-500">
                    ${exam.description ? escapeHtml(exam.description.substring(0, 50)) + '...' : ''}
                </div>
            </td>
            <td class="px-6 py-4 text-sm text-gray-600">
                ${escapeHtml(exam.course_name)}
            </td>
            <td class="px-6 py-4">
                <span class="px-2 py-1 text-xs font-medium rounded-full ${getTypeClass(exam.type)}">
                    ${exam.type}
                </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-600">
                ${exam.question_count}
            </td>
            <td class="px-6 py-4 text-sm text-gray-600">
                ${exam.duration} min
            </td>
            <td class="px-6 py-4 text-sm text-gray-600">
                ${exam.participant_count || 0}
            </td>
            <td class="px-6 py-4">
                <span class="px-2 py-1 text-xs font-medium rounded-full ${getStatusClass(exam.status)}">
                    ${getStatusLabel(exam.status)}
                </span>
            </td>
            <td class="px-6 py-4">
                <div class="flex space-x-2">
                    <button onclick="viewExam(${exam.id})" title="Voir"
                            class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button onclick="editExam(${exam.id})" title="Modifier"
                            class="text-green-600 hover:text-green-800">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="duplicateExam(${exam.id})" title="Dupliquer"
                            class="text-purple-600 hover:text-purple-800">
                        <i class="fas fa-copy"></i>
                    </button>
                    <button onclick="deleteExam(${exam.id})" title="Supprimer"
                            class="text-red-600 hover:text-red-800">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Classes CSS pour le type
function getTypeClass(type) {
    const classes = {
        'quiz': 'bg-blue-100 text-blue-800',
        'exam': 'bg-purple-100 text-purple-800',
        'practice': 'bg-green-100 text-green-800'
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
}

// Classes CSS pour le statut
function getStatusClass(status) {
    const classes = {
        'draft': 'bg-gray-100 text-gray-800',
        'active': 'bg-green-100 text-green-800',
        'scheduled': 'bg-yellow-100 text-yellow-800',
        'completed': 'bg-blue-100 text-blue-800'
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
}

// Label du statut
function getStatusLabel(status) {
    const labels = {
        'draft': 'Brouillon',
        'active': 'Actif',
        'scheduled': 'Programmé',
        'completed': 'Terminé'
    };
    return labels[status] || status;
}

// Échapper HTML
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

// Mettre à jour la pagination
function updatePagination(pagination) {
    totalPages = pagination.total_pages;
    
    document.getElementById('startRecord').textContent = pagination.start_record;
    document.getElementById('endRecord').textContent = pagination.end_record;
    document.getElementById('totalRecords').textContent = pagination.total_records;
    
    const paginationDiv = document.getElementById('pagination');
    let html = '';
    
    // Bouton précédent
    if (currentPage > 1) {
        html += `<button onclick="loadExams(${currentPage - 1})" class="px-3 py-1 bg-gray-200 rounded hover:bg-gray-300">
                    <i class="fas fa-chevron-left"></i>
                </button>`;
    }
    
    // Pages
    for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
            html += `<button onclick="loadExams(${i})" 
                            class="px-3 py-1 rounded ${i === currentPage ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'}">
                        ${i}
                    </button>`;
        } else if (i === currentPage - 3 || i === currentPage + 3) {
            html += `<span class="px-2">...</span>`;
        }
    }
    
    // Bouton suivant
    if (currentPage < totalPages) {
        html += `<button onclick="loadExams(${currentPage + 1})" class="px-3 py-1 bg-gray-200 rounded hover:bg-gray-300">
                    <i class="fas fa-chevron-right"></i>
                </button>`;
    }
    
    paginationDiv.innerHTML = html;
}
