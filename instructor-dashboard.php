<?php
// Gestion sécurisée des erreurs
require_once 'config/error_handler.php';
$errorHandler = getErrorHandler();

require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

// Démarrer la session et vérifier l'authentification
SessionManager::start();

// Vérifier le rôle instructeur (admin a aussi accès)
$userRole = SessionManager::getUserRole();
if ($userRole !== 'instructeur' && $userRole !== 'admin') {
    header('Location: student-dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$prenom = $_SESSION['prenom'] ?? 'Instructeur';

// Récupérer les statistiques
$stats = [
    'courses_created' => 0,
    'students_enrolled' => 0,
    'meetings_created' => 0,
    'unread_messages' => 0
];

$recent_courses = [];

try {
    $db = Database::getInstance();

    // Cours créés
    $sql = "SELECT COUNT(*) as count FROM cours WHERE created_by = ?";
    $stmt = $db->query($sql, [$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['courses_created'] = $result ? (int)$result['count'] : 0;

    // Étudiants inscrits
    try {
        $sql = "SELECT COUNT(DISTINCT ci.user_id) as count FROM cours_inscriptions ci JOIN cours c ON ci.cours_id = c.id WHERE c.created_by = ?";
        $stmt = $db->query($sql, [$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['students_enrolled'] = $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        $stats['students_enrolled'] = 0;
    }

    // Cours récents
    try {
        $sql = "SELECT c.*, COUNT(ci.user_id) as enrolled_count FROM cours c LEFT JOIN cours_inscriptions ci ON c.id = ci.cours_id WHERE c.created_by = ? GROUP BY c.id ORDER BY c.created_at DESC LIMIT 5";
        $stmt = $db->query($sql, [$user_id]);
        $recent_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $recent_courses = [];
    }

} catch (Exception $e) {
    $stats = ['courses_created' => 0, 'students_enrolled' => 0, 'meetings_created' => 0, 'unread_messages' => 0];
    $recent_courses = [];
}

// Variables pour le header
$pageTitle = "Dashboard Instructeur - I-Tatitra";
$showNavigation = true;

// Définir une variable pour indiquer qu'on veut le footer en bas
$stickyFooter = true;
include 'views/layouts/header.php';
?>

<!-- Dashboard Content -->
<div class="flex-1">
    <!-- Dashboard Header -->
    <div class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">
                            Bonjour, <?php echo htmlspecialchars($prenom); ?> !
                        </h1>
                        <p class="text-gray-600 mt-1">Gérez vos cours et suivez vos étudiants</p>
                    </div>
                    <div class="flex space-x-4">
                        <a href="instructor/create-course.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-plus mr-2"></i>Nouveau Cours
                        </a>
                        <a href="instructor/manage-meetings.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                            <i class="fas fa-video mr-2"></i>Réunions
                        </a>
                        <a href="messages.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-envelope mr-2"></i>Messages
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 py-8 bg-gray-50">
            <!-- Statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-full">
                            <i class="fas fa-book text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600">Cours créés</p>
                            <p class="text-2xl font-bold text-blue-600"><?php echo $stats['courses_created']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-full">
                            <i class="fas fa-users text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600">Étudiants</p>
                            <p class="text-2xl font-bold text-green-600"><?php echo $stats['students_enrolled']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-full">
                            <i class="fas fa-video text-purple-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600">Réunions</p>
                            <p class="text-2xl font-bold text-purple-600"><?php echo $stats['meetings_created']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-yellow-100 rounded-full">
                            <i class="fas fa-envelope text-yellow-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600">Messages</p>
                            <p class="text-2xl font-bold text-yellow-600"><?php echo $stats['unread_messages']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="bg-white rounded-lg shadow p-6 mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-6">Actions Rapides</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                    <a href="instructor/create-course.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-plus-circle text-indigo-600 text-2xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-900">Nouveau Cours</span>
                    </a>

                    <a href="instructor/manage-meetings.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-video text-purple-600 text-2xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-900">Réunions</span>
                    </a>

                    <a href="messages.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-envelope text-blue-600 text-2xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-900">Messages</span>
                    </a>

                    <a href="conference.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-users text-green-600 text-2xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-900">Conférence</span>
                    </a>

                    <a href="instructor/index.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-cog text-gray-600 text-2xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-900">Gestion</span>
                    </a>

                    <a href="instructor/analytics.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-chart-bar text-yellow-600 text-2xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-900">Analytics</span>
                    </a>
                </div>
            </div>

            <!-- Mes Cours -->
            <div class="bg-white rounded-lg shadow mb-8">
                <div class="p-6 border-b">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-semibold text-gray-900">Mes Cours</h2>
                        <a href="instructor/create-course.php" class="text-indigo-600 hover:text-indigo-800 text-sm">Créer un cours</a>
                    </div>
                </div>
                <div class="p-6">
                    <?php if (empty($recent_courses)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-book text-gray-300 text-6xl mb-4"></i>
                        <p class="text-xl text-gray-500 mb-4">Aucun cours créé</p>
                        <a href="instructor/create-course.php" class="bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-plus mr-2"></i>Créer votre premier cours
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($recent_courses as $course): ?>
                        <div class="border rounded-lg p-4 hover:shadow-md transition">
                            <?php if (!empty($course['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>"
                                 alt="<?php echo htmlspecialchars($course['titre']); ?>"
                                 class="w-full h-32 object-cover rounded-lg mb-4">
                            <?php endif; ?>

                            <h3 class="font-semibold text-gray-900 mb-2">
                                <?php echo htmlspecialchars($course['titre'] ?? 'Titre non défini'); ?>
                            </h3>

                            <p class="text-sm text-gray-600 mb-3">
                                <?php echo htmlspecialchars(substr($course['description'] ?? '', 0, 100)); ?>...
                            </p>

                            <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                                <span><i class="fas fa-users mr-1"></i><?php echo $course['enrolled_count'] ?? 0; ?> étudiants</span>
                                <span><i class="fas fa-calendar mr-1"></i><?php echo isset($course['created_at']) ? date('d/m/Y', strtotime($course['created_at'])) : 'Date inconnue'; ?></span>
                            </div>

                            <div class="flex space-x-2">
                                <a href="instructor/edit-course.php?id=<?php echo $course['id']; ?>"
                                   class="flex-1 bg-indigo-600 text-white text-center py-2 px-4 rounded hover:bg-indigo-700 transition">
                                    <i class="fas fa-edit mr-1"></i>Modifier
                                </a>
                                <a href="cours.php?action=cours&id=<?php echo $course['id']; ?>"
                                   class="flex-1 bg-gray-600 text-white text-center py-2 px-4 rounded hover:bg-gray-700 transition">
                                    <i class="fas fa-eye mr-1"></i>Voir
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>