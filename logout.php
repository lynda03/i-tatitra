<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';

SessionManager::start();
SessionManager::logout();
?>