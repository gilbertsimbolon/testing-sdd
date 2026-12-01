/*
 * Application shell behaviour (SDD T4 02.2 / 02.6): sidebar toggle, off-canvas
 * panel below 1200px, collapse state, menu groups and tooltips. Vanilla JS.
 */
(function () {
    'use strict';

    var BREAKPOINT = 1200;
    var STORAGE_KEY = 'sidebarCollapsed';
    var html = document.documentElement;
    var menu = document.getElementById('layout-menu');
    var toggle = document.getElementById('layout-menu-toggle');
    var overlay = document.querySelector('[data-layout-overlay]');
    var tooltips = [];

    function isDesktop() {
        return window.innerWidth >= BREAKPOINT;
    }

    function isOpen() {
        return html.classList.contains('layout-menu-open');
    }

    function isCollapsed() {
        return html.classList.contains('layout-menu-collapsed');
    }

    function remember(collapsed) {
        try {
            localStorage.setItem(STORAGE_KEY, collapsed ? 'true' : 'false');
        } catch (e) { /* storage unavailable */ }
    }

    function syncTooltips() {
        var enabled = isDesktop() && isCollapsed() && !html.classList.contains('layout-menu-hover');

        tooltips.forEach(function (tooltip) {
            if (enabled) {
                tooltip.enable();
            } else {
                tooltip.disable();
            }
        });
    }

    function syncAria() {
        if (toggle) {
            toggle.setAttribute('aria-expanded', String(isDesktop() ? !isCollapsed() : isOpen()));
        }

        syncTooltips();
    }

    function openMenu() {
        html.classList.add('layout-menu-open');
        syncAria();

        var firstLink = menu.querySelector('.menu-link');

        if (firstLink) {
            firstLink.focus();
        }
    }

    function closeMenu(restoreFocus) {
        html.classList.remove('layout-menu-open');
        syncAria();

        if (restoreFocus && toggle) {
            toggle.focus();
        }
    }

    if (menu && toggle) {
        toggle.addEventListener('click', function () {
            if (isDesktop()) {
                html.classList.toggle('layout-menu-collapsed');
                remember(isCollapsed());
                syncAria();
            } else if (isOpen()) {
                closeMenu(true);
            } else {
                openMenu();
            }
        });

        if (overlay) {
            overlay.addEventListener('click', function () {
                closeMenu(true);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !isDesktop() && isOpen()) {
                closeMenu(true);
            }
        });

        menu.addEventListener('click', function (event) {
            var link = event.target.closest('a.menu-link');

            if (link && !link.classList.contains('menu-toggle') && !isDesktop()) {
                closeMenu(false);
            }
        });

        menu.addEventListener('mouseenter', function () {
            if (isDesktop() && isCollapsed()) {
                html.classList.add('layout-menu-hover');
                syncTooltips();
            }
        });

        menu.addEventListener('mouseleave', function () {
            html.classList.remove('layout-menu-hover');
            syncTooltips();
        });

        window.matchMedia('(min-width: ' + BREAKPOINT + 'px)').addEventListener('change', function (event) {
            html.classList.remove('layout-menu-open', 'layout-menu-hover');

            if (event.matches) {
                try {
                    html.classList.toggle('layout-menu-collapsed', localStorage.getItem(STORAGE_KEY) === 'true');
                } catch (e) { /* storage unavailable */ }
            }

            syncAria();
        });

        document.querySelectorAll('.menu-toggle').forEach(function (item) {
            item.addEventListener('click', function (event) {
                event.preventDefault();
                item.setAttribute('aria-expanded', String(item.parentElement.classList.toggle('open')));
            });
        });
    }

    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
            tooltips.push(new window.bootstrap.Tooltip(element));
        });
    }

    syncAria();
})();
