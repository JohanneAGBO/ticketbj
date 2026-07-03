<?php
require_once __DIR__ . '/config/connexion.php';

$q        = trim($_GET['q']        ?? '');
$cat_slug = trim($_GET['categorie'] ?? '');
$ville    = trim($_GET['ville']     ?? '');
$periode  = trim($_GET['periode']   ?? '');
$page_title = 'Événements — TicketBJ';

// Filtres
$where = ["e.statut = 'publie'", "e.date_debut >= NOW()"];
$params = [];

if ($q) {
    $where[] = "(e.titre LIKE ? OR e.lieu LIKE ? OR e.description LIKE ?)";
    $params = array_merge($params, ["%$q%", "%$q%", "%$q%"]);
}
if ($cat_slug) {
    $where[] = "c.slug = ?";
    $params[] = $cat_slug;
}
if ($ville && in_array($ville, ['Cotonou','Ouidah'])) {
    $where[] = "e.ville = ?";
    $params[] = $ville;
}
// Filtre par période
if ($periode) {
    switch ($periode) {
        case 'aujourd_hui':
            $where[] = "DATE(e.date_debut) = CURDATE()";
            break;
        case 'demain':
            $where[] = "DATE(e.date_debut) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'week_end':
            $where[] = "DAYOFWEEK(e.date_debut) IN (1,7)"; // Dim=1, Sam=7
            $where[] = "e.date_debut <= DATE_ADD(NOW(), INTERVAL 7 DAY)";
            break;
        case 'semaine':
            $where[] = "e.date_debut <= DATE_ADD(NOW(), INTERVAL 7 DAY)";
            break;
        case 'mois':
            $where[] = "MONTH(e.date_debut) = MONTH(NOW()) AND YEAR(e.date_debut) = YEAR(NOW())";
            break;
    }
}

$sql = "SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone, c.slug AS cat_slug,
               MIN(tb.prix) AS prix_min
        FROM evenements e
        JOIN categories c ON e.id_categorie = c.id
        LEFT JOIN types_billet tb ON tb.id_evenement = e.id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY e.id
        ORDER BY e.est_vedette DESC, e.date_debut ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$evenements = $stmt->fetchAll();

$categories_all = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div style="background:#fff;border-bottom:1px solid var(--border);padding:14px 20px;">
    <div style="max-width:1400px;margin:0 auto;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <div style="position:relative;flex:1;min-width:180px;">
                <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher..." class="form-control" style="padding-left:36px;">
            </div>
            <select name="categorie" class="form-select" style="width:auto;min-width:150px;">
                <option value="">Toutes catégories</option>
                <?php foreach ($categories_all as $cat): ?>
                <option value="<?= $cat['slug'] ?>" <?= $cat_slug===$cat['slug']?'selected':'' ?>><?= htmlspecialchars($cat['nom']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="ville" class="form-select" style="width:auto;min-width:130px;">
                <option value="">Toutes villes</option>
                <option value="Cotonou" <?= $ville==='Cotonou'?'selected':'' ?>>Cotonou</option>
                <option value="Ouidah"  <?= $ville==='Ouidah'?'selected':'' ?>>Ouidah</option>
            </select>
            <select name="periode" class="form-select" style="width:auto;min-width:140px;">
                <option value="">Toute période</option>
                <option value="aujourd_hui" <?= $periode==='aujourd_hui'?'selected':'' ?>>Aujourd'hui</option>
                <option value="demain"      <?= $periode==='demain'?'selected':'' ?>>Demain</option>
                <option value="week_end"    <?= $periode==='week_end'?'selected':'' ?>>Ce week-end</option>
                <option value="semaine"     <?= $periode==='semaine'?'selected':'' ?>>Cette semaine</option>
                <option value="mois"        <?= $periode==='mois'?'selected':'' ?>>Ce mois</option>
            </select>
            <button type="submit" class="btn-primary-shop"><i class="bi bi-funnel"></i> Filtrer</button>
            <?php if ($q||$cat_slug||$ville||$periode): ?>
            <a href="catalogue.php" class="btn-outline-shop">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <!-- Raccourcis période -->
        <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">
            <?php $periodes = ['aujourd_hui'=>'Aujourd\'hui','demain'=>'Demain','week_end'=>'Ce week-end','semaine'=>'Cette semaine','mois'=>'Ce mois']; ?>
            <?php foreach ($periodes as $pk => $pl): ?>
            <a href="catalogue.php?periode=<?= $pk ?>" style="padding:5px 14px;border-radius:99px;font-size:.75rem;font-weight:700;text-decoration:none;border:1.5px solid <?= $periode===$pk?'var(--accent)':'var(--border)' ?>;background:<?= $periode===$pk?'var(--accent)':'#fff' ?>;color:<?= $periode===$pk?'#fff':'var(--text-muted)' ?>;transition:.15s;">
                <?= $pl ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div style="max-width:1400px;margin:0 auto;padding:28px 20px;">
    <div class="section-header">
        <div class="section-title">
            <?php if ($q): ?>
                Résultats pour "<?= htmlspecialchars($q) ?>"
            <?php elseif ($cat_slug): ?>
                <?= htmlspecialchars(array_column($categories_all,'nom','slug')[$cat_slug] ?? $cat_slug) ?>
            <?php elseif ($ville): ?>
                Événements à <?= htmlspecialchars($ville) ?>
            <?php else: ?>
                Tous les événements
            <?php endif; ?>
        </div>
        <span style="font-size:.8rem;color:var(--text-muted);"><?= count($evenements) ?> résultat<?= count($evenements)>1?'s':'' ?></span>
    </div>

    <?php if (empty($evenements)): ?>
        <div class="alert-shop alert-info-shop" style="margin-top:20px;">
            <i class="bi bi-calendar-x me-2"></i>
            Aucun événement ne correspond à votre recherche.
            <a href="catalogue.php" style="color:var(--primary);font-weight:700;margin-left:8px;">Voir tous les événements</a>
        </div>
    <?php else: ?>
        <div class="events-grid">
            <?php foreach ($evenements as $ev): ?>
                <?php include __DIR__ . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
