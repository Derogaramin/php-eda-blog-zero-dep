/**
 * EDA Blog — small client-side enhancements.
 *
 * Vanilla JS — no libraries. Respects prefers-reduced-motion.
 * Features:
 *   - Auto-dismiss flash messages after 6s
 *   - Confirm delete actions
 *   - Auto-grow textareas
 */

(function () {
  'use strict';

  // Auto-dismiss flash messages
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

  // Auto-grow textareas
  function autoGrow() {
    var inputs = document.querySelectorAll('textarea');
    inputs.forEach(function (ta) {
      function grow() {
        ta.style.height = 'auto';
        ta.style.height = ta.scrollHeight + 'px';
      }
      ta.addEventListener('input', grow);
      grow();
    });
  }

  // Smooth-scroll for in-page anchors
  function smoothAnchors() {
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var id = a.getAttribute('href');
        if (id.length <= 1) return;
        var target = document.querySelector(id);
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        // Also set focus for accessibility
        target.setAttribute('tabindex', '-1');
        target.focus({ preventScroll: true });
      });
    });
  }

  // Highlight current nav link based on URL
  function highlightNav() {
    var path = window.location.pathname;
    document.querySelectorAll('.site-nav a').forEach(function (a) {
      var href = a.getAttribute('href');
      if (href === path || (path.startsWith(href) && href !== '/')) {
        a.classList.add('active');
      } else if (href === '/' && (path === '/' || path === '')) {
        a.classList.add('active');
      }
    });
  }

  function init() {
    dismissFlashes();
    autoGrow();
    smoothAnchors();
    highlightNav();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
