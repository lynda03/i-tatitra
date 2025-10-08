<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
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

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$userName = $_SESSION['prenom'] . ' ' . $_SESSION['nom'];

// Créer la table des réunions si elle n'existe pas
try {
    $sql = "CREATE TABLE IF NOT EXISTS meetings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        instructor_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        meeting_id VARCHAR(100) NOT NULL UNIQUE,
        scheduled_at DATETIME,
        duration_minutes INT DEFAULT 60,
        max_participants INT DEFAULT 50,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->query($sql);
} catch (Exception $e) {
    error_log("Erreur création table meetings: " . $e->getMessage());
}

$error = '';
$success = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'create_meeting':
                try {
                    $title = trim($_POST['title'] ?? '');
                    $description = trim($_POST['description'] ?? '');
                    $scheduledAt = $_POST['scheduled_at'] ?? null;
                    $duration = intval($_POST['duration_minutes'] ?? 60);
                    $maxParticipants = intval($_POST['max_participants'] ?? 50);

                    if (empty($title)) {
                        $error = 'Le titre est obligatoire';
                    } else {
                        // Générer un ID de réunion unique
                        $meetingId = 'instructor-' . $userId . '-' . time() . '-' . bin2hex(random_bytes(4));

                        $sql = "INSERT INTO meetings (instructor_id, title, description, meeting_id, scheduled_at, duration_minutes, max_participants)
                                VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $db->prepare($sql);
                        $stmt->execute([
                            $userId,
                            $title,
                            $description,
                            $meetingId,
                            $scheduledAt,
                            $duration,
                            $maxParticipants
                        ]);

                        $success = 'Réunion créée avec succès';
                    }
                } catch (Exception $e) {
                    $error = 'Erreur lors de la création de la réunion';
                    error_log("Erreur create_meeting: " . $e->getMessage());
                }
                break;

            case 'delete_meeting':
                try {
                    $meetingDbId = intval($_POST['meeting_db_id'] ?? 0);
                    $sql = "DELETE FROM meetings WHERE id = ? AND instructor_id = ?";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([$meetingDbId, $userId]);
                    $success = 'Réunion supprimée';
                } catch (Exception $e) {
                    $error = 'Erreur lors de la suppression';
                }
                break;
        }
    } else {
        $error = 'Token de sécurité invalide';
    }
}

// Récupérer les réunions de l'instructeur
$sql = "SELECT * FROM meetings WHERE instructor_id = ? ORDER BY created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute([$userId]);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Gestion des Réunions - I-Tatitra';
$showNavigation = true;

include '../views/layouts/header.php';
?>

<main class="bg-slate-50 py-8">
    <div class="max-w-6xl mx-auto px-4">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Gestion des Réunions</h1>
                    <p class="text-slate-600 mt-2">Créez et gérez vos réunions en ligne</p>
                </div>
                <a href="../instructor-dashboard.php" class="btn-outline">
                    <i class="fas fa-arrow-left mr-2"></i>Retour
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?php echo Security::escapeOutput($error); ?></span>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <i class="fas fa-check-circle"></i>
            <span><?php echo Security::escapeOutput($success); ?></span>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Formulaire de création -->
            <div class="lg:col-span-1">
                <div class="card sticky top-8">
                    <h2 class="text-xl font-semibold text-slate-900 mb-4">
                        <i class="fas fa-plus-circle mr-2 text-indigo-600"></i>
                        Nouvelle Réunion
                    </h2>

                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="create_meeting">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

                        <div>
                            <label class="label">
                                Titre <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="title"
                                   required
                                   class="input-field"
                                   placeholder="Ex: Cours sur les priorités">
                        </div>

                        <div>
                            <label class="label">Description</label>
                            <textarea name="description"
                                      rows="3"
                                      class="input-field"
                                      placeholder="Décrivez le contenu de la réunion..."></textarea>
                        </div>

                        <div>
                            <label class="label">Date et heure prévue</label>
                            <input type="datetime-local"
                                   name="scheduled_at"
                                   class="input-field">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="label">Durée (min)</label>
                                <input type="number"
                                       name="duration_minutes"
                                       value="60"
                                       min="15"
                                       max="240"
                                       class="input-field">
                            </div>
                            <div>
                                <label class="label">Max participants</label>
                                <input type="number"
                                       name="max_participants"
                                       value="50"
                                       min="1"
                                       max="100"
                                       class="input-field">
                            </div>
                        </div>

                        <button type="submit" class="w-full btn-primary">
                            <i class="fas fa-plus mr-2"></i>Créer la réunion
                        </button>
                    </form>
                </div>
            </div>

            <!-- Liste des réunions -->
            <div class="lg:col-span-2">
                <div class="card">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-semibold text-slate-900">Mes Réunions</h2>
                        <span class="text-sm text-slate-500"><?php echo count($meetings); ?> réunion(s)</span>
                    </div>

                    <?php if (empty($meetings)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-video text-4xl text-slate-300 mb-4"></i>
                        <p class="text-slate-500 text-lg">Aucune réunion créée</p>
                        <p class="text-slate-400 text-sm">Utilisez le formulaire ci-contre pour créer votre première réunion</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($meetings as $meeting): ?>
                        <div class="border border-slate-200 rounded-lg p-4 hover:bg-slate-50 transition-colors">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-slate-900"><?php echo Security::escapeOutput($meeting['title']); ?></h3>
                                    <?php if ($meeting['description']): ?>
                                    <p class="text-slate-600 text-sm mt-1"><?php echo Security::escapeOutput($meeting['description']); ?></p>
                                    <?php endif; ?>

                                    <div class="flex items-center space-x-4 mt-3 text-sm text-slate-500">
                                        <div class="flex items-center">
                                            <i class="fas fa-clock mr-1"></i>
                                            <?php if ($meeting['scheduled_at']): ?>
                                            <?php echo date('d/m/Y H:i', strtotime($meeting['scheduled_at'])); ?>
                                            <?php else: ?>
                                            Non programmée
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex items-center">
                                            <i class="fas fa-stopwatch mr-1"></i>
                                            <?php echo $meeting['duration_minutes']; ?> min
                                        </div>
                                        <div class="flex items-center">
                                            <i class="fas fa-users mr-1"></i>
                                            Max <?php echo $meeting['max_participants']; ?>
                                        </div>
                                    </div>

                                    <!-- ID de réunion -->
                                    <div class="mt-3 p-2 bg-slate-100 rounded border">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <span class="text-xs text-slate-600 font-medium">ID de réunion:</span>
                                                <span class="font-mono text-sm" id="meeting-id-<?php echo $meeting['id']; ?>"><?php echo Security::escapeOutput($meeting['meeting_id']); ?></span>
                                            </div>
                                            <button onclick="copyMeetingId('<?php echo $meeting['meeting_id']; ?>', <?php echo $meeting['id']; ?>)" class="text-xs text-indigo-600 hover:text-indigo-700">
                                                <i class="fas fa-copy mr-1"></i>Copier
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2 ml-4">
                                    <button onclick="startMeeting('<?php echo Security::escapeOutput($meeting['meeting_id']); ?>')"
                                            class="btn-primary text-sm">
                                        <i class="fas fa-video mr-1"></i>Démarrer
                                    </button>
                                    <button onclick="deleteMeeting(<?php echo $meeting['id']; ?>)"
                                            class="text-red-600 hover:text-red-700 p-2">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function startMeeting(meetingId) {
    const jitsiUrl = `https://meet.jit.si/${meetingId}`;
    window.open(jitsiUrl, '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
}

function copyMeetingId(meetingId, dbId) {
    navigator.clipboard.writeText(meetingId).then(function() {
        // Feedback visuel
        const button = event.target.closest('button');
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-check mr-1"></i>Copié!';
        button.classList.add('text-green-600');

        setTimeout(function() {
            button.innerHTML = originalText;
            button.classList.remove('text-green-600');
            button.classList.add('text-indigo-600');
        }, 2000);
    }).catch(function() {
        alert('ID de réunion: ' + meetingId);
    });
}

function deleteMeeting(meetingDbId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette réunion ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_meeting">
            <input type="hidden" name="meeting_db_id" value="${meetingDbId}">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../views/layouts/footer.php'; ?>