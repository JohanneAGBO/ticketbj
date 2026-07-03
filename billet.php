<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/config/connexion.php';

$token   = trim($_GET['token'] ?? '');
$user_id = (int)$_SESSION['user_id'];

if (!$token) { header('Location: mon-compte.php'); exit; }

$b = $pdo->prepare("
    SELECT b.*, e.titre AS ev_titre, e.date_debut, e.heure_affichage, e.lieu, e.ville,
           e.id AS ev_id, tb.nom AS type_nom, tb.prix,
           c.montant_total, c.operateur, c.reference_geniuspay,
           u.nom AS acheteur_nom, u.prenom AS acheteur_prenom
    FROM billets b
    JOIN evenements e ON b.id_evenement = e.id
    JOIN types_billet tb ON b.id_type_billet = tb.id
    JOIN commandes c ON b.id_commande = c.id
    JOIN utilisateurs u ON c.id_utilisateur = u.id
    WHERE b.qr_token = ? AND c.id_utilisateur = ?
");
$b->execute([$token, $user_id]); $b = $b->fetch();
if (!$b) { header('Location: mon-compte.php'); exit; }

$page_title = 'Mon billet — ' . $b['ev_titre'];
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode('TBJ:' . $token);

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:500px;margin:32px auto;padding:0 16px;">
    <div style="margin-bottom:16px;">
        <a href="mon-compte.php" style="color:var(--text-muted);font-size:.85rem;text-decoration:none;"><i class="bi bi-arrow-left me-1"></i>Retour à mes billets</a>
    </div>

    <div class="billet-card" id="billet-print">
        <div class="billet-header">
            <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,.6);margin-bottom:6px;">
                <i class="bi bi-ticket-perforated me-1"></i>Ticket<span style="color:var(--accent);">BJ</span> — Billet officiel
            </div>
            <div class="billet-event-name"><?= htmlspecialchars($b['ev_titre']) ?></div>
            <div class="billet-type"><?= htmlspecialchars($b['type_nom']) ?></div>
        </div>

        <div class="billet-qr">
            <img src="<?= $qr_url ?>" width="200" height="200" alt="QR Code billet">
            <div style="font-size:.7rem;color:var(--text-muted);margin-top:8px;">Présentez ce QR code à l'entrée</div>
        </div>

        <div class="billet-info">
            <?php $rows = [
                ['Événement',    $b['ev_titre']],
                ['Type',         $b['type_nom']],
                ['Date',         date('d/m/Y', strtotime($b['date_debut'])) . ($b['heure_affichage'] ? ' · '.$b['heure_affichage'] : '')],
                ['Lieu',         $b['lieu'].', '.$b['ville']],
                ['Titulaire',    $b['acheteur_prenom'].' '.$b['acheteur_nom']],
                ['Statut',       '<span class="statut-'.htmlspecialchars($b['statut']).'">'.ucfirst($b['statut']).'</span>'],
                ['Prix',         $b['prix']==0 ? 'Gratuit' : number_format($b['prix'],0,'',"\u{202F}").' FCFA'],
            ]; foreach ($rows as $row): ?>
            <div class="billet-row">
                <span class="billet-row-label"><?= $row[0] ?></span>
                <span class="billet-row-val"><?= $row[1] ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="billet-token"><?= strtoupper(substr($token, 0, 8)) . '-' . strtoupper(substr($token, 8, 8)) ?></div>
    </div>

    <?php if ($b['statut'] === 'valide'): ?>
    <div style="display:flex;gap:10px;margin-top:16px;">
        <button onclick="window.print()" class="btn-primary-shop" style="flex:1;justify-content:center;">
            <i class="bi bi-printer"></i> Imprimer
        </button>
        <a href="<?= $qr_url ?>&format=png" download="billet_ticketbj.png" class="btn-outline-shop" style="flex:1;justify-content:center;">
            <i class="bi bi-download"></i> Télécharger
        </a>
    </div>
    <?php endif; ?>
</div>

<style>
@media print {
    .site-header, .site-footer, a[href], button:not([disabled]) { display:none !important; }
    body { background: #fff; }
    #billet-print { box-shadow: none; border: 2px solid #000; max-width: 100%; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
