<?php
/**
 * API temporaire pour vérifier l'état de session
 * À SUPPRIMER après validation
 */
session_start();
header("Content-Type: application/json");

echo json_encode([
    "authenticated" => isset($_SESSION['user_id']),
    "user_id" => $_SESSION['user_id'] ?? null,
    "role" => $_SESSION['role'] ?? $_SESSION['user_role'] ?? null,
    "session_id" => session_id(),
    "timestamp" => time()
]);
?>