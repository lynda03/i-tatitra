<?php
session_start();
require_once 'config/database.php';

// Vérifier l'authentification et le rôle
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin')) {
    header('Location: login.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

// Récupérer les statistiques globales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT a.id) as total_assignments,
        COUNT(DISTINCT CASE WHEN a.is_published = 1 THEN a.id END) as published_assignments,
        COUNT(DISTINCT s.id) as total_submissions,
        COUNT(DISTINCT CASE WHEN s.status = 'submitted' THEN s.id END) as pending_grading,
        COUNT(DISTINCT CASE WHEN s.status = 'graded' THEN s.id END) as graded_submissions,
        AVG(CASE WHEN s.status = 'graded' THEN s.score END) as average_score
    FROM assignments a
    LEFT JOIN assignment_submissions s ON a.id = s.assignment_id
    WHERE a.instructor_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les devoirs de l'instructeur
$stmt = $pdo->prepare("
    SELECT 
        a.*, 
        l.titre as lesson_title,
        f.nom as course_name,
        COUNT(DISTINCT s.student_id) as submission_count,
        COUNT(DISTINCT CASE WHEN s.status = 'submitted' THEN s.id END) as pending_count,
        COUNT(DISTINCT CASE WHEN s.status = 'graded' THEN s.id END) as graded_count,
        AVG(CASE WHEN s.status = 'graded' THEN s.score END) as average_score,
        MIN(CASE WHEN s.status = 'graded' THEN s.score END) as min_score,
        MAX(CASE WHEN s.status = 'graded' THEN s.score END) as max_score
    FROM assignments a
    JOIN lecons l ON a.lesson_id = l.id
    JOIN chapitres ch ON l.chapitre_id = ch.id
    JOIN formations f ON ch.formation_id = f.id
    LEFT JOIN assignment_submissions s ON a.id = s.assignment_id
    WHERE a.instructor_id = ?
    GROUP BY a.id
    ORDER BY a.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les soumissions récentes à noter
$stmt = $pdo->prepare("
    SELECT 
        s.*,
        a.title as assignment_title,
        u.nom as student_name,
        u.email as student_email,
        f.nom as course_name
    FROM assignment_submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN users u ON s.student_id = u.id
    JOIN lecons l ON a.lesson_id = l.id
    JOIN chapitres ch ON l.chapitre_id = ch.id
    JOIN formations f ON ch.formation_id = f.id
    WHERE a.instructor_id = ? AND s.status = 'submitted'
    ORDER BY s.submitted_at DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$recentSubmissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Devoirs - Instructeur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- En-tête avec bouton de création -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-tasks mr-3 text-purple-600"></i>
                    Gestion des Devoirs
                </h1>
                <a href="create-assignment.php" 
                   class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 flex items-center">
                    <i class="fas fa-plus mr-2"></i>Créer un Devoir
                </a>
            </div>

            <!-- Cartes de statistiques -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Total Devoirs</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_assignments'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-clipboard-list text-3xl text-blue-500"></i>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Publiés</p>
                            <p class="text-2xl font-bold text-green-600"><?php echo $stats['published_assignments'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-eye text-3xl text-green-500"></i>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Soumissions</p>
                            <p class="text-2xl font-bold text-purple-600"><?php echo $stats['total_submissions'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-paper-plane text-3xl text-purple-500"></i>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">À Noter</p>
                            <p class="text-2xl font-bold text-orange-600"><?php echo $stats['pending_grading'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-hourglass-half text-3xl text-orange-500"></i>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Notés</p>
                            <p class="text-2xl font-bold text-teal-600"><?php echo $stats['graded_submissions'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-check-circle text-3xl text-teal-500"></i>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Moyenne</p>
                            <p class="text-2xl font-bold text-indigo-600">
                                <?php echo isset($stats['average_score']) ? round($stats['average_score'], 1) . '%' : 'N/A'; ?>
                            </p>
                        </div>
                        <i class="fas fa-chart-line text-3xl text-indigo-500"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Soumissions récentes à noter -->
        <?php if (!empty($recentSubmissions)): ?>
        <div class="bg-white rounded-lg shadow-md mb-8">
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold text-gray-800">
                    <i class="fas fa-clock mr-2 text-orange-500"></i>
                    Soumissions en Attente de Notation
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Étudiant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Devoir</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cours</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Soumis le</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recentSubmissions as $submission): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($submission['student_name']); ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo htmlspecialchars($submission['student_email']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    <?php echo htmlspecialchars($submission['assignment_title']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">
                                    <?php echo htmlspecialchars($submission['course_name']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo date('d/m/Y H:i', strtotime($submission['submitted_at'])); ?>
                                </div>
                                <?php 
                                $daysAgo = floor((time() - strtotime($submission['submitted_at'])) / 86400);
                                if ($daysAgo > 3): ?>
                                    <div class="text-xs text-red-600">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        Il y a <?php echo $daysAgo; ?> jours
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($submission['is_late']): ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">
                                        <i class="fas fa-clock mr-1"></i>En retard
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check mr-1"></i>À temps
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <a href="grade-submission.php?id=<?php echo $submission['id']; ?>" 
                                   class="text-white bg-blue-600 hover:bg-blue-700 px-3 py-1 rounded transition duration-200">
                                    <i class="fas fa-edit mr-1"></i>Noter
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($stats['pending_grading'] > 10): ?>
            <div class="p-4 border-t">
                <a href="all-submissions.php?status=pending" class="text-blue-600 hover:text-blue-700 text-sm">
                    Voir toutes les soumissions en attente (<?php echo $stats['pending_grading']; ?>) →
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <!-- Liste des devoirs -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-800">
                        <i class="fas fa-list mr-2 text-purple-500"></i>
                        Tous vos Devoirs
                    </h2>
                    <div class="flex space-x-2">
                        <select id="filterCourse" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                            <option value="">Tous les cours</option>
                            <?php 
                            $courses = [];
                            foreach ($assignments as $assignment) {
                                if (!isset($courses[$assignment['course_id']])) {
                                    $courses[$assignment['course_id']] = $assignment['course_name'];
                                }
                            }
                            foreach ($courses as $id => $name): ?>
                                <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterStatus" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                            <option value="">Tous les statuts</option>
                            <option value="published">Publié</option>
                            <option value="draft">Brouillon</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Titre</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cours / Leçon</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Soumissions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Moyenne</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Limite</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($assignments as $assignment): ?>
                        <tr class="hover:bg-gray-50" data-course="<?php echo $assignment['course_id']; ?>" 
                            data-status="<?php echo $assignment['is_published'] ? 'published' : 'draft'; ?>">
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($assignment['title']); ?>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Type: <?php echo htmlspecialchars($assignment['type']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    <?php echo htmlspecialchars($assignment['course_name']); ?>
                                </div>
                                <div class="text-xs text-gray-500">
                                    Leçon: <?php echo htmlspecialchars($assignment['lesson_title']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <i class="fas fa-users mr-1"></i>
                                    <?php echo $assignment['submission_count']; ?> soumissions
                                </div>
                                <?php if ($assignment['submission_count'] > 0): ?>
                                <div class="text-xs text-gray-500">
                                    <?php 
                                    $submissionRate = round(($assignment['submission_count'] / 30) * 100); // Assuming 30 students
                                    ?>
                                    Taux: <?php echo $submissionRate; ?>%
                                </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($assignment['submission_count'] > 0): ?>
                                    <div class="flex items-center">
                                        <div class="flex-1 bg-gray-200 rounded-full h-2 mr-2">
                                            <?php 
                                            $gradingProgress = $assignment['graded_count'] > 0 
                                                ? round(($assignment['graded_count'] / $assignment['submission_count']) * 100) 
                                                : 0;
                                            ?>
                                            <div class="bg-green-500 h-2 rounded-full" 
                                                 style="width: <?php echo $gradingProgress; ?>%"></div>
                                        </div>
                                        <span class="text-xs text-gray-600">
                                            <?php echo $assignment['graded_count']; ?>/<?php echo $assignment['submission_count']; ?>
                                        </span>
                                    </div>
                                    <?php if ($assignment['pending_count'] > 0): ?>
                                    <div class="text-xs text-orange-600 mt-1">
                                        <i class="fas fa-exclamation-circle mr-1"></i>
                                        <?php echo $assignment['pending_count']; ?> en attente
                                    </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">Aucune soumission</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($assignment['average_score'] !== null): ?>
                                    <div class="text-sm font-medium">
                                        <?php 
                                        $scoreColor = $assignment['average_score'] >= 70 ? 'text-green-600' : 
                                                     ($assignment['average_score'] >= 50 ? 'text-yellow-600' : 'text-red-600');
                                        ?>
                                        <span class="<?php echo $scoreColor; ?>">
                                            <?php echo round($assignment['average_score'], 1); ?>%
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        Min: <?php echo round($assignment['min_score'], 0); ?>% | 
                                        Max: <?php echo round($assignment['max_score'], 0); ?>%
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($assignment['due_date']): ?>
                                    <?php
                                    $dueDate = strtotime($assignment['due_date']);
                                    $now = time();
                                    $isPast = $dueDate < $now;
                                    $daysLeft = floor(($dueDate - $now) / 86400);
                                    ?>
                                    <div class="text-sm <?php echo $isPast ? 'text-red-600' : 'text-gray-900'; ?>">
                                        <?php echo date('d/m/Y', $dueDate); ?>
                                    </div>
                                    <div class="text-xs <?php echo $isPast ? 'text-red-500' : ($daysLeft <= 3 ? 'text-orange-500' : 'text-gray-500'); ?>">
                                        <?php 
                                        if ($isPast) {
                                            echo '<i class="fas fa-times-circle mr-1"></i>Expiré';
                                        } elseif ($daysLeft == 0) {
                                            echo '<i class="fas fa-clock mr-1"></i>Aujourd\'hui';
                                        } elseif ($daysLeft == 1) {
                                            echo '<i class="fas fa-clock mr-1"></i>Demain';
                                        } else {
                                            echo '<i class="fas fa-calendar mr-1"></i>Dans ' . $daysLeft . ' jours';
                                        }
                                        ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">Pas de limite</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($assignment['is_published']): ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>Publié
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        <i class="fas fa-file mr-1"></i>Brouillon
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <?php if ($assignment['submission_count'] > 0): ?>
                                    <a href="view-submissions.php?assignment_id=<?php echo $assignment['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900" title="Voir les soumissions">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="edit-assignment.php?id=<?php echo $assignment['id']; ?>" 
                                       class="text-yellow-600 hover:text-yellow-900" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button onclick="deleteAssignment(<?php echo $assignment['id']; ?>)" 
                                            class="text-red-600 hover:text-red-900" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="fas fa-trash text-red-600"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-2">Confirmer la suppression</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">
                        Êtes-vous sûr de vouloir supprimer ce devoir ? Cette action est irréversible et supprimera également toutes les soumissions associées.
                    </p>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="confirmDelete" 
                            class="px-4 py-2 bg-red-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-300">
                        Supprimer
                    </button>
                    <button id="cancelDelete" 
                            class="mt-3 px-4 py-2 bg-white text-gray-700 text-base font-medium rounded-md w-full shadow-sm border border-gray-300 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-300">
                        Annuler
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Filtrage des devoirs
        document.getElementById('filterCourse').addEventListener('change', filterAssignments);
        document.getElementById('filterStatus').addEventListener('change', filterAssignments);

        function filterAssignments() {
            const courseFilter = document.getElementById('filterCourse').value;
            const statusFilter = document.getElementById('filterStatus').value;
            const rows = document.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const courseMatch = !courseFilter || row.dataset.course === courseFilter;
                const statusMatch = !statusFilter || row.dataset.status === statusFilter;
                
                if (courseMatch && statusMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Suppression de devoir
        let assignmentToDelete = null;

        function deleteAssignment(id) {
            assignmentToDelete = id;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        document.getElementById('confirmDelete').addEventListener('click', function() {
            if (assignmentToDelete) {
                fetch('delete-assignment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: assignmentToDelete })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur lors de la suppression du devoir');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erreur lors de la suppression du devoir');
                });
            }
            document.getElementById('deleteModal').classList.add('hidden');
        });

        document.getElementById('cancelDelete').addEventListener('click', function() {
            assignmentToDelete = null;
            document.getElementById('deleteModal').classList.add('hidden');
        });

        // Graphique de performance (si nécessaire)
        // Chart.js peut être utilisé ici pour afficher des graphiques de performance
    </script>
</body>
</html>
