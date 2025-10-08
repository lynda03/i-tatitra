<?php
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/session.php';

header('Content-Type: application/json');
SessionManager::start();

echo json_encode([
    'session_data' => $_SESSION,
    'is_logged_in' => SessionManager::isLoggedIn(),
    'user_id' => SessionManager::isLoggedIn() ? SessionManager::getUserId() : null,
    'session_id' => session_id()
]);
?>