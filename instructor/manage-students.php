<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté, sinon simuler une connexion pour le développement
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Jean Instructeur';
    $_SESSION['role'] = 'instructeur';
}

$userId = $_SESSION['user_id'];
$pageTitle = 'Gestion des Étudiants - I-Tatitra';
$showNavigation = true;

// Fonction helper pour échapper les sorties HTML
function escapeOutput($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$db = Database::getInstance();

// Récupérer les cours de l'instructeur
try {
    $sql = "SELECT id, titre FROM cours WHERE instructeur_id = ? ORDER BY titre";
    $stmt = $db->query($sql, [$userId]);
    $courses = $stmt->fetchAll();
} catch (Exception $e) {
    $courses = [];
    error_log("Erreur récupération cours: " . $e->getMessage());
}

// Récupérer le cours sélectionné
$selectedCourseId = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$searchTerm = isset($_GET['search']) ? htmlspecialchars($_GET['search'], ENT_QUOTES, 'UTF-8') : '';

// Récupérer les étudiants inscrits
$students = [];
$courseInfo = null;

if ($selectedCourseId > 0) {
    try {
        // Récupérer les infos du cours
        $sql = "SELECT * FROM cours WHERE id = ? AND instructeur_id = ?";
        $stmt = $db->query($sql, [$selectedCourseId, $userId]);
        $courseInfo = $stmt->fetch();
        
        if ($courseInfo) {
            // Récupérer les étudiants inscrits avec leur progression
            $sql = "SELECT 
                    u.id,
                    u.prenom,
                    u.nom,
                    u.email,
                    u.derniere_connexion,
                    ic.date_inscription,
                    ic.statut as inscription_status,
                    COALESCE(p.progression, 0) as progression,
                    COUNT(DISTINCT pl.lecon_id) as lecons_completees,
                    (SELECT COUNT(*) FROM lecons WHERE cours_id = ?) as total_lecons,
                    AVG(r.note) as moyenne_notes
                FROM inscriptions_cours ic
                JOIN utilisateurs u ON ic.utilisateur_id = u.id
                LEFT JOIN progressions p ON p.utilisateur_id = u.id AND p.cours_id = ic.cours_id
                LEFT JOIN progressions_lecons pl ON pl.utilisateur_id = u.id 
                    AND pl.lecon_id IN (SELECT id FROM lecons WHERE cours_id = ?)
                    AND pl.complete = 1
                LEFT JOIN resultats r ON r.utilisateur_id = u.id 
                    AND r.exam_id IN (SELECT id FROM exams WHERE cours_id = ?)
                WHERE ic.cours_id = ?";
                
            if ($searchTerm) {
                $sql .= " AND (u.prenom LIKE ? OR u.nom LIKE ? OR u.email LIKE ?)";
                $searchPattern = "%{$searchTerm}%";
                $params = [$selectedCourseId, $selectedCourseId, $selectedCourseId, $selectedCourseId, $searchPattern, $searchPattern, $searchPattern];
            } else {
                $params = [$selectedCourseId, $selectedCourseId, $selectedCourseId, $selectedCourseId];
            }
            
            $sql .= " GROUP BY u.id, ic.date_inscription ORDER BY u.nom, u.prenom";
            
            $stmt = $db->query($sql, $params);
            $students = $stmt->fetchAll();
        }
    } catch (Exception $e) {
        error_log("Erreur récupération étudiants: " . $e->getMessage());
    }
}

// Traitement des actions (désinscrire, envoyer message, etc.)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'remove_student':
            if (isset($_POST['student_id'])) {
                try {
                    $sql = "DELETE FROM inscriptions_cours WHERE utilisateur_id = ? AND cours_id = ?";
                    $db->query($sql, [intval($_POST['student_id']), $selectedCourseId]);
                    $_SESSION['success'] = "L'étudiant a été désinscrit avec succès.";
                } catch (Exception $e) {
                    $_SESSION['error'] = "Erreur lors de la désinscription.";
                }
                header("Location: manage-students.php?course_id=" . $selectedCourseId);
                exit();
            }
            break;
    }
}

include '../views/layouts/header.php';
?>

<main class="min-h-screen bg-gradient-to-b from-blue-50 to-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- En-tête -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Gestion des Étudiants</h1>
                    <p class="text-gray-600 mt-2">Gérez les étudiants inscrits à vos cours</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <button onclick="exportStudentList()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                        <i class="fas fa-download mr-2"></i>Exporter la liste
                    </button>
                </div>
            </div>
        </div>

        <!-- Sélection du cours et recherche -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <form method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Sélectionner un cours</label>
                    <select name="course_id" onchange="this.form.submit()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Choisir un cours --</option>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>" <?php echo $selectedCourseId == $course['id'] ? 'selected' : ''; ?>>
                            <?php echo escapeOutput($course['titre']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($selectedCourseId > 0): ?>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Rechercher un étudiant</label>
                    <div class="flex gap-2">
                        <input type="hidden" name="course_id" value="<?php echo $selectedCourseId; ?>">
                        <input type="text" name="search" value="<?php echo escapeOutput($searchTerm); ?>" 
                               placeholder="Nom, prénom ou email..." 
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($searchTerm): ?>
                        <a href="manage-students.php?course_id=<?php echo $selectedCourseId; ?>" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                            <i class="fas fa-times"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($selectedCourseId > 0 && $courseInfo): ?>
        <!-- Statistiques du cours -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <i class="fas fa-users text-2xl text-blue-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Total Étudiants</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count($students); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg">
                        <i class="fas fa-check-circle text-2xl text-green-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Actifs</p>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            $activeCount = count(array_filter($students, function($s) {
                                return $s['inscription_status'] === 'actif';
                            }));
                            echo $activeCount;
                            ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg">
                        <i class="fas fa-chart-line text-2xl text-yellow-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Progression Moy.</p>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            $avgProgress = $students ? array_sum(array_column($students, 'progression')) / count($students) : 0;
                            echo round($avgProgress) . '%';
                            ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <i class="fas fa-star text-2xl text-purple-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Note Moyenne</p>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            $avgGrade = 0;
                            $gradeCount = 0;
                            foreach ($students as $student) {
                                if ($student['moyenne_notes']) {
                                    $avgGrade += $student['moyenne_notes'];
                                    $gradeCount++;
                                }
                            }
                            echo $gradeCount > 0 ? round($avgGrade / $gradeCount, 1) . '/20' : 'N/A';
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des étudiants -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-900">
                    Étudiants inscrits - <?php echo escapeOutput($courseInfo['titre']); ?>
                </h2>
            </div>

            <?php if (empty($students)): ?>
            <div class="p-8 text-center">
                <i class="fas fa-user-graduate text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">Aucun étudiant inscrit à ce cours</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Étudiant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date inscription</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progression</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Leçons</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Note moyenne</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($students as $student): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-blue-400 to-indigo-600 flex items-center justify-center">
                                            <span class="text-white font-medium">
                                                <?php echo strtoupper(substr($student['prenom'], 0, 1) . substr($student['nom'], 0, 1)); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo escapeOutput($student['prenom'] . ' ' . $student['nom']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo escapeOutput($student['email']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('d/m/Y', strtotime($student['date_inscription'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2 mr-2">
                                        <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $student['progression']; ?>%"></div>
                                    </div>
                                    <span class="text-sm text-gray-600"><?php echo round($student['progression']); ?>%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $student['lecons_completees'] . '/' . $student['total_lecons']; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($student['moyenne_notes']): ?>
                                    <span class="text-sm font-medium <?php echo $student['moyenne_notes'] >= 10 ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo round($student['moyenne_notes'], 1); ?>/20
                                    </span>
                                <?php else: ?>
                                    <span class="text-sm text-gray-400">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php
                                $lastSeen = strtotime($student['derniere_connexion']);
                                $daysSince = floor((time() - $lastSeen) / 86400);
                                
                                if ($daysSince == 0) {
                                    echo '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Actif aujourd\'hui</span>';
                                } elseif ($daysSince <= 7) {
                                    echo '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Actif cette semaine</span>';
                                } else {
                                    echo '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">Inactif (' . $daysSince . 'j)</span>';
                                }
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <div class="flex space-x-2">
                                    <button onclick="viewStudentDetails(<?php echo $student['id']; ?>)" 
                                            class="text-blue-600 hover:text-blue-900" title="Voir détails">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="sendMessage(<?php echo $student['id']; ?>)" 
                                            class="text-green-600 hover:text-green-900" title="Envoyer message">
                                        <i class="fas fa-envelope"></i>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Êtes-vous sûr de vouloir désinscrire cet étudiant ?');">
                                        <input type="hidden" name="action" value="remove_student">
                                        <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900" title="Désinscrire">
                                            <i class="fas fa-user-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php elseif ($selectedCourseId > 0): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">
            <p>Ce cours n'existe pas ou vous n'avez pas les droits pour le gérer.</p>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-xl shadow-sm p-8 text-center">
            <i class="fas fa-graduation-cap text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">Sélectionnez un cours pour voir les étudiants inscrits</p>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Modal détails étudiant -->
<div id="studentDetailsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="bg-white rounded-xl max-w-2xl w-full p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Détails de l'étudiant</h3>
                <button onclick="closeStudentDetails()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="studentDetailsContent">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>
</div>

<script>
function viewStudentDetails(studentId) {
    // TODO: Charger les détails via AJAX
    document.getElementById('studentDetailsModal').classList.remove('hidden');
    document.getElementById('studentDetailsContent').innerHTML = '<p class="text-center py-4">Chargement...</p>';
}

function closeStudentDetails() {
    document.getElementById('studentDetailsModal').classList.add('hidden');
}

function sendMessage(studentId) {
    // Rediriger vers la page de messagerie avec l'ID de l'étudiant
    window.location.href = '../messages.php?recipient=' + studentId;
}

function exportStudentList() {
    const courseId = <?php echo $selectedCourseId; ?>;
    if (courseId > 0) {
        // TODO: Implémenter l'export CSV/Excel
        alert('Fonctionnalité d\'export en cours de développement');
    } else {
        alert('Veuillez d\'abord sélectionner un cours');
    }
}
</script>

<?php include '../views/layouts/footer.php'; ?>