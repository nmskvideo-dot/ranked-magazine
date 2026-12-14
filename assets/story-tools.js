(() => {
  const root = document.documentElement;
  const storageKey = 'ranked-magazine-article-text-size';
  const sizes = [0.85, 0.925, 1, 1.125, 1.25, 1.4, 1.6, 1.8, 2];
  const saved = Number(root.style.getPropertyValue('--rm-article-font-scale'));
  let index = sizes.indexOf(sizes.includes(saved) ? saved : 1);
  root.style.setProperty('--rm-article-font-scale', sizes[index]);

  const updateTextControls = new Set();

  function bindTextSize(article) {
    const group = article.querySelector('.magazine-text-size');
    if (!group) return;

    const buttons = group.querySelectorAll('[data-font-step]');
    const status = group.querySelector('[role="status"]');
    function updateButtons() {
      buttons[0].setAttribute('aria-disabled', String(index === 0));
      buttons[1].setAttribute('aria-disabled', String(index === sizes.length - 1));
    }

    for (const button of buttons) {
      button.addEventListener('click', () => {
        if (button.getAttribute('aria-disabled') === 'true') return;
        index += Number(button.dataset.fontStep);
        root.style.setProperty('--rm-article-font-scale', sizes[index]);
        updateTextControls.forEach((update) => update());
        status.textContent = status.dataset.sizeMessage.replace('%s', Math.round(sizes[index] * 100) + '%');
        try {
          localStorage.setItem(storageKey, String(sizes[index]));
        } catch {
          // The control still applies to the current article.
        }
      });
    }

    updateTextControls.add(updateButtons);
    updateButtons();
    group.hidden = false;
  }

  function bindShare(article) {
    const share = article.querySelector('.magazine-story-share');
    if (!share) return;

    const summary = share.querySelector('summary');
    const nativeShare = share.querySelector('[data-native-share]');
    const copy = share.querySelector('[data-copy-link]');
    const link = share.querySelector('.magazine-share-url');
    const status = share.querySelector('[role="status"]');

    if (typeof navigator.share === 'function') {
      nativeShare.hidden = false;
      nativeShare.addEventListener('click', async () => {
        try {
          await navigator.share({ title: share.dataset.shareTitle, url: share.dataset.shareUrl });
          share.open = false;
          summary.focus();
        } catch {
          // The copy and link options remain available.
        }
      });
    }

    copy.hidden = false;
    copy.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(share.dataset.shareUrl);
        status.textContent = status.dataset.copied;
        return;
      } catch {
        // Plain HTTP and browsers without the Clipboard API use the visible link.
      }

      link.hidden = false;
      link.focus();
      link.select();
      let copied = false;
      try {
        copied = document.execCommand('copy');
      } catch {
        // Keep the link selected so it can be copied manually.
      }

      if (copied) {
        link.hidden = true;
        copy.focus();
      }
      status.textContent = copied ? status.dataset.copied : status.dataset.manual;
    });

    document.addEventListener('click', (event) => {
      if (share.open && !share.contains(event.target)) share.open = false;
    });
    share.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && share.open) {
        event.preventDefault();
        share.open = false;
        summary.focus();
      }
    });
  }

  function bindStoryTools(article) {
    bindTextSize(article);
    bindShare(article);
  }

  document.addEventListener('DOMContentLoaded', () => bindStoryTools(document), { once: true });
  document.addEventListener('ranked-magazine:article-added', (event) => bindStoryTools(event.detail));
})();
