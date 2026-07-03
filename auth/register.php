<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: /ticketbj/index.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $tel    = trim($_POST['telephone'] ?? '');
    $mdp    = $_POST['mot_de_passe'] ?? '';
    $mdp2   = $_POST['confirm_mdp'] ?? '';

    if (!$nom || !$prenom || !$email || !$mdp) {
        $error = 'Tous les champs obligatoires doivent être remplis.';
    } elseif ($mdp !== $mdp2) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($mdp) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email=?");
        $check->execute([$email]);
        if ($check->fetchColumn()) {
            $error = 'Cet email est déjà utilisé.';
        } else {
            $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone) VALUES (?,?,?,?,?)")
                ->execute([$nom, $prenom, $email, password_hash($mdp, PASSWORD_DEFAULT), $tel]);
            header('Location: login.php?registered=1'); exit;
        }
    }
}
$page_title = 'Créer un compte — TicketBJ';
require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width:480px;margin:50px auto;padding:0 16px;">
    <div style="text-align:center;margin-bottom:24px;">
        <a href="/ticketbj/index.php" style="font-size:2rem;font-weight:900;color:var(--primary);text-decoration:none;">Ticket<span style="color:var(--accent);">BJ</span></a>
        <p style="color:var(--text-muted);font-size:.85rem;margin-top:6px;">Créez votre compte gratuitement</p>
    </div>

    <div class="form-shop">
        <?php if ($error): ?>
        <div class="alert-shop alert-danger-shop mb-3"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-6">
                    <label class="form-label">Prénom *</label>
                    <input type="text" name="prenom" class="form-control" required value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="col-6">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Téléphone</label>
                    <div style="display:flex;gap:6px;">
                        <span style="background:var(--bg);border:1.5px solid var(--border);border-radius:var(--radius);padding:10px 12px;font-size:.85rem;font-weight:700;white-space:nowrap;">🇧🇯 +229</span>
                        <input type="tel" name="telephone" class="form-control" placeholder="97 00 00 00" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label">Mot de passe *</label>
                    <input type="password" name="mot_de_passe" class="form-control" placeholder="Min. 6 caractères" required>
                </div>
                <div class="col-6">
                    <label class="form-label">Confirmer *</label>
                    <input type="password" name="confirm_mdp" class="form-control" placeholder="••••••••" required>
                </div>
            </div>
            <div style="margin-top:16px;display:flex;align-items:flex-start;gap:10px;">
                <input type="checkbox" id="accept_cgu" name="accept_cgu" required style="margin-top:3px;flex-shrink:0;">
                <label for="accept_cgu" style="font-size:.85rem;color:var(--text-secondary);cursor:pointer;">
                    J'ai lu et j'accepte les <a href="/ticketbj/cgu.php" target="_blank" style="color:var(--accent);font-weight:700;">Conditions Générales d'Utilisation</a> de TicketBJ.
                </label>
            </div>
            <button type="submit" class="btn-accent-shop" style="width:100%;justify-content:center;padding:12px;margin-top:14px;">
                <i class="bi bi-person-plus"></i> Créer mon compte
            </button>
        </form>

        <div style="text-align:center;margin-top:16px;font-size:.85rem;color:var(--text-muted);">
            Déjà un compte ?
            <a href="login.php" style="color:var(--accent);font-weight:700;">Se connecter</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
