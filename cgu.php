<?php
$page_title = 'Conditions Générales d\'Utilisation — TicketBJ';
require_once __DIR__ . '/config/connexion.php';
require_once __DIR__ . '/includes/header.php';
?>

<main style="max-width:860px;margin:0 auto;padding:40px 20px 60px;">

    <div style="margin-bottom:32px;">
        <h1 style="font-size:1.8rem;font-weight:900;color:var(--primary);margin-bottom:6px;">
            <i class="bi bi-file-earmark-text me-2" style="color:var(--accent);"></i>Conditions Générales d'Utilisation
        </h1>
        <p style="color:var(--text-muted);font-size:.9rem;">
            Dernière mise à jour : <?= date('d/m/Y') ?> &nbsp;&middot;&nbsp; Version 1.0
        </p>
        <div style="height:3px;width:60px;background:var(--accent);border-radius:2px;margin-top:12px;"></div>
    </div>

    <!-- Sommaire -->
    <div style="background:#f8f9ff;border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px 24px;margin-bottom:36px;">
        <div style="font-weight:800;font-size:.9rem;margin-bottom:14px;color:var(--primary);">Sommaire</div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php for ($n = 1; $n <= 15; $n++): ?>
            <a href="#art<?= $n ?>" style="font-size:.8rem;color:var(--accent);text-decoration:none;background:#fff;border:1px solid var(--border);border-radius:20px;padding:4px 12px;white-space:nowrap;">Art. <?= $n ?></a>
            <?php endfor; ?>
        </div>
    </div>

    <?php
    function art(int $n, string $icone, string $titre, string $contenu, bool $last = false): void {
        echo '<div id="art' . $n . '" style="margin-bottom:32px;scroll-margin-top:90px;">';
        echo '<div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">';
        echo '<div style="width:36px;height:36px;background:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">';
        echo '<i class="bi ' . $icone . '" style="color:#fff;font-size:.95rem;"></i></div>';
        echo '<h2 style="font-size:1.05rem;font-weight:800;color:var(--primary);margin:0;">' . $titre . '</h2>';
        echo '</div>';
        echo '<div style="padding-left:48px;color:var(--text-secondary);font-size:.92rem;line-height:1.75;">' . $contenu . '</div>';
        if (!$last) echo '<hr style="margin-top:28px;border-color:var(--border);">';
        echo '</div>';
    }
    ?>

    <?php art(1, 'bi-info-circle', 'Article 1 — Présentation et éditeur du site', <<<HTML
        <p>Le site <strong>TicketBJ</strong> est une plateforme de billetterie en ligne dédiée aux événements
        culturels, festifs et sportifs organisés sur le territoire de la République du Bénin.
        TicketBJ est un projet de startup en cours de développement, basé à Cotonou.</p>
        <p><strong>Éditeur :</strong> TicketBJ, projet entrepreneurial individuel basé à Cotonou, Bénin.</p>
        <p><strong>Contact :</strong> contact@ticketbj.bj &nbsp;|&nbsp; +229 44 36 25 10</p>
        <p><em>Note : TicketBJ est actuellement en phase de démarrage. La structure juridique définitive
        (SARL, SAS ou autre) sera précisée dans une version ultérieure des présentes CGU dès immatriculation
        de l'entité au RCCM du Bénin.</em></p>
    HTML); ?>

    <?php art(2, 'bi-check-circle', 'Article 2 — Acceptation des CGU', <<<HTML
        <p>L'accès et l'utilisation du site TicketBJ impliquent l'acceptation pleine et entière des présentes
        Conditions Générales d'Utilisation (CGU), conformément aux dispositions de la
        <strong>Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique en République du Bénin</strong>.</p>
        <p>Toute personne qui s'inscrit ou effectue un achat déclare avoir lu, compris et accepté les présentes
        CGU sans réserve. Le refus des CGU entraîne l'impossibilité d'utiliser les services proposés.</p>
        <p>TicketBJ se réserve le droit de modifier les présentes CGU à tout moment. L'utilisateur sera informé
        de toute modification significative lors de sa prochaine connexion.</p>
    HTML); ?>

    <?php art(3, 'bi-globe', 'Article 3 — Accès au site', <<<HTML
        <p>Le site TicketBJ est accessible gratuitement à tout utilisateur disposant d'un accès à Internet.
        Les frais liés à la connexion sont à la charge exclusive de l'utilisateur.</p>
        <p>TicketBJ met tout en oeuvre pour assurer la disponibilité du service 24h/24 et 7j/7, mais ne peut
        garantir une disponibilité continue en cas de maintenance, de pannes techniques ou de force majeure.</p>
        <p>L'accès à certaines fonctionnalités (achat de billets, espace personnel, espace organisateur)
        est conditionné à la création d'un compte.</p>
    HTML); ?>

    <?php art(4, 'bi-person-plus', 'Article 4 — Création de compte et responsabilités', <<<HTML
        <p>Pour accéder aux services de TicketBJ, l'utilisateur doit créer un compte en fournissant des
        informations exactes, complètes et à jour : nom, prénom, adresse e-mail et mot de passe.</p>
        <p><strong>L'utilisateur s'engage à :</strong></p>
        <ul>
            <li>Ne créer qu'un seul compte par personne physique ;</li>
            <li>Maintenir la confidentialité de ses identifiants de connexion ;</li>
            <li>Notifier immédiatement TicketBJ de tout accès non autorisé à son compte ;</li>
            <li>Ne pas céder, transférer ou partager son compte à un tiers ;</li>
            <li>Fournir des informations sincères et ne pas usurper l'identité d'autrui.</li>
        </ul>
        <p>TicketBJ se réserve le droit de suspendre ou supprimer tout compte faisant l'objet d'une
        utilisation frauduleuse ou contraire aux lois en vigueur au Bénin.</p>
    HTML); ?>

    <?php art(5, 'bi-person-gear', 'Article 5 — Rôle et obligations des organisateurs', <<<HTML
        <p>Toute personne physique ou morale souhaitant proposer des événements sur TicketBJ doit soumettre
        une demande d'accréditation en tant qu'<strong>organisateur</strong>, soumise à validation par
        l'administrateur de TicketBJ.</p>
        <p><strong>L'organisateur s'engage à :</strong></p>
        <ul>
            <li>Fournir des informations exactes sur ses événements (date, lieu, capacité, tarifs) ;</li>
            <li>Respecter la législation béninoise applicable aux rassemblements publics ;</li>
            <li>Obtenir toutes les autorisations administratives nécessaires avant publication ;</li>
            <li>Honorer les billets vendus via la plateforme ;</li>
            <li>Informer TicketBJ et les acheteurs en cas d'annulation ou de modification d'un événement.</li>
        </ul>
        <p>TicketBJ agit en qualité d'intermédiaire technique. La responsabilité de l'exécution de
        l'événement incombe exclusivement à l'organisateur.</p>
    HTML); ?>

    <?php art(6, 'bi-ticket-perforated', 'Article 6 — Achat de billets', <<<HTML
        <p>L'achat de billets sur TicketBJ constitue un contrat électronique entre l'acheteur et l'organisateur
        de l'événement, conformément aux articles du <strong>Code du Numérique du Bénin</strong> relatifs
        aux contrats électroniques.</p>
        <p><strong>Processus d'achat :</strong></p>
        <ol>
            <li>Sélection de l'événement et du type de billet ;</li>
            <li>Vérification du récapitulatif de commande (quantité, prix total) ;</li>
            <li>Validation et paiement sécurisé via GeniusPay ;</li>
            <li>Réception des billets électroniques par e-mail avec code QR unique.</li>
        </ol>
        <p>La vente est ferme et définitive dès la confirmation du paiement. L'acheteur reçoit un
        accusé de réception par e-mail conformément aux obligations du commerce électronique.</p>
        <p>Chaque billet est nominatif, personnel et non cessible sauf accord préalable de l'organisateur.
        Tout billet falsifié ou revendu en dehors de la plateforme sera considéré comme invalide.</p>
    HTML); ?>

    <?php art(7, 'bi-cash-stack', 'Article 7 — Prix et paiement', <<<HTML
        <p>Les prix des billets sont affichés en <strong>Francs CFA (XOF)</strong>, toutes taxes comprises,
        et sont fixés par les organisateurs. TicketBJ peut percevoir des frais de service sur chaque
        transaction, affichés avant la validation de la commande.</p>
        <p>Le paiement est effectué de manière sécurisée via <strong>GeniusPay</strong>, solution de paiement
        en ligne agréée, qui accepte les cartes bancaires et les paiements mobiles (Mobile Money).
        TicketBJ ne stocke aucune donnée bancaire sur ses serveurs.</p>
        <p>En cas d'échec du paiement, aucun billet n'est réservé ni émis.</p>
        <p>TicketBJ émet une confirmation de paiement électronique valant facture, conformément à
        l'article 150 du Code du Numérique du Bénin.</p>
    HTML); ?>

    <?php art(8, 'bi-qr-code', 'Article 8 — Billets électroniques et contrôle d\'accès', <<<HTML
        <p>A la suite d'un paiement confirmé, l'acheteur reçoit ses <strong>billets électroniques</strong>
        par e-mail. Chaque billet comporte un <strong>code QR unique</strong> qui sera scanné à l'entrée
        de l'événement par l'organisateur.</p>
        <p>Le billet électronique a la même valeur juridique qu'un billet papier, conformément au principe
        d'équivalence fonctionnelle prévu par le Code du Numérique du Bénin.</p>
        <p><strong>L'acheteur s'engage à :</strong></p>
        <ul>
            <li>Présenter son billet (numérique ou imprimé) à l'entrée de l'événement ;</li>
            <li>Ne pas dupliquer ou partager le code QR avec des tiers ;</li>
            <li>Vérifier les informations du billet (date, lieu, type) dès réception.</li>
        </ul>
        <p>En cas de perte du billet, l'acheteur peut le retrouver dans son espace personnel
        "Mes billets" ou contacter le support TicketBJ. Un billet déjà scanné ne peut être
        présenté une seconde fois.</p>
    HTML); ?>

    <?php art(9, 'bi-arrow-counterclockwise', 'Article 9 — Annulation et remboursement', <<<HTML
        <p><strong>Annulation par l'organisateur :</strong><br>
        En cas d'annulation d'un événement, TicketBJ informe les acheteurs par e-mail dans les
        plus brefs délais. Les acheteurs bénéficient d'un remboursement intégral dans un délai de
        <strong>7 jours ouvrables</strong> via le même moyen de paiement utilisé à l'achat.</p>
        <p><strong>Annulation par l'acheteur :</strong><br>
        Conformément à la nature des billets d'événements culturels, dont la date d'exécution
        est fixée, <strong>aucun droit de rétractation</strong> n'est applicable après confirmation
        du paiement, conformément aux dispositions du Code du Numérique du Bénin.</p>
        <p><strong>Report d'événement :</strong><br>
        En cas de report, les billets restent valables pour la nouvelle date. L'acheteur dispose
        de 48 heures après l'annonce du report pour demander un remboursement.</p>
        <p>Toute demande de remboursement doit être adressée à <strong>contact@ticketbj.bj</strong>
        en précisant le numéro de commande.</p>
    HTML); ?>

    <?php art(10, 'bi-shield-lock', 'Article 10 — Propriété intellectuelle', <<<HTML
        <p>L'ensemble des éléments du site TicketBJ — logo, textes, graphismes, interface, code source,
        base de données — sont la propriété exclusive de TicketBJ et sont protégés par les lois
        béninoises et internationales relatives à la propriété intellectuelle.</p>
        <p>Toute reproduction, représentation, modification ou publication de tout ou partie du site,
        par quelque procédé que ce soit, est interdite sans autorisation préalable écrite de TicketBJ.</p>
        <p>Les contenus publiés par les organisateurs (descriptions, affiches, images) restent la
        propriété de leurs auteurs respectifs. En les publiant sur TicketBJ, l'organisateur accorde
        à TicketBJ une licence non exclusive d'utilisation à des fins de promotion du site.</p>
    HTML); ?>

    <?php art(11, 'bi-lock', 'Article 11 — Protection des données personnelles', <<<HTML
        <p>TicketBJ collecte et traite des données personnelles (nom, prénom, e-mail, historique
        d'achats) dans le cadre de la fourniture de ses services, conformément à la
        <strong>Loi n° 2017-20 portant Code du Numérique du Bénin</strong> et aux règles de
        l'<strong>Autorité de Protection des Données Personnelles (APDP)</strong> du Bénin.</p>
        <p><strong>Finalités du traitement :</strong></p>
        <ul>
            <li>Gestion des comptes utilisateurs et organisateurs ;</li>
            <li>Traitement des commandes et envoi des billets ;</li>
            <li>Communication relative aux événements et commandes ;</li>
            <li>Amélioration du service et sécurité de la plateforme.</li>
        </ul>
        <p><strong>Droits de l'utilisateur :</strong> Vous disposez d'un droit d'accès, de
        rectification, d'opposition et de suppression de vos données personnelles. Pour exercer
        ces droits, contactez-nous à <strong>contact@ticketbj.bj</strong>.</p>
        <p>Les données sont conservées pendant une durée maximale de <strong>3 ans</strong>
        après la dernière interaction, puis supprimées ou anonymisées.</p>
    HTML); ?>

    <?php art(12, 'bi-exclamation-triangle', 'Article 12 — Limitation de responsabilité', <<<HTML
        <p>TicketBJ agit en qualité de <strong>prestataire technique intermédiaire</strong> et
        ne peut être tenu responsable :</p>
        <ul>
            <li>Du déroulement, de l'annulation ou de la modification des événements par les organisateurs ;</li>
            <li>De la qualité des événements proposés ;</li>
            <li>Des actes frauduleux commis par des tiers utilisant la plateforme ;</li>
            <li>Des dommages résultant d'une interruption du service due à un cas de force majeure.</li>
        </ul>
        <p>TicketBJ met en oeuvre les mesures de sécurité techniques appropriées pour protéger
        la plateforme. La responsabilité de TicketBJ, si elle était retenue, serait limitée au
        montant des sommes effectivement perçues dans le cadre de la transaction concernée.</p>
    HTML); ?>

    <?php art(13, 'bi-slash-circle', 'Article 13 — Comportements interdits', <<<HTML
        <p>Il est strictement interdit sur TicketBJ de :</p>
        <ul>
            <li>Utiliser le site à des fins frauduleuses ou illicites ;</li>
            <li>Tenter de pirater, contourner ou compromettre la sécurité du site ;</li>
            <li>Publier des événements fictifs dans le but de tromper des acheteurs ;</li>
            <li>Revendre des billets à un prix supérieur au prix facial (scalping) ;</li>
            <li>Créer plusieurs comptes pour contourner des restrictions ;</li>
            <li>Utiliser des robots ou scripts automatisés sans autorisation de TicketBJ.</li>
        </ul>
        <p>Tout manquement à ces règles entraîne la suspension immédiate du compte et peut
        faire l'objet de poursuites judiciaires conformément à la loi béninoise.</p>
    HTML); ?>

    <?php art(14, 'bi-balance', 'Article 14 — Loi applicable et juridiction', <<<HTML
        <p>Les présentes CGU sont régies et interprétées conformément au droit béninois, notamment :</p>
        <ul>
            <li>La <strong>Loi n° 2017-20 du 20 avril 2018 portant Code du Numérique</strong>
            en République du Bénin ;</li>
            <li>Le <strong>Code civil béninois</strong> pour les dispositions relatives aux contrats ;</li>
            <li>Les <strong>Actes uniformes OHADA</strong> applicables aux relations commerciales.</li>
        </ul>
        <p>En cas de litige, les parties s'engagent à rechercher une solution amiable dans un
        délai de 30 jours. A défaut d'accord amiable, le litige sera soumis à la compétence
        exclusive des <strong>tribunaux de Cotonou (Bénin)</strong>.</p>
    HTML); ?>

    <?php art(15, 'bi-envelope', 'Article 15 — Contact', <<<HTML
        <p>Pour toute question relative aux présentes CGU, à vos données personnelles ou à
        votre commande, contactez-nous :</p>
        <ul>
            <li><strong>E-mail :</strong> contact@ticketbj.bj</li>
            <li><strong>WhatsApp :</strong> +229 44 36 25 10</li>
            <li><strong>Adresse :</strong> Cotonou, Bénin</li>
        </ul>
        <p>Nous nous engageons à répondre à toute demande dans un délai de
        <strong>48 heures ouvrables</strong>.</p>
    HTML, true); ?>

    <!-- Pied de page CGU -->
    <div style="background:var(--primary);color:#fff;border-radius:var(--radius-lg);padding:24px;text-align:center;margin-top:20px;">
        <div style="font-weight:800;margin-bottom:6px;">En utilisant TicketBJ, vous acceptez ces CGU</div>
        <div style="font-size:.85rem;opacity:.8;">
            Dernière mise à jour : <?= date('d F Y') ?> &nbsp;&middot;&nbsp; Version 1.0
        </div>
        <div style="margin-top:16px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="/ticketbj/index.php" class="btn-accent-shop" style="font-size:.85rem;">Retour à l'accueil</a>
            <a href="/ticketbj/auth/register.php" style="background:rgba(255,255,255,.15);color:#fff;text-decoration:none;padding:9px 20px;border-radius:20px;font-size:.85rem;font-weight:700;">Créer un compte</a>
        </div>
    </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
