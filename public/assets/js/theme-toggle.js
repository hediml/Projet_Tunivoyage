(function() {
    var storageKey = 'tunivoyage-theme';
    var root = document.documentElement;

    function readStoredTheme() {
        try {
            return localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    }

    function writeStoredTheme(theme) {
        try {
            localStorage.setItem(storageKey, theme);
        } catch (error) {
            // Ignore storage issues and keep the UI functional.
        }
    }

    function resolveTheme(theme) {
        return theme === 'dark' ? 'dark' : 'light';
    }

    function preferredTheme() {
        var storedTheme = readStoredTheme();
        if (storedTheme === 'dark' || storedTheme === 'light') {
            return storedTheme;
        }

        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }

        return 'light';
    }

    function buttonLabel(theme) {
        return theme === 'dark' ? 'Mode clair' : 'Mode sombre';
    }

    function applyTheme(theme, persist) {
        var finalTheme = resolveTheme(theme);
        root.dataset.theme = finalTheme;
        root.style.colorScheme = finalTheme;

        document.querySelectorAll('[data-theme-toggle]').forEach(function(button) {
            button.textContent = buttonLabel(finalTheme);
            button.setAttribute('aria-pressed', finalTheme === 'dark' ? 'true' : 'false');
            button.setAttribute('title', buttonLabel(finalTheme));
        });

        if (persist) {
            writeStoredTheme(finalTheme);
        }
    }

    applyTheme(root.dataset.theme || preferredTheme(), false);

    document.addEventListener('click', function(event) {
        var button = event.target.closest('[data-theme-toggle]');
        if (!button) {
            return;
        }

        var currentTheme = root.dataset.theme === 'dark' ? 'dark' : 'light';
        applyTheme(currentTheme === 'dark' ? 'light' : 'dark', true);
    });

    if (window.matchMedia) {
        var mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        var syncSystemTheme = function(event) {
            if (!readStoredTheme()) {
                applyTheme(event.matches ? 'dark' : 'light', false);
            }
        };

        if (typeof mediaQuery.addEventListener === 'function') {
            mediaQuery.addEventListener('change', syncSystemTheme);
        } else if (typeof mediaQuery.addListener === 'function') {
            mediaQuery.addListener(syncSystemTheme);
        }
    }
})();
