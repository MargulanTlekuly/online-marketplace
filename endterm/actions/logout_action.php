<?php
// actions/logout_action.php — Destroy session and log out
require_once '../includes/session_auth.php';

$_SESSION = [];
session_destroy();

session_start();
setFlash('success', 'You have been logged out successfully');
redirectTo('../login.php');