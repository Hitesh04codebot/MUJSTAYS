(function() {
  'use strict';

  /* ================================================================
     MUJSTAYS — Global JavaScript
  ================================================================ */

  // ---- Hamburger / Mobile Nav ----
  (function () {
    const ham = document.querySelector('.hamburger');
    const nav = document.querySelector('.mobile-nav');
    if (ham && nav) {
      ham.addEventListener('click', () => {
        ham.classList.toggle('open');
        nav.classList.toggle('open');
        ham.setAttribute('aria-expanded', ham.classList.contains('open') ? 'true' : 'false');
      });
      nav.querySelectorAll('.nav-link').forEach(l => l.addEventListener('click', () => {
        ham.classList.remove('open');
        nav.classList.remove('open');
        ham.setAttribute('aria-expanded', 'false');
      }));
    }
  })();

  // ---- Dashboard Sidebar Drawer (<= 768px) ----
  (function () {
    if (document.getElementById('sidebar-toggle-btn')) return;
    const sidebar = document.querySelector('.dashboard-layout .sidebar');
    const main = document.querySelector('.dashboard-layout .main-content');
    if (!sidebar || !main) return;

    const backdrop = document.createElement('div');
    backdrop.className = 'sidebar-backdrop';
    sidebar.parentNode.insertBefore(backdrop, sidebar);

    const toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.className = 'sidebar-toggle-btn';
    toggleBtn.id = 'sidebar-toggle-btn';
    toggleBtn.setAttribute('aria-label', 'Toggle dashboard menu');
    toggleBtn.setAttribute('aria-expanded', 'false');
    toggleBtn.innerHTML = '<i class="fas fa-bars"></i> Menu';
    main.insertBefore(toggleBtn, main.firstChild);

    const closeSidebar = () => {
      sidebar.classList.remove('open');
      backdrop.classList.remove('open');
      toggleBtn.setAttribute('aria-expanded', 'false');
    };

    toggleBtn.addEventListener('click', () => {
      const isOpen = sidebar.classList.toggle('open');
      backdrop.classList.toggle('open', isOpen);
      toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    backdrop.addEventListener('click', closeSidebar);
    sidebar.querySelectorAll('.sidebar-link').forEach(link => {
      link.addEventListener('click', closeSidebar);
    });
  })();

  // ---- Wrap any bare tables in .table-wrap ----
  document.querySelectorAll('table').forEach(tbl => {
    if (!tbl.closest('.table-wrap')) {
      const wrap = document.createElement('div');
      wrap.className = 'table-wrap';
      tbl.parentNode.insertBefore(wrap, tbl);
      wrap.appendChild(tbl);
    }
  });

  // ---- Auto-scroll .steps slowly on mobile ----
  (function () {
    const steps = document.querySelector('.steps');
    if (!steps || window.innerWidth > 768) return;
    let paused = false;
    steps.addEventListener('touchstart', () => { paused = true; }, { passive: true });
    steps.addEventListener('touchend', () => { paused = false; }, { passive: true });
    steps.addEventListener('mouseenter', () => { paused = true; });
    steps.addEventListener('mouseleave', () => { paused = false; });
    setInterval(() => {
      if (paused) return;
      if (steps.scrollLeft + steps.clientWidth >= steps.scrollWidth - 1) {
        steps.scrollLeft = 0;
      } else {
        steps.scrollLeft += 1;
      }
    }, 30);
  })();

  // ---- Accordion ----
  document.querySelectorAll('.accordion-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const body = btn.nextElementSibling;
      const isOpen = btn.classList.contains('open');
      document.querySelectorAll('.accordion-btn.open').forEach(b => {
        b.classList.remove('open');
        b.nextElementSibling.classList.remove('open');
      });
      if (!isOpen) {
        btn.classList.add('open');
        body.classList.add('open');
      }
    });
  });

  // ---- Flash messages auto-dismiss ----
  document.querySelectorAll('.alert[data-dismiss]').forEach(el => {
    setTimeout(() => el.style.display = 'none', parseInt(el.dataset.dismiss) || 5000);
  });

  // ---- Modal helpers ----
  window.openModal = function(id) {
    const m = document.getElementById(id);
    if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
  };
  window.closeModal = function(id) {
    const m = document.getElementById(id);
    if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
  };
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
  });
  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', () => {
      btn.closest('.modal-overlay').classList.remove('open');
      document.body.style.overflow = '';
    });
  });

  // ---- Dropdown / Toggle Helpers ----
  document.addEventListener('DOMContentLoaded', () => {
    const bell = document.getElementById('bell-btn');
    const notifDropdown = document.getElementById('notif-dropdown');
    if (bell && notifDropdown) {
      bell.addEventListener('click', e => {
        e.preventDefault(); e.stopPropagation();
        document.getElementById('profile-menu')?.classList.remove('open');
        notifDropdown.classList.toggle('open');
      });
    }

    const profileBtn = document.getElementById('profile-btn');
    const profileMenu = document.getElementById('profile-menu');
    if (profileBtn && profileMenu) {
      profileBtn.addEventListener('click', e => {
        e.preventDefault(); e.stopPropagation();
        document.getElementById('notif-dropdown')?.classList.remove('open');
        profileMenu.classList.toggle('open');
      });
    }

    document.addEventListener('click', () => {
      document.querySelectorAll('.notif-dropdown, .profile-menu').forEach(d => d.classList.remove('open'));
    });

    document.querySelectorAll('.notif-dropdown, .profile-menu').forEach(d => {
      d.addEventListener('click', e => e.stopPropagation());
    });
  });

  // ---- Save / Bookmark PG (AJAX) ----
  document.querySelectorAll('.save-btn[data-pg]').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      const pgId = this.dataset.pg;
      fetch(window.BASE_URL + '/api/save-pg.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pg_id: pgId, csrf: window.CSRF_TOKEN }),
      })
        .then(r => r.json())
        .then(data => {
          if (data.saved) {
            this.classList.add('saved');
            this.title = 'Remove from saved';
            this.innerHTML = '♥';
          } else {
            this.classList.remove('saved');
            this.title = 'Save this PG';
            this.innerHTML = '♡';
          }
          if (window.showToast) showToast(data.message, 'success');
        })
        .catch(() => { if (window.showToast) showToast('Please log in to save PGs', 'warning'); });
    });
  });

  // ---- Compare PG ----
  let compareList = JSON.parse(sessionStorage.getItem('compareList') || '[]');
  document.querySelectorAll('.compare-btn[data-pg]').forEach(btn => {
    const pgId = btn.dataset.pg;
    if (compareList.includes(pgId)) btn.classList.add('added');

    btn.addEventListener('click', function () {
      if (compareList.includes(pgId)) {
        compareList = compareList.filter(id => id !== pgId);
        this.classList.remove('added');
        this.textContent = '+ Compare';
      } else {
        if (compareList.length >= 3) { if (window.showToast) showToast('You can compare up to 3 PGs', 'warning'); return; }
        compareList.push(pgId);
        this.classList.add('added');
        this.textContent = '✓ Added';
      }
      sessionStorage.setItem('compareList', JSON.stringify(compareList));
      updateCompareBar();
    });
  });

  function updateCompareBar() {
    const bar = document.getElementById('compare-bar');
    if (!bar) return;
    if (compareList.length === 0) { bar.style.display = 'none'; return; }
    bar.style.display = 'flex';
    bar.querySelector('#compare-count').textContent = compareList.length;
    bar.querySelector('#compare-link').href = window.BASE_URL + '/user/compare.php?ids=' + compareList.join(',');
  }
  updateCompareBar();

  // ---- Toast Notifications ----
  window.showToast = function(message, type = 'info') {
    const container = document.getElementById('toast-container') || createToastContainer();
    const toast = document.createElement('div');
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span class="toast-icon">${icons[type] || 'ℹ'}</span> ${message}`;
    container.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
      toast.classList.remove('show');
      toast.addEventListener('transitionend', () => toast.remove());
    }, 3500);
  };

  function createToastContainer() {
    const div = document.createElement('div');
    div.id = 'toast-container';
    div.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(div);
    const style = document.createElement('style');
    style.textContent = `.toast{display:flex;align-items:center;gap:10px;padding:12px 18px;border-radius:10px;background:#fff;box-shadow:0 4px 20px rgba(0,0,0,.15);font-size:14px;font-weight:500;transform:translateX(120%);transition:transform .3s cubic-bezier(.4,0,.2,1);min-width:220px;max-width:320px;border-left:4px solid #ccc}.toast.show{transform:translateX(0)}.toast-success{border-color:#27AE60;color:#1D8348}.toast-error{border-color:#E74C3C;color:#A93226}.toast-warning{border-color:#F39C12;color:#B7770D}.toast-info{border-color:#3498DB;color:#1F618D}.toast-icon{font-size:16px}`;
    document.head.appendChild(style);
    return div;
  }

  // ---- Password visibility toggle ----
  document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function () {
      const input = document.getElementById(this.dataset.target);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      this.innerHTML = input.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
  });

  // ---- Price Range Slider Realtime Labels ----
  function initPriceRangeSliders() {
    const minSlider = document.getElementById('price-min');
    const maxSlider = document.getElementById('price-max');
    const minLabel  = document.getElementById('price-min-label');
    const maxLabel  = document.getElementById('price-max-label');

    if (!minSlider || !maxSlider || !minLabel || !maxLabel) return;
    if (minSlider.dataset.bound === 'true') return;
    minSlider.dataset.bound = 'true';

    function formatINR(val) {
      return '₹' + Number(val).toLocaleString('en-IN');
    }

    minSlider.addEventListener('input', function() {
      const minVal = parseInt(minSlider.value, 10);
      const maxVal = parseInt(maxSlider.value, 10);
      if (minVal > maxVal) {
        maxSlider.value = minVal;
        maxLabel.textContent = formatINR(minVal);
      }
      minLabel.textContent = formatINR(minSlider.value);
    });

    maxSlider.addEventListener('input', function() {
      const minVal = parseInt(minSlider.value, 10);
      const maxVal = parseInt(maxSlider.value, 10);
      if (maxVal < minVal) {
        minSlider.value = maxVal;
        minLabel.textContent = formatINR(maxVal);
      }
      maxLabel.textContent = formatINR(maxSlider.value);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPriceRangeSliders);
  } else {
    initPriceRangeSliders();
  }

  // ---- Review Discussion System (Nested Replies & Voting) ----
  window.toggleThread = function(reviewId) {
    const el = document.getElementById('thread-content-' + reviewId);
    const btn = document.getElementById('thread-toggle-btn-' + reviewId);
    if (!el) return;
    const isHidden = el.style.display === 'none';
    el.style.display = isHidden ? 'block' : 'none';
    if (btn) btn.textContent = isHidden ? 'Hide Discussion' : 'Show Discussion';
  };

  window.toggleSubReplyForm = function(replyId) {
    const el = document.getElementById('sub-reply-form-' + replyId);
    if (!el) return;
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') {
      const input = el.querySelector('input[name="reply_text"]');
      if (input) input.focus();
    }
  };

  window.submitReply = function(e, reviewId, parentId) {
    e.preventDefault();
    const form = e.target;
    const input = form.querySelector('input[name="reply_text"]') || form.querySelector('textarea[name="reply_text"]');
    const text = input ? input.value.trim() : '';
    if (!text) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) { btn.disabled = true; btn.dataset.origText = btn.innerHTML; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; }

    fetch(window.BASE_URL + '/api/review-reply.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        review_id: reviewId,
        parent_id: parentId,
        reply_text: text,
        csrf: window.CSRF_TOKEN
      })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        if (window.showToast) showToast(data.message, 'success');
        setTimeout(() => location.reload(), 300);
      } else {
        if (window.showToast) showToast(data.message || 'Failed to post reply', 'error');
        if (btn) { btn.disabled = false; btn.innerHTML = btn.dataset.origText; }
      }
    })
    .catch(err => {
      if (window.showToast) showToast('Network error while posting reply.', 'error');
      if (btn) { btn.disabled = false; btn.innerHTML = btn.dataset.origText; }
    });
  };

  window.voteReply = function(replyId, voteVal) {
    fetch(window.BASE_URL + '/api/review-vote.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        reply_id: replyId,
        vote: voteVal,
        csrf: window.CSRF_TOKEN
      })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        const scoreEl = document.getElementById('score-' + replyId);
        if (scoreEl) scoreEl.textContent = data.score;

        const replyCard = document.getElementById('reply-' + replyId);
        if (replyCard) {
          const upBtn = replyCard.querySelector('.vote-up');
          const downBtn = replyCard.querySelector('.vote-down');
          if (upBtn) {
            upBtn.style.color = data.user_vote === 1 ? 'var(--success)' : 'var(--text-muted)';
            if (data.user_vote === 1) upBtn.classList.add('voted'); else upBtn.classList.remove('voted');
          }
          if (downBtn) {
            downBtn.style.color = data.user_vote === -1 ? 'var(--danger)' : 'var(--text-muted)';
            if (data.user_vote === -1) downBtn.classList.add('voted'); else downBtn.classList.remove('voted');
          }
        }
      } else {
        if (window.showToast) showToast(data.message || 'Failed to vote', 'warning');
      }
    })
    .catch(err => {
      if (window.showToast) showToast('Network error while voting.', 'error');
    });
  };

})();

// ---- Global Scroll Parallax & Reveal (index, explore, about, contact) ----
(function() {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  window.addEventListener('scroll', function() {
    const y = window.scrollY;
    const bgType = document.querySelector('.hero-bg-type');
    const fgMedia = document.querySelector('.hero-fg-media');
    if (y < 700) {
      if (bgType) {
        bgType.style.transform = `translateY(${y * 0.18}px)`;
        bgType.style.opacity = Math.max(0.08, 1 - y / 520);
      }
      if (fgMedia) {
        fgMedia.style.transform = `translateY(${y * -0.06}px) scale(${1 + y * 0.00012})`;
      }
    }
  }, { passive: true });

  const targets = document.querySelectorAll(
    '.section-title, .location-card, .pg-card, .step, .testimonial-card, .cta-banner, .about-grid > div, .value-card, .contact-info, .contact-form, .filter-sidebar'
  );
  if (!targets.length || !('IntersectionObserver' in window)) return;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
      } else {
        entry.target.classList.remove('is-visible');
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

  targets.forEach((el, i) => {
    el.classList.add('scroll-reveal');
    if (el.matches('.filter-sidebar, .contact-info, .about-grid > div:first-child')) {
      el.classList.add('reveal-left');
    } else if (el.matches('.pg-card, .contact-form, .about-grid > div:last-child')) {
      el.classList.add('reveal-right');
    }
    el.style.transitionDelay = `${(i % 4) * 65}ms`;
    observer.observe(el);
  });
})();

// Scroll active sidebar link into view on horizontal mobile strip
document.addEventListener('DOMContentLoaded', () => {
  const activeSideLink = document.querySelector('.sidebar-menu .sidebar-link.active');
  if (activeSideLink && window.innerWidth <= 992) {
    activeSideLink.scrollIntoView({ behavior: 'auto', inline: 'center', block: 'nearest' });
  }
});
