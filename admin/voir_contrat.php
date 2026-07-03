<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: evenements.php'); exit; }

$stmt = $pdo->prepare("
    SELECT e.*, o.nom_organisation, u.email, u.prenom, u.nom AS nom_user
    FROM evenements e
    JOIN organisateurs o ON e.id_organisateur = o.id
    JOIN utilisateurs u ON o.id_utilisateur = u.id
    WHERE e.id = ? AND e.contrat_signe = 1
");
$stmt->execute([$id]);
$ev = $stmt->fetch();
if (!$ev) { header('Location: evenements.php'); exit; }

$ref        = 'TBJ-' . str_pad($ev['id'], 6, '0', STR_PAD_LEFT);
$date_sig   = date('d/m/Y à H:i:s', strtotime($ev['contrat_date_sig']));
$date_ev    = date('d/m/Y à H:i',   strtotime($ev['date_debut']));
$date_emit  = date('d/m/Y',         strtotime($ev['contrat_date_sig']));

// Pièce d'identité : lire en base64 si image
$piece_b64 = '';
$piece_ext = '';
if (!empty($ev['contrat_piece_identite'])) {
    $piece_path = __DIR__ . '/../uploads/contrats/' . $ev['contrat_piece_identite'];
    $piece_ext  = strtolower(pathinfo($ev['contrat_piece_identite'], PATHINFO_EXTENSION));
    if (in_array($piece_ext, ['jpg','jpeg','png']) && file_exists($piece_path)) {
        $piece_b64 = 'data:image/' . ($piece_ext === 'jpg' ? 'jpeg' : $piece_ext) . ';base64,' . base64_encode(file_get_contents($piece_path));
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contrat signé — <?= htmlspecialchars($ev['titre']) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
</head>
<body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php" class="active"><i class="bi bi-calendar-event"></i> Événements</a>
        <a href="organisateurs.php"><i class="bi bi-person-workspace"></i> Organisateurs</a>
        <a href="utilisateurs.php"><i class="bi bi-people"></i> Clients</a>
        <a href="paiements.php"><i class="bi bi-cash-stack"></i> Paiements</a>
        <a href="codes_promo.php"><i class="bi bi-tag"></i> Codes promo</a>
        <a href="notifications.php"><i class="bi bi-bell"></i> Notifications</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="evenements.php" style="color:var(--text-muted);text-decoration:none;font-size:.85rem;">
                <i class="bi bi-arrow-left me-1"></i>Événements
            </a>
            <span style="color:var(--border);">/</span>
            <div class="admin-title" style="font-size:1rem;">Contrat signé — <?= htmlspecialchars($ev['titre']) ?></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <button onclick="genererPDF()" style="background:#1e40af;color:#fff;border:none;border-radius:10px;padding:9px 18px;font-size:.85rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:6px;">
                <i class="bi bi-file-earmark-pdf"></i> Télécharger le contrat signé (PDF)
            </button>
            <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
        </div>
    </div>

    <div style="max-width:860px;">

        <!-- Bandeau statut -->
        <div style="background:#ecfdf5;border:1.5px solid #6ee7b7;border-radius:var(--radius-lg);padding:20px 24px;margin-bottom:24px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <i class="bi bi-patch-check-fill" style="font-size:2.2rem;color:#059669;flex-shrink:0;"></i>
            <div style="flex:1;">
                <div style="font-weight:800;font-size:1rem;color:#065f46;">Contrat signé électroniquement</div>
                <div style="font-size:.85rem;color:#047857;margin-top:2px;">
                    Signé le <?= $date_sig ?> · IP : <code style="font-size:.8rem;background:rgba(0,0,0,.06);padding:1px 5px;border-radius:4px;"><?= htmlspecialchars($ev['contrat_ip']) ?></code>
                </div>
            </div>
            <div style="font-size:.85rem;font-weight:700;color:#065f46;background:#d1fae5;padding:6px 14px;border-radius:8px;">
                Réf. <?= $ref ?>
            </div>
        </div>

        <!-- Grille infos -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
            <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                <div style="font-weight:800;font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:12px;"><i class="bi bi-calendar-event me-2"></i>Événement</div>
                <div style="font-weight:800;margin-bottom:8px;"><?= htmlspecialchars($ev['titre']) ?></div>
                <div style="font-size:.82rem;color:var(--text-muted);display:flex;flex-direction:column;gap:4px;">
                    <span><i class="bi bi-calendar3 me-2"></i><?= $date_ev ?></span>
                    <span><i class="bi bi-geo-alt me-2"></i><?= htmlspecialchars($ev['lieu']) ?>, <?= $ev['ville'] ?></span>
                    <span><i class="bi bi-person-workspace me-2"></i><?= htmlspecialchars($ev['nom_organisation']) ?></span>
                </div>
            </div>
            <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                <div style="font-weight:800;font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:12px;"><i class="bi bi-person-check me-2"></i>Signataire</div>
                <div style="font-size:.88rem;display:flex;flex-direction:column;gap:5px;">
                    <div><strong>Nom :</strong> <?= htmlspecialchars($ev['contrat_signataire']) ?></div>
                    <div><strong>Email :</strong> <?= htmlspecialchars($ev['email']) ?></div>
                    <div><strong>Organisation :</strong> <?= htmlspecialchars($ev['nom_organisation']) ?></div>
                    <div><strong>Date :</strong> <?= $date_sig ?></div>
                    <div><strong>IP :</strong> <code style="font-size:.8rem;"><?= htmlspecialchars($ev['contrat_ip']) ?></code></div>
                </div>
            </div>
        </div>

        <!-- Signature + Pièce d'identité -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
            <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                <div style="font-weight:800;font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:12px;"><i class="bi bi-pen me-2"></i>Signature électronique</div>
                <?php if (!empty($ev['contrat_signature'])): ?>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;text-align:center;">
                    <img src="<?= htmlspecialchars($ev['contrat_signature']) ?>" alt="Signature" style="max-width:100%;max-height:130px;">
                </div>
                <div style="font-size:.75rem;color:var(--text-muted);margin-top:6px;text-align:center;">Apposée le <?= $date_sig ?></div>
                <?php else: ?>
                <div style="text-align:center;color:var(--text-muted);padding:20px 0;font-size:.85rem;"><i class="bi bi-dash-circle" style="display:block;font-size:1.5rem;margin-bottom:6px;"></i>Non disponible</div>
                <?php endif; ?>
            </div>
            <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                <div style="font-weight:800;font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:12px;"><i class="bi bi-card-heading me-2"></i>Pièce d'identité</div>
                <?php if (!empty($ev['contrat_piece_identite'])): ?>
                    <?php if ($piece_b64): ?>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;text-align:center;">
                        <img src="<?= $piece_b64 ?>" alt="Pièce d'identité" style="max-width:100%;max-height:130px;object-fit:contain;">
                    </div>
                    <?php else: ?>
                    <div style="background:#f8faff;border:1px solid #bfdbfe;border-radius:8px;padding:20px;text-align:center;">
                        <i class="bi bi-file-earmark-pdf" style="font-size:3rem;color:#3b82f6;display:block;margin-bottom:6px;"></i>
                        <div style="font-size:.82rem;color:#1e40af;font-weight:700;">Document PDF</div>
                    </div>
                    <?php endif; ?>
                    <a href="/ticketbj/uploads/contrats/<?= htmlspecialchars($ev['contrat_piece_identite']) ?>" target="_blank" download
                       style="display:block;text-align:center;margin-top:10px;background:#0d2137;color:#fff;padding:8px 16px;border-radius:8px;text-decoration:none;font-size:.82rem;font-weight:700;">
                        <i class="bi bi-download me-1"></i>Télécharger la pièce
                    </a>
                <?php else: ?>
                <div style="text-align:center;color:var(--text-muted);padding:20px 0;font-size:.85rem;"><i class="bi bi-dash-circle" style="display:block;font-size:1.5rem;margin-bottom:6px;"></i>Aucun document</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Note juridique -->
        <div style="background:#fffbeb;border:1px solid #fed7aa;border-radius:var(--radius-lg);padding:14px 20px;font-size:.82rem;color:#92400e;">
            <i class="bi bi-shield-check me-2"></i>
            <strong>Valeur juridique :</strong> Signé électroniquement conformément à la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin (art. 92-95).
        </div>
    </div>
</div>

<script>
const DATA = {
    ref:          <?= json_encode($ref) ?>,
    titre:        <?= json_encode($ev['titre']) ?>,
    dateEv:       <?= json_encode($date_ev) ?>,
    lieu:         <?= json_encode($ev['lieu'] . ', ' . $ev['ville']) ?>,
    orga:         <?= json_encode($ev['nom_organisation']) ?>,
    signataire:   <?= json_encode($ev['contrat_signataire']) ?>,
    email:        <?= json_encode($ev['email']) ?>,
    dateSig:      <?= json_encode($date_sig) ?>,
    ip:           <?= json_encode($ev['contrat_ip']) ?>,
    dateEmit:     <?= json_encode($date_emit) ?>,
    signature:    <?= json_encode($ev['contrat_signature'] ?? '') ?>,
    pieceB64:     <?= json_encode($piece_b64) ?>
};

function genererPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    const mL = 18, mR = 192, larg = mR - mL;
    let y = 0;

    function enTete() {
        doc.setFillColor(13, 33, 55);
        doc.rect(0, 0, 210, 28, 'F');
        doc.setTextColor(255, 255, 255);
        doc.setFontSize(20); doc.setFont('helvetica', 'bold');
        doc.text('TicketBJ', mL, 12);
        doc.setFontSize(8); doc.setFont('helvetica', 'normal');
        doc.setTextColor(180, 200, 220);
        doc.text('Plateforme de billetterie en ligne — Cotonou, Bénin', mL, 19);
        doc.setTextColor(249, 115, 22);
        doc.setFontSize(9); doc.setFont('helvetica', 'bold');
        doc.text('CONTRAT DE PARTENARIAT ORGANISATEUR', mR, 12, { align: 'right' });
        doc.setTextColor(180, 200, 220); doc.setFont('helvetica', 'normal'); doc.setFontSize(8);
        doc.text('Réf. ' + DATA.ref + ' — Émis le ' + DATA.dateEmit, mR, 19, { align: 'right' });
        y = 36;
    }

    function checkPage(besoin) {
        if (y + besoin > 272) { doc.addPage(); enTete(); }
    }

    function ligne(label, val, small) {
        doc.setFontSize(small ? 8.5 : 9);
        doc.setFont('helvetica', 'bold'); doc.setTextColor(30, 41, 59);
        doc.text(label, mL, y);
        doc.setFont('helvetica', 'normal'); doc.setTextColor(71, 85, 105);
        const txt = doc.splitTextToSize(val, larg - 40);
        doc.text(txt, mL + 38, y);
        y += txt.length * 5 + 2;
    }

    function titreSection(txt) {
        checkPage(14);
        y += 4;
        doc.setFillColor(13, 33, 55);
        doc.rect(mL, y, larg, 7, 'F');
        doc.setTextColor(255, 255, 255);
        doc.setFontSize(9); doc.setFont('helvetica', 'bold');
        doc.text(txt, mL + 3, y + 5);
        y += 11;
        doc.setTextColor(30, 41, 59);
    }

    function article(num, titre, contenu) {
        checkPage(20);
        y += 3;
        doc.setFontSize(9); doc.setFont('helvetica', 'bold'); doc.setTextColor(13, 33, 55);
        doc.text('Article ' + num + ' — ' + titre, mL, y);
        doc.setDrawColor(249, 115, 22); doc.setLineWidth(0.5);
        doc.line(mL, y + 1.5, mL + doc.getTextWidth('Article ' + num + ' — ' + titre), y + 1.5);
        y += 7;
        doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(55, 65, 81);
        const lines = doc.splitTextToSize(contenu, larg);
        checkPage(lines.length * 4.5 + 4);
        doc.text(lines, mL, y);
        y += lines.length * 4.5 + 4;
    }

    // ── PAGE 1 : EN-TÊTE + PARTIES + ARTICLES 1-5 ──────────────────────────
    enTete();

    titreSection('PARTIES CONTRACTANTES');
    doc.setFontSize(8.5); doc.setFont('helvetica', 'bold'); doc.setTextColor(13,33,55);
    doc.text('LA PLATEFORME :', mL, y); y += 5;
    doc.setFont('helvetica', 'normal'); doc.setTextColor(55,65,81);
    const p1 = doc.splitTextToSize('TicketBJ — Plateforme de billetterie en ligne, exploitée dans le cadre d\'un projet entrepreneurial individuel basé à Cotonou, Bénin. Email : passeventsbj@gmail.com', larg);
    doc.text(p1, mL + 5, y); y += p1.length * 4.5 + 4;
    doc.setFont('helvetica', 'bold'); doc.setTextColor(13,33,55);
    doc.text('L\'ORGANISATEUR :', mL, y); y += 5;
    doc.setFont('helvetica', 'normal'); doc.setTextColor(55,65,81);
    const p2 = doc.splitTextToSize(DATA.orga + ' — Représenté(e) par ' + DATA.signataire + ' — Email : ' + DATA.email, larg);
    doc.text(p2, mL + 5, y); y += p2.length * 4.5 + 4;

    article('1', 'Objet du contrat',
        'Le présent contrat définit les conditions dans lesquelles la plateforme TicketBJ met à disposition de l\'Organisateur ses services de billetterie en ligne pour l\'événement suivant :\n' +
        '• Titre : ' + DATA.titre + '\n• Date : ' + DATA.dateEv + '\n• Lieu : ' + DATA.lieu + '\n\n' +
        'Ce contrat est conclu sous forme numérique conformément aux articles 87 à 105 de la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin.');

    article('2', 'Obligations de l\'Organisateur',
        '• Fournir des informations exactes, complètes et à jour concernant l\'événement.\n' +
        '• Obtenir toutes les autorisations administratives, licences et assurances nécessaires.\n' +
        '• Respecter la réglementation en vigueur au Bénin en matière de rassemblement public.\n' +
        '• Ne pas diffuser de contenu illicite ou trompeur via la plateforme.\n' +
        '• Informer TicketBJ de tout changement (report, annulation) dans les meilleurs délais.\n' +
        '• Assurer le remboursement des acheteurs en cas d\'annulation de l\'événement de son fait.\n' +
        '• Protéger les données personnelles des participants conformément à la Loi n° 2017-20 et aux règles de l\'APDP.\n' +
        'Réf. : Art. 96, 97, 103 — Code du Numérique du Bénin.');

    article('3', 'Obligations de TicketBJ',
        '• Mettre à disposition une plateforme fonctionnelle et sécurisée pour la vente de billets.\n' +
        '• Traiter les paiements des acheteurs de manière sécurisée via des prestataires agréés.\n' +
        '• Publier l\'événement après validation et signature du présent contrat.\n' +
        '• Reverser les revenus nets à l\'Organisateur selon les modalités convenues.\n' +
        '• Protéger les données personnelles des utilisateurs conformément à la réglementation.');

    article('4', 'Commission et paiements',
        'TicketBJ perçoit une commission sur chaque billet vendu, dont le taux est communiqué à l\'Organisateur lors de la soumission de son événement. Les revenus nets sont reversés à l\'Organisateur dans un délai convenu après la tenue de l\'événement, sous réserve de l\'absence de litiges ou de demandes de remboursement.');

    article('5', 'Responsabilités',
        '5.1 L\'Organisateur est seul responsable du bon déroulement de l\'événement, de la sécurité des participants et du respect de la réglementation applicable.\n\n' +
        '5.2 TicketBJ n\'est responsable que de la fourniture du service de billetterie et ne saurait être tenu responsable des dommages résultant de l\'annulation, du report ou des défaillances de l\'événement imputables à l\'Organisateur.\n\n' +
        '5.3 Aucune partie ne sera tenue responsable en cas de force majeure au sens de la législation béninoise.\nRéf. : Art. 100, 101 — Code du Numérique du Bénin.');

    // ── PAGE 2 : ARTICLES 6-9 + SIGNATURE ──────────────────────────────────
    article('6', 'Protection des données personnelles',
        'Les parties s\'engagent à traiter les données personnelles des utilisateurs dans le strict respect de la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin et des directives de l\'APDP (Autorité de Protection des Données à Caractère Personnel du Bénin). Les données collectées sont traitées aux seules fins d\'exécution du présent contrat et ne seront pas cédées à des tiers.\nRéf. : Art. 107 à 135 — Code du Numérique du Bénin.');

    article('7', 'Durée et résiliation',
        'Le présent contrat prend effet à la date de signature numérique et couvre la période allant jusqu\'à la clôture définitive de la vente de billets et le règlement financier intégral entre les parties. Chaque partie peut résilier le contrat en cas de manquement grave après mise en demeure restée sans effet pendant 7 jours ouvrables.');

    article('8', 'Droit applicable et juridiction',
        'Le présent contrat est soumis au droit béninois, notamment à la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin. Tout litige relatif à son interprétation ou à son exécution sera soumis à la compétence exclusive des tribunaux de Cotonou, Bénin.\nRéf. : Art. 3, 4 — Code du Numérique du Bénin.');

    article('9', 'Signature numérique',
        'Conformément aux articles 92 à 95 de la Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin, la signature électronique apposée ci-dessous a la même valeur juridique qu\'une signature manuscrite. Elle est identifiée par : la signature tracée par le signataire, son nom complet, l\'horodatage, l\'adresse IP de connexion et la pièce d\'identité téléversée.\nRéf. : Art. 92, 93, 94, 95 — Code du Numérique du Bénin.');

    // ── BLOC SIGNATURE FINALE ────────────────────────────────────────────────
    checkPage(80);
    y += 4;
    doc.setDrawColor(226, 232, 240); doc.setLineWidth(0.4);
    doc.line(mL, y, mR, y); y += 8;

    titreSection('PREUVE DE SIGNATURE ÉLECTRONIQUE');

    // Colonne gauche : infos signataire
    doc.setFontSize(8.5);
    ligne('Signataire :', DATA.signataire);
    ligne('Email :', DATA.email);
    ligne('Organisation :', DATA.orga);
    ligne('Date de signature :', DATA.dateSig);
    ligne('Adresse IP :', DATA.ip);
    ligne('Référence contrat :', DATA.ref);
    y += 4;

    // Signature image
    if (DATA.signature && DATA.signature.startsWith('data:image')) {
        checkPage(50);
        doc.setFontSize(8.5); doc.setFont('helvetica', 'bold'); doc.setTextColor(13,33,55);
        doc.text('Signature électronique de l\'Organisateur :', mL, y); y += 5;
        doc.setDrawColor(203,213,225); doc.setLineWidth(0.4);
        doc.rect(mL, y, 90, 35);
        try { doc.addImage(DATA.signature, 'PNG', mL + 2, y + 2, 86, 31); } catch(e) {}
        y += 39;
        doc.setFontSize(7.5); doc.setFont('helvetica', 'italic'); doc.setTextColor(100,116,139);
        doc.text('Signature tracée électroniquement le ' + DATA.dateSig + ' depuis IP ' + DATA.ip, mL, y);
        y += 8;
    }

    // Pied de page final
    checkPage(20);
    y += 6;
    doc.setFillColor(248, 250, 252);
    doc.rect(mL, y, larg, 18, 'F');
    doc.setDrawColor(226,232,240); doc.setLineWidth(0.3);
    doc.rect(mL, y, larg, 18);
    doc.setFontSize(7.5); doc.setFont('helvetica', 'normal'); doc.setTextColor(100,116,139);
    doc.text('Ce document constitue la preuve légale du contrat signé électroniquement.', mL + 4, y + 6);
    doc.text('Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique du Bénin — Art. 92 à 95.', mL + 4, y + 11);
    doc.text('© ' + new Date().getFullYear() + ' TicketBJ · passeventsbj@gmail.com · Cotonou, Bénin', mL + 4, y + 16);

    // Numéros de page
    const totalPages = doc.getNumberOfPages();
    for (let i = 1; i <= totalPages; i++) {
        doc.setPage(i);
        doc.setFontSize(7.5); doc.setFont('helvetica','normal'); doc.setTextColor(148,163,184);
        doc.text('Page ' + i + ' / ' + totalPages, 105, 291, { align: 'center' });
    }

    doc.save('Contrat_signe_' + DATA.ref + '.pdf');
}
</script>
</body>
</html>
