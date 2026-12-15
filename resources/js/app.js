import './bootstrap';
import Alpine from '@alpinejs/csp';
import registerAlpineComponents from './alpine-components';

window.Alpine = Alpine;

// Components with real JS logic live in the bundle so the CSP build never has
// to evaluate statements/arrow functions from HTML attributes.
registerAlpineComponents(Alpine);

/* ---------- Shared: theme (dashboard + frontend একই key) ---------- */
var THEME_KEY = 'theme';

function setTheme(isDark) {
  document.documentElement.classList.toggle('dark', isDark);
  try { localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light'); } catch (_) {}
}

/* ---------- Dashboard (Alpine) ---------- */
document.addEventListener('alpine:init', function () {
  'use strict';

  Alpine.data('myApp', function (page) {
    return {
      page: page || '',
      dark: document.documentElement.classList.contains('dark'),

      sidebarOpen: false,
      sidebarCollapsed: false,
      openMenu: null,
      openSubmenu: null,
        isDesktop: function () {
        return window.matchMedia('(min-width: 1024px)').matches;
      },

      toggleTheme: function () {
        this.dark = !this.dark;
        setTheme(this.dark);
      },

      toggleSidebar: function () {
        if (this.isDesktop()) {
          this.sidebarCollapsed = !this.sidebarCollapsed;
          if (this.sidebarCollapsed) this.openSubmenu = null;
        } else {
          this.sidebarOpen = !this.sidebarOpen;
        }
      },
      closeSidebar: function () {
        this.sidebarOpen = false;
        this.openSubmenu = null;
      },
      onSidebarClick: function (e) {
        if (e.target.closest('a')) this.closeSidebar();
      },

      toggleMenu: function (name) {
        this.openMenu = this.openMenu === name ? null : name;
      },
      closeProfileMenu: function () {
        if (this.openMenu === 'profile') this.openMenu = null;
      },
      toggleSubmenu: function (name) {
        if (this.sidebarCollapsed) return;
        this.openSubmenu = this.openSubmenu === name ? null : name;
      },
      handleEscape: function () {
        this.openMenu = null;
        this.openSubmenu = null;
        this.sidebarOpen = false;
      },

      toggleFullscreen: function () {
        if (!document.fullscreenElement) {
          if (document.documentElement.requestFullscreen) {
            var req = document.documentElement.requestFullscreen();
            if (req && typeof req.catch === 'function') req.catch(function () {});
          }
        } else if (document.exitFullscreen) {
          var exit = document.exitFullscreen();
          if (exit && typeof exit.catch === 'function') exit.catch(function () {});
        }
      },
    };
  });
});

Alpine.start();

/* ---------- Frontend (vanilla, Alpine ছাড়া) ---------- */
document.addEventListener('click', function (e) {
  // Theme toggle
  if (e.target.closest('[data-theme-toggle]')) {
    setTheme(!document.documentElement.classList.contains('dark'));
    return;
  }

  // Mobile menu
  var navBtn = e.target.closest('[data-mobile-nav-toggle]');
  if (navBtn) {
    var panel = document.getElementById('mobileNav');
    if (!panel) return;
    var isOpen = panel.classList.toggle('hidden') === false;
    navBtn.setAttribute('aria-expanded', String(isOpen));
  }
});