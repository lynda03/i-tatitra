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

$chapitreId = $_GET['chapitre_id'] ?? 0;
$coursId = $_GET['cours_id'] ?? 0;

if (!$chapitreId || !$coursId) {
    header('Location: ../instructor-dashboard.php');
    exit();
}

$instructorController = new InstructorController();
$db = Database::getInstance();

// Récupérer les informations du cours et chapitre
$sql = "SELECT c.*, ch.titre as chapitre_titre
        FROM cours c
        JOIN chapitres ch ON c.id = ch.cours_id
        WHERE c.id = ? AND ch.id = ? AND (c.created_by = ? OR ? = 'admin')";
$stmt = $db->prepare($sql);
$stmt->execute([$coursId, $chapitreId, $_SESSION['user_id'], $_SESSION['role']]);
$courseData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$courseData) {
    header('Location: ../instructor-dashboard.php');
    exit();
}

$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_lesson') {

    // Vérification CSRF
    if (!Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de sécurité invalide';
    } else {
        $result = $instructorController->createLesson($_POST, $_FILES);

        if ($result['success']) {
            $_SESSION['flash_message'] = $result['message'];
            $_SESSION['flash_type'] = 'success';
            header('Location: edit-course.php?id=' . $coursId);
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Créer une leçon - I-Tatitra';
$showNavigation = true;

include '../views/layouts/header.php';
?>

<style>
    .file-upload-zone {
        border: 2px dashed #cbd5e1;
        transition: all 0.3s ease;
        min-height: 100px;
    }
    .file-upload-zone:hover,
    .file-upload-zone.dragover {
        border-color: #4f46e5;
        background-color: #f8fafc;
    }
    .media-preview {
        max-width: 100%;
        max-height: 200px;
    }
</style>

<main class="bg-slate-50 py-8">
    <div class="max-w-4xl mx-auto px-4">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Créer une nouvelle leçon</h1>
                    <p class="text-slate-600 mt-2">
                        Cours: <span class="font-semibold"><?php echo Security::escapeOutput($courseData['titre']); ?></span> |
                        Chapitre: <span class="font-semibold"><?php echo Security::escapeOutput($courseData['chapitre_titre']); ?></span>
                    </p>
                </div>
                <a href="edit-course.php?id=<?php echo $coursId; ?>" class="btn-outline">
                    <i class="fas fa-arrow-left mr-2"></i>Retour au cours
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

        <!-- Formulaire -->
        <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="action" value="create_lesson">
            <input type="hidden" name="chapitre_id" value="<?php echo $chapitreId; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

            <!-- Informations de base -->
            <div class="card">
                <h2 class="text-xl font-semibold mb-4">Informations de base</h2>

                <div class="grid md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="label">
                            Titre de la leçon <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="titre"
                               required
                               class="input-field"
                               placeholder="Ex: Les panneaux de signalisation"
                               value="<?php echo Security::escapeOutput($_POST['titre'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="label">Type de leçon</label>
                        <select name="type" class="input-field" id="lessonType">
                            <option value="texte" <?php echo ($_POST['type'] ?? 'texte') === 'texte' ? 'selected' : ''; ?>>Texte/Article</option>
                            <option value="video" <?php echo ($_POST['type'] ?? '') === 'video' ? 'selected' : ''; ?>>Vidéo</option>
                            <option value="quiz" <?php echo ($_POST['type'] ?? '') === 'quiz' ? 'selected' : ''; ?>>Quiz</option>
                            <option value="exercice" <?php echo ($_POST['type'] ?? '') === 'exercice' ? 'selected' : ''; ?>>Exercice pratique</option>
                        </select>
                    </div>

                    <div>
                        <label class="label">Durée estimée (minutes)</label>
                        <input type="number"
                               name="duree_minutes"
                               min="1"
                               max="120"
                               class="input-field"
                               placeholder="15"
                               value="<?php echo Security::escapeOutput($_POST['duree_minutes'] ?? '15'); ?>">
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="card">
                <h2 class="text-xl font-semibold mb-4">Contenu de la leçon</h2>

                <div class="mb-6">
                    <label class="label">Description/Contenu</label>
                    <textarea name="contenu"
                              rows="10"
                              class="input-field"
                              placeholder="Saisissez le contenu de votre leçon..."><?php echo Security::escapeOutput($_POST['contenu'] ?? ''); ?></textarea>
                    <p class="text-sm text-slate-500 mt-1">Vous pouvez utiliser du HTML basique pour formater le contenu</p>
                </div>
            </div>

            <!-- Fichiers multimédias -->
            <div class="card">
                <h2 class="text-xl font-semibold mb-4">Fichiers multimédias</h2>

                <!-- Upload d'image -->
                <div class="mb-6">
                    <label class="label">Image d'illustration</label>
                    <div class="file-upload-zone p-4 rounded-lg text-center" id="imageUploadZone">
                        <div id="imageUploadPrompt">
                            <i class="fas fa-image text-3xl text-slate-400 mb-3"></i>
                            <p class="text-slate-600 mb-2">Glissez une image ici ou cliquez pour sélectionner</p>
                            <p class="text-sm text-slate-500">PNG, JPG, GIF jusqu'à 5MB</p>
                            <input type="file"
                                   name="image"
                                   accept="image/*"
                                   class="hidden"
                                   id="imageInput">
                        </div>
                        <div id="imagePreview" class="hidden">
                            <img id="previewImage" src="" alt="Aperçu" class="media-preview mx-auto rounded-lg">
                            <p class="mt-2 text-sm text-slate-600" id="imageFileName"></p>
                            <button type="button" onclick="clearFile('image')" class="mt-2 text-red-600 hover:text-red-700">
                                <i class="fas fa-trash mr-1"></i>Supprimer
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Upload de vidéo -->
                <div class="mb-6">
                    <label class="label">Vidéo (optionnel)</label>
                    <div class="file-upload-zone p-4 rounded-lg text-center" id="videoUploadZone">
                        <div id="videoUploadPrompt">
                            <i class="fas fa-video text-3xl text-slate-400 mb-3"></i>
                            <p class="text-slate-600 mb-2">Glissez une vidéo ici ou cliquez pour sélectionner</p>
                            <p class="text-sm text-slate-500">MP4, WebM jusqu'à 100MB</p>
                            <input type="file"
                                   name="video"
                                   accept="video/*"
                                   class="hidden"
                                   id="videoInput">
                        </div>
                        <div id="videoPreview" class="hidden">
                            <video id="previewVideo" controls class="media-preview mx-auto rounded-lg">
                                <source src="" type="video/mp4">
                            </video>
                            <p class="mt-2 text-sm text-slate-600" id="videoFileName"></p>
                            <button type="button" onclick="clearFile('video')" class="mt-2 text-red-600 hover:text-red-700">
                                <i class="fas fa-trash mr-1"></i>Supprimer
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Upload de document -->
                <div class="mb-6">
                    <label class="label">Document de support (optionnel)</label>
                    <div class="file-upload-zone p-4 rounded-lg text-center" id="documentUploadZone">
                        <div id="documentUploadPrompt">
                            <i class="fas fa-file-alt text-3xl text-slate-400 mb-3"></i>
                            <p class="text-slate-600 mb-2">Glissez un document ici ou cliquez pour sélectionner</p>
                            <p class="text-sm text-slate-500">PDF, DOC, DOCX jusqu'à 10MB</p>
                            <input type="file"
                                   name="document"
                                   accept=".pdf,.doc,.docx"
                                   class="hidden"
                                   id="documentInput">
                        </div>
                        <div id="documentPreview" class="hidden">
                            <div class="flex items-center justify-center space-x-3">
                                <i class="fas fa-file-alt text-2xl text-indigo-600"></i>
                                <div>
                                    <p class="font-medium" id="documentFileName"></p>
                                    <p class="text-sm text-slate-500" id="documentFileSize"></p>
                                </div>
                            </div>
                            <button type="button" onclick="clearFile('document')" class="mt-2 text-red-600 hover:text-red-700">
                                <i class="fas fa-trash mr-1"></i>Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="flex flex-col sm:flex-row gap-4 sm:justify-between">
                    <div class="flex gap-4">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save mr-2"></i>
                            Créer la leçon
                        </button>
                        <button type="button" onclick="saveDraft()" class="btn-secondary">
                            <i class="fas fa-edit mr-2"></i>
                            Sauvegarder brouillon
                        </button>
                    </div>
                    <a href="edit-course.php?id=<?php echo $coursId; ?>" class="btn-outline">
                        Annuler
                    </a>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    setupFileUpload('image', ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], 5 * 1024 * 1024);
    setupFileUpload('video', ['video/mp4', 'video/webm', 'video/ogg'], 100 * 1024 * 1024);
    setupFileUpload('document', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], 10 * 1024 * 1024);
});

function setupFileUpload(type, allowedTypes, maxSize) {
    const uploadZone = document.getElementById(type + 'UploadZone');
    const input = document.getElementById(type + 'Input');
    const prompt = document.getElementById(type + 'UploadPrompt');
    const preview = document.getElementById(type + 'Preview');

    // Click sur la zone d'upload
    uploadZone.addEventListener('click', function(e) {
        if (e.target !== input) {
            input.click();
        }
    });

    // Changement de fichier
    input.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            handleFile(file, type, allowedTypes, maxSize);
        }
    });

    // Drag and drop
    uploadZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });

    uploadZone.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });

    uploadZone.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');

        const file = e.dataTransfer.files[0];
        if (file) {
            input.files = e.dataTransfer.files;
            handleFile(file, type, allowedTypes, maxSize);
        }
    });
}

function handleFile(file, type, allowedTypes, maxSize) {
    // Validation du type
    if (!allowedTypes.includes(file.type)) {
        alert(`Type de fichier non autorisé pour ${type}`);
        return;
    }

    // Validation de la taille
    if (file.size > maxSize) {
        const sizeMB = Math.round(maxSize / (1024 * 1024));
        alert(`Le fichier ne doit pas dépasser ${sizeMB}MB`);
        return;
    }

    // Masquer le prompt et afficher la prévisualisation
    document.getElementById(type + 'UploadPrompt').classList.add('hidden');
    document.getElementById(type + 'Preview').classList.remove('hidden');

    // Mettre à jour le nom du fichier
    const fileNameElement = document.getElementById(type + 'FileName');
    if (fileNameElement) {
        fileNameElement.textContent = file.name;
    }

    // Prévisualisation spécifique au type
    if (type === 'image') {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImage').src = e.target.result;
        };
        reader.readAsDataURL(file);
    } else if (type === 'video') {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewVideo').src = e.target.result;
        };
        reader.readAsDataURL(file);
    } else if (type === 'document') {
        const sizeElement = document.getElementById('documentFileSize');
        if (sizeElement) {
            sizeElement.textContent = formatFileSize(file.size);
        }
    }
}

function clearFile(type) {
    document.getElementById(type + 'Input').value = '';
    document.getElementById(type + 'UploadPrompt').classList.remove('hidden');
    document.getElementById(type + 'Preview').classList.add('hidden');
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function saveDraft() {
    alert('Fonctionnalité de brouillon en cours de développement');
}
</script>

<?php include '../views/layouts/footer.php'; ?>