<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'models/Cours.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();
$coursModel = new Cours();

// Récupérer les filtres
$category = $_GET['category'] ?? '';
$level = $_GET['level'] ?? '';
$search = $_GET['search'] ?? '';

// Récupérer tous les cours
$allCourses = $coursModel->getAll();

// Filtrer les cours
$courses = array_filter($allCourses, function($course) use ($category, $level, $search) {
    if ($category && $course['categorie'] != $category) return false;
    if ($level && $course['niveau'] != $level) return false;
    if ($search && stripos($course['titre'], $search) === false && stripos($course['description'], $search) === false) return false;
    return $course['statut'] == 'publie';
});

// Récupérer les statistiques pour chaque cours
foreach ($courses as &$course) {
    $course['enrolled_count'] = $coursModel->getEnrolledCount($course['id']);
    $course['rating'] = $coursModel->getAverageRating($course['id']);
    
    // Vérifier si l'utilisateur est inscrit
    $checkSql = "SELECT id FROM inscriptions WHERE user_id = ? AND formation_id = ?";
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare($checkSql);
    $stmt->execute([$userId, $course['id']]);
    $course['is_enrolled'] = $stmt->fetch() ? true : false;
}

$pageTitle = 'Catalogue des formations - I-Tatitra';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="icon" type="image/jpeg" href="assets/images/logo.jpg">
</head>
<body class="bg-gray-100">
    <?php include 'views/layouts/header.php'; ?>
    
    <div class="container mx-auto px-4 py-8">
        <!-- En-tête -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Catalogue des formations</h1>
            <p class="text-gray-600">Découvrez nos formations pour maîtriser le code de la route et la conduite</p>
        </div>
        
        <!-- Filtres -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Recherche -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Rechercher</label>
                    <input type="text" name="search" value="<?php echo Security::escapeOutput($search); ?>"
                           placeholder="Titre ou description..."
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500">
                </div>
                
                <!-- Catégorie -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                    <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500">
                        <option value="">Toutes les catégories</option>
                        <option value="code_route" <?php echo $category == 'code_route' ? 'selected' : ''; ?>>Code de la route</option>
                        <option value="conduite" <?php echo $category == 'conduite' ? 'selected' : ''; ?>>Conduite pratique</option>
                        <option value="securite" <?php echo $category == 'securite' ? 'selected' : ''; ?>>Sécurité routière</option>
                        <option value="mecanique" <?php echo $category == 'mecanique' ? 'selected' : ''; ?>>Mécanique de base</option>
                        <option value="eco_conduite" <?php echo $category == 'eco_conduite' ? 'selected' : ''; ?>>Éco-conduite</option>
                    </select>
                </div>
                
                <!-- Niveau -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Niveau</label>
                    <select name="level" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500">
                        <option value="">Tous les niveaux</option>
                        <option value="debutant" <?php echo $level == 'debutant' ? 'selected' : ''; ?>>Débutant</option>
                        <option value="intermediaire" <?php echo $level == 'intermediaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                        <option value="avance" <?php echo $level == 'avance' ? 'selected' : ''; ?>>Avancé</option>
                    </select>
                </div>
                
                <!-- Bouton de recherche -->
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-search mr-2"></i>
                        Filtrer
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Liste des cours -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($courses as $course): ?>
            <div class="bg-white rounded-lg shadow-sm hover:shadow-lg transition-shadow">
                <!-- Image du cours -->
                <div class="h-48 bg-gray-200 rounded-t-lg overflow-hidden">
                    <?php if ($course['image_url']): ?>
                    <img src="<?php echo Security::escapeOutput($course['image_url']); ?>" 
                         alt="<?php echo Security::escapeOutput($course['titre']); ?>"
                         class="w-full h-full object-cover">
                    <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-indigo-400 to-indigo-600">
                        <i class="fas fa-graduation-cap text-white text-4xl"></i>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Contenu -->
                <div class="p-6">
                    <!-- Badges -->
                    <div class="flex items-center gap-2 mb-3">
                        <span class="px-2 py-1 bg-indigo-100 text-indigo-800 text-xs rounded-full">
                            <?php 
                            $categoryLabels = [
                                'code_route' => 'Code de la route',
                                'conduite' => 'Conduite',
                                'securite' => 'Sécurité',
                                'mecanique' => 'Mécanique',
                                'eco_conduite' => 'Éco-conduite'
                            ];
                            echo $categoryLabels[$course['categorie']] ?? $course['categorie'];
                            ?>
                        </span>
                        <span class="px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded-full">
                            <?php echo ucfirst($course['niveau']); ?>
                        </span>
                    </div>
                    
                    <!-- Titre -->
                    <h3 class="font-bold text-lg text-gray-900 mb-2">
                        <?php echo Security::escapeOutput($course['titre']); ?>
                    </h3>
                    
                    <!-- Description -->
                    <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                        <?php echo Security::escapeOutput(substr($course['description'], 0, 100)); ?>...
                    </p>
                    
                    <!-- Statistiques -->
                    <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                        <div>
                            <i class="fas fa-clock mr-1"></i>
                            <?php echo $course['duree_heures']; ?>h
                        </div>
                        <div>
                            <i class="fas fa-users mr-1"></i>
                            <?php echo $course['enrolled_count']; ?> inscrits
                        </div>
                        <div>
                            <i class="fas fa-star text-yellow-400 mr-1"></i>
                            <?php echo number_format($course['rating'], 1); ?>
                        </div>
                    </div>
                    
                    <!-- Prix et action -->
                    <div class="flex items-center justify-between">
                        <div>
                            <?php if ($course['prix'] > 0): ?>
                            <span class="text-2xl font-bold text-gray-900"><?php echo number_format($course['prix'], 0, ',', ' '); ?></span>
                            <span class="text-sm text-gray-500">Ar</span>
                            <?php else: ?>
                            <span class="text-xl font-bold text-green-600">Gratuit</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($course['is_enrolled']): ?>
                        <a href="/I-Tatitra/course-view.php?id=<?php echo $course['id']; ?>" 
                           class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-play mr-1"></i>
                            Continuer
                        </a>
                        <?php else: ?>
                        <button onclick="enrollCourse(<?php echo $course['id']; ?>)" 
                                class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-plus mr-1"></i>
                            S'inscrire
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($courses)): ?>
        <div class="text-center py-12">
            <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-600 text-lg">Aucune formation trouvée</p>
            <p class="text-gray-500 mt-2">Essayez de modifier vos critères de recherche</p>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'views/layouts/footer.php'; ?>
    
    <script>
        function enrollCourse(courseId) {
            if (confirm('Voulez-vous vous inscrire à cette formation ?')) {
                fetch('/I-Tatitra/api/courses/enroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        course_id: courseId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = `/I-Tatitra/course-view.php?id=${courseId}`;
                    } else {
                        alert(data.message || 'Erreur lors de l\'inscription');
                    }
                });
            }
        }
    </script>
</body>
</html>
