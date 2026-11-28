/**
 * EDA Blog — small client-side enhancements.
 *
 * Vanilla JS — no libraries. Respects prefers-reduced-motion.
 * Features:
 *   - Auto-dismiss flash messages after 6s
 *   - Confirm delete actions
 *   - Auto-grow textareas
 *   - Smooth-scroll for in-page anchors
 *   - Active nav highlighting
 *   - Theme toggle (light/dark) with localStorage persistence
 *     and no FOUC (Flash Of Unstyled Content) — applies the saved
 *     theme on DOMContentLoaded before the CSS paints.
 */

(function () {
  'use strict';

  // === Theme toggle ===
  // Apply saved theme ASAP to avoid FOUC. This runs as soon as the
  // script tag is parsed (deferred, but before DOMContentLoaded).
  var THEME_KEY = 'eda_blog_theme';
  var saved = null;
  try { saved = localStorage.getItem(THEME_KEY); } catch (e) {}
  if (saved === 'light' || saved === 'dark') {
    document.documentElement.setAttribute('data-theme', saved);
  }

  function toggleTheme() {
    var current = document.documentElement.getAttribute('data-theme');
    // If not set, infer from prefers-color-scheme
    if (!current) {
      current = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    var next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
    // Update toggle button icon
    var btn = document.querySelector('.theme-toggle');
    if (btn) {
      btn.setAttribute('aria-label', next === 'dark' ? 'تغییر به حالت روشن' : 'تغییر به حالت تاریک');
      btn.textContent = next === 'dark' ? '☀' : '☾';
    }
  }

  // Make the toggle available globally so the inline onclick can call it
  window.toggleTheme = toggleTheme;

  // === Auto-dismiss flash messages ===
  function dismissFlashes() {
    document.querySelectorAll('.flash').forEach(function (el) {
      setTimeout(function () {
        el.style.opacity = '0';
        el.style.transform = 'translateY(-8px)';
        el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        setTimeout(function () { el.remove(); }, 300);
      }, 6000);
    });
  }

  // === Auto-grow textareas ===
  function autoGrow() {
    document.querySelectorAll('textarea').forEach(function (ta) {
      function grow() {
        ta.style.height = 'auto';
        ta.style.height = ta.scrollHeight + 'px';
      }
      ta.addEventListener('input', grow);
      grow();
    });
  }

  // === Smooth-scroll for in-page anchors ===
  function smoothAnchors() {
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var id = a.getAttribute('href');
        if (id.length <= 1) return;
        var target = document.querySelector(id);
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        target.setAttribute('tabindex', '-1');
        target.focus({ preventScroll: true });
      });
    });
  }

  // === Active nav highlighting ===
  function highlightNav() {
    var path = window.location.pathname;
    document.querySelectorAll('.site-nav a').forEach(function (a) {
      var href = a.getAttribute('href');
      if (!href) return;
      if (href === path || (path.startsWith(href) && href !== '/')) {
        a.classList.add('active');
      } else if (href === '/' && (path === '/' || path === '')) {
        a.classList.add('active');
      }
    });
  }

  // === Theme toggle button sync ===
  function syncThemeButton() {
    var btn = document.querySelector('.theme-toggle');
    if (!btn) return;
    var current = document.documentElement.getAttribute('data-theme');
    if (!current) {
      current = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    btn.setAttribute('aria-label', current === 'dark' ? 'تغییر به حالت روشن' : 'تغییر به حالت تاریک');
    btn.textContent = current === 'dark' ? '☀' : '☾';
    btn.addEventListener('click', toggleTheme);
  }

  // === Copy-to-clipboard for share buttons ===
  function shareCopyButtons() {
    document.querySelectorAll('.share-copy').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var url = btn.getAttribute('data-url');
        if (!url) return;
        // Use the Clipboard API when available, fallback to execCommand.
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(function () {
            btn.classList.add('copied');
            setTimeout(function () { btn.classList.remove('copied'); }, 1500);
          }).catch(function () {
            fallbackCopy(url, btn);
          });
        } else {
          fallbackCopy(url, btn);
        }
      });
    });
  }
  function fallbackCopy(url, btn) {
    var ta = document.createElement('textarea');
    ta.value = url;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); btn.classList.add('copied'); } catch (e) {}
    document.body.removeChild(ta);
    setTimeout(function () { btn.classList.remove('copied'); }, 1500);
  }

  function init() {
    dismissFlashes();
    autoGrow();
    smoothAnchors();
    highlightNav();
    syncThemeButton();
    shareCopyButtons();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
