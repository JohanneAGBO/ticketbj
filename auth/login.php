<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: /ticketbj/index.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$error    = '';
$redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '/ticketbj/index.php';

// Brute force : 5 tentatives max, blocage 15 min par IP
$ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$bf_key   = 'bf_' . md5($ip);
$bf       = $_SESSION[$bf_key] ?? ['n' => 0, 't' => 0];
$bloque   = $bf['n'] >= 5 && (time() - $bf['t']) < 900;

if ($bloque) {
    $reste = ceil((900 - (time() - $bf['t'])) / 60);
    $error = "Trop de tentatives échouées. Réessayez dans $reste minute(s).";
}

if (!$bloque && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    $u = $pdo->prepare("SELECT * FROM utilisateurs WHERE email=?");
    $u->execute([$email]); $u = $u->fetch();

    if ($u && password_verify($mdp, $u['mot_de_passe'])) {
        unset($_SESSION[$bf_key]);
        // Régénérer l'ID de session pour éviter la session fixation
        session_regenerate_id(true);
        $_SESSION['user_id']   = $u['id'];
        $_SESSION['user_role'] = $u['role'];
        $_SESSION['user_nom']  = $u['prenom'];
        security_log('LOGIN_OK', "user_id={$u['id']} role={$u['role']}");

        if ($u['role'] === 'admin') { safe_redirect('/ticketbj/admin/dashboard.php'); }
        if ($u['role'] === 'organisateur') { safe_redirect('/ticketbj/organisateur/dashboard.php'); }
        safe_redirect($redirect);
    } else {
        $bf['n']++;
        $bf['t'] = time();
        $_SESSION[$bf_key] = $bf;
        security_log('LOGIN_FAIL', "email=$email tentative={$bf['n']}");
        $error = 'Email ou mot de passe incorrect.';
        if ($bf['n'] >= 5) {
            security_log('BRUTE_FORCE', "IP bloquée 15 min après {$bf['n']} tentatives email=$email");
            $error = 'Trop de tentatives échouées. Compte temporairement bloqué pendant 15 minutes.';
        }
    }
}
$page_title = 'Connexion — TicketBJ';
require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width:420px;margin:60px auto;padding:0 16px;">
    <div style="text-align:center;margin-bottom:28px;">
        <a href="/ticketbj/index.php" style="font-size:2rem;font-weight:900;color:var(--primary);text-decoration:none;">Ticket<span style="color:var(--accent);">BJ</span></a>
        <p style="color:var(--text-muted);font-size:.85rem;margin-top:6px;">Connectez-vous à votre compte</p>
    </div>

    <div class="form-shop">
        <?php if ($error): ?>
        <div class="alert-shop alert-danger-shop mb-3"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['registered'])): ?>
        <div class="alert-shop alert-success-shop mb-3"><i class="bi bi-check-circle me-2"></i>Compte créé ! Connectez-vous.</div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-4">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="mot_de_passe" class="form-control" required>
            </div>
            <button type="submit" class="btn-accent-shop" style="width:100%;justify-content:center;padding:12px;">
                <i class="bi bi-box-arrow-in-right"></i> Se connecter
            </button>
        </form>

        <div style="text-align:center;margin-top:16px;font-size:.85rem;color:var(--text-muted);">
            Pas encore de compte ?
            <a href="register.php" style="color:var(--accent);font-weight:700;">Créer un compte</a>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
