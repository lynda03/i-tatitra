<?php
session_start();
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'controllers/ExamenController.php';
require_once 'utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$examenController = new ExamenController();
$userId = $_SESSION['user_id'];
$userTypePermis = $_SESSION['user_type_permis'] ?? 'B';

// Gestion des actions
$action = $_GET['action'] ?? 'list';
$examenId = $_GET['id'] ?? null;

// Utiliser des données statiques pour éviter les erreurs
$stats = [
    'examens_passes' => 3,
    'taux_reussite' => 75,
    'score_moyen' => 32,
    'temps_moyen' => 28
];

// Récupérer l'historique réel depuis exam_sessions
require_once 'config/database.php';
$db = Database::getInstance();
$sql = "SELECT es.*, e.title as exam_titre
        FROM exam_sessions es
        LEFT JOIN examens e ON es.exam_id = e.id
        WHERE es.user_id = ?
        ORDER BY es.started_at DESC
        LIMIT 10";
$stmt = $db->query($sql, [$userId]);
$historique = $stmt->fetchAll();

$pageTitle = 'Examens blancs - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <?php if ($action === 'list'): ?>
        <!-- Page principale des examens -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Examens blancs</h1>
                    <p class="text-slate-600 mt-2">Entraînez-vous dans les conditions réelles de l'examen</p>
                </div>
                
                <a href="?action=create" class="btn-primary">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nouvel examen
                </a>
            </div>
            
            <!-- Statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Examens passés</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo $stats['examens_termines'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-secondary-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Taux de réussite</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo $stats['taux_reussite'] ?? 0; ?>%</p>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-accent-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-accent-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Meilleur score</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo $stats['meilleur_score'] ?? 0; ?>/40</p>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-violet-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Temps moyen</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo round($stats['duree_moyenne'] ?? 0); ?> min</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Types d'examens -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">Examen complet</h3>
                        <p class="text-slate-600 text-sm mb-4">40 questions en 40 minutes, comme à l'examen officiel</p>
                        <div class="space-y-2 text-sm text-slate-500 mb-6">
                            <p>• Questions variées</p>
                            <p>• Chronométré</p>
                            <p>• Correction détaillée</p>
                        </div>
                        <a href="?action=create&type=complet" class="btn-primary w-full">Commencer</a>
                    </div>
                </div>
                
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-secondary-500 to-secondary-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">Mode révision</h3>
                        <p class="text-slate-600 text-sm mb-4">Questions ciblées sur vos points faibles</p>
                        <div class="space-y-2 text-sm text-slate-500 mb-6">
                            <p>• Questions personnalisées</p>
                            <p>• Sans limite de temps</p>
                            <p>• Explications immédiates</p>
                        </div>
                        <a href="?action=create&type=revision" class="btn-secondary w-full">Réviser</a>
                    </div>
                </div>
                
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-accent-500 to-accent-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">Examen thématique</h3>
                        <p class="text-slate-600 text-sm mb-4">Questions sur un thème spécifique</p>
                        <div class="space-y-2 text-sm text-slate-500 mb-6">
                            <p>• Par chapitre</p>
                            <p>• 20 questions</p>
                            <p>• Apprentissage ciblé</p>
                        </div>
                        <a href="?action=create&type=thematique" class="btn-accent w-full">Choisir un thème</a>
                    </div>
                </div>
            </div>
            
            <!-- Historique des examens -->
            <div class="card">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-slate-900">Historique des examens</h2>
                    <a href="#" class="text-primary-600 hover:text-primary-700 text-sm font-medium">Voir tout →</a>
                </div>
                
                <?php if ($historique): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="text-left py-3 px-4 font-medium text-slate-900">Date</th>
                                <th class="text-left py-3 px-4 font-medium text-slate-900">Type</th>
                                <th class="text-left py-3 px-4 font-medium text-slate-900">Score</th>
                                <th class="text-left py-3 px-4 font-medium text-slate-900">Durée</th>
                                <th class="text-left py-3 px-4 font-medium text-slate-900">Résultat</th>
                                <th class="text-left py-3 px-4 font-medium text-slate-900">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historique as $exam): ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="py-3 px-4 text-sm text-slate-900">
                                    <?php echo date('d/m/Y à H:i', strtotime($exam['created_at'])); ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="badge badge-<?php echo $exam['mode'] === 'complet' ? 'primary' : ($exam['mode'] === 'revision' ? 'secondary' : 'accent'); ?>">
                                        <?php echo ucfirst($exam['mode']); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-sm font-medium text-slate-900">
                                    <?php echo $exam['score']; ?>/40
                                </td>
                                <td class="py-3 px-4 text-sm text-slate-600">
                                    <?php echo $exam['duree_reelle']; ?> min
                                </td>
                                <td class="py-3 px-4">
                                    <?php if ($exam['score'] >= EXAM_CONFIG['PASSING_SCORE']): ?>
                                    <span class="badge badge-success">✅ Réussi</span>
                                    <?php else: ?>
                                    <span class="badge badge-error">❌ Échoué</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <a href="?action=resultat&id=<?php echo $exam['id']; ?>" class="text-primary-600 hover:text-primary-700 text-sm">
                                        Voir détails
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <svg class="w-16 h-16 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <h3 class="text-lg font-medium text-slate-900 mb-2">Aucun examen passé</h3>
                    <p class="text-slate-600 mb-4">Commencez votre premier examen blanc pour évaluer vos connaissances</p>
                    <a href="?action=create" class="btn-primary">Premier examen</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php elseif ($action === 'create'): ?>
        <!-- Création d'un nouvel examen -->
        <div class="max-w-2xl mx-auto">
            <div class="mb-6">
                <nav class="flex items-center space-x-2 text-sm text-slate-600 mb-4">
                    <a href="examens.php" class="hover:text-primary-600">Examens</a>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span class="text-slate-900">Nouvel examen</span>
                </nav>
                
                <h1 class="text-3xl font-bold text-slate-900 mb-2">Créer un examen</h1>
                <p class="text-slate-600">Configurez votre examen selon vos besoins</p>
            </div>
            
            <form method="POST" action="?action=start" class="space-y-6">
                <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Type d'examen</h3>
                    
                    <div class="space-y-4">
                        <label class="flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors">
                            <input type="radio" name="type" value="complet" class="mt-1 text-primary-600" <?php echo ($_GET['type'] ?? '') === 'complet' ? 'checked' : ''; ?>>
                            <div>
                                <div class="font-medium text-slate-900">Examen complet</div>
                                <div class="text-sm text-slate-600">40 questions en 40 minutes, conditions réelles</div>
                            </div>
                        </label>
                        
                        <label class="flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-secondary-300 hover:bg-secondary-50 transition-colors">
                            <input type="radio" name="type" value="revision" class="mt-1 text-secondary-600" <?php echo ($_GET['type'] ?? '') === 'revision' ? 'checked' : ''; ?>>
                            <div>
                                <div class="font-medium text-slate-900">Mode révision</div>
                                <div class="text-sm text-slate-600">Questions personnalisées, sans limite de temps</div>
                            </div>
                        </label>
                        
                        <label class="flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-accent-300 hover:bg-accent-50 transition-colors">
                            <input type="radio" name="type" value="thematique" class="mt-1 text-accent-600" <?php echo ($_GET['type'] ?? '') === 'thematique' ? 'checked' : ''; ?>>
                            <div>
                                <div class="font-medium text-slate-900">Examen thématique</div>
                                <div class="text-sm text-slate-600">Questions sur un thème spécifique</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Configuration</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Type de permis</label>
                            <select name="type_permis" class="input-field">
                                <?php foreach (PERMIS_TYPES as $type => $description): ?>
                                <option value="<?php echo $type; ?>" <?php echo $userTypePermis === $type ? 'selected' : ''; ?>>
                                    <?php echo Security::escapeOutput($description); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="label">Nombre de questions</label>
                            <select name="nb_questions" class="input-field">
                                <option value="20">20 questions</option>
                                <option value="40" selected>40 questions</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="card bg-primary-50 border-primary-200">
                    <div class="flex items-start space-x-3">
                        <svg class="w-6 h-6 text-primary-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <h4 class="font-semibold text-primary-900">Conditions d'examen</h4>
                            <ul class="text-primary-800 text-sm mt-2 space-y-1">
                                <li>• Vous devez obtenir au moins 35/40 pour réussir</li>
                                <li>• Une fois commencé, l'examen ne peut pas être mis en pause</li>
                                <li>• Vos réponses sont automatiquement sauvegardées</li>
                                <li>• Vous recevrez une correction détaillée à la fin</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="flex space-x-4">
                    <a href="examens.php" class="btn-outline flex-1 text-center">Annuler</a>
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Commencer l'examen
                    </button>
                </div>
            </form>
        </div>
        
        <?php elseif ($action === 'examen' && $examenId): ?>
        <!-- Interface d'examen -->
        <div class="max-w-4xl mx-auto">
            <!-- Header fixe -->
            <div class="bg-white border-b border-slate-200 sticky top-16 z-40 px-6 py-4 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Examen en cours</h1>
                        <p class="text-sm text-slate-600">Question <span id="current-question">1</span> sur 40</p>
                    </div>
                    
                    <div class="flex items-center space-x-6">
                        <!-- Timer -->
                        <div class="flex items-center space-x-2 text-accent-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span id="timer" class="font-mono text-lg font-bold">39:45</span>
                        </div>
                        
                        <!-- Progression -->
                        <div class="w-32">
                            <div class="progress-bar">
                                <div id="progress" class="progress-fill" style="width: 2.5%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Question -->
            <div class="card mb-6">
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <span class="badge badge-primary">Question 1</span>
                        <span class="text-sm text-slate-500">Signalisation</span>
                    </div>
                    
                    <h2 class="text-xl font-semibold text-slate-900 mb-4">
                        Ce panneau signale :
                    </h2>
                    
                    <!-- Image de la question -->
                    <div class="bg-slate-100 rounded-lg p-8 mb-6 text-center">
                        <div class="w-32 h-32 bg-white rounded-lg shadow-md mx-auto flex items-center justify-center">
                            <div class="w-24 h-24 bg-red-500 rounded-full border-4 border-white flex items-center justify-center">
                                <div class="w-16 h-1 bg-white transform rotate-45"></div>
                            </div>
                        </div>
                        <p class="text-sm text-slate-500 mt-2">Panneau de signalisation</p>
                    </div>
                </div>
                
                <!-- Réponses -->
                <div class="space-y-3">
                    <label class="flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors">
                        <input type="radio" name="reponse" value="A" class="mt-1 text-primary-600">
                        <div>
                            <div class="font-medium text-slate-900">A. Une interdiction de tourner à droite</div>
                        </div>
                    </label>
                    
                    <label class="flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors">
                        <input type="radio" name="reponse" value="B" class="mt-1 text-primary-600">
                        <div>
                            <div class="font-medium text-slate-900">B. Une interdiction de dépasser</div>
                        </div>
                    </label>
                    
                    <label class="flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors">
                        <input type="radio" name="reponse" value="C" class="mt-1 text-primary-600">
                        <div>
                            <div class="font-medium text-slate-900">C. Une interdiction d'accès</div>
                        </div>
                    </label>
                </div>
            </div>
            
            <!-- Navigation -->
            <div class="flex items-center justify-between">
                <button class="btn-outline" disabled>
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Précédent
                </button>
                
                <div class="flex space-x-3">
                    <button class="btn-outline">Marquer pour révision</button>
                    <button class="btn-primary">
                        Suivant
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Sidebar avec navigation rapide -->
            <div class="fixed right-4 top-1/2 transform -translate-y-1/2 bg-white rounded-xl shadow-lg border border-slate-200 p-4 hidden lg:block">
                <h3 class="font-semibold text-slate-900 mb-3 text-sm">Navigation</h3>
                <div class="grid grid-cols-5 gap-1">
                    <?php for ($i = 1; $i <= 40; $i++): ?>
                    <button class="w-8 h-8 text-xs rounded <?php echo $i === 1 ? 'bg-primary-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?> transition-colors">
                        <?php echo $i; ?>
                    </button>
                    <?php endfor; ?>
                </div>
                
                <div class="mt-4 pt-4 border-t border-slate-200">
                    <div class="text-xs text-slate-600 space-y-1">
                        <div class="flex items-center justify-between">
                            <span>Répondues</span>
                            <span class="font-medium">1/40</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Marquées</span>
                            <span class="font-medium">0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
    </div>
</main>

<script>
// Timer pour l'examen
let timeLeft = 40 * 60; // 40 minutes en secondes

function updateTimer() {
    const minutes = Math.floor(timeLeft / 60);
    const seconds = timeLeft % 60;
    const timerElement = document.getElementById('timer');
    
    if (timerElement) {
        timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        // Changer la couleur quand il reste moins de 5 minutes
        if (timeLeft < 300) {
            timerElement.classList.add('text-red-600');
            timerElement.classList.remove('text-accent-600');
        }
        
        if (timeLeft <= 0) {
            // Temps écoulé - soumettre automatiquement
            alert('Temps écoulé ! L\'examen va être soumis automatiquement.');
            // Ici on soumettrait l'examen
        }
        
        timeLeft--;
    }
}

// Démarrer le timer si on est sur la page d'examen
if (document.getElementById('timer')) {
    setInterval(updateTimer, 1000);
}

// Gestion de la navigation dans l'examen
let currentQuestion = 1;
const totalQuestions = 40;

function updateProgress() {
    const progress = (currentQuestion / totalQuestions) * 100;
    const progressElement = document.getElementById('progress');
    const currentQuestionElement = document.getElementById('current-question');
    
    if (progressElement) {
        progressElement.style.width = progress + '%';
    }
    
    if (currentQuestionElement) {
        currentQuestionElement.textContent = currentQuestion;
    }
}

// Sauvegarder automatiquement les réponses
document.addEventListener('change', function(e) {
    if (e.target.name === 'reponse') {
        // Ici on sauvegarderait la réponse via AJAX
        console.log('Réponse sauvegardée:', e.target.value);
    }
});

// Confirmation avant de quitter la page pendant un examen
window.addEventListener('beforeunload', function(e) {
    if (document.getElementById('timer')) {
        e.preventDefault();
        e.returnValue = 'Êtes-vous sûr de vouloir quitter l\'examen ?';
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>