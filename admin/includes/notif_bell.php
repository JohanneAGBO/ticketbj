<?php
// Composant cloche de notifications — inclure dans chaque page admin
if (!isset($pdo)) return;
require_once __DIR__ . '/../../config/notifications.php';
$nb_notifs = countNotifsNonLues($pdo);
$dernieres = $pdo->query("SELECT * FROM notifications ORDER BY date_creation DESC LIMIT 6")->fetchAll();
$_notif_csrf = csrf_token();
?>
<div class="notif-bell-wrap" id="notifWrap">
    <button class="notif-bell-btn" id="notifBtn" onclick="toggleNotifs(event)" aria-label="Notifications">
        <i class="bi bi-bell"></i>
        <?php if ($nb_notifs > 0): ?>
        <span class="notif-badge" id="notifBadge"><?= $nb_notifs > 9 ? '9+' : $nb_notifs ?></span>
        <?php else: ?>
        <span class="notif-badge notif-badge-hidden" id="notifBadge"></span>
        <?php endif; ?>
    </button>

    <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-dropdown-head">
            <span>Notifications</span>
            <?php if ($nb_notifs > 0): ?>
            <button onclick="marquerToutesLues()" class="notif-mark-all">Tout marquer lu</button>
            <?php endif; ?>
        </div>

        <div class="notif-list" id="notifList">
            <?php if (empty($dernieres)): ?>
            <div class="notif-empty"><i class="bi bi-bell-slash"></i><br>Aucune notification</div>
            <?php else: ?>
            <?php foreach ($dernieres as $n): ?>
            <div class="notif-item <?= $n['lu'] ? '' : 'notif-unread' ?>" data-id="<?= $n['id'] ?>" onclick="ouvrirNotif(<?= $n['id'] ?>, '<?= addslashes($n['lien']) ?>')">
                <div class="notif-icon notif-icon-<?= htmlspecialchars($n['type']) ?>">
                    <?php
                    $icons = ['nouvel_evenement'=>'bi-calendar-plus','nouvelle_commande'=>'bi-bag-check','info'=>'bi-info-circle'];
                    $ic = $icons[$n['type']] ?? 'bi-bell';
                    ?>
                    <i class="bi <?= $ic ?>"></i>
                </div>
                <div class="notif-content">
                    <div class="notif-titre"><?= htmlspecialchars($n['titre']) ?></div>
                    <?php if ($n['message']): ?>
                    <div class="notif-msg"><?= htmlspecialchars($n['message']) ?></div>
                    <?php endif; ?>
                    <div class="notif-time"><?= notifRelTime($n['date_creation']) ?></div>
                </div>
                <?php if (!$n['lu']): ?>
                <div class="notif-dot"></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <a href="/ticketbj/admin/notifications.php" class="notif-dropdown-footer">
            Voir toutes les notifications <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</div>

<script>
function toggleNotifs(e){
    e.stopPropagation();
    const d=document.getElementById('notifDropdown');
    d.classList.toggle('open');
}
document.addEventListener('click',function(e){
    if(!document.getElementById('notifWrap').contains(e.target)){
        document.getElementById('notifDropdown').classList.remove('open');
    }
});
function ouvrirNotif(id, lien){
    fetch('/admin/marquer_notif.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'id='+id+'&csrf_token=<?= urlencode($_notif_csrf) ?>'})
    .then(()=>{
        const item=document.querySelector('.notif-item[data-id="'+id+'"]');
        if(item){item.classList.remove('notif-unread');const dot=item.querySelector('.notif-dot');if(dot)dot.remove();}
        refreshBadge();
        if(lien) window.location.href=lien;
    });
}
function marquerToutesLues(){
    fetch('/admin/marquer_notif.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'all=1&csrf_token=<?= urlencode($_notif_csrf) ?>'})
    .then(()=>{
        document.querySelectorAll('.notif-item').forEach(el=>{el.classList.remove('notif-unread');const d=el.querySelector('.notif-dot');if(d)d.remove();});
        const b=document.querySelector('.notif-mark-all');if(b)b.remove();
        refreshBadge();
    });
}
function refreshBadge(){
    fetch('/admin/marquer_notif.php?count=1')
    .then(r=>r.json()).then(d=>{
        const b=document.getElementById('notifBadge');
        if(d.count>0){b.textContent=d.count>9?'9+':d.count;b.classList.remove('notif-badge-hidden');}
        else{b.textContent='';b.classList.add('notif-badge-hidden');}
    });
}
</script>

<?php
function notifRelTime(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)   return 'À l\'instant';
    if ($diff < 3600) return 'Il y a '.floor($diff/60).' min';
    if ($diff < 86400)return 'Il y a '.floor($diff/3600).'h';
    return 'Il y a '.floor($diff/86400).' jour'.(floor($diff/86400)>1?'s':'');
}
?>
