/**
 * TuniVoyage – AJAX Live Update System
 * 
 * Polls the server every few seconds and refreshes page sections automatically.
 * Each page can opt-in via data attributes on its container:
 *   data-live-module="forum"          → which module feed to fetch
 *   data-live-target="feed-container" → ID of the element to replace with fresh HTML
 *   data-live-interval="5000"         → polling interval in ms (default 5000)
 */
(function () {
    'use strict';

    const COUNTS_URL = '/api/live/counts';
    const FEED_URL   = '/api/live/feed/';
    const DEFAULT_INTERVAL = 5000;

    // ── State ───────────────────────────────────────────────────
    let lastCounts = {};
    let feedTimers = {};

    // ── Badge / counter helpers ─────────────────────────────────

    /**
     * Update a badge element's text and visibility.
     */
    function setBadge(selector, count) {
        const el = document.querySelector(selector);
        if (!el) return;

        const n = parseInt(count, 10) || 0;
        el.textContent = n > 0 ? String(n) : '';
        el.style.display = n > 0 ? '' : 'none';
    }

    /**
     * Show a subtle toast notification for new content.
     */
    function showLiveToast(message) {
        let container = document.getElementById('live-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'live-toast-container';
            container.style.cssText = 'position:fixed;top:80px;right:20px;z-index:10000;display:flex;flex-direction:column;gap:8px;pointer-events:none;';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = 'live-toast';
        toast.style.cssText = 'pointer-events:auto;background:var(--color-surface-elevated, #1e293b);color:var(--color-text, #f1f5f9);padding:10px 18px;border-radius:8px;font-size:0.85rem;box-shadow:0 4px 20px rgba(0,0,0,0.3);opacity:0;transform:translateX(30px);transition:opacity 0.3s ease, transform 0.3s ease;border-left:3px solid var(--color-accent, #10b981);';
        toast.textContent = message;
        container.appendChild(toast);

        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        });

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(30px)';
            setTimeout(() => toast.remove(), 350);
        }, 3500);
    }

    // ── Counts polling ──────────────────────────────────────────

    function pollCounts() {
        fetch(COUNTS_URL, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.ok ? r.json() : Promise.reject(r.status))
        .then(data => {
            handleCountsUpdate(data);
            lastCounts = data;
        })
        .catch(() => { /* silently ignore network errors */ });
    }

    function handleCountsUpdate(data) {
        // ── Admin badges ───
        if (typeof data.reclamations_pending !== 'undefined') {
            setBadge('[data-live-badge="reclamations"]', data.reclamations_pending);
        }
        if (typeof data.commandes_pending !== 'undefined') {
            setBadge('[data-live-badge="commandes"]', data.commandes_pending);
        }
        if (typeof data.reservations_pending !== 'undefined') {
            setBadge('[data-live-badge="reservations"]', data.reservations_pending);
        }

        // ── Client badges ───
        if (typeof data.my_unread_messages !== 'undefined') {
            setBadge('[data-live-badge="messages"]', data.my_unread_messages);
        }
        if (typeof data.my_reclamations_count !== 'undefined') {
            setBadge('[data-live-badge="my-reclamations"]', data.my_reclamations_count);
        }

        // ── Forum: detect new posts ───
        if (typeof data.posts_latest_id !== 'undefined' && lastCounts.posts_latest_id) {
            if (data.posts_latest_id > lastCounts.posts_latest_id) {
                // New post detected — refresh feed if on forum page
                const feedContainer = document.querySelector('[data-live-module="forum"]');
                if (feedContainer) {
                    refreshFeed('forum', feedContainer);
                    showLiveToast('🆕 Nouvelle publication dans le forum !');
                }
            }
        }

        // ── Detect changes for other modules ───
        detectAndRefresh('reclamations', data, lastCounts);
        detectAndRefresh('commandes', data, lastCounts);
        detectAndRefresh('reservations', data, lastCounts);
    }

    function detectAndRefresh(module, newData, oldData) {
        const container = document.querySelector('[data-live-module="' + module + '"]');
        if (!container) return;

        // Check if any relevant count changed
        const keys = Object.keys(newData).filter(k => k.includes(module.replace('s', '')));
        let changed = false;
        for (const key of keys) {
            if (newData[key] !== oldData[key]) {
                changed = true;
                break;
            }
        }

        // Also check based on specific known keys
        const checkKeys = {
            'reclamations': ['reclamations_pending', 'my_reclamations_count'],
            'commandes': ['commandes_pending', 'my_commandes_count'],
            'reservations': ['reservations_pending', 'my_reservations_count'],
        };

        if (!changed && checkKeys[module]) {
            for (const key of checkKeys[module]) {
                if (typeof newData[key] !== 'undefined' && newData[key] !== oldData[key]) {
                    changed = true;
                    break;
                }
            }
        }

        if (changed) {
            refreshFeed(module, container);
        }
    }

    // ── Feed refresh ────────────────────────────────────────────

    function refreshFeed(module, container) {
        const targetId = container.getAttribute('data-live-target');
        const target = targetId ? document.getElementById(targetId) : container;
        if (!target) return;

        const url = FEED_URL + encodeURIComponent(module) + window.location.search;

        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.ok ? r.text() : Promise.reject(r.status))
        .then(html => {
            if (html.trim()) {
                // Smooth transition
                target.style.opacity = '0.5';
                target.style.transition = 'opacity 0.2s ease';
                setTimeout(() => {
                    target.innerHTML = html;
                    target.style.opacity = '1';
                }, 200);
            }
        })
        .catch(() => { /* silently ignore */ });
    }

    // ── Initialization ──────────────────────────────────────────

    function init() {
        // Only start if user is authenticated (check for a known element)
        const navUser = document.querySelector('.nav-profile, .sidebar-user, [data-live-auth]');
        if (!navUser && !document.querySelector('[data-live-module]') && !document.querySelector('[data-live-badge]')) {
            return;
        }

        // Start counts polling
        pollCounts();
        setInterval(pollCounts, DEFAULT_INTERVAL);

        // Setup per-module feed auto-refresh for modules that want a specific interval
        document.querySelectorAll('[data-live-module][data-live-auto]').forEach(container => {
            const module = container.getAttribute('data-live-module');
            const interval = parseInt(container.getAttribute('data-live-interval'), 10) || DEFAULT_INTERVAL;
            
            feedTimers[module] = setInterval(() => {
                refreshFeed(module, container);
            }, interval);
        });
    }

    // Wait for DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
