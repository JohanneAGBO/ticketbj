<?php
session_start();
require_once __DIR__ . '/config/connexion.php';
require_once __DIR__ . '/config/notifications.php';

$user_id   = $_SESSION['user_id']   ?? null;
$user_role = $_SESSION['user_role'] ?? null;

// Admin → panel admin
if ($user_role === 'admin') { header('Location: /ticketbj/admin/evenements.php'); exit; }

// Organisateur → formulaire direct de son espace
if ($user_role === 'organisateur') { header('Location: /ticketbj/organisateur/evenements.php?new=1'); exit; }

$success = false;
$error   = '';
$categories = [];

if ($user_id) {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id) {
    csrf_verify();
    $titre      = trim($_POST['titre'] ?? '');
    $id_cat     = (int)($_POST['id_categorie'] ?? 0);
    $desc       = trim($_POST['description'] ?? '');
    $date_debut = $_POST['date_debut'] ?? '';
    $heure      = trim($_POST['heure_affichage'] ?? '');
    $lieu       = trim($_POST['lieu'] ?? '');
    $ville      = in_array($_POST['ville'] ?? '', ['Cotonou','Ouidah']) ? $_POST['ville'] : 'Cotonou';
    $capacite   = (int)($_POST['capacite_totale'] ?? 0);
    $nom_orga   = trim($_POST['nom_organisation'] ?? '');

    $noms_tb = $_POST['tb_nom']  ?? [];
    $prix_tb = $_POST['tb_prix'] ?? [];
    $qte_tb  = $_POST['tb_qte']  ?? [];
    $desc_tb = $_POST['tb_desc'] ?? [];

    if (!$titre || !$id_cat || !$date_debut || !$lieu || !$nom_orga) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        // Créer ou récupérer le profil organisateur (auto-approuvé)
        $s = $pdo->prepare("SELECT id FROM organisateurs WHERE id_utilisateur=?");
        $s->execute([$user_id]); $orga = $s->fetch();

        if (!$orga) {
            $pdo->prepare("INSERT INTO organisateurs (id_utilisateur, nom_organisation, statut) VALUES (?,?,'approuve')")
                ->execute([$user_id, $nom_orga]);
            $orga_id = (int)$pdo->lastInsertId();
            // Mettre à jour le rôle
            $pdo->prepare("UPDATE utilisateurs SET role='organisateur' WHERE id=?")->execute([$user_id]);
            $_SESSION['user_role'] = 'organisateur';
        } else {
            $orga_id = $orga['id'];
            // Mettre à jour le nom si fourni
            $pdo->prepare("UPDATE organisateurs SET nom_organisation=? WHERE id=?")->execute([$nom_orga, $orga_id]);
        }

        // Upload image
        $image = null;
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $_FILES['image']['tmp_name']);
            finfo_close($finfo);
            $ext_ok  = in_array($ext,  ['jpg','jpeg','png','webp']);
            $mime_ok = in_array($mime, ['image/jpeg','image/png','image/webp']);
            if ($ext_ok && $mime_ok && $_FILES['image']['size'] < 5*1024*1024) {
                $fname = uniqid('ev_') . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/evenements/' . $fname)) {
                    $image = $fname;
                }
            }
        }

        // Créer l'événement en "en_attente"
        $pdo->prepare("INSERT INTO evenements (titre,id_organisateur,id_categorie,description,date_debut,heure_affichage,lieu,ville,image,capacite_totale,statut) VALUES (?,?,?,?,?,?,?,?,?,?,'en_attente')")
            ->execute([$titre, $orga_id, $id_cat, $desc, $date_debut, $heure, $lieu, $ville, $image, $capacite]);
        $ev_id = (int)$pdo->lastInsertId();

        // Notification admin
        $u = $pdo->prepare("SELECT prenom, nom FROM utilisateurs WHERE id=?");
        $u->execute([$user_id]); $u = $u->fetch();
        $u_nom = $u ? htmlspecialchars($u['prenom'].' '.$u['nom']) : 'Un organisateur';
        creerNotif($pdo, 'nouvel_evenement',
            "$u_nom a proposé un événement",
            "\"$titre\" est en attente de validation.",
            "/admin/evenements.php?valider=$ev_id"
        );

        // Types de billets
        $stb = $pdo->prepare("INSERT INTO types_billet (id_evenement,nom,description,prix,quantite_totale) VALUES (?,?,?,?,?)");
        foreach ($noms_tb as $i => $nom_tb) {
            if (!trim($nom_tb)) continue;
            $stb->execute([$ev_id, trim($nom_tb), trim($desc_tb[$i] ?? ''), max(0,(int)($prix_tb[$i] ?? 0)), max(1,(int)($qte_tb[$i] ?? 100))]);
        }

        $success = true;
    }
}

$page_title = 'Proposer un événement — TicketBJ';
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:720px;margin:0 auto;padding:36px 20px 60px;">

    <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:24px;">
        <a href="/ticketbj/index.php" style="color:var(--text-muted);text-decoration:none;">Accueil</a> › Proposer un événement
    </div>

    <?php if ($success): ?>
    <!-- ═══ SUCCÈS ═══ -->
    <div style="text-align:center;padding:50px 20px;">
        <div style="width:80px;height:80px;background:#ecfdf5;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2.4rem;">✅</div>
        <h1 style="font-size:1.6rem;font-weight:900;margin-bottom:12px;">Événement soumis !</h1>
        <p style="color:var(--text-muted);max-width:440px;margin:0 auto 28px;line-height:1.7;">
            Votre événement est <strong>en attente de validation</strong> par notre équipe.<br>
            Il sera publié et visible par tous une fois validé.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="/ticketbj/proposer_evenement.php" class="btn-accent-shop"><i class="bi bi-plus-lg"></i> Proposer un autre événement</a>
            <a href="/ticketbj/index.php" class="btn-outline-shop"><i class="bi bi-house"></i> Accueil</a>
        </div>
    </div>

    <?php elseif (!$user_id): ?>
    <!-- ═══ NON CONNECTÉ ═══ -->
    <div style="text-align:center;margin-bottom:36px;">
        <div style="width:68px;height:68px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;font-size:2rem;color:#fff;">
            <i class="bi bi-calendar-plus"></i>
        </div>
        <h1 style="font-size:1.7rem;font-weight:900;margin-bottom:10px;">Proposez votre événement</h1>
        <p style="color:var(--text-muted);font-size:.92rem;max-width:460px;margin:0 auto;">
            Connectez-vous ou créez un compte pour soumettre votre événement. Il sera publié après validation par notre équipe.
        </p>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:32px;">
        <?php foreach ([
            ['bi-send','Soumettez','Remplissez le formulaire en 2 minutes'],
            ['bi-shield-check','Validation','Notre équipe valide votre événement'],
            ['bi-ticket-perforated','En ligne','Les billets se vendent automatiquement'],
        ] as $s): ?>
        <div style="background:#fff;border-radius:var(--radius-lg);padding:18px;border:1px solid var(--border);text-align:center;">
            <i class="bi <?= $s[0] ?>" style="font-size:1.6rem;color:var(--accent);display:block;margin-bottom:8px;"></i>
            <div style="font-weight:800;font-size:.85rem;margin-bottom:3px;"><?= $s[1] ?></div>
            <div style="font-size:.74rem;color:var(--text-muted);"><?= $s[2] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="form-shop" style="text-align:center;">
        <div style="font-size:1rem;font-weight:800;margin-bottom:18px;">Commencez maintenant</div>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="/ticketbj/auth/register.php?redirect=<?= urlencode('/proposer_evenement.php') ?>" class="btn-accent-shop">
                <i class="bi bi-person-plus"></i> Créer un compte
            </a>
            <a href="/ticketbj/auth/login.php?redirect=<?= urlencode('/proposer_evenement.php') ?>" class="btn-outline-shop">
                <i class="bi bi-box-arrow-in-right"></i> Se connecter
            </a>
        </div>
    </div>

    <?php else: ?>
    <!-- ═══ FORMULAIRE ═══ -->
    <div style="margin-bottom:24px;">
        <h1 style="font-size:1.5rem;font-weight:900;margin-bottom:6px;"><i class="bi bi-calendar-plus me-2" style="color:var(--accent);"></i>Proposer un événement</h1>
        <p style="color:var(--text-muted);font-size:.88rem;">Votre événement sera <strong>en attente de validation</strong> avant d'être publié.</p>
    </div>

    <?php if ($error): ?>
    <div class="alert-shop alert-danger-shop mb-4"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="form-shop">
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- Infos organisateur -->
            <div style="background:var(--bg);border-radius:var(--radius);padding:16px;margin-bottom:22px;">
                <div style="font-size:.78rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:10px;">Votre organisation</div>
                <label class="form-label">Nom de votre organisation / structure *</label>
                <input type="text" name="nom_organisation" class="form-control" required
                       placeholder="Ex: Cotonou Events, AfrikaFest, Cie Théâtre Bénin..."
                       value="<?= htmlspecialchars($_POST['nom_organisation'] ?? '') ?>">
            </div>

            <!-- Infos événement -->
            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label">Titre de l'événement *</label>
                    <input type="text" name="titre" class="form-control" required placeholder="Ex: Nuit Afrobeat Cotonou" value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Catégorie *</label>
                    <select name="id_categorie" class="form-select" required>
                        <option value="">Choisir...</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($_POST['id_categorie']??0)==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Décrivez votre événement, l'ambiance, les artistes, le programme..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date et heure *</label>
                    <input type="datetime-local" name="date_debut" class="form-control" required value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Heure affichée</label>
                    <input type="text" name="heure_affichage" class="form-control" placeholder="20h00" value="<?= htmlspecialchars($_POST['heure_affichage'] ?? '') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Lieu *</label>
                    <input type="text" name="lieu" class="form-control" required placeholder="Ex: Stade de l'Amitié, Cotonou" value="<?= htmlspecialchars($_POST['lieu'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ville</label>
                    <select name="ville" class="form-select">
                        <option value="Cotonou" <?= ($_POST['ville']??'Cotonou')==='Cotonou'?'selected':'' ?>>Cotonou</option>
                        <option value="Ouidah"  <?= ($_POST['ville']??'')==='Ouidah'?'selected':'' ?>>Ouidah</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Capacité totale</label>
                    <input type="number" name="capacite_totale" class="form-control" min="0" placeholder="Ex: 500" value="<?= htmlspecialchars($_POST['capacite_totale'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Affiche (JPG/PNG · 5Mo max)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
            </div>

            <!-- Types de billets -->
            <div style="margin-top:8px;">
                <div style="font-weight:800;font-size:.9rem;margin-bottom:12px;">Types de billets</div>
                <!-- En-têtes colonnes -->
                <div class="row g-2 mb-1 d-none d-md-flex">
                    <div class="col-md-3"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Type</span></div>
                    <div class="col-md-3"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Description</span></div>
                    <div class="col-md-2"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Prix (FCFA)</span></div>
                    <div class="col-md-2"><span style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Capacité</span></div>
                </div>
                <div id="types-container">
                    <div class="type-billet-row row g-2 mb-2 align-items-center">
                        <div class="col-md-3">
                            <select name="tb_nom[]" class="form-select">
                                <option value="Standard" selected>Standard</option>
                                <option value="Premium">Premium</option>
                                <option value="VIP">VIP</option>
                                <option value="VVIP">VVIP</option>
                            </select>
                        </div>
                        <div class="col-md-3"><input type="text" name="tb_desc[]" class="form-control" placeholder="Description"></div>
                        <div class="col-md-2"><input type="number" name="tb_prix[]" class="form-control" placeholder="0" min="0" value="0"></div>
                        <div class="col-md-2"><input type="number" name="tb_qte[]" class="form-control" placeholder="100" min="1" value="100"></div>
                        <div class="col-md-2"><button type="button" onclick="this.closest('.type-billet-row').remove()" style="background:var(--danger);color:#fff;border:none;border-radius:8px;padding:10px 14px;cursor:pointer;"><i class="bi bi-trash"></i></button></div>
                    </div>
                </div>
                <button type="button" onclick="addType()" class="btn-outline-shop" style="padding:8px 16px;font-size:.82rem;margin-top:6px;">
                    <i class="bi bi-plus me-1"></i> Ajouter un type de billet
                </button>
            </div>

            <div style="background:#fffbeb;border:1px solid #fed7aa;border-radius:var(--radius);padding:12px 14px;margin-top:22px;font-size:.82rem;color:#92400e;">
                <i class="bi bi-info-circle me-2"></i>
                Votre événement sera soumis à notre équipe. Il sera publié et visible par les acheteurs après validation.
            </div>

            <button type="submit" class="btn-accent-shop" style="width:100%;justify-content:center;padding:14px;font-size:1rem;margin-top:18px;">
                <i class="bi bi-send"></i> Soumettre mon événement
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
function addType(){
    const div = document.createElement('div');
    div.className = 'type-billet-row row g-2 mb-2 align-items-center';
    div.innerHTML = `
        <div class="col-md-3"><select name="tb_nom[]" class="form-select"><option value="Standard">Standard</option><option value="Premium">Premium</option><option value="VIP">VIP</option><option value="VVIP">VVIP</option></select></div>
        <div class="col-md-3"><input type="text" name="tb_desc[]" class="form-control" placeholder="Description"></div>
        <div class="col-md-2"><input type="number" name="tb_prix[]" class="form-control" placeholder="0" min="0" value="0"></div>
        <div class="col-md-2"><input type="number" name="tb_qte[]" class="form-control" placeholder="100" min="1" value="100"></div>
        <div class="col-md-2"><button type="button" onclick="this.closest('.type-billet-row').remove()" style="background:var(--danger);color:#fff;border:none;border-radius:8px;padding:10px 14px;cursor:pointer;"><i class="bi bi-trash"></i></button></div>`;
    document.getElementById('types-container').appendChild(div);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
