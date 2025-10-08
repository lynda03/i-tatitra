<?php
session_start();
require_once 'config/database.php';
require_once 'models/Formation.php';
require_once 'models/Chapitre.php';

$formationId = $_GET['id'] ?? null;

if (!$formationId) {
    header('Location: formations.php');
    exit;
}

$formationModel = new Formation();
$chapitreModel = new Chapitre();

// Récupérer la formation
$formation = $formationModel->getFormationById($formationId);

if (!$formation) {
    header('Location: formations.php');
    exit;
}

// Récupérer les statistiques
$formation['stats'] = $formationModel->getFormationStats($formationId);

// Si l'utilisateur est connecté, récupérer sa progression
if (isset($_SESSION['user_id'])) {
    $formation['progress'] = $formationModel->getUserFormationProgress($_SESSION['user_id'], $formationId);
    
    // Pour chaque chapitre, vérifier les prérequis et la progression
    foreach ($formation['chapitres'] as &$chapitre) {
        $chapitre['progress'] = $formationModel->getUserChapitreProgress($_SESSION['user_id'], $chapitre['id']);
        $chapitre['accessible'] = $chapitreModel->checkPrerequisites($_SESSION['user_id'], $chapitre['id']);
    }
}

// Couleurs et icônes
$colors = [
    'B' => 'indigo',
    'A' => 'emerald',
    'AM' => 'amber',
    'C' => 'red',
    'D' => 'purple',
    'BATEAU' => 'cyan'
];

$color = $colors[$formation['code']] ?? 'gray';

require_once 'views/layouts/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-<?= $color ?>-600 to-<?= $color ?>-800 text-white">
        <div class="container mx-auto px-4 py-12">
            <!-- Breadcrumb -->
            <nav class="mb-4">
                <ol class="flex items-center space-x-2 text-sm">
                    <li>
                        <a href="formations.php" class="hover:text-white/80 transition-colors">
                            Formations
                        </a>
                    </li>
                    <li class="text-white/60">/</li>
                    <li class="font-semibold"><?= htmlspecialchars($formation['nom']) ?></li>
                </ol>
            </nav>
            
            <div class="max-w-4xl">
                <div class="flex items-center mb-4">
                    <span class="bg-white/20 backdrop-blur-sm px-4 py-2 rounded-full text-sm font-bold mr-3">
                        PERMIS <?= $formation['code'] ?>
                    </span>
                    <?php if ($formation['statut'] === 'publie'): ?>
                        <span class="bg-green-500/20 backdrop-blur-sm px-3 py-1 rounded-full text-xs">
                            Disponible
                        </span>
                    <?php endif; ?>
                </div>
                
                <h1 class="text-4xl font-bold mb-4">
                    <?= htmlspecialchars($formation['nom']) ?>
                </h1>
                
                <p class="text-xl text-white/90 mb-6">
                    <?= htmlspecialchars($formation['description']) ?>
                </p>
                
                <!-- Stats rapides -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
                        <div class="text-2xl font-bold"><?= $formation['stats']['nombre_chapitres'] ?></div>
                        <div class="text-sm text-white/70">Chapitres</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
                        <div class="text-2xl font-bold"><?= $formation['stats']['nombre_lecons'] ?></div>
                        <div class="text-sm text-white/70">Leçons</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
                        <div class="text-2xl font-bold"><?= $formation['duree_estimee'] ?>h</div>
                        <div class="text-sm text-white/70">Durée estimée</div>
                    </div>
                    <?php if (isset($formation['progress'])): ?>
                        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
                            <div class="text-2xl font-bold"><?= $formation['progress']['pourcentage'] ?>%</div>
                            <div class="text-sm text-white/70">Progression</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Contenu principal -->
    <div class="container mx-auto px-4 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Liste des chapitres -->
            <div class="lg:col-span-2">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    Programme de la formation
                </h2>
                
                <div class="space-y-4">
                    <?php foreach ($formation['chapitres'] as $index => $chapitre): 
                        $isAccessible = !isset($_SESSION['user_id']) || $chapitre['accessible'] ?? true;
                        $progress = $chapitre['progress']['pourcentage'] ?? 0;
                    ?>
                        <div class="bg-white rounded-lg shadow-md overflow-hidden <?= !$isAccessible ? 'opacity-60' : '' ?>">
                            <div class="p-6">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center mb-2">
                                            <span class="bg-<?= $color ?>-100 text-<?= $color ?>-800 text-sm font-semibold px-3 py-1 rounded-full mr-3">
                                                Chapitre <?= $chapitre['ordre'] ?>
                                            </span>
                                            <?php if ($progress == 100): ?>
                                                <span class="text-green-600">
                                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            <?php elseif (!$isAccessible): ?>
                                                <span class="text-gray-400">
                                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <h3 class="text-xl font-semibold text-gray-900 mb-2">
                                            <?= htmlspecialchars($chapitre['titre']) ?>
                                        </h3>
                                        
                                        <?php if ($chapitre['description']): ?>
                                            <p class="text-gray-600 mb-3">
                                                <?= htmlspecialchars($chapitre['description']) ?>
                                            </p>
                                        <?php endif; ?>
                                        
                                        <!-- Infos du chapitre -->
                                        <div class="flex items-center text-sm text-gray-500 space-x-4 mb-3">
                                            <span class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                                <?= count($chapitre['lecons'] ?? []) ?> leçons
                                            </span>
                                            <span class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                <?= $chapitre['duree_estimee'] ?>h
                                            </span>
                                        </div>
                                        
                                        <!-- Barre de progression si connecté -->
                                        <?php if (isset($_SESSION['user_id']) && $progress > 0): ?>
                                            <div class="mb-3">
                                                <div class="flex justify-between text-xs text-gray-600 mb-1">
                                                    <span>Progression</span>
                                                    <span><?= $progress ?>%</span>
                                                </div>
                                                <div class="w-full bg-gray-200 rounded-full h-2">
                                                    <div class="bg-<?= $color ?>-600 h-2 rounded-full transition-all duration-500" 
                                                         style="width: <?= $progress ?>%"></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Liste des leçons (collapsible) -->
                                        <?php if (!empty($chapitre['lecons'])): ?>
                                            <div class="mt-4">
                                                <button onclick="toggleLessons(<?= $chapitre['id'] ?>)" 
                                                        class="text-<?= $color ?>-600 hover:text-<?= $color ?>-700 text-sm font-medium flex items-center">
                                                    <span id="toggle-text-<?= $chapitre['id'] ?>">Voir les leçons</span>
                                                    <svg id="toggle-icon-<?= $chapitre['id'] ?>" class="w-4 h-4 ml-1 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                    </svg>
                                                </button>
                                                
                                                <div id="lessons-<?= $chapitre['id'] ?>" class="hidden mt-3 space-y-2">
                                                    <?php foreach ($chapitre['lecons'] as $lecon): 
                                                        $leconProgress = 0;
                                                        if (isset($_SESSION['user_id'])) {
                                                            $leconData = $formationModel->getUserLeconProgress($_SESSION['user_id'], $lecon['id']);
                                                            $leconProgress = $leconData['progression'] ?? 0;
                                                        }
                                                    ?>
                                                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                                            <div class="flex items-center flex-1">
                                                                <?php if ($leconProgress == 100): ?>
                                                                    <svg class="w-5 h-5 text-green-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                                    </svg>
                                                                <?php elseif ($leconProgress > 0): ?>
                                                                    <div class="w-5 h-5 mr-3">
                                                                        <svg class="text-<?= $color ?>-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                                        </svg>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <div class="w-5 h-5 mr-3 border-2 border-gray-300 rounded-full"></div>
                                                                <?php endif; ?>
                                                                
                                                                <div>
                                                                    <div class="font-medium text-gray-900">
                                                                        <?= htmlspecialchars($lecon['titre']) ?>
                                                                    </div>
                                                                    <div class="text-xs text-gray-500">
                                                                        <?= $lecon['duree_estimee'] ?> min
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            
                                                            <?php if ($isAccessible): ?>
                                                                <a href="lecon.php?id=<?= $lecon['id'] ?>" 
                                                                   class="text-<?= $color ?>-600 hover:text-<?= $color ?>-700">
                                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                                                    </svg>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Bouton d'action -->
                                    <?php if ($isAccessible): ?>
                                        <a href="chapitre.php?id=<?= $chapitre['id'] ?>" 
                                           class="ml-4 bg-<?= $color ?>-600 hover:bg-<?= $color ?>-700 text-white px-4 py-2 rounded-lg transition-colors">
                                            <?= $progress > 0 ? 'Continuer' : 'Commencer' ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Card de progression -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            Votre progression
                        </h3>
                        
                        <div class="text-center mb-6">
                            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-<?= $color ?>-100">
                                <span class="text-3xl font-bold text-<?= $color ?>-600">
                                    <?= $formation['progress']['pourcentage'] ?>%
                                </span>
                            </div>
                        </div>
                        
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Leçons complétées</span>
                                <span class="font-semibold">
                                    <?= $formation['progress']['lecons_completes'] ?> / <?= $formation['stats']['nombre_lecons'] ?>
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Points gagnés</span>
                                <span class="font-semibold text-<?= $color ?>-600">
                                    <?= $formation['progress']['points_gagnes'] ?? 0 ?>
                                </span>
                            </div>
                            <?php if ($formation['progress']['derniere_activite']): ?>
                                <div class="pt-3 border-t">
                                    <span class="text-xs text-gray-500">
                                        Dernière activité : 
                                        <?= date('d/m/Y', strtotime($formation['progress']['derniere_activite'])) ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Call to action pour les non connectés -->
                    <div class="bg-gradient-to-br from-<?= $color ?>-50 to-<?= $color ?>-100 rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3">
                            Commencez maintenant !
                        </h3>
                        <p class="text-gray-600 mb-4">
                            Inscrivez-vous pour suivre votre progression et accéder à toutes les fonctionnalités.
                        </p>
                        <a href="register.php" 
                           class="block text-center bg-<?= $color ?>-600 hover:bg-<?= $color ?>-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
                            S'inscrire gratuitement
                        </a>
                        <a href="login.php" 
                           class="block text-center mt-2 text-<?= $color ?>-600 hover:text-<?= $color ?>-700 text-sm">
                            Déjà inscrit ? Se connecter
                        </a>
                    </div>
                <?php endif; ?>
                
                <!-- Informations sur la formation -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        À propos de cette formation
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <div class="text-sm text-gray-600 mb-1">Niveau</div>
                            <div class="font-medium capitalize"><?= $formation['niveau'] ?></div>
                        </div>
                        
                        <?php if ($formation['objectifs']): ?>
                            <div>
                                <div class="text-sm text-gray-600 mb-2">Objectifs</div>
                                <div class="text-sm text-gray-700">
                                    <?= nl2br(htmlspecialchars($formation['objectifs'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($formation['stats']['note_moyenne'] > 0): ?>
                            <div>
                                <div class="text-sm text-gray-600 mb-1">Note moyenne</div>
                                <div class="flex items-center">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg class="w-5 h-5 <?= $i <= $formation['stats']['note_moyenne'] ? 'text-yellow-400' : 'text-gray-300' ?>" 
                                             fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                    <?php endfor; ?>
                                    <span class="ml-2 text-sm text-gray-600">
                                        (<?= number_format($formation['stats']['note_moyenne'], 1) ?>/5)
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleLessons(chapitreId) {
    const lessonsDiv = document.getElementById(`lessons-${chapitreId}`);
    const toggleIcon = document.getElementById(`toggle-icon-${chapitreId}`);
    const toggleText = document.getElementById(`toggle-text-${chapitreId}`);
    
    if (lessonsDiv.classList.contains('hidden')) {
        lessonsDiv.classList.remove('hidden');
        toggleIcon.classList.add('rotate-180');
        toggleText.textContent = 'Masquer les leçons';
    } else {
        lessonsDiv.classList.add('hidden');
        toggleIcon.classList.remove('rotate-180');
        toggleText.textContent = 'Voir les leçons';
    }
}
</script>

<?php require_once 'views/layouts/footer.php'; ?>
