<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'organisateur') { header('Location: /ticketbj/auth/login.php'); exit; }
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../config/notifications.php';

$user_id = (int)$_SESSION['user_id'];
$orga = $pdo->prepare("SELECT * FROM organisateurs WHERE id_utilisateur=? AND statut='approuve'");
$orga->execute([$user_id]); $orga = $orga->fetch();
if (!$orga) { header('Location: /ticketbj/organisateur/dashboard.php'); exit; }
$orga_id = $orga['id'];

// Supprimer
if (isset($_GET['delete'])) {
    $ev = $pdo->prepare("SELECT id FROM evenements WHERE id=? AND id_organisateur=?");
    $ev->execute([(int)$_GET['delete'], $orga_id]); $ev = $ev->fetch();
    if ($ev) $pdo->prepare("DELETE FROM evenements WHERE id=?")->execute([$ev['id']]);
    header('Location: evenements.php?deleted=1'); exit;
}

// Sauvegarde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id         = (int)($_POST['id'] ?? 0);
    $titre      = trim($_POST['titre'] ?? '');
    $id_cat     = (int)($_POST['id_categorie'] ?? 0);
    $desc       = trim($_POST['description'] ?? '');
    $date_debut = $_POST['date_debut'] ?? '';
    $heure      = trim($_POST['heure_affichage'] ?? '');
    $lieu       = trim($_POST['lieu'] ?? '');
    $ville      = in_array($_POST['ville'] ?? '', ['Cotonou','Ouidah']) ? $_POST['ville'] : 'Cotonou';
    $capacite   = (int)($_POST['capacite_totale'] ?? 0);

    // Types de billets
    $noms_tb   = $_POST['tb_nom']   ?? [];
    $prix_tb   = $_POST['tb_prix']  ?? [];
    $qte_tb    = $_POST['tb_qte']   ?? [];
    $desc_tb   = $_POST['tb_desc']  ?? [];

    $image = $_POST['image_actuelle'] ?? null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);
        $ext_ok  = in_array($ext,  ['jpg','jpeg','png','webp']);
        $mime_ok = in_array($mime, ['image/jpeg','image/png','image/webp']);
        if ($ext_ok && $mime_ok && $_FILES['image']['size'] < 5*1024*1024) {
            $fname = uniqid('ev_').'.'.$ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/../uploads/evenements/'.$fname)) $image = $fname;
        }
    }

    if ($titre && $id_cat && $date_debut && $lieu) {
        if ($id) {
            $check = $pdo->prepare("SELECT id FROM evenements WHERE id=? AND id_organisateur=?");
            $check->execute([$id, $orga_id]); $check = $check->fetch();
            if ($check) {
                $pdo->prepare("UPDATE evenements SET titre=?,id_categorie=?,description=?,date_debut=?,heure_affichage=?,lieu=?,ville=?,image=?,capacite_totale=? WHERE id=?")
                    ->execute([$titre,$id_cat,$desc,$date_debut,$heure,$lieu,$ville,$image,$capacite,$id]);
                $ev_id = $id;
            }
        } else {
            $pdo->prepare("INSERT INTO evenements (titre,id_organisateur,id_categorie,description,date_debut,heure_affichage,lieu,ville,image,capacite_totale,statut) VALUES (?,?,?,?,?,?,?,?,?,?,'en_attente')")
                ->execute([$titre,$orga_id,$id_cat,$desc,$date_debut,$heure,$lieu,$ville,$image,$capacite]);
            $ev_id = (int)$pdo->lastInsertId();
            // Notification admin
            creerNotif($pdo, 'nouvel_evenement',
                htmlspecialchars($orga['nom_organisation']).' a proposé un événement',
                "\"$titre\" est en attente de validation.",
                "/admin/evenements.php?valider=$ev_id"
            );
        }

        // Gérer les types de billets
        if (isset($ev_id)) {
            $pdo->prepare("DELETE FROM types_billet WHERE id_evenement=?")->execute([$ev_id]);
            $stb = $pdo->prepare("INSERT INTO types_billet (id_evenement,nom,description,prix,quantite_totale) VALUES (?,?,?,?,?)");
            foreach ($noms_tb as $i => $nom_tb) {
                if (!trim($nom_tb)) continue;
                $stb->execute([$ev_id, trim($nom_tb), trim($desc_tb[$i] ?? ''), (int)($prix_tb[$i] ?? 0), max(1,(int)($qte_tb[$i] ?? 100))]);
            }
        }

        header('Location: evenements.php?saved=1'); exit;
    }
}

$edit_ev = null;
$edit_types = [];
if (isset($_GET['edit']) || isset($_GET['new'])) {
    if (isset($_GET['edit'])) {
        $s = $pdo->prepare("SELECT * FROM evenements WHERE id=? AND id_organisateur=?");
        $s->execute([(int)$_GET['edit'], $orga_id]); $edit_ev = $s->fetch();
        if ($edit_ev) {
            $st = $pdo->prepare("SELECT * FROM types_billet WHERE id_evenement=? ORDER BY prix");
            $st->execute([$edit_ev['id']]); $edit_types = $st->fetchAll();
        }
    }
}

$stmt_ev = $pdo->prepare("SELECT e.*, c.nom AS cat_nom, COUNT(b.id) AS nb_billets FROM evenements e JOIN categories c ON e.id_categorie=c.id LEFT JOIN billets b ON b.id_evenement=e.id WHERE e.id_organisateur=? GROUP BY e.id ORDER BY e.date_debut DESC");
$stmt_ev->execute([$orga_id]);
$mes_ev = $stmt_ev->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mes événements — TicketBJ</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<div class="admin-sidebar">
    <div class="admin-logo">Ticket<span>BJ</span></div>
    <nav class="admin-nav">
        <a href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="evenements.php" class="active"><i class="bi bi-calendar-event"></i> Mes événements</a>
        <a href="scanner.php"><i class="bi bi-qr-code-scan"></i> Scanner billets</a>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:8px 16px;"></div>
        <a href="/ticketbj/index.php"><i class="bi bi-shop"></i> Voir le site</a>
        <a href="/ticketbj/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
</div>
<?php require_once __DIR__ . '/includes/mobile_nav.php'; ?>
<div class="admin-main">
    <div class="admin-header">
        <div class="admin-title">Mes événements</div>
        <button onclick="document.getElementById('form-ev').classList.toggle('d-none')" class="btn-accent-shop" style="padding:10px 18px;">
            <i class="bi bi-plus-lg"></i> Créer un événement
        </button>
    </div>

    <?php if (isset($_GET['saved'])): ?><div class="alert-shop alert-warning-shop mb-3"><i class="bi bi-hourglass-split me-2"></i>Événement soumis avec succès ! Il est <strong>en attente de validation</strong> par l'administrateur avant publication.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert-shop alert-danger-shop mb-3">Événement supprimé.</div><?php endif; ?>

    <!-- Formulaire -->
    <div id="form-ev" class="<?= ($edit_ev || isset($_GET['new'])) ? '' : 'd-none' ?> mb-4">
        <div class="form-shop">
            <div class="form-title"><?= $edit_ev ? 'Modifier l\'événement' : 'Créer un événement' ?></div>
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <?php if ($edit_ev): ?><input type="hidden" name="id" value="<?= $edit_ev['id'] ?>"><input type="hidden" name="image_actuelle" value="<?= htmlspecialchars($edit_ev['image'] ?? '') ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label">Titre *</label><input type="text" name="titre" class="form-control" required value="<?= htmlspecialchars($edit_ev['titre'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Catégorie *</label>
                        <select name="id_categorie" class="form-select" required>
                            <?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>" <?= ($edit_ev['id_categorie']??0)==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['nom']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"><?= htmlspecialchars($edit_ev['description'] ?? '') ?></textarea></div>
                    <div class="col-md-4"><label class="form-label">Date *</label><input type="datetime-local" name="date_debut" class="form-control" required value="<?= $edit_ev ? date('Y-m-d\TH:i',strtotime($edit_ev['date_debut'])) : '' ?>"></div>
                    <div class="col-md-3"><label class="form-label">Heure affichée</label><input type="text" name="heure_affichage" class="form-control" placeholder="20h00" value="<?= htmlspecialchars($edit_ev['heure_affichage'] ?? '') ?>"></div>
                    <div class="col-md-5"><label class="form-label">Lieu *</label><input type="text" name="lieu" class="form-control" required value="<?= htmlspecialchars($edit_ev['lieu'] ?? '') ?>"></div>
                    <div class="col-md-3"><label class="form-label">Ville</label>
                        <select name="ville" class="form-select">
                            <option value="Cotonou" <?= ($edit_ev['ville']??'Cotonou')==='Cotonou'?'selected':'' ?>>Cotonou</option>
                            <option value="Ouidah"  <?= ($edit_ev['ville']??'')==='Ouidah'?'selected':'' ?>>Ouidah</option>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Capacité</label><input type="number" name="capacite_totale" class="form-control" min="0" value="<?= $edit_ev['capacite_totale'] ?? 0 ?>"></div>
                    <div class="col-md-6"><label class="form-label">Affiche (JPG/PNG/WebP)</label><input type="file" name="image" class="form-control" accept="image/*">
                        <?php if (!empty($edit_ev['image'])): ?><small style="color:var(--text-muted);">Actuelle : <?= htmlspecialchars($edit_ev['image']) ?></small><?php endif; ?>
                    </div>
                </div>

                <!-- Types de billets -->
                <div style="margin-top:20px;">
                    <div style="font-weight:800;margin-bottom:12px;font-size:.9rem;">Types de billets</div>
                    <!-- En-têtes colonnes -->
                    <div class="row g-2 mb-1 d-none d-md-flex">
                        <div class="col-md-3"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Type</span></div>
                        <div class="col-md-3"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Description</span></div>
                        <div class="col-md-2"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Prix (FCFA)</span></div>
                        <div class="col-md-2"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Capacité</span></div>
                    </div>
                    <div id="types-container">
                        <?php
                        $types_init = !empty($edit_types) ? $edit_types : [
                            ['nom'=>'Standard', 'description'=>'', 'prix'=>0, 'quantite_totale'=>100],
                        ];
                        foreach ($types_init as $t):
                        ?>
                        <div class="type-billet-row row g-2 mb-2 align-items-center">
                            <div class="col-md-3">
                                <select name="tb_nom[]" class="form-select">
                                    <option value="Standard" <?= $t['nom']==='Standard'?'selected':'' ?>>Standard</option>
                                    <option value="Premium"  <?= $t['nom']==='Premium' ?'selected':'' ?>>Premium</option>
                                    <option value="VIP"      <?= $t['nom']==='VIP'     ?'selected':'' ?>>VIP</option>
                                    <option value="VVIP"     <?= $t['nom']==='VVIP'    ?'selected':'' ?>>VVIP</option>
                                </select>
                            </div>
                            <div class="col-md-3"><input type="text" name="tb_desc[]" class="form-control" placeholder="Description" value="<?= htmlspecialchars($t['description'] ?? '') ?>"></div>
                            <div class="col-md-2"><input type="number" name="tb_prix[]" class="form-control" placeholder="0" min="0" value="<?= $t['prix'] ?>"></div>
                            <div class="col-md-2"><input type="number" name="tb_qte[]" class="form-control" placeholder="100" min="1" value="<?= $t['quantite_totale'] ?>"></div>
                            <div class="col-md-2"><button type="button" onclick="this.closest('.type-billet-row').remove()" style="background:var(--danger);color:#fff;border:none;border-radius:6px;padding:8px 12px;cursor:pointer;"><i class="bi bi-trash"></i></button></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="addType()" class="btn-outline-shop" style="padding:8px 16px;font-size:.82rem;margin-top:6px;"><i class="bi bi-plus me-1"></i>Ajouter un type</button>
                </div>

                <div style="display:flex;gap:10px;margin-top:20px;">
                    <button type="submit" class="btn-accent-shop"><i class="bi bi-check-lg"></i> Enregistrer</button>
                    <a href="evenements.php" class="btn-outline-shop">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;">
        <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead><tr><th>Titre</th><th>Date</th><th>Ville</th><th>Billets vendus</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($mes_ev as $ev): ?>
            <tr>
                <td style="font-weight:700;"><?= htmlspecialchars($ev['titre']) ?></td>
                <td style="font-size:.82rem;"><?= date('d/m/Y',strtotime($ev['date_debut'])) ?></td>
                <td><span class="badge-statut bs-blue"><?= $ev['ville'] ?></span></td>
                <td><strong><?= $ev['nb_billets'] ?></strong></td>
                <td><?php $sc=['publie'=>'bs-green','brouillon'=>'bs-gray','annule'=>'bs-red','termine'=>'bs-orange'][$ev['statut']]??'bs-gray'; ?><span class="badge-statut <?= $sc ?>"><?= ucfirst($ev['statut']) ?></span></td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <a href="scanner.php?event=<?= $ev['id'] ?>" style="background:var(--success);color:#fff;border-radius:6px;padding:5px 9px;font-size:.75rem;text-decoration:none;"><i class="bi bi-qr-code-scan"></i></a>
                        <a href="?edit=<?= $ev['id'] ?>" style="background:var(--primary);color:#fff;border-radius:6px;padding:5px 9px;font-size:.75rem;text-decoration:none;"><i class="bi bi-pencil"></i></a>
                        <a href="?delete=<?= $ev['id'] ?>" onclick="return confirm('Supprimer cet événement ?')" style="background:var(--danger);color:#fff;border-radius:6px;padding:5px 9px;font-size:.75rem;text-decoration:none;"><i class="bi bi-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($mes_ev)): ?>
            <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted);">Aucun événement créé.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
function addType(){
    const div=document.createElement('div');
    div.className='type-billet-row row g-2 mb-2 align-items-center';
    div.innerHTML=`
        <div class="col-md-3"><select name="tb_nom[]" class="form-select"><option value="Standard">Standard</option><option value="Premium">Premium</option><option value="VIP">VIP</option><option value="VVIP">VVIP</option></select></div>
        <div class="col-md-3"><input type="text" name="tb_desc[]" class="form-control" placeholder="Description"></div>
        <div class="col-md-2"><input type="number" name="tb_prix[]" class="form-control" placeholder="0" min="0" value="0"></div>
        <div class="col-md-2"><input type="number" name="tb_qte[]" class="form-control" placeholder="100" min="1" value="100"></div>
        <div class="col-md-2"><button type="button" onclick="this.closest('.type-billet-row').remove()" style="background:var(--danger);color:#fff;border:none;border-radius:6px;padding:8px 12px;cursor:pointer;"><i class="bi bi-trash"></i></button></div>`;
    document.getElementById('types-container').appendChild(div);
}
</script>

<?php require_once __DIR__ . '/../includes/whatsapp_bubble.php'; ?>
</body></html>
