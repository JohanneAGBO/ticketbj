<?php
// AJAX — Vérifie un code promo et retourne la réduction
header('Content-Type: application/json');
require_once __DIR__ . '/config/connexion.php';

$code   = strtoupper(trim($_GET['code'] ?? ''));
$montant = (int)($_GET['montant'] ?? 0);

if (!$code || $montant <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Paramètres invalides.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT * FROM codes_promo
    WHERE code = ? AND actif = 1
    AND (date_expiration IS NULL OR date_expiration >= CURDATE())
    AND nb_utilisations < nb_utilisations_max
");
$stmt->execute([$code]);
$promo = $stmt->fetch();

if (!$promo) {
    echo json_encode(['ok' => false, 'message' => 'Code invalide, expiré ou épuisé.']);
    exit;
}

$reduction = 0;
if ($promo['type'] === 'pourcentage') {
    $reduction = (int)round($montant * $promo['valeur'] / 100);
} else {
    $reduction = min($promo['valeur'], $montant);
}

echo json_encode([
    'ok'        => true,
    'id'        => $promo['id'],
    'type'      => $promo['type'],
    'valeur'    => $promo['valeur'],
    'reduction' => $reduction,
    'nouveau_montant' => $montant - $reduction,
    'message'   => $promo['type'] === 'pourcentage'
        ? '-' . $promo['valeur'] . '% appliqué'
        : '-' . number_format($reduction, 0, '', ' ') . ' FCFA appliqué',
]);
