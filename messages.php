<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'utils/Security.php';

// Démarrer la session sécurisée et vérifier l'authentification
SessionManager::start();
SessionManager::requireAuth();

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? $_SESSION['prenom'] . ' ' . $_SESSION['nom'] ?? 'Utilisateur';
$userRole = $_SESSION['role'] ?? 'apprenant';

// Fonction pour déterminer si un utilisateur est en ligne
function isUserOnline($lastConnection) {
    if (!$lastConnection) return false;

    // Considérer comme "en ligne" si connecté dans les 5 dernières minutes
    $fiveMinutesAgo = date('Y-m-d H:i:s', time() - 300);
    return $lastConnection > $fiveMinutesAgo;
}

// Fonction pour obtenir le statut formaté
function getOnlineStatus($lastConnection) {
    if (isUserOnline($lastConnection)) {
        return 'en ligne';
    }

    if (!$lastConnection) {
        return 'jamais connecté';
    }

    $diff = time() - strtotime($lastConnection);

    if ($diff < 3600) { // Moins d'une heure
        $minutes = floor($diff / 60);
        return $minutes <= 1 ? 'il y a 1 min' : "il y a {$minutes} min";
    } elseif ($diff < 86400) { // Moins d'un jour
        $hours = floor($diff / 3600);
        return $hours == 1 ? 'il y a 1 heure' : "il y a {$hours} heures";
    } elseif ($diff < 604800) { // Moins d'une semaine
        $days = floor($diff / 86400);
        return $days == 1 ? 'il y a 1 jour' : "il y a {$days} jours";
    } else {
        return 'il y a longtemps';
    }
}

$pageTitle = 'Messages - I-Tatitra';
$showNavigation = true;

// Traitement des requêtes API
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    try {
        $db = Database::getInstance();

        switch ($_GET['action']) {
            case 'check_new_messages':
                $targetUserId = (int)($_GET['user_id'] ?? 0);
                $lastMessageId = (int)($_GET['last_message_id'] ?? 0);

                if ($targetUserId <= 0) {
                    throw new Exception('ID utilisateur invalide');
                }

                // Vérifier s'il y a de nouveaux messages depuis le dernier ID connu
                $sql = "SELECT id FROM messages
                        WHERE ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
                          AND deleted_at IS NULL
                          AND id > ?
                        ORDER BY created_at DESC LIMIT 1";

                $stmt = $db->query($sql, [$userId, $targetUserId, $targetUserId, $userId, $lastMessageId]);
                $newMessage = $stmt->fetch();

                echo json_encode([
                    'success' => true,
                    'hasNewMessages' => !empty($newMessage)
                ]);
                exit;

            case 'messages':
                $targetUserId = (int)($_GET['user_id'] ?? 0);

                if ($targetUserId <= 0) {
                    throw new Exception('ID utilisateur invalide');
                }

                // Récupérer les messages entre les deux utilisateurs
                $sql = "SELECT m.*,
                               u.prenom as sender_name, u.nom as sender_lastname
                        FROM messages m
                        JOIN utilisateurs u ON m.sender_id = u.id
                        WHERE ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
                          AND m.deleted_at IS NULL
                        ORDER BY m.created_at ASC";

                $stmt = $db->query($sql, [$userId, $targetUserId, $targetUserId, $userId]);
                $messages = $stmt->fetchAll();

                // Marquer les messages reçus comme lus
                $updateSql = "UPDATE messages SET is_read = 1
                              WHERE sender_id = ? AND recipient_id = ? AND is_read = 0";
                $db->query($updateSql, [$targetUserId, $userId]);

                echo json_encode([
                    'success' => true,
                    'messages' => $messages
                ]);
                exit;

            case 'get_user_info':
                $targetUserId = (int)($_GET['user_id'] ?? 0);

                if ($targetUserId <= 0) {
                    throw new Exception('ID utilisateur invalide');
                }

                // Récupérer les informations de l'utilisateur avec statut en ligne
                $sql = "SELECT id, prenom, nom, email, photo_profil, derniere_connexion FROM utilisateurs WHERE id = ?";
                $stmt = $db->query($sql, [$targetUserId]);
                $user = $stmt->fetch();

                if (!$user) {
                    throw new Exception('Utilisateur non trouvé');
                }

                $user['is_online'] = isUserOnline($user['derniere_connexion']);
                $user['online_status'] = getOnlineStatus($user['derniere_connexion']);

                echo json_encode([
                    'success' => true,
                    'user' => $user
                ]);
                exit;

            case 'record_call':
                // Lire les données JSON du body
                $input = json_decode(file_get_contents('php://input'), true);

                if (!$input) {
                    throw new Exception('Données invalides');
                }

                $targetUserId = (int)($input['targetUserId'] ?? 0);
                $callType = $input['callType'] ?? 'audio';
                $status = $input['status'] ?? 'completed';
                $duration = $input['duration'] ?? null;
                $startTime = $input['startTime'] ?? date('Y-m-d H:i:s');

                if ($targetUserId <= 0) {
                    throw new Exception('ID utilisateur invalide');
                }

                // Enregistrer l'appel dans l'historique
                $sql = "INSERT INTO call_history (caller_id, recipient_id, call_type, status, duration, started_at, ended_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";

                $endTime = $duration ? date('Y-m-d H:i:s', strtotime($startTime) + $duration) : date('Y-m-d H:i:s');

                $db->query($sql, [
                    $userId,
                    $targetUserId,
                    $callType,
                    $status,
                    $duration,
                    $startTime,
                    $endTime
                ]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Appel enregistré'
                ]);
                exit;

            case 'get_call_history':
                // Récupérer l'historique des appels
                $sql = "SELECT ch.*,
                               caller.prenom as caller_prenom, caller.nom as caller_nom, caller.photo_profil as caller_photo,
                               recipient.prenom as recipient_prenom, recipient.nom as recipient_nom, recipient.photo_profil as recipient_photo
                        FROM call_history ch
                        JOIN utilisateurs caller ON ch.caller_id = caller.id
                        JOIN utilisateurs recipient ON ch.recipient_id = recipient.id
                        WHERE ch.caller_id = ? OR ch.recipient_id = ?
                        ORDER BY ch.started_at DESC
                        LIMIT 50";

                $stmt = $db->query($sql, [$userId, $userId]);
                $calls = $stmt->fetchAll();

                echo json_encode([
                    'success' => true,
                    'calls' => $calls
                ]);
                exit;

            case 'create_group':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    throw new Exception('Méthode non autorisée');
                }

                $groupName = trim($_POST['group_name'] ?? '');
                $groupDescription = trim($_POST['group_description'] ?? '');
                $members = json_decode($_POST['members'] ?? '[]', true);

                if (empty($groupName)) {
                    throw new Exception('Le nom du groupe est requis');
                }

                if (empty($members) || !is_array($members)) {
                    throw new Exception('Au moins un membre est requis');
                }

                // Traitement de la photo du groupe
                $groupPhoto = null;
                if (isset($_FILES['group_photo']) && $_FILES['group_photo']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = 'uploads/group_photos/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $file = $_FILES['group_photo'];
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $maxSize = 5 * 1024 * 1024; // 5MB

                    if (!in_array($file['type'], $allowedTypes)) {
                        throw new Exception('Type de fichier non autorisé pour la photo du groupe');
                    }

                    if ($file['size'] > $maxSize) {
                        throw new Exception('La photo du groupe doit faire moins de 5MB');
                    }

                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $fileName = 'group_' . time() . '_' . $userId . '.' . $extension;
                    $filePath = $uploadDir . $fileName;

                    if (move_uploaded_file($file['tmp_name'], $filePath)) {
                        $groupPhoto = $fileName;
                    }
                }

                // Créer le groupe
                $db->beginTransaction();
                try {
                    // Insérer le groupe
                    $sql = "INSERT INTO message_groups (name, description, created_by, group_photo) VALUES (?, ?, ?, ?)";
                    $stmt = $db->query($sql, [$groupName, $groupDescription, $userId, $groupPhoto]);
                    $groupId = $db->lastInsertId();

                    // Ajouter le créateur comme admin
                    $sql = "INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'admin')";
                    $db->query($sql, [$groupId, $userId]);

                    // Ajouter les autres membres
                    foreach ($members as $memberId) {
                        $memberId = (int)$memberId;
                        if ($memberId > 0 && $memberId !== $userId) {
                            $sql = "INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'member')";
                            $db->query($sql, [$groupId, $memberId]);
                        }
                    }

                    $db->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => 'Groupe créé avec succès',
                        'group_id' => $groupId
                    ]);
                    exit;

                } catch (Exception $e) {
                    $db->rollBack();
                    if ($groupPhoto && file_exists($uploadDir . $groupPhoto)) {
                        unlink($uploadDir . $groupPhoto);
                    }
                    throw $e;
                }

            default:
                throw new Exception('Action non reconnue');
        }

    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
        exit;
    }
}

// Récupérer les conversations récentes
try {
    $db = Database::getInstance();

    // Récupérer UNIQUEMENT les utilisateurs avec qui l'utilisateur connecté a échangé des messages
    // Isolation stricte : seules les conversations impliquant directement l'utilisateur connecté
    $sql = "SELECT DISTINCT
                u.id as other_user_id,
                u.prenom,
                u.nom,
                u.email,
                u.role,
                u.derniere_connexion,
                (SELECT content FROM messages m2
                 WHERE ((m2.sender_id = ? AND m2.recipient_id = u.id)
                    OR (m2.sender_id = u.id AND m2.recipient_id = ?))
                   AND m2.deleted_at IS NULL
                 ORDER BY m2.created_at DESC LIMIT 1) as last_message,
                (SELECT created_at FROM messages m2
                 WHERE ((m2.sender_id = ? AND m2.recipient_id = u.id)
                    OR (m2.sender_id = u.id AND m2.recipient_id = ?))
                   AND m2.deleted_at IS NULL
                 ORDER BY m2.created_at DESC LIMIT 1) as last_message_time,
                (SELECT COUNT(*) FROM messages m2
                 WHERE m2.sender_id = u.id AND m2.recipient_id = ? AND m2.is_read = 0 AND m2.deleted_at IS NULL) as unread_count
            FROM utilisateurs u
            WHERE u.id != ?
              AND (
                  EXISTS(SELECT 1 FROM messages
                         WHERE sender_id = ? AND recipient_id = u.id AND deleted_at IS NULL)
                  OR EXISTS(SELECT 1 FROM messages
                            WHERE sender_id = u.id AND recipient_id = ? AND deleted_at IS NULL)
              )
            ORDER BY last_message_time DESC";

    $stmt = $db->query($sql, [
        $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId
    ]);
    $conversations = $stmt->fetchAll();

    // Debug : afficher les conversations trouvées
    error_log("Conversations trouvées pour l'utilisateur $userId : " . count($conversations));

    // Si aucune conversation trouvée, vérifier s'il y a des messages
    if (empty($conversations)) {
        $debugSql = "SELECT COUNT(*) as total FROM messages WHERE sender_id = ? OR recipient_id = ?";
        $debugStmt = $db->query($debugSql, [$userId, $userId]);
        $debugCount = $debugStmt->fetch();
        error_log("Messages totaux impliquant l'utilisateur $userId : " . $debugCount['total']);
    }

    // Récupérer la liste de tous les utilisateurs pour nouvelle conversation
    $sql = "SELECT id, prenom, nom, email, role
            FROM utilisateurs
            WHERE id != ?
            ORDER BY prenom, nom";
    $stmt = $db->query($sql, [$userId]);
    $allUsers = $stmt->fetchAll();

} catch (Exception $e) {
    $conversations = [];
    $allUsers = [];
    error_log("Erreur messages: " . $e->getMessage());
}

include 'views/layouts/header.php';
?>

<!-- Interface de messagerie avec header préservé -->
<div class="flex-1 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Titre de la page -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-slate-900">Messages</h1>
            <p class="text-slate-600 mt-2">Communiquez avec vos contacts en temps réel</p>
        </div>

        <!-- Container de messagerie -->
        <div id="messagingContainer" class="bg-white rounded-xl shadow-lg overflow-hidden" style="height: 70vh;">
            <div style="display: flex; height: 100%; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">

                <!-- Panel conversations -->
                <div style="width: 400px; background: #ffffff; border-right: 1px solid #e9edef; display: flex; flex-direction: column;">
                    <!-- Header conversations -->
                    <div style="padding: 20px 16px; background: #f0f2f5; border-bottom: 1px solid #e9edef; display: flex; align-items: center; justify-content: space-between;">
                        <h2 style="margin: 0; font-size: 19px; font-weight: 400; color: #3b4a54;">Conversations</h2>
                        <div style="display: flex; gap: 8px;">
                            <button onclick="showCallHistory()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #54656f; font-size: 18px;" title="Historique des appels">
                                <i class="fas fa-phone"></i>
                            </button>
                            <button onclick="openNewGroup()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #54656f; font-size: 18px;" title="Nouveau groupe">
                                <i class="fas fa-users"></i>
                            </button>
                            <button onclick="openNewConversation()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #54656f; font-size: 18px;" title="Nouvelle conversation">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Recherche -->
                    <div style="padding: 12px 16px; background: #f0f2f5; border-bottom: 1px solid #e9edef;">
                        <div style="display: flex; align-items: center; background: #ffffff; border-radius: 8px; padding: 10px 14px; gap: 12px;">
                            <i class="fas fa-search" style="color: #8696a0; font-size: 15px;"></i>
                            <input type="text" placeholder="Rechercher..." style="border: none; outline: none; flex: 1; font-size: 15px; color: #3b4a54; background: transparent;" id="searchConversations" onkeyup="filterConversations()">
                        </div>
                    </div>

                    <!-- Liste conversations -->
                    <div style="flex: 1; overflow-y: auto; background: #ffffff; max-height: calc(100vh - 200px);" id="conversationsList">
                        <?php if (empty($conversations)): ?>
                            <div style="padding: 60px 24px; text-align: center; color: #8696a0;">
                                <i class="fas fa-comments" style="font-size: 64px; margin-bottom: 20px; opacity: 0.4;"></i>
                                <h3 style="margin: 0 0 8px 0; font-weight: 400; color: #3b4a54;">Aucune conversation</h3>
                                <p style="margin: 0 0 16px 0; font-size: 14px;">Commencez une conversation</p>
                                <button onclick="openNewConversation()" style="background: #00a884; color: white; border: none; padding: 12px 24px; border-radius: 24px; cursor: pointer; font-size: 14px;">
                                    Nouvelle conversation
                                </button>
                            </div>
                        <?php else: ?>
                            <?php foreach ($conversations as $conv):
                                $otherUserId = $conv['other_user_id'];
                                $avatarColor = $conv['role'] === 'instructeur' || $conv['role'] === 'instructor' ? '#8b5cf6' :
                                              ($conv['role'] === 'admin' ? '#ef4444' : '#10b981');
                                $isOnline = isUserOnline($conv['derniere_connexion']);
                                $onlineStatus = getOnlineStatus($conv['derniere_connexion']);
                            ?>
                            <div style="display: flex; align-items: center; padding: 14px 16px; cursor: pointer; border-bottom: 1px solid #f7f8fa; transition: background-color 0.2s;" class="conversation-item" onmouseover="this.style.backgroundColor='#f5f6f6'" onmouseout="this.style.backgroundColor=''" onclick="loadConversation(<?php echo $otherUserId; ?>, '<?php echo Security::escapeOutput($conv['prenom'] . ' ' . $conv['nom']); ?>', '<?php echo Security::escapeOutput($onlineStatus); ?>')">
                                <div style="width: 50px; height: 50px; border-radius: 50%; margin-right: 16px; display: flex; align-items: center; justify-content: center; font-weight: 500; color: white; font-size: 18px; background-color: <?php echo $avatarColor; ?>; position: relative;">
                                    <?php echo strtoupper(substr($conv['prenom'], 0, 1) . substr($conv['nom'], 0, 1)); ?>
                                    <?php if ($isOnline): ?>
                                        <div style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px; background: #00a884; border: 2px solid white; border-radius: 50%;" title="En ligne"></div>
                                    <?php else: ?>
                                        <div style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px; background: #8696a0; border: 2px solid white; border-radius: 50%;" title="Hors ligne"></div>
                                    <?php endif; ?>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 4px;">
                                        <h3 style="font-size: 17px; font-weight: 400; color: #111b21; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px;">
                                            <?php echo Security::escapeOutput($conv['prenom'] . ' ' . $conv['nom']); ?>
                                        </h3>
                                        <span style="font-size: 12px; color: #8696a0; white-space: nowrap; margin-left: 8px;">
                                            <?php
                                            if ($conv['last_message_time']) {
                                                $time = strtotime($conv['last_message_time']);
                                                $now = time();
                                                $diff = $now - $time;
                                                if ($diff < 60) echo "maintenant";
                                                elseif ($diff < 3600) echo floor($diff / 60) . "min";
                                                elseif ($diff < 86400) echo floor($diff / 3600) . "h";
                                                elseif ($diff < 604800) echo floor($diff / 86400) . "j";
                                                else echo date('d/m', $time);
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <p style="font-size: 14px; color: #8696a0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0; max-width: 240px;">
                                            <?php echo Security::escapeOutput($conv['last_message'] ?? 'Commencer la conversation'); ?>
                                        </p>
                                        <div style="display: flex; align-items: center; gap: 6px;">
                                            <?php if ($conv['unread_count'] > 0): ?>
                                                <span style="background: #00a884; color: white; border-radius: 50%; min-width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600;">
                                                    <?php echo $conv['unread_count']; ?>
                                                </span>
                                            <?php endif; ?>
                                            <i class="fas fa-check-double" style="font-size: 16px; color: #53bdeb;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Zone de chat -->
                <div style="flex: 1; display: flex; flex-direction: column; background: #efeae2; background-image: radial-gradient(circle at 25px 25px, rgba(255,255,255,0.2) 2%, transparent 0%), radial-gradient(circle at 75px 75px, rgba(255,255,255,0.2) 2%, transparent 0%); background-size: 100px 100px;">

                    <!-- État vide -->
                    <div id="emptyState" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #8696a0; text-align: center; padding: 40px;">
                        <i class="fas fa-comments" style="font-size: 120px; margin-bottom: 24px; opacity: 0.3; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                        <h3 style="font-size: 32px; font-weight: 300; margin: 0 0 12px 0; color: #41525d;">Messagerie I-Tatitra</h3>
                        <p style="font-size: 14px; margin: 0; max-width: 400px; line-height: 1.5;">Sélectionnez une conversation pour commencer à échanger</p>
                    </div>

                    <!-- Container chat -->
                    <div id="chatContainer" style="display: none; flex-direction: column; height: 100%;">
                        <!-- Header chat -->
                        <div style="background: #f0f2f5; padding: 12px 16px; display: flex; align-items: center; border-bottom: 1px solid #e9edef; min-height: 60px;">
                            <div style="width: 42px; height: 42px; border-radius: 50%; margin-right: 16px; display: flex; align-items: center; justify-content: center; font-weight: 500; color: white; font-size: 16px; background: #8b5cf6;" id="chatAvatar">
                                <span id="chatUserInitials">--</span>
                            </div>
                            <div style="flex: 1;">
                                <h3 style="font-size: 16px; font-weight: 400; color: #111b21; margin: 0 0 2px 0;" id="chatUserName">Utilisateur</h3>
                                <p style="font-size: 13px; color: #8696a0; margin: 0;" id="chatUserStatus">en ligne</p>
                            </div>
                            <div style="display: flex; gap: 12px;">
                                <button onclick="toggleMessageSearch()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #54656f; font-size: 18px;" title="Rechercher" id="searchToggleBtn">
                                    <i class="fas fa-search"></i>
                                </button>
                                <button onclick="startVideoCall()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #54656f; font-size: 18px; position: relative;" title="Appel vidéo" id="videoCallBtn">
                                    <i class="fas fa-video"></i>
                                    <span id="videoCallStatus" style="display: none; position: absolute; top: -2px; right: -2px; width: 8px; height: 8px; background: #10b981; border-radius: 50%; border: 1px solid white;"></span>
                                </button>
                                <button onclick="startAudioCall()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #54656f; font-size: 18px; position: relative;" title="Appel audio" id="audioCallBtn">
                                    <i class="fas fa-phone"></i>
                                    <span id="audioCallStatus" style="display: none; position: absolute; top: -2px; right: -2px; width: 8px; height: 8px; background: #10b981; border-radius: 50%; border: 1px solid white;"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Barre de recherche dans messages -->
                        <div id="messageSearchBar" style="display: none; background: #e7f3ff; padding: 12px 16px; border-bottom: 1px solid #d1e7f5;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="flex: 1; display: flex; align-items: center; background: white; border-radius: 20px; padding: 8px 16px; gap: 8px;">
                                    <i class="fas fa-search" style="color: #8696a0; font-size: 14px;"></i>
                                    <input type="text" id="messageSearchInput" placeholder="Rechercher dans cette conversation..." style="border: none; outline: none; flex: 1; font-size: 14px;" onkeyup="searchMessages()">
                                </div>
                                <button onclick="clearMessageSearch()" style="background: none; border: none; color: #8696a0; cursor: pointer; padding: 8px;" title="Effacer">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div id="searchResults" style="margin-top: 8px; font-size: 12px; color: #8696a0;"></div>
                        </div>

                        <!-- Messages -->
                        <div style="flex: 1; overflow-y: auto; padding: 20px 80px; display: flex; flex-direction: column; gap: 8px;" id="messagesList">
                            <!-- Messages s'afficheront ici -->
                        </div>

                        <!-- Zone saisie -->
                        <div style="background: #f0f2f5; padding: 8px 16px; display: flex; align-items: flex-end; gap: 8px; min-height: 62px;">
                            <button style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #8696a0; font-size: 20px;" onclick="document.getElementById('fileInput').click()" title="Fichier">
                                <i class="fas fa-paperclip"></i>
                            </button>
                            <input type="file" id="fileInput" style="display: none;" accept="image/*,audio/*,video/*,.pdf,.doc,.docx,.txt" onchange="handleFileSelect(event)" multiple>

                            <form onsubmit="sendMessage(event)" style="display: flex; align-items: flex-end; gap: 8px; flex: 1;">
                                <div style="flex: 1; background: #ffffff; border-radius: 24px; padding: 8px 16px; display: flex; align-items: flex-end; gap: 8px; min-height: 42px;" id="inputContainer">
                                    <input type="text" id="messageInput" placeholder="Tapez votre message..." style="border: none; outline: none; flex: 1; font-size: 15px; color: #3b4a54; background: transparent; padding: 9px 0;">
                                    <button type="button" onclick="toggleEmojiPicker()" style="background: none; border: none; cursor: pointer; font-size: 24px; padding: 4px;" title="Emoji">😊</button>
                                </div>
                                <button type="button" id="voiceButton" onclick="toggleVoiceRecording()" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #8696a0; font-size: 20px;" title="Message vocal">
                                    <i class="fas fa-microphone"></i>
                                </button>
                                <button type="submit" id="sendButton" style="background: none; border: none; padding: 8px; border-radius: 50%; cursor: pointer; color: #8696a0; font-size: 20px;" title="Envoyer">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Emoji Picker -->
<div id="emojiPicker" style="display: none; position: fixed; bottom: 80px; right: 24px; background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); padding: 16px; width: 320px; max-height: 280px; overflow-y: auto; z-index: 1000; border: 1px solid #e9edef;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #f0f2f5;">
        <h4 style="font-size: 14px; font-weight: 500; color: #3b4a54; margin: 0;">Choisir un emoji</h4>
        <button onclick="toggleEmojiPicker()" style="background: none; border: none; cursor: pointer; color: #8696a0; font-size: 16px; padding: 4px;">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div style="display: grid; grid-template-columns: repeat(8, 1fr); gap: 4px;" id="emojiGrid">
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😀')">😀</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😃')">😃</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😄')">😄</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😁')">😁</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😆')">😆</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😅')">😅</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😂')">😂</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('🤣')">🤣</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😊')">😊</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😇')">😇</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('🙂')">🙂</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('🙃')">🙃</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😉')">😉</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😌')">😌</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('😍')">😍</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('🥰')">🥰</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('👍')">👍</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('👎')">👎</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('👏')">👏</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('🙌')">🙌</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('❤️')">❤️</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('💚')">💚</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('💙')">💙</span>
        <span style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border-radius: 6px; font-size: 20px;" onclick="insertEmoji('💜')">💜</span>
    </div>
</div>

<!-- Modal nouvelle conversation -->
<div id="newConversationModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; z-index: 2000;">
    <div style="background: white; border-radius: 12px; padding: 24px; min-width: 420px; max-width: 540px; max-height: 80vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="font-size: 20px; font-weight: 400; color: #111b21; margin: 0;">Nouvelle conversation</h3>
            <button onclick="closeNewConversation()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #8696a0;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="margin-bottom: 16px;">
            <div style="display: flex; align-items: center; background: #f5f6f6; border-radius: 8px; padding: 10px 14px; gap: 12px;">
                <i class="fas fa-search" style="color: #8696a0;"></i>
                <input type="text" placeholder="Rechercher un utilisateur..." style="border: none; outline: none; flex: 1; background: transparent;" id="searchUsersInput" onkeyup="filterUsers()">
            </div>
        </div>
        <div style="max-height: 320px; overflow-y: auto;" id="usersList">
            <?php foreach ($allUsers as $user): ?>
            <div style="display: flex; align-items: center; padding: 12px 8px; cursor: pointer; border-radius: 8px; margin-bottom: 4px;" class="user-item" onmouseover="this.style.backgroundColor='#f5f6f6'" onmouseout="this.style.backgroundColor=''" onclick="startConversation(<?php echo $user['id']; ?>, '<?php echo addslashes(Security::escapeOutput($user['prenom'] . ' ' . $user['nom'])); ?>')">
                <div style="width: 42px; height: 42px; border-radius: 50%; margin-right: 16px; display: flex; align-items: center; justify-content: center; font-weight: 500; color: white; font-size: 16px; background: <?php echo $user['role'] === 'admin' ? '#ef4444' : ($user['role'] === 'instructeur' ? '#8b5cf6' : '#10b981'); ?>;">
                    <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                </div>
                <div>
                    <div style="font-weight: 500; color: #111b21; margin-bottom: 2px;" class="user-name">
                        <?php echo Security::escapeOutput($user['prenom'] . ' ' . $user['nom']); ?>
                    </div>
                    <div style="font-size: 13px; color: #8696a0;">
                        <?php echo ucfirst($user['role']); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal historique des appels -->
<div id="callHistoryModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; z-index: 2000;">
    <div style="background: white; border-radius: 12px; padding: 24px; min-width: 500px; max-width: 700px; max-height: 80vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-size: 20px; font-weight: 500; color: #111b21;">Historique des appels</h3>
            <button onclick="closeCallHistory()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #8696a0;">
                ×
            </button>
        </div>

        <div id="callHistoryContent" style="max-height: 500px; overflow-y: auto;">
            <div style="text-align: center; padding: 40px; color: #8696a0;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 16px;"></i>
                <p>Chargement...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal nouveau groupe -->
<div id="newGroupModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; z-index: 2000;">
    <div style="background: white; border-radius: 12px; padding: 24px; min-width: 500px; max-width: 600px; max-height: 80vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-size: 20px; font-weight: 500; color: #111b21;">Nouveau groupe</h3>
            <button onclick="closeNewGroup()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #8696a0;">
                ×
            </button>
        </div>

        <div id="groupStep1" style="display: block;">
            <!-- Étape 1: Info du groupe -->
            <div style="margin-bottom: 20px;">
                <div style="display: flex; align-items: center; margin-bottom: 16px;">
                    <div style="position: relative; margin-right: 16px;">
                        <div id="groupPhotoPreview" style="width: 60px; height: 60px; border-radius: 50%; background: #e9edef; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid #ddd; overflow: hidden;" onclick="document.getElementById('groupPhotoInput').click()">
                            <i class="fas fa-camera" style="color: #8696a0; font-size: 20px;"></i>
                        </div>
                        <input type="file" id="groupPhotoInput" accept="image/*" style="display: none;" onchange="previewGroupPhoto(this)">
                    </div>
                    <div style="flex: 1;">
                        <input type="text" id="groupNameInput" placeholder="Nom du groupe" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; margin-bottom: 10px;">
                        <textarea id="groupDescriptionInput" placeholder="Description du groupe (optionnel)" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; resize: vertical; height: 60px;"></textarea>
                    </div>
                </div>
                <button onclick="goToGroupStep2()" style="background: #00a884; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; float: right;">
                    Suivant
                </button>
                <div style="clear: both;"></div>
            </div>
        </div>

        <div id="groupStep2" style="display: none;">
            <!-- Étape 2: Sélection des membres -->
            <div style="margin-bottom: 20px;">
                <h4 style="margin: 0 0 16px 0; color: #111b21;">Ajouter des participants</h4>

                <!-- Membres sélectionnés -->
                <div id="selectedMembers" style="margin-bottom: 16px; min-height: 40px; border: 1px solid #ddd; border-radius: 8px; padding: 8px; background: #f8f9fa;">
                    <div style="color: #8696a0; font-size: 14px;" id="selectedMembersPlaceholder">Aucun participant sélectionné</div>
                </div>

                <!-- Recherche -->
                <div style="margin-bottom: 16px;">
                    <input type="text" id="searchGroupMembersInput" placeholder="Rechercher des participants..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;" onkeyup="filterGroupMembers()">
                </div>

                <!-- Liste des utilisateurs -->
                <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px;" id="groupMembersList">
                    <?php foreach ($allUsers as $user): ?>
                    <div class="group-member-item" style="display: flex; align-items: center; padding: 10px; cursor: pointer; border-bottom: 1px solid #f0f0f0;" onclick="toggleGroupMember(<?php echo $user['id']; ?>, '<?php echo Security::escapeOutput($user['prenom'] . ' ' . $user['nom']); ?>')">
                        <div style="width: 40px; height: 40px; border-radius: 50%; margin-right: 12px; display: flex; align-items: center; justify-content: center; font-weight: 500; color: white; font-size: 14px; background: #8b5cf6;">
                            <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                        </div>
                        <div style="flex: 1;">
                            <div class="user-name" style="font-size: 16px; font-weight: 400; color: #111b21;">
                                <?php echo Security::escapeOutput($user['prenom'] . ' ' . $user['nom']); ?>
                            </div>
                            <div style="font-size: 13px; color: #8696a0;">
                                <?php echo ucfirst($user['role']); ?>
                            </div>
                        </div>
                        <div class="member-checkbox" style="width: 20px; height: 20px; border: 2px solid #ddd; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-check" style="color: #00a884; font-size: 12px; display: none;"></i>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div style="margin-top: 16px; display: flex; gap: 10px;">
                    <button onclick="goToGroupStep1()" style="background: #f0f0f0; color: #333; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px;">
                        Retour
                    </button>
                    <button onclick="createGroup()" style="background: #00a884; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; flex: 1;">
                        Créer le groupe
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Variables globales
let currentConversationUserId = null;
let selectedFiles = [];
let mediaRecorder = null;
let audioChunks = [];
let isRecording = false;
let recordingStartTime = null;

// Vérification de la session utilisateur
const currentUserId = <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null'; ?>;
if (!currentUserId) {
    console.error('Utilisateur non connecté !');
    alert('Session expirée. Veuillez vous reconnecter.');
    window.location.href = 'login.php';
}

// API simplifiée
async function apiCall(endpoint, options = {}) {
    try {
        const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
        const url = `${basePath}/api/messages-simple.php${endpoint}`;
        console.log('Appel API vers:', url);

        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                ...options.headers
            },
            ...options
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const text = await response.text();
        return JSON.parse(text);
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// Gestion des conversations
function openNewConversation() {
    const modal = document.getElementById('newConversationModal');
    modal.style.display = 'flex';
}

function closeNewConversation() {
    document.getElementById('newConversationModal').style.display = 'none';
    document.getElementById('searchUsersInput').value = '';
    filterUsers();
}

function filterUsers() {
    const searchTerm = document.getElementById('searchUsersInput').value.toLowerCase();
    const userItems = document.querySelectorAll('.user-item');
    userItems.forEach(item => {
        const userName = item.querySelector('.user-name');
        if (userName) {
            const nameText = userName.textContent.toLowerCase();
            item.style.display = nameText.includes(searchTerm) ? 'flex' : 'none';
        }
    });
}

function filterConversations() {
    const searchTerm = document.getElementById('searchConversations').value.toLowerCase();
    const convItems = document.querySelectorAll('.conversation-item');
    convItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? 'flex' : 'none';
    });
}

// Gestion de l'historique des appels
async function showCallHistory() {
    const modal = document.getElementById('callHistoryModal');
    modal.style.display = 'flex';

    try {
        const response = await fetch('?action=get_call_history', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (response.ok) {
            const data = await response.json();
            if (data.success) {
                displayCallHistory(data.calls);
            } else {
                throw new Error('Erreur lors du chargement');
            }
        } else {
            throw new Error('Erreur réseau');
        }
    } catch (error) {
        console.error('Erreur historique appels:', error);
        document.getElementById('callHistoryContent').innerHTML = `
            <div style="text-align: center; padding: 40px; color: #ef4444;">
                <i class="fas fa-exclamation-triangle" style="font-size: 32px; margin-bottom: 16px;"></i>
                <p>Erreur lors du chargement</p>
            </div>
        `;
    }
}

function closeCallHistory() {
    document.getElementById('callHistoryModal').style.display = 'none';
}

function displayCallHistory(calls) {
    const content = document.getElementById('callHistoryContent');

    if (calls.length === 0) {
        content.innerHTML = `
            <div style="text-align: center; padding: 40px; color: #8696a0;">
                <i class="fas fa-phone" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;"></i>
                <p>Aucun appel dans l'historique</p>
            </div>
        `;
        return;
    }

    let html = '';
    calls.forEach(call => {
        const isOutgoing = call.caller_id == currentUserId;
        const otherUser = isOutgoing ?
            { prenom: call.recipient_prenom, nom: call.recipient_nom, photo: call.recipient_photo } :
            { prenom: call.caller_prenom, nom: call.caller_nom, photo: call.caller_photo };

        const statusIcon = getCallStatusIcon(call.status, isOutgoing);
        const statusColor = getCallStatusColor(call.status);
        const duration = call.duration ? formatDuration(call.duration) : '';
        const time = formatCallTime(call.started_at);

        html += `
            <div style="display: flex; align-items: center; padding: 12px 0; border-bottom: 1px solid #f0f0f0; cursor: pointer;" onclick="startCallFromHistory('${isOutgoing ? call.recipient_id : call.caller_id}', '${otherUser.prenom} ${otherUser.nom}', '${call.call_type}')">
                <div style="width: 40px; height: 40px; border-radius: 50%; margin-right: 12px; display: flex; align-items: center; justify-content: center; background: #f0f0f0; overflow: hidden;">
                    ${otherUser.photo ?
                        `<img src="uploads/profile_photos/${otherUser.photo}" alt="Photo" style="width: 100%; height: 100%; object-fit: cover;">` :
                        `<span style="font-weight: 500; color: #666;">${otherUser.prenom[0]}${otherUser.nom[0]}</span>`
                    }
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 500; color: #111b21;">${otherUser.prenom} ${otherUser.nom}</div>
                    <div style="display: flex; align-items: center; font-size: 13px; color: #8696a0; margin-top: 2px;">
                        <i class="fas ${statusIcon}" style="color: ${statusColor}; margin-right: 6px;"></i>
                        <span style="margin-right: 8px;">${isOutgoing ? 'Sortant' : 'Entrant'}</span>
                        ${duration ? `<span style="margin-right: 8px;">• ${duration}</span>` : ''}
                        <span>${time}</span>
                    </div>
                </div>
                <div style="color: #8696a0;">
                    <i class="fas fa-${call.call_type === 'video' ? 'video' : 'phone'}" style="font-size: 16px;"></i>
                </div>
            </div>
        `;
    });

    content.innerHTML = html;
}

function getCallStatusIcon(status, isOutgoing) {
    switch (status) {
        case 'completed': return isOutgoing ? 'fa-arrow-up' : 'fa-arrow-down';
        case 'missed': return 'fa-phone-slash';
        case 'rejected': return 'fa-times';
        case 'failed': return 'fa-exclamation-triangle';
        default: return 'fa-phone';
    }
}

function getCallStatusColor(status) {
    switch (status) {
        case 'completed': return '#10b981';
        case 'missed': return '#ef4444';
        case 'rejected': return '#f59e0b';
        case 'failed': return '#ef4444';
        default: return '#8696a0';
    }
}

function formatDuration(seconds) {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function formatCallTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));

    if (days === 0) {
        return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    } else if (days === 1) {
        return 'Hier';
    } else if (days < 7) {
        return date.toLocaleDateString('fr-FR', { weekday: 'long' });
    } else {
        return date.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
    }
}

function startCallFromHistory(userId, userName, callType) {
    closeCallHistory();
    if (callType === 'video' && window.webrtcCaller) {
        window.webrtcCaller.startVideoCall(userId);
    } else if (window.webrtcCaller) {
        window.webrtcCaller.startAudioCall(userId);
    }
}

// Gestion des groupes
let selectedGroupMembers = [];
let groupPhotoFile = null;

function openNewGroup() {
    document.getElementById('newGroupModal').style.display = 'flex';
    resetGroupForm();
}

function closeNewGroup() {
    document.getElementById('newGroupModal').style.display = 'none';
    resetGroupForm();
}

function resetGroupForm() {
    // Réinitialiser le formulaire
    document.getElementById('groupNameInput').value = '';
    document.getElementById('groupDescriptionInput').value = '';
    document.getElementById('groupPhotoInput').value = '';
    document.getElementById('searchGroupMembersInput').value = '';

    // Réinitialiser la photo
    document.getElementById('groupPhotoPreview').innerHTML = '<i class="fas fa-camera" style="color: #8696a0; font-size: 20px;"></i>';
    groupPhotoFile = null;

    // Réinitialiser les membres sélectionnés
    selectedGroupMembers = [];
    updateSelectedMembersDisplay();

    // Réinitialiser les checkboxes
    document.querySelectorAll('.group-member-item').forEach(item => {
        const checkbox = item.querySelector('.member-checkbox i');
        const border = item.querySelector('.member-checkbox');
        checkbox.style.display = 'none';
        border.style.borderColor = '#ddd';
        border.style.backgroundColor = 'transparent';
    });

    // Retourner à l'étape 1
    goToGroupStep1();
}

function goToGroupStep1() {
    document.getElementById('groupStep1').style.display = 'block';
    document.getElementById('groupStep2').style.display = 'none';
}

function goToGroupStep2() {
    const groupName = document.getElementById('groupNameInput').value.trim();
    if (!groupName) {
        alert('Veuillez entrer un nom pour le groupe');
        return;
    }

    document.getElementById('groupStep1').style.display = 'none';
    document.getElementById('groupStep2').style.display = 'block';
}

function previewGroupPhoto(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];

        // Vérifier le type et la taille
        if (!file.type.startsWith('image/')) {
            alert('Veuillez sélectionner un fichier image.');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Le fichier doit faire moins de 5MB.');
            return;
        }

        groupPhotoFile = file;

        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('groupPhotoPreview').innerHTML =
                `<img src="${e.target.result}" alt="Photo du groupe" style="width: 100%; height: 100%; object-fit: cover;">`;
        };
        reader.readAsDataURL(file);
    }
}

function toggleGroupMember(userId, userName) {
    const index = selectedGroupMembers.findIndex(m => m.id === userId);
    const memberItem = document.querySelector(`[onclick*="${userId}"]`);
    const checkbox = memberItem.querySelector('.member-checkbox i');
    const border = memberItem.querySelector('.member-checkbox');

    if (index >= 0) {
        // Retirer le membre
        selectedGroupMembers.splice(index, 1);
        checkbox.style.display = 'none';
        border.style.borderColor = '#ddd';
        border.style.backgroundColor = 'transparent';
    } else {
        // Ajouter le membre
        selectedGroupMembers.push({ id: userId, name: userName });
        checkbox.style.display = 'block';
        border.style.borderColor = '#00a884';
        border.style.backgroundColor = '#00a884';
    }

    updateSelectedMembersDisplay();
}

function updateSelectedMembersDisplay() {
    const container = document.getElementById('selectedMembers');
    const placeholder = document.getElementById('selectedMembersPlaceholder');

    if (selectedGroupMembers.length === 0) {
        placeholder.style.display = 'block';
        container.querySelectorAll('.selected-member-tag').forEach(tag => tag.remove());
    } else {
        placeholder.style.display = 'none';
        container.querySelectorAll('.selected-member-tag').forEach(tag => tag.remove());

        selectedGroupMembers.forEach(member => {
            const tag = document.createElement('span');
            tag.className = 'selected-member-tag';
            tag.style.cssText = 'display: inline-block; background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 12px; margin: 2px; font-size: 12px;';
            tag.textContent = member.name;
            container.appendChild(tag);
        });
    }
}

function filterGroupMembers() {
    const searchTerm = document.getElementById('searchGroupMembersInput').value.toLowerCase();
    const memberItems = document.querySelectorAll('.group-member-item');

    memberItems.forEach(item => {
        const userName = item.querySelector('.user-name');
        if (userName) {
            const nameText = userName.textContent.toLowerCase();
            item.style.display = nameText.includes(searchTerm) ? 'flex' : 'none';
        }
    });
}

async function createGroup() {
    const groupName = document.getElementById('groupNameInput').value.trim();
    const groupDescription = document.getElementById('groupDescriptionInput').value.trim();

    if (!groupName) {
        alert('Veuillez entrer un nom pour le groupe');
        return;
    }

    if (selectedGroupMembers.length === 0) {
        alert('Veuillez sélectionner au moins un participant');
        return;
    }

    try {
        // Préparer les données
        const formData = new FormData();
        formData.append('action', 'create_group');
        formData.append('group_name', groupName);
        formData.append('group_description', groupDescription);
        formData.append('members', JSON.stringify(selectedGroupMembers.map(m => m.id)));

        if (groupPhotoFile) {
            formData.append('group_photo', groupPhotoFile);
        }

        // Afficher un indicateur de chargement
        const createButton = document.querySelector('[onclick="createGroup()"]');
        const originalText = createButton.textContent;
        createButton.textContent = 'Création...';
        createButton.disabled = true;

        const response = await fetch('?action=create_group', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        const data = await response.json();

        if (data.success) {
            alert('Groupe créé avec succès !');
            closeNewGroup();
            // Recharger la page pour afficher le nouveau groupe
            window.location.reload();
        } else {
            throw new Error(data.error || 'Erreur lors de la création du groupe');
        }

    } catch (error) {
        console.error('Erreur création groupe:', error);
        alert('Erreur lors de la création du groupe: ' + error.message);
    } finally {
        // Restaurer le bouton
        const createButton = document.querySelector('[onclick="createGroup()"]');
        if (createButton) {
            createButton.textContent = 'Créer le groupe';
            createButton.disabled = false;
        }
    }
}

function startConversation(userId, userName) {
    closeNewConversation();
    loadConversation(userId, userName);
}

function loadConversation(userId, userName, userStatus = 'en ligne') {
    currentConversationUserId = userId;

    // Arrêter le polling précédent et redémarrer
    stopNotificationPolling();

    // Afficher le chat
    document.getElementById('emptyState').style.display = 'none';
    document.getElementById('chatContainer').style.display = 'flex';

    // Mettre à jour l'en-tête
    document.getElementById('chatUserName').textContent = userName;
    document.getElementById('chatUserStatus').textContent = userStatus;
    const initials = userName.split(' ').map(n => n[0]).join('').toUpperCase();
    document.getElementById('chatUserInitials').textContent = initials;

    // Marquer la conversation comme active
    document.querySelectorAll('.conversation-item').forEach(item => {
        item.style.background = '';
    });

    // Trouver et marquer la conversation active
    const conversations = document.querySelectorAll('.conversation-item');
    conversations.forEach(item => {
        const onclick = item.getAttribute('onclick');
        if (onclick && onclick.includes(userId.toString())) {
            item.style.background = '#e7f3ff';
        }
    });

    // Mettre à jour l'état des boutons d'appel
    if (webrtcInitialized && window.webrtcCaller) {
        updateCallButtonsStatus('ready');
    } else {
        updateCallButtonsStatus('hidden');
        // Essayer d'initialiser WebRTC en arrière-plan
        ensureWebRTCReady().catch(() => {
            // Ignorer les erreurs, on réessaiera lors du clic
        });
    }

    // Charger les messages
    loadMessages(userId);

    // Démarrer le polling pour les messages en temps réel
    startMessagePolling();
}

async function loadMessages(userId) {
    const messagesList = document.getElementById('messagesList');
    messagesList.innerHTML = '<div style="text-align: center; padding: 40px; color: #8696a0;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 16px;"></i><p>Chargement...</p></div>';

    try {
        const data = await apiCall(`?action=messages&user_id=${userId}`);
        displayMessages(data.messages || []);
    } catch (error) {
        console.error('Erreur chargement messages:', error);
        messagesList.innerHTML = '<div style="text-align: center; padding: 40px; color: #ef4444;"><i class="fas fa-exclamation-triangle" style="font-size: 32px; margin-bottom: 16px;"></i><p>Erreur de chargement</p><button onclick="loadMessages(' + userId + ')" style="background: #00a884; color: white; border: none; padding: 8px 16px; border-radius: 20px; cursor: pointer; margin-top: 8px;">Réessayer</button></div>';
    }
}

function displayMessages(messages) {
    const messagesList = document.getElementById('messagesList');
    // const currentUserId définie globalement

    // Stocker tous les messages pour la recherche
    allMessages = messages || [];

    // Mettre à jour lastMessageId pour le polling
    if (messages && messages.length > 0) {
        lastMessageId = Math.max(...messages.map(m => parseInt(m.id)));
    }

    if (messages.length === 0) {
        messagesList.innerHTML = '<div style="text-align: center; padding: 60px 20px; color: #8696a0;"><i class="fas fa-comment-dots" style="font-size: 48px; margin-bottom: 16px; opacity: 0.4;"></i><p>Aucun message</p><p style="font-size: 13px; margin-top: 4px;">Envoyez le premier message</p></div>';
        return;
    }

    let html = '';
    messages.forEach(message => {
        const isSent = message.sender_id == currentUserId;
        const time = new Date(message.created_at).toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit'
        });

        html += `
            <div style="display: flex; flex-direction: column; max-width: 65%; ${isSent ? 'align-self: flex-end;' : 'align-self: flex-start;'}">
                <div style="border-radius: 7.5px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 2px; overflow: hidden; ${isSent ? 'background: #d9fdd3; color: #111b21;' : 'background: #ffffff; color: #111b21;'}">
                    ${renderMessageContent(message)}
                    <div style="padding: 4px 12px 6px 12px; display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 11px; ${isSent ? 'color: #53bdeb;' : 'color: #8696a0;'}">
                        <span style="white-space: nowrap;">${time}</span>
                        ${isSent ? '<i class="fas fa-check-double" style="font-size: 16px;"></i>' : ''}
                    </div>
                </div>
            </div>
        `;
    });

    messagesList.innerHTML = html;
    messagesList.scrollTop = messagesList.scrollHeight;
}

function renderMessageContent(message) {
    const hasContent = message.content && message.content.trim();
    let content = '';

    // Rendu selon le type de message
    switch (message.message_type) {
        case 'image':
            if (message.file_path) {
                content += `
                    <div style="margin-bottom: ${hasContent ? '8px' : '0'};">
                        <img src="${message.file_path}"
                             style="max-width: 300px; max-height: 200px; border-radius: 8px; cursor: pointer;"
                             onclick="openImageViewer('${message.file_path}')"
                             alt="Image" />
                    </div>
                `;
            }
            break;

        case 'voice':
            if (message.file_path) {
                content += `
                    <div style="padding: 8px 12px; margin-bottom: ${hasContent ? '8px' : '0'};">
                        <div style="display: flex; align-items: center; gap: 12px; background: rgba(0,0,0,0.05); border-radius: 20px; padding: 8px 12px;">
                            <i class="fas fa-play-circle" style="font-size: 32px; color: #00a884; cursor: pointer;" onclick="playAudio('${message.file_path}')"></i>
                            <div style="flex: 1;">
                                <div style="font-size: 13px; font-weight: 500;">Message vocal</div>
                                <div style="font-size: 12px; opacity: 0.7;">Cliquer pour écouter</div>
                            </div>
                            <i class="fas fa-microphone" style="color: #8696a0;"></i>
                        </div>
                    </div>
                `;
            }
            break;

        case 'video':
            if (message.file_path) {
                content += `
                    <div style="margin-bottom: ${hasContent ? '8px' : '0'};">
                        <video controls style="max-width: 300px; max-height: 200px; border-radius: 8px;">
                            <source src="${message.file_path}" type="video/mp4">
                            Votre navigateur ne supporte pas la vidéo.
                        </video>
                    </div>
                `;
            }
            break;

        case 'file':
        default:
            if (message.file_path) {
                const fileName = message.file_path.split('/').pop();
                const fileIcon = getFileIconFromPath(message.file_path);
                content += `
                    <div style="padding: 8px 12px; margin-bottom: ${hasContent ? '8px' : '0'};">
                        <div style="display: flex; align-items: center; gap: 12px; background: rgba(0,0,0,0.05); border-radius: 12px; padding: 12px;">
                            <i class="${fileIcon}" style="font-size: 32px; color: #8696a0;"></i>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 14px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${fileName}</div>
                                <div style="font-size: 12px; opacity: 0.7;">Fichier</div>
                            </div>
                            <a href="${message.file_path}" download style="color: #00a884; text-decoration: none; padding: 8px;">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                `;
            }
            break;
    }

    // Ajouter le contenu texte si présent
    if (hasContent) {
        content += `<div style="padding: ${content ? '0 12px 8px 12px' : '8px 12px 6px 12px'}; font-size: 14.2px; line-height: 19px;">${escapeHtml(message.content)}</div>`;
    }

    return content || '<div style="padding: 8px 12px 6px 12px; font-size: 14.2px; line-height: 19px;">Message</div>';
}

function getFileIconFromPath(filePath) {
    const ext = filePath.split('.').pop().toLowerCase();

    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) return 'fas fa-image';
    if (['mp3', 'wav', 'ogg', 'webm'].includes(ext)) return 'fas fa-music';
    if (['mp4', 'webm', 'ogg'].includes(ext)) return 'fas fa-video';
    if (ext === 'pdf') return 'fas fa-file-pdf';
    if (['doc', 'docx'].includes(ext)) return 'fas fa-file-word';
    if (ext === 'txt') return 'fas fa-file-alt';
    return 'fas fa-file';
}

function openImageViewer(imageSrc) {
    const modal = document.createElement('div');
    modal.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); display: flex; align-items: center; justify-content: center; z-index: 3000; cursor: pointer;';

    const img = document.createElement('img');
    img.src = imageSrc;
    img.style.cssText = 'max-width: 90%; max-height: 90%; border-radius: 12px;';

    modal.appendChild(img);
    modal.onclick = () => modal.remove();
    document.body.appendChild(modal);
}

function playAudio(audioSrc) {
    const audio = new Audio(audioSrc);
    audio.play().catch(error => {
        console.error('Erreur lecture audio:', error);
        alert('Impossible de lire le message vocal');
    });
}

// Recherche dans les messages
let allMessages = [];
let searchResults = [];
let currentSearchIndex = -1;

function toggleMessageSearch() {
    const searchBar = document.getElementById('messageSearchBar');
    const searchBtn = document.getElementById('searchToggleBtn');

    if (searchBar.style.display === 'none' || !searchBar.style.display) {
        searchBar.style.display = 'block';
        searchBtn.style.background = '#e7f3ff';
        document.getElementById('messageSearchInput').focus();
    } else {
        hideMessageSearch();
    }
}

function hideMessageSearch() {
    const searchBar = document.getElementById('messageSearchBar');
    const searchBtn = document.getElementById('searchToggleBtn');

    searchBar.style.display = 'none';
    searchBtn.style.background = 'none';
    clearMessageSearch();
}

function clearMessageSearch() {
    document.getElementById('messageSearchInput').value = '';
    document.getElementById('searchResults').innerHTML = '';
    searchResults = [];
    currentSearchIndex = -1;

    // Remettre l'affichage normal des messages
    displayMessages(allMessages);
}

function searchMessages() {
    const query = document.getElementById('messageSearchInput').value.trim().toLowerCase();
    const resultsDiv = document.getElementById('searchResults');

    if (!query) {
        clearMessageSearch();
        return;
    }

    // Rechercher dans tous les messages
    searchResults = allMessages.filter(message =>
        message.content && message.content.toLowerCase().includes(query)
    );

    // Afficher les résultats
    if (searchResults.length === 0) {
        resultsDiv.innerHTML = 'Aucun résultat trouvé';
        displayMessages(allMessages);
    } else {
        resultsDiv.innerHTML = `${searchResults.length} message${searchResults.length > 1 ? 's' : ''} trouvé${searchResults.length > 1 ? 's' : ''}`;
        highlightSearchResults(query);
    }
}

function highlightSearchResults(query) {
    const messagesList = document.getElementById('messagesList');
    // const currentUserId définie globalement

    let html = '';
    allMessages.forEach(message => {
        const isSent = message.sender_id == currentUserId;
        const time = new Date(message.created_at).toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit'
        });

        const isMatch = message.content && message.content.toLowerCase().includes(query.toLowerCase());
        const opacity = isMatch ? '1' : '0.3';

        let content = message.content || '';
        if (isMatch && content) {
            // Surligner le texte trouvé
            const regex = new RegExp(`(${escapeRegExp(query)})`, 'gi');
            content = content.replace(regex, '<mark style="background: yellow; padding: 0 2px; border-radius: 2px;">$1</mark>');
        }

        html += `
            <div style="display: flex; flex-direction: column; max-width: 65%; ${isSent ? 'align-self: flex-end;' : 'align-self: flex-start;'}; opacity: ${opacity};">
                <div style="border-radius: 7.5px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 2px; overflow: hidden; ${isSent ? 'background: #d9fdd3; color: #111b21;' : 'background: #ffffff; color: #111b21;'}">
                    ${isMatch ? `<div style="padding: 8px 12px 6px 12px; font-size: 14.2px; line-height: 19px;">${content}</div>` : renderMessageContent(message)}
                    <div style="padding: 4px 12px 6px 12px; display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 11px; ${isSent ? 'color: #53bdeb;' : 'color: #8696a0;'}">
                        <span style="white-space: nowrap;">${time}</span>
                        ${isSent ? '<i class="fas fa-check-double" style="font-size: 16px;"></i>' : ''}
                    </div>
                </div>
            </div>
        `;
    });

    messagesList.innerHTML = html;
    messagesList.scrollTop = messagesList.scrollHeight;
}

function escapeRegExp(string) {
    return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

async function sendMessage(event) {
    event.preventDefault();

    const input = document.getElementById('messageInput');
    const message = input.value.trim();

    console.log('=== ENVOI MESSAGE ===');
    console.log('currentConversationUserId:', currentConversationUserId);
    console.log('message:', message);
    console.log('selectedFiles.length:', selectedFiles.length);

    if (!currentConversationUserId) {
        console.error('Pas de conversation sélectionnée');
        alert('Sélectionnez une conversation d\'abord');
        return;
    }

    if (!message && selectedFiles.length === 0) {
        console.error('Pas de message ni de fichier');
        return;
    }

    const sendButton = document.getElementById('sendButton');
    const originalContent = sendButton.innerHTML;
    sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    sendButton.disabled = true;

    try {
        if (selectedFiles.length > 0) {
            console.log('Envoi avec fichiers...');
            // Envoi avec fichiers
            await sendMessageWithFiles(message);
        } else {
            console.log('Envoi message texte simple...');
            // Envoi message texte simple
            const payload = {
                action: 'send',
                recipient_id: currentConversationUserId,
                content: message,
                message_type: 'text'
            };
            console.log('Payload:', payload);

            const data = await apiCall('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            console.log('Réponse API:', data);

            if (!data.success) {
                throw new Error(data.error || 'Erreur inconnue');
            }
        }

        console.log('Message envoyé avec succès');

        // Nettoyer et recharger
        input.value = '';
        selectedFiles = [];
        const preview = document.getElementById('filePreview');
        if (preview) preview.remove();
        document.getElementById('fileInput').value = '';

        await loadMessages(currentConversationUserId);
        const messagesList = document.getElementById('messagesList');
        messagesList.scrollTop = messagesList.scrollHeight;

    } catch (error) {
        console.error('Erreur envoi message:', error);
        alert('Erreur lors de l\'envoi: ' + error.message);
    } finally {
        sendButton.innerHTML = originalContent;
        sendButton.disabled = false;
        input.focus();
    }
}

async function sendMessageWithFiles(message) {
    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('recipient_id', currentConversationUserId);
    formData.append('content', message);

    // Déterminer le type de message
    let messageType = 'file';
    if (selectedFiles.length === 1) {
        const file = selectedFiles[0];
        if (file.type.startsWith('image/')) messageType = 'image';
        else if (file.type.startsWith('audio/')) messageType = 'audio';
        else if (file.type.startsWith('video/')) messageType = 'video';
    }

    formData.append('message_type', messageType);

    // Ajouter les fichiers
    selectedFiles.forEach((file, index) => {
        formData.append(`file_${index}`, file);
    });

    const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
    const url = `${basePath}/api/messages-simple.php`;
    console.log('Envoi fichiers vers:', url);

    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    });

    const data = await response.json();
    if (!data.success) {
        throw new Error(data.error || 'Erreur envoi fichier');
    }
}

// Gestion des emojis
function toggleEmojiPicker() {
    const picker = document.getElementById('emojiPicker');
    picker.style.display = picker.style.display === 'none' ? 'block' : 'none';
}

function insertEmoji(emoji) {
    const input = document.getElementById('messageInput');
    input.value += emoji;
    input.focus();
    setTimeout(() => {
        document.getElementById('emojiPicker').style.display = 'none';
    }, 100);
}

// Gestion des fichiers
function handleFileSelect(event) {
    const files = Array.from(event.target.files);
    selectedFiles = files;

    // Afficher aperçu des fichiers sélectionnés
    showFilePreview(files);
}

function showFilePreview(files) {
    if (files.length === 0) return;

    const preview = document.createElement('div');
    preview.id = 'filePreview';
    preview.style.cssText = 'background: #f0f2f5; padding: 8px 16px; border-bottom: 1px solid #e9edef; display: flex; align-items: center; gap: 8px; font-size: 13px; color: #8696a0;';

    files.forEach((file, index) => {
        const fileItem = document.createElement('div');
        fileItem.style.cssText = 'display: flex; align-items: center; gap: 6px; background: white; padding: 6px 12px; border-radius: 16px;';

        const icon = getFileIcon(file.type);
        fileItem.innerHTML = `
            <i class="${icon}" style="font-size: 16px;"></i>
            <span>${file.name}</span>
            <button onclick="removeFile(${index})" style="background: none; border: none; color: #8696a0; cursor: pointer; padding: 2px;">
                <i class="fas fa-times"></i>
            </button>
        `;
        preview.appendChild(fileItem);
    });

    const existingPreview = document.getElementById('filePreview');
    if (existingPreview) existingPreview.remove();

    document.querySelector('#inputContainer').parentNode.parentNode.insertBefore(preview, document.querySelector('#inputContainer').parentNode);
}

function removeFile(index) {
    selectedFiles.splice(index, 1);
    if (selectedFiles.length === 0) {
        const preview = document.getElementById('filePreview');
        if (preview) preview.remove();
        document.getElementById('fileInput').value = '';
    } else {
        showFilePreview(selectedFiles);
    }
}

function getFileIcon(fileType) {
    if (fileType.startsWith('image/')) return 'fas fa-image';
    if (fileType.startsWith('audio/')) return 'fas fa-music';
    if (fileType.startsWith('video/')) return 'fas fa-video';
    if (fileType.includes('pdf')) return 'fas fa-file-pdf';
    if (fileType.includes('word')) return 'fas fa-file-word';
    return 'fas fa-file';
}

// Enregistrement vocal
async function toggleVoiceRecording() {
    if (!currentConversationUserId) {
        alert('Sélectionnez une conversation d\'abord');
        return;
    }

    const voiceButton = document.getElementById('voiceButton');
    const inputContainer = document.getElementById('inputContainer');

    if (!isRecording) {
        await startVoiceRecording();
    } else {
        await stopVoiceRecording();
    }
}

async function startVoiceRecording() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm' });
        audioChunks = [];

        mediaRecorder.ondataavailable = (event) => {
            if (event.data.size > 0) {
                audioChunks.push(event.data);
            }
        };

        mediaRecorder.onstop = async () => {
            const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
            await sendVoiceMessage(audioBlob);

            // Arrêter le stream
            stream.getTracks().forEach(track => track.stop());
        };

        mediaRecorder.start();
        isRecording = true;
        recordingStartTime = Date.now();

        // Mettre à jour l'interface
        const voiceButton = document.getElementById('voiceButton');
        voiceButton.style.color = '#ef4444';
        voiceButton.innerHTML = '<i class="fas fa-stop"></i>';

        // Afficher l'indicateur d'enregistrement
        showRecordingIndicator();

    } catch (error) {
        console.error('Erreur accès microphone:', error);
        alert('Impossible d\'accéder au microphone. Vérifiez les permissions.');
    }
}

async function stopVoiceRecording() {
    if (mediaRecorder && isRecording) {
        mediaRecorder.stop();
        isRecording = false;

        // Restaurer l'interface
        const voiceButton = document.getElementById('voiceButton');
        voiceButton.style.color = '#8696a0';
        voiceButton.innerHTML = '<i class="fas fa-microphone"></i>';

        // Cacher l'indicateur
        hideRecordingIndicator();
    }
}

function showRecordingIndicator() {
    const indicator = document.createElement('div');
    indicator.id = 'recordingIndicator';
    indicator.style.cssText = 'background: #ef4444; color: white; padding: 8px 16px; display: flex; align-items: center; gap: 8px; font-size: 14px; border-radius: 20px; animation: pulse 1.5s ease-in-out infinite alternate;';
    indicator.innerHTML = '<i class="fas fa-microphone"></i><span id="recordingTime">0:00</span> Enregistrement...';

    document.querySelector('#inputContainer').parentNode.parentNode.insertBefore(indicator, document.querySelector('#inputContainer').parentNode);

    // Mettre à jour le temps d'enregistrement
    const updateTime = () => {
        if (!isRecording) return;
        const elapsed = Math.floor((Date.now() - recordingStartTime) / 1000);
        const minutes = Math.floor(elapsed / 60);
        const seconds = elapsed % 60;
        document.getElementById('recordingTime').textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        setTimeout(updateTime, 1000);
    };
    updateTime();
}

function hideRecordingIndicator() {
    const indicator = document.getElementById('recordingIndicator');
    if (indicator) indicator.remove();
}

async function sendVoiceMessage(audioBlob) {
    console.log('=== ENVOI MESSAGE VOCAL ===');
    console.log('audioBlob size:', audioBlob.size);
    console.log('currentConversationUserId:', currentConversationUserId);

    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('recipient_id', currentConversationUserId);
    formData.append('content', 'Message vocal');
    formData.append('message_type', 'voice');
    formData.append('voice_message', audioBlob, 'voice_message.webm');

    try {
        const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
        const url = `${basePath}/api/messages-simple.php`;
        console.log('Envoi message vocal vers:', url);

        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });

        console.log('Réponse HTTP:', response.status, response.statusText);

        const text = await response.text();
        console.log('Réponse brute:', text);

        const data = JSON.parse(text);
        console.log('Données JSON:', data);

        if (data.success) {
            console.log('Message vocal envoyé avec succès');
            await loadMessages(currentConversationUserId);
            const messagesList = document.getElementById('messagesList');
            messagesList.scrollTop = messagesList.scrollHeight;
        } else {
            throw new Error(data.error || 'Erreur envoi message vocal');
        }
    } catch (error) {
        console.error('Erreur envoi message vocal:', error);
        alert('Erreur lors de l\'envoi du message vocal: ' + error.message);
    }
}

// Notifications en temps réel
let notificationInterval = null;
let lastMessageTimestamp = null;

function startNotificationPolling() {
    if (notificationInterval) clearInterval(notificationInterval);

    notificationInterval = setInterval(async () => {
        if (currentConversationUserId) {
            await checkForNewMessages();
        }
    }, 3000); // Vérifier toutes les 3 secondes
}

function stopNotificationPolling() {
    if (notificationInterval) {
        clearInterval(notificationInterval);
        notificationInterval = null;
    }
}

async function checkForNewMessages() {
    try {
        const data = await apiCall(`?action=messages&user_id=${currentConversationUserId}`);

        if (data.messages && data.messages.length > 0) {
            const lastMessage = data.messages[data.messages.length - 1];
            const messageTime = new Date(lastMessage.created_at).getTime();

            // Si c'est un nouveau message
            if (!lastMessageTimestamp || messageTime > lastMessageTimestamp) {
                lastMessageTimestamp = messageTime;

                // Ne pas afficher de notification pour nos propres messages
                if (lastMessage.sender_id != currentUserId) {
                    showNotification(`Nouveau message de ${lastMessage.sender_prenom}`);
                }

                // Rafraîchir l'affichage des messages
                displayMessages(data.messages);
            }
        }
    } catch (error) {
        console.error('Erreur vérification nouveaux messages:', error);
    }
}

function showNotification(message) {
    // Vérifier les permissions de notification
    if (Notification.permission === 'granted') {
        new Notification('I-Tatitra Messages', {
            body: message,
            icon: '/favicon.ico'
        });
    }

    // Notification visuelle dans l'interface
    const notification = document.createElement('div');
    notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #00a884; color: white; padding: 12px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 2000; font-size: 14px; max-width: 300px; animation: slideIn 0.3s ease-out;';
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-comment" style="font-size: 16px;"></i>
            <span>${message}</span>
        </div>
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-in forwards';
        setTimeout(() => notification.remove(), 300);
    }, 4000);
}

// Appels WebRTC
let webrtcInitialized = false;

function startAudioCall() {
    if (!currentConversationUserId) {
        alert('Sélectionnez une conversation d\'abord');
        return;
    }

    updateCallButtonsStatus('calling');

    // Initialiser WebRTC si pas encore fait
    ensureWebRTCReady().then(() => {
        if (window.webrtcCaller) {
            window.webrtcCaller.startAudioCall(currentConversationUserId);
        } else {
            updateCallButtonsStatus('error');
            alert('Impossible d\'initialiser le système d\'appel');
        }
    }).catch(error => {
        console.error('Erreur initialisation WebRTC:', error);
        updateCallButtonsStatus('error');
        alert('Erreur lors de l\'initialisation des appels: ' + error.message);
    });
}

function startVideoCall() {
    if (!currentConversationUserId) {
        alert('Sélectionnez une conversation d\'abord');
        return;
    }

    updateCallButtonsStatus('calling');

    // Initialiser WebRTC si pas encore fait
    ensureWebRTCReady().then(() => {
        if (window.webrtcCaller) {
            window.webrtcCaller.startVideoCall(currentConversationUserId);
        } else {
            updateCallButtonsStatus('error');
            alert('Impossible d\'initialiser le système d\'appel');
        }
    }).catch(error => {
        console.error('Erreur initialisation WebRTC:', error);
        updateCallButtonsStatus('error');
        alert('Erreur lors de l\'initialisation des appels: ' + error.message);
    });
}

async function ensureWebRTCReady() {
    if (webrtcInitialized && window.webrtcCaller) {
        return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
        let attempts = 0;
        const maxAttempts = 50; // 5 secondes maximum

        const checkWebRTC = () => {
            attempts++;

            if (window.WebRTCCaller && currentUserId) {
                try {
                    // Vérifier si webrtcCaller existe déjà
                    if (!window.webrtcCaller) {
                        window.webrtcCaller = new window.WebRTCCaller();
                    }
                    webrtcInitialized = true;
                    updateCallButtonsStatus('ready');
                    console.log('WebRTC initialisé avec succès');
                    resolve();
                } catch (error) {
                    console.error('Erreur création WebRTCCaller:', error);
                    updateCallButtonsStatus('error');
                    reject(error);
                }
            } else if (attempts >= maxAttempts) {
                updateCallButtonsStatus('error');
                reject(new Error('Timeout d\'initialisation WebRTC'));
            } else {
                setTimeout(checkWebRTC, 100);
            }
        };

        checkWebRTC();
    });
}

function updateCallButtonsStatus(status) {
    const videoBtn = document.getElementById('videoCallBtn');
    const audioBtn = document.getElementById('audioCallBtn');
    const videoStatus = document.getElementById('videoCallStatus');
    const audioStatus = document.getElementById('audioCallStatus');

    if (!videoBtn || !audioBtn) return;

    switch (status) {
        case 'ready':
            videoStatus.style.display = 'block';
            audioStatus.style.display = 'block';
            videoStatus.style.background = '#10b981'; // Vert
            audioStatus.style.background = '#10b981';
            videoBtn.title = 'Appel vidéo (disponible)';
            audioBtn.title = 'Appel audio (disponible)';
            break;
        case 'calling':
            videoStatus.style.background = '#f59e0b'; // Orange
            audioStatus.style.background = '#f59e0b';
            videoBtn.title = 'Appel en cours...';
            audioBtn.title = 'Appel en cours...';
            break;
        case 'error':
            videoStatus.style.display = 'block';
            audioStatus.style.display = 'block';
            videoStatus.style.background = '#ef4444'; // Rouge
            audioStatus.style.background = '#ef4444';
            videoBtn.title = 'Appel vidéo (indisponible)';
            audioBtn.title = 'Appel audio (indisponible)';
            break;
        case 'hidden':
        default:
            videoStatus.style.display = 'none';
            audioStatus.style.display = 'none';
            break;
    }
}

// Initialisation WebRTC
function initializeWebRTC() {
    // Initialisation différée pour éviter les problèmes de timing
    setTimeout(() => {
        ensureWebRTCReady().then(() => {
            window.currentUserName = document.querySelector('h1')?.textContent || 'Utilisateur';
            console.log('WebRTC initialisé automatiquement au chargement');
        }).catch(error => {
            console.warn('Initialisation WebRTC différée:', error.message);
            // Pas d'alerte ici, on initialisera à la demande
        });
    }, 1000);
}

// Polling pour les messages en temps réel
let messagePollingInterval = null;
let lastMessageId = 0;

function startMessagePolling() {
    if (messagePollingInterval) {
        clearInterval(messagePollingInterval);
    }

    messagePollingInterval = setInterval(async () => {
        if (currentConversationUserId) {
            try {
                const response = await fetch(`?action=check_new_messages&user_id=${currentConversationUserId}&last_message_id=${lastMessageId}`, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    if (data.success && data.hasNewMessages) {
                        // Recharger les messages de manière fluide
                        await refreshMessages();
                    }
                }
            } catch (error) {
                console.error('Erreur polling messages:', error);
            }
        }
    }, 1000); // Vérifier toutes les secondes
}

function stopMessagePolling() {
    if (messagePollingInterval) {
        clearInterval(messagePollingInterval);
        messagePollingInterval = null;
    }
}

async function refreshMessages() {
    if (!currentConversationUserId) return;

    try {
        const data = await apiCall(`?action=messages&user_id=${currentConversationUserId}`);
        const messagesList = document.getElementById('messagesList');
        const wasAtBottom = messagesList.scrollTop + messagesList.clientHeight >= messagesList.scrollHeight - 10;

        displayMessages(data.messages || []);

        // Mettre à jour lastMessageId
        if (data.messages && data.messages.length > 0) {
            lastMessageId = Math.max(...data.messages.map(m => parseInt(m.id)));
        }

        // Auto-scroll uniquement si l'utilisateur était déjà en bas
        if (wasAtBottom) {
            setTimeout(() => {
                messagesList.scrollTop = messagesList.scrollHeight;
            }, 100);
        }
    } catch (error) {
        console.error('Erreur refresh messages:', error);
    }
}

// Polling pour les signaux WebRTC
let webrtcPollingInterval = null;

function startWebRTCPolling() {
    if (webrtcPollingInterval) clearInterval(webrtcPollingInterval);

    webrtcPollingInterval = setInterval(async () => {
        try {
            const basePath = window.location.pathname.includes('/I-Tatitra') ? '/I-Tatitra' : '';
            const response = await fetch(`${basePath}/api/webrtc-signaling.php`, {
                method: 'GET',
                credentials: 'same-origin'
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success && data.signals && data.signals.length > 0) {
                    processWebRTCSignals(data.signals);
                }
            }
        } catch (error) {
            console.error('Erreur polling WebRTC:', error);
        }
    }, 2000);
}

function processWebRTCSignals(signals) {
    signals.forEach(signal => {
        const signalData = JSON.parse(signal.signal_data || '{}');

        switch (signal.signal_type) {
            case 'call-offer':
                if (window.webrtcCaller) {
                    window.webrtcCaller.showIncomingCall(
                        signal.from_user_id,
                        signalData.callerName || 'Utilisateur',
                        signalData.callType || 'audio',
                        signalData.offer || null
                    );
                }
                break;

            case 'call-answer':
                if (window.webrtcCaller && window.webrtcCaller.currentCall) {
                    console.log('Appel accepté par:', signal.from_user_id);
                    window.webrtcCaller.handleCallAnswer(signalData.answer);
                }
                break;

            case 'call-reject':
                console.log('Appel rejeté par:', signal.from_user_id);
                if (window.webrtcCaller) {
                    window.webrtcCaller.handleCallReject();
                }
                break;

            case 'call-end':
                console.log('Appel terminé par:', signal.from_user_id);
                if (window.webrtcCaller) {
                    window.webrtcCaller.endCall(false); // Ne pas renvoyer le signal
                }
                break;

            case 'ice-candidate':
                if (window.webrtcCaller && window.webrtcCaller.localConnection && signalData.candidate) {
                    console.log('Candidat ICE reçu');
                    // Vérifier l'état de la connexion avant d'ajouter le candidat
                    const connection = window.webrtcCaller.localConnection;
                    if (connection.remoteDescription && connection.remoteDescription.type) {
                        connection.addIceCandidate(new RTCIceCandidate(signalData.candidate))
                            .catch(error => console.error('Erreur ajout candidat ICE:', error));
                    } else {
                        // Mettre en file d'attente les candidats ICE en attendant la remote description
                        if (!window.webrtcCaller.pendingIceCandidates) {
                            window.webrtcCaller.pendingIceCandidates = [];
                        }
                        window.webrtcCaller.pendingIceCandidates.push(new RTCIceCandidate(signalData.candidate));
                        console.log('Candidat ICE mis en attente');
                    }
                }
                break;
        }
    });
}

// Utilitaires
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Gestion des événements
document.addEventListener('DOMContentLoaded', function() {
    const messageInput = document.getElementById('messageInput');

    // Initialiser WebRTC
    initializeWebRTC();
    startWebRTCPolling();

    // Ajouter un bouton pour demander la permission des notifications
    if ('Notification' in window && Notification.permission === 'default') {
        const notifButton = document.createElement('button');
        notifButton.innerHTML = '<i class="fas fa-bell"></i> Activer les notifications';
        notifButton.style.cssText = 'position: fixed; top: 80px; right: 20px; background: #00a884; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; z-index: 1000;';
        notifButton.onclick = function() {
            Notification.requestPermission().then(permission => {
                if (permission === 'granted') {
                    notifButton.remove();
                }
            });
        };
        document.body.appendChild(notifButton);
    }

    // Vérifier les permissions WebRTC au chargement
    checkWebRTCSupport();

    function checkWebRTCSupport() {
        let issues = [];

        // Vérifier getUserMedia
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            issues.push('API getUserMedia non supportée');
        }

        // Vérifier RTCPeerConnection
        if (!window.RTCPeerConnection) {
            issues.push('API RTCPeerConnection non supportée');
        }

        // Vérifier HTTPS (requis pour WebRTC en production)
        if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            issues.push('HTTPS requis pour les appels WebRTC');
        }

        if (issues.length > 0) {
            console.warn('Problèmes WebRTC détectés:', issues);

            // Afficher un avertissement discret
            const warning = document.createElement('div');
            warning.style.cssText = 'position: fixed; bottom: 20px; left: 20px; background: #f59e0b; color: white; padding: 8px 12px; border-radius: 6px; font-size: 12px; z-index: 1000; max-width: 300px;';
            warning.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Appels limités: ${issues.join(', ')}`;
            document.body.appendChild(warning);

            setTimeout(() => warning.remove(), 8000);
        } else {
            console.log('✓ WebRTC entièrement supporté');
        }
    }

    // Ajouter les animations CSS
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        @keyframes pulse {
            from {
                opacity: 0.6;
            }
            to {
                opacity: 1;
            }
        }

        /* Styles pour la scrollbar */
        #conversationsList::-webkit-scrollbar {
            width: 6px;
        }

        #conversationsList::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        #conversationsList::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        #conversationsList::-webkit-scrollbar-thumb:hover {
            background: #a1a1a1;
        }

        /* Styles pour la liste des utilisateurs dans le modal */
        #usersList {
            max-height: 320px;
            overflow-y: auto;
        }

        #usersList::-webkit-scrollbar {
            width: 6px;
        }

        #usersList::-webkit-scrollbar-track {
            background: #f5f6f6;
        }

        #usersList::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        #usersList::-webkit-scrollbar-thumb:hover {
            background: #a1a1a1;
        }
    `;
    document.head.appendChild(style);

    // Gestion du bouton d'envoi
    messageInput.addEventListener('input', function() {
        const sendButton = document.getElementById('sendButton');
        if (this.value.trim()) {
            sendButton.style.color = '#00a884';
        } else {
            sendButton.style.color = '#8696a0';
        }
    });

    // Envoi avec Entrée
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            const form = document.querySelector('form');
            if (form) {
                sendMessage(e);
            }
        }
    });
});

// Fermer les modals en cliquant à l'extérieur
document.addEventListener('click', function(event) {
    const emojiPicker = document.getElementById('emojiPicker');
    const emojiButton = document.querySelector('[onclick="toggleEmojiPicker()"]');

    if (!emojiPicker.contains(event.target) && !emojiButton.contains(event.target)) {
        emojiPicker.style.display = 'none';
    }

    const modal = document.getElementById('newConversationModal');
    if (event.target === modal) {
        closeNewConversation();
    }
});

// Arrêter les pollings quand la page se ferme
window.addEventListener('beforeunload', function() {
    stopMessagePolling();
    if (webrtcPollingInterval) {
        clearInterval(webrtcPollingInterval);
    }
});

// Arrêter/redémarrer les pollings quand la page change de visibilité
document.addEventListener('visibilitychange', function() {
    if (document.visibilityState === 'hidden') {
        stopMessagePolling();
    } else if (document.visibilityState === 'visible' && currentConversationUserId) {
        startMessagePolling();
        updateUserStatus(); // Mettre à jour le statut quand on revient
    }
});

// Fonction pour mettre à jour le statut en ligne en temps réel
async function updateUserStatus() {
    if (!currentConversationUserId) return;

    try {
        const response = await fetch(`?action=get_user_info&user_id=${currentConversationUserId}`);
        const data = await response.json();

        if (data.success) {
            const statusElement = document.getElementById('chatUserStatus');
            if (statusElement) {
                statusElement.textContent = data.user.online_status;

                // Mettre à jour aussi le point coloré dans la liste si visible
                const conversations = document.querySelectorAll('.conversation-item');
                conversations.forEach(item => {
                    const onclick = item.getAttribute('onclick');
                    if (onclick && onclick.includes(currentConversationUserId.toString())) {
                        const statusDot = item.querySelector('[title]');
                        if (statusDot) {
                            if (data.user.is_online) {
                                statusDot.style.background = '#00a884';
                                statusDot.title = 'En ligne';
                            } else {
                                statusDot.style.background = '#8696a0';
                                statusDot.title = 'Hors ligne';
                            }
                        }
                    }
                });
            }
        }
    } catch (error) {
        console.error('Erreur mise à jour statut:', error);
    }
}

// Mettre à jour le statut toutes les 30 secondes
setInterval(updateUserStatus, 30000);
</script>

<!-- Script WebRTC pour les appels -->
<script src="assets/js/webrtc-calls.js"></script>

<?php include 'views/layouts/footer.php'; ?>