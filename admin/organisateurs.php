<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

// Approuver / Refuser
if (isset($_GET['approuver'])) {
    $pdo->prepare("UPDATE organisateurs SET statut='approuve' WHERE id=?")->execute([(int)$_GET['approuver']]);
    // Mettre à jour le rôle utilisateur
    $orga = $pdo->prepare("SELECT id_utilisateur FROM organisateurs WHERE id=?");
    $orga->execute([(int)$_GET['approuver']]); $orga = $orga->fetch();
    if ($orga) $pdo->prepare("UPDATE utilisateurs SET role='organisateur' WHERE id=?")->execute([$orga['id_utilisateur']]);
    header('Location: organisateurs.php?ok=approuve'); exit;
}
if (isset($_GET['refuser'])) {
    $pdo->prepare("UPDATE organisateurs SET statut='refuse' WHERE id=?")->execute([(int)$_GET['refuser']]);
    header('Location: organisateurs.php?ok=refuse'); exit;
}

$organisateurs = $pdo->query("SELECT o.*, u.nom, u.prenom, u.email, u.telephone, COUNT(e.id) AS nb_ev FROM organisateurs o JOIN utilisateurs u ON o.id_utilisateur=u.id LEFT JOIN evenements e ON e.id_organisateur=o.id GROUP BY o.id ORDER BY o.statut ASC, o.date_creation DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Organisateurs — Admin TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php"><i class="bi bi-calendar-event"></i> Événements</a>
        <a href="organisateurs.php" class="active"><i class="bi bi-person-workspace"></i> Organisateurs</a>
        <a href="utilisateurs.php"><i class="bi bi-people"></i> Clients</a>
        <a href="paiements.php"><i class="bi bi-cash-stack"></i> Paiements</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title">Gestion des organisateurs</div>
        <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
    </div>

    <?php if (isset($_GET['ok'])): ?>
    <div class="alert-shop alert-success-shop mb-3"><i class="bi bi-check-circle me-2"></i>Organisateur <?= $_GET['ok']==='approuve'?'approuvé':'refusé' ?>.</div>
    <?php endif; ?>

    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead><tr><th>Organisation</th><th>Contact</th><th>Email</th><th>Événements</th><th>Statut</th><th>Inscrit le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($organisateurs as $o): ?>
            <tr>
                <td>
                    <div style="font-weight:700;"><?= htmlspecialchars($o['nom_organisation']) ?></div>
                    <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($o['prenom'].' '.$o['nom']) ?></div>
                </td>
                <td style="font-size:.8rem;"><?= htmlspecialchars($o['telephone'] ?? '—') ?></td>
                <td style="font-size:.8rem;color:var(--primary);"><?= htmlspecialchars($o['email']) ?></td>
                <td><strong><?= $o['nb_ev'] ?></strong></td>
                <td>
                    <?php $sc=['approuve'=>'bs-green','en_attente'=>'bs-yellow','refuse'=>'bs-red'][$o['statut']]??'bs-gray'; ?>
                    <span class="badge-statut <?= $sc ?>"><?= ['approuve'=>'Approuvé','en_attente'=>'En attente','refuse'=>'Refusé'][$o['statut']] ?? $o['statut'] ?></span>
                </td>
                <td style="font-size:.8rem;color:var(--text-muted);"><?= date('d/m/Y',strtotime($o['date_creation'])) ?></td>
                <td>
                    <div style="display:flex;gap:4px;">
                    <?php if ($o['statut'] === 'en_attente'): ?>
                        <a href="?approuver=<?= $o['id'] ?>" style="background:var(--success);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;"><i class="bi bi-check-lg"></i> Approuver</a>
                        <a href="?refuser=<?= $o['id'] ?>" onclick="return confirm('Refuser cet organisateur ?')" style="background:var(--danger);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;"><i class="bi bi-x-lg"></i> Refuser</a>
                    <?php elseif ($o['statut'] === 'approuve'): ?>
                        <a href="?refuser=<?= $o['id'] ?>" onclick="return confirm('Suspendre cet organisateur ?')" style="background:var(--warning);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;"><i class="bi bi-pause-circle"></i> Suspendre</a>
                    <?php else: ?>
                        <a href="?approuver=<?= $o['id'] ?>" style="background:var(--success);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;"><i class="bi bi-check-lg"></i> Réactiver</a>
                    <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body></html>
