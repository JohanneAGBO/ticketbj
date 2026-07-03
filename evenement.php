<?php
require_once __DIR__ . '/config/connexion.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: catalogue.php'); exit; }

$stmt = $pdo->prepare("
    SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone, c.slug AS cat_slug,
           o.nom_organisation
    FROM evenements e
    JOIN categories c ON e.id_categorie = c.id
    JOIN organisateurs o ON e.id_organisateur = o.id
    WHERE e.id = ? AND e.statut = 'publie'
");
$stmt->execute([$id]);
$ev = $stmt->fetch();
if (!$ev) { header('Location: catalogue.php'); exit; }

$page_title = $ev['titre'] . ' — TicketBJ';

$types = $pdo->prepare("SELECT * FROM types_billet WHERE id_evenement=? ORDER BY prix ASC");
$types->execute([$id]);
$types = $types->fetchAll();

// Événements similaires
$similaires = $pdo->prepare("
    SELECT e.*, c.nom AS cat_nom, c.icone AS cat_icone, MIN(tb.prix) AS prix_min
    FROM evenements e JOIN categories c ON e.id_categorie=c.id
    LEFT JOIN types_billet tb ON tb.id_evenement=e.id
    WHERE e.id_categorie=? AND e.id!=? AND e.statut='publie' AND e.date_debut>=NOW()
    GROUP BY e.id LIMIT 4
");
$similaires->execute([$ev['id_categorie'], $id]);
$similaires = $similaires->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:1400px;margin:0 auto;padding:28px 20px;">
    <!-- Fil d'ariane -->
    <nav style="font-size:.8rem;color:var(--text-muted);margin-bottom:20px;">
        <a href="index.php" style="color:var(--text-muted);">Accueil</a> /
        <a href="catalogue.php?categorie=<?= $ev['cat_slug'] ?>" style="color:var(--text-muted);"><?= htmlspecialchars($ev['cat_nom']) ?></a> /
        <span style="color:var(--text);"><?= htmlspecialchars($ev['titre']) ?></span>
    </nav>

    <div class="row g-5 mb-5">
        <!-- Image & infos rapides -->
        <div class="col-lg-6">
            <div style="border-radius:var(--radius-lg);overflow:hidden;aspect-ratio:16/9;background:linear-gradient(135deg,var(--primary),var(--primary-light));display:flex;align-items:center;justify-content:center;position:relative;">
                <?php if (!empty($ev['image']) && file_exists(__DIR__.'/uploads/evenements/'.$ev['image'])): ?>
                    <img src="/uploads/evenements/<?= htmlspecialchars($ev['image']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="<?= htmlspecialchars($ev['titre']) ?>">
                <?php else: ?>
                    <i class="bi <?= htmlspecialchars($ev['cat_icone']) ?>" style="font-size:5rem;color:rgba(255,255,255,.3);"></i>
                <?php endif; ?>
                <span class="event-badge-cat" style="position:absolute;top:14px;right:14px;font-size:.8rem;padding:5px 12px;"><?= htmlspecialchars($ev['cat_nom']) ?></span>
            </div>

            <!-- Infos pratiques -->
            <div style="background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border);padding:20px;margin-top:16px;">
                <div style="font-weight:800;margin-bottom:14px;font-size:.9rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);">Informations pratiques</div>
                <?php $infos = [
                    ['bi-calendar3',      'Date',          date('l d F Y', strtotime($ev['date_debut']))],
                    ['bi-clock',          'Heure',         $ev['heure_affichage'] ?: date('H\hi', strtotime($ev['date_debut']))],
                    ['bi-pin-map',        'Lieu',          $ev['lieu']],
                    ['bi-geo-alt',        'Ville',         $ev['ville']],
                    ['bi-person-workspace','Organisateur', htmlspecialchars($ev['nom_organisation'])],
                ]; foreach ($infos as $inf): ?>
                <div style="display:flex;gap:12px;align-items:flex-start;padding:8px 0;border-bottom:1px solid var(--border);">
                    <i class="bi <?= $inf[0] ?>" style="color:var(--accent);flex-shrink:0;margin-top:2px;font-size:1rem;"></i>
                    <div>
                        <div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;"><?= $inf[1] ?></div>
                        <div style="font-weight:600;font-size:.875rem;"><?= $inf[2] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Détails & achat -->
        <div class="col-lg-6">
            <div style="font-size:.75rem;color:var(--accent);font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">
                <i class="bi <?= htmlspecialchars($ev['cat_icone']) ?> me-1"></i><?= htmlspecialchars($ev['cat_nom']) ?> · <?= htmlspecialchars($ev['ville']) ?>
            </div>
            <h1 style="font-size:1.8rem;font-weight:900;margin-bottom:16px;line-height:1.2;"><?= htmlspecialchars($ev['titre']) ?></h1>

            <p style="color:var(--text-muted);font-size:.9rem;line-height:1.75;margin-bottom:28px;">
                <?= nl2br(htmlspecialchars($ev['description'])) ?>
            </p>

            <!-- Types de billets -->
            <div style="font-weight:800;font-size:1rem;margin-bottom:14px;">Choisissez votre billet</div>

            <?php if (empty($types)): ?>
                <div class="alert-shop alert-warning-shop">Aucun billet disponible pour le moment.</div>
            <?php else: ?>
            <form method="GET" action="checkout.php">
                <input type="hidden" name="event" value="<?= $ev['id'] ?>">
                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:20px;">
                    <?php foreach ($types as $t):
                        $restant = $t['quantite_totale'] - $t['quantite_vendue'];
                        $complet = $restant <= 0;
                    ?>
                    <label style="cursor:<?= $complet?'not-allowed':'pointer' ?>;">
                        <input type="radio" name="type" value="<?= $t['id'] ?>" <?= $t===reset($types)?'checked':'' ?> <?= $complet?'disabled':'' ?> style="display:none;" class="billet-radio">
                        <div class="billet-type-card" style="border:2px solid var(--border);border-radius:var(--radius);padding:14px 16px;transition:.15s;<?= $complet?'opacity:.5':'' ?>">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                                <div>
                                    <div style="font-weight:800;"><?= htmlspecialchars($t['nom']) ?></div>
                                    <?php if ($t['description']): ?>
                                    <div style="font-size:.78rem;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars($t['description']) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size:.75rem;margin-top:4px;color:<?= $restant<=10&&!$complet?'var(--danger)':'var(--text-muted)' ?>;">
                                        <?= $complet ? '<span style="color:var(--danger);font-weight:700;">Complet</span>' : "$restant places restantes" ?>
                                    </div>
                                </div>
                                <div style="font-size:1.2rem;font-weight:900;color:var(--accent);">
                                    <?= $t['prix']==0 ? '<span style="color:var(--success);">Gratuit</span>' : number_format($t['prix'],0,'',"\u{202F}").' FCFA' ?>
                                </div>
                            </div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
                    <label style="font-size:.85rem;font-weight:700;">Quantité :</label>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <button type="button" onclick="changeQ(-1)" class="qty-btn">−</button>
                        <input type="number" name="qty" id="qty" value="1" min="1" max="10" class="qty-input">
                        <button type="button" onclick="changeQ(1)" class="qty-btn">+</button>
                    </div>
                </div>

                <!-- Compte à rebours -->
                <?php $ts = strtotime($ev['date_debut']); if ($ts > time()): ?>
                <div id="countdown-box" style="background:linear-gradient(135deg,var(--primary),var(--primary-light));color:#fff;border-radius:var(--radius-lg);padding:16px;margin-bottom:16px;text-align:center;">
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,.6);margin-bottom:10px;"><i class="bi bi-clock me-1"></i>L'événement commence dans</div>
                    <div style="display:flex;justify-content:center;gap:8px;">
                        <?php foreach (['j'=>'Jours','h'=>'Heures','m'=>'Min','s'=>'Sec'] as $k=>$lbl): ?>
                        <div style="background:rgba(255,255,255,.12);border-radius:8px;padding:8px 10px;min-width:52px;">
                            <div style="font-size:1.4rem;font-weight:900;line-height:1;" id="cd-<?= $k ?>">--</div>
                            <div style="font-size:.58rem;font-weight:700;text-transform:uppercase;color:rgba(255,255,255,.55);margin-top:2px;"><?= $lbl ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <script>
                (function(){
                    const end = new Date("<?= date('Y-m-d\TH:i:s', $ts) ?>");
                    function tick(){
                        const diff = end - new Date();
                        if(diff<=0){document.getElementById('countdown-box').remove();return;}
                        document.getElementById('cd-j').textContent=String(Math.floor(diff/86400000)).padStart(2,'0');
                        document.getElementById('cd-h').textContent=String(Math.floor(diff%86400000/3600000)).padStart(2,'0');
                        document.getElementById('cd-m').textContent=String(Math.floor(diff%3600000/60000)).padStart(2,'0');
                        document.getElementById('cd-s').textContent=String(Math.floor(diff%60000/1000)).padStart(2,'0');
                    }
                    tick(); setInterval(tick,1000);
                })();
                </script>
                <?php endif; ?>

                <?php if ($user_id ?? null): ?>
                <button type="submit" class="btn-accent-shop" style="width:100%;justify-content:center;padding:14px;font-size:1rem;">
                    <i class="bi bi-ticket-perforated"></i> Réserver mes billets
                </button>
                <?php else: ?>
                <a href="/ticketbj/auth/login.php" class="btn-accent-shop" style="width:100%;justify-content:center;padding:14px;font-size:1rem;text-decoration:none;display:flex;">
                    <i class="bi bi-person-lock"></i> Connectez-vous pour réserver
                </a>
                <?php endif; ?>
            </form>
            <?php endif; ?>

            <div style="display:flex;gap:16px;margin-top:16px;flex-wrap:wrap;">
                <div style="font-size:.75rem;color:var(--text-muted);display:flex;align-items:center;gap:5px;">
                    <i class="bi bi-shield-check" style="color:var(--success);"></i> Paiement 100% sécurisé
                </div>
                <div style="font-size:.75rem;color:var(--text-muted);display:flex;align-items:center;gap:5px;">
                    <i class="bi bi-qr-code" style="color:var(--primary);"></i> QR code envoyé instantanément
                </div>
                <div style="font-size:.75rem;color:var(--text-muted);display:flex;align-items:center;gap:5px;">
                    <i class="bi bi-phone" style="color:var(--accent);"></i> MTN & Moov acceptés
                </div>
            </div>
        </div>
    </div>

    <!-- Similaires -->
    <?php if (!empty($similaires)): ?>
    <div>
        <div class="section-header">
            <div class="section-title">Vous aimerez aussi</div>
        </div>
        <div class="events-grid">
            <?php foreach ($similaires as $ev): ?>
                <?php include __DIR__ . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function changeQ(d) {
    const i = document.getElementById('qty');
    i.value = Math.min(10, Math.max(1, parseInt(i.value) + d));
}
document.querySelectorAll('.billet-radio').forEach(r => {
    r.addEventListener('change', function() {
        document.querySelectorAll('.billet-type-card').forEach(c => c.style.borderColor = 'var(--border)');
        if (this.checked) this.nextElementSibling.style.borderColor = 'var(--accent)';
    });
    if (r.checked) r.nextElementSibling.style.borderColor = 'var(--accent)';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
