<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../config/notifications.php';

// Marquer tout lu à l'ouverture de la page
$pdo->exec("UPDATE notifications SET lu=1 WHERE lu=0");

$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$total = (int)$pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
$pages = max(1, ceil($total / $limit));

$q = $pdo->prepare("SELECT * FROM notifications ORDER BY date_creation DESC LIMIT ? OFFSET ?");
$q->execute([$limit, $offset]);
$notifs = $q->fetchAll();

function notifRelTime(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)    return 'À l\'instant';
    if ($diff < 3600)  return 'Il y a '.floor($diff/60).' min';
    if ($diff < 86400) return 'Il y a '.floor($diff/3600).'h';
    return date('d/m/Y à H\hi', strtotime($dt));
}

$icons = ['nouvel_evenement'=>'bi-calendar-plus','nouvelle_commande'=>'bi-bag-check','info'=>'bi-info-circle'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Notifications — Admin TicketBJ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span> <span style="font-size:.6rem;opacity:.5;display:block;font-weight:400;">Administration</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php"><i class="bi bi-calendar-event"></i> Événements</a>
        <a href="organisateurs.php"><i class="bi bi-person-workspace"></i> Organisateurs</a>
        <a href="utilisateurs.php"><i class="bi bi-people"></i> Clients</a>
        <a href="paiements.php"><i class="bi bi-cash-stack"></i> Paiements</a>
        <a href="codes_promo.php"><i class="bi bi-tag"></i> Codes promo</a>
        <a href="notifications.php" class="active"><i class="bi bi-bell"></i> Notifications</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>

<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title"><i class="bi bi-bell me-2"></i>Notifications</div>
        <div style="font-size:.8rem;color:var(--text-muted);"><?= $total ?> notification<?= $total>1?'s':'' ?> au total</div>
    </div>

    <?php if (empty($notifs)): ?>
    <div style="text-align:center;padding:60px 20px;color:var(--text-muted);">
        <i class="bi bi-bell-slash" style="font-size:3rem;display:block;margin-bottom:16px;"></i>
        Aucune notification pour l'instant.
    </div>
    <?php else: ?>
    <div style="max-width:760px;">
        <?php foreach ($notifs as $n): ?>
        <div class="notif-page-item" onclick="<?= $n['lien'] ? "window.location.href='".htmlspecialchars($n['lien'])."'" : '' ?>">
            <div class="notif-icon notif-icon-<?= htmlspecialchars($n['type']) ?>" style="width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
                <i class="bi <?= $icons[$n['type']] ?? 'bi-bell' ?>"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:2px;"><?= htmlspecialchars($n['titre']) ?></div>
                <?php if ($n['message']): ?>
                <div style="font-size:.82rem;color:var(--text-muted);"><?= htmlspecialchars($n['message']) ?></div>
                <?php endif; ?>
                <div style="font-size:.74rem;color:var(--text-muted);margin-top:4px;"><i class="bi bi-clock me-1"></i><?= notifRelTime($n['date_creation']) ?></div>
            </div>
            <?php if ($n['lien']): ?>
            <a href="<?= htmlspecialchars($n['lien']) ?>" class="btn-accent-shop" style="padding:6px 12px;font-size:.78rem;white-space:nowrap;" onclick="event.stopPropagation()">
                Voir <i class="bi bi-arrow-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if ($pages > 1): ?>
        <div style="display:flex;gap:8px;justify-content:center;margin-top:24px;flex-wrap:wrap;">
            <?php for ($p=1;$p<=$pages;$p++): ?>
            <a href="?page=<?= $p ?>" style="padding:6px 14px;border-radius:8px;text-decoration:none;font-weight:<?= $p===$page?'800':'400' ?>;background:<?= $p===$page?'var(--accent)':'var(--bg)' ?>;color:<?= $p===$page?'#fff':'var(--text)' ?>;border:1px solid var(--border);"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</body></html>
