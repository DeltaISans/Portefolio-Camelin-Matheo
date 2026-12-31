(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    const body = document.body;
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const openBtn = document.getElementById('open-sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    const isMobile = function () {
      return window.innerWidth <= 992;
    };

    // Création automatique de l'overlay mobile si absent
    let backdrop = overlay;
    if (!backdrop && sidebar) {
      backdrop = document.createElement('div');
      backdrop.className = 'sidebar-overlay';
      document.body.appendChild(backdrop);
    }

    function openMobileSidebar() {
      if (!sidebar) return;
      sidebar.classList.add('sidebar-open-mobile');
      if (backdrop) backdrop.classList.add('active');
      if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
    }

    function closeMobileSidebar() {
      if (!sidebar) return;
      sidebar.classList.remove('sidebar-open-mobile');
      if (backdrop) backdrop.classList.remove('active');
      if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
    }

    function syncButtonVisibility() {
      if (!openBtn || !sidebar) return;
      if (isMobile()) {
        openBtn.style.display = 'inline-flex';
      } else {
        openBtn.style.display = sidebar.classList.contains('sidebar-closed') ? 'inline-flex' : 'none';
      }
    }

    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', function () {
        if (isMobile()) {
          closeMobileSidebar();
        } else {
          sidebar.classList.toggle('sidebar-closed');
          body.classList.toggle('sidebar-is-closed', sidebar.classList.contains('sidebar-closed'));
          syncButtonVisibility();
        }
      });
    }

    if (openBtn && sidebar) {
      openBtn.addEventListener('click', function () {
        if (isMobile()) {
          if (sidebar.classList.contains('sidebar-open-mobile')) {
            closeMobileSidebar();
          } else {
            openMobileSidebar();
          }
        } else {
          sidebar.classList.remove('sidebar-closed');
          body.classList.remove('sidebar-is-closed');
          syncButtonVisibility();
        }
      });
    }

    if (backdrop) {
      backdrop.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isMobile()) {
        closeMobileSidebar();
      }
    });

    window.addEventListener('resize', function () {
      if (!isMobile()) {
        closeMobileSidebar();
      }
      syncButtonVisibility();
    });

    // Sous-menus (Veille)
    document.querySelectorAll('.has-submenu').forEach(function (trigger) {
      trigger.addEventListener('click', function (e) {
        e.preventDefault();
        const item = this.parentElement;
        if (item) {
          item.classList.toggle('open');
        }
      });
    });

    // Calcul automatique de l'âge si #ageDisplay est présent
    const ageEl = document.getElementById('ageDisplay');
    if (ageEl) {
      const birthDate = new Date(2005, 1, 21);
      const today = new Date();
      let age = today.getFullYear() - birthDate.getFullYear();
      const monthDiff = today.getMonth() - birthDate.getMonth();
      if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
      }
      ageEl.textContent = String(age);
    }

    syncButtonVisibility();
  });
})();
