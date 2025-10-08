<?php
session_start();
require_once 'config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$assignmentId = $_GET['id'] ?? null;
if (!$assignmentId) {
    header('Location: assignments.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

// Récupérer les détails du devoir
$stmt = $pdo->prepare("
    SELECT a.*, l.titre as lesson_title, c.nom as course_name,
           u.nom as instructor_name,
           (SELECT COUNT(*) FROM assignment_submissions 
            WHERE assignment_id = a.id AND student_id = ? AND status != 'draft') as attempts_used
    FROM assignments a
    JOIN lecons l ON a.lesson_id = l.id
    JOIN cours c ON l.cours_id = c.id
    JOIN users u ON a.instructor_id = u.id
    WHERE a.id = ? AND a.is_published = 1
");
$stmt->execute([$_SESSION['user_id'], $assignmentId]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    $_SESSION['error'] = "Devoir non trouvé";
    header('Location: assignments.php');
    exit;
}

// Vérifier si l'étudiant est inscrit au cours
$stmt = $pdo->prepare("
    SELECT 1 FROM cours_inscriptions ci
    JOIN lecons l ON l.cours_id = ci.cours_id
    WHERE ci.user_id = ? AND l.id = ?
");
$stmt->execute([$_SESSION['user_id'], $assignment['lesson_id']]);
if (!$stmt->fetch()) {
    $_SESSION['error'] = "Vous n'êtes pas inscrit à ce cours";
    header('Location: assignments.php');
    exit;
}

// Récupérer une soumission existante (brouillon)
$stmt = $pdo->prepare("
    SELECT * FROM assignment_submissions
    WHERE assignment_id = ? AND student_id = ? AND status = 'draft'
");
$stmt->execute([$assignmentId, $_SESSION['user_id']]);
$draftSubmission = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les fichiers déjà uploadés
$uploadedFiles = [];
if ($draftSubmission) {
    $stmt = $pdo->prepare("
        SELECT * FROM submission_files WHERE submission_id = ?
    ");
    $stmt->execute([$draftSubmission['id']]);
    $uploadedFiles = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calculer le temps restant
$now = new DateTime();
$dueDate = new DateTime($assignment['due_date']);
$isOverdue = $now > $dueDate;
$timeLeft = $now->diff($dueDate);

$allowedTypes = json_decode($assignment['allowed_file_types'], true) ?? ['pdf', 'docx'];
$rubric = json_decode($assignment['rubric'], true) ?? [];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soumettre Devoir - <?php echo htmlspecialchars($assignment['title']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- En-tête -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h1 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-file-upload mr-3 text-blue-600"></i>
                        Soumettre le Devoir
                    </h1>
                    <a href="assignments.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-600">Cours:</span>
                        <span class="font-medium ml-2"><?php echo htmlspecialchars($assignment['course_name']); ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">Leçon:</span>
                        <span class="font-medium ml-2"><?php echo htmlspecialchars($assignment['lesson_title']); ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">Instructeur:</span>
                        <span class="font-medium ml-2"><?php echo htmlspecialchars($assignment['instructor_name']); ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">Tentatives:</span>
                        <span class="font-medium ml-2">
                            <?php echo $assignment['attempts_used']; ?>/<?php echo $assignment['max_attempts']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statut et date limite -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-lg font-semibold mb-4">
                    <i class="fas fa-clock mr-2 text-orange-500"></i>
                    Date Limite
                </h2>
                
                <?php if ($isOverdue): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4">
                        <p class="font-bold">Date limite dépassée!</p>
                        <p>Le devoir était dû le <?php echo $dueDate->format('d/m/Y à H:i'); ?></p>
                        <?php if ($assignment['allow_late_submission']): ?>
                            <p class="mt-2">Les soumissions en retard sont acceptées avec une pénalité de <?php echo $assignment['late_penalty_percent']; ?>%</p>
                        <?php else: ?>
                            <p class="mt-2 text-red-800 font-semibold">Les soumissions en retard ne sont pas acceptées.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4">
                        <p class="font-bold">Temps restant</p>
                        <p class="text-2xl font-bold mt-2">
                            <?php 
                            if ($timeLeft->days > 0) {
                                echo $timeLeft->days . " jour(s) " . $timeLeft->h . " heure(s)";
                            } elseif ($timeLeft->h > 0) {
                                echo $timeLeft->h . " heure(s) " . $timeLeft->i . " minute(s)";
                            } else {
                                echo $timeLeft->i . " minute(s)";
                            }
                            ?>
                        </p>
                        <p class="mt-2">Date limite: <?php echo $dueDate->format('d/m/Y à H:i'); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Instructions -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-lg font-semibold mb-4">
                    <i class="fas fa-list-ol mr-2 text-green-500"></i>
                    Instructions
                </h2>
                <div class="prose max-w-none">
                    <?php echo nl2br(htmlspecialchars($assignment['instructions'])); ?>
                </div>
            </div>

            <!-- Rubrique de notation -->
            <?php if (!empty($rubric)): ?>
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-lg font-semibold mb-4">
                    <i class="fas fa-tasks mr-2 text-purple-500"></i>
                    Critères de Notation
                </h2>
                <div class="space-y-2">
                    <?php 
                    $totalPoints = 0;
                    foreach ($rubric as $criterion): 
                        $totalPoints += $criterion['points'];
                    ?>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span><?php echo htmlspecialchars($criterion['name']); ?></span>
                            <span class="font-semibold text-blue-600"><?php echo $criterion['points']; ?> points</span>
                        </div>
                    <?php endforeach; ?>
                    <div class="flex justify-between items-center p-3 bg-blue-50 rounded font-semibold">
                        <span>Total</span>
                        <span class="text-blue-600"><?php echo $totalPoints; ?> points</span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Formulaire de soumission -->
            <form id="submissionForm" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" value="<?php echo $assignmentId; ?>">
                
                <!-- Zone de texte -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-4">
                        <i class="fas fa-edit mr-2 text-indigo-500"></i>
                        Votre Réponse
                    </h2>
                    <textarea name="submission_text" rows="10" 
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              placeholder="Entrez votre réponse ici..."><?php echo htmlspecialchars($draftSubmission['submission_text'] ?? ''); ?></textarea>
                    <div class="mt-2 text-sm text-gray-600">
                        <i class="fas fa-info-circle mr-1"></i>
                        Votre travail est sauvegardé automatiquement toutes les 30 secondes
                    </div>
                </div>

                <!-- Upload de fichiers -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-4">
                        <i class="fas fa-paperclip mr-2 text-orange-500"></i>
                        Fichiers Joints
                    </h2>
                    
                    <div class="mb-4">
                        <p class="text-sm text-gray-600 mb-2">
                            Types acceptés: <?php echo implode(', ', array_map('strtoupper', $allowedTypes)); ?>
                            | Taille max: <?php echo ($assignment['max_file_size'] / 1048576); ?> MB
                        </p>
                        <input type="file" name="files[]" multiple accept="<?php echo implode(',', array_map(fn($t) => '.'.$t, $allowedTypes)); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <!-- Fichiers déjà uploadés -->
                    <?php if (!empty($uploadedFiles)): ?>
                    <div class="border-t pt-4">
                        <h3 class="font-medium mb-2">Fichiers déjà uploadés:</h3>
                        <div class="space-y-2">
                            <?php foreach ($uploadedFiles as $file): ?>
                                <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                                    <div class="flex items-center">
                                        <i class="fas fa-file mr-2 text-gray-500"></i>
                                        <span><?php echo htmlspecialchars($file['file_name']); ?></span>
                                        <span class="text-sm text-gray-500 ml-2">
                                            (<?php echo round($file['file_size'] / 1024, 2); ?> KB)
                                        </span>
                                    </div>
                                    <button type="button" onclick="removeFile(<?php echo $file['id']; ?>)" 
                                            class="text-red-500 hover:text-red-700">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Actions -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-save mr-1"></i>
                            Dernière sauvegarde: <span id="lastSave">Jamais</span>
                        </div>
                        
                        <div class="flex gap-3">
                            <button type="button" onclick="saveAsDraft()" 
                                    class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                                <i class="fas fa-save mr-2"></i>Sauvegarder le brouillon
                            </button>
                            
                            <?php if (!$isOverdue || $assignment['allow_late_submission']): ?>
                                <?php if ($assignment['attempts_used'] < $assignment['max_attempts']): ?>
                                    <button type="button" onclick="submitAssignment()" 
                                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                        <i class="fas fa-paper-plane mr-2"></i>Soumettre le devoir
                                    </button>
                                <?php else: ?>
                                    <button type="button" disabled
                                            class="px-6 py-2 bg-gray-400 text-white rounded-lg cursor-not-allowed">
                                        <i class="fas fa-times-circle mr-2"></i>Tentatives épuisées
                                    </button>
                                <?php endif; ?>
                            <?php else: ?>
                                <button type="button" disabled
                                        class="px-6 py-2 bg-red-400 text-white rounded-lg cursor-not-allowed">
                                    <i class="fas fa-clock mr-2"></i>Date limite dépassée
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        let autoSaveTimer;
        
        // Auto-save toutes les 30 secondes
        function startAutoSave() {
            autoSaveTimer = setInterval(() => {
                saveAsDraft(true);
            }, 30000);
        }
        
        function saveAsDraft(isAuto = false) {
            const formData = new FormData(document.getElementById('submissionForm'));
            formData.append('action', 'save');
            
            fetch('/api/assignments/submit-assignment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('lastSave').textContent = new Date().toLocaleTimeString();
                    if (!isAuto) {
                        alert('Brouillon sauvegardé avec succès');
                    }
                } else {
                    if (!isAuto) {
                        alert('Erreur: ' + data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                if (!isAuto) {
                    alert('Erreur lors de la sauvegarde');
                }
            });
        }
        
        function submitAssignment() {
            if (!confirm('Êtes-vous sûr de vouloir soumettre ce devoir? Cette action est définitive.')) {
                return;
            }
            
            const formData = new FormData(document.getElementById('submissionForm'));
            formData.append('action', 'submit');
            
            fetch('/api/assignments/submit-assignment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Devoir soumis avec succès!');
                    window.location.href = '/assignments.php';
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de la soumission');
            });
        }
        
        function removeFile(fileId) {
            if (confirm('Voulez-vous vraiment supprimer ce fichier?')) {
                // Implémenter la suppression de fichier
                fetch('/api/assignments/remove-file.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ file_id: fileId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }
        
        // Démarrer l'auto-save
        startAutoSave();
        
        // Nettoyer l'interval quand on quitte la page
        window.addEventListener('beforeunload', () => {
            clearInterval(autoSaveTimer);
        });
    </script>
</body>
</html>
