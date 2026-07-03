<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'organisateur') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$user_id = (int)$_SESSION['user_id'];
$orga = $pdo->prepare("SELECT * FROM organisateurs WHERE id_utilisateur=? AND statut='approuve'");
$orga->execute([$user_id]); $orga = $orga->fetch();
if (!$orga) { header('Location: /ticketbj/organisateur/dashboard.php'); exit; }
$orga_id = $orga['id'];

// Événement sélectionné
$ev_id = (int)($_GET['event'] ?? 0);
$evenement = null;
if ($ev_id) {
    $s = $pdo->prepare("SELECT * FROM evenements WHERE id=? AND id_organisateur=?");
    $s->execute([$ev_id, $orga_id]); $evenement = $s->fetch();
}

// Scan via AJAX
$scan_result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'])) {
    csrf_verify();
    $token = trim($_POST['token']);
    $billet = $pdo->prepare("
        SELECT b.*, e.titre AS ev_titre, e.date_debut, tb.nom AS type_nom, u.prenom, u.nom AS nom_acheteur, e.id_organisateur
        FROM billets b
        JOIN evenements e ON b.id_evenement = e.id
        JOIN types_billet tb ON b.id_type_billet = tb.id
        JOIN commandes c ON b.id_commande = c.id
        JOIN utilisateurs u ON c.id_utilisateur = u.id
        WHERE b.qr_token = ?
    ");
    $billet->execute([$token]); $billet = $billet->fetch();

    if (!$billet) {
        $scan_result = ['ok' => false, 'msg' => '❌ Billet introuvable. QR code invalide.', 'class' => 'alert-danger-shop'];
    } elseif ((int)$billet['id_organisateur'] !== $orga_id) {
        $scan_result = ['ok' => false, 'msg' => '⛔ Ce billet n\'appartient pas à un de vos événements.', 'class' => 'alert-danger-shop'];
    } elseif ($billet['statut'] === 'utilise') {
        $scan_result = ['ok' => false, 'msg' => '⚠️ Billet déjà utilisé ! Entrée refusée.', 'class' => 'alert-danger-shop',
            'detail' => htmlspecialchars($billet['prenom'].' '.$billet['nom_acheteur']).' — '.$billet['ev_titre']];
    } elseif ($billet['statut'] === 'annule') {
        $scan_result = ['ok' => false, 'msg' => '🚫 Billet annulé. Entrée refusée.', 'class' => 'alert-danger-shop'];
    } else {
        // Valider
        $pdo->prepare("UPDATE billets SET statut='utilise' WHERE qr_token=?")->execute([$token]);
        $scan_result = [
            'ok' => true,
            'msg' => '✅ Accès autorisé !',
            'class' => 'alert-success-shop',
            'detail' => htmlspecialchars($billet['prenom'].' '.$billet['nom_acheteur'])
                      . ' — ' . htmlspecialchars($billet['ev_titre'])
                      . ' (' . htmlspecialchars($billet['type_nom']) . ')'
        ];
    }
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode($scan_result); exit;
    }
}

$sq = $pdo->prepare("SELECT * FROM evenements WHERE id_organisateur=? AND statut='publie' ORDER BY date_debut DESC");
$sq->execute([$orga_id]);
$mes_ev = $sq->fetchAll();

// Stats billets de l'événement
$stats_scan = [];
if ($evenement) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM billets WHERE id_evenement=?");
    $st->execute([$ev_id]); $total_b = (int)$st->fetchColumn();
    $st->execute([$ev_id]);
    $su = $pdo->prepare("SELECT COUNT(*) FROM billets WHERE id_evenement=? AND statut='utilise'");
    $su->execute([$ev_id]);
    $sv = $pdo->prepare("SELECT COUNT(*) FROM billets WHERE id_evenement=? AND statut='valide'");
    $sv->execute([$ev_id]);
    $stats_scan = ['total' => $total_b, 'utilise' => (int)$su->fetchColumn(), 'valide' => (int)$sv->fetchColumn()];
}
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title>Scanner billets — TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head><body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php"><i class="bi bi-calendar-event"></i> Mes événements</a>
        <a href="scanner.php" class="active"><i class="bi bi-qr-code-scan"></i> Scanner billets</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title"><i class="bi bi-qr-code-scan me-2" style="color:var(--accent);"></i>Scanner les billets</div>
    </div>

    <!-- Sélection événement -->
    <form method="GET" style="margin-bottom:20px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <select name="event" class="form-select" style="max-width:350px;">
            <option value="">— Choisir un événement —</option>
            <?php foreach ($mes_ev as $ev): ?>
            <option value="<?= $ev['id'] ?>" <?= $ev_id===$ev['id']?'selected':'' ?>><?= htmlspecialchars($ev['titre']) ?> (<?= date('d/m/Y',strtotime($ev['date_debut'])) ?>)</option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary-shop"><i class="bi bi-funnel"></i> Sélectionner</button>
    </form>

    <?php if ($evenement): ?>
    <!-- Stats -->
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['bi-ticket-perforated','Total billets',$stats_scan['total'],'si-blue'],
            ['bi-check-circle','Scannés',$stats_scan['utilise'],'si-green'],
            ['bi-hourglass','Restants',$stats_scan['valide'],'si-yellow'],
        ] as $card): ?>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-icon <?= $card[3] ?>"><i class="bi <?= $card[0] ?>"></i></div>
                <div><div class="stat-val"><?= $card[2] ?></div><div class="stat-label"><?= $card[1] ?></div></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Résultat scan -->
    <div id="scan-result" style="display:none;margin-bottom:16px;"></div>

    <!-- Scanner camera -->
    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);padding:20px;margin-bottom:16px;">
        <div style="font-weight:800;margin-bottom:14px;"><i class="bi bi-camera me-2" style="color:var(--accent);"></i>Scanner via caméra</div>
        <div class="scanner-box" id="reader" style="max-width:350px;"></div>
        <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">
            <button onclick="startScanner()" id="btn-start" class="btn-accent-shop"><i class="bi bi-play-circle"></i> Démarrer la caméra</button>
            <button onclick="stopScanner()" id="btn-stop" class="btn-outline-shop" style="display:none;"><i class="bi bi-stop-circle"></i> Arrêter</button>
        </div>
    </div>

    <!-- Saisie manuelle -->
    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);padding:20px;">
        <div style="font-weight:800;margin-bottom:12px;"><i class="bi bi-keyboard me-2" style="color:var(--primary);"></i>Saisie manuelle du code</div>
        <form id="form-manual" style="display:flex;gap:10px;">
            <input type="text" id="token-input" placeholder="Collez ou saisissez le code billet..." class="form-control" style="font-family:monospace;">
            <button type="submit" class="btn-primary-shop"><i class="bi bi-check-circle"></i> Valider</button>
        </form>
    </div>

    <?php else: ?>
    <div class="alert-shop alert-info-shop"><i class="bi bi-info-circle me-2"></i>Sélectionnez un événement pour commencer à scanner les billets.</div>
    <?php endif; ?>
</div>

<?php if ($evenement): ?>
<script>
const EV_ID = <?= $ev_id ?>;
let scanner = null;
let scanning = false;

function showResult(data) {
    const el = document.getElementById('scan-result');
    el.innerHTML = `<div class="alert-shop ${data.class}" style="font-size:.95rem;font-weight:700;">
        ${data.msg}
        ${data.detail ? `<div style="font-weight:400;font-size:.85rem;margin-top:4px;">${data.detail}</div>` : ''}
    </div>`;
    el.style.display = 'block';
    if (data.ok) {
        el.firstChild.style.background = '#d1fae5';
        el.firstChild.style.color = '#065f46';
    }
    // Masquer le message ET débloquer le scanner après 4 secondes
    setTimeout(() => {
        el.style.display = 'none';
        scanning = false;
    }, 4000);
}

async function scanToken(token) {
    if (scanning) return;
    scanning = true;
    const fd = new FormData();
    fd.append('token', token.replace('TBJ:', ''));
    fd.append('ajax', '1');
    fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    const r = await fetch('', {method:'POST', body:fd});
    const data = await r.json();
    showResult(data);
}

function startScanner() {
    scanner = new Html5Qrcode("reader");
    scanner.start(
        {facingMode:"environment"},
        {fps:10, qrbox:{width:250,height:250}},
        (text) => { scanToken(text); },
        () => {}
    ).then(() => {
        document.getElementById('btn-start').style.display = 'none';
        document.getElementById('btn-stop').style.display = '';
    }).catch(err => alert('Erreur caméra : ' + err));
}

function stopScanner() {
    if (scanner) scanner.stop().then(() => {
        document.getElementById('btn-start').style.display = '';
        document.getElementById('btn-stop').style.display = 'none';
    });
}

document.getElementById('form-manual').addEventListener('submit', function(e) {
    e.preventDefault();
    const val = document.getElementById('token-input').value.trim();
    if (val) { scanToken(val); document.getElementById('token-input').value = ''; }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/whatsapp_bubble.php'; ?>
</body></html>
