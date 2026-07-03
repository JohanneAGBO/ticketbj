<?php
require_once __DIR__ . '/config/connexion.php';
$page_title = 'TicketBJ — Billetterie en ligne au Bénin';

// Événements vedettes
$vedettes = $pdo->query("
    SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone,
           MIN(tb.prix) AS prix_min
    FROM evenements e
    JOIN categories c ON e.id_categorie = c.id
    LEFT JOIN types_billet tb ON tb.id_evenement = e.id
    WHERE e.statut = 'publie' AND e.est_vedette = 1 AND e.date_debut >= NOW()
    GROUP BY e.id
    ORDER BY e.date_debut ASC
    LIMIT 4
")->fetchAll();

// Tous les prochains événements
$prochains = $pdo->query("
    SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone,
           MIN(tb.prix) AS prix_min
    FROM evenements e
    JOIN categories c ON e.id_categorie = c.id
    LEFT JOIN types_billet tb ON tb.id_evenement = e.id
    WHERE e.statut = 'publie' AND e.date_debut >= NOW()
    GROUP BY e.id
    ORDER BY e.date_debut ASC
    LIMIT 8
")->fetchAll();

$stats = [
    'evenements' => $pdo->query("SELECT COUNT(*) FROM evenements WHERE statut='publie'")->fetchColumn(),
    'billets'    => $pdo->query("SELECT COUNT(*) FROM billets")->fetchColumn(),
    'villes'     => 2,
];

$categories_all = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero">
    <div style="position:relative;z-index:1;">
        <div class="hero-badge"><i class="bi bi-geo-alt me-1"></i> Cotonou & Ouidah</div>
        <h1>Vos billets pour les meilleurs<br><em>événements du Bénin</em></h1>
        <p>Concerts, festivals, soirées, sport — réservez en quelques secondes et payez via MTN MoMo ou Moov Money.</p>
        <form class="hero-search" action="/ticketbj/catalogue.php" method="GET">
            <input type="text" name="q" placeholder="Rechercher un concert, festival, soirée...">
            <button type="submit"><i class="bi bi-search me-2"></i>Rechercher</button>
        </form>
    </div>
</section>

<!-- Catégories -->
<div class="cats-bar">
    <div class="cats-bar-inner">
        <a href="/ticketbj/catalogue.php" class="cat-pill active"><i class="bi bi-grid me-1"></i>Tous</a>
        <?php foreach ($categories_all as $cat): ?>
        <a href="/ticketbj/catalogue.php?categorie=<?= $cat['slug'] ?>" class="cat-pill">
            <i class="bi <?= htmlspecialchars($cat['icone']) ?> me-1"></i><?= htmlspecialchars($cat['nom']) ?>
        </a>
        <?php endforeach; ?>
        <a href="/ticketbj/catalogue.php?ville=Cotonou" class="cat-pill"><i class="bi bi-geo-alt me-1"></i>Cotonou</a>
        <a href="/ticketbj/catalogue.php?ville=Ouidah" class="cat-pill"><i class="bi bi-geo-alt me-1"></i>Ouidah</a>
    </div>
</div>

<div style="max-width:1400px;margin:0 auto;padding:40px 20px;">

    <!-- Événements vedettes -->
    <?php if (!empty($vedettes)): ?>
    <div class="mb-5">
        <div class="section-header">
            <div class="section-title"><i class="bi bi-stars text-warning me-2"></i>À ne pas manquer</div>
            <a href="/ticketbj/catalogue.php" class="section-link">Voir tout →</a>
        </div>
        <div class="events-grid">
            <?php foreach ($vedettes as $ev): ?>
                <?php include __DIR__ . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Prochains événements -->
    <div class="mb-5">
        <div class="section-header">
            <div class="section-title"><i class="bi bi-calendar3 me-2" style="color:var(--primary);"></i>Prochains événements</div>
            <a href="/ticketbj/catalogue.php" class="section-link">Voir tout →</a>
        </div>
        <?php if (empty($prochains)): ?>
            <div class="alert-shop alert-info-shop">Aucun événement à venir pour le moment.</div>
        <?php else: ?>
        <div class="events-grid">
            <?php foreach ($prochains as $ev): ?>
                <?php include __DIR__ . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Stats -->
<div class="stats-bar">
    <div class="stats-bar-inner">
        <div class="stat-item">
            <div class="stat-num"><?= $stats['evenements'] ?>+</div>
            <div class="stat-lbl">Événements disponibles</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= number_format($stats['billets'], 0, '', ' ') ?>+</div>
            <div class="stat-lbl">Billets vendus</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= $stats['villes'] ?></div>
            <div class="stat-lbl">Villes couvertes</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">100%</div>
            <div class="stat-lbl">Paiement Mobile Money sécurisé</div>
        </div>
    </div>
</div>

<!-- Comment ça marche -->
<div style="max-width:1400px;margin:0 auto;padding:50px 20px;">
    <div style="text-align:center;margin-bottom:36px;">
        <div class="section-title" style="font-size:1.6rem;">Comment ça marche ?</div>
        <p style="color:var(--text-muted);margin-top:8px;">Réservez vos billets en 3 étapes simples</p>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:24px;">
        <?php $steps = [
            ['bi-search-heart','1. Choisissez','Parcourez les événements et sélectionnez vos billets.','var(--primary)'],
            ['bi-phone','2. Payez','Réglez en toute sécurité via MTN MoMo ou Moov Money.','var(--accent)'],
            ['bi-qr-code','3. Profitez','Recevez votre QR code et accédez à l\'événement.','var(--success)'],
        ]; foreach ($steps as $s): ?>
        <div style="background:#fff;border-radius:var(--radius-lg);padding:28px;text-align:center;box-shadow:var(--shadow);">
            <div style="width:64px;height:64px;border-radius:16px;background:<?= $s[3] ?>22;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.8rem;color:<?= $s[3] ?>;">
                <i class="bi <?= $s[0] ?>"></i>
            </div>
            <div style="font-weight:800;margin-bottom:8px;"><?= $s[1] ?></div>
            <p style="font-size:.85rem;color:var(--text-muted);"><?= $s[2] ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
