<?php
/**
 * includes/layout_end.php
 * Closes nxl-wrapper + injects Bootstrap 5, Feather Icons, Sidebar JS
 * Include just before </body> on every protected page
 */
?>
</div><!-- /.nxl-content -->
</div><!-- /.nxl-wrapper -->

<!-- Bootstrap 5 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>

<!-- Feather Icons -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.29.1/feather.min.js"></script>

<script>
(function () {
  'use strict';

  /* ── Feather icons ── */
  if (window.feather) feather.replace({ width: 16, height: 16 });

  const sidebar   = document.getElementById('nxlNavigation');
  const header    = document.getElementById('nxlHeader');
  const wrapper   = document.getElementById('nxlWrapper');
  const overlay   = document.getElementById('mobileOverlay');
  const miniBtn   = document.getElementById('menuMiniBtn');
  const mobileBtn = document.getElementById('mobileToggle');
  const body      = document.body;

  /* ── Mobile sidebar ── */
  function openMobile()  { sidebar.classList.add('mobile-open');    overlay.classList.add('active');    body.style.overflow = 'hidden'; }
  function closeMobile() { sidebar.classList.remove('mobile-open'); overlay.classList.remove('active'); body.style.overflow = '';       }

  if (mobileBtn)  mobileBtn.addEventListener('click', function() { sidebar.classList.contains('mobile-open') ? closeMobile() : openMobile(); });
  if (overlay)    overlay.addEventListener('click', closeMobile);

  /* ── Desktop mini/expand ── */
  function applyMini(mini) {
    if (mini) {
      body.classList.add('sidebar-mini');
      localStorage.setItem('sidebarMini', '1');
      if (miniBtn) miniBtn.innerHTML = feather.icons['arrow-right'] ? feather.icons['arrow-right'].toSvg({width:16,height:16}) : '→';
    } else {
      body.classList.remove('sidebar-mini');
      localStorage.setItem('sidebarMini', '0');
      if (miniBtn) miniBtn.innerHTML = feather.icons['menu'] ? feather.icons['menu'].toSvg({width:16,height:16}) : '☰';
    }
  }

  if (miniBtn) {
    if (localStorage.getItem('sidebarMini') === '1') applyMini(true);
    miniBtn.addEventListener('click', function() {
      applyMini(!body.classList.contains('sidebar-mini'));
    });
  }

  /* ── Submenu collapse (click to toggle) ── */
  document.querySelectorAll('[data-submenu-toggle="true"]').forEach(function(link) {
    link.addEventListener('click', function(e) {
      e.preventDefault();
      var parentLi   = this.closest('.nxl-hasmenu');
      var submenu    = parentLi ? parentLi.querySelector(':scope > .nxl-submenu') : null;
      var arrow      = this.querySelector('.nxl-arrow');
      if (!submenu) return;

      var isOpen = parentLi.classList.contains('pc-trigger');

      /* Close siblings at same level */
      var siblings = parentLi.parentElement ? parentLi.parentElement.querySelectorAll(':scope > .nxl-hasmenu.pc-trigger') : [];
      siblings.forEach(function(sib) {
        if (sib !== parentLi) {
          sib.classList.remove('pc-trigger');
          var subm = sib.querySelector(':scope > .nxl-submenu');
          if (subm) {
            subm.style.maxHeight = subm.scrollHeight + 'px';
            requestAnimationFrame(function() { subm.style.maxHeight = '0'; subm.style.overflow = 'hidden'; });
            setTimeout(function() { subm.style.display = 'none'; subm.style.maxHeight = ''; subm.style.overflow = ''; }, 250);
          }
        }
      });

      if (isOpen) {
        parentLi.classList.remove('pc-trigger');
        submenu.style.maxHeight = submenu.scrollHeight + 'px';
        submenu.style.overflow  = 'hidden';
        requestAnimationFrame(function() { submenu.style.maxHeight = '0'; });
        setTimeout(function() { submenu.style.display = 'none'; submenu.style.maxHeight = ''; submenu.style.overflow = ''; }, 250);
      } else {
        parentLi.classList.add('pc-trigger');
        submenu.style.display   = 'block';
        submenu.style.maxHeight = '0';
        submenu.style.overflow  = 'hidden';
        requestAnimationFrame(function() { submenu.style.maxHeight = submenu.scrollHeight + 'px'; });
        setTimeout(function() { submenu.style.maxHeight = ''; submenu.style.overflow = ''; }, 260);
      }
    });
  });

  /* ── Smooth submenu CSS ── */
  document.querySelectorAll('.nxl-submenu').forEach(function(sub) {
    sub.style.transition = 'max-height 0.25s ease';
  });

  /* ── Active sidebar auto-scroll into view ── */
  var activeLink = document.querySelector('.nxl-link.active');
  if (activeLink) {
    var navContent = document.querySelector('.navbar-content');
    if (navContent) {
      var offset = activeLink.getBoundingClientRect().top - navContent.getBoundingClientRect().top;
      navContent.scrollTop += offset - 80;
    }
  }

  /* ── Delete confirm ── */
  document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(e) {
      if (!confirm(this.dataset.confirm || 'Una uhakika?')) e.preventDefault();
    });
  });

})();
</script>
<?php if (isset($extraJs)): echo $extraJs; endif; ?>
</body>
</html>
