<?php
session_start();
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'models/Cours.php';
require_once 'utils/Security.php';

// Vérifier l'authentification et le rôle instructeur
SessionManager::requireAuth();
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'instructor')) {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Mes Cours - I-Tatitra';
$showNavigation = true;

// Récupérer les cours de l'instructeur
try {
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    // Récupérer les cours créés par l'instructeur
    $sql = "SELECT c.*, 
            (SELECT COUNT(*) FROM cours_inscriptions WHERE cours_id = c.id) as nb_etudiants,
            (SELECT COUNT(*) FROM chapitres WHERE formation_id = c.id) as nb_chapitres,
            (SELECT COUNT(*) FROM lecons l JOIN chapitres ch ON l.chapitre_id = ch.id WHERE ch.formation_id = c.id) as nb_lecons
            FROM cours c 
            WHERE c.instructeur_id = ? 
            ORDER BY c.created_at DESC";
    
    $stmt = $db->query($sql, [$userId]);
    $mesCours = $stmt->fetchAll();
    
} catch (Exception $e) {
    $mesCours = [];
    error_log("Erreur récupération des cours: " . $e->getMessage());
}

include 'views/layouts/header.php';
?>

<!-- Mes Cours Content -->
<div class="flex-1 bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Mes Cours</h1>
                    <p class="text-slate-600 mt-2">Gérez vos formations et suivez vos étudiants</p>
                </div>
                <a href="instructor/create-course.php" class="btn-primary">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Créer un cours
                </a>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Cours créés</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo count($mesCours); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Étudiants</p>
                        <p class="text-2xl font-bold text-slate-900">
                            <?php 
                            $totalEtudiants = 0;
                            foreach ($mesCours as $cours) {
                                $totalEtudiants += $cours['nb_etudiants'];
                            }
                            echo $totalEtudiants;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Quiz créés</p>
                        <p class="text-2xl font-bold text-slate-900">0</p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-rose-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">À corriger</p>
                        <p class="text-2xl font-bold text-slate-900">0</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des cours -->
        <?php if (empty($mesCours)): ?>
        <div class="card text-center py-12">
            <svg class="w-24 h-24 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <h3 class="text-xl font-semibold text-slate-900 mb-2">Aucun cours créé</h3>
            <p class="text-slate-600 mb-6">Commencez par créer votre premier cours</p>
            <a href="instructor/create-course.php" class="btn-primary inline-flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                </svg>
                Créer votre premier cours
            </a>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($mesCours as $cours): ?>
            <div class="card hover:shadow-xl transition-shadow duration-300">
                <?php if (!empty($cours['image_url'])): ?>
                <img src="<?php echo Security::escapeOutput($cours['image_url']); ?>" 
                     alt="<?php echo Security::escapeOutput($cours['titre']); ?>"
                     class="w-full h-48 object-cover rounded-t-xl">
                <?php else: ?>
                <div class="w-full h-48 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-t-xl flex items-center justify-center">
                    <svg class="w-20 h-20 text-white opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <?php endif; ?>
                
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-2">
                        <?php echo Security::escapeOutput($cours['titre']); ?>
                    </h3>
                    <p class="text-sm text-slate-600 mb-4 line-clamp-2">
                        <?php echo Security::escapeOutput($cours['description'] ?? 'Aucune description'); ?>
                    </p>
                    
                    <div class="flex items-center justify-between text-sm text-slate-500 mb-4">
                        <span><i class="fas fa-users mr-1"></i> <?php echo $cours['nb_etudiants']; ?> étudiants</span>
                        <span><i class="fas fa-book-open mr-1"></i> <?php echo $cours['nb_chapitres']; ?> chapitres</span>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 text-xs rounded-full <?php echo $cours['statut'] === 'publie' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'; ?>">
                            <?php echo ucfirst($cours['statut'] ?? 'brouillon'); ?>
                        </span>
                        <div class="flex space-x-2">
                            <a href="instructor/edit-course.php?id=<?php echo $cours['id']; ?>" 
                               class="text-indigo-600 hover:text-indigo-700" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="instructor/course-students.php?id=<?php echo $cours['id']; ?>" 
                               class="text-emerald-600 hover:text-emerald-700" title="Étudiants">
                                <i class="fas fa-users"></i>
                            </a>
                            <button onclick="deleteCourse(<?php echo $cours['id']; ?>)" 
                                    class="text-red-600 hover:text-red-700" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function deleteCourse(courseId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce cours ?')) {
        // TODO: Implémenter la suppression
        console.log('Supprimer le cours ' + courseId);
    }
}
</script>

<?php include 'views/layouts/footer.php'; ?>