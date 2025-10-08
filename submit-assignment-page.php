<?php
session_start();
require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté et est un étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'APPRENANT') {
    header('Location: login.php');
    exit();
}

$assignment_id = $_GET['id'] ?? 0;
if (!$assignment_id) {
    header('Location: student-assignments.php');
    exit();
}

$pdo = Database::getInstance()->getConnection();
$student_id = $_SESSION['user_id'];

// Récupérer les détails du devoir
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        l.titre as lesson_title,
        f.nom as course_name,
        s.id as submission_id,
        s.content as submission_content,
        s.file_path,
        s.status as submission_status,
        s.score,
        s.feedback,
        s.submitted_at,
        DATEDIFF(a.due_date, NOW()) as days_remaining
    FROM assignments a
    JOIN lecons l ON a.lesson_id = l.id
    JOIN chapitres ch ON l.chapitre_id = ch.id
    JOIN formations f ON ch.formation_id = f.id
    LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = ?
    WHERE a.id = ? AND a.is_published = 1
");
$stmt->execute([$student_id, $assignment_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    header('Location: student-assignments.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soumettre le devoir - <?= htmlspecialchars($assignment['title']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <a href="student-assignments.php" class="text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Retour aux devoirs
                    </a>
                </div>
                <div class="text-sm text-gray-600">
                    <i class="fas fa-user-circle mr-1"></i>
                    <?= htmlspecialchars($_SESSION['nom'] ?? 'Étudiant') ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">
                <?= htmlspecialchars($assignment['title']) ?>
            </h1>
            <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                <span>
                    <i class="fas fa-book mr-1"></i>
                    <?= htmlspecialchars($assignment['course_name']) ?>
                </span>
                <span>
                    <i class="fas fa-layer-group mr-1"></i>
                    <?= htmlspecialchars($assignment['lesson_title']) ?>
                </span>
                <span>
                    <i class="fas fa-calendar mr-1"></i>
                    Date limite: <?= date('d/m/Y H:i', strtotime($assignment['due_date'])) ?>
                </span>
                <?php if ($assignment['days_remaining'] !== null && $assignment['days_remaining'] >= 0): ?>
                    <span class="text-indigo-600 font-medium">
                        <?= $assignment['days_remaining'] ?> jour<?= $assignment['days_remaining'] > 1 ? 's' : '' ?> restant<?= $assignment['days_remaining'] > 1 ? 's' : '' ?>
                    </span>
                <?php elseif ($assignment['days_remaining'] < 0): ?>
                    <span class="text-red-600 font-medium">
                        En retard de <?= abs($assignment['days_remaining']) ?> jour<?= abs($assignment['days_remaining']) > 1 ? 's' : '' ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Instructions -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">
                <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                Instructions
            </h2>
            <div class="prose prose-sm text-gray-600">
                <?= nl2br(htmlspecialchars($assignment['description'])) ?>
            </div>
            <?php if ($assignment['instructions']): ?>
                <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                    <p class="text-sm text-blue-800">
                        <?= nl2br(htmlspecialchars($assignment['instructions'])) ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Détails du devoir -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">
                <i class="fas fa-chart-bar text-purple-600 mr-2"></i>
                Détails de l'évaluation
            </h2>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Score maximum</p>
                    <p class="text-xl font-bold text-gray-900"><?= $assignment['max_score'] ?> points</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Score de passage</p>
                    <p class="text-xl font-bold text-green-600"><?= $assignment['pass_score'] ?> points</p>
                </div>
            </div>
        </div>

        <?php if ($assignment['submission_id']): ?>
            <!-- Soumission existante -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">
                    <i class="fas fa-check-circle text-green-600 mr-2"></i>
                    Votre soumission
                </h2>
                <div class="mb-4">
                    <p class="text-sm text-gray-500 mb-1">Soumis le</p>
                    <p class="font-medium"><?= date('d/m/Y à H:i', strtotime($assignment['submitted_at'])) ?></p>
                </div>
                <?php if ($assignment['submission_content']): ?>
                    <div class="mb-4">
                        <p class="text-sm text-gray-500 mb-1">Votre réponse</p>
                        <div class="p-4 bg-gray-50 rounded-lg">
                            <?= nl2br(htmlspecialchars($assignment['submission_content'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($assignment['file_path']): ?>
                    <div class="mb-4">
                        <p class="text-sm text-gray-500 mb-1">Fichier soumis</p>
                        <a href="<?= htmlspecialchars($assignment['file_path']) ?>" class="text-indigo-600 hover:text-indigo-800">
                            <i class="fas fa-file mr-1"></i>
                            Voir le fichier
                        </a>
                    </div>
                <?php endif; ?>
                <?php if ($assignment['submission_status'] === 'graded'): ?>
                    <div class="mt-4 p-4 bg-indigo-50 rounded-lg">
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-medium">Note obtenue</span>
                            <span class="text-2xl font-bold <?= $assignment['score'] >= $assignment['pass_score'] ? 'text-green-600' : 'text-red-600' ?>">
                                <?= $assignment['score'] ?>/<?= $assignment['max_score'] ?>
                            </span>
                        </div>
                        <?php if ($assignment['feedback']): ?>
                            <div class="mt-2">
                                <p class="text-sm font-medium text-gray-700 mb-1">Feedback de l'instructeur:</p>
                                <p class="text-sm text-gray-600"><?= nl2br(htmlspecialchars($assignment['feedback'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="mt-4 p-4 bg-yellow-50 rounded-lg">
                        <p class="text-sm text-yellow-800">
                            <i class="fas fa-clock mr-1"></i>
                            Votre soumission est en attente de notation
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Formulaire de soumission -->
            <form id="submissionForm" class="bg-white rounded-lg shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-edit text-indigo-600 mr-2"></i>
                    Soumettre votre travail
                </h2>
                
                <div class="mb-6">
                    <label for="content" class="block text-sm font-medium text-gray-700 mb-2">
                        Votre réponse <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        id="content" 
                        name="content" 
                        rows="10" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        placeholder="Écrivez votre réponse ici..."
                        required></textarea>
                </div>

                <div class="mb-6">
                    <label for="file" class="block text-sm font-medium text-gray-700 mb-2">
                        Fichier joint (optionnel)
                    </label>
                    <input 
                        type="file" 
                        id="file" 
                        name="file" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        accept=".pdf,.doc,.docx,.txt,.zip,.rar">
                    <p class="text-xs text-gray-500 mt-1">
                        Formats acceptés: PDF, DOC, DOCX, TXT, ZIP, RAR (Max: 10MB)
                    </p>
                </div>

                <div class="flex justify-between">
                    <button 
                        type="button"
                        onclick="saveDraft()"
                        class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        Sauvegarder le brouillon
                    </button>
                    <button 
                        type="submit"
                        class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Soumettre le devoir
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        document.getElementById('submissionForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('assignment_id', '<?= $assignment_id ?>');
            formData.append('content', document.getElementById('content').value);
            
            const fileInput = document.getElementById('file');
            if (fileInput.files[0]) {
                formData.append('file', fileInput.files[0]);
            }
            
            try {
                const response = await fetch('api/assignments/submit.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Devoir soumis avec succès!');
                    window.location.reload();
                } else {
                    alert('Erreur: ' + result.message);
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert('Une erreur est survenue lors de la soumission');
            }
        });

        function saveDraft() {
            const content = document.getElementById('content').value;
            localStorage.setItem('assignment_draft_<?= $assignment_id ?>', content);
            alert('Brouillon sauvegardé localement!');
        }

        // Charger le brouillon s'il existe
        window.addEventListener('load', function() {
            const draft = localStorage.getItem('assignment_draft_<?= $assignment_id ?>');
            if (draft && document.getElementById('content')) {
                document.getElementById('content').value = draft;
            }
        });
    </script>
</body>
</html>
