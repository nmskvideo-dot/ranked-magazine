(() => {
  const root = document.documentElement;
  const storageKey = 'ranked-magazine-color-mode';

  document.querySelectorAll('link[data-rm-deferred]').forEach((link) => {
    function applyStyle() {
      link.media = 'all';
    }
    if (link.sheet) applyStyle();
    else link.addEventListener('load', applyStyle, { once: true });
  });

  document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.magazine-mode-toggle');
    if (!toggle) return;

    function updateToggle() {
      toggle.setAttribute('aria-pressed', String(root.dataset.colorMode === 'dark'));
    }

    updateToggle();
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
      const mode = root.dataset.colorMode === 'dark' ? 'light' : 'dark';
      root.dataset.colorMode = mode;
      updateToggle();
      try {
        localStorage.setItem(storageKey, mode);
      } catch {
        // The current page can still switch when storage is unavailable.
      }
    });
  }, { once: true });
})();
