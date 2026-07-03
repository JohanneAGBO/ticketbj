<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/config/connexion.php';

$user_id = (int)$_SESSION['user_id'];
$page_title = 'Mes billets — TicketBJ';

$billets = $pdo->prepare("
    SELECT b.*, e.titre AS ev_titre, e.date_debut, e.heure_affichage, e.lieu, e.ville,
           tb.nom AS type_nom, tb.prix, c.operateur, c.reference_geniuspay
    FROM billets b
    JOIN evenements e ON b.id_evenement = e.id
    JOIN types_billet tb ON b.id_type_billet = tb.id
    JOIN commandes c ON b.id_commande = c.id
    WHERE c.id_utilisateur = ?
    ORDER BY b.date_achat DESC
");
$billets->execute([$user_id]);
$billets = $billets->fetchAll();

$user = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
$user->execute([$user_id]); $user = $user->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div class="compte-wrap">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 style="font-size:1.4rem;font-weight:900;">Mes billets</h1>
            <p style="color:var(--text-muted);font-size:.85rem;">Bonjour <?= htmlspecialchars($user['prenom']) ?> — <?= count($billets) ?> billet<?= count($billets)>1?'s':'' ?> au total</p>
        </div>
        <a href="/ticketbj/catalogue.php" class="btn-accent-shop"><i class="bi bi-search me-1"></i>Trouver des événements</a>
    </div>

    <?php if (empty($billets)): ?>
    <div style="text-align:center;padding:60px 20px;background:#fff;border-radius:var(--radius-lg);box-shadow:var(--shadow);">
        <i class="bi bi-ticket-perforated" style="font-size:4rem;color:#ddd;display:block;margin-bottom:16px;"></i>
        <div style="font-size:1.1rem;font-weight:800;margin-bottom:8px;">Vous n'avez pas encore de billets</div>
        <p style="color:var(--text-muted);margin-bottom:20px;">Découvrez les événements à Cotonou et Ouidah</p>
        <a href="/ticketbj/catalogue.php" class="btn-accent-shop"><i class="bi bi-calendar3"></i> Voir les événements</a>
    </div>
    <?php else: ?>

    <!-- Filtre par statut -->
    <?php
    $a_venir  = array_filter($billets, fn($b) => $b['statut'] === 'valide' && strtotime($b['date_debut']) >= time());
    $passes   = array_filter($billets, fn($b) => $b['statut'] !== 'valide' || strtotime($b['date_debut']) < time());
    ?>

    <?php if (!empty($a_venir)): ?>
    <div style="font-weight:800;font-size:1rem;margin-bottom:12px;color:var(--primary);">
        <i class="bi bi-calendar-check me-2"></i>À venir (<?= count($a_venir) ?>)
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:28px;">
        <?php foreach ($a_venir as $b): ?>
        <div class="billet-mini">
            <div style="width:60px;height:60px;border-radius:10px;overflow:hidden;flex-shrink:0;background:var(--bg);display:flex;align-items:center;justify-content:center;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data=<?= urlencode('TBJ:'.$b['qr_token']) ?>"
                     style="width:60px;height:60px;" alt="QR">
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($b['ev_titre']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);">
                    <i class="bi bi-tag me-1"></i><?= htmlspecialchars($b['type_nom']) ?>
                    · <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($b['date_debut'])) ?>
                </div>
                <div style="font-size:.75rem;color:var(--text-muted);">
                    <i class="bi bi-pin-map me-1"></i><?= htmlspecialchars($b['lieu']) ?>, <?= $b['ville'] ?>
                </div>
            </div>
            <a href="/ticketbj/billet.php?token=<?= $b['qr_token'] ?>" class="btn-accent-shop" style="padding:8px 14px;font-size:.78rem;flex-shrink:0;">
                <i class="bi bi-qr-code"></i> QR
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($passes)): ?>
    <div style="font-weight:800;font-size:1rem;margin-bottom:12px;color:var(--text-muted);">
        <i class="bi bi-clock-history me-2"></i>Passés (<?= count($passes) ?>)
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($passes as $b): ?>
        <div class="billet-mini" style="opacity:.65;">
            <div style="width:60px;height:60px;border-radius:10px;background:#eee;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#bbb;font-size:1.5rem;">
                <i class="bi bi-ticket"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:.9rem;"><?= htmlspecialchars($b['ev_titre']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);"><?= htmlspecialchars($b['type_nom']) ?> · <?= date('d/m/Y', strtotime($b['date_debut'])) ?></div>
                <span style="font-size:.7rem;" class="statut-<?= $b['statut'] ?>"><?= ucfirst($b['statut']) ?></span>
            </div>
            <a href="/ticketbj/billet.php?token=<?= $b['qr_token'] ?>" style="font-size:.78rem;color:var(--text-muted);text-decoration:none;">Voir →</a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
