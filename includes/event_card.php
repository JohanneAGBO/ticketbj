<?php /** @var array $ev */ ?>
<div class="event-card">
    <a href="/ticketbj/evenement.php?id=<?= $ev['id'] ?>" style="text-decoration:none;color:inherit;">
        <div class="event-img">
            <?php if (!empty($ev['image']) && file_exists(__DIR__.'/../uploads/evenements/'.$ev['image'])): ?>
                <img src="/uploads/evenements/<?= htmlspecialchars($ev['image']) ?>" alt="<?= htmlspecialchars($ev['titre']) ?>" loading="lazy" decoding="async">
            <?php else: ?>
                <div class="event-img-placeholder">
                    <i class="bi <?= htmlspecialchars($ev['cat_icone'] ?? 'bi-calendar-event') ?>"></i>
                    <span><?= htmlspecialchars($ev['cat_nom'] ?? '') ?></span>
                </div>
            <?php endif; ?>
            <span class="event-badge-ville"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($ev['ville']) ?></span>
            <span class="event-badge-cat"><?= htmlspecialchars($ev['cat_nom'] ?? '') ?></span>
            <div class="event-date-overlay">
                <i class="bi bi-calendar3"></i>
                <?= date('d M Y', strtotime($ev['date_debut'])) ?>
                <?php if (!empty($ev['heure_affichage'])): ?> · <?= htmlspecialchars($ev['heure_affichage']) ?><?php endif; ?>
            </div>
        </div>
        <div class="event-info">
            <div class="event-title"><?= htmlspecialchars($ev['titre']) ?></div>
            <div class="event-lieu"><i class="bi bi-pin-map"></i><?= htmlspecialchars($ev['lieu']) ?></div>
            <div class="event-footer">
                <div class="event-prix">
                    <?php if (($ev['prix_min'] ?? 0) == 0): ?>
                        <span style="color:var(--success);">Gratuit</span>
                    <?php else: ?>
                        <?= number_format($ev['prix_min'], 0, '', ' ') ?>+ <small>FCFA</small>
                    <?php endif; ?>
                </div>
                <span class="btn-event"><i class="bi bi-ticket-perforated"></i> Billets</span>
            </div>
        </div>
    </a>
</div>
