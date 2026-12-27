(function () {
    'use strict';

    // 1. Monochrome Light / Dark theme toggle
    const STORAGE_KEY = 'phpblog-theme';
    const root = document.documentElement;
    const toggleButtons = document.querySelectorAll('[data-theme-toggle]');
    const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    const getEffectiveTheme = () => {
        if (root.dataset.theme === 'dark' || root.dataset.theme === 'light') {
            return root.dataset.theme;
        }
        return mediaQuery && mediaQuery.matches ? 'dark' : 'light';
    };

    const syncToggleButtons = () => {
        const isDark = getEffectiveTheme() === 'dark';
        toggleButtons.forEach((btn) => {
            btn.textContent = isDark ? 'Light' : 'Dark';
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        });
    };

    toggleButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = getEffectiveTheme() === 'dark' ? 'light' : 'dark';
            root.dataset.theme = next;
            try {
                localStorage.setItem(STORAGE_KEY, next);
            } catch (e) {}
            syncToggleButtons();
        });
    });

    if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
        mediaQuery.addEventListener('change', () => {
            if (!root.dataset.theme) {
                syncToggleButtons();
            }
        });
    }

    syncToggleButtons();

    // 2. Editor live word count & estimated reading time
    const textarea = document.querySelector('textarea[name="content"]');
    if (textarea) {
        const helper = document.createElement('small');
        helper.className = 'editor-helper';

        const updateStats = () => {
            const trimmed = textarea.value.trim();
            const words = trimmed ? trimmed.split(/\s+/).filter(Boolean).length : 0;
            const mins = Math.max(1, Math.ceil(words / 200));
            helper.textContent = `${words} ${words === 1 ? 'word' : 'words'} · ~${mins} min read`;
        };

        textarea.addEventListener('input', updateStats);
        updateStats();
        textarea.parentElement.appendChild(helper);
    }

    // 3. Confirmation dialog for destructive POST forms
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
