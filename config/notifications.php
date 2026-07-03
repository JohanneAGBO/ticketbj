<?php
require_once __DIR__ . '/mail.php';

// Créer une notification admin + envoyer un email
function creerNotif(PDO $pdo, string $type, string $titre, string $message = '', string $lien = ''): void
{
    // Sauvegarder en base
    $pdo->prepare("INSERT INTO notifications (type, titre, message, lien) VALUES (?,?,?,?)")
        ->execute([$type, $titre, $message, $lien]);

    // Récupérer l'email de l'admin
    $admin = $pdo->query("SELECT email, prenom, nom FROM utilisateurs WHERE role='admin' LIMIT 1")->fetch();
    if (!$admin) return;

    // Construire l'URL complète du lien
    $lien_complet = $lien ? 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $lien : '';

    sendNotifAdminEmail($admin['email'], $admin['prenom'] . ' ' . $admin['nom'], $titre, $message, $type, $lien_complet);
}

// Compte des notifications non lues
function countNotifsNonLues(PDO $pdo): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn();
}

// Email de notification à l'admin
function sendNotifAdminEmail(string $to, string $admin_nom, string $titre, string $message, string $type, string $lien = ''): bool
{
    $icones = [
        'nouvel_evenement'  => '📅',
        'nouvelle_commande' => '🛒',
        'info'              => 'ℹ️',
    ];
    $icone = $icones[$type] ?? '🔔';

    $couleurs = [
        'nouvel_evenement'  => ['#2563eb', '#eff6ff'],
        'nouvelle_commande' => ['#059669', '#f0fdf4'],
        'info'              => ['#64748b', '#f8fafc'],
    ];
    [$couleur, $bg_icone] = $couleurs[$type] ?? ['#f97316', '#fff4ed'];

    $btn_html = $lien
        ? '<a href="' . htmlspecialchars($lien) . '"
               style="display:inline-block;background:#f97316;color:#fff;text-decoration:none;
                      padding:12px 28px;border-radius:99px;font-weight:700;font-size:14px;margin-top:20px;">
               Voir et traiter →
           </a>'
        : '';

    $body = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
    <body style="margin:0;padding:0;background:#f1f5f9;font-family:Inter,Arial,sans-serif;">
    <div style="max-width:520px;margin:32px auto;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.1);">

        <!-- Header -->
        <div style="background:linear-gradient(135deg,#0d2137,#1a3f63);padding:24px 32px;text-align:center;">
            <div style="font-size:24px;font-weight:900;color:#fff;letter-spacing:-.5px;">
                Ticket<span style="color:#f97316;">BJ</span>
            </div>
            <div style="color:rgba(255,255,255,.55);font-size:12px;margin-top:3px;">Espace Administration</div>
        </div>

        <!-- Corps -->
        <div style="padding:30px 32px;">

            <div style="display:flex;align-items:center;gap:14px;background:' . $bg_icone . ';border-radius:12px;padding:16px 18px;margin-bottom:22px;">
                <div style="font-size:28px;line-height:1;">' . $icone . '</div>
                <div>
                    <div style="font-weight:800;font-size:15px;color:#0d2137;">' . htmlspecialchars($titre) . '</div>
                    ' . ($message ? '<div style="font-size:13px;color:#64748b;margin-top:3px;">' . htmlspecialchars($message) . '</div>' : '') . '
                </div>
            </div>

            <p style="color:#374151;font-size:14px;margin:0 0 6px;">Bonjour <strong>' . htmlspecialchars($admin_nom) . '</strong>,</p>
            <p style="color:#6b7280;font-size:14px;margin:0 0 4px;">
                Une nouvelle action requiert votre attention sur la plateforme <strong style="color:#0d2137;">TicketBJ</strong>.
            </p>

            ' . $btn_html . '

            <div style="margin-top:28px;padding-top:18px;border-top:1px solid #e2e8f0;font-size:12px;color:#9ca3af;">
                Vous recevez cet email car vous êtes administrateur de TicketBJ.<br>
                Connectez-vous sur <a href="http://passeventsbj.xo.je/admin/dashboard.php" style="color:#f97316;">votre espace admin</a>.
            </div>
        </div>

        <!-- Footer -->
        <div style="background:#f8faff;padding:14px 32px;text-align:center;border-top:1px solid #e2e8f0;">
            <div style="font-size:11px;color:#9ca3af;">© ' . date('Y') . ' TicketBJ · Cotonou, Bénin</div>
        </div>
    </div>
    </body></html>';

    return sendMail($to, $titre, $body);
}
