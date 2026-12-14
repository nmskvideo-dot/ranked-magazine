document.querySelectorAll('[data-news-feed]').forEach((feed) => {
  const items = feed.querySelector('[data-news-items]');
  const controls = feed.querySelector('[data-news-controls]');
  const status = feed.querySelector('[data-news-status]');
  const storyIds = new Set(Array.from(
    feed.closest('main').querySelectorAll('[data-story-id]'), (story) => story.dataset.storyId
  ));
  let loading = false;

  function nextPage() {
    const link = controls.querySelector('a.next');
    return link?.origin === window.location.origin ? link.href : null;
  }

  function showLoadButton() {
    const button = controls.querySelector('[data-news-load]');
    if (button && nextPage()) button.hidden = false;
  }

  function setStatus(message, error = false) {
    status.classList.toggle('sr-only', !error);
    status.textContent = message;
  }

  controls.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-news-load]');
    if (!button || loading) return;
    const url = nextPage();
    if (!url) return;

    loading = true;
    button.disabled = true;
    items.setAttribute('aria-busy', 'true');
    setStatus(status.dataset.loading);

    try {
      const response = await fetch(url, { mode: 'same-origin' });
      if (!response.ok) throw new Error('Could not fetch the next news page');
      const fragment = document.createElement('template');
      fragment.innerHTML = await response.text();
      const nextFeed = fragment.content.querySelector('[data-news-feed]');
      const nextItems = nextFeed?.querySelector('[data-news-items]');
      const nextControls = nextFeed?.querySelector('[data-news-controls]');
      if (!nextItems?.children.length || !nextControls) throw new Error('News page is missing its story list');

      const stories = Array.from(nextItems.children).filter((story) => !storyIds.has(story.dataset.storyId));
      items.append(...stories);
      items.hidden = false;
      for (const story of stories) storyIds.add(story.dataset.storyId);
      controls.replaceChildren(...nextControls.children);
      showLoadButton();
      setStatus(status.dataset.loaded.replace('%s', stories.length.toLocaleString()));
      const focus = stories[0]?.querySelector('h2 a') || controls.querySelector('button:not([hidden]), a');
      focus?.focus();
    } catch {
      setStatus(status.dataset.error, true);
      button.disabled = false;
    } finally {
      items.removeAttribute('aria-busy');
      loading = false;
    }
  });

  showLoadButton();
});
