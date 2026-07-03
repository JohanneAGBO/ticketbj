<?php
session_start();
require_once __DIR__ . '/config/connexion.php';
require_once __DIR__ . '/config/mail.php';

$token  = trim($_GET['token'] ?? '');
$erreur = '';
if (!$token) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare("
    SELECT e.*, o.nom_organisation, u.email AS email_contact, u.prenom, u.nom AS nom_user, u.email
    FROM evenements e
    JOIN organisateurs o ON e.id_organisateur = o.id
    JOIN utilisateurs u ON o.id_utilisateur = u.id
    WHERE e.contrat_token = ? AND e.statut = 'contrat_en_attente'
");
$stmt->execute([$token]);
$ev = $stmt->fetch();

if (!$ev) {
    $erreur = "Ce lien de contrat est invalide ou a déjà été utilisé.";
}

$success = false;
$err_sign = '';

if (!$erreur && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $signataire  = trim($_POST['signataire'] ?? '');
    $accepte     = isset($_POST['accepte']);
    $signature   = trim($_POST['signature_data'] ?? ''); // base64 du canvas

    if (!$accepte) {
        $err_sign = "Vous devez cocher la case pour accepter le contrat.";
    } elseif (strlen($signataire) < 3) {
        $err_sign = "Veuillez saisir votre nom complet.";
    } elseif (empty($signature) || $signature === 'data:image/png;base64,') {
        $err_sign = "Veuillez apposer votre signature dans le cadre prévu.";
    } elseif (empty($_FILES['piece_identite']['name'])) {
        $err_sign = "Veuillez téléverser votre pièce d'identité.";
    } else {
        // Upload pièce d'identité
        $ext_ok = ['jpg','jpeg','png','pdf'];
        $file   = $_FILES['piece_identite'];
        $ext    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $ext_ok) || $file['size'] > 5 * 1024 * 1024) {
            $err_sign = "Pièce d'identité invalide (JPG, PNG ou PDF, max 5 Mo).";
        } else {
            $nom_fichier = 'piece_' . $ev['id'] . '_' . time() . '.' . $ext;
            $dest        = __DIR__ . '/uploads/contrats/' . $nom_fichier;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $err_sign = "Erreur lors du téléversement. Veuillez réessayer.";
            } else {
                $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
                $pdo->prepare("
                    UPDATE evenements SET
                        statut                  = 'publie',
                        contrat_signe           = 1,
                        contrat_signataire      = ?,
                        contrat_date_sig        = NOW(),
                        contrat_ip              = ?,
                        contrat_signature       = ?,
                        contrat_piece_identite  = ?
                    WHERE contrat_token = ?
                ")->execute([$signataire, $ip, $signature, $nom_fichier, $token]);
                $success = true;
            }
        }
    }
}

$date_contrat = date('d/m/Y');
$date_event   = $ev ? date('d/m/Y à H:i', strtotime($ev['date_debut'])) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contrat de partenariat — TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<?php if ($success): ?>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<?php endif; ?>
<style>
  body { background:#f1f5f9; font-family:'Segoe UI',Arial,sans-serif; color:#1e293b; }
  .contrat-wrap { max-width:820px; margin:40px auto; padding:0 16px 60px; }
  .contrat-header { background:linear-gradient(135deg,#0d2137,#1e3a5f); color:#fff; border-radius:16px 16px 0 0; padding:32px 40px; }
  .contrat-body { background:#fff; border:1px solid #e2e8f0; border-top:0; padding:40px; border-radius:0 0 16px 16px; }
  .contrat-logo { font-size:1.8rem; font-weight:900; margin-bottom:4px; }
  .contrat-logo span { color:#f97316; }
  h2.contrat-title { font-size:1.1rem; font-weight:700; margin:28px 0 10px; color:#0d2137; border-bottom:2px solid #f97316; padding-bottom:6px; }
  .article { margin-bottom:18px; font-size:.9rem; line-height:1.8; color:#374151; }
  .article strong { color:#0d2137; }
  .parties-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:20px; margin:20px 0; }
  .sign-box { background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:28px; margin-top:32px; }
  .sign-box .titre { font-weight:800; color:#1e40af; font-size:1rem; margin-bottom:16px; }
  .btn-sign { background:#0d2137; color:#fff; border:none; border-radius:10px; padding:14px 36px; font-size:1rem; font-weight:700; cursor:pointer; width:100%; transition:.15s; }
  .btn-sign:hover { background:#1e3a5f; }
  .btn-sign:disabled { background:#94a3b8; cursor:not-allowed; }
  .alert-ok { background:#ecfdf5; border:1px solid #6ee7b7; border-radius:10px; padding:24px; text-align:center; color:#065f46; font-weight:700; }
  .legal-ref { font-size:.75rem; color:#94a3b8; margin-top:4px; }
  /* Pad de signature */
  .signature-wrap { border:2px solid #bfdbfe; border-radius:10px; background:#fff; position:relative; overflow:hidden; }
  #signature-canvas { display:block; width:100%; height:160px; cursor:crosshair; touch-action:none; }
  .sig-actions { display:flex; gap:8px; margin-top:8px; }
  .btn-clear { background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; padding:7px 16px; font-size:.82rem; cursor:pointer; color:#64748b; }
  .btn-clear:hover { background:#e2e8f0; }
  /* Upload */
  .upload-zone { border:2px dashed #bfdbfe; border-radius:10px; padding:20px; text-align:center; cursor:pointer; transition:.15s; background:#f8faff; }
  .upload-zone:hover, .upload-zone.active { border-color:#3b82f6; background:#eff6ff; }
  .upload-zone input[type=file] { display:none; }
  @media print { .sign-box, .btn-sign, .sig-actions { display:none; } }
</style>
</head>
<body>
<div class="contrat-wrap">

<?php if (!empty($erreur)): ?>
<div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:12px;padding:32px;text-align:center;margin-top:40px;">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:2.5rem;color:#dc2626;display:block;margin-bottom:12px;"></i>
    <div style="font-weight:700;color:#991b1b;font-size:1.05rem;"><?= htmlspecialchars($erreur) ?></div>
    <a href="index.php" style="display:inline-block;margin-top:16px;color:#0d2137;text-decoration:underline;">Retour à l'accueil</a>
</div>

<?php elseif ($success): ?>
<!-- ═══ SUCCÈS ═══ -->
<div class="contrat-header">
    <div class="contrat-logo">Ticket<span>BJ</span></div>
</div>
<div class="contrat-body" id="zone-succes">
    <div class="alert-ok">
        <i class="bi bi-patch-check-fill" style="font-size:2.5rem;display:block;margin-bottom:12px;"></i>
        Contrat signé avec succès !<br>
        <span style="font-weight:400;font-size:.9rem;">
            Votre événement <strong><?= htmlspecialchars($ev['titre']) ?></strong> est maintenant publié sur TicketBJ.
        </span>
    </div>

    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
        <button onclick="telechargerContrat()" style="background:#1e40af;color:#fff;padding:12px 24px;border-radius:10px;font-weight:700;border:none;cursor:pointer;font-size:.9rem;">
            <i class="bi bi-file-earmark-pdf me-2"></i>Télécharger le contrat signé
        </button>
        <a href="evenement.php?id=<?= $ev['id'] ?>" style="background:#0d2137;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:700;font-size:.9rem;">
            <i class="bi bi-calendar-event me-2"></i>Voir mon événement
        </a>
    </div>
</div>

<script>
const evData = {
    id:    '<?= $ev['id'] ?>',
    titre: <?= json_encode($ev['titre']) ?>,
    lieu:  <?= json_encode($ev['lieu'] . ', ' . $ev['ville']) ?>,
    date:  <?= json_encode($date_event) ?>,
    orga:  <?= json_encode($ev['nom_organisation']) ?>,
    signataire: <?= json_encode($ev['contrat_signataire'] ?? ($_POST['signataire'] ?? '')) ?>,
    dateSig: <?= json_encode(date('d/m/Y H:i')) ?>,
    ref: 'TBJ-<?= str_pad($ev['id'], 6, '0', STR_PAD_LEFT) ?>'
};
const sigImg = <?= json_encode($ev['contrat_signature'] ?? $_POST['signature_data'] ?? '') ?>;

function telechargerContrat() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    const marge = 20, larg = 170, y0 = 20;
    let y = y0;

    // En-tête
    doc.setFillColor(13, 33, 55);
    doc.rect(0, 0, 210, 30, 'F');
    doc.setTextColor(255,255,255);
    doc.setFontSize(18); doc.setFont('helvetica','bold');
    doc.text('TicketBJ', marge, 14);
    doc.setFontSize(9); doc.setFont('helvetica','normal');
    doc.text('Contrat de Partenariat Organisateur — ' + evData.ref, marge, 22);
    y = 40;

    // Infos
    doc.setTextColor(30,41,59);
    doc.setFontSize(10); doc.setFont('helvetica','bold');
    doc.text('Événement : ' + evData.titre, marge, y); y += 7;
    doc.setFont('helvetica','normal');
    doc.text('Date : ' + evData.date, marge, y); y += 6;
    doc.text('Lieu : ' + evData.lieu, marge, y); y += 6;
    doc.text('Organisation : ' + evData.orga, marge, y); y += 10;

    // Ligne orange
    doc.setDrawColor(249,115,22); doc.setLineWidth(0.8);
    doc.line(marge, y, marge + larg, y); y += 8;

    // Résumé contrat
    doc.setFontSize(9); doc.setTextColor(55,65,81);
    const clauses = [
        'Art. 1 — Objet : Publication et vente de billets via la plateforme TicketBJ.',
        'Art. 2 — Obligations de l\'Organisateur : informations exactes, autorisations, conformité légale.',
        'Art. 3 — Obligations de TicketBJ : plateforme sécurisée, traitement paiements, publication après signature.',
        'Art. 4 — Commission : taux communiqué lors de la soumission, reversement net après l\'événement.',
        'Art. 5 — Responsabilités : l\'Organisateur est responsable du bon déroulement de son événement.',
        'Art. 6 — RGPD/APDP : données traitées conformément à la Loi n° 2017-20 du 20 avril 2018.',
        'Art. 7 — Durée : du jour de signature jusqu\'au règlement financier final.',
        'Art. 8 — Droit applicable : droit béninois, tribunaux de Cotonou.',
        'Art. 9 — Signature numérique : valeur juridique selon art. 92-95 Code du Numérique du Bénin.',
    ];
    clauses.forEach(c => {
        const lines = doc.splitTextToSize(c, larg);
        doc.text(lines, marge, y); y += lines.length * 5.5 + 2;
    });

    y += 6;
    doc.setDrawColor(226,232,240); doc.setLineWidth(0.4);
    doc.line(marge, y, marge + larg, y); y += 10;

    // Signature
    doc.setFontSize(10); doc.setFont('helvetica','bold'); doc.setTextColor(30,41,59);
    doc.text('Signature de l\'Organisateur', marge, y); y += 6;
    if (sigImg && sigImg.startsWith('data:image')) {
        try { doc.addImage(sigImg, 'PNG', marge, y, 70, 30); } catch(e) {}
        y += 34;
    }
    doc.setFontSize(9); doc.setFont('helvetica','normal'); doc.setTextColor(100,116,139);
    doc.text('Signataire : ' + evData.signataire, marge, y); y += 5;
    doc.text('Date : ' + evData.dateSig, marge, y); y += 5;
    doc.text('Réf. : ' + evData.ref, marge, y); y += 12;

    // Pied de page
    doc.setFillColor(248,250,255);
    doc.rect(0, 282, 210, 15, 'F');
    doc.setFontSize(8); doc.setTextColor(148,163,184);
    doc.text('© ' + new Date().getFullYear() + ' TicketBJ · Cotonou, Bénin · Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin', 105, 290, { align: 'center' });

    doc.save('Contrat_TicketBJ_' + evData.ref + '.pdf');
}
</script>

<?php else: ?>
<!-- ═══ PAGE CONTRAT ═══ -->
<div class="contrat-header">
    <div class="contrat-logo">Ticket<span>BJ</span></div>
    <div style="opacity:.7;font-size:.85rem;">Plateforme de billetterie en ligne</div>
    <div style="margin-top:16px;font-size:1.2rem;font-weight:800;">Contrat de Partenariat Organisateur</div>
    <div style="opacity:.7;font-size:.82rem;margin-top:4px;">Établi conformément à la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin</div>
</div>

<div class="contrat-body">
    <div style="text-align:right;font-size:.82rem;color:#64748b;margin-bottom:20px;">
        Réf. : TBJ-<?= str_pad($ev['id'], 6, '0', STR_PAD_LEFT) ?> — Émis le <?= $date_contrat ?>
    </div>

    <!-- PARTIES -->
    <h2 class="contrat-title">Parties contractantes</h2>
    <div class="parties-box">
        <div style="margin-bottom:14px;">
            <strong>LA PLATEFORME :</strong><br>
            <span style="font-size:.88rem;">TicketBJ — Plateforme de billetterie en ligne<br>
            Exploitée dans le cadre d'un projet entrepreneurial individuel basé à Cotonou, Bénin<br>
            Email : passeventsbj@gmail.com</span>
        </div>
        <div>
            <strong>L'ORGANISATEUR :</strong><br>
            <span style="font-size:.88rem;"><?= htmlspecialchars($ev['nom_organisation']) ?><br>
            Représenté(e) par : <?= htmlspecialchars($ev['prenom'] . ' ' . $ev['nom_user']) ?><br>
            Email : <?= htmlspecialchars($ev['email_contact']) ?></span>
        </div>
    </div>

    <h2 class="contrat-title">Article 1 — Objet du contrat</h2>
    <div class="article">
        Le présent contrat a pour objet de définir les conditions dans lesquelles la plateforme <strong>TicketBJ</strong>
        met à disposition de l'Organisateur ses services de billetterie en ligne pour la vente de billets relatifs à l'événement suivant :
        <br><br>
        <strong>Titre :</strong> <?= htmlspecialchars($ev['titre']) ?><br>
        <strong>Date :</strong> <?= $date_event ?><br>
        <strong>Lieu :</strong> <?= htmlspecialchars($ev['lieu']) ?>, <?= htmlspecialchars($ev['ville']) ?>
        <br><br>
        Ce contrat est conclu sous forme numérique conformément aux articles 87 à 105 de la Loi n° 2017-20
        du 20 avril 2018 portant Code du Numérique du Bénin, qui reconnaissent la valeur juridique des
        contrats conclus par voie électronique.
        <div class="legal-ref">Réf. : Art. 87, 89, 92 — Code du Numérique du Bénin</div>
    </div>

    <h2 class="contrat-title">Article 2 — Obligations de l'Organisateur</h2>
    <div class="article">
        L'Organisateur s'engage à :
        <ul style="margin-top:8px;">
            <li>Fournir des informations exactes, complètes et à jour concernant l'événement.</li>
            <li>Obtenir toutes les autorisations administratives, licences et assurances nécessaires.</li>
            <li>Respecter la réglementation en vigueur au Bénin en matière de rassemblement public.</li>
            <li>Ne pas diffuser de contenu illicite ou trompeur via la plateforme.</li>
            <li>Informer TicketBJ de tout changement (report, annulation) dans les meilleurs délais.</li>
            <li>Assurer le remboursement des acheteurs en cas d'annulation de l'événement de son fait.</li>
            <li>Protéger les données personnelles des participants conformément à la Loi n° 2017-20 et aux règles de l'APDP.</li>
        </ul>
        <div class="legal-ref">Réf. : Art. 96, 97, 103 — Code du Numérique du Bénin</div>
    </div>

    <h2 class="contrat-title">Article 3 — Obligations de TicketBJ</h2>
    <div class="article">
        TicketBJ s'engage à :
        <ul style="margin-top:8px;">
            <li>Mettre à disposition une plateforme fonctionnelle et sécurisée pour la vente de billets.</li>
            <li>Traiter les paiements des acheteurs de manière sécurisée via des prestataires agréés.</li>
            <li>Publier l'événement après validation et signature du présent contrat.</li>
            <li>Reverser les revenus nets à l'Organisateur selon les modalités convenues.</li>
            <li>Protéger les données personnelles des utilisateurs conformément à la réglementation.</li>
        </ul>
    </div>

    <h2 class="contrat-title">Article 4 — Commission et paiements</h2>
    <div class="article">
        TicketBJ perçoit une commission sur chaque billet vendu, dont le taux est communiqué à l'Organisateur
        lors de la soumission de son événement. Les revenus nets sont reversés à l'Organisateur dans un délai
        convenu après la tenue de l'événement, sous réserve de l'absence de litiges ou de demandes de remboursement.
    </div>

    <h2 class="contrat-title">Article 5 — Responsabilités</h2>
    <div class="article">
        <strong>5.1</strong> L'Organisateur est seul responsable du bon déroulement de l'événement, de la sécurité
        des participants et du respect de la réglementation applicable.<br><br>
        <strong>5.2</strong> TicketBJ n'est responsable que de la fourniture du service de billetterie et ne saurait
        être tenu responsable des dommages résultant de l'annulation, du report ou des défaillances de l'événement
        imputables à l'Organisateur.<br><br>
        <strong>5.3</strong> Aucune partie ne sera tenue responsable en cas de force majeure au sens de la législation béninoise.
        <div class="legal-ref">Réf. : Art. 100, 101 — Code du Numérique du Bénin</div>
    </div>

    <h2 class="contrat-title">Article 6 — Protection des données personnelles</h2>
    <div class="article">
        Les parties s'engagent à traiter les données personnelles des utilisateurs dans le strict respect
        de la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin et des directives de
        l'<strong>APDP</strong> (Autorité de Protection des Données à Caractère Personnel du Bénin).
        Les données collectées sont traitées aux seules fins d'exécution du présent contrat et ne seront pas cédées à des tiers.
        <div class="legal-ref">Réf. : Art. 107 à 135 — Code du Numérique du Bénin</div>
    </div>

    <h2 class="contrat-title">Article 7 — Durée et résiliation</h2>
    <div class="article">
        Le présent contrat prend effet à la date de signature numérique et couvre la période allant jusqu'à
        la clôture définitive de la vente de billets et le règlement financier intégral entre les parties.
        Chaque partie peut résilier le contrat en cas de manquement grave après mise en demeure restée sans
        effet pendant 7 jours ouvrables.
    </div>

    <h2 class="contrat-title">Article 8 — Droit applicable et juridiction</h2>
    <div class="article">
        Le présent contrat est soumis au droit béninois, notamment à la Loi n° 2017-20 du 20 avril 2018
        portant Code du Numérique du Bénin. Tout litige relatif à son interprétation ou à son exécution
        sera soumis à la compétence exclusive des tribunaux de <strong>Cotonou</strong>, Bénin.
        <div class="legal-ref">Réf. : Art. 3, 4 — Code du Numérique du Bénin</div>
    </div>

    <h2 class="contrat-title">Article 9 — Signature numérique</h2>
    <div class="article">
        Conformément aux articles 92 à 95 de la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique
        du Bénin, la signature électronique apposée ci-dessous a la même valeur juridique qu'une signature
        manuscrite. Elle est identifiée par : la signature tracée par le signataire, son nom complet,
        l'horodatage, l'adresse IP de connexion et la pièce d'identité téléversée.
        <div class="legal-ref">Réf. : Art. 92, 93, 94, 95 — Code du Numérique du Bénin</div>
    </div>

    <!-- ERREUR -->
    <?php if ($err_sign): ?>
    <div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:12px 16px;color:#991b1b;margin-top:16px;font-size:.88rem;">
        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($err_sign) ?>
    </div>
    <?php endif; ?>

    <!-- FORMULAIRE DE SIGNATURE -->
    <div class="sign-box">
        <div class="titre"><i class="bi bi-pen me-2"></i>Signer le contrat</div>
        <form method="POST" enctype="multipart/form-data" id="form-contrat">
            <input type="hidden" name="signature_data" id="signature_data">

            <!-- Nom complet -->
            <div style="margin-bottom:20px;">
                <label style="font-size:.85rem;font-weight:700;display:block;margin-bottom:6px;">
                    Nom complet du signataire <span style="color:#dc2626;">*</span>
                </label>
                <input type="text" name="signataire" class="form-control" id="champ-signataire"
                       placeholder="Prénom NOM"
                       value="<?= htmlspecialchars($_POST['signataire'] ?? ($ev['prenom'] . ' ' . $ev['nom_user'])) ?>"
                       required style="font-size:.9rem;">
            </div>

            <!-- Pad de signature -->
            <div style="margin-bottom:20px;">
                <label style="font-size:.85rem;font-weight:700;display:block;margin-bottom:6px;">
                    Votre signature <span style="color:#dc2626;">*</span>
                    <span style="font-weight:400;color:#64748b;">(tracez votre signature dans le cadre ci-dessous)</span>
                </label>
                <div class="signature-wrap">
                    <canvas id="signature-canvas"></canvas>
                </div>
                <div class="sig-actions">
                    <button type="button" class="btn-clear" onclick="signaturePad.clear()">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Effacer
                    </button>
                    <span style="font-size:.75rem;color:#94a3b8;align-self:center;margin-left:auto;">
                        Utilisez votre souris ou votre doigt pour signer
                    </span>
                </div>
            </div>

            <!-- Upload pièce d'identité -->
            <div style="margin-bottom:20px;">
                <label style="font-size:.85rem;font-weight:700;display:block;margin-bottom:6px;">
                    Pièce d'identité <span style="color:#dc2626;">*</span>
                    <span style="font-weight:400;color:#64748b;">(CNI, passeport ou permis — JPG, PNG ou PDF, max 5 Mo)</span>
                </label>
                <div class="upload-zone" id="upload-zone" onclick="document.getElementById('piece_identite').click()">
                    <input type="file" name="piece_identite" id="piece_identite" accept=".jpg,.jpeg,.png,.pdf" required>
                    <i class="bi bi-cloud-upload" style="font-size:2rem;color:#3b82f6;display:block;margin-bottom:8px;"></i>
                    <div id="upload-label" style="font-size:.88rem;color:#64748b;">
                        Cliquez pour sélectionner votre pièce d'identité
                    </div>
                </div>
            </div>

            <!-- Case à cocher -->
            <div style="background:#fff;border:1px solid #bfdbfe;border-radius:8px;padding:14px 16px;margin-bottom:20px;display:flex;gap:12px;align-items:flex-start;">
                <input type="checkbox" name="accepte" id="accepte" style="margin-top:2px;width:18px;height:18px;flex-shrink:0;" required>
                <label for="accepte" style="font-size:.84rem;color:#1e293b;cursor:pointer;line-height:1.6;">
                    Je soussigné(e), <strong><?= htmlspecialchars($ev['prenom'] . ' ' . $ev['nom_user']) ?></strong>,
                    représentant(e) de <strong><?= htmlspecialchars($ev['nom_organisation']) ?></strong>,
                    déclare avoir lu et accepté sans réserve l'intégralité du présent contrat de partenariat avec TicketBJ,
                    conformément à la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin.
                </label>
            </div>

            <button type="submit" class="btn-sign" id="btn-submit">
                <i class="bi bi-pen me-2"></i>Signer et publier l'événement
            </button>
            <div style="text-align:center;font-size:.75rem;color:#94a3b8;margin-top:10px;">
                <i class="bi bi-lock me-1"></i>Signature horodatée — <?= $date_contrat ?>
            </div>
        </form>
    </div>
</div>

<script>
// Signature pad
const canvas = document.getElementById('signature-canvas');
canvas.width  = canvas.offsetWidth;
canvas.height = 160;
const signaturePad = new SignaturePad(canvas, {
    backgroundColor: 'rgb(255,255,255)',
    penColor: 'rgb(13,33,55)',
    minWidth: 1.5,
    maxWidth: 3
});

// Redimensionner si fenêtre change
window.addEventListener('resize', () => {
    const data = signaturePad.toData();
    canvas.width = canvas.offsetWidth;
    canvas.height = 160;
    signaturePad.fromData(data);
});

// Upload label
document.getElementById('piece_identite').addEventListener('change', function() {
    const f = this.files[0];
    if (f) {
        document.getElementById('upload-label').innerHTML =
            '<i class="bi bi-check-circle-fill text-success me-1"></i><strong>' + f.name + '</strong> (' + (f.size/1024).toFixed(0) + ' Ko)';
        document.getElementById('upload-zone').style.borderColor = '#22c55e';
        document.getElementById('upload-zone').style.background  = '#f0fdf4';
    }
});

// Drag & drop
const zone = document.getElementById('upload-zone');
zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('active'); });
zone.addEventListener('dragleave', () => zone.classList.remove('active'));
zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('active');
    const f = e.dataTransfer.files[0];
    if (f) {
        document.getElementById('piece_identite').files = e.dataTransfer.files;
        document.getElementById('upload-label').innerHTML =
            '<i class="bi bi-check-circle-fill text-success me-1"></i><strong>' + f.name + '</strong>';
        zone.style.borderColor = '#22c55e'; zone.style.background = '#f0fdf4';
    }
});

// Soumission
document.getElementById('form-contrat').addEventListener('submit', function(e) {
    if (signaturePad.isEmpty()) {
        e.preventDefault();
        alert('Veuillez apposer votre signature dans le cadre prévu.');
        return;
    }
    document.getElementById('signature_data').value = signaturePad.toDataURL('image/png');
    document.getElementById('btn-submit').disabled = true;
    document.getElementById('btn-submit').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Envoi en cours...';
});
</script>
<?php endif; ?>

</div>
</body>
</html>
