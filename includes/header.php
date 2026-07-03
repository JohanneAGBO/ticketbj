<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($pdo)) require_once __DIR__ . '/../config/connexion.php';

$user_id   = $_SESSION['user_id']   ?? null;
$user_role = $_SESSION['user_role'] ?? null;
$user_nom  = $_SESSION['user_nom']  ?? '';

$categories_nav = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
$base = '/ticketbj';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($page_title ?? 'TicketBJ — Vos billets en ligne') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://api.qrserver.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>

<!-- Overlay menu mobile -->
<div class="mobile-menu-overlay" id="mobileOverlay" onclick="closeMobileMenu()"></div>

<!-- Drawer menu mobile -->
<div class="mobile-menu-drawer" id="mobileDrawer">
    <div class="mobile-menu-header">
        <span class="site-logo" style="font-size:1.3rem;">Ticket<span>BJ</span></span>
        <button onclick="closeMobileMenu()" class="mobile-menu-close"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="mobile-menu-search">
        <form action="<?= $base ?>/catalogue.php" method="GET">
            <div style="position:relative;">
                <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                <input type="text" name="q" placeholder="Rechercher un événement..." class="form-control" style="padding-left:38px;" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            </div>
        </form>
    </div>
    <nav class="mobile-menu-nav">
        <a href="<?= $base ?>/index.php"><i class="bi bi-house"></i> Accueil</a>
        <a href="<?= $base ?>/catalogue.php"><i class="bi bi-calendar3"></i> Événements</a>
        <a href="<?= $base ?>/proposer_evenement.php" style="color:var(--accent)!important;font-weight:800;"><i class="bi bi-plus-circle"></i> Proposer un événement</a>
        <?php if ($user_id): ?>
            <a href="<?= $base ?>/mon-compte.php"><i class="bi bi-ticket-perforated"></i> Mes billets</a>
            <?php if ($user_role === 'admin'): ?>
                <a href="<?= $base ?>/admin/dashboard.php"><i class="bi bi-grid"></i> Administration</a>
            <?php elseif ($user_role === 'organisateur'): ?>
                <a href="<?= $base ?>/organisateur/dashboard.php"><i class="bi bi-person-gear"></i> Espace organisateur</a>
            <?php endif; ?>
            <div class="mobile-menu-divider"></div>
            <a href="<?= $base ?>/auth/logout.php" style="color:var(--danger);"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
        <?php else: ?>
            <div class="mobile-menu-divider"></div>
            <a href="<?= $base ?>/auth/login.php"><i class="bi bi-person"></i> Connexion</a>
            <a href="<?= $base ?>/auth/register.php" class="mobile-menu-register"><i class="bi bi-ticket"></i> Créer un compte</a>
        <?php endif; ?>
    </nav>
</div>

<header class="site-header">
    <div class="header-inner">
        <a href="<?= $base ?>/index.php" class="site-logo">Ticket<span>BJ</span></a>

        <form class="header-search" action="<?= $base ?>/catalogue.php" method="GET">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="q" placeholder="Rechercher un événement..." autocomplete="off" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        </form>

        <nav class="header-nav">
            <a href="<?= $base ?>/catalogue.php"><i class="bi bi-calendar3"></i> Événements</a>
            <a href="<?= $base ?>/proposer_evenement.php" class="btn-proposer"><i class="bi bi-plus-circle"></i> Proposer un événement</a>
            <?php if ($user_id): ?>
                <?php if ($user_role === 'admin'): ?>
                    <a href="<?= $base ?>/admin/dashboard.php"><i class="bi bi-grid"></i> Admin</a>
                <?php elseif ($user_role === 'organisateur'): ?>
                    <a href="<?= $base ?>/organisateur/dashboard.php"><i class="bi bi-person-gear"></i> Espace orga</a>
                <?php endif; ?>
                <a href="<?= $base ?>/mon-compte.php"><i class="bi bi-ticket-perforated"></i> Mes billets</a>
                <a href="<?= $base ?>/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
            <?php else: ?>
                <a href="<?= $base ?>/auth/login.php"><i class="bi bi-person"></i> Connexion</a>
                <a href="<?= $base ?>/auth/register.php" class="btn-accent"><i class="bi bi-ticket"></i> S'inscrire</a>
            <?php endif; ?>
        </nav>

        <!-- Bouton hamburger (mobile uniquement) -->
        <button class="hamburger-main" onclick="openMobileMenu()" aria-label="Menu">
            <i class="bi bi-list"></i>
        </button>
    </div>
</header>

<script>
function openMobileMenu() {
    document.getElementById('mobileDrawer').classList.add('open');
    document.getElementById('mobileOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeMobileMenu() {
    document.getElementById('mobileDrawer').classList.remove('open');
    document.getElementById('mobileOverlay').classList.remove('active');
    document.body.style.overflow = '';
}

// ── Protection code source ──────────────────────────────────────────────────

// 1. Désactiver le clic droit
document.addEventListener('contextmenu', function(e) { e.preventDefault(); });

// 2. Désactiver les raccourcis clavier d'inspection
document.addEventListener('keydown', function(e) {
    // F12
    if (e.key === 'F12') { e.preventDefault(); return false; }
    // Ctrl+Shift+I / Ctrl+Shift+J / Ctrl+Shift+C (DevTools)
    if (e.ctrlKey && e.shiftKey && ['I','J','C'].includes(e.key.toUpperCase())) { e.preventDefault(); return false; }
    // Ctrl+U (voir source)
    if (e.ctrlKey && e.key.toUpperCase() === 'U') { e.preventDefault(); return false; }
    // Ctrl+S (sauvegarder la page)
    if (e.ctrlKey && e.key.toUpperCase() === 'S') { e.preventDefault(); return false; }
    // Ctrl+A (sélectionner tout)
    if (e.ctrlKey && e.key.toUpperCase() === 'A') { e.preventDefault(); return false; }
});

// 3. Désactiver la sélection de texte
document.addEventListener('selectstart', function(e) { e.preventDefault(); });

// 4. Désactiver le glisser-déposer (drag)
document.addEventListener('dragstart', function(e) { e.preventDefault(); });
</script>
