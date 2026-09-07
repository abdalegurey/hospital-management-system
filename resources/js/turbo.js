import * as Turbo from '@hotwired/turbo';
import Alpine from 'alpinejs';

window.Turbo = Turbo;
window.Alpine = Alpine;

let alpineStarted = false;
let notificationIntervalId = null;
let layoutAbortController = null;
let currencyObserver = null;

function shouldBypassTurbo(url) {
    const pathname = url.pathname.toLowerCase();
    const search = url.search.toLowerCase();

    return (
        pathname.endsWith('.pdf') ||
        pathname.includes('/pdf') ||
        search.includes('export_type=pdf') ||
        search.includes('export=pdf')
    );
}

function initAlpine() {
    if (!alpineStarted) {
        Alpine.start();
        alpineStarted = true;
        return;
    }

    Alpine.initTree(document.body);
}

function teardownAlpine() {
    document.querySelectorAll('[x-data]').forEach((element) => {
        if (element._x_dataStack) {
            Alpine.destroyTree(element);
        }
    });
}

function initNotificationPolling() {
    if (notificationIntervalId) {
        clearInterval(notificationIntervalId);
        notificationIntervalId = null;
    }

    if (!document.querySelector('.notification-bell')) {
        return;
    }

    const refreshCount = () => {
        fetch('/notifications/unread-count')
            .then((response) => response.json())
            .then((data) => {
                const badge = document.querySelector('.notification-badge');
                if (!badge) {
                    return;
                }

                if (data.count > 0) {
                    badge.textContent = data.count > 9 ? '9+' : data.count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            })
            .catch((error) => console.error('Error fetching notification count:', error));
    };

    refreshCount();
    notificationIntervalId = window.setInterval(refreshCount, 30000);
}

function normalizeCurrencySymbols(root = document.body) {
    if (!root) {
        return;
    }

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
    let node = walker.nextNode();

    while (node) {
        if (node.nodeValue && node.nodeValue.includes('₹')) {
            node.nodeValue = node.nodeValue.replaceAll('₹', '$');
        }
        node = walker.nextNode();
    }
}

function initCurrencyNormalization() {
    currencyObserver?.disconnect();
    normalizeCurrencySymbols();

    currencyObserver = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.type === 'characterData' && mutation.target.nodeValue?.includes('₹')) {
                mutation.target.nodeValue = mutation.target.nodeValue.replaceAll('₹', '$');
            } else if (mutation.type === 'childList') {
                mutation.addedNodes.forEach((addedNode) => {
                    if (addedNode.nodeType === Node.TEXT_NODE && addedNode.nodeValue?.includes('₹')) {
                        addedNode.nodeValue = addedNode.nodeValue.replaceAll('₹', '$');
                    } else if (addedNode.nodeType === Node.ELEMENT_NODE) {
                        normalizeCurrencySymbols(addedNode);
                    }
                });
            }
        }
    });

    currencyObserver.observe(document.body, {
        childList: true,
        subtree: true,
        characterData: true,
    });
}

function initSidebar() {
    layoutAbortController?.abort();
    layoutAbortController = new AbortController();
    const { signal } = layoutAbortController;

    const menuButton = document.getElementById('menu-button');
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const closeButton = document.getElementById('sidebar-close');
    const desktopBreakpoint = 1024;

    if (!sidebar) {
        return;
    }

    const isDesktop = () => window.innerWidth >= desktopBreakpoint;

    const setSidebarOpen = (open) => {
        if (isDesktop()) {
            sidebar.classList.remove('-translate-x-full');
            document.body.classList.remove('overflow-hidden');
            if (backdrop) {
                backdrop.classList.add('opacity-0', 'pointer-events-none');
                backdrop.setAttribute('aria-hidden', 'true');
            }
            if (menuButton) {
                menuButton.setAttribute('aria-expanded', 'false');
            }
            return;
        }

        sidebar.classList.toggle('-translate-x-full', !open);
        document.body.classList.toggle('overflow-hidden', open);

        if (backdrop) {
            backdrop.classList.toggle('opacity-0', !open);
            backdrop.classList.toggle('pointer-events-none', !open);
            backdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
        }

        if (menuButton) {
            menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    };

    const openSidebar = () => setSidebarOpen(true);
    const closeSidebar = () => setSidebarOpen(false);
    const toggleSidebar = () => {
        const isClosed = sidebar.classList.contains('-translate-x-full');
        setSidebarOpen(isClosed);
    };

    menuButton?.addEventListener('click', toggleSidebar, { signal });
    closeButton?.addEventListener('click', closeSidebar, { signal });
    backdrop?.addEventListener('click', closeSidebar, { signal });

    sidebar.querySelectorAll('nav a').forEach((link) => {
        link.addEventListener('click', () => {
            if (!isDesktop()) {
                closeSidebar();
            }
        }, { signal });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !isDesktop()) {
            closeSidebar();
        }
    }, { signal });

    window.addEventListener('resize', () => {
        if (isDesktop()) {
            closeSidebar();
        }
    }, { signal });

    if (isDesktop()) {
        sidebar.classList.remove('-translate-x-full');
    } else {
        sidebar.classList.add('-translate-x-full');
    }
}

function initPageScripts() {
    const queryField = document.getElementById('query');
    if (queryField) {
        queryField.value = '';
    }

    initSidebar();
    initCurrencyNormalization();
    initNotificationPolling();
    initAlpine();

    document.dispatchEvent(new Event('DOMContentLoaded', { bubbles: true }));
}

document.addEventListener('turbo:before-visit', (event) => {
    if (shouldBypassTurbo(event.detail.url)) {
        event.preventDefault();
        window.location.assign(event.detail.url.toString());
    }
});

document.addEventListener('turbo:before-cache', () => {
    teardownAlpine();

    if (notificationIntervalId) {
        clearInterval(notificationIntervalId);
        notificationIntervalId = null;
    }

    layoutAbortController?.abort();
    layoutAbortController = null;
    currencyObserver?.disconnect();
    currencyObserver = null;
});

document.addEventListener('turbo:load', initPageScripts);

Turbo.start();
