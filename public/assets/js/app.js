document.addEventListener('DOMContentLoaded', function () {
  var toggleBtn = document.getElementById('sidebarToggle');
  var closeBtn = document.getElementById('sidebarCloseBtn');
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
        background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#16213e',
        color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#e2e8f0'
      }).then(function (result) {
        if (result.isConfirmed) {
          window.location.href = href;
        }
      });
    });
  });
});
