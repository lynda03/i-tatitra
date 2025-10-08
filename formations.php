<?php
session_start();
require_once 'config/database.php';
require_once 'models/Formation.php';

$formationModel = new Formation();
$formations = $formationModel->getAllFormations();

// Pour chaque formation, récupérer les stats et la progression
foreach ($formations as &$formation) {
    $formation['stats'] = $formationModel->getFormationStats($formation['id']);
    if (isset($_SESSION['user_id'])) {
        $formation['progress'] = $formationModel->getUserFormationProgress(
            $_SESSION['user_id'], 
            $formation['id']
        );
    }
}

// Définir les couleurs pour chaque formation
$colors = [
    'B' => 'indigo',
    'A' => 'emerald',
    'AM' => 'amber',
    'C' => 'red',
    'D' => 'purple',
    'BATEAU' => 'cyan'
];

// Icônes pour chaque formation
$icons = [
    'B' => '<svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
    'A' => '<svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>',
    'AM' => '<svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
    'C' => '<svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
    'D' => '<svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>',
    'BATEAU' => '<svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
];

require_once 'views/layouts/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 text-white">
        <div class="container mx-auto px-4 py-16">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4 animate-fade-in">
                    Nos Formations
                </h1>
                <p class="text-xl text-primary-100 animate-slide-up">
                    Choisissez votre formation et commencez votre apprentissage dès aujourd'hui
                </p>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="mt-8 bg-white/10 backdrop-blur-sm rounded-lg p-4 inline-block">
                        <p class="text-sm text-primary-100">
                            Formations en cours : 
                            <span class="font-bold text-white">
                                <?php 
                                $activeCount = 0;
                                foreach ($formations as $f) {
                                    if (isset($f['progress']) && $f['progress']['pourcentage'] > 0) {
                                        $activeCount++;
                                    }
                                }
                                echo $activeCount;
                                ?>
                            </span>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Formations Grid -->
    <div class="container mx-auto px-4 py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($formations as $formation): 
                $color = $colors[$formation['code']] ?? 'gray';
                $icon = $icons[$formation['code']] ?? $icons['B'];
                $progress = $formation['progress']['pourcentage'] ?? 0;
            ?>
                <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 overflow-hidden">
                    <!-- Header avec gradient -->
                    <div class="bg-gradient-to-r from-<?= $color ?>-500 to-<?= $color ?>-600 p-6 text-white">
                        <div class="flex items-center justify-between mb-4">
                            <div class="bg-white/20 backdrop-blur-sm rounded-full p-3">
                                <?= $icon ?>
                            </div>
                            <span class="bg-white/20 backdrop-blur-sm px-3 py-1 rounded-full text-sm font-semibold">
                                <?= $formation['code'] ?>
                            </span>
                        </div>
                        <h2 class="text-2xl font-bold mb-2">
                            <?= htmlspecialchars($formation['nom']) ?>
                        </h2>
                    </div>
                    
                    <!-- Body -->
                    <div class="p-6">
                        <p class="text-gray-600 mb-4 line-clamp-2">
                            <?= htmlspecialchars($formation['description']) ?>
                        </p>
                        
                        <!-- Stats -->
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div class="text-center p-3 bg-gray-50 rounded-lg">
                                <div class="text-2xl font-bold text-<?= $color ?>-600">
                                    <?= $formation['stats']['nombre_chapitres'] ?? 0 ?>
                                </div>
                                <div class="text-xs text-gray-500">Chapitres</div>
                            </div>
                            <div class="text-center p-3 bg-gray-50 rounded-lg">
                                <div class="text-2xl font-bold text-<?= $color ?>-600">
                                    <?= $formation['stats']['nombre_lecons'] ?? 0 ?>
                                </div>
                                <div class="text-xs text-gray-500">Leçons</div>
                            </div>
                        </div>
                        
                        <!-- Progress bar si connecté -->
                        <?php if (isset($_SESSION['user_id']) && $progress > 0): ?>
                            <div class="mb-4">
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Progression</span>
                                    <span class="font-semibold"><?= $progress ?>%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-gradient-to-r from-<?= $color ?>-400 to-<?= $color ?>-600 h-2 rounded-full transition-all duration-500"
                                         style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Info supplémentaires -->
                        <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                            <div class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span><?= $formation['duree_estimee'] ?>h</span>
                            </div>
                            <?php if ($formation['stats']['nombre_apprenants'] > 0): ?>
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                    </svg>
                                    <span><?= $formation['stats']['nombre_apprenants'] ?> apprenants</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Bouton d'action -->
                        <a href="formation.php?id=<?= $formation['id'] ?>" 
                           class="w-full bg-gradient-to-r from-<?= $color ?>-500 to-<?= $color ?>-600 text-white py-3 px-4 rounded-lg font-semibold hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center">
                            <?php if ($progress > 0): ?>
                                <span>Continuer</span>
                            <?php else: ?>
                                <span>Commencer</span>
                            <?php endif; ?>
                            <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Section de recommandations si connecté -->
        <?php if (isset($_SESSION['user_id'])): 
            $nextLessons = $formationModel->getNextLessons($_SESSION['user_id'], 3);
            if (!empty($nextLessons)):
        ?>
            <div class="mt-12">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    Continuez votre apprentissage
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php foreach ($nextLessons as $lesson): ?>
                        <div class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition-shadow">
                            <div class="flex items-start">
                                <div class="flex-shrink-0 bg-primary-100 rounded-lg p-2">
                                    <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div class="ml-4 flex-1">
                                    <h3 class="font-semibold text-gray-900">
                                        <?= htmlspecialchars($lesson['titre']) ?>
                                    </h3>
                                    <p class="text-sm text-gray-500 mt-1">
                                        <?= htmlspecialchars($lesson['chapitre_titre']) ?>
                                    </p>
                                    <a href="lecon.php?id=<?= $lesson['id'] ?>" 
                                       class="inline-flex items-center text-sm text-primary-600 hover:text-primary-700 mt-2">
                                        Reprendre
                                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                  d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; endif; ?>
    </div>
</div>

<?php require_once 'views/layouts/footer.php'; ?>
