<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

// Supprimer
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM codes_promo WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: codes_promo.php?deleted=1'); exit;
}

// Activer / Désactiver
if (isset($_GET['toggle'])) {
    $c = $pdo->prepare("SELECT actif FROM codes_promo WHERE id=?");
    $c->execute([(int)$_GET['toggle']]); $c = $c->fetch();
    if ($c) $pdo->prepare("UPDATE codes_promo SET actif=? WHERE id=?")->execute([$c['actif']?0:1, (int)$_GET['toggle']]);
    header('Location: codes_promo.php'); exit;
}

// Créer
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $code    = strtoupper(trim($_POST['code'] ?? ''));
    $type    = in_array($_POST['type'] ?? '', ['pourcentage','fixe']) ? $_POST['type'] : 'pourcentage';
    $valeur  = (int)($_POST['valeur'] ?? 0);
    $max_use = (int)($_POST['nb_utilisations_max'] ?? 100);
    $expire  = !empty($_POST['date_expiration']) ? $_POST['date_expiration'] : null;

    if (!$code || $valeur <= 0) {
        $error = 'Code et valeur sont obligatoires.';
    } else {
        try {
            $pdo->prepare("INSERT INTO codes_promo (code, type, valeur, nb_utilisations_max, date_expiration) VALUES (?,?,?,?,?)")
                ->execute([$code, $type, $valeur, $max_use, $expire]);
            header('Location: codes_promo.php?saved=1'); exit;
        } catch (\PDOException $e) {
            $error = 'Ce code existe déjà.';
        }
    }
}

$codes = $pdo->query("SELECT * FROM codes_promo ORDER BY date_creation DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Codes promo — Admin TicketBJ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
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
        <a href="paiements.php"><i class="bi bi-cash-stack"></i> Paiements</a>
        <a href="codes_promo.php" class="active"><i class="bi bi-tag"></i> Codes promo</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title">Codes promo</div>
        <div style="display:flex;align-items:center;gap:12px;">
            <button onclick="document.getElementById('form-code').classList.toggle('d-none')" class="btn-accent-shop" style="padding:10px 18px;">
                <i class="bi bi-plus-lg"></i> Nouveau code
            </button>
            <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
        </div>
    </div>

    <?php if (isset($_GET['saved'])): ?><div class="alert-shop alert-success-shop mb-3"><i class="bi bi-check-circle me-2"></i>Code promo créé.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert-shop alert-danger-shop mb-3">Code supprimé.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert-shop alert-danger-shop mb-3"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Formulaire création -->
    <div id="form-code" class="d-none mb-4">
        <div class="form-shop">
            <div class="form-title"><i class="bi bi-tag me-2"></i>Créer un code promo</div>
            <form method="POST">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" class="form-control" placeholder="Ex: BÉNIN20" required style="text-transform:uppercase;" value="<?= htmlspecialchars($_POST['code'] ?? '') ?>">
                        <div class="form-text">Sera mis en majuscules automatiquement</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select">
                            <option value="pourcentage">Pourcentage (%)</option>
                            <option value="fixe">Montant fixe (FCFA)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Valeur *</label>
                        <input type="number" name="valeur" class="form-control" placeholder="Ex: 20" min="1" required value="<?= htmlspecialchars($_POST['valeur'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Utilisations max</label>
                        <input type="number" name="nb_utilisations_max" class="form-control" min="1" value="<?= htmlspecialchars($_POST['nb_utilisations_max'] ?? '100') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date d'expiration</label>
                        <input type="date" name="date_expiration" class="form-control" value="<?= htmlspecialchars($_POST['date_expiration'] ?? '') ?>">
                        <div class="form-text">Laisser vide = sans limite</div>
                    </div>
                </div>
                <div style="display:flex;gap:10px;margin-top:16px;">
                    <button type="submit" class="btn-accent-shop"><i class="bi bi-check-lg"></i> Créer le code</button>
                    <button type="button" onclick="document.getElementById('form-code').classList.add('d-none')" class="btn-outline-shop">Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table codes -->
    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead><tr><th>Code</th><th>Type</th><th>Valeur</th><th>Utilisations</th><th>Expiration</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($codes as $c): ?>
            <?php
                $expired = $c['date_expiration'] && strtotime($c['date_expiration']) < time();
                $epuise  = $c['nb_utilisations'] >= $c['nb_utilisations_max'];
            ?>
            <tr>
                <td>
                    <span style="font-family:monospace;font-weight:900;font-size:.95rem;background:var(--bg);padding:4px 10px;border-radius:6px;letter-spacing:1px;"><?= htmlspecialchars($c['code']) ?></span>
                </td>
                <td><?= $c['type'] === 'pourcentage' ? 'Pourcentage' : 'Montant fixe' ?></td>
                <td><strong style="color:var(--accent);"><?= $c['valeur'] ?><?= $c['type']==='pourcentage'?'%':' FCFA' ?></strong></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="flex:1;background:var(--bg);border-radius:99px;height:6px;min-width:60px;">
                            <div style="height:6px;border-radius:99px;background:var(--accent);width:<?= min(100, round($c['nb_utilisations']/$c['nb_utilisations_max']*100)) ?>%;"></div>
                        </div>
                        <span style="font-size:.8rem;white-space:nowrap;"><?= $c['nb_utilisations'] ?> / <?= $c['nb_utilisations_max'] ?></span>
                    </div>
                </td>
                <td style="font-size:.82rem;color:<?= $expired?'var(--danger)':'var(--text-muted)' ?>;">
                    <?= $c['date_expiration'] ? date('d/m/Y', strtotime($c['date_expiration'])) : '—' ?>
                    <?= $expired ? ' <span class="badge-statut bs-red">Expiré</span>' : '' ?>
                </td>
                <td>
                    <?php if (!$c['actif']): ?>
                        <span class="badge-statut bs-gray">Inactif</span>
                    <?php elseif ($epuise): ?>
                        <span class="badge-statut bs-orange">Épuisé</span>
                    <?php elseif ($expired): ?>
                        <span class="badge-statut bs-red">Expiré</span>
                    <?php else: ?>
                        <span class="badge-statut bs-green">Actif</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <a href="?toggle=<?= $c['id'] ?>" style="background:<?= $c['actif']?'var(--warning)':'var(--success)' ?>;color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;" title="<?= $c['actif']?'Désactiver':'Activer' ?>">
                            <i class="bi bi-toggle-<?= $c['actif']?'on':'off' ?>"></i>
                        </a>
                        <a href="?delete=<?= $c['id'] ?>" onclick="return confirm('Supprimer ce code ?')" style="background:var(--danger);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($codes)): ?>
            <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--text-muted);">Aucun code promo créé.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body></html>
