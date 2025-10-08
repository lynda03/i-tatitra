<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../controllers/InstructorController.php';
require_once '../utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Vérifier le rôle instructeur
if ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    header('Location: ../student-dashboard.php');
    exit();
}

$courseId = $_GET['id'] ?? 0;
if (!$courseId) {
    header('Location: ../instructor-dashboard.php');
    exit();
}

$instructorController = new InstructorController();
$db = Database::getInstance();

// Vérifier que l'instructeur peut éditer ce cours
$sql = "SELECT * FROM cours WHERE id = ? AND (created_by = ? OR ? = 'admin')";
$stmt = $db->prepare($sql);
$stmt->execute([$courseId, $_SESSION['user_id'], $_SESSION['role']]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: ../instructor-dashboard.php');
    exit();
}

// Récupérer les chapitres et leçons
$sql = "SELECT * FROM chapitres WHERE cours_id = ? ORDER BY ordre";
$stmt = $db->prepare($sql);
$stmt->execute([$courseId]);
$chapitres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pour chaque chapitre, récupérer les leçons
foreach ($chapitres as &$chapitre) {
    $sql = "SELECT * FROM lecons WHERE chapitre_id = ? ORDER BY ordre";
    $stmt = $db->prepare($sql);
    $stmt->execute([$chapitre['id']]);
    $chapitre['lecons'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = 'Éditer le cours - I-Tatitra';
$showNavigation = true;

// Messages flash
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashType = $_SESSION['flash_type'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

include '../views/layouts/header.php';
?>

<main class="bg-slate-50 py-8">
    <div class="max-w-6xl mx-auto px-4">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900"><?php echo Security::escapeOutput($course['titre']); ?></h1>
                    <p class="text-slate-600 mt-2">Gérer le contenu de votre formation</p>
                </div>
                <div class="flex gap-3">
                    <a href="create-lesson.php?chapitre_id=<?php echo $chapitres[0]['id'] ?? ''; ?>&cours_id=<?php echo $courseId; ?>" class="btn-primary">
                        <i class="fas fa-plus mr-2"></i>Nouvelle leçon
                    </a>
                    <a href="../instructor-dashboard.php" class="btn-outline">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                </div>
            </div>
        </div>

        <!-- Messages flash -->
        <?php if ($flashMessage): ?>
        <div class="mb-6 p-4 rounded-lg <?php echo $flashType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800'; ?>">
            <div class="flex items-center">
                <i class="fas <?php echo $flashType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                <?php echo Security::escapeOutput($flashMessage); ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Sidebar - Informations du cours -->
            <div class="lg:col-span-1">
                <div class="card sticky top-8">
                    <h3 class="font-semibold text-slate-900 mb-4">Informations du cours</h3>

                    <?php if ($course['image_url']): ?>
                    <img src="../<?php echo Security::escapeOutput($course['image_url']); ?>"
                         alt="<?php echo Security::escapeOutput($course['titre']); ?>"
                         class="w-full h-32 object-cover rounded-lg mb-4">
                    <?php endif; ?>

                    <div class="space-y-3 text-sm">
                        <div>
                            <span class="font-medium text-slate-700">Type:</span>
                            <span class="text-slate-600"><?php echo Security::escapeOutput(PERMIS_TYPES[$course['type_permis']] ?? $course['type_permis']); ?></span>
                        </div>
                        <div>
                            <span class="font-medium text-slate-700">Niveau:</span>
                            <span class="text-slate-600"><?php echo Security::escapeOutput(ucfirst($course['niveau'])); ?></span>
                        </div>
                        <div>
                            <span class="font-medium text-slate-700">Durée estimée:</span>
                            <span class="text-slate-600"><?php echo $course['duree_estimee']; ?> min</span>
                        </div>
                        <div>
                            <span class="font-medium text-slate-700">Statut:</span>
                            <span class="<?php echo $course['actif'] ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo $course['actif'] ? 'Actif' : 'Inactif'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-200">
                        <h4 class="font-medium text-slate-900 mb-3">Actions rapides</h4>
                        <div class="space-y-2">
                            <button onclick="toggleCourseStatus()" class="w-full btn-secondary text-sm">
                                <i class="fas <?php echo $course['actif'] ? 'fa-eye-slash' : 'fa-eye'; ?> mr-2"></i>
                                <?php echo $course['actif'] ? 'Désactiver' : 'Activer'; ?>
                            </button>
                            <button onclick="previewCourse()" class="w-full btn-outline text-sm">
                                <i class="fas fa-external-link-alt mr-2"></i>Prévisualiser
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="lg:col-span-3">
                <!-- Chapitres et leçons -->
                <div class="space-y-6">
                    <?php foreach ($chapitres as $chapitre): ?>
                    <div class="card">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-slate-900">
                                <i class="fas fa-folder-open mr-2 text-indigo-600"></i>
                                <?php echo Security::escapeOutput($chapitre['titre']); ?>
                            </h3>
                            <div class="flex gap-2">
                                <button onclick="addLesson(<?php echo $chapitre['id']; ?>)" class="btn-secondary text-sm">
                                    <i class="fas fa-plus mr-2"></i>Ajouter leçon
                                </button>
                                <button onclick="editChapter(<?php echo $chapitre['id']; ?>)" class="btn-outline text-sm">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </div>
                        </div>

                        <?php if (!empty($chapitre['description'])): ?>
                        <p class="text-slate-600 mb-4"><?php echo Security::escapeOutput($chapitre['description']); ?></p>
                        <?php endif; ?>

                        <!-- Leçons -->
                        <?php if (!empty($chapitre['lecons'])): ?>
                        <div class="space-y-3">
                            <?php foreach ($chapitre['lecons'] as $lecon): ?>
                            <div class="border border-slate-200 rounded-lg p-4 hover:bg-slate-50 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center">
                                            <i class="fas <?php echo $lecon['type'] === 'video' ? 'fa-play' : ($lecon['type'] === 'quiz' ? 'fa-question-circle' : 'fa-file-text'); ?> text-indigo-600 text-xs"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-medium text-slate-900"><?php echo Security::escapeOutput($lecon['titre']); ?></h4>
                                            <p class="text-sm text-slate-500">
                                                <?php echo ucfirst($lecon['type']); ?> • <?php echo $lecon['duree_minutes']; ?> min
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <button onclick="editLesson(<?php echo $lecon['id']; ?>)" class="text-slate-400 hover:text-slate-600">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="duplicateLesson(<?php echo $lecon['id']; ?>)" class="text-slate-400 hover:text-slate-600">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <button onclick="deleteLesson(<?php echo $lecon['id']; ?>)" class="text-red-400 hover:text-red-600">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-8 text-slate-500">
                            <i class="fas fa-file-alt text-3xl mb-3"></i>
                            <p class="mb-3">Aucune leçon dans ce chapitre</p>
                            <button onclick="addLesson(<?php echo $chapitre['id']; ?>)" class="btn-primary">
                                <i class="fas fa-plus mr-2"></i>Créer la première leçon
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <!-- Ajouter un chapitre -->
                    <div class="card border-dashed border-slate-300">
                        <div class="text-center py-6">
                            <i class="fas fa-plus-circle text-3xl text-slate-400 mb-3"></i>
                            <p class="text-slate-600 mb-4">Ajouter un nouveau chapitre</p>
                            <button onclick="addChapter()" class="btn-secondary">
                                <i class="fas fa-plus mr-2"></i>Nouveau chapitre
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function addLesson(chapitreId) {
    window.location.href = `create-lesson.php?chapitre_id=${chapitreId}&cours_id=<?php echo $courseId; ?>`;
}

function editLesson(lessonId) {
    window.location.href = `edit-lesson.php?id=${lessonId}`;
}

function duplicateLesson(lessonId) {
    if (confirm('Voulez-vous dupliquer cette leçon ?')) {
        // Implémentation future
        alert('Fonctionnalité en cours de développement');
    }
}

function deleteLesson(lessonId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette leçon ?')) {
        // Implémentation future
        alert('Fonctionnalité en cours de développement');
    }
}

function addChapter() {
    const titre = prompt('Titre du nouveau chapitre :');
    if (titre && titre.trim()) {
        // Implémentation future
        alert('Fonctionnalité en cours de développement');
    }
}

function editChapter(chapitreId) {
    // Implémentation future
    alert('Fonctionnalité en cours de développement');
}

function toggleCourseStatus() {
    if (confirm('Voulez-vous modifier le statut de ce cours ?')) {
        // Implémentation future
        alert('Fonctionnalité en cours de développement');
    }
}

function previewCourse() {
    window.open(`../cours.php?action=cours&id=<?php echo $courseId; ?>`, '_blank');
}
</script>

<?php include '../views/layouts/footer.php'; ?>