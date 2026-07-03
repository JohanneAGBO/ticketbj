<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$utilisateurs = $pdo->query("SELECT u.*, COUNT(b.id) AS nb_billets FROM utilisateurs u LEFT JOIN commandes c ON c.id_utilisateur=u.id AND c.statut='payee' LEFT JOIN billets b ON b.id_commande=c.id WHERE u.role='client' GROUP BY u.id ORDER BY u.date_inscription DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Clients — Admin TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php"><i class="bi bi-calendar-event"></i> Événements</a>
        <a href="organisateurs.php"><i class="bi bi-person-workspace"></i> Organisateurs</a>
        <a href="utilisateurs.php" class="active"><i class="bi bi-people"></i> Clients</a>
        <a href="paiements.php"><i class="bi bi-cash-stack"></i> Paiements</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title">Clients (<?= count($utilisateurs) ?>)</div>
        <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
    </div>

    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Billets achetés</th><th>Inscrit le</th></tr></thead>
            <tbody>
            <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.85rem;flex-shrink:0;">
                            <?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:700;"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div>
                        </div>
                    </div>
                </td>
                <td style="color:var(--primary);font-size:.85rem;"><?= htmlspecialchars($u['email']) ?></td>
                <td style="font-size:.85rem;"><?= htmlspecialchars($u['telephone'] ?? '—') ?></td>
                <td><span class="badge-statut <?= $u['nb_billets']>0?'bs-green':'bs-gray' ?>"><?= $u['nb_billets'] ?> billet<?= $u['nb_billets']>1?'s':'' ?></span></td>
                <td style="font-size:.8rem;color:var(--text-muted);"><?= date('d/m/Y',strtotime($u['date_inscription'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($utilisateurs)): ?>
            <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--text-muted);">Aucun client inscrit pour le moment.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body></html>
