<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$paiements = $pdo->query("
    SELECT c.*, u.nom, u.prenom, u.email, e.titre AS ev_titre,
           ci.quantite, tb.nom AS type_billet
    FROM commandes c
    JOIN utilisateurs u ON c.id_utilisateur=u.id
    JOIN commande_items ci ON ci.id_commande=c.id
    JOIN evenements e ON ci.id_evenement=e.id
    JOIN types_billet tb ON ci.id_type_billet=tb.id
    WHERE c.statut='payee'
    ORDER BY c.date_commande DESC
")->fetchAll();

$total_ca = $pdo->query("SELECT COALESCE(SUM(montant_total),0) FROM commandes WHERE statut='payee'")->fetchColumn();
$total_mtn = $pdo->query("SELECT COALESCE(SUM(montant_total),0) FROM commandes WHERE statut='payee' AND operateur='mtn'")->fetchColumn();
$total_moov = $pdo->query("SELECT COALESCE(SUM(montant_total),0) FROM commandes WHERE statut='payee' AND operateur='moov'")->fetchColumn();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Paiements — Admin TicketBJ</title>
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
        <a href="utilisateurs.php"><i class="bi bi-people"></i> Clients</a>
        <a href="paiements.php" class="active"><i class="bi bi-cash-stack"></i> Paiements</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title">Paiements</div>
        <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['bi-cash-stack','CA Total',number_format($total_ca,0,'',"\u{202F}").' FCFA','si-green'],
            ['bi-circle-fill','MTN MoMo', number_format($total_mtn,0,'',"\u{202F}").' FCFA','si-yellow'],
            ['bi-circle-fill','Moov Money',number_format($total_moov,0,'',"\u{202F}").' FCFA','si-blue'],
            ['bi-receipt','Transactions',count($paiements),'si-purple'],
        ] as $card): ?>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon <?= $card[3] ?>"><i class="bi <?= $card[0] ?>"></i></div>
                <div><div class="stat-val" style="font-size:1rem;"><?= $card[2] ?></div><div class="stat-label"><?= $card[1] ?></div></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead><tr><th>#Cmd</th><th>Client</th><th>Événement</th><th>Type · Qté</th><th>Montant</th><th>Opérateur</th><th>Tél. paiement</th><th>Référence</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($paiements as $p): ?>
            <tr>
                <td><strong style="color:var(--primary);">#<?= str_pad($p['id'],5,'0',STR_PAD_LEFT) ?></strong></td>
                <td>
                    <div style="font-weight:600;font-size:.85rem;"><?= htmlspecialchars($p['prenom'].' '.$p['nom']) ?></div>
                    <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($p['email']) ?></div>
                </td>
                <td style="font-size:.82rem;max-width:140px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($p['ev_titre']) ?></td>
                <td style="font-size:.82rem;"><?= htmlspecialchars($p['type_billet']) ?> × <?= $p['quantite'] ?></td>
                <td><strong><?= number_format($p['montant_total'],0,'',"\u{202F}") ?> F</strong></td>
                <td><span class="badge-statut <?= $p['operateur']==='mtn'?'bs-yellow':'bs-blue' ?>"><?= strtoupper($p['operateur']) ?></span></td>
                <td style="font-size:.82rem;font-family:monospace;"><?= htmlspecialchars($p['telephone_paiement'] ?? '—') ?></td>
                <td style="font-size:.72rem;font-family:monospace;color:var(--text-muted);"><?= htmlspecialchars($p['reference_geniuspay'] ?? '—') ?></td>
                <td style="font-size:.8rem;color:var(--text-muted);"><?= date('d/m/Y H:i',strtotime($p['date_commande'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($paiements)): ?>
            <tr><td colspan="9" style="text-align:center;padding:28px;color:var(--text-muted);">Aucun paiement pour le moment.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body></html>
