<!-- Barre de navigation mobile (bas d'écran) -->
<nav class="mobile-bottom-nav">
    <a href="/ticketbj/index.php" class="mbn-item <?= basename($_SERVER['PHP_SELF'])==='index.php'?'active':'' ?>">
        <i class="bi bi-house-fill"></i>
        <span>Accueil</span>
    </a>
    <a href="/ticketbj/catalogue.php" class="mbn-item <?= basename($_SERVER['PHP_SELF'])==='catalogue.php'?'active':'' ?>">
        <i class="bi bi-calendar3"></i>
        <span>Événements</span>
    </a>
    <?php if (isset($_SESSION['user_id'])): ?>
    <a href="/ticketbj/mon-compte.php" class="mbn-item <?= basename($_SERVER['PHP_SELF'])==='mon-compte.php'?'active':'' ?>">
        <i class="bi bi-ticket-perforated"></i>
        <span>Mes billets</span>
    </a>
    <a href="/ticketbj/auth/logout.php" class="mbn-item">
        <i class="bi bi-box-arrow-right"></i>
        <span>Quitter</span>
    </a>
    <?php else: ?>
    <a href="/ticketbj/auth/login.php" class="mbn-item <?= basename($_SERVER['PHP_SELF'])==='login.php'?'active':'' ?>">
        <i class="bi bi-person"></i>
        <span>Connexion</span>
    </a>
    <a href="/ticketbj/auth/register.php" class="mbn-item mbn-register">
        <i class="bi bi-ticket"></i>
        <span>S'inscrire</span>
    </a>
    <?php endif; ?>
</nav>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-grid">
            <div>
                <div class="footer-logo">Ticket<span>BJ</span></div>
                <p class="footer-desc">La plateforme de billetterie en ligne dédiée aux événements du Bénin. Concerts, festivals, soirées — vivez la culture béninoise.</p>
            </div>
            <div>
                <div class="footer-heading">Événements</div>
                <ul class="footer-links">
                    <li><a href="/ticketbj/catalogue.php">Tous les événements</a></li>
                    <li><a href="/ticketbj/catalogue.php?ville=Cotonou">À Cotonou</a></li>
                    <li><a href="/ticketbj/catalogue.php?ville=Ouidah">À Ouidah</a></li>
                    <li><a href="/ticketbj/catalogue.php?categorie=concert">Concerts</a></li>
                    <li><a href="/ticketbj/catalogue.php?categorie=festival">Festivals</a></li>
                </ul>
            </div>
            <div>
                <div class="footer-heading">Mon compte</div>
                <ul class="footer-links">
                    <li><a href="/ticketbj/mon-compte.php">Mes billets</a></li>
                    <li><a href="/ticketbj/auth/login.php">Connexion</a></li>
                    <li><a href="/ticketbj/auth/register.php">Créer un compte</a></li>
                    <li><a href="/ticketbj/cgu.php">Conditions d'utilisation</a></li>
                </ul>
            </div>
            <div>
                <div class="footer-heading">Contact</div>
                <ul class="footer-links">
                    <li><a href="#"><i class="bi bi-telephone me-1"></i>+229 01 44 36 25 10</a></li>
                    <li><a href="#"><i class="bi bi-envelope me-1"></i>passeventsbj@gmail.com</a></li>
                    <li><a href="#"><i class="bi bi-geo-alt me-1"></i>Cotonou, Bénin</a></li>
                </ul>
                <div style="margin-top:14px;display:flex;gap:10px;">
                    <a href="#" style="color:rgba(255,255,255,.5);font-size:1.2rem;"><i class="bi bi-facebook"></i></a>
                    <a href="#" style="color:rgba(255,255,255,.5);font-size:1.2rem;"><i class="bi bi-instagram"></i></a>
                    <a href="#" style="color:rgba(255,255,255,.5);font-size:1.2rem;"><i class="bi bi-twitter-x"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> TicketBJ — Tous droits réservés</span>
            <span>Paiement sécurisé via <strong style="color:var(--accent);">Genius Pay</strong></span>
        </div>
    </div>
</footer>
</body>
</html>
