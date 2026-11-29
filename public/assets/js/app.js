document.addEventListener('DOMContentLoaded', function () {
  var toggleBtn = document.getElementById('sidebarToggle');
  var closeBtn = document.getElementById('sidebarCloseBtn');
  var pinToggleBtn = document.getElementById('sidebarPinToggle');
  var pinIcon = document.getElementById('sidebarPinIcon');
  var sidebar = document.getElementById('appSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');

  function openSidebar() {
    if (sidebar) sidebar.classList.add('show');
    if (backdrop) backdrop.classList.add('show');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('show');
    if (backdrop) backdrop.classList.remove('show');
    document.body.style.overflow = '';
  }

  if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
  if (backdrop) backdrop.addEventListener('click', closeSidebar);

  if (sidebar) {
    sidebar.querySelectorAll('.nav-link').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth < 992) closeSidebar();
      });
    });
  }

  // Desktop Sidebar Collapse / Pin
  function applySidebarState(collapsed) {
    if (collapsed) {
      document.documentElement.setAttribute('data-sidebar', 'collapsed');
      if (pinIcon) pinIcon.className = 'bi bi-layout-sidebar';
    } else {
      document.documentElement.removeAttribute('data-sidebar');
      if (pinIcon) pinIcon.className = 'bi bi-layout-sidebar-inset';
    }
  }

  var isCollapsed = localStorage.getItem('sidebar_collapsed') === '1';
  applySidebarState(isCollapsed);

  if (pinToggleBtn) {
    pinToggleBtn.addEventListener('click', function () {
      var current = localStorage.getItem('sidebar_collapsed') === '1';
      var next = !current;
      localStorage.setItem('sidebar_collapsed', next ? '1' : '0');
      applySidebarState(next);
    });
  }

  // Theme Toggle (Dark / Light)
  var themeBtn = document.getElementById('themeToggle');
  var themeIcon = document.getElementById('themeIcon');

  function applyTheme(theme) {
    if (theme === 'light') {
      document.documentElement.setAttribute('data-theme', 'light');
      if (themeIcon) { themeIcon.className = 'bi bi-sun-fill'; }
    } else {
      document.documentElement.removeAttribute('data-theme');
      if (themeIcon) { themeIcon.className = 'bi bi-moon-stars-fill'; }
    }
  }

  var saved = localStorage.getItem('theme') || 'dark';
  applyTheme(saved);

  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var current = localStorage.getItem('theme') || 'dark';
      var next = current === 'dark' ? 'light' : 'dark';
      localStorage.setItem('theme', next);
      applyTheme(next);
    });
  }

  // Password Toggle Buttons
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = this.getAttribute('data-toggle-password');
      var input = document.getElementById(targetId);
      if (!input) return;
      var icon = this.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.className = 'bi bi-eye-slash';
      } else {
        input.type = 'password';
        if (icon) icon.className = 'bi bi-eye';
      }
    });
  });

  // Delete Confirmation Modal
  document.querySelectorAll('.btn-confirm-delete').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var href = this.getAttribute('href');
      var item = this.dataset.item || 'item ini';

      Swal.fire({
        title: 'Hapus data?',
        text: 'Apakah Anda yakin ingin menghapus ' + item + '? Tindakan ini tidak dapat dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#0b1120',
        color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#f1f5f9'
      }).then(function (result) {
        if (result.isConfirmed) {
          window.location.href = href;
        }
      });
    });
  });
});
