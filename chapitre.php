<?php
/**
 * Page de visualisation d'un chapitre avec ses leçons
 */
session_start();
require_once 'config/database.php';
require_once 'models/Chapitre.php';
require_once 'models/Lecon.php';
require_once 'models/Formation.php';

// Récupération de l'ID du chapitre
$chapitreId = $_GET['id'] ?? null;

if (!$chapitreId) {
    header('Location: formations.php');
    exit;
}

// Initialisation des modèles
$chapitreModel = new Chapitre();
$leconModel = new Lecon();
$formationModel = new Formation();

// Récupération du chapitre
$chapitre = $chapitreModel->getById($chapitreId);

if (!$chapitre) {
    header('Location: formations.php');
    exit;
}

// Récupération de la formation associée
$formation = $formationModel->getFormationById($chapitre['formation_id']);

// Vérification des prérequis si connecté
$isAccessible = true;
$userProgress = null;

if (isset($_SESSION['user_id'])) {
    $isAccessible = $chapitreModel->checkPrerequisites($_SESSION['user_id'], $chapitreId);
    
    if (!$isAccessible) {
        $_SESSION['error'] = "Vous devez d'abord compléter le chapitre précédent.";
        header('Location: formation.php?id=' . $chapitre['formation_id']);
        exit;
    }
    
    // Récupération de la progression utilisateur
    $userProgress = $formationModel->getUserChapitreProgress($_SESSION['user_id'], $chapitreId);
}

// Récupération des leçons du chapitre
$lecons = $chapitreModel->getLecons($chapitreId);

// Pour chaque leçon, récupérer la progression si connecté
if (isset($_SESSION['user_id'])) {
    foreach ($lecons as &$lecon) {
        $progression = $formationModel->getUserLeconProgress($_SESSION['user_id'], $lecon['id']);
        $lecon['completed'] = $progression && $progression['statut'] === 'complete';
        $lecon['progression'] = $progression ? $progression['progression'] : 0;
    }
}

// Définir les couleurs par type de formation
$colors = [
    'B' => ['primary' => 'blue', 'from' => 'from-blue-500', 'to' => 'to-cyan-500'],
    'A' => ['primary' => 'green', 'from' => 'from-green-500', 'to' => 'to-emerald-500'],
    'AM' => ['primary' => 'yellow', 'from' => 'from-yellow-500', 'to' => 'to-orange-500'],
    'C' => ['primary' => 'red', 'from' => 'from-red-500', 'to' => 'to-pink-500'],
    'D' => ['primary' => 'purple', 'from' => 'from-purple-500', 'to' => 'to-indigo-500'],
    'BATEAU' => ['primary' => 'cyan', 'from' => 'from-cyan-500', 'to' => 'to-blue-500'],
    'default' => ['primary' => 'gray', 'from' => 'from-gray-500', 'to' => 'to-gray-700']
];

$colorSet = $colors[$formation['code'] ?? 'default'] ?? $colors['default'];
$progress = $userProgress['pourcentage'] ?? 0;

// Navigation chapitre suivant/précédent
$prevChapitre = null;
$nextChapitre = null;
$allChapitres = $chapitreModel->getByFormationId($chapitre['formation_id']);

foreach ($allChapitres as $index => $chap) {
    if ($chap['id'] == $chapitreId) {
        if ($index > 0) {
            $prevChapitre = $allChapitres[$index - 1];
        }
        if ($index < count($allChapitres) - 1) {
            $nextChapitre = $allChapitres[$index + 1];
        }
        break;
    }
}

$pageTitle = htmlspecialchars($chapitre['titre']) . " - I-Tatitra";
require_once 'views/layouts/header.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <!-- Header avec gradient -->
    <div class="bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white">
        <div class="container mx-auto px-4 py-8">
            <!-- Breadcrumb -->
            <nav class="text-sm mb-6 text-white/80">
                <a href="/I-Tatitra" class="hover:text-white">Accueil</a>
                <span class="mx-2">/</span>
                <a href="/I-Tatitra/formations.php" class="hover:text-white">Formations</a>
                <span class="mx-2">/</span>
                <a href="/I-Tatitra/formation.php?id=<?php echo $formation['id']; ?>" class="hover:text-white">
                    <?php echo htmlspecialchars($formation['nom']); ?>
                </a>
                <span class="mx-2">/</span>
                <span class="text-white"><?php echo htmlspecialchars($chapitre['titre']); ?></span>
            </nav>

            <div class="max-w-6xl">
                <!-- En-tête du chapitre -->
                <div class="flex items-center mb-4">
                    <span class="bg-white/20 backdrop-blur px-4 py-2 rounded-full text-sm font-semibold mr-3">
                        Chapitre <?php echo $chapitre['ordre'] ?? ''; ?>
                    </span>
                    <?php if ($progress >= 100): ?>
                    <span class="bg-green-500/30 backdrop-blur px-3 py-1 rounded-full text-sm">
                        <i class="fas fa-check-circle mr-1"></i> Complété
                    </span>
                    <?php elseif ($progress > 0): ?>
                    <span class="bg-yellow-500/30 backdrop-blur px-3 py-1 rounded-full text-sm">
                        <i class="fas fa-clock mr-1"></i> En cours
                    </span>
                    <?php endif; ?>
                </div>

                <h1 class="text-4xl font-bold mb-4">
                    <?php echo htmlspecialchars($chapitre['titre']); ?>
                </h1>

                <?php if (!empty($chapitre['description'])): ?>
                <p class="text-xl text-white/90 mb-6">
                    <?php echo htmlspecialchars($chapitre['description']); ?>
                </p>
                <?php endif; ?>

                <!-- Statistiques du chapitre -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                        <div class="text-2xl font-bold"><?php echo count($lecons); ?></div>
                        <div class="text-sm text-white/70">Leçons</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                        <div class="text-2xl font-bold"><?php echo $chapitre['duree'] ?? 0; ?>h</div>
                        <div class="text-sm text-white/70">Durée totale</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                        <div class="text-2xl font-bold"><?php echo $progress; ?>%</div>
                        <div class="text-sm text-white/70">Progression</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                        <div class="text-2xl font-bold">
                            <?php 
                            $completedCount = 0;
                            foreach ($lecons as $l) {
                                if ($l['completed']) $completedCount++;
                            }
                            echo $completedCount;
                            ?>
                        </div>
                        <div class="text-sm text-white/70">Complétées</div>
                    </div>
                </div>

                <!-- Barre de progression globale -->
                <?php if ($progress > 0): ?>
                <div class="mt-6">
                    <div class="bg-white/20 rounded-full h-2">
                        <div class="bg-white h-2 rounded-full transition-all duration-500" 
                             style="width: <?php echo $progress; ?>%"></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="container mx-auto px-4 py-8">
        <div class="grid lg:grid-cols-3 gap-8">
            <!-- Liste des leçons (2/3) -->
            <div class="lg:col-span-2">
                <h2 class="text-2xl font-bold mb-6 text-gray-800">Leçons du chapitre</h2>
                
                <div class="space-y-4">
                    <?php foreach ($lecons as $index => $lecon): 
                        $isCompleted = $lecon['completed'] ?? false;
                        $leconProgress = $lecon['progression'] ?? 0;
                        $canAccess = true;
                        
                        // Vérifier si la leçon précédente est complétée
                        if ($index > 0 && isset($_SESSION['user_id']) && !$lecons[$index - 1]['completed']) {
                            $canAccess = false;
                        }
                    ?>
                    <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-all duration-300 <?php echo !$canAccess ? 'opacity-60' : ''; ?>">
                        <div class="p-6">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <!-- En-tête de la leçon -->
                                    <div class="flex items-center mb-3">
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center mr-4
                                            <?php echo $isCompleted ? 'bg-green-500 text-white' : ($leconProgress > 0 ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-600'); ?>">
                                            <?php if ($isCompleted): ?>
                                                <i class="fas fa-check"></i>
                                            <?php else: ?>
                                                <?php echo $index + 1; ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-1">
                                            <h3 class="text-lg font-semibold text-gray-900">
                                                <?php echo htmlspecialchars($lecon['titre']); ?>
                                            </h3>
                                            <div class="flex items-center gap-4 mt-1 text-sm text-gray-600">
                                                <span>
                                                    <i class="fas fa-clock mr-1"></i>
                                                    <?php echo $lecon['duree'] ?? 0; ?> min
                                                </span>
                                                <span>
                                                    <i class="fas fa-video mr-1"></i>
                                                    <?php echo ucfirst($lecon['type'] ?? 'video'); ?>
                                                </span>
                                                <?php if (!$canAccess): ?>
                                                <span class="text-orange-600">
                                                    <i class="fas fa-lock mr-1"></i>
                                                    Verrouillé
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Description -->
                                    <?php if (!empty($lecon['description'])): ?>
                                    <p class="text-gray-600 ml-14 mb-3">
                                        <?php echo htmlspecialchars($lecon['description']); ?>
                                    </p>
                                    <?php endif; ?>

                                    <!-- Progression de la leçon -->
                                    <?php if ($leconProgress > 0 && $leconProgress < 100): ?>
                                    <div class="ml-14 mb-3">
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-600">Progression</span>
                                            <span class="font-medium text-<?php echo $colorSet['primary']; ?>-600">
                                                <?php echo $leconProgress; ?>%
                                            </span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div class="bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> h-2 rounded-full transition-all duration-500"
                                                 style="width: <?php echo $leconProgress; ?>%"></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Actions -->
                                <div class="ml-4">
                                    <?php if ($canAccess): ?>
                                        <?php if ($isCompleted): ?>
                                        <a href="/I-Tatitra/lecon.php?id=<?php echo $lecon['id']; ?>" 
                                           class="inline-block px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors">
                                            <i class="fas fa-redo mr-2"></i>
                                            Revoir
                                        </a>
                                        <?php elseif ($leconProgress > 0): ?>
                                        <a href="/I-Tatitra/lecon.php?id=<?php echo $lecon['id']; ?>" 
                                           class="inline-block px-4 py-2 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg hover:opacity-90 transition-opacity">
                                            <i class="fas fa-play mr-2"></i>
                                            Continuer
                                        </a>
                                        <?php else: ?>
                                        <a href="/I-Tatitra/lecon.php?id=<?php echo $lecon['id']; ?>" 
                                           class="inline-block px-4 py-2 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg hover:opacity-90 transition-opacity">
                                            <i class="fas fa-play mr-2"></i>
                                            Commencer
                                        </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button disabled 
                                                class="px-4 py-2 bg-gray-200 text-gray-400 rounded-lg cursor-not-allowed">
                                            <i class="fas fa-lock mr-2"></i>
                                            Verrouillé
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Navigation entre chapitres -->
                <div class="flex justify-between mt-8">
                    <?php if ($prevChapitre): ?>
                    <a href="/I-Tatitra/chapitre.php?id=<?php echo $prevChapitre['id']; ?>" 
                       class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                        <i class="fas fa-chevron-left mr-2"></i>
                        Chapitre précédent
                    </a>
                    <?php else: ?>
                    <div></div>
                    <?php endif; ?>

                    <?php if ($nextChapitre): ?>
                        <?php if ($progress >= 100 || !isset($_SESSION['user_id'])): ?>
                        <a href="/I-Tatitra/chapitre.php?id=<?php echo $nextChapitre['id']; ?>" 
                           class="inline-flex items-center px-4 py-2 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg hover:opacity-90 transition-opacity">
                            Chapitre suivant
                            <i class="fas fa-chevron-right ml-2"></i>
                        </a>
                        <?php else: ?>
                        <button disabled 
                                class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-400 rounded-lg cursor-not-allowed">
                            Chapitre suivant
                            <i class="fas fa-lock ml-2"></i>
                        </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($progress >= 100): ?>
                        <a href="/I-Tatitra/certificat.php?formation_id=<?php echo $formation['id']; ?>" 
                           class="inline-flex items-center px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                            <i class="fas fa-certificate mr-2"></i>
                            Obtenir le certificat
                        </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar (1/3) -->
            <div class="lg:col-span-1">
                <!-- Actions rapides -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <h3 class="text-lg font-semibold mb-4 text-gray-800">Actions rapides</h3>
                    <div class="space-y-2">
                        <?php if ($progress >= 100): ?>
                        <button onclick="resetChapterProgress(<?php echo $chapitreId; ?>)"
                                class="w-full px-4 py-2 bg-orange-100 text-orange-700 rounded-lg hover:bg-orange-200 transition-colors text-left">
                            <i class="fas fa-redo mr-2"></i>
                            Recommencer le chapitre
                        </button>
                        <?php else: ?>
                        <button onclick="markChapterComplete(<?php echo $chapitreId; ?>)"
                                class="w-full px-4 py-2 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors text-left">
                            <i class="fas fa-check-circle mr-2"></i>
                            Marquer comme terminé
                        </button>
                        <?php endif; ?>
                        
                        <a href="/I-Tatitra/formation.php?id=<?php echo $formation['id']; ?>" 
                           class="block w-full px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-left">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Retour à la formation
                        </a>
                    </div>
                </div>

                <!-- Informations du chapitre -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <h3 class="text-lg font-semibold mb-4 text-gray-800">Informations</h3>
                    <div class="space-y-3">
                        <?php if (!empty($chapitre['objectifs'])): ?>
                        <div>
                            <div class="text-sm text-gray-600 mb-1">Objectifs</div>
                            <div class="text-sm text-gray-800">
                                <?php echo nl2br(htmlspecialchars($chapitre['objectifs'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($chapitre['prerequis'])): ?>
                        <div>
                            <div class="text-sm text-gray-600 mb-1">Prérequis</div>
                            <div class="text-sm text-gray-800">
                                <?php echo htmlspecialchars($chapitre['prerequis']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Aide et ressources -->
                <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                    <h3 class="font-semibold text-blue-900 mb-2">
                        <i class="fas fa-info-circle mr-2"></i>
                        Besoin d'aide ?
                    </h3>
                    <p class="text-sm text-blue-700 mb-3">
                        Si vous rencontrez des difficultés, n'hésitez pas à :
                    </p>
                    <ul class="text-sm text-blue-700 space-y-1">
                        <li>• Revoir les leçons précédentes</li>
                        <li>• Consulter le forum d'entraide</li>
                        <li>• Contacter un instructeur</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Marquer le chapitre comme terminé
async function markChapterComplete(chapitreId) {
    if (!confirm('Êtes-vous sûr de vouloir marquer ce chapitre comme terminé ?')) return;
    
    try {
        const response = await fetch('/I-Tatitra/api/progression-chapitre.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                chapitre_id: chapitreId,
                action: 'complete'
            })
        });
        
        const data = await response.json();
        if (data.success) {
            alert('Chapitre marqué comme terminé !');
            location.reload();
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}

// Réinitialiser la progression du chapitre
async function resetChapterProgress(chapitreId) {
    if (!confirm('Êtes-vous sûr de vouloir réinitialiser votre progression pour ce chapitre ?')) return;
    
    try {
        const response = await fetch('/I-Tatitra/api/progression-chapitre.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                chapitre_id: chapitreId,
                action: 'reset'
            })
        });
        
        const data = await response.json();
        if (data.success) {
            alert('Progression réinitialisée !');
            location.reload();
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}
</script>

<?php require_once 'views/layouts/footer.php'; ?>
</body>
</html>
