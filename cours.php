<?php
session_start();
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'controllers/CoursController.php';
require_once 'utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$coursController = new CoursController();
$userId = $_SESSION['user_id'];
$userTypePermis = $_SESSION['user_type_permis'] ?? 'B';

// Récupérer les cours directement depuis la base de données
require_once 'config/database.php';
$db = Database::getInstance();

try {
    $sql = "SELECT c.* FROM cours c 
            WHERE c.type_permis = ? AND c.actif = 1 
            ORDER BY c.ordre, c.id";
    $stmt = $db->query($sql, [$userTypePermis]);
    $cours = $stmt->fetchAll();
    
    // Pour chaque cours, ajouter les infos complémentaires
    foreach ($cours as &$cour) {
        $cour['progression'] = 0; // Par défaut
        $cour['chapitres_completes'] = 0;
        $cour['total_chapitres'] = 0;
    }
    
} catch (Exception $e) {
    $cours = [];
    error_log("Erreur récupération cours: " . $e->getMessage());
}

// Gestion des actions
$action = $_GET['action'] ?? 'list';
$chapitreId = $_GET['chapitre'] ?? null;
$leconId = $_GET['lecon'] ?? null;

$pageTitle = 'Cours - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <?php if ($action === 'list'): ?>
        <!-- Liste des cours -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Mes cours</h1>
                    <p class="text-slate-600 mt-2">Apprenez à votre rythme avec nos cours interactifs</p>
                </div>
                
                <!-- Filtre par type de permis -->
                <div class="flex items-center space-x-4">
                    <select class="input-field w-auto" onchange="window.location.href='?type=' + this.value">
                        <?php foreach (PERMIS_TYPES as $type => $description): ?>
                        <option value="<?php echo $type; ?>" <?php echo $userTypePermis === $type ? 'selected' : ''; ?>>
                            <?php echo Security::escapeOutput($description); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Statistiques rapides -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Cours disponibles</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo count($cours); ?></p>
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
                            <p class="text-sm text-slate-600">Cours terminés</p>
                            <p class="text-2xl font-bold text-slate-900">0</p>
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
                            <p class="text-sm text-slate-600">Progression moyenne</p>
                            <p class="text-2xl font-bold text-slate-900">0%</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des cours -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <?php foreach ($cours as $cour): ?>
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <h3 class="text-xl font-semibold text-slate-900 mb-2">
                                <?php echo Security::escapeOutput($cour['titre']); ?>
                            </h3>
                            <p class="text-slate-600 text-sm mb-4">
                                <?php echo Security::escapeOutput($cour['description']); ?>
                            </p>
                        </div>
                        <div class="ml-4">
                            <span class="badge badge-<?php echo $cour['niveau'] === 'debutant' ? 'success' : ($cour['niveau'] === 'intermediaire' ? 'warning' : 'error'); ?>">
                                <?php echo ucfirst($cour['niveau']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Progression -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between text-sm mb-2">
                            <span class="text-slate-600">Progression</span>
                            <span class="font-medium text-slate-900"><?php echo $cour['progression']; ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $cour['progression']; ?>%"></div>
                        </div>
                    </div>
                    
                    <!-- Statistiques -->
                    <div class="flex items-center justify-between text-sm text-slate-600 mb-6">
                        <div class="flex items-center space-x-4">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <?php echo $cour['duree_estimee']; ?> min
                            </span>
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <?php 
                                // Compter les chapitres réels
                                $totalCh = 0;
                                $sqlCh = "SELECT COUNT(*) as total FROM chapitres WHERE formation_id = ?";
                                $stmtCh = $db->query($sqlCh, [$cour['id']]);
                                $resCh = $stmtCh->fetch();
                                $totalCh = $resCh['total'];
                                
                                if ($totalCh == 0) {
                                    $sqlCh = "SELECT COUNT(*) as total FROM chapitres ch 
                                             JOIN cours_formations cf ON ch.formation_id = cf.id 
                                             WHERE cf.titre = ?";
                                    $stmtCh = $db->query($sqlCh, [$cour['titre']]);
                                    $resCh = $stmtCh->fetch();
                                    $totalCh = $resCh['total'];
                                }
                                echo "0/$totalCh";
                                ?> chapitres
                            </span>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex space-x-3">
                        <?php if ($cour['progression'] > 0): ?>
                        <a href="?action=cours&id=<?php echo $cour['id']; ?>" class="btn-primary flex-1 text-center">
                            Continuer
                        </a>
                        <?php else: ?>
                        <a href="?action=cours&id=<?php echo $cour['id']; ?>" class="btn-primary flex-1 text-center">
                            Commencer
                        </a>
                        <?php endif; ?>
                        
                        <button class="btn-outline px-4" onclick="toggleDetails(<?php echo $cour['id']; ?>)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Détails cachés -->
                    <div id="details-<?php echo $cour['id']; ?>" class="hidden mt-4 pt-4 border-t border-slate-200">
                        <h4 class="font-medium text-slate-900 mb-2">Contenu du cours :</h4>
                        <ul class="text-sm text-slate-600 space-y-1">
                            <li>• Introduction aux règles de base</li>
                            <li>• Signalisation routière</li>
                            <li>• Situations de conduite</li>
                            <li>• Quiz et exercices pratiques</li>
                        </ul>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <?php elseif ($action === 'cours' && isset($_GET['id'])): ?>
        <!-- Vue détaillée d'un cours -->
        <?php
        $coursId = (int)$_GET['id'];
        
        // Récupérer les vraies données du cours depuis la base de données
        require_once 'config/database.php';
        $db = Database::getInstance();
        
        // Récupérer le cours lui-même
        $sql = "SELECT * FROM cours WHERE id = ?";
        $stmt = $db->query($sql, [$coursId]);
        $coursDetails = $stmt->fetch();
        
        // Les chapitres sont liés aux formations, pas directement aux cours
        // Essayer avec formation_id = 1 pour tous les cours (données de démo)
        $formationId = 1; // Par défaut, tous les chapitres sont liés à la formation 1

        $sql = "SELECT ch.*, COUNT(l.id) as nb_lecons
                FROM chapitres ch
                LEFT JOIN lecons l ON ch.id = l.chapitre_id
                WHERE ch.formation_id = ? AND ch.actif = 1
                GROUP BY ch.id
                ORDER BY ch.ordre, ch.id";
        $stmt = $db->query($sql, [$formationId]);
        $chapitres = $stmt->fetchAll();
        
        // Progressions par défaut (à implémenter plus tard)
        $progressions = [];
        ?>
        
        <div class="mb-6">
            <nav class="flex items-center space-x-2 text-sm text-slate-600 mb-4">
                <a href="cours.php" class="hover:text-primary-600">Cours</a>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-slate-900">Détails du cours</span>
            </nav>
            
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">
                        <?php echo htmlspecialchars($coursDetails['titre'] ?? 'Chapitres du cours'); ?>
                    </h1>
                    <p class="text-slate-600 mt-2">
                        <?php echo htmlspecialchars($coursDetails['description'] ?? 'Progressez chapitre par chapitre'); ?>
                    </p>
                </div>
                <a href="cours.php" class="btn-outline">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Retour aux cours
                </a>
            </div>
        </div>
        
        <!-- Liste des chapitres -->
        <div class="space-y-6">
            <?php if (!empty($chapitres)): ?>
                <?php foreach ($chapitres as $index => $chapitre): ?>
                <?php $progression = $progressions[$chapitre['id']] ?? 0; ?>
                <div class="card hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-primary-500 rounded-xl flex items-center justify-center text-white font-bold text-lg">
                                <?php echo $index + 1; ?>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-slate-900">
                                    <?php echo htmlspecialchars($chapitre['titre'] ?? 'Chapitre ' . ($index + 1)); ?>
                                </h3>
                                <p class="text-slate-600 text-sm">
                                    <?php echo htmlspecialchars($chapitre['description'] ?? 'Pas de description disponible'); ?>
                                </p>
                                <?php if (isset($chapitre['nb_lecons']) && $chapitre['nb_lecons'] > 0): ?>
                                <p class="text-xs text-slate-500 mt-1">
                                    <i class="fas fa-book-open mr-1"></i>
                                    <?php echo $chapitre['nb_lecons']; ?> leçon<?php echo $chapitre['nb_lecons'] > 1 ? 's' : ''; ?>
                                    <?php if (isset($chapitre['duree_estimee']) && $chapitre['duree_estimee'] > 0): ?>
                                        • <?php echo $chapitre['duree_estimee']; ?> min
                                    <?php endif; ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <div class="text-right">
                                <div class="text-sm font-medium text-slate-900"><?php echo $progression; ?>%</div>
                                <div class="w-24 progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $progression; ?>%"></div>
                                </div>
                            </div>
                            
                            <a href="?action=chapitre&id=<?php echo $chapitre['id']; ?>" class="btn-primary">
                                <?php echo $progression >= 100 ? 'Revoir' : ($progression > 0 ? 'Continuer' : 'Commencer'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card text-center py-12">
                    <i class="fas fa-folder-open text-6xl text-slate-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun chapitre disponible</h3>
                    <p class="text-slate-500">Ce cours n'a pas encore de chapitres. Vérifiez plus tard ou contactez l'instructeur.</p>
                    <div class="mt-6">
                        <a href="cours.php" class="btn-primary">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Retour aux cours
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <?php elseif ($action === 'chapitre'): ?>
        <!-- Vue d'un chapitre -->
        <div class="mb-6">
            <nav class="flex items-center space-x-2 text-sm text-slate-600 mb-4">
                <a href="cours.php" class="hover:text-primary-600">Cours</a>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <a href="?action=cours&id=1" class="hover:text-primary-600">Cours détaillé</a>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-slate-900">Chapitre <?php echo $_GET['id']; ?></span>
            </nav>
            
            <h1 class="text-3xl font-bold text-slate-900 mb-2">
                Chapitre <?php echo $_GET['id']; ?> : Introduction au code de la route
            </h1>
            <p class="text-slate-600">Apprenez les bases essentielles du code de la route français</p>
        </div>
        
        <!-- Contenu du chapitre -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Contenu principal -->
            <div class="lg:col-span-2">
                <div class="card mb-6">
                    <div class="prose max-w-none">
                        <h2>Histoire du code de la route</h2>
                        <p>Le code de la route français trouve ses origines au début du XXe siècle avec l'essor de l'automobile. Les premières réglementations ont été mises en place pour organiser la circulation et assurer la sécurité de tous.</p>
                        
                        <h3>Principe de base</h3>
                        <p>Le code de la route repose sur des principes fondamentaux :</p>
                        <ul>
                            <li>La prudence et la courtoisie</li>
                            <li>Le respect des autres usagers</li>
                            <li>La priorité à droite</li>
                            <li>L'adaptation à la situation</li>
                        </ul>
                        
                        <div class="bg-primary-50 border border-primary-200 rounded-lg p-4 my-6">
                            <div class="flex items-start space-x-3">
                                <svg class="w-6 h-6 text-primary-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <div>
                                    <h4 class="font-semibold text-primary-900">À retenir</h4>
                                    <p class="text-primary-800 text-sm mt-1">Le code de la route s'applique à tous les usagers sans exception : piétons, cyclistes, automobilistes, motocyclistes.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Questions du chapitre -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Questions de révision</h3>
                    
                    <div class="space-y-6">
                        <div class="border border-slate-200 rounded-lg p-4">
                            <h4 class="font-medium text-slate-900 mb-3">Question 1 : Le code de la route s'applique à :</h4>
                            <div class="space-y-2">
                                <label class="flex items-center space-x-3 cursor-pointer hover:bg-slate-50 p-2 rounded">
                                    <input type="radio" name="q1" value="a" class="text-primary-600">
                                    <span>Uniquement aux automobilistes</span>
                                </label>
                                <label class="flex items-center space-x-3 cursor-pointer hover:bg-slate-50 p-2 rounded">
                                    <input type="radio" name="q1" value="b" class="text-primary-600">
                                    <span>Tous les usagers de la route</span>
                                </label>
                                <label class="flex items-center space-x-3 cursor-pointer hover:bg-slate-50 p-2 rounded">
                                    <input type="radio" name="q1" value="c" class="text-primary-600">
                                    <span>Seulement aux véhicules motorisés</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="flex justify-between">
                            <button class="btn-outline">Question précédente</button>
                            <button class="btn-primary">Valider la réponse</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Progression -->
                <div class="card">
                    <h3 class="font-semibold text-slate-900 mb-4">Progression</h3>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-sm mb-2">
                                <span>Chapitre terminé</span>
                                <span class="font-medium">75%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 75%"></div>
                            </div>
                        </div>
                        
                        <div class="text-sm text-slate-600">
                            <p>3 sur 4 leçons terminées</p>
                            <p>Temps estimé restant : 5 min</p>
                        </div>
                    </div>
                </div>
                
                <!-- Navigation -->
                <div class="card">
                    <h3 class="font-semibold text-slate-900 mb-4">Navigation</h3>
                    <div class="space-y-2">
                        <a href="#" class="block p-2 rounded hover:bg-slate-50 text-sm">
                            ✅ Leçon 1 : Introduction
                        </a>
                        <a href="#" class="block p-2 rounded hover:bg-slate-50 text-sm">
                            ✅ Leçon 2 : Principes de base
                        </a>
                        <a href="#" class="block p-2 rounded bg-primary-50 text-primary-700 text-sm font-medium">
                            📖 Leçon 3 : Questions pratiques
                        </a>
                        <a href="#" class="block p-2 rounded hover:bg-slate-50 text-sm text-slate-500">
                            ⏳ Leçon 4 : Évaluation
                        </a>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="card">
                    <h3 class="font-semibold text-slate-900 mb-4">Actions</h3>
                    <div class="space-y-3">
                        <button class="btn-secondary w-full">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/>
                            </svg>
                            Mode révision
                        </button>
                        <button class="btn-outline w-full">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.367 2.684 3 3 0 00-5.367-2.684z"/>
                            </svg>
                            Partager
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
    </div>
</main>

<script>
function toggleDetails(coursId) {
    const details = document.getElementById('details-' + coursId);
    details.classList.toggle('hidden');
}

// Animation des barres de progression
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-fill');
    
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.width = width;
        }, 500);
    });
});
</script>

<?php include 'views/layouts/footer.php'; ?>