<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$stats = [
    'evenements'  => $pdo->query("SELECT COUNT(*) FROM evenements WHERE statut='publie'")->fetchColumn(),
    'billets'     => $pdo->query("SELECT COUNT(*) FROM billets")->fetchColumn(),
    'clients'     => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='client'")->fetchColumn(),
    'organisateurs'=> $pdo->query("SELECT COUNT(*) FROM organisateurs WHERE statut='approuve'")->fetchColumn(),
    'ev_attente'  => $pdo->query("SELECT COUNT(*) FROM evenements WHERE statut='en_attente'")->fetchColumn(),
    'ca_total'    => $pdo->query("SELECT COALESCE(SUM(montant_total),0) FROM commandes WHERE statut='payee'")->fetchColumn(),
];

$dernieres_cmd = $pdo->query("
    SELECT c.*, u.prenom, u.nom, e.titre AS ev_titre
    FROM commandes c
    JOIN utilisateurs u ON c.id_utilisateur=u.id
    JOIN commande_items ci ON ci.id_commande=c.id
    JOIN evenements e ON ci.id_evenement=e.id
    WHERE c.statut='payee'
    GROUP BY c.id ORDER BY c.date_commande DESC LIMIT 8
")->fetchAll();

$prochains_ev = $pdo->query("SELECT e.*, c.nom AS cat_nom, COUNT(b.id) AS nb_billets_vendus FROM evenements e JOIN categories c ON e.id_categorie=c.id LEFT JOIN billets b ON b.id_evenement=e.id WHERE e.statut='publie' AND e.date_debut>=NOW() GROUP BY e.id ORDER BY e.date_debut ASC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard — Admin TicketBJ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span> <span style="font-size:.6rem;opacity:.5;display:block;font-weight:400;">Administration</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php" class="active"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php"><i class="bi bi-calendar-event"></i> Événements</a>
        <a href="organisateurs.php"><i class="bi bi-person-workspace"></i> Organisateurs</a>
        <a href="utilisateurs.php"><i class="bi bi-people"></i> Clients</a>
        <a href="paiements.php"><i class="bi bi-cash-stack"></i> Paiements</a>
        <a href="codes_promo.php"><i class="bi bi-tag"></i> Codes promo</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>

<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title">Tableau de bord</div>
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="font-size:.8rem;color:var(--text-muted);"><?= date('d/m/Y H:i') ?></div>
            <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php $cards = [
            ['bi-calendar-event','Événements publiés', $stats['evenements'],    'si-blue'],
            ['bi-ticket-perforated','Billets vendus',  $stats['billets'],       'si-green'],
            ['bi-people',        'Clients',             $stats['clients'],      'si-purple'],
            ['bi-person-workspace','Organisateurs',     $stats['organisateurs'],'si-orange'],
            ['bi-cash-stack',    'CA Total (FCFA)',     number_format($stats['ca_total'],0,'',"\u{202F}"), 'si-green'],
            ['bi-calendar-check','Événements à valider',$stats['ev_attente'],   'si-yellow'],
        ]; foreach ($cards as $card): ?>
        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon <?= $card[3] ?>"><i class="bi <?= $card[0] ?>"></i></div>
                <div><div class="stat-val" style="font-size:<?= strlen((string)$card[2])>6?'1rem':'1.4rem' ?>;"><?= $card[2] ?></div><div class="stat-label"><?= $card[1] ?></div></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
                <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                    <div style="font-weight:800;">Dernières ventes</div>
                    <a href="paiements.php" style="font-size:.8rem;color:var(--accent);">Tout voir →</a>
                </div>
                <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead><tr><th>#</th><th>Client</th><th>Événement</th><th>Montant</th><th>Opérateur</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($dernieres_cmd as $c): ?>
                    <tr>
                        <td><strong style="color:var(--primary);">#<?= str_pad($c['id'],5,'0',STR_PAD_LEFT) ?></strong></td>
                        <td><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></td>
                        <td style="max-width:150px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($c['ev_titre']) ?></td>
                        <td><strong><?= number_format($c['montant_total'],0,'',"\u{202F}") ?> F</strong></td>
                        <td><span class="badge-statut <?= $c['operateur']==='mtn'?'bs-yellow':'bs-blue' ?>"><?= strtoupper($c['operateur']) ?></span></td>
                        <td style="color:var(--text-muted);font-size:.8rem;"><?= date('d/m/Y',strtotime($c['date_commande'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($dernieres_cmd)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">Aucune vente pour le moment.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
                <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                    <div style="font-weight:800;">Prochains événements</div>
                    <a href="evenements.php" style="font-size:.8rem;color:var(--accent);">Gérer →</a>
                </div>
                <div style="padding:12px;">
                    <?php foreach ($prochains_ev as $ev): ?>
                    <div style="display:flex;gap:10px;align-items:center;padding:8px;border-radius:var(--radius);margin-bottom:6px;">
                        <div style="width:44px;height:44px;border-radius:10px;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;color:var(--accent);">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ev['titre']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted);"><?= date('d/m/Y',strtotime($ev['date_debut'])) ?> · <?= $ev['ville'] ?></div>
                        </div>
                        <span class="badge-statut bs-green" style="flex-shrink:0;"><?= $ev['nb_billets_vendus'] ?> billets</span>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($prochains_ev)): ?>
                    <p style="text-align:center;color:var(--text-muted);padding:16px;font-size:.85rem;">Aucun événement à venir.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body></html>
