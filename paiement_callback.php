<?php
/**
 * Callback GeniusPay — reçoit la confirmation de paiement
 * Ce fichier est appelé automatiquement par GeniusPay après chaque paiement.
 */
require_once __DIR__ . '/config/connexion.php';
require_once __DIR__ . '/config/mail.php';

// Accepter uniquement les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit;
}

// Lire le corps de la requête JSON
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    security_log('CALLBACK_INVALID', 'Corps JSON invalide');
    http_response_code(400); exit;
}

// ── Vérification de la signature HMAC ────────────────────────────────────────
// GeniusPay envoie une signature dans le header X-GeniusPay-Signature
// Elle est calculée avec HMAC-SHA256(corps brut, GENIUSPAY_API_KEY)
$signature_recue = $_SERVER['HTTP_X_GENIUSPAY_SIGNATURE'] ?? '';

if (GENIUSPAY_MODE === 'live') {
    $signature_attendue = hash_hmac('sha256', $raw, GENIUSPAY_API_KEY);
    if (!hash_equals($signature_attendue, $signature_recue)) {
        security_log('CALLBACK_FAKE', "Signature invalide reçue: $signature_recue");
        http_response_code(403); exit;
    }
}

// ── Traitement du paiement ───────────────────────────────────────────────────
// Doc : payload webhook dans data.transaction
$tx          = $data['data']['transaction'] ?? $data;
$commande_id = (int)($tx['metadata']['order_id'] ?? $data['order_id'] ?? 0);
$reference   = trim($tx['reference'] ?? $data['reference'] ?? '');
$statut_pay  = $tx['status'] ?? $data['status'] ?? '';

if (!$commande_id || !$reference) {
    security_log('CALLBACK_INVALID', 'order_id ou reference manquant');
    http_response_code(400); exit;
}

// Charger la commande
$cmd = $pdo->prepare("SELECT * FROM commandes WHERE id=? AND statut='en_attente'");
$cmd->execute([$commande_id]); $commande = $cmd->fetch();

if (!$commande) {
    // Déjà traitée ou inexistante — répondre 200 pour éviter les retries
    http_response_code(200); echo json_encode(['received' => true]); exit;
}

// Doc : statut 'completed' = paiement réussi (aussi accepter 'success' pour compatibilité)
if (in_array($statut_pay, ['completed', 'success', 'SUCCESS'])) {
    // Marquer la commande comme payée
    $pdo->prepare("UPDATE commandes SET statut='payee', reference_geniuspay=? WHERE id=?")
        ->execute([$reference, $commande_id]);

    // Récupérer les items de la commande
    $items = $pdo->prepare("SELECT * FROM commande_items WHERE id_commande=?");
    $items->execute([$commande_id]); $items = $items->fetchAll();

    foreach ($items as $item) {
        // Mettre à jour les quantités vendues
        $pdo->prepare("UPDATE types_billet SET quantite_vendue = quantite_vendue + ? WHERE id=?")
            ->execute([$item['quantite'], $item['id_type_billet']]);

        // Générer les billets QR
        $sb = $pdo->prepare("INSERT INTO billets (id_commande, id_commande_item, id_evenement, id_type_billet, nom_acheteur, prenom_acheteur, qr_token) VALUES (?,?,?,?,?,?,?)");
        $billets_generes = [];
        $user = $pdo->prepare("SELECT nom, prenom, email FROM utilisateurs WHERE id=?");
        $user->execute([$commande['id_utilisateur']]); $user = $user->fetch();
        $type = $pdo->prepare("SELECT nom FROM types_billet WHERE id=?");
        $type->execute([$item['id_type_billet']]); $type = $type->fetch();

        for ($i = 0; $i < $item['quantite']; $i++) {
            $token = bin2hex(random_bytes(20));
            $sb->execute([$commande_id, $item['id'], $item['id_evenement'], $item['id_type_billet'], $user['nom'], $user['prenom'], $token]);
            $billets_generes[] = ['qr_token' => $token, 'type_nom' => $type['nom']];
        }

        // Envoyer les billets par email
        $ev = $pdo->prepare("SELECT titre FROM evenements WHERE id=?");
        $ev->execute([$item['id_evenement']]); $ev = $ev->fetch();
        sendBilletsEmail($user['email'], $user['prenom'], $user['nom'], $billets_generes, $ev['titre'], $commande_id);
    }

    security_log('CALLBACK_OK', "Commande $commande_id payée ref=$reference");
} else {
    // Paiement échoué ou annulé
    $pdo->prepare("UPDATE commandes SET statut='annulee' WHERE id=?")->execute([$commande_id]);
    security_log('CALLBACK_FAIL', "Commande $commande_id refusée status=$statut_pay ref=$reference");
}

http_response_code(200);
echo json_encode(['received' => true]);
