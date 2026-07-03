<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../config/mail.php';

// Supprimer
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM evenements WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: evenements.php?deleted=1'); exit;
}

// Approuver → envoyer le contrat à signer
if (isset($_GET['valider'])) {
    $ev_id = (int)$_GET['valider'];
    $ev = $pdo->prepare("SELECT e.*, u.email AS email_contact, o.nom_organisation, u.prenom, u.nom FROM evenements e JOIN organisateurs o ON e.id_organisateur=o.id JOIN utilisateurs u ON o.id_utilisateur=u.id WHERE e.id=?");
    $ev->execute([$ev_id]);
    $ev = $ev->fetch();
    if ($ev) {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("UPDATE evenements SET statut='contrat_en_attente', contrat_token=? WHERE id=?")->execute([$token, $ev_id]);
        sendContractEmail($ev['email_contact'], $ev['prenom'], $ev['titre'], $token, $ev_id);
    }
    header('Location: evenements.php?contrat_envoye=1'); exit;
}

// Refuser
if (isset($_GET['refuser'])) {
    $pdo->prepare("UPDATE evenements SET statut='annule' WHERE id=?")->execute([(int)$_GET['refuser']]);
    header('Location: evenements.php?refused=1'); exit;
}

// Publier manuellement (si l'organisateur ne signe pas)
if (isset($_GET['publier_force'])) {
    $pdo->prepare("UPDATE evenements SET statut='publie' WHERE id=?")->execute([(int)$_GET['publier_force']]);
    header('Location: evenements.php?validated=1'); exit;
}

$evenements = $pdo->query("
    SELECT e.*, c.nom AS cat_nom, o.nom_organisation, COUNT(b.id) AS nb_billets
    FROM evenements e
    JOIN categories c ON e.id_categorie=c.id
    JOIN organisateurs o ON e.id_organisateur=o.id
    LEFT JOIN billets b ON b.id_evenement=e.id
    GROUP BY e.id ORDER BY e.date_debut DESC
")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Événements — Admin TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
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
        <div class="admin-title">Gestion des événements</div>
        <div style="display:flex;align-items:center;gap:12px;">
            <?php require_once __DIR__ . '/includes/notif_bell.php'; ?>
        </div>
    </div>

    <?php if (isset($_GET['validated'])):       ?><div class="alert-shop alert-success-shop mb-3"><i class="bi bi-check-circle me-2"></i>Événement publié !</div><?php endif; ?>
    <?php if (isset($_GET['contrat_envoye'])): ?><div class="alert-shop alert-success-shop mb-3"><i class="bi bi-file-earmark-check me-2"></i>Contrat envoyé à l'organisateur pour signature.</div><?php endif; ?>
    <?php if (isset($_GET['refused'])):        ?><div class="alert-shop alert-danger-shop mb-3"><i class="bi bi-x-circle me-2"></i>Événement refusé.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])):        ?><div class="alert-shop alert-danger-shop mb-3"><i class="bi bi-trash me-2"></i>Événement supprimé.</div><?php endif; ?>

    <?php
    $en_attente_ev   = array_filter($evenements, fn($e) => $e['statut'] === 'en_attente');
    $contrat_attente = array_filter($evenements, fn($e) => $e['statut'] === 'contrat_en_attente');
    ?>

    <?php if (!empty($en_attente_ev)): ?>
    <!-- ═══ EN ATTENTE DE VALIDATION ═══ -->
    <div style="background:#fffbeb;border:1.5px solid #fed7aa;border-radius:var(--radius-lg);padding:20px;margin-bottom:20px;">
        <div style="font-weight:800;margin-bottom:14px;color:#92400e;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-hourglass-split"></i>
            En attente de validation (<?= count($en_attente_ev) ?>)
        </div>
        <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($en_attente_ev as $ev): ?>
        <div style="background:#fff;border-radius:var(--radius);padding:16px 18px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;border:1px solid #fed7aa;">
            <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:.93rem;margin-bottom:4px;"><?= htmlspecialchars($ev['titre']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);display:flex;gap:12px;flex-wrap:wrap;">
                    <span><i class="bi bi-person-workspace me-1"></i><?= htmlspecialchars($ev['nom_organisation']) ?></span>
                    <span><i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($ev['date_debut'])) ?></span>
                    <span><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($ev['lieu']) ?>, <?= $ev['ville'] ?></span>
                </div>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;flex-wrap:wrap;">
                <a href="/ticketbj/evenement.php?id=<?= $ev['id'] ?>" target="_blank"
                   style="background:var(--primary);color:#fff;border-radius:8px;padding:8px 14px;font-size:.8rem;text-decoration:none;font-weight:600;">
                    <i class="bi bi-eye me-1"></i>Voir
                </a>
                <a href="?valider=<?= $ev['id'] ?>" onclick="return confirm('Envoyer le contrat à signer à l\'organisateur ?')"
                   style="background:var(--success);color:#fff;border-radius:8px;padding:8px 16px;font-size:.8rem;text-decoration:none;font-weight:700;">
                    <i class="bi bi-file-earmark-text me-1"></i>Envoyer contrat
                </a>
                <a href="?refuser=<?= $ev['id'] ?>" onclick="return confirm('Refuser cet événement ?')"
                   style="background:var(--danger);color:#fff;border-radius:8px;padding:8px 16px;font-size:.8rem;text-decoration:none;font-weight:700;">
                    <i class="bi bi-x-lg me-1"></i>Refuser
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($contrat_attente)): ?>
    <!-- ═══ EN ATTENTE DE SIGNATURE ═══ -->
    <div style="background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:var(--radius-lg);padding:20px;margin-bottom:20px;">
        <div style="font-weight:800;margin-bottom:14px;color:#1e40af;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-pen"></i>
            En attente de signature du contrat (<?= count($contrat_attente) ?>)
        </div>
        <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($contrat_attente as $ev): ?>
        <div style="background:#fff;border-radius:var(--radius);padding:16px 18px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;border:1px solid #bfdbfe;">
            <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:.93rem;margin-bottom:4px;"><?= htmlspecialchars($ev['titre']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);display:flex;gap:12px;flex-wrap:wrap;">
                    <span><i class="bi bi-person-workspace me-1"></i><?= htmlspecialchars($ev['nom_organisation']) ?></span>
                    <span><i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($ev['date_debut'])) ?></span>
                    <span style="color:#1e40af;font-weight:600;"><i class="bi bi-clock me-1"></i>Contrat envoyé — en attente de signature</span>
                </div>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;flex-wrap:wrap;">
                <a href="/ticketbj/signer_contrat.php?token=<?= urlencode($ev['contrat_token']) ?>" target="_blank"
                   style="background:#1e40af;color:#fff;border-radius:8px;padding:8px 14px;font-size:.8rem;text-decoration:none;font-weight:600;">
                    <i class="bi bi-eye me-1"></i>Voir contrat
                </a>
                <a href="?publier_force=<?= $ev['id'] ?>" onclick="return confirm('Publier sans attendre la signature ?')"
                   style="background:var(--success);color:#fff;border-radius:8px;padding:8px 14px;font-size:.8rem;text-decoration:none;font-weight:600;">
                    <i class="bi bi-check-lg me-1"></i>Forcer publication
                </a>
                <a href="?valider=<?= $ev['id'] ?>" onclick="return confirm('Renvoyer le contrat ?')"
                   style="background:#6366f1;color:#fff;border-radius:8px;padding:8px 14px;font-size:.8rem;text-decoration:none;font-weight:600;">
                    <i class="bi bi-send me-1"></i>Renvoyer
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══ TOUS LES ÉVÉNEMENTS ═══ -->
    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-weight:800;">
            Tous les événements
        </div>
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Organisateur</th>
                    <th>Date</th>
                    <th>Lieu</th>
                    <th>Billets</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($evenements as $ev):
                $sc = ['publie'=>'bs-green','en_attente'=>'bs-yellow','contrat_en_attente'=>'bs-blue','brouillon'=>'bs-gray','annule'=>'bs-red','termine'=>'bs-orange'][$ev['statut']] ?? 'bs-gray';
                $labels = ['publie'=>'Publié','en_attente'=>'En attente','contrat_en_attente'=>'Contrat envoyé','brouillon'=>'Brouillon','annule'=>'Refusé','termine'=>'Terminé'];
            ?>
            <tr>
                <td style="font-weight:700;max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ev['titre']) ?></td>
                <td style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($ev['nom_organisation']) ?></td>
                <td style="font-size:.8rem;"><?= date('d/m/Y', strtotime($ev['date_debut'])) ?></td>
                <td style="font-size:.8rem;color:var(--text-muted);"><?= $ev['ville'] ?></td>
                <td><strong><?= $ev['nb_billets'] ?></strong></td>
                <td><span class="badge-statut <?= $sc ?>"><?= $labels[$ev['statut']] ?? $ev['statut'] ?></span></td>
                <td>
                    <div style="display:flex;gap:4px;flex-wrap:wrap;">
                        <a href="/ticketbj/evenement.php?id=<?= $ev['id'] ?>" target="_blank"
                           style="background:var(--primary);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;" title="Voir la page">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if ($ev['statut'] === 'en_attente'): ?>
                        <a href="?valider=<?= $ev['id'] ?>"
                           style="background:var(--success);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;" title="Approuver">
                            <i class="bi bi-check-lg"></i>
                        </a>
                        <a href="?refuser=<?= $ev['id'] ?>" onclick="return confirm('Refuser ?')"
                           style="background:var(--warning);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;" title="Refuser">
                            <i class="bi bi-x-lg"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($ev['contrat_signe']): ?>
                        <a href="voir_contrat.php?id=<?= $ev['id'] ?>"
                           style="background:#1e40af;color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;" title="Voir le contrat signé">
                            <i class="bi bi-file-earmark-check"></i>
                        </a>
                        <?php endif; ?>
                        <a href="?delete=<?= $ev['id'] ?>" onclick="return confirm('Supprimer définitivement cet événement ?')"
                           style="background:var(--danger);color:#fff;border-radius:6px;padding:5px 10px;font-size:.75rem;text-decoration:none;" title="Supprimer">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($evenements)): ?>
            <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted);">Aucun événement.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body></html>
