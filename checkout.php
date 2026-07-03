<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /ticketbj/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
require_once __DIR__ . '/config/connexion.php';
require_once __DIR__ . '/config/geniuspay.php';
require_once __DIR__ . '/config/mail.php';

$user_id = (int)$_SESSION['user_id'];
$ev_id   = (int)($_GET['event'] ?? $_POST['event'] ?? 0);
$type_id = (int)($_GET['type']  ?? $_POST['type']  ?? 0);
$qty     = max(1, min(10, (int)($_GET['qty'] ?? $_POST['qty'] ?? 1)));

if (!$ev_id || !$type_id) { header('Location: catalogue.php'); exit; }

// Charge événement + type billet
$ev = $pdo->prepare("SELECT e.*, c.nom AS cat_nom FROM evenements e JOIN categories c ON e.id_categorie=c.id WHERE e.id=? AND e.statut='publie'");
$ev->execute([$ev_id]); $ev = $ev->fetch();
$type = $pdo->prepare("SELECT * FROM types_billet WHERE id=? AND id_evenement=?");
$type->execute([$type_id, $ev_id]); $type = $type->fetch();

if (!$ev || !$type) { header('Location: catalogue.php'); exit; }

$restant = $type['quantite_totale'] - $type['quantite_vendue'];
if ($restant < $qty) { header("Location: evenement.php?id=$ev_id&err=complet"); exit; }

$montant_base  = $type['prix'] * $qty;
$montant_total = $montant_base;
$page_title    = 'Paiement — TicketBJ';

// Email du compte pour pré-remplir le champ
$user_compte = $pdo->prepare("SELECT nom, prenom, email FROM utilisateurs WHERE id=?");
$user_compte->execute([$user_id]); $user_compte = $user_compte->fetch();

$error = '';
$promo_id      = 0;
$promo_reduction = 0;
$mode_test = (GENIUSPAY_MODE === 'test');

// CSRF
if (empty($_SESSION['csrf_checkout'])) {
    $_SESSION['csrf_checkout'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_checkout'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmer'])) {
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        http_response_code(403); die('Requête invalide (CSRF).');
    }
    $_SESSION['csrf_checkout'] = bin2hex(random_bytes(32));
    $csrf_token = $_SESSION['csrf_checkout'];
    $telephone = preg_replace('/\D/', '', $_POST['telephone'] ?? '');
    $promo_code = strtoupper(trim($_POST['promo_code'] ?? ''));

    // Appliquer code promo si fourni
    if ($promo_code) {
        $sp = $pdo->prepare("SELECT * FROM codes_promo WHERE code=? AND actif=1 AND (date_expiration IS NULL OR date_expiration>=CURDATE()) AND nb_utilisations<nb_utilisations_max");
        $sp->execute([$promo_code]); $promo = $sp->fetch();
        if ($promo) {
            $promo_id = $promo['id'];
            $promo_reduction = $promo['type'] === 'pourcentage'
                ? (int)round($montant_base * $promo['valeur'] / 100)
                : min($promo['valeur'], $montant_base);
            $montant_total = $montant_base - $promo_reduction;
        }
    }

    $email_billets = trim($_POST['email_billets'] ?? '');
    if (!filter_var($email_billets, FILTER_VALIDATE_EMAIL)) {
        $email_billets = $user_compte['email'];
    }

    {
        $pdo->prepare("INSERT INTO commandes (id_utilisateur, montant_total, statut, telephone_paiement, operateur) VALUES (?,?,?,?,?)")
            ->execute([$user_id, $montant_total, 'en_attente', $telephone, 'geniuspay']);
        $commande_id = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO commande_items (id_commande, id_type_billet, id_evenement, quantite, prix_unitaire) VALUES (?,?,?,?,?)")
            ->execute([$commande_id, $type_id, $ev_id, $qty, $type['prix']]);
        $item_id = (int)$pdo->lastInsertId();

        // Stocker l'email billets en session pour l'utiliser après le retour de GeniusPay
        $_SESSION['checkout_email_billets'] = $email_billets;
        $_SESSION['checkout_promo_id']      = $promo_id;

        $result = initiePaiementGeniusPay($montant_total, $telephone, '', $commande_id);

        if ($result['success']) {
            // Sauvegarder la référence GeniusPay
            $pdo->prepare("UPDATE commandes SET reference_geniuspay=? WHERE id=?")
                ->execute([$result['reference'], $commande_id]);

            if (GENIUSPAY_MODE === 'test') {
                // Mode simulation : traitement immédiat
                $pdo->prepare("UPDATE commandes SET statut='payee' WHERE id=?")->execute([$commande_id]);
                $pdo->prepare("UPDATE types_billet SET quantite_vendue = quantite_vendue + ? WHERE id=?")->execute([$qty, $type_id]);
                if ($promo_id) $pdo->prepare("UPDATE codes_promo SET nb_utilisations=nb_utilisations+1 WHERE id=?")->execute([$promo_id]);
                $billets_generes = [];
                $sb = $pdo->prepare("INSERT INTO billets (id_commande, id_commande_item, id_evenement, id_type_billet, nom_acheteur, prenom_acheteur, qr_token) VALUES (?,?,?,?,?,?,?)");
                for ($i = 0; $i < $qty; $i++) {
                    $token = bin2hex(random_bytes(20));
                    $sb->execute([$commande_id, $item_id, $ev_id, $type_id, $user_compte['nom'], $user_compte['prenom'], $token]);
                    $billets_generes[] = ['qr_token' => $token, 'type_nom' => $type['nom']];
                }
                sendBilletsEmail($email_billets, $user_compte['prenom'], $user_compte['nom'], $billets_generes, $ev['titre'], $commande_id);
                header("Location: /ticketbj/confirmation.php?cmd=$commande_id");
                exit;
            } else {
                // Mode sandbox/live : rediriger vers la page de paiement GeniusPay
                header('Location: ' . $result['checkout_url']);
                exit;
            }
        } else {
            $pdo->prepare("UPDATE commandes SET statut='annulee' WHERE id=?")->execute([$commande_id]);
            $error = 'Erreur lors de l\'initialisation du paiement : ' . $result['message'];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="checkout-wrap">
    <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:20px;">
        <a href="evenement.php?id=<?= $ev_id ?>">← Retour à l'événement</a>
    </div>

    <?php if ($mode_test): ?>
    <div class="alert-shop alert-warning-shop mb-4">
        <i class="bi bi-tools me-2"></i>
        <strong>Mode test activé</strong> — Le paiement sera simulé automatiquement. Aucun débit réel ne sera effectué.
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert-shop alert-danger-shop mb-4"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formulaire paiement -->
        <div class="col-lg-7">
            <div class="form-shop">
                <div class="form-title"><i class="bi bi-shield-lock me-2" style="color:var(--accent);"></i>Paiement sécurisé</div>

                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:var(--radius);padding:12px 16px;margin-bottom:20px;font-size:.85rem;color:#166534;display:flex;align-items:center;gap:10px;">
                    <i class="bi bi-credit-card-2-front" style="font-size:1.2rem;flex-shrink:0;"></i>
                    <span>Vous serez redirigé vers la page de paiement sécurisée <strong>GeniusPay</strong> où vous pourrez choisir votre moyen de paiement (MTN MoMo, Moov Money, Wave, Carte bancaire...).</span>
                </div>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="event" value="<?= $ev_id ?>">
                    <input type="hidden" name="type"  value="<?= $type_id ?>">
                    <input type="hidden" name="qty"   value="<?= $qty ?>">

                    <!-- Email de livraison des billets -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="bi bi-envelope me-1" style="color:var(--accent);"></i>
                            Email de réception des billets *
                        </label>
                        <input type="email" name="email_billets" class="form-control" required
                               value="<?= htmlspecialchars($_POST['email_billets'] ?? $user_compte['email']) ?>"
                               placeholder="votre@email.com">
                        <div class="form-text">Vos billets et QR codes seront envoyés à cette adresse.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Numéro de téléphone <span style="font-weight:400;color:var(--text-muted);">(optionnel)</span></label>
                        <div style="position:relative;">
                            <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:.85rem;font-weight:700;color:var(--text-muted);">+229</span>
                            <input type="tel" name="telephone" class="form-control"
                                   style="padding-left:58px;"
                                   placeholder="97 00 00 00"
                                   value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                        </div>
                        <div class="form-text">Pré-remplit votre numéro sur la page de paiement GeniusPay.</div>
                    </div>

                    <!-- Code promo -->
                    <div class="mb-4">
                        <label class="form-label">Code promo <span style="font-weight:400;color:var(--text-muted);">(optionnel)</span></label>
                        <div style="display:flex;gap:8px;">
                            <input type="text" id="promo_input" name="promo_code" class="form-control" placeholder="Ex: BÉNIN20" style="text-transform:uppercase;" value="<?= htmlspecialchars($_POST['promo_code'] ?? '') ?>">
                            <button type="button" onclick="verifierPromo()" class="btn-outline-shop" style="white-space:nowrap;padding:10px 16px;">Appliquer</button>
                        </div>
                        <div id="promo-result" style="margin-top:8px;font-size:.82rem;"></div>
                        <input type="hidden" id="promo_reduction" name="promo_reduction" value="0">
                    </div>

                    <button type="submit" name="confirmer" id="btn-payer" class="btn-accent-shop" style="width:100%;justify-content:center;padding:14px;font-size:1rem;">
                        <i class="bi bi-lock-fill"></i>
                        Payer <span id="montant-affiche"><?= number_format($montant_base, 0, '', "\u{202F}") ?></span> FCFA
                        <?php if ($mode_test): ?>(simulation)<?php else: ?> via GeniusPay<?php endif; ?>
                    </button>
                </form>

                <div style="text-align:center;margin-top:14px;font-size:.75rem;color:var(--text-muted);">
                    <i class="bi bi-shield-check me-1" style="color:var(--success);"></i>
                    Paiement sécurisé via Genius Pay
                </div>
            </div>
        </div>

        <!-- Récapitulatif -->
        <div class="col-lg-5">
            <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);padding:20px;position:sticky;top:80px;">
                <div style="font-weight:800;margin-bottom:16px;">Récapitulatif</div>

                <div style="background:var(--bg);border-radius:var(--radius);padding:14px;margin-bottom:16px;">
                    <div style="font-weight:800;font-size:.95rem;"><?= htmlspecialchars($ev['titre']) ?></div>
                    <div style="font-size:.78rem;color:var(--text-muted);margin-top:4px;">
                        <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($ev['date_debut'])) ?>
                        <?php if ($ev['heure_affichage']): ?> · <?= $ev['heure_affichage'] ?><?php endif; ?>
                    </div>
                    <div style="font-size:.78rem;color:var(--text-muted);">
                        <i class="bi bi-pin-map me-1"></i><?= htmlspecialchars($ev['lieu']) ?>
                    </div>
                </div>

                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:.875rem;">
                    <span><?= htmlspecialchars($type['nom']) ?> × <?= $qty ?></span>
                    <span><?= number_format($type['prix'] * $qty, 0, '', "\u{202F}") ?> FCFA</span>
                </div>
                <div id="ligne-reduction" style="display:none;justify-content:space-between;padding:6px 0;font-size:.85rem;color:var(--success);">
                    <span><i class="bi bi-tag-fill me-1"></i>Réduction</span>
                    <span id="affiche-reduction">-0 FCFA</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;font-weight:900;font-size:1.05rem;">
                    <span>Total</span>
                    <span style="color:var(--accent);" id="total-final"><?= number_format($montant_base, 0, '', "\u{202F}") ?> FCFA</span>
                </div>

                <div style="font-size:.75rem;color:var(--text-muted);padding-top:10px;border-top:1px solid var(--border);">
                    <i class="bi bi-qr-code me-1"></i><?= $qty ?> QR code<?= $qty>1?'s':'' ?> vous sera<?= $qty>1?'ont':'' ?> envoyé<?= $qty>1?'s':'' ?> après paiement.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const montantBase = <?= $montant_base ?>;

function verifierPromo() {
    const code = document.getElementById('promo_input').value.trim().toUpperCase();
    const res  = document.getElementById('promo-result');
    if (!code) { res.innerHTML = ''; return; }

    res.innerHTML = '<span style="color:var(--text-muted);">Vérification...</span>';

    fetch('/verifier_promo.php?code=' + encodeURIComponent(code) + '&montant=' + montantBase)
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                res.innerHTML = '<span style="color:var(--success);font-weight:700;"><i class="bi bi-check-circle-fill me-1"></i>' + data.message + '</span>';
                document.getElementById('promo_reduction').value = data.reduction;
                const fmt = n => n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
                document.getElementById('montant-affiche').textContent = fmt(data.nouveau_montant);
                document.getElementById('total-final').textContent = fmt(data.nouveau_montant) + ' FCFA';
                document.getElementById('affiche-reduction').textContent = '-' + fmt(data.reduction) + ' FCFA';
                document.getElementById('ligne-reduction').style.display = 'flex';
            } else {
                res.innerHTML = '<span style="color:var(--danger);"><i class="bi bi-x-circle me-1"></i>' + data.message + '</span>';
                resetPromo();
            }
        })
        .catch(() => { res.innerHTML = '<span style="color:var(--danger);">Erreur réseau.</span>'; });
}

function resetPromo() {
    document.getElementById('promo_reduction').value = 0;
    document.getElementById('montant-affiche').textContent = montantBase.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    document.getElementById('total-final').textContent = montantBase.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' FCFA';
    document.getElementById('ligne-reduction').style.display = 'none';
}

</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
