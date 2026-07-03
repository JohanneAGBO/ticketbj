<?php
require_once __DIR__ . '/config/connexion.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: catalogue.php'); exit; }

$orga = $pdo->prepare("
    SELECT o.*, u.prenom, u.nom, u.email
    FROM organisateurs o
    JOIN utilisateurs u ON o.id_utilisateur = u.id
    WHERE o.id = ? AND o.statut = 'approuve'
");
$orga->execute([$id]); $orga = $orga->fetch();
if (!$orga) { header('Location: catalogue.php'); exit; }

$page_title = $orga['nom_organisation'] . ' — TicketBJ';

// Statistiques publiques
$q1 = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE id_organisateur=? AND statut='publie'");
$q1->execute([$id]);
$q2 = $pdo->prepare("SELECT COUNT(*) FROM billets b JOIN evenements e ON b.id_evenement=e.id WHERE e.id_organisateur=?");
$q2->execute([$id]);
$stats = ['evenements' => (int)$q1->fetchColumn(), 'billets' => (int)$q2->fetchColumn()];

// Événements à venir
$a_venir = $pdo->prepare("
    SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone, MIN(tb.prix) AS prix_min
    FROM evenements e
    JOIN categories c ON e.id_categorie = c.id
    LEFT JOIN types_billet tb ON tb.id_evenement = e.id
    WHERE e.id_organisateur = ? AND e.statut = 'publie' AND e.date_debut >= NOW()
    GROUP BY e.id ORDER BY e.date_debut ASC
");
$a_venir->execute([$id]); $a_venir = $a_venir->fetchAll();

// Événements passés
$passes = $pdo->prepare("
    SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone, MIN(tb.prix) AS prix_min
    FROM evenements e
    JOIN categories c ON e.id_categorie = c.id
    LEFT JOIN types_billet tb ON tb.id_evenement = e.id
    WHERE e.id_organisateur = ? AND e.statut IN ('publie','termine') AND e.date_debut < NOW()
    GROUP BY e.id ORDER BY e.date_debut DESC LIMIT 6
");
$passes->execute([$id]); $passes = $passes->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%);padding:48px 24px 80px;color:#fff;position:relative;">
    <div style="max-width:900px;margin:0 auto;text-align:center;">
        <!-- Logo / Avatar -->
        <div style="width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,.15);border:3px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:2.4rem;">
            <?php if (!empty($orga['logo']) && file_exists(__DIR__.'/uploads/logos/'.$orga['logo'])): ?>
                <img src="/uploads/logos/<?= htmlspecialchars($orga['logo']) ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
                <i class="bi bi-person-workspace" style="color:rgba(255,255,255,.7);"></i>
            <?php endif; ?>
        </div>
        <h1 style="font-size:1.8rem;font-weight:900;margin-bottom:8px;letter-spacing:-.3px;"><?= htmlspecialchars($orga['nom_organisation']) ?></h1>
        <?php if ($orga['description']): ?>
        <p style="color:rgba(255,255,255,.7);font-size:.92rem;max-width:520px;margin:0 auto;line-height:1.7;"><?= htmlspecialchars($orga['description']) ?></p>
        <?php endif; ?>

        <!-- Stats -->
        <div style="display:flex;justify-content:center;gap:32px;margin-top:24px;flex-wrap:wrap;">
            <div style="text-align:center;">
                <div style="font-size:1.8rem;font-weight:900;color:var(--accent);"><?= $stats['evenements'] ?></div>
                <div style="font-size:.75rem;color:rgba(255,255,255,.6);margin-top:2px;">Événements</div>
            </div>
            <div style="width:1px;background:rgba(255,255,255,.15);"></div>
            <div style="text-align:center;">
                <div style="font-size:1.8rem;font-weight:900;color:var(--accent);"><?= number_format($stats['billets'], 0, '', ' ') ?></div>
                <div style="font-size:.75rem;color:rgba(255,255,255,.6);margin-top:2px;">Billets vendus</div>
            </div>
        </div>
    </div>
</div>

<div style="max-width:1200px;margin:-36px auto 0;padding:0 20px 50px;">

    <?php if (!empty($a_venir)): ?>
    <div style="margin-bottom:40px;">
        <div class="section-header">
            <div class="section-title"><i class="bi bi-calendar-check me-2" style="color:var(--accent);"></i>Prochains événements</div>
        </div>
        <div class="events-grid">
            <?php foreach ($a_venir as $ev): ?>
                <?php include __DIR__ . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($passes)): ?>
    <div>
        <div class="section-header">
            <div class="section-title" style="color:var(--text-muted);font-size:1.1rem;"><i class="bi bi-clock-history me-2"></i>Événements passés</div>
        </div>
        <div class="events-grid" style="opacity:.7;">
            <?php foreach ($passes as $ev): ?>
                <?php include __DIR__ . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($a_venir) && empty($passes)): ?>
    <div style="text-align:center;padding:60px 20px;background:#fff;border-radius:var(--radius-lg);box-shadow:var(--shadow);">
        <i class="bi bi-calendar-x" style="font-size:3rem;color:#ddd;display:block;margin-bottom:14px;"></i>
        <div style="font-weight:700;margin-bottom:8px;">Aucun événement pour le moment</div>
        <a href="catalogue.php" class="btn-accent-shop" style="margin-top:8px;"><i class="bi bi-calendar3"></i> Voir tous les événements</a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
