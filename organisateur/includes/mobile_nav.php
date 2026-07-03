<div class="admin-sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<div class="admin-topbar-mobile">
    <div style="font-size:1.1rem;font-weight:900;color:#fff;">Ticket<span style="color:var(--accent);">BJ</span> <span style="font-size:.6rem;opacity:.6;font-weight:400;">Orga</span></div>
    <button class="hamburger-btn" onclick="toggleSidebar()" aria-label="Menu"><i class="bi bi-list" id="hamburger-icon"></i></button>
</div>
<script>
function toggleSidebar(){const s=document.querySelector('.admin-sidebar'),o=document.getElementById('sidebarOverlay'),i=document.getElementById('hamburger-icon'),open=s.classList.toggle('mobile-open');o.classList.toggle('active',open);i.className=open?'bi bi-x-lg':'bi bi-list';}
function closeSidebar(){const s=document.querySelector('.admin-sidebar'),o=document.getElementById('sidebarOverlay'),i=document.getElementById('hamburger-icon');s.classList.remove('mobile-open');o.classList.remove('active');i.className='bi bi-list';}
</script>
