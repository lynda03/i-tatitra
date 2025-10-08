<?php
session_start();
require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté et est un instructeur ou admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['INSTRUCTEUR', 'ADMIN'])) {
    header('Location: login.php');
    exit();
}

$pdo = Database::getInstance()->getConnection();
$instructor_id = $_SESSION['user_id'];
$assignment_id = $_GET['assignment_id'] ?? null;

if (!$assignment_id) {
    header('Location: instructor-assignments.php');
    exit();
}

// Récupérer les détails du devoir
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        l.titre as lesson_title,
        f.nom as course_name
    FROM assignments a
    JOIN lecons l ON a.lesson_id = l.id
    JOIN chapitres ch ON l.chapitre_id = ch.id
    JOIN formations f ON ch.formation_id = f.id
    WHERE a.id = ? AND a.instructor_id = ?
");
$stmt->execute([$assignment_id, $instructor_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    header('Location: instructor-assignments.php');
    exit();
}

// Récupérer toutes les soumissions
$stmt = $pdo->prepare("
    SELECT 
        s.*,
        u.nom as student_name,
        u.email as student_email,
        DATEDIFF(s.submitted_at, a.due_date) as days_late
    FROM assignment_submissions s
    JOIN users u ON s.student_id = u.id
    JOIN assignments a ON s.assignment_id = a.id
    WHERE s.assignment_id = ?
    ORDER BY s.status ASC, s.submitted_at DESC
");
$stmt->execute([$assignment_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$total_submissions = count($submissions);
$graded_count = count(array_filter($submissions, fn($s) => $s['status'] === 'graded'));
$pending_count = $total_submissions - $graded_count;
$average_score = $graded_count > 0 
    ? array_sum(array_column(array_filter($submissions, fn($s) => $s['status'] === 'graded'), 'score')) / $graded_count 
    : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Noter les soumissions - <?= htmlspecialchars($assignment['title']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <a href="instructor-assignments.php" class="text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Retour aux devoirs
                    </a>
                </div>
                <div class="text-sm text-gray-600">
                    <i class="fas fa-user-circle mr-1"></i>
                    <?= htmlspecialchars($_SESSION['nom'] ?? 'Instructeur') ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">
                Noter les soumissions
            </h1>
            <div class="text-gray-600">
                <p class="font-medium text-lg mb-2"><?= htmlspecialchars($assignment['title']) ?></p>
                <div class="flex flex-wrap gap-4 text-sm">
                    <span><i class="fas fa-book mr-1"></i> <?= htmlspecialchars($assignment['course_name']) ?></span>
                    <span><i class="fas fa-layer-group mr-1"></i> <?= htmlspecialchars($assignment['lesson_title']) ?></span>
                    <span><i class="fas fa-calendar mr-1"></i> Date limite: <?= date('d/m/Y', strtotime($assignment['due_date'])) ?></span>
                    <span><i class="fas fa-star mr-1"></i> Score max: <?= $assignment['max_score'] ?> points</span>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total soumissions</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_submissions ?></p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-lg">
                        <i class="fas fa-paper-plane text-blue-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">En attente</p>
                        <p class="text-2xl font-bold text-yellow-600"><?= $pending_count ?></p>
                    </div>
                    <div class="bg-yellow-100 p-3 rounded-lg">
                        <i class="fas fa-clock text-yellow-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Notées</p>
                        <p class="text-2xl font-bold text-green-600"><?= $graded_count ?></p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-lg">
                        <i class="fas fa-check text-green-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Moyenne</p>
                        <p class="text-2xl font-bold text-purple-600">
                            <?= $average_score > 0 ? round($average_score, 1) : 'N/A' ?>
                        </p>
                    </div>
                    <div class="bg-purple-100 p-3 rounded-lg">
                        <i class="fas fa-chart-bar text-purple-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des soumissions -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <?php if (empty($submissions)): ?>
                <div class="p-8 text-center">
                    <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-500">Aucune soumission pour ce devoir</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Étudiant
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date de soumission
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Statut
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Note
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($submissions as $submission): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= htmlspecialchars($submission['student_name']) ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?= htmlspecialchars($submission['student_email']) ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">
                                            <?= date('d/m/Y H:i', strtotime($submission['submitted_at'])) ?>
                                        </div>
                                        <?php if ($submission['days_late'] > 0): ?>
                                            <div class="text-xs text-red-600">
                                                <?= $submission['days_late'] ?> jour<?= $submission['days_late'] > 1 ? 's' : '' ?> de retard
                                            </div>
                                        <?php elseif ($submission['days_late'] == 0): ?>
                                            <div class="text-xs text-green-600">
                                                À temps
                                            </div>
                                        <?php else: ?>
                                            <div class="text-xs text-blue-600">
                                                <?= abs($submission['days_late']) ?> jour<?= abs($submission['days_late']) > 1 ? 's' : '' ?> en avance
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($submission['status'] === 'graded'): ?>
                                            <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">
                                                Noté
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">
                                                En attente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($submission['status'] === 'graded'): ?>
                                            <span class="text-lg font-bold <?= $submission['score'] >= $assignment['pass_score'] ? 'text-green-600' : 'text-red-600' ?>">
                                                <?= $submission['score'] ?>/<?= $assignment['max_score'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-400">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <button 
                                            onclick="viewSubmission(<?= $submission['id'] ?>)"
                                            class="text-indigo-600 hover:text-indigo-900 mr-3">
                                            <i class="fas fa-eye"></i> Voir
                                        </button>
                                        <button 
                                            onclick="gradeSubmission(<?= $submission['id'] ?>)"
                                            class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-edit"></i> Noter
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de notation -->
    <div id="gradeModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Noter la soumission</h3>
                <form id="gradeForm">
                    <input type="hidden" id="submission_id" name="submission_id">
                    
                    <div class="mb-4">
                        <label for="score" class="block text-sm font-medium text-gray-700 mb-2">
                            Note (sur <?= $assignment['max_score'] ?> points)
                        </label>
                        <input 
                            type="number" 
                            id="score" 
                            name="score" 
                            min="0" 
                            max="<?= $assignment['max_score'] ?>" 
                            step="0.5"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="feedback" class="block text-sm font-medium text-gray-700 mb-2">
                            Feedback (optionnel)
                        </label>
                        <textarea 
                            id="feedback" 
                            name="feedback" 
                            rows="4"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            placeholder="Commentaires pour l'étudiant..."></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button 
                            type="button"
                            onclick="closeGradeModal()"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </button>
                        <button 
                            type="submit"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                            Enregistrer la note
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function viewSubmission(id) {
            window.location.href = `view-submission.php?id=${id}`;
        }

        function gradeSubmission(id) {
            document.getElementById('submission_id').value = id;
            document.getElementById('gradeModal').classList.remove('hidden');
        }

        function closeGradeModal() {
            document.getElementById('gradeModal').classList.add('hidden');
            document.getElementById('gradeForm').reset();
        }

        document.getElementById('gradeForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('api/assignments/grade.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Note enregistrée avec succès!');
                    window.location.reload();
                } else {
                    alert('Erreur: ' + result.message);
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert('Une erreur est survenue');
            }
        });
    </script>
</body>
</html>
