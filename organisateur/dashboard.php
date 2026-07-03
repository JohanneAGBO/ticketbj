<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'organisateur') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$user_id = (int)$_SESSION['user_id'];
$orga = $pdo->prepare("SELECT * FROM organisateurs WHERE id_utilisateur=?");
$orga->execute([$user_id]); $orga = $orga->fetch();
if (!$orga) { header('Location: /ticketbj/auth/logout.php'); exit; }
$orga_id = $orga['id'];

$sq1 = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE id_organisateur=? AND statut='publie'");
$sq1->execute([$orga_id]);
$sq2 = $pdo->prepare("SELECT COUNT(*) FROM billets b JOIN evenements e ON b.id_evenement=e.id WHERE e.id_organisateur=?");
$sq2->execute([$orga_id]);
$sq3 = $pdo->prepare("SELECT COALESCE(SUM(c.montant_total),0) FROM commandes c JOIN commande_items ci ON ci.id_commande=c.id JOIN evenements e ON ci.id_evenement=e.id WHERE e.id_organisateur=? AND c.statut='payee'");
$sq3->execute([$orga_id]);
$stats = ['evenements' => (int)$sq1->fetchColumn(), 'billets' => (int)$sq2->fetchColumn(), 'ca' => (int)$sq3->fetchColumn()];

$sq4 = $pdo->prepare("SELECT e.*, c.nom AS cat_nom, COUNT(b.id) AS nb_billets_vendus FROM evenements e JOIN categories c ON e.id_categorie=c.id LEFT JOIN billets b ON b.id_evenement=e.id WHERE e.id_organisateur=? GROUP BY e.id ORDER BY e.date_debut DESC LIMIT 10");
$sq4->execute([$orga_id]);
$mes_ev = $sq4->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Organisateur — TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span> <span style="font-size:.6rem;opacity:.5;display:block;font-weight:400;">Organisateur</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php" class="active"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php"><i class="bi bi-calendar-event"></i> Mes événements</a>
        <a href="scanner.php"><i class="bi bi-qr-code-scan"></i> Scanner billets</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div>
            <div class="admin-title">Bonjour, <?= htmlspecialchars($_SESSION['user_nom']) ?> !</div>
            <div style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($orga['nom_organisation']) ?></div>
        </div>
        <a href="evenements.php?new=1" class="btn-accent-shop"><i class="bi bi-plus-lg"></i> Créer un événement</a>
    </div>

    <?php if ($orga['statut'] === 'en_attente'): ?>
    <div class="alert-shop alert-warning-shop mb-4"><i class="bi bi-hourglass me-2"></i>Votre compte organisateur est en attente de validation par l'administrateur.</div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['bi-calendar-event','Événements publiés',$stats['evenements'],'si-blue'],
            ['bi-ticket-perforated','Billets vendus',$stats['billets'],'si-green'],
            ['bi-cash-stack','CA Total (FCFA)',number_format($stats['ca'],0,'',"\u{202F}"),'si-orange'],
        ] as $card): ?>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon <?= $card[3] ?>"><i class="bi <?= $card[0] ?>"></i></div>
                <div><div class="stat-val" style="font-size:1.2rem;"><?= $card[2] ?></div><div class="stat-label"><?= $card[1] ?></div></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
            <div style="font-weight:800;">Mes événements</div>
            <a href="evenements.php" style="font-size:.8rem;color:var(--accent);">Gérer →</a>
        </div>
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead><tr><th>Titre</th><th>Date</th><th>Ville</th><th>Billets vendus</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($mes_ev as $ev): ?>
            <tr>
                <td style="font-weight:700;"><?= htmlspecialchars($ev['titre']) ?></td>
                <td style="font-size:.82rem;"><?= date('d/m/Y',strtotime($ev['date_debut'])) ?></td>
                <td><span class="badge-statut bs-blue"><?= $ev['ville'] ?></span></td>
                <td><strong><?= $ev['nb_billets_vendus'] ?></strong></td>
                <td><?php $sc=['publie'=>'bs-green','brouillon'=>'bs-gray','annule'=>'bs-red','termine'=>'bs-orange'][$ev['statut']]??'bs-gray'; ?><span class="badge-statut <?= $sc ?>"><?= ucfirst($ev['statut']) ?></span></td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <a href="scanner.php?event=<?= $ev['id'] ?>" style="background:var(--success);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;"><i class="bi bi-qr-code-scan"></i> Scanner</a>
                        <a href="evenements.php?edit=<?= $ev['id'] ?>" style="background:var(--primary);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;"><i class="bi bi-pencil"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($mes_ev)): ?>
            <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted);">Vous n'avez pas encore d'événements. <a href="evenements.php?new=1" style="color:var(--accent);">Créer le premier →</a></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/whatsapp_bubble.php'; ?>
</body></html>
