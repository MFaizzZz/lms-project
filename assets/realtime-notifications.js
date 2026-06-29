(function () {
  const endpoint = window.SIPANDA_NOTIFICATION_ENDPOINT || new URL('../api/notification_api.php', document.currentScript.src).href;
  const seenPrefix = 'sipanda-notification-seen:';
  const dismissedPrefix = 'sipanda-notification-dismissed:';
  const pollMs = 30000;
  const maxToasts = 4;

  function injectStyles() {
    if (document.getElementById('sipanda-notification-styles')) return;
    const style = document.createElement('style');
    style.id = 'sipanda-notification-styles';
    style.textContent = `
      .sipanda-toast-wrap {
        position: fixed;
        top: 76px;
        right: 18px;
        width: min(360px, calc(100vw - 28px));
        display: flex;
        flex-direction: column;
        gap: 10px;
        z-index: 3000;
        pointer-events: none;
      }
      .sipanda-toast {
        pointer-events: auto;
        background: #fff;
        border: 1px solid #e8edf3;
        border-left: 5px solid #7c3aed;
        border-radius: 12px;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .16);
        padding: 14px 14px 12px;
        color: #0f172a;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        animation: sipandaToastIn .22s ease;
      }
      .sipanda-toast.is-warning { border-left-color: #f59e0b; }
      .sipanda-toast.is-danger { border-left-color: #ef4444; }
      .sipanda-toast.is-success { border-left-color: #10b981; }
      .sipanda-toast.is-info { border-left-color: #3b82f6; }
      .sipanda-toast-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 4px;
      }
      .sipanda-toast-title {
        font-size: .88rem;
        line-height: 1.3;
        font-weight: 800;
      }
      .sipanda-toast-message {
        font-size: .8rem;
        line-height: 1.45;
        color: #475569;
      }
      .sipanda-toast-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
      }
      .sipanda-toast-link {
        display: inline-flex;
        align-items: center;
        min-height: 32px;
        padding: 6px 11px;
        border-radius: 8px;
        background: #f3f0fc;
        color: #6d28d9;
        text-decoration: none;
        font-size: .76rem;
        font-weight: 800;
      }
      .sipanda-toast-close {
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        cursor: pointer;
        font-size: 18px;
        line-height: 1;
        flex-shrink: 0;
      }
      .sipanda-toast-close:hover { background: #e2e8f0; color: #0f172a; }
      @keyframes sipandaToastIn {
        from { opacity: 0; transform: translateY(-8px) scale(.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
      }
      @media (max-width: 640px) {
        .sipanda-toast-wrap {
          top: 66px;
          right: 12px;
          left: 12px;
          width: auto;
        }
      }
    `;
    document.head.appendChild(style);
  }

  function getWrap() {
    let wrap = document.getElementById('sipanda-toast-wrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'sipanda-toast-wrap';
      wrap.className = 'sipanda-toast-wrap';
      document.body.appendChild(wrap);
    }
    return wrap;
  }

  function storageKey(prefix, id) {
    return prefix + id;
  }

  function hasDismissed(id) {
    return localStorage.getItem(storageKey(dismissedPrefix, id)) === '1';
  }

  function markSeen(id) {
    localStorage.setItem(storageKey(seenPrefix, id), String(Date.now()));
  }

  function hasSeen(id) {
    return localStorage.getItem(storageKey(seenPrefix, id)) !== null;
  }

  function dismiss(id, toast) {
    localStorage.setItem(storageKey(dismissedPrefix, id), '1');
    if (toast) toast.remove();
  }

  function showToast(item) {
    if (!item || !item.id || hasDismissed(item.id) || hasSeen(item.id)) return;
    markSeen(item.id);

    const wrap = getWrap();
    while (wrap.children.length >= maxToasts) {
      wrap.firstElementChild.remove();
    }

    const toast = document.createElement('div');
    toast.className = 'sipanda-toast is-' + (item.level || 'info');
    toast.setAttribute('role', 'status');
    toast.innerHTML = `
      <div class="sipanda-toast-head">
        <div class="sipanda-toast-title"></div>
        <button type="button" class="sipanda-toast-close" aria-label="Tutup notifikasi">&times;</button>
      </div>
      <div class="sipanda-toast-message"></div>
      <div class="sipanda-toast-actions"></div>
    `;

    toast.querySelector('.sipanda-toast-title').textContent = item.title || 'Notifikasi';
    toast.querySelector('.sipanda-toast-message').textContent = item.message || '';
    toast.querySelector('.sipanda-toast-close').addEventListener('click', () => dismiss(item.id, toast));

    if (item.url) {
      const link = document.createElement('a');
      link.className = 'sipanda-toast-link';
      link.href = item.url;
      link.textContent = 'Buka';
      toast.querySelector('.sipanda-toast-actions').appendChild(link);
    }

    wrap.appendChild(toast);
    window.setTimeout(() => {
      if (toast.isConnected) toast.remove();
    }, item.level === 'danger' ? 14000 : 10000);
  }

  async function loadNotifications() {
    try {
      const response = await fetch(endpoint, {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin',
        cache: 'no-store'
      });
      if (!response.ok) return;
      const data = await response.json();
      if (!data || !Array.isArray(data.notifications)) return;
      data.notifications.forEach(showToast);
    } catch (error) {
      // Keep polling silent; dashboard should not be interrupted by transient network errors.
    }
  }

  injectStyles();
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadNotifications);
  } else {
    loadNotifications();
  }
  window.setInterval(loadNotifications, pollMs);
})();
