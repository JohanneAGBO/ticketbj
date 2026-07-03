<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { http_response_code(403); exit; }
require_once __DIR__ . '/../config/connexion.php';

// Retourner le count non-lu (polling)
if (isset($_GET['count'])) {
    header('Content-Type: application/json');
    echo json_encode(['count' => (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!empty($_POST['all'])) {
        $pdo->exec("UPDATE notifications SET lu=1 WHERE lu=0");
    } elseif (!empty($_POST['id'])) {
        $pdo->prepare("UPDATE notifications SET lu=1 WHERE id=?")->execute([(int)$_POST['id']]);
    }
}
http_response_code(204);
