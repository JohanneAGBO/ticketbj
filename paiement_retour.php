<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/config/connexion.php';
require_once __DIR__ . '/config/geniuspay.php';
require_once __DIR__ . '/config/mail.php';

$status      = $_GET['status'] ?? '';
$commande_id = (int)($_GET['cmd'] ?? 0);
$user_id     = (int)$_SESSION['user_id'];

if (!$commande_id) { header('Location: /ticketbj/index.php'); exit; }

// Charger la commande
$cmd = $pdo->prepare("SELECT * FROM commandes WHERE id=? AND id_utilisateur=?");
$cmd->execute([$commande_id, $user_id]); $commande = $cmd->fetch();
if (!$commande) { header('Location: /ticketbj/index.php'); exit; }

$resultat = ''; // 'ok' | 'pending' | 'error'

// Si la commande est déjà payée (callback déjà reçu), aller directement à confirmation
if ($commande['statut'] === 'payee') {
    header("Location: /ticketbj/confirmation.php?cmd=$commande_id");
    exit;
}

if (in_array($status, ['success', 'completed']) && $commande['statut'] === 'en_attente') {
    // En sandbox : GeniusPay retourne status=success dans l'URL — on fait confiance directement.
    // En live : on vérifie via l'API (le webhook confirme aussi de son côté).
    if (GENIUSPAY_MODE === 'sandbox') {
        $verify = ['paid' => true, 'status' => 'completed'];
    } else {
        $verify = verifierPaiementGeniusPay($commande['reference_geniuspay'] ?? '');
    }

    if ($verify['paid']) {
        // Paiement confirmé — générer les billets
        $pdo->prepare("UPDATE commandes SET statut='payee' WHERE id=?")->execute([$commande_id]);

        $items = $pdo->prepare("SELECT ci.*, tb.nom AS type_nom FROM commande_items ci JOIN types_billet tb ON ci.id_type_billet=tb.id WHERE ci.id_commande=?");
        $items->execute([$commande_id]); $items = $items->fetchAll();

        $user = $pdo->prepare("SELECT nom, prenom, email FROM utilisateurs WHERE id=?");
        $user->execute([$user_id]); $user = $user->fetch();

        $email_billets = $_SESSION['checkout_email_billets'] ?? $user['email'];
        $promo_id      = $_SESSION['checkout_promo_id'] ?? 0;
        unset($_SESSION['checkout_email_billets'], $_SESSION['checkout_promo_id']);

        $billets_generes = [];
        $sb = $pdo->prepare("INSERT INTO billets (id_commande, id_commande_item, id_evenement, id_type_billet, nom_acheteur, prenom_acheteur, qr_token) VALUES (?,?,?,?,?,?,?)");

        foreach ($items as $item) {
            $pdo->prepare("UPDATE types_billet SET quantite_vendue = quantite_vendue + ? WHERE id=?")->execute([$item['quantite'], $item['id_type_billet']]);
            $ev_titre = $pdo->prepare("SELECT titre FROM evenements WHERE id=?");
            $ev_titre->execute([$item['id_evenement']]); $ev_titre = $ev_titre->fetchColumn();

            for ($i = 0; $i < $item['quantite']; $i++) {
                $token = bin2hex(random_bytes(20));
                $sb->execute([$commande_id, $item['id'], $item['id_evenement'], $item['id_type_billet'], $user['nom'], $user['prenom'], $token]);
                $billets_generes[] = ['qr_token' => $token, 'type_nom' => $item['type_nom']];
            }
        }

        if ($promo_id) $pdo->prepare("UPDATE codes_promo SET nb_utilisations=nb_utilisations+1 WHERE id=?")->execute([$promo_id]);

        sendBilletsEmail($email_billets, $user['prenom'], $user['nom'], $billets_generes, $ev_titre ?? 'Événement', $commande_id);
        security_log('PAYMENT_OK', "Commande $commande_id confirmée via retour GeniusPay");

        header("Location: /ticketbj/confirmation.php?cmd=$commande_id");
        exit;
    } else {
        // Paiement pas encore confirmé par l'API (peut arriver si callback arrive avant le retour)
        $resultat = 'pending';
    }
} elseif ($status === 'error') {
    $pdo->prepare("UPDATE commandes SET statut='annulee' WHERE id=?")->execute([$commande_id]);
    security_log('PAYMENT_FAIL', "Commande $commande_id annulée — retour GeniusPay error");
    $resultat = 'error';
} else {
    $resultat = 'pending';
}

$page_title = 'Vérification du paiement — TicketBJ';
require_once __DIR__ . '/includes/header.php';
?>

<main style="max-width:560px;margin:60px auto;padding:0 20px 60px;text-align:center;">

<?php if ($resultat === 'pending'): ?>
    <div style="width:72px;height:72px;background:#fff3cd;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
        <i class="bi bi-hourglass-split" style="font-size:2rem;color:#f59e0b;"></i>
    </div>
    <h1 style="font-size:1.4rem;font-weight:900;margin-bottom:10px;">Paiement en attente de confirmation</h1>
    <p style="color:var(--text-muted);margin-bottom:28px;">
        Votre paiement est en cours de traitement. Cela peut prendre quelques secondes.<br>
        Veuillez ne pas fermer cette page.
    </p>
    <div style="background:#f8f9fa;border-radius:var(--radius-lg);padding:20px;margin-bottom:24px;font-size:.9rem;">
        <strong>Commande #<?= $commande_id ?></strong> — <?= number_format($commande['montant_total'],0,'',"\u{202F}") ?> FCFA
    </div>
    <!-- Vérification automatique toutes les 4 secondes -->
    <script>
    setTimeout(function(){ location.reload(); }, 4000);
    </script>
    <p style="font-size:.8rem;color:var(--text-muted);">Vérification automatique dans quelques secondes...</p>
    <a href="/ticketbj/mon-compte.php" style="color:var(--accent);font-size:.85rem;">Voir mes commandes →</a>

<?php elseif ($resultat === 'error'): ?>
    <div style="width:72px;height:72px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
        <i class="bi bi-x-circle" style="font-size:2rem;color:#dc2626;"></i>
    </div>
    <h1 style="font-size:1.4rem;font-weight:900;margin-bottom:10px;">Paiement échoué</h1>
    <p style="color:var(--text-muted);margin-bottom:28px;">
        Votre paiement n'a pas pu être traité. Vérifiez votre solde Mobile Money et réessayez.
    </p>
    <a href="/ticketbj/evenement.php?id=<?= $commande['id'] ?? '' ?>" class="btn-accent-shop">Réessayer</a>
    <a href="/ticketbj/index.php" style="display:block;margin-top:14px;color:var(--text-muted);font-size:.85rem;">Retour à l'accueil</a>
<?php endif; ?>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
