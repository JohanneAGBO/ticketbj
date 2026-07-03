<!-- Bulle WhatsApp -->
<a href="https://wa.me/22944362510?text=Bonjour%2C%20je%20suis%20organisateur%20sur%20TicketBJ%20et%20j%27aimerais%20vous%20contacter."
   target="_blank" rel="noopener" id="whatsapp-bubble" title="Contactez-nous sur WhatsApp">
    <div id="wa-tooltip">Besoin d'aide ? Écrivez-nous !</div>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
        <circle cx="24" cy="24" r="24" fill="#25D366"/>
        <path fill="#fff" d="M24 10.5C16.6 10.5 10.5 16.6 10.5 24c0 2.4.7 4.7 1.8 6.6L10.5 37.5l7.2-1.8c1.8 1 3.9 1.6 6.3 1.6 7.4 0 13.5-6.1 13.5-13.5S31.4 10.5 24 10.5zm7.8 18.8c-.3.9-1.8 1.7-2.5 1.8-.6.1-1.4.1-2.2-.1-.5-.1-1.2-.4-2-.7-3.5-1.5-5.8-5-6-5.3-.1-.2-1.2-1.6-1.2-3s.8-2.2 1.1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5.3.6.9 2.2 1 2.4.1.2.1.4 0 .6-.1.2-.2.4-.4.6-.2.2-.4.5-.5.6-.2.2-.3.4-.1.7.2.3 1 1.5 2.2 2.4 1.5 1.1 2.7 1.4 3.1 1.6.4.1.6.1.8-.1.2-.2.9-1 1.1-1.4.2-.4.5-.3.8-.2.3.1 2 .9 2.3 1.1.3.2.6.3.7.4.1.3.1 1.1-.2 2z"/>
    </svg>
</a>

<style>
#whatsapp-bubble {
    position: fixed;
    bottom: 28px;
    right: 24px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 20px rgba(37,211,102,.5);
    z-index: 9999;
    transition: transform .2s, box-shadow .2s;
    text-decoration: none;
    animation: wa-pulse 2.5s infinite;
}
#whatsapp-bubble:hover {
    transform: scale(1.12);
    box-shadow: 0 6px 28px rgba(37,211,102,.7);
}
#whatsapp-bubble svg { width: 60px; height: 60px; }

#wa-tooltip {
    position: absolute;
    right: 70px;
    bottom: 12px;
    background: #fff;
    color: #1a1a2e;
    font-size: .78rem;
    font-weight: 700;
    padding: 7px 12px;
    border-radius: 20px;
    white-space: nowrap;
    box-shadow: 0 2px 12px rgba(0,0,0,.15);
    opacity: 0;
    pointer-events: none;
    transition: opacity .2s;
}
#wa-tooltip::after {
    content: '';
    position: absolute;
    right: -6px;
    top: 50%;
    transform: translateY(-50%);
    border: 6px solid transparent;
    border-left-color: #fff;
    border-right: none;
}
#whatsapp-bubble:hover #wa-tooltip { opacity: 1; }

@keyframes wa-pulse {
    0%, 100% { box-shadow: 0 4px 20px rgba(37,211,102,.5); }
    50%       { box-shadow: 0 4px 32px rgba(37,211,102,.85); }
}
</style>

<script>
(function(){
    document.addEventListener('contextmenu', function(e){ e.preventDefault(); });
    document.addEventListener('keydown', function(e){
        if (e.key === 'F12') { e.preventDefault(); return false; }
        if (e.ctrlKey && e.shiftKey && ['I','J','C'].includes(e.key.toUpperCase())) { e.preventDefault(); return false; }
        if (e.ctrlKey && ['U','S','A'].includes(e.key.toUpperCase())) { e.preventDefault(); return false; }
    });
    document.addEventListener('selectstart', function(e){ e.preventDefault(); });
    document.addEventListener('dragstart', function(e){ e.preventDefault(); });
})();
</script>
