document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar drawer + backdrop
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');

  const closeSidebar = () => {
    sidebar?.classList.remove('open');
    backdrop?.classList.remove('show');
  };

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => {
      const next = !sidebar.classList.contains('open');
      sidebar.classList.toggle('open', next);
      backdrop?.classList.toggle('show', next);
    });
  }
  backdrop?.addEventListener('click', closeSidebar);

  // Home page mobile nav menu
  const homeNavToggle = document.getElementById('homeNavToggle');
  const homeMobileMenu = document.getElementById('homeMobileMenu');
  if (homeNavToggle && homeMobileMenu) {
    homeNavToggle.addEventListener('click', () => {
      homeMobileMenu.classList.toggle('open');
    });
    homeMobileMenu.querySelectorAll('a').forEach((a) => {
      a.addEventListener('click', () => homeMobileMenu.classList.remove('open'));
    });
  }

  // Home Auth Tab Switcher (Login <-> Register)
  const activateAuthTab = (tabName) => {
    const btns = document.querySelectorAll('[data-auth-tab]');
    const panels = {
      login: document.getElementById('panel-login'),
      register: document.getElementById('panel-register'),
    };
    if (!btns.length || !panels.login || !panels.register) return;

    btns.forEach((b) => {
      b.classList.toggle('active', b.getAttribute('data-auth-tab') === tabName);
    });
    Object.entries(panels).forEach(([k, el]) => {
      el.classList.toggle('active', k === tabName);
    });
  };

  document.querySelectorAll('[data-auth-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activateAuthTab(btn.getAttribute('data-auth-tab') || 'login');
    });
  });

  document.querySelectorAll('[data-switch-tab]').forEach((trigger) => {
    trigger.addEventListener('click', (e) => {
      const tab = trigger.getAttribute('data-switch-tab') || 'login';
      activateAuthTab(tab);
      const portal = document.getElementById('auth-portal');
      if (portal) {
        e.preventDefault();
        portal.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  // Password show/hide toggles
  document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-pw');
      const input = targetId ? document.getElementById(targetId) : null;
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Ẩn' : 'Hiện';
    });
  });

  // Confirmation dialogs on forms/buttons with data-confirm
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Bạn chắc chắn muốn thực hiện thao tác này?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Live table client search for tables with data-table-search
  document.querySelectorAll('[data-table-search]').forEach((input) => {
    const targetId = input.getAttribute('data-table-search');
    const table = document.getElementById(targetId);
    if (!table) return;
    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      table.querySelectorAll('tbody tr').forEach((tr) => {
        if (tr.querySelector('.empty')) return;
        const text = tr.textContent.toLowerCase();
        tr.style.display = text.includes(q) ? '' : 'none';
      });
    });
  });

  // Live clock on Attendance Station
  const clockEl = document.getElementById('liveServerClock');
  if (clockEl) {
    let ts = parseInt(clockEl.getAttribute('data-ts') || '0', 10) * 1000;
    const renderClock = () => {
      const d = ts ? new Date(ts) : new Date();
      clockEl.textContent = d.toLocaleTimeString('vi-VN', { hour12: false });
      if (ts) ts += 1000;
    };
    renderClock();
    setInterval(renderClock, 1000);
  }
});
