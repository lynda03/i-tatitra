<?php
session_start();
require_once '../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Vérifier le rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

// Récupérer les cours de l'instructeur
if ($_SESSION['role'] === 'instructor') {
    $coursesStmt = $pdo->prepare("
        SELECT id, titre 
        FROM cours 
        WHERE instructor_id = :instructor_id 
        ORDER BY titre
    ");
    $coursesStmt->execute([':instructor_id' => $_SESSION['user_id']]);
} else {
    $coursesStmt = $pdo->query("SELECT id, titre FROM cours ORDER BY titre");
}
$courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Examens - I-Tatitra</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .exam-card {
            transition: all 0.3s ease;
        }
        .exam-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
        }
        .status-draft { background: #FEF3C7; color: #92400E; }
        .status-active { background: #D1FAE5; color: #065F46; }
        .status-scheduled { background: #DBEAFE; color: #1E40AF; }
        .status-completed { background: #FEE2E2; color: #991B1B; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <h1 class="text-2xl font-bold text-gray-900">
                    <i class="fas fa-file-alt mr-2 text-blue-600"></i>
                    Gestion des Examens
                </h1>
                <div class="flex items-center space-x-4">
                    <button onclick="openCreateModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-2"></i>
                        Nouvel Examen
                    </button>
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Retour
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Statistiques -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Total Examens</p>
                        <p class="text-2xl font-bold text-gray-900" id="totalExams">0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-4">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Actifs</p>
                        <p class="text-2xl font-bold text-gray-900" id="activeExams">0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-4">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Programmés</p>
                        <p class="text-2xl font-bold text-gray-900" id="scheduledExams">0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-4">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <i class="fas fa-users text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Participants</p>
                        <p class="text-2xl font-bold text-gray-900" id="totalParticipants">0</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <div class="flex flex-wrap gap-4">
                <div class="flex-1 min-w-64">
                    <input type="text" id="searchExam" placeholder="Rechercher un examen..." 
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <select id="filterCourse" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les cours</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['titre']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="filterStatus" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les statuts</option>
                    <option value="draft">Brouillon</option>
                    <option value="active">Actif</option>
                    <option value="scheduled">Programmé</option>
                    <option value="completed">Terminé</option>
                </select>
                
                <button onclick="applyFilters()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    <i class="fas fa-filter mr-2"></i>
                    Filtrer
                </button>
            </div>
        </div>
    </div>

    <!-- Liste des examens -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="examsList">
            <!-- Les cartes d'examens seront chargées ici -->
        </div>
        
        <!-- Pagination -->
        <div class="flex justify-center mt-8 mb-8" id="pagination">
            <!-- La pagination sera générée ici -->
        </div>
    </div>
    <!-- Modal de création/édition d'examen -->
    <div id="examModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex justify-between items-center">
                    <h2 class="text-xl font-bold" id="modalTitle">Nouvel Examen</h2>
                    <button onclick="closeExamModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="examForm" class="p-6">
                    <input type="hidden" id="examId" name="examId">
                    
                    <!-- Informations de base -->
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                            Informations de base
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Titre de l'examen <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="examTitle" name="title" required
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Cours associé <span class="text-red-500">*</span>
                                </label>
                                <select id="examCourse" name="course_id" required
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Sélectionnez un cours</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['titre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Type d'examen <span class="text-red-500">*</span>
                                </label>
                                <select id="examType" name="type" required
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="quiz">Quiz</option>
                                    <option value="exam">Examen</option>
                                    <option value="practice">Pratique</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Statut
                                </label>
                                <select id="examStatus" name="status"
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="draft">Brouillon</option>
                                    <option value="active">Actif</option>
                                    <option value="scheduled">Programmé</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Description
                            </label>
                            <textarea id="examDescription" name="description" rows="3"
                                      class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                      placeholder="Description de l'examen..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Paramètres -->
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-cog mr-2 text-blue-600"></i>
                            Paramètres
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Durée (minutes) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" id="examDuration" name="duration" min="1" value="60" required
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Note de passage (%)
                                </label>
                                <input type="number" id="passingScore" name="passing_score" min="0" max="100" value="60"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Tentatives autorisées
                                </label>
                                <input type="number" id="maxAttempts" name="max_attempts" min="1" value="3"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Date de début
                                </label>
                                <input type="datetime-local" id="startDate" name="start_date"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Date de fin
                                </label>
                                <input type="datetime-local" id="endDate" name="end_date"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <!-- Options -->
                        <div class="mt-4 space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" id="shuffleQuestions" name="shuffle_questions" class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Mélanger les questions</span>
                            </label>
                            
                            <label class="flex items-center">
                                <input type="checkbox" id="shuffleAnswers" name="shuffle_answers" class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Mélanger les réponses</span>
                            </label>
                            
                            <label class="flex items-center">
                                <input type="checkbox" id="showResults" name="show_results" checked class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Afficher les résultats après soumission</span>
                            </label>
                            
                            <label class="flex items-center">
                                <input type="checkbox" id="showCorrectAnswers" name="show_correct_answers" class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Afficher les bonnes réponses</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Sélection des questions -->
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-question-circle mr-2 text-blue-600"></i>
                            Questions de l'examen
                        </h3>
                        
                        <div class="bg-gray-50 rounded-lg p-4 mb-4">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-4">
                                    <button type="button" onclick="openQuestionBank()" 
                                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                        <i class="fas fa-database mr-2"></i>
                                        Ajouter depuis la banque
                                    </button>
                                    
                                    <button type="button" onclick="setupRandomSelection()" 
                                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                        <i class="fas fa-random mr-2"></i>
                                        Sélection aléatoire
                                    </button>
                                </div>
                                
                                <div class="text-sm text-gray-600">
                                    <span id="questionCount">0</span> questions | 
                                    <span id="totalPoints">0</span> points
                                </div>
                            </div>
                            
                            <!-- Liste des questions sélectionnées -->
                            <div id="selectedQuestions" class="space-y-2 max-h-64 overflow-y-auto">
                                <div class="text-center text-gray-500 py-4">
                                    <i class="fas fa-inbox text-3xl mb-2"></i>
                                    <p>Aucune question sélectionnée</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <button type="button" onclick="closeExamModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </button>
                        <button type="button" onclick="saveExam(false)" 
                                class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                            Enregistrer comme brouillon
                        </button>
                        <button type="button" onclick="saveExam(true)" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Enregistrer et publier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de sélection de questions -->
    <div id="questionBankModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-6xl w-full max-h-[90vh] overflow-hidden">
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex justify-between items-center">
                    <h2 class="text-xl font-bold">Banque de Questions</h2>
                    <button onclick="closeQuestionBank()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="p-6">
                    <!-- Filtres -->
                    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
                        <input type="text" id="questionSearch" placeholder="Rechercher..." 
                               class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        
                        <select id="questionCategory" class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les catégories</option>
                        </select>
                        
                        <select id="questionType" class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les types</option>
                            <option value="qcm">QCM</option>
                            <option value="vrai_faux">Vrai/Faux</option>
                            <option value="reponse_courte">Réponse courte</option>
                            <option value="essay">Essay</option>
                        </select>
                        
                        <select id="questionDifficulty" class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les difficultés</option>
                            <option value="facile">Facile</option>
                            <option value="moyen">Moyen</option>
                            <option value="difficile">Difficile</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                    
                    <!-- Actions -->
                    <div class="mb-4 flex justify-between items-center">
                        <div>
                            <button onclick="selectAllQuestions()" class="px-3 py-1 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                                <i class="fas fa-check-square mr-1"></i> Tout sélectionner
                            </button>
                            <button onclick="deselectAllQuestions()" class="ml-2 px-3 py-1 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                                <i class="far fa-square mr-1"></i> Tout désélectionner
                            </button>
                        </div>
                        <div class="text-sm text-gray-600">
                            <span id="selectedQuestionsCount">0</span> questions sélectionnées
                        </div>
                    </div>
                    
                    <!-- Liste des questions -->
                    <div class="overflow-y-auto max-h-96 border rounded-lg">
                        <div id="questionBankList" class="divide-y">
                            <!-- Les questions seront chargées ici -->
                        </div>
                    </div>
                    
                    <!-- Boutons -->
                    <div class="mt-4 flex justify-end space-x-3">
                        <button onclick="closeQuestionBank()" 
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </button>
                        <button onclick="addSelectedQuestionsToExam()" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-plus mr-2"></i>
                            Ajouter les questions sélectionnées
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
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
// Mettre à jour les statistiques
function updateStats(stats) {
    document.getElementById('totalExams').textContent = stats.total || 0;
    document.getElementById('activeExams').textContent = stats.active || 0;
    document.getElementById('totalParticipants').textContent = stats.participants || 0;
    document.getElementById('avgScore').textContent = (stats.avg_score || 0) + '%';
}

// Ouvrir le modal d'examen
function openExamModal(examId = null) {
    editingExamId = examId;
    const modal = document.getElementById('examModal');
    const modalTitle = document.getElementById('modalTitle');
    
    if (examId) {
        modalTitle.textContent = 'Modifier l\'examen';
        loadExamData(examId);
    } else {
        modalTitle.textContent = 'Nouvel Examen';
        document.getElementById('examForm').reset();
        selectedExamQuestions = [];
        updateSelectedQuestionsDisplay();
    }
    
    modal.classList.remove('hidden');
}

// Fermer le modal d'examen
function closeExamModal() {
    document.getElementById('examModal').classList.add('hidden');
    document.getElementById('examForm').reset();
    selectedExamQuestions = [];
    editingExamId = null;
}

// Charger les données d'un examen
async function loadExamData(examId) {
    try {
        const response = await fetch(`/api/quiz/exam-details.php?id=${examId}`);
        const data = await response.json();
        
        if (data.success) {
            const exam = data.exam;
            
            // Remplir le formulaire
            document.getElementById('examId').value = exam.id;
            document.getElementById('examTitle').value = exam.title;
            document.getElementById('examCourse').value = exam.course_id;
            document.getElementById('examType').value = exam.type;
            document.getElementById('examStatus').value = exam.status;
            document.getElementById('examDescription').value = exam.description || '';
            document.getElementById('examDuration').value = exam.duration;
            document.getElementById('passingScore').value = exam.passing_score || 60;
            document.getElementById('maxAttempts').value = exam.max_attempts || 3;
            document.getElementById('startDate').value = exam.start_date || '';
            document.getElementById('endDate').value = exam.end_date || '';
            document.getElementById('shuffleQuestions').checked = exam.shuffle_questions;
            document.getElementById('shuffleAnswers').checked = exam.shuffle_answers;
            document.getElementById('showResults').checked = exam.show_results;
            document.getElementById('showCorrectAnswers').checked = exam.show_correct_answers;
            
            // Charger les questions
            selectedExamQuestions = exam.questions || [];
            updateSelectedQuestionsDisplay();
        } else {
            showToast('Erreur lors du chargement de l\'examen', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors du chargement de l\'examen', 'error');
    }
}

// Sauvegarder l'examen
async function saveExam(publish = false) {
    const formData = new FormData(document.getElementById('examForm'));
    
    // Ajouter les questions sélectionnées
    formData.append('questions', JSON.stringify(selectedExamQuestions.map(q => q.id)));
    
    // Si publier, changer le statut
    if (publish) {
        formData.set('status', 'active');
    }
    
    try {
        const response = await fetch('/api/quiz/save-exam.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(editingExamId ? 'Examen mis à jour' : 'Examen créé', 'success');
            closeExamModal();
            loadExams();
        } else {
            showToast(data.message || 'Erreur lors de la sauvegarde', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la sauvegarde', 'error');
    }
}

// Ouvrir la banque de questions
function openQuestionBank() {
    document.getElementById('questionBankModal').classList.remove('hidden');
    loadQuestionBank();
}

// Fermer la banque de questions
function closeQuestionBank() {
    document.getElementById('questionBankModal').classList.add('hidden');
    tempSelectedQuestions = [];
}

// Charger la banque de questions
async function loadQuestionBank() {
    const filters = {
        search: document.getElementById('questionSearch').value,
        category: document.getElementById('questionCategory').value,
        type: document.getElementById('questionType').value,
        difficulty: document.getElementById('questionDifficulty').value
    };
    
    try {
        const params = new URLSearchParams(filters);
        const response = await fetch(`/api/quiz/questions.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            renderQuestionBank(data.questions);
        } else {
            showToast('Erreur lors du chargement des questions', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors du chargement des questions', 'error');
    }
}

// Afficher la banque de questions
function renderQuestionBank(questions) {
    const list = document.getElementById('questionBankList');
    
    if (questions.length === 0) {
        list.innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-question-circle text-4xl mb-2"></i>
                <p>Aucune question trouvée</p>
            </div>
        `;
        return;
    }
    
    list.innerHTML = questions.map(question => {
        const isSelected = selectedExamQuestions.some(q => q.id === question.id) || 
                          tempSelectedQuestions.some(q => q.id === question.id);
        
        return `
            <div class="p-4 hover:bg-gray-50">
                <label class="flex items-start cursor-pointer">
                    <input type="checkbox" value="${question.id}" 
                           ${isSelected ? 'checked' : ''}
                           onchange="toggleQuestionSelection(${JSON.stringify(question).replace(/"/g, '&quot;')})"
                           class="mt-1 mr-3 rounded">
                    <div class="flex-1">
                        <div class="font-medium text-gray-900">
                            ${escapeHtml(question.question_text)}
                        </div>
                        <div class="mt-1 flex items-center space-x-4 text-sm text-gray-500">
                            <span class="flex items-center">
                                <i class="fas fa-tag mr-1"></i>
                                ${question.type}
                            </span>
                            <span class="flex items-center">
                                <i class="fas fa-layer-group mr-1"></i>
                                ${question.category || 'Non catégorisé'}
                            </span>
                            <span class="flex items-center">
                                <i class="fas fa-tachometer-alt mr-1"></i>
                                ${question.difficulty || 'Moyen'}
                            </span>
                            <span class="flex items-center">
                                <i class="fas fa-coins mr-1"></i>
                                ${question.points} pts
                            </span>
                        </div>
                    </div>
                </label>
            </div>
        `;
    }).join('');
    
    updateSelectedQuestionsCount();
}

// Basculer la sélection d'une question
function toggleQuestionSelection(question) {
    const index = tempSelectedQuestions.findIndex(q => q.id === question.id);
    
    if (index === -1) {
        tempSelectedQuestions.push(question);
    } else {
        tempSelectedQuestions.splice(index, 1);
    }
    
    updateSelectedQuestionsCount();
}

// Sélectionner toutes les questions
function selectAllQuestions() {
    const checkboxes = document.querySelectorAll('#questionBankList input[type="checkbox"]');
    checkboxes.forEach(cb => {
        cb.checked = true;
        // Récupérer les données de la question depuis le checkbox
        const questionDiv = cb.closest('label');
        if (questionDiv) {
            // Simuler le changement pour ajouter à tempSelectedQuestions
            cb.dispatchEvent(new Event('change'));
        }
    });
}

// Désélectionner toutes les questions
function deselectAllQuestions() {
    const checkboxes = document.querySelectorAll('#questionBankList input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = false);
    tempSelectedQuestions = [];
    updateSelectedQuestionsCount();
}

// Mettre à jour le compteur de questions sélectionnées
function updateSelectedQuestionsCount() {
    const count = tempSelectedQuestions.length;
    document.getElementById('selectedQuestionsCount').textContent = count;
}

// Ajouter les questions sélectionnées à l'examen
function addSelectedQuestionsToExam() {
    // Ajouter les nouvelles questions en évitant les doublons
    tempSelectedQuestions.forEach(question => {
        if (!selectedExamQuestions.some(q => q.id === question.id)) {
            selectedExamQuestions.push(question);
        }
    });
    
    updateSelectedQuestionsDisplay();
    closeQuestionBank();
    showToast(`${tempSelectedQuestions.length} questions ajoutées`, 'success');
}

// Mettre à jour l'affichage des questions sélectionnées
function updateSelectedQuestionsDisplay() {
    const container = document.getElementById('selectedQuestions');
    const count = selectedExamQuestions.length;
    const totalPoints = selectedExamQuestions.reduce((sum, q) => sum + (q.points || 1), 0);
    
    document.getElementById('questionCount').textContent = count;
    document.getElementById('totalPoints').textContent = totalPoints;
    
    if (count === 0) {
        container.innerHTML = `
            <div class="text-center text-gray-500 py-4">
                <i class="fas fa-inbox text-3xl mb-2"></i>
                <p>Aucune question sélectionnée</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = selectedExamQuestions.map((question, index) => `
        <div class="flex items-center justify-between p-3 bg-white border rounded hover:bg-gray-50">
            <div class="flex items-start">
                <span class="mr-3 text-gray-500">${index + 1}.</span>
                <div>
                    <div class="text-sm font-medium text-gray-900">
                        ${escapeHtml(question.question_text.substring(0, 100))}${question.question_text.length > 100 ? '...' : ''}
                    </div>
                    <div class="mt-1 flex items-center space-x-3 text-xs text-gray-500">
                        <span>${question.type}</span>
                        <span>${question.difficulty || 'Moyen'}</span>
                        <span>${question.points} pts</span>
                    </div>
                </div>
            </div>
            <button onclick="removeQuestionFromExam(${question.id})" 
                    class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `).join('');
}

// Retirer une question de l'examen
function removeQuestionFromExam(questionId) {
    selectedExamQuestions = selectedExamQuestions.filter(q => q.id !== questionId);
    updateSelectedQuestionsDisplay();
}

// Configuration de la sélection aléatoire
function setupRandomSelection() {
    document.getElementById('randomSelectionModal').classList.remove('hidden');
}

// Fermer la sélection aléatoire
function closeRandomSelection() {
    document.getElementById('randomSelectionModal').classList.add('hidden');
}

// Appliquer la sélection aléatoire
async function applyRandomSelection() {
    const count = document.getElementById('randomCount').value;
    const category = document.getElementById('randomCategory').value;
    const difficulty = document.getElementById('randomDifficulty').value;
    
    try {
        const params = new URLSearchParams({
            random: count,
            category: category,
            difficulty: difficulty
        });
        
        const response = await fetch(`/api/quiz/questions.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            selectedExamQuestions = data.questions;
            updateSelectedQuestionsDisplay();
            closeRandomSelection();
            showToast(`${data.questions.length} questions sélectionnées aléatoirement`, 'success');
        } else {
            showToast('Erreur lors de la sélection aléatoire', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la sélection aléatoire', 'error');
    }
}
// Charger les catégories
async function loadCategories() {
    try {
        const response = await fetch('/api/quiz/categories.php');
        const data = await response.json();
        
        if (data.success) {
            const selects = ['questionCategory', 'randomCategory'];
            
            selects.forEach(selectId => {
                const select = document.getElementById(selectId);
                if (select) {
                    const currentValue = select.value;
                    select.innerHTML = '<option value="">Toutes les catégories</option>';
                    
                    data.categories.forEach(category => {
                        select.innerHTML += `<option value="${category}">${escapeHtml(category)}</option>`;
                    });
                    
                    select.value = currentValue;
                }
            });
        }
    } catch (error) {
        console.error('Erreur lors du chargement des catégories:', error);
    }
}

// Voir un examen
function viewExam(examId) {
    window.location.href = `/instructor/exam-preview.php?id=${examId}`;
}

// Modifier un examen
function editExam(examId) {
    openExamModal(examId);
}

// Dupliquer un examen
async function duplicateExam(examId) {
    if (!confirm('Voulez-vous dupliquer cet examen ?')) {
        return;
    }
    
    try {
        const response = await fetch('/api/quiz/duplicate-exam.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ exam_id: examId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Examen dupliqué avec succès', 'success');
            loadExams();
        } else {
            showToast(data.message || 'Erreur lors de la duplication', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la duplication', 'error');
    }
}

// Supprimer un examen
async function deleteExam(examId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cet examen ?')) {
        return;
    }
    
    try {
        const response = await fetch('/api/quiz/delete-exam.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ exam_id: examId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Examen supprimé', 'success');
            loadExams();
        } else {
            showToast(data.message || 'Erreur lors de la suppression', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la suppression', 'error');
    }
}

// Actions groupées
async function bulkAction(action) {
    const selectedIds = [];
    document.querySelectorAll('#examsList input[type="checkbox"]:checked').forEach(cb => {
        selectedIds.push(cb.value);
    });
    
    if (selectedIds.length === 0) {
        showToast('Veuillez sélectionner au moins un examen', 'warning');
        return;
    }
    
    let confirmMessage = '';
    switch(action) {
        case 'delete':
            confirmMessage = `Voulez-vous supprimer ${selectedIds.length} examen(s) ?`;
            break;
        case 'activate':
            confirmMessage = `Voulez-vous activer ${selectedIds.length} examen(s) ?`;
            break;
        case 'deactivate':
            confirmMessage = `Voulez-vous désactiver ${selectedIds.length} examen(s) ?`;
            break;
        case 'export':
            exportExams(selectedIds);
            return;
    }
    
    if (!confirm(confirmMessage)) {
        return;
    }
    
    try {
        const response = await fetch('/api/quiz/bulk-exam-action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                exam_ids: selectedIds
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message || 'Action effectuée', 'success');
            loadExams();
            document.getElementById('selectAll').checked = false;
        } else {
            showToast(data.message || 'Erreur lors de l\'action', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de l\'action', 'error');
    }
}

// Exporter les examens
async function exportExams(examIds) {
    try {
        const params = new URLSearchParams({
            exam_ids: examIds.join(','),
            format: 'json'
        });
        
        window.location.href = `/api/quiz/export-exams.php?${params}`;
        showToast('Export en cours...', 'info');
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de l\'export', 'error');
    }
}

// Event listeners pour les filtres de la banque de questions
document.getElementById('questionSearch')?.addEventListener('input', debounce(loadQuestionBank, 500));
document.getElementById('questionCategory')?.addEventListener('change', loadQuestionBank);
document.getElementById('questionType')?.addEventListener('change', loadQuestionBank);
document.getElementById('questionDifficulty')?.addEventListener('change', loadQuestionBank);

// Fonction toast pour les notifications
function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-3 text-white rounded-lg shadow-lg ${colors[type]} z-50 animate-slideIn`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('animate-slideOut');
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

// Animation CSS pour les toasts
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .animate-slideIn {
        animation: slideIn 0.3s ease-out;
    }
    
    .animate-slideOut {
        animation: slideOut 0.3s ease-in;
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>
