(() => {
  const stream = document.querySelector('[data-continuous-reading]');
  if (!stream) return;

  const items = stream.querySelector('[data-continuous-items]');
  const status = stream.querySelector('[data-continuous-status]');
  const next = stream.querySelector('[data-continuous-next]');
  const initial = document.querySelector('[data-continuous-article]');
  if (!initial) return;

  // Older comment bookmarks can have a fragment without the discussion parameter.
  if (/^#(?:comments|respond|comment-\d+)$/.test(window.location.hash)) {
    const discussion = new URL(window.location.href);
    if (discussion.searchParams.get('rm-discussion') !== '1') {
      discussion.searchParams.set('rm-discussion', '1');
      window.location.replace(discussion.href);
    }
    return;
  }
  if (!next) return;

  const seen = new Set([initial.dataset.continuousArticle]);
  const limit = Number(stream.dataset.continuousReading) || 20;
  const articles = [{ article: initial, url: window.location.href, title: document.title }];
  let active = 0;
  let previousY = window.scrollY;
  let updateScheduled = false;
  let loading = false;
  let stopped = false;

  function articleFrom(page, url) {
    const article = page.querySelector('[data-continuous-article]');
    const id = article?.dataset.continuousArticle;
    const heading = article?.querySelector('.magazine-article-header > h1');
    if (!heading || !id || seen.has(id)) throw new Error('Unexpected next article');
    for (const script of article.querySelectorAll('script')) {
      if (script.type === 'syntaxhighlighter') {
        const code = document.createElement('pre');
        code.className = script.className;
        code.title = script.title;
        code.id = script.id;
        code.textContent = script.textContent.replace(/^\s*<!\[CDATA\[|\]\]>\s*$/g, '');
        script.replaceWith(code);
      } else {
        script.remove();
      }
    }

    const title = document.createElement('h2');
    const link = document.createElement('a');
    link.href = url;
    link.append(...heading.childNodes);
    title.append(link);
    heading.replaceWith(title);
    article.classList.add('magazine-continued-article');

    // Keep each article's fragment anchors and control IDs independent.
    const ids = new Map();
    for (const element of article.querySelectorAll('[id]')) {
      const original = element.id;
      element.id = 'rm-article-' + id + '-' + original;
      ids.set(original, element.id);
    }
    for (const element of article.querySelectorAll('[href], [src], [poster], [for], [aria-labelledby], [aria-describedby], [aria-controls], [headers]')) {
      for (const attribute of ['href', 'src', 'poster']) {
        const value = element.getAttribute(attribute);
        if (!value) continue;
        if (attribute === 'href' && value.startsWith('#') && ids.has(value.slice(1))) {
          element.setAttribute(attribute, '#' + ids.get(value.slice(1)));
          continue;
        }
        try {
          element.setAttribute(attribute, new URL(value, url).href);
        } catch {
          // Keep the original attribute if the URL cannot be resolved.
        }
      }
      for (const attribute of ['for', 'aria-labelledby', 'aria-describedby', 'aria-controls', 'headers']) {
        const value = element.getAttribute(attribute);
        if (value) element.setAttribute(attribute, value.split(/\s+/).map((part) => ids.get(part) || part).join(' '));
      }
    }
    return article;
  }

  function sameOriginLink(link, base) {
    if (!link) return null;
    const url = new URL(link.getAttribute('href'), base);
    return url.origin === window.location.origin ? url.href : null;
  }

  async function loadNext() {
    loading = true;
    items.setAttribute('aria-busy', 'true');
    try {
      const url = sameOriginLink(next, window.location.href);
      if (!url) throw new Error('Unexpected article URL');
      const response = await fetch(url, { mode: 'same-origin' });
      if (!response.ok) throw new Error('Could not fetch the next article');

      const page = document.createElement('template');
      page.innerHTML = await response.text();
      const article = articleFrom(page.content, response.url);
      const title = page.content.querySelector('title')?.textContent || article.querySelector('h2 a').textContent;
      const nextUrl = sameOriginLink(page.content.querySelector('[data-continuous-next]'), response.url);
      seen.add(article.dataset.continuousArticle);
      items.append(article);
      articles.push({ article, url: response.url, title });
      document.dispatchEvent(new CustomEvent('ranked-magazine:article-added', { detail: article }));
      updateAddress();

      if (nextUrl) {
        next.href = nextUrl;
      } else {
        next.remove();
        stopped = true;
      }
    } catch {
      stopped = true;
      status.classList.remove('sr-only');
      status.textContent = status.dataset.error;
    } finally {
      loading = false;
      items.removeAttribute('aria-busy');
    }
  }

  function updateAddress() {
    const readingLine = Math.min(180, window.innerHeight * 0.25);
    let index = active;
    while (index > 0 && articles[index].article.getBoundingClientRect().top > readingLine) index--;
    while (index + 1 < articles.length && articles[index + 1].article.getBoundingClientRect().top <= readingLine) index++;
    if (index !== active) {
      active = index;
      const { article, url, title } = articles[index];
      window.history.replaceState(window.history.state, '', url);
      document.title = title;
      document.dispatchEvent(new CustomEvent('ranked-magazine:article-changed', { detail: article }));
    }
  }

  function shouldPreload(article) {
    const content = article.querySelector('.magazine-story-content');
    const body = content?.getBoundingClientRect();
    if (body && body.height >= window.innerHeight * 2) {
      return body.top + body.height * 0.8 <= window.innerHeight;
    }
    return article.getBoundingClientRect().bottom <= window.innerHeight;
  }

  window.addEventListener('resize', updateAddress);
  window.addEventListener('scroll', () => {
    if (updateScheduled) return;
    updateScheduled = true;
    window.requestAnimationFrame(() => {
      updateScheduled = false;
      const currentY = window.scrollY;
      const movingDown = currentY > previousY;
      previousY = currentY;
      updateAddress();
      if (movingDown && !loading && !stopped && articles.length <= limit && shouldPreload(articles.at(-1).article)) {
        loadNext();
      }
    });
  }, { passive: true });
})();
