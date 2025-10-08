<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../config/session.php';

// Vérifier l'authentification et les permissions
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'admin')) {
    header('Location: ../login.php');
    exit;
}

// Récupérer les ressources de l'instructeur
$sql = "SELECT r.*, c.titre as cours_titre, 
        COUNT(DISTINCT rd.id) as nb_telechargements
        FROM ressources r
        LEFT JOIN cours c ON r.cours_id = c.id
        LEFT JOIN ressources_downloads rd ON r.id = rd.ressource_id
        WHERE r.instructeur_id = ?
        GROUP BY r.id
        ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$ressources = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats_sql = "SELECT 
    COUNT(*) as total_ressources,
    SUM(CASE WHEN type = 'pdf' THEN 1 ELSE 0 END) as total_pdf,
    SUM(CASE WHEN type = 'video' THEN 1 ELSE 0 END) as total_video,
    SUM(CASE WHEN type = 'document' THEN 1 ELSE 0 END) as total_doc,
    COUNT(DISTINCT rd.user_id) as utilisateurs_uniques,
    COUNT(rd.id) as total_downloads
    FROM ressources r
    LEFT JOIN ressources_downloads rd ON r.id = rd.ressource_id
    WHERE r.instructeur_id = ?";

$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ressources Pédagogiques - I-Tatitra</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include '../views/layouts/header.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- En-tête -->
        <div class="bg-gradient-to-r from-purple-600 to-indigo-600 rounded-xl shadow-xl p-8 text-white mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-4xl font-bold mb-2">
                        <i class="fas fa-folder-open mr-3"></i>Ressources Pédagogiques
                    </h1>
                    <p class="text-lg opacity-90">
                        Gérez et partagez vos documents, vidéos et supports de cours
                    </p>
                </div>
                <button onclick="openUploadModal()" 
                        class="bg-white text-indigo-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
                    <i class="fas fa-cloud-upload-alt mr-2"></i>Ajouter une ressource
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total ressources</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?php echo $stats['total_ressources'] ?? 0; ?>
                        </p>
                    </div>
                    <i class="fas fa-folder text-3xl text-indigo-500"></i>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Documents PDF</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?php echo $stats['total_pdf'] ?? 0; ?>
                        </p>
                    </div>
                    <i class="fas fa-file-pdf text-3xl text-red-500"></i>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Vidéos</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?php echo $stats['total_video'] ?? 0; ?>
                        </p>
                    </div>
                    <i class="fas fa-video text-3xl text-blue-500"></i>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Téléchargements</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?php echo $stats['total_downloads'] ?? 0; ?>
                        </p>
                    </div>
                    <i class="fas fa-download text-3xl text-green-500"></i>
                </div>
            </div>
        </div>

        <!-- Filtres et recherche -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-6">
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex-1 min-w-[300px]">
                    <div class="relative">
                        <input type="text" 
                               id="searchInput"
                               placeholder="Rechercher une ressource..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>

                <select id="typeFilter" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Tous les types</option>
                    <option value="pdf">PDF</option>
                    <option value="video">Vidéo</option>
                    <option value="document">Document</option>
                    <option value="image">Image</option>
                    <option value="audio">Audio</option>
                </select>

                <select id="coursFilter" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Tous les cours</option>
                    <?php
                    $cours_sql = "SELECT DISTINCT c.id, c.titre 
                                  FROM cours c 
                                  WHERE c.instructeur_id = ? 
                                  ORDER BY c.titre";
                    $cours_stmt = $pdo->prepare($cours_sql);
                    $cours_stmt->execute([$_SESSION['user_id']]);
                    while ($cours = $cours_stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo '<option value="' . $cours['id'] . '">' . htmlspecialchars($cours['titre']) . '</option>';
                    }
                    ?>
                </select>

                <button onclick="resetFilters()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                    <i class="fas fa-redo mr-2"></i>Réinitialiser
                </button>
            </div>
        </div>

        <!-- Liste des ressources -->
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6" id="resourcesGrid">
            <?php if (empty($ressources)): ?>
                <div class="col-span-full bg-white rounded-lg shadow-md p-12 text-center">
                    <i class="fas fa-folder-open text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">Aucune ressource</h3>
                    <p class="text-gray-500 mb-6">Commencez par ajouter votre première ressource pédagogique</p>
                    <button onclick="openUploadModal()" 
                            class="bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-plus mr-2"></i>Ajouter une ressource
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($ressources as $ressource): ?>
                    <div class="resource-card bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition" 
                         data-type="<?php echo $ressource['type']; ?>"
                         data-cours="<?php echo $ressource['cours_id']; ?>"
                         data-titre="<?php echo htmlspecialchars(strtolower($ressource['titre'])); ?>">
                        
                        <!-- Aperçu -->
                        <div class="h-48 bg-gray-100 flex items-center justify-center">
                            <?php
                            $icon = 'file';
                            $color = 'gray';
                            switch($ressource['type']) {
                                case 'pdf':
                                    $icon = 'file-pdf';
                                    $color = 'red';
                                    break;
                                case 'video':
                                    $icon = 'video';
                                    $color = 'blue';
                                    break;
                                case 'document':
                                    $icon = 'file-word';
                                    $color = 'blue';
                                    break;
                                case 'image':
                                    $icon = 'image';
                                    $color = 'green';
                                    break;
                                case 'audio':
                                    $icon = 'volume-up';
                                    $color = 'purple';
                                    break;
                            }
                            ?>
                            <i class="fas fa-<?php echo $icon; ?> text-6xl text-<?php echo $color; ?>-400"></i>
                        </div>

                        <!-- Informations -->
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-800 mb-2 truncate">
                                <?php echo htmlspecialchars($ressource['titre']); ?>
                            </h3>
                            
                            <?php if ($ressource['description']): ?>
                                <p class="text-sm text-gray-600 mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars($ressource['description']); ?>
                                </p>
                            <?php endif; ?>

                            <div class="flex items-center justify-between text-sm text-gray-500 mb-3">
                                <span>
                                    <i class="fas fa-book mr-1"></i>
                                    <?php echo htmlspecialchars($ressource['cours_titre'] ?? 'Non assigné'); ?>
                                </span>
                                <span>
                                    <i class="fas fa-download mr-1"></i>
                                    <?php echo $ressource['nb_telechargements']; ?>
                                </span>
                            </div>

                            <!-- Actions -->
                            <div class="flex gap-2">
                                <button onclick="previewResource(<?php echo $ressource['id']; ?>)"
                                        class="flex-1 bg-indigo-100 text-indigo-600 px-3 py-2 rounded text-sm hover:bg-indigo-200 transition">
                                    <i class="fas fa-eye mr-1"></i>Aperçu
                                </button>
                                <button onclick="editResource(<?php echo $ressource['id']; ?>)"
                                        class="flex-1 bg-gray-100 text-gray-700 px-3 py-2 rounded text-sm hover:bg-gray-200 transition">
                                    <i class="fas fa-edit mr-1"></i>Modifier
                                </button>
                                <button onclick="deleteResource(<?php echo $ressource['id']; ?>)"
                                        class="bg-red-100 text-red-600 px-3 py-2 rounded text-sm hover:bg-red-200 transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Upload -->
    <div id="uploadModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b">
                <div class="flex justify-between items-center">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-cloud-upload-alt text-indigo-600 mr-2"></i>
                        Ajouter une ressource
                    </h2>
                    <button onclick="closeUploadModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>

            <form id="uploadForm" class="p-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Titre de la ressource <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="titre" 
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Type de ressource <span class="text-red-500">*</span>
                        </label>
                        <select name="type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="pdf">PDF</option>
                            <option value="video">Vidéo</option>
                            <option value="document">Document (Word, Excel, etc.)</option>
                            <option value="image">Image</option>
                            <option value="audio">Audio</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Associer à un cours
                        </label>
                        <select name="cours_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">-- Sélectionner un cours --</option>
                            <?php
                            $cours_stmt->execute([$_SESSION['user_id']]);
                            while ($cours = $cours_stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo '<option value="' . $cours['id'] . '">' . htmlspecialchars($cours['titre']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Description
                        </label>
                        <textarea name="description" 
                                  rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Fichier <span class="text-red-500">*</span>
                        </label>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                            <p class="text-gray-600 mb-2">Glissez-déposez votre fichier ici ou</p>
                            <input type="file" 
                                   name="file" 
                                   id="fileInput"
                                   required
                                   class="hidden">
                            <button type="button" 
                                    onclick="document.getElementById('fileInput').click()"
                                    class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                                Parcourir
                            </button>
                            <p class="text-sm text-gray-500 mt-2">
                                Taille maximale : 50MB
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" 
                            onclick="closeUploadModal()"
                            class="px-6 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-upload mr-2"></i>Télécharger
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../views/layouts/footer.php'; ?>

    <script>
    // Filtrage et recherche
    document.getElementById('searchInput').addEventListener('input', filterResources);
    document.getElementById('typeFilter').addEventListener('change', filterResources);
    document.getElementById('coursFilter').addEventListener('change', filterResources);

    function filterResources() {
        const search = document.getElementById('searchInput').value.toLowerCase();
        const type = document.getElementById('typeFilter').value;
        const cours = document.getElementById('coursFilter').value;
        
        const cards = document.querySelectorAll('.resource-card');
        
        cards.forEach(card => {
            const titre = card.dataset.titre;
            const cardType = card.dataset.type;
            const cardCours = card.dataset.cours;
            
            let show = true;
            
            if (search && !titre.includes(search)) show = false;
            if (type && cardType !== type) show = false;
            if (cours && cardCours !== cours) show = false;
            
            card.style.display = show ? 'block' : 'none';
        });
    }

    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('typeFilter').value = '';
        document.getElementById('coursFilter').value = '';
        filterResources();
    }

    // Modal functions
    function openUploadModal() {
        document.getElementById('uploadModal').classList.remove('hidden');
    }

    function closeUploadModal() {
        document.getElementById('uploadModal').classList.add('hidden');
        document.getElementById('uploadForm').reset();
    }

    // Actions sur les ressources
    function previewResource(id) {
        window.open(`preview-resource.php?id=${id}`, '_blank');
    }

    function editResource(id) {
        window.location.href = `edit-resource.php?id=${id}`;
    }

    async function deleteResource(id) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer cette ressource ?')) return;
        
        try {
            const response = await fetch(`../api/resources/delete.php?id=${id}`, {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Erreur lors de la suppression');
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('Erreur lors de la suppression');
        }
    }

    // Upload form
    document.getElementById('uploadForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        try {
            const response = await fetch('../api/resources/upload.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Erreur lors de l\'upload');
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('Erreur lors de l\'upload');
        }
    });

    // Drag & drop
    const dropZone = document.querySelector('.border-dashed');
    if (dropZone) {
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('bg-indigo-50');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('bg-indigo-50');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('bg-indigo-50');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                document.getElementById('fileInput').files = files;
                updateFileInfo(files[0]);
            }
        });
    }

    function updateFileInfo(file) {
        const dropZone = document.querySelector('.border-dashed');
        const fileInfo = `
            <div class="text-green-600">
                <i class="fas fa-check-circle text-2xl mb-2"></i>
                <p class="font-semibold">${file.name}</p>
                <p class="text-sm text-gray-500">${(file.size / 1024 / 1024).toFixed(2)} MB</p>
            </div>
        `;
        dropZone.innerHTML = fileInfo;
    }
    </script>
</body>
</html>
