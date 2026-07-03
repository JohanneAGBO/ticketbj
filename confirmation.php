<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/config/connexion.php';

$user_id    = (int)$_SESSION['user_id'];
$commande_id = (int)($_GET['cmd'] ?? 0);

$cmd = $pdo->prepare("SELECT * FROM commandes WHERE id=? AND id_utilisateur=? AND statut='payee'");
$cmd->execute([$commande_id, $user_id]); $cmd = $cmd->fetch();
if (!$cmd) { header('Location: mon-compte.php'); exit; }

// Billets de cette commande
$billets = $pdo->prepare("
    SELECT b.*, e.titre AS ev_titre, e.date_debut, e.lieu, e.ville, tb.nom AS type_nom, tb.prix
    FROM billets b
    JOIN evenements e ON b.id_evenement = e.id
    JOIN types_billet tb ON b.id_type_billet = tb.id
    WHERE b.id_commande = ?
    ORDER BY b.id
");
$billets->execute([$commande_id]);
$billets = $billets->fetchAll();

$page_title = 'Confirmation — TicketBJ';
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:700px;margin:40px auto;padding:0 20px;">
    <div style="text-align:center;margin-bottom:32px;">
        <div style="width:80px;height:80px;background:#d1fae5;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:2rem;color:#065f46;">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        <h1 style="font-size:1.6rem;font-weight:900;margin-bottom:8px;">Paiement confirmé !</h1>
        <p style="color:var(--text-muted);">
            Votre commande <strong>#<?= str_pad($commande_id, 6, '0', STR_PAD_LEFT) ?></strong> a été enregistrée.<br>
            <?= count($billets) ?> billet<?= count($billets)>1?'s':'' ?> prêt<?= count($billets)>1?'s':'' ?> à utiliser.
        </p>
    </div>

    <?php foreach ($billets as $b): ?>
    <div class="billet-mini mb-3">
        <div style="width:56px;height:56px;border-radius:10px;overflow:hidden;flex-shrink:0;background:var(--bg);display:flex;align-items:center;justify-content:center;">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=56x56&data=<?= urlencode('TBJ:'.$b['qr_token']) ?>"
                 style="width:56px;height:56px;" alt="QR">
        </div>
        <div style="flex:1;min-width:0;">
            <div style="font-weight:800;font-size:.9rem;"><?= htmlspecialchars($b['ev_titre']) ?></div>
            <div style="font-size:.78rem;color:var(--text-muted);"><?= htmlspecialchars($b['type_nom']) ?> · <?= date('d/m/Y', strtotime($b['date_debut'])) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['lieu']) ?>, <?= $b['ville'] ?></div>
        </div>
        <a href="/ticketbj/billet.php?token=<?= $b['qr_token'] ?>" class="btn-primary-shop" style="padding:8px 14px;font-size:.78rem;flex-shrink:0;">
            <i class="bi bi-download"></i> Voir
        </a>
    </div>
    <?php endforeach; ?>

    <div style="display:flex;gap:12px;margin-top:24px;flex-wrap:wrap;">
        <a href="/ticketbj/mon-compte.php" class="btn-accent-shop" style="flex:1;justify-content:center;">
            <i class="bi bi-ticket-perforated"></i> Tous mes billets
        </a>
        <a href="/ticketbj/catalogue.php" class="btn-outline-shop" style="flex:1;justify-content:center;">
            <i class="bi bi-calendar3"></i> Voir d'autres événements
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
