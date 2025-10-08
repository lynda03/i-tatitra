<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'models/User.php';
require_once 'models/Cours.php';
require_once 'models/Examen.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireRole(USER_ROLES['INSTRUCTEUR']);

$userModel = new User();
$coursModel = new Cours();
$examenModel = new Examen();

// Récupération des données instructeur
$instructeurId = SessionManager::getUserId();
$mesEtudiants = $userModel->getEtudiantsInstructeur($instructeurId);
$statistiques = $userModel->getStatistiquesInstructeur($instructeurId);

$pageTitle = 'Espace Instructeur - I-Tatitra';
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête Instructeur -->
        <div class="mb-8">
            <div class="bg-gradient-to-r from-emerald-500 via-emerald-600 to-indigo-600 rounded-2xl p-8 text-white relative overflow-hidden">
                <div class="absolute inset-0 opacity-10">
                    <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                        <defs>
                            <pattern id="instructor-grid" width="10" height="10" patternUnits="userSpaceOnUse">
                                <path d="M 10 0 L 0 0 0 10" fill="none" stroke="currentColor" stroke-width="0.5"/>
                            </pattern>
                        </defs>
                        <rect width="100" height="100" fill="url(#instructor-grid)"/>
                    </svg>
                </div>
                
                <div class="relative">
                    <div class="flex items-center justify-between flex-wrap gap-4">
                        <div>
                            <h1 class="text-3xl font-bold mb-2">
                                👨‍🏫 Espace Instructeur
                            </h1>
                            <p class="text-emerald-100 text-lg">
                                Suivez et accompagnez vos étudiants
                            </p>
                        </div>
                        
                        <div class="flex flex-wrap gap-3">
                            <button onclick="openModal('addStudentModal')" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-200 backdrop-blur-sm">
                                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                                Ajouter étudiant
                            </button>
                            <a href="?action=create_course" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-200 backdrop-blur-sm">
                                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                                Créer cours
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques instructeur -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Mes étudiants</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo count($mesEtudiants); ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-emerald-600 font-medium">
                        <?php echo array_sum(array_column($mesEtudiants, 'actif')); ?> actifs
                    </span>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Taux de réussite</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $statistiques['taux_reussite'] ?? 0; ?>%</p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-slate-600">
                        Moyenne de vos étudiants
                    </span>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Cours créés</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $statistiques['cours_crees'] ?? 0; ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-slate-600">
                        Contenu pédagogique
                    </span>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-violet-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Questions créées</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $statistiques['questions_creees'] ?? 0; ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-slate-600">
                        Banque de questions
                    </span>
                </div>
            </div>
        </div>

        <!-- Mes étudiants -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Mes étudiants</h2>
                <div class="flex space-x-3">
                    <select class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 w-auto">
                        <option>Tous les étudiants</option>
                        <option>Actifs seulement</option>
                        <option>En difficulté</option>
                    </select>
                    <input type="search" placeholder="Rechercher..." class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 w-64">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-10 h-10 bg-indigo-500 rounded-full flex items-center justify-center">
                            <span class="text-white text-sm font-medium">E<?php echo $i; ?></span>
                        </div>
                        <div>
                            <h3 class="font-medium text-slate-900">Étudiant <?php echo $i; ?></h3>
                            <p class="text-sm text-slate-500">Permis B</p>
                        </div>
                    </div>
                    
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Progression</span>
                            <span class="font-medium"><?php echo rand(30, 95); ?>%</span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-2">
                            <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 h-2 rounded-full" style="width: <?php echo rand(30, 95); ?>%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-slate-500">
                            <span>Dernière activité : <?php echo rand(1, 7); ?>j</span>
                            <span><?php echo rand(5, 15); ?> examens</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 flex space-x-2">
                        <button class="text-indigo-600 hover:text-indigo-700 text-sm font-medium">Voir détails</button>
                        <button class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">Contacter</button>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 text-center hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Créer un cours</h3>
                <p class="text-slate-600 text-sm mb-4">Développez du contenu pédagogique</p>
                <button class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg">Nouveau cours</button>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 text-center hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Banque de questions</h3>
                <p class="text-slate-600 text-sm mb-4">Gérez vos questions d'examen</p>
                <button class="bg-emerald-500 hover:bg-emerald-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg">Gérer questions</button>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 text-center hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Rapports</h3>
                <p class="text-slate-600 text-sm mb-4">Analyses et statistiques détaillées</p>
                <button class="bg-amber-500 hover:bg-amber-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg">Voir rapports</button>
            </div>
        </div>
    </div>
</main>

<!-- Modal Ajouter Étudiant -->
<div id="addStudentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Ajouter un étudiant</h3>
            <button onclick="closeModal('addStudentModal')" class="text-slate-400 hover:text-slate-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        
        <form method="POST">
            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Email de l'étudiant</label>
                    <input type="email" name="student_email" required class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Type de permis</label>
                    <select name="type_permis" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <?php foreach (PERMIS_TYPES as $type => $description): ?>
                        <option value="<?php echo $type; ?>"><?php echo Security::escapeOutput($description); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="flex space-x-4 mt-6">
                <button type="button" onclick="closeModal('addStudentModal')" class="border-2 border-indigo-500 text-indigo-500 hover:bg-indigo-500 hover:text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex-1">Annuler</button>
                <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg flex-1">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
    document.body.style.overflow = '';
}
</script>

<?php include 'views/layouts/footer.php'; ?>