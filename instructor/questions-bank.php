<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Vérifier que l'utilisateur est connecté et est instructeur ou admin
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] !== 'INSTRUCTEUR' && $_SESSION['user']['role'] !== 'ADMIN')) {
    header('Location: /I-Tatitra/login.php');
    exit();
}

$page_title = "Banque de Questions - Import/Export";
$pdo = Database::getInstance()->getConnection();
$user_id = $_SESSION['user']['id'];

// Récupérer les examens de l'instructeur
if ($_SESSION['user']['role'] === 'ADMIN') {
    $stmt = $pdo->prepare("SELECT id, titre FROM examens ORDER BY titre");
} else {
    $stmt = $pdo->prepare("
        SELECT DISTINCT e.id, e.titre 
        FROM examens e
        JOIN formations f ON e.formation_id = f.id
        WHERE f.instructeur_id = ?
        ORDER BY e.titre
    ");
    $stmt->execute([$user_id]);
}
$examens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les catégories
$stmt = $pdo->query("SELECT DISTINCT categorie FROM questions WHERE categorie IS NOT NULL ORDER BY categorie");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Statistiques
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT q.id) as total_questions,
        COUNT(DISTINCT e.id) as total_examens
    FROM questions q
    LEFT JOIN examens e ON q.examen_id = e.id
    LEFT JOIN formations f ON e.formation_id = f.id
    WHERE f.instructeur_id = ? OR ? = 'ADMIN'
");
$stmt->execute([$user_id, $_SESSION['user']['role']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - I-Tatitra</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .drop-zone {
            border: 2px dashed #cbd5e0;
            transition: all 0.3s ease;
        }
        .drop-zone.drag-over {
            border-color: #3b82f6;
            background-color: #eff6ff;
        }
        .tab-active {
            border-bottom: 3px solid #3b82f6;
            color: #3b82f6;
        }
        .loader {
            border-top-color: #3b82f6;
            animation: spinner 1.5s linear infinite;
        }
        @keyframes spinner {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- En-tête avec statistiques -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <div class="flex flex-wrap justify-between items-center mb-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-database mr-3 text-blue-600"></i>
                        Banque de Questions
                    </h1>
                    <p class="text-gray-600 mt-2">Gérez et organisez vos questions d'examens</p>
                </div>
                <div class="flex gap-4 mt-4 sm:mt-0">
                    <div class="text-center">
                        <p class="text-3xl font-bold text-blue-600"><?php echo $stats['total_questions']; ?></p>
                        <p class="text-sm text-gray-600">Questions</p>
                    </div>
                    <div class="text-center">
                        <p class="text-3xl font-bold text-green-600"><?php echo $stats['total_examens']; ?></p>
                        <p class="text-sm text-gray-600">Examens</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs de navigation -->
        <div class="bg-white rounded-lg shadow-sm mb-6">
            <div class="border-b border-gray-200">
                <nav class="flex -mb-px">
                    <button onclick="switchTab('questions')" id="questions-tab" class="tab-active px-6 py-3 text-sm font-medium text-gray-700 hover:text-blue-600 focus:outline-none transition-colors">
                        <i class="fas fa-list mr-2"></i>Liste des Questions
                    </button>
                    <button onclick="switchTab('import')" id="import-tab" class="px-6 py-3 text-sm font-medium text-gray-700 hover:text-blue-600 focus:outline-none transition-colors">
                        <i class="fas fa-upload mr-2"></i>Import
                    </button>
                    <button onclick="switchTab('export')" id="export-tab" class="px-6 py-3 text-sm font-medium text-gray-700 hover:text-blue-600 focus:outline-none transition-colors">
                        <i class="fas fa-download mr-2"></i>Export
                    </button>
                    <button onclick="switchTab('templates')" id="templates-tab" class="px-6 py-3 text-sm font-medium text-gray-700 hover:text-blue-600 focus:outline-none transition-colors">
                        <i class="fas fa-file-code mr-2"></i>Templates
                    </button>
                </nav>
            </div>
            <!-- Tab: Liste des Questions -->
            <div id="questions-content" class="p-6">
                <!-- Filtres -->
                <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Rechercher</label>
                        <input type="text" id="search-input" placeholder="Titre, contenu..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Examen</label>
                        <select id="filter-exam" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les examens</option>
                            <?php foreach ($examens as $exam): ?>
                                <option value="<?php echo $exam['id']; ?>"><?php echo htmlspecialchars($exam['titre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                        <select id="filter-type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les types</option>
                            <option value="qcm">QCM</option>
                            <option value="vrai_faux">Vrai/Faux</option>
                            <option value="reponse_courte">Réponse courte</option>
                            <option value="essay">Essay</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Difficulté</label>
                        <select id="filter-difficulty" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes</option>
                            <option value="facile">Facile</option>
                            <option value="moyen">Moyen</option>
                            <option value="difficile">Difficile</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                </div>

                <!-- Actions de masse -->
                <div class="mb-4 flex justify-between items-center">
                    <div class="flex gap-2">
                        <button onclick="selectAll()" class="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm">
                            <i class="fas fa-check-square mr-1"></i>Tout sélectionner
                        </button>
                        <button onclick="deleteSelected()" class="px-3 py-1 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-sm">
                            <i class="fas fa-trash mr-1"></i>Supprimer
                        </button>
                        <button onclick="duplicateSelected()" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 text-sm">
                            <i class="fas fa-copy mr-1"></i>Dupliquer
                        </button>
                    </div>
                    <button onclick="showAddQuestionModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Nouvelle Question
                    </button>
                </div>

                <!-- Liste des questions -->
                <div id="questions-list" class="space-y-2">
                    <div class="text-center py-8">
                        <div class="loader border-4 border-gray-200 rounded-full w-12 h-12 mx-auto"></div>
                        <p class="text-gray-600 mt-4">Chargement des questions...</p>
                    </div>
                </div>

                <!-- Pagination -->
                <div id="pagination" class="mt-6 flex justify-center"></div>
            </div>

            <!-- Tab: Import -->
            <div id="import-content" class="p-6 hidden">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Zone de dépôt -->
                    <div>
                        <h3 class="text-lg font-semibold mb-4">Importer des questions</h3>
                        
                        <div id="drop-zone" class="drop-zone rounded-lg p-8 text-center cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-5xl text-gray-400 mb-4"></i>
                            <p class="text-gray-700 font-medium mb-2">Glissez-déposez votre fichier ici</p>
                            <p class="text-sm text-gray-500 mb-4">ou</p>
                            <button onclick="document.getElementById('file-input').click()" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-folder-open mr-2"></i>Choisir un fichier
                            </button>
                            <input type="file" id="file-input" class="hidden" accept=".csv,.json,.xml,.xlsx">
                            <p class="text-xs text-gray-500 mt-4">Formats supportés: CSV, JSON, XML, Excel (max 5MB)</p>
                        </div>

                        <!-- Options d'import -->
                        <div class="mt-6 space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Examen cible
                                </label>
                                <select id="target-exam" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- Sélectionner un examen --</option>
                                    <?php foreach ($examens as $exam): ?>
                                        <option value="<?php echo $exam['id']; ?>">
                                            <?php echo htmlspecialchars($exam['titre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="space-y-2">
                                <label class="flex items-center">
                                    <input type="checkbox" id="skip-duplicates" class="mr-2 rounded text-blue-600" checked>
                                    <span class="text-sm text-gray-700">Ignorer les questions en double</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" id="validate-before-import" class="mr-2 rounded text-blue-600" checked>
                                    <span class="text-sm text-gray-700">Valider avant import</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" id="auto-categorize" class="mr-2 rounded text-blue-600">
                                    <span class="text-sm text-gray-700">Catégorisation automatique</span>
                                </label>
                            </div>
                        </div>

                        <!-- Statistiques du fichier -->
                        <div id="file-stats" class="mt-6 bg-gray-50 rounded-lg p-4 hidden">
                            <h4 class="font-medium text-gray-700 mb-2">Statistiques du fichier</h4>
                            <div class="space-y-1 text-sm">
                                <p>Questions trouvées: <span id="stats-total" class="font-bold">0</span></p>
                                <p>Questions valides: <span id="stats-valid" class="font-bold text-green-600">0</span></p>
                                <p>Erreurs: <span id="stats-errors" class="font-bold text-red-600">0</span></p>
                                <p>Doublons: <span id="stats-duplicates" class="font-bold text-yellow-600">0</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Aperçu et validation -->
                    <div>
                        <h3 class="text-lg font-semibold mb-4">Aperçu et validation</h3>
                        
                        <div id="preview-container" class="border border-gray-200 rounded-lg p-4 min-h-[400px] max-h-[600px] overflow-y-auto bg-gray-50">
                            <div class="text-center text-gray-500 py-16">
                                <i class="fas fa-eye text-4xl mb-3"></i>
                                <p>Aucun fichier sélectionné</p>
                                <p class="text-sm mt-2">L'aperçu des questions apparaîtra ici</p>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="mt-4 flex gap-3">
                            <button id="validate-btn" onclick="validateQuestions()" class="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors" disabled>
                                <i class="fas fa-check-circle mr-2"></i>Valider
                            </button>
                            <button id="import-btn" onclick="importQuestions()" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors" disabled>
                                <i class="fas fa-upload mr-2"></i>Importer
                            </button>
                            <button id="clear-btn" onclick="clearImport()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors" disabled>
                                <i class="fas fa-times mr-2"></i>Annuler
                            </button>
                        </div>

                        <!-- Progression -->
                        <div id="import-progress" class="mt-4 hidden">
                            <div class="flex justify-between text-sm text-gray-600 mb-1">
                                <span>Import en cours...</span>
                                <span id="progress-percent">0%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div id="progress-bar" class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Tab: Export -->
            <div id="export-content" class="p-6 hidden">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Filtres d'export -->
                    <div>
                        <h3 class="text-lg font-semibold mb-4">Filtres d'export</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Examen</label>
                                <select id="export-exam" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Tous les examens</option>
                                    <?php foreach ($examens as $exam): ?>
                                        <option value="<?php echo $exam['id']; ?>">
                                            <?php echo htmlspecialchars($exam['titre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                                <select id="export-category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Toutes les catégories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category); ?>">
                                            <?php echo htmlspecialchars($category); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Type de question</label>
                                <select id="export-type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Tous les types</option>
                                    <option value="qcm">QCM</option>
                                    <option value="vrai_faux">Vrai/Faux</option>
                                    <option value="reponse_courte">Réponse courte</option>
                                    <option value="essay">Essay</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Difficulté</label>
                                <select id="export-difficulty" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Toutes les difficultés</option>
                                    <option value="facile">Facile</option>
                                    <option value="moyen">Moyen</option>
                                    <option value="difficile">Difficile</option>
                                    <option value="expert">Expert</option>
                                </select>
                            </div>

                            <!-- Options supplémentaires -->
                            <div class="space-y-2">
                                <label class="flex items-center">
                                    <input type="checkbox" id="include-answers" class="mr-2 rounded text-blue-600" checked>
                                    <span class="text-sm text-gray-700">Inclure les réponses correctes</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" id="include-explanations" class="mr-2 rounded text-blue-600" checked>
                                    <span class="text-sm text-gray-700">Inclure les explications</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" id="include-stats" class="mr-2 rounded text-blue-600">
                                    <span class="text-sm text-gray-700">Inclure les statistiques d'utilisation</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" id="include-media" class="mr-2 rounded text-blue-600">
                                    <span class="text-sm text-gray-700">Inclure les liens médias</span>
                                </label>
                            </div>
                        </div>

                        <!-- Nombre de questions -->
                        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <p class="text-sm text-blue-700">Questions correspondantes</p>
                            <p class="text-3xl font-bold text-blue-900" id="export-count">--</p>
                        </div>
                    </div>

                    <!-- Formats d'export -->
                    <div>
                        <h3 class="text-lg font-semibold mb-4">Format d'export</h3>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <button onclick="exportQuestions('csv')" class="border-2 border-gray-300 rounded-lg p-6 hover:border-blue-500 hover:bg-blue-50 transition-all">
                                <i class="fas fa-file-csv text-3xl text-green-600 mb-3"></i>
                                <p class="font-medium">CSV</p>
                                <p class="text-xs text-gray-500 mt-1">Compatible Excel</p>
                            </button>
                            
                            <button onclick="exportQuestions('json')" class="border-2 border-gray-300 rounded-lg p-6 hover:border-blue-500 hover:bg-blue-50 transition-all">
                                <i class="fas fa-file-code text-3xl text-blue-600 mb-3"></i>
                                <p class="font-medium">JSON</p>
                                <p class="text-xs text-gray-500 mt-1">Format structuré</p>
                            </button>
                            
                            <button onclick="exportQuestions('xml')" class="border-2 border-gray-300 rounded-lg p-6 hover:border-blue-500 hover:bg-blue-50 transition-all">
                                <i class="fas fa-file-alt text-3xl text-orange-600 mb-3"></i>
                                <p class="font-medium">XML</p>
                                <p class="text-xs text-gray-500 mt-1">Compatible Moodle</p>
                            </button>
                            
                            <button onclick="exportQuestions('xlsx')" class="border-2 border-gray-300 rounded-lg p-6 hover:border-blue-500 hover:bg-blue-50 transition-all">
                                <i class="fas fa-file-excel text-3xl text-green-700 mb-3"></i>
                                <p class="font-medium">Excel</p>
                                <p class="text-xs text-gray-500 mt-1">Avec formatage</p>
                            </button>
                        </div>

                        <!-- Historique des exports -->
                        <div class="mt-6">
                            <h4 class="font-medium text-gray-700 mb-3">Derniers exports</h4>
                            <div id="export-history" class="space-y-2">
                                <p class="text-sm text-gray-500 italic">Aucun export récent</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Templates -->
            <div id="templates-content" class="p-6 hidden">
                <h3 class="text-lg font-semibold mb-4">Templates de fichiers</h3>
                <p class="text-gray-600 mb-6">Téléchargez ces templates pour préparer vos questions dans le bon format avant l'import.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="/I-Tatitra/api/quiz/download-template.php?format=csv" 
                       class="group border-2 border-gray-200 rounded-lg p-6 hover:border-blue-500 hover:shadow-lg transition-all text-center">
                        <i class="fas fa-file-csv text-4xl text-green-600 mb-4 group-hover:scale-110 transition-transform"></i>
                        <p class="font-semibold mb-1">Template CSV</p>
                        <p class="text-xs text-gray-500">Format simple pour Excel</p>
                        <p class="text-xs text-blue-600 mt-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <i class="fas fa-download mr-1"></i>Télécharger
                        </p>
                    </a>
                    
                    <a href="/I-Tatitra/api/quiz/download-template.php?format=json" 
                       class="group border-2 border-gray-200 rounded-lg p-6 hover:border-blue-500 hover:shadow-lg transition-all text-center">
                        <i class="fas fa-file-code text-4xl text-blue-600 mb-4 group-hover:scale-110 transition-transform"></i>
                        <p class="font-semibold mb-1">Template JSON</p>
                        <p class="text-xs text-gray-500">Format structuré avancé</p>
                        <p class="text-xs text-blue-600 mt-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <i class="fas fa-download mr-1"></i>Télécharger
                        </p>
                    </a>
                    
                    <a href="/I-Tatitra/api/quiz/download-template.php?format=xml" 
                       class="group border-2 border-gray-200 rounded-lg p-6 hover:border-blue-500 hover:shadow-lg transition-all text-center">
                        <i class="fas fa-file-alt text-4xl text-orange-600 mb-4 group-hover:scale-110 transition-transform"></i>
                        <p class="font-semibold mb-1">Template XML</p>
                        <p class="text-xs text-gray-500">Compatible Moodle</p>
                        <p class="text-xs text-blue-600 mt-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <i class="fas fa-download mr-1"></i>Télécharger
                        </p>
                    </a>
                    
                    <a href="/I-Tatitra/api/quiz/download-template.php?format=xlsx" 
                       class="group border-2 border-gray-200 rounded-lg p-6 hover:border-blue-500 hover:shadow-lg transition-all text-center">
                        <i class="fas fa-file-excel text-4xl text-green-700 mb-4 group-hover:scale-110 transition-transform"></i>
                        <p class="font-semibold mb-1">Template Excel</p>
                        <p class="text-xs text-gray-500">Multi-feuilles avec exemples</p>
                        <p class="text-xs text-blue-600 mt-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <i class="fas fa-download mr-1"></i>Télécharger
                        </p>
                    </a>
                </div>

                <!-- Instructions détaillées -->
                <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-blue-50 rounded-lg p-6">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-info-circle mr-2"></i>Format des colonnes
                        </h4>
                        <ul class="space-y-2 text-sm text-blue-800">
                            <li><strong>question*</strong> : Le texte de la question (obligatoire)</li>
                            <li><strong>type*</strong> : qcm, vrai_faux, reponse_courte, essay</li>
                            <li><strong>difficulty*</strong> : facile, moyen, difficile, expert</li>
                            <li><strong>points</strong> : Nombre de points (défaut: 1)</li>
                            <li><strong>category</strong> : Catégorie de la question</li>
                            <li><strong>options</strong> : Pour QCM, séparer par | (pipe)</li>
                            <li><strong>correct_answer*</strong> : Index (QCM) ou texte de la réponse</li>
                            <li><strong>explanation</strong> : Explication de la réponse</li>
                            <li><strong>media_url</strong> : URL d'une image ou vidéo</li>
                        </ul>
                    </div>

                    <div class="bg-green-50 rounded-lg p-6">
                        <h4 class="font-semibold text-green-900 mb-3">
                            <i class="fas fa-lightbulb mr-2"></i>Conseils d'utilisation
                        </h4>
                        <ul class="space-y-2 text-sm text-green-800">
                            <li><i class="fas fa-check mr-2"></i>Utilisez UTF-8 pour l'encodage</li>
                            <li><i class="fas fa-check mr-2"></i>Vérifiez l'orthographe avant l'import</li>
                            <li><i class="fas fa-check mr-2"></i>Limitez à 500 questions par import</li>
                            <li><i class="fas fa-check mr-2"></i>Pour QCM, marquez la bonne réponse avec *</li>
                            <li><i class="fas fa-check mr-2"></i>Testez avec quelques questions d'abord</li>
                            <li><i class="fas fa-check mr-2"></i>Sauvegardez vos questions régulièrement</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal Ajout/Édition Question -->
    <div id="question-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-lg max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b">
                <h3 class="text-xl font-semibold" id="modal-title">Nouvelle Question</h3>
            </div>
            
            <form id="question-form" class="p-6 space-y-4">
                <input type="hidden" id="question-id" name="id">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Question <span class="text-red-500">*</span></label>
                    <textarea name="question" id="question-text" rows="3" required 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Entrez le texte de la question..."></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type <span class="text-red-500">*</span></label>
                        <select name="type" id="question-type" required onchange="updateOptionsField()"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="qcm">QCM</option>
                            <option value="vrai_faux">Vrai/Faux</option>
                            <option value="reponse_courte">Réponse courte</option>
                            <option value="essay">Essay</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Difficulté <span class="text-red-500">*</span></label>
                        <select name="difficulty" id="question-difficulty" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="facile">Facile</option>
                            <option value="moyen">Moyen</option>
                            <option value="difficile">Difficile</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Points</label>
                        <input type="number" name="points" id="question-points" value="1" min="1" max="100"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                        <input type="text" name="category" id="question-category" list="categories-list"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                               placeholder="Ex: Mathématiques">
                        <datalist id="categories-list">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <!-- Options pour QCM -->
                <div id="options-container" class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Options de réponse</label>
                    <div id="options-list" class="space-y-2">
                        <div class="flex gap-2">
                            <input type="radio" name="correct_option" value="0" class="mt-2">
                            <input type="text" name="options[]" placeholder="Option 1" 
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <button type="button" onclick="removeOption(this)" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <button type="button" onclick="addOption()" class="text-blue-600 hover:text-blue-700 text-sm">
                        <i class="fas fa-plus mr-1"></i>Ajouter une option
                    </button>
                </div>

                <!-- Réponse pour autres types -->
                <div id="answer-container" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte <span class="text-red-500">*</span></label>
                    <textarea name="correct_answer" id="correct-answer" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Entrez la réponse correcte..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Explication (optionnel)</label>
                    <textarea name="explanation" id="question-explanation" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Explication de la réponse correcte..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Média (optionnel)</label>
                    <input type="url" name="media_url" id="question-media"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="URL d'une image ou vidéo">
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t">
                    <button type="button" onclick="closeQuestionModal()" 
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
    // Variables globales
    let currentPage = 1;
    let questionsData = [];
    let selectedQuestions = new Set();
    let importedQuestions = [];

    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        loadQuestions();
        updateExportCount();
        setupDragDrop();
        setupFileInput();
        setupTabs();
    });

    // Gestion des tabs
    function setupTabs() {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const tabId = this.dataset.tab;
                switchTab(tabId);
            });
        });
    }

    function switchTab(tabId) {
        // Masquer tous les contenus
        document.querySelectorAll('[id$="-content"]').forEach(content => {
            content.classList.add('hidden');
        });
        
        // Désactiver tous les boutons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-blue-600', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-600');
        });
        
        // Afficher le contenu sélectionné
        document.getElementById(tabId + '-content').classList.remove('hidden');
        
        // Activer le bouton sélectionné
        document.querySelector(`[data-tab="${tabId}"]`).classList.remove('border-transparent', 'text-gray-600');
        document.querySelector(`[data-tab="${tabId}"]`).classList.add('border-blue-600', 'text-blue-600');
    }

    // Chargement des questions
    function loadQuestions(page = 1) {
        currentPage = page;
        const search = document.getElementById('search-input')?.value || '';
        const exam = document.getElementById('filter-exam')?.value || '';
        const type = document.getElementById('filter-type')?.value || '';
        const difficulty = document.getElementById('filter-difficulty')?.value || '';

        fetch(`/I-Tatitra/api/quiz/questions.php?page=${page}&search=${search}&exam=${exam}&type=${type}&difficulty=${difficulty}`)
            .then(response => response.json())
            .then(data => {
                questionsData = data.questions || [];
                renderQuestions();
                renderPagination(data.total || 0, data.per_page || 20);
            })
            .catch(error => {
                console.error('Erreur:', error);
                document.getElementById('questions-list').innerHTML = 
                    '<div class="text-center py-8 text-red-600">Erreur lors du chargement des questions</div>';
            });
    }

    // Affichage des questions
    function renderQuestions() {
        const container = document.getElementById('questions-list');
        
        if (questionsData.length === 0) {
            container.innerHTML = '<div class="text-center py-8 text-gray-500">Aucune question trouvée</div>';
            return;
        }

        container.innerHTML = questionsData.map(q => `
            <div class="bg-white border rounded-lg p-4 hover:shadow-md transition-shadow">
                <div class="flex items-start gap-3">
                    <input type="checkbox" class="mt-1" value="${q.id}" 
                           onchange="toggleSelection(${q.id})"
                           ${selectedQuestions.has(q.id) ? 'checked' : ''}>
                    
                    <div class="flex-1">
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="font-medium text-gray-900">${escapeHtml(q.question)}</h4>
                            <div class="flex gap-2">
                                <button onclick="editQuestion(${q.id})" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="deleteQuestion(${q.id})" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="flex gap-4 text-sm text-gray-600">
                            <span class="bg-gray-100 px-2 py-1 rounded">${q.type}</span>
                            <span class="bg-${getDifficultyColor(q.difficulty)}-100 text-${getDifficultyColor(q.difficulty)}-700 px-2 py-1 rounded">
                                ${q.difficulty}
                            </span>
                            <span><i class="fas fa-star text-yellow-500"></i> ${q.points} pts</span>
                            ${q.category ? `<span><i class="fas fa-tag"></i> ${q.category}</span>` : ''}
                        </div>
                        
                        ${q.correct_answer ? `
                            <div class="mt-2 text-sm text-green-700 bg-green-50 p-2 rounded">
                                <strong>Réponse:</strong> ${escapeHtml(q.correct_answer)}
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Pagination
    function renderPagination(total, perPage) {
        const totalPages = Math.ceil(total / perPage);
        const container = document.getElementById('pagination');
        
        if (totalPages <= 1) {
            container.innerHTML = '';
            return;
        }

        let html = '<div class="flex gap-2">';
        
        // Bouton précédent
        if (currentPage > 1) {
            html += `<button onclick="loadQuestions(${currentPage - 1})" class="px-3 py-1 border rounded hover:bg-gray-100">
                        <i class="fas fa-chevron-left"></i>
                     </button>`;
        }
        
        // Numéros de page
        for (let i = 1; i <= totalPages; i++) {
            if (i === currentPage) {
                html += `<span class="px-3 py-1 bg-blue-600 text-white rounded">${i}</span>`;
            } else {
                html += `<button onclick="loadQuestions(${i})" class="px-3 py-1 border rounded hover:bg-gray-100">${i}</button>`;
            }
        }
        
        // Bouton suivant
        if (currentPage < totalPages) {
            html += `<button onclick="loadQuestions(${currentPage + 1})" class="px-3 py-1 border rounded hover:bg-gray-100">
                        <i class="fas fa-chevron-right"></i>
                     </button>`;
        }
        
        html += '</div>';
        container.innerHTML = html;
    }

    // Gestion de la sélection
    function toggleSelection(id) {
        if (selectedQuestions.has(id)) {
            selectedQuestions.delete(id);
        } else {
            selectedQuestions.add(id);
        }
    }

    function selectAll() {
        questionsData.forEach(q => selectedQuestions.add(q.id));
        renderQuestions();
    }

    function deleteSelected() {
        if (selectedQuestions.size === 0) {
            alert('Veuillez sélectionner des questions à supprimer');
            return;
        }

        if (confirm(`Supprimer ${selectedQuestions.size} question(s) ?`)) {
            fetch('/I-Tatitra/api/quiz/delete-questions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ids: Array.from(selectedQuestions)})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    selectedQuestions.clear();
                    loadQuestions(currentPage);
                } else {
                    alert('Erreur lors de la suppression');
                }
            });
        }
    }

    // Modal de question
    function showAddQuestionModal() {
        document.getElementById('modal-title').textContent = 'Nouvelle Question';
        document.getElementById('question-form').reset();
        document.getElementById('question-id').value = '';
        document.getElementById('question-modal').classList.remove('hidden');
        updateOptionsField();
    }

    function closeQuestionModal() {
        document.getElementById('question-modal').classList.add('hidden');
    }

    function updateOptionsField() {
        const type = document.getElementById('question-type').value;
        const optionsContainer = document.getElementById('options-container');
        const answerContainer = document.getElementById('answer-container');
        
        if (type === 'qcm') {
            optionsContainer.classList.remove('hidden');
            answerContainer.classList.add('hidden');
        } else {
            optionsContainer.classList.add('hidden');
            answerContainer.classList.remove('hidden');
        }
    }

    function addOption() {
        const optionsList = document.getElementById('options-list');
        const index = optionsList.children.length;
        const optionDiv = document.createElement('div');
        optionDiv.className = 'flex gap-2';
        optionDiv.innerHTML = `
            <input type="radio" name="correct_option" value="${index}" class="mt-2">
            <input type="text" name="options[]" placeholder="Option ${index + 1}" 
                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <button type="button" onclick="removeOption(this)" class="text-red-500 hover:text-red-700">
                <i class="fas fa-times"></i>
            </button>
        `;
        optionsList.appendChild(optionDiv);
    }

    function removeOption(button) {
        button.parentElement.remove();
    }

    // Soumission du formulaire de question
    document.getElementById('question-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        
        // Gérer les options pour QCM
        if (data.type === 'qcm') {
            const options = formData.getAll('options[]');
            const correctIndex = data.correct_option;
            data.options = options;
            data.correct_answer = options[correctIndex];
        }
        
        fetch('/I-Tatitra/api/quiz/save-question.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                closeQuestionModal();
                loadQuestions(currentPage);
            } else {
                alert('Erreur lors de l\'enregistrement');
            }
        });
    });

    // Utilitaires
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function getDifficultyColor(difficulty) {
        const colors = {
            'facile': 'green',
            'moyen': 'yellow',
            'difficile': 'orange',
            'expert': 'red'
        };
        return colors[difficulty] || 'gray';
    }
    </script>
</body>
</html>
    <!-- Suite du JavaScript pour Import/Export -->
    <script>
    // Setup Drag & Drop
    function setupDragDrop() {
        const dropZone = document.getElementById('drop-zone');
        if (!dropZone) return;

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-blue-500', 'bg-blue-50');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-blue-500', 'bg-blue-50');
            
            const file = e.dataTransfer.files[0];
            if (file) handleFileUpload(file);
        });
    }

    // Setup File Input
    function setupFileInput() {
        const fileInput = document.getElementById('file-input');
        if (!fileInput) return;

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) handleFileUpload(file);
        });
    }

    // Handle File Upload
    function handleFileUpload(file) {
        if (file.size > 5 * 1024 * 1024) {
            alert('Le fichier est trop volumineux (max 5MB)');
            return;
        }

        const extension = file.name.split('.').pop().toLowerCase();
        if (!['csv', 'json', 'xml', 'xlsx'].includes(extension)) {
            alert('Format de fichier non supporté');
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            parseFile(e.target.result, extension);
        };
        reader.readAsText(file);
    }

    // Parse File
    function parseFile(content, format) {
        try {
            let questions = [];
            
            switch(format) {
                case 'csv':
                    questions = parseCSV(content);
                    break;
                case 'json':
                    questions = JSON.parse(content);
                    break;
                case 'xml':
                    questions = parseXML(content);
                    break;
                case 'xlsx':
                    alert('Le format Excel nécessite un parsing côté serveur');
                    return;
            }
            
            importedQuestions = questions;
            showFileStats(questions);
            showPreview(questions);
            
            document.getElementById('validate-btn').disabled = false;
            document.getElementById('clear-btn').disabled = false;
            
        } catch (error) {
            console.error('Erreur de parsing:', error);
            alert('Erreur lors de la lecture du fichier');
        }
    }

    // Parse CSV
    function parseCSV(text) {
        const lines = text.split('\n');
        const headers = lines[0].split(',').map(h => h.trim());
        const questions = [];

        for (let i = 1; i < lines.length; i++) {
            if (!lines[i].trim()) continue;
            
            const values = parseCSVLine(lines[i]);
            const question = {};
            
            headers.forEach((header, index) => {
                question[header] = values[index] || '';
            });
            
            // Parse options if present
            if (question.options) {
                question.options = question.options.split('|').map(o => o.trim());
            }
            
            questions.push(question);
        }
        
        return questions;
    }

    // Parse CSV Line (handles quotes)
    function parseCSVLine(line) {
        const result = [];
        let current = '';
        let inQuotes = false;
        
        for (let i = 0; i < line.length; i++) {
            const char = line[i];
            
            if (char === '"') {
                inQuotes = !inQuotes;
            } else if (char === ',' && !inQuotes) {
                result.push(current.trim());
                current = '';
            } else {
                current += char;
            }
        }
        
        result.push(current.trim());
        return result;
    }

    // Parse XML
    function parseXML(text) {
        const parser = new DOMParser();
        const doc = parser.parseFromString(text, 'text/xml');
        const questions = [];
        
        const questionNodes = doc.getElementsByTagName('question');
        for (let node of questionNodes) {
            const question = {};
            
            // Extract text content from child nodes
            for (let child of node.children) {
                const tagName = child.tagName.toLowerCase();
                if (tagName === 'options') {
                    question.options = [];
                    for (let option of child.children) {
                        question.options.push(option.textContent);
                    }
                } else {
                    question[tagName] = child.textContent;
                }
            }
            
            questions.push(question);
        }
        
        return questions;
    }

    // Show File Statistics
    function showFileStats(questions) {
        const stats = document.getElementById('file-stats');
        stats.classList.remove('hidden');
        
        let valid = 0;
        let errors = 0;
        let duplicates = 0;
        
        questions.forEach(q => {
            if (validateQuestion(q)) {
                valid++;
            } else {
                errors++;
            }
        });
        
        document.getElementById('stats-total').textContent = questions.length;
        document.getElementById('stats-valid').textContent = valid;
        document.getElementById('stats-errors').textContent = errors;
        document.getElementById('stats-duplicates').textContent = duplicates;
    }

    // Validate Question
    function validateQuestion(q) {
        if (!q.question || !q.type || !q.difficulty) return false;
        
        if (q.type === 'qcm' && (!q.options || q.options.length < 2)) return false;
        
        if (!q.correct_answer && q.type !== 'essay') return false;
        
        return true;
    }

    // Show Preview
    function showPreview(questions) {
        const container = document.getElementById('preview-container');
        
        if (questions.length === 0) {
            container.innerHTML = '<div class="text-center text-gray-500 py-16">Aucune question à afficher</div>';
            return;
        }

        let html = '<div class="space-y-3">';
        
        questions.forEach((q, index) => {
            const isValid = validateQuestion(q);
            
            html += `
                <div class="border-l-4 ${isValid ? 'border-green-500' : 'border-red-500'} bg-white p-3 rounded-r">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <p class="font-medium mb-1">
                                ${index + 1}. ${escapeHtml(q.question || 'Question manquante')}
                            </p>
                            <div class="text-sm text-gray-600">
                                Type: ${q.type || 'Non défini'} | 
                                Difficulté: ${q.difficulty || 'Non définie'} | 
                                Points: ${q.points || '1'}
                            </div>
                            ${q.options ? `
                                <div class="mt-2 text-sm">
                                    Options: ${q.options.map(o => escapeHtml(o)).join(', ')}
                                </div>
                            ` : ''}
                            ${!isValid ? '<p class="text-red-600 text-sm mt-1">⚠ Question invalide</p>' : ''}
                        </div>
                        <div>
                            ${isValid ? 
                                '<i class="fas fa-check-circle text-green-500"></i>' : 
                                '<i class="fas fa-exclamation-triangle text-red-500"></i>'}
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        container.innerHTML = html;
    }

    // Validate Questions
    function validateQuestions() {
        const validQuestions = importedQuestions.filter(q => validateQuestion(q));
        
        if (validQuestions.length === 0) {
            alert('Aucune question valide à importer');
            return;
        }
        
        alert(`${validQuestions.length} questions valides prêtes à être importées`);
        document.getElementById('import-btn').disabled = false;
    }

    // Import Questions
    function importQuestions() {
        const targetExam = document.getElementById('target-exam').value;
        
        if (!targetExam) {
            alert('Veuillez sélectionner un examen cible');
            return;
        }
        
        const validQuestions = importedQuestions.filter(q => validateQuestion(q));
        
        if (validQuestions.length === 0) {
            alert('Aucune question valide à importer');
            return;
        }
        
        // Show progress
        document.getElementById('import-progress').classList.remove('hidden');
        
        // Prepare data
        const data = {
            exam_id: targetExam,
            questions: validQuestions,
            skip_duplicates: document.getElementById('skip-duplicates').checked,
            auto_categorize: document.getElementById('auto-categorize').checked
        };
        
        // Simulate progress
        let progress = 0;
        const interval = setInterval(() => {
            progress += 10;
            document.getElementById('progress-bar').style.width = progress + '%';
            document.getElementById('progress-percent').textContent = progress + '%';
            
            if (progress >= 100) {
                clearInterval(interval);
            }
        }, 200);
        
        // Send to server
        fetch('/I-Tatitra/api/quiz/import-questions.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert(`${result.imported} questions importées avec succès!`);
                clearImport();
                loadQuestions(); // Refresh list
            } else {
                alert('Erreur: ' + result.message);
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors de l\'import');
        })
        .finally(() => {
            document.getElementById('import-progress').classList.add('hidden');
            clearInterval(interval);
        });
    }

    // Clear Import
    function clearImport() {
        importedQuestions = [];
        document.getElementById('file-input').value = '';
        document.getElementById('file-stats').classList.add('hidden');
        document.getElementById('preview-container').innerHTML = 
            '<div class="text-center text-gray-500 py-16"><i class="fas fa-eye text-4xl mb-3"></i><p>Aucun fichier sélectionné</p></div>';
        document.getElementById('validate-btn').disabled = true;
        document.getElementById('import-btn').disabled = true;
        document.getElementById('clear-btn').disabled = true;
        document.getElementById('import-progress').classList.add('hidden');
    }

    // Update Export Count
    function updateExportCount() {
        const exam = document.getElementById('export-exam')?.value || '';
        const category = document.getElementById('export-category')?.value || '';
        const type = document.getElementById('export-type')?.value || '';
        const difficulty = document.getElementById('export-difficulty')?.value || '';
        
        fetch(`/I-Tatitra/api/quiz/count-questions.php?exam=${exam}&category=${category}&type=${type}&difficulty=${difficulty}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('export-count').textContent = data.count || '--';
            })
            .catch(() => {
                document.getElementById('export-count').textContent = '--';
            });
    }

    // Export Questions
    function exportQuestions(format) {
        const exam = document.getElementById('export-exam')?.value || '';
        const category = document.getElementById('export-category')?.value || '';
        const type = document.getElementById('export-type')?.value || '';
        const difficulty = document.getElementById('export-difficulty')?.value || '';
        const includeAnswers = document.getElementById('include-answers')?.checked;
        const includeExplanations = document.getElementById('include-explanations')?.checked;
        const includeStats = document.getElementById('include-stats')?.checked;
        const includeMedia = document.getElementById('include-media')?.checked;
        
        const params = new URLSearchParams({
            format: format,
            exam_id: exam,
            category: category,
            type: type,
            difficulty: difficulty,
            include_answers: includeAnswers,
            include_explanations: includeExplanations,
            include_stats: includeStats,
            include_media: includeMedia
        });
        
        // Trigger download
        window.location.href = `/I-Tatitra/api/quiz/export-questions.php?${params}`;
        
        // Update export history
        updateExportHistory(format);
    }

    // Update Export History
    function updateExportHistory(format) {
        const historyContainer = document.getElementById('export-history');
        const now = new Date().toLocaleString('fr-FR');
        
        const historyItem = document.createElement('div');
        historyItem.className = 'flex justify-between items-center text-sm p-2 bg-gray-50 rounded';
        historyItem.innerHTML = `
            <span>${format.toUpperCase()} - ${now}</span>
            <i class="fas fa-check text-green-500"></i>
        `;
        
        // Remove "no recent export" message if present
        const emptyMessage = historyContainer.querySelector('.italic');
        if (emptyMessage) emptyMessage.remove();
        
        // Add new item at the beginning
        historyContainer.insertBefore(historyItem, historyContainer.firstChild);
        
        // Keep only last 5 items
        while (historyContainer.children.length > 5) {
            historyContainer.removeChild(historyContainer.lastChild);
        }
    }

    // Delete Question
    function deleteQuestion(id) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer cette question ?')) return;
        
        fetch('/I-Tatitra/api/quiz/delete-question.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadQuestions(currentPage);
            } else {
                alert('Erreur lors de la suppression');
            }
        });
    }

    // Edit Question
    function editQuestion(id) {
        const question = questionsData.find(q => q.id === id);
        if (!question) return;
        
        document.getElementById('modal-title').textContent = 'Modifier la question';
        document.getElementById('question-id').value = question.id;
        document.getElementById('question-text').value = question.question;
        document.getElementById('question-type').value = question.type;
        document.getElementById('question-difficulty').value = question.difficulty;
        document.getElementById('question-points').value = question.points || 1;
        document.getElementById('question-category').value = question.category || '';
        document.getElementById('question-explanation').value = question.explanation || '';
        document.getElementById('question-media').value = question.media_url || '';
        
        updateOptionsField();
        
        if (question.type === 'qcm' && question.options) {
            const optionsList = document.getElementById('options-list');
            optionsList.innerHTML = '';
            
            question.options.forEach((option, index) => {
                const optionDiv = document.createElement('div');
                optionDiv.className = 'flex gap-2';
                optionDiv.innerHTML = `
                    <input type="radio" name="correct_option" value="${index}" class="mt-2" 
                           ${option === question.correct_answer ? 'checked' : ''}>
                    <input type="text" name="options[]" value="${escapeHtml(option)}" 
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg">
                    <button type="button" onclick="removeOption(this)" class="text-red-500 hover:text-red-700">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                optionsList.appendChild(optionDiv);
            });
        } else {
            document.getElementById('correct-answer').value = question.correct_answer || '';
        }
        
        document.getElementById('question-modal').classList.remove('hidden');
    }

    // Duplicate Selected
    function duplicateSelected() {
        if (selectedQuestions.size === 0) {
            alert('Veuillez sélectionner des questions à dupliquer');
            return;
        }
        
        fetch('/I-Tatitra/api/quiz/duplicate-questions.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ids: Array.from(selectedQuestions)})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedQuestions.clear();
                loadQuestions(currentPage);
                alert(`${data.duplicated} question(s) dupliquée(s)`);
            } else {
                alert('Erreur lors de la duplication');
            }
        });
    }
    </script>
</body>
</html>
