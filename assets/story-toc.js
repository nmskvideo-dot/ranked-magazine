(() => {
  const original = document.querySelector('.magazine-story-toc-widget');
  const initial = document.querySelector('.magazine-article');
  if (!original?.querySelector('.magazine-story-toc ol') || !initial) return;

  const template = original.cloneNode(true);
  template.removeAttribute('id');
  const position = document.createComment('Story contents position');
  original.replaceWith(position);
  const narrow = window.matchMedia('(max-width: 860px)');
  const entries = new Map();
  let current = initial;
  let frame = 0;

  function register(article) {
    const contents = article.querySelector('.magazine-story-content');
    if (!contents || entries.has(article)) return;
    const headings = Array.from(contents.querySelectorAll('h2, h3'))
      .filter((heading) => heading.textContent.trim() && !heading.closest('dialog, [hidden]'));
    const widget = article === initial ? original : template.cloneNode(true);
    const toc = widget.querySelector('.magazine-story-toc');
    const list = toc.querySelector('ol');
    const links = [];
    let chapter;
    let sublist;

    for (const heading of headings) {
      if (!heading.id || document.getElementById(heading.id) !== heading) {
        const slug = heading.textContent.trim().toLocaleLowerCase()
          .replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '');
        const base = 'chapter-' + (slug || 'section');
        let id = base;
        for (let number = 2; document.getElementById(id); number++) id = base + '-' + number;
        heading.id = id;
      }
      heading.classList.add('magazine-chapter-heading');

      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = '#' + encodeURIComponent(heading.id);
      link.textContent = heading.textContent.trim();
      item.append(link);
      links.push(link);

      if (heading.tagName === 'H2') {
        list.append(item);
        chapter = item;
        sublist = undefined;
      } else if (chapter) {
        if (!sublist) {
          sublist = document.createElement('ol');
          chapter.append(sublist);
        }
        sublist.append(item);
      } else {
        list.append(item);
      }
    }

    toc.hidden = !headings.length;
    entries.set(article, { contents, widget, headings, links, active: -1 });
    if (narrow.matches && headings.length) contents.before(widget);
  }

  // On phones each article keeps its own inline contents to avoid moving the text while scrolling.
  function positionWidgets() {
    for (const [article, entry] of entries) {
      if (narrow.matches && entry.headings.length) {
        if (!entry.widget.isConnected) entry.contents.before(entry.widget);
      } else if (article !== current || narrow.matches) {
        entry.widget.remove();
      }
    }
    if (!narrow.matches) {
      const entry = entries.get(current);
      if (entry) position.after(entry.widget);
    }
    updateCurrent();
  }

  function updateCurrent() {
    frame = 0;
    const entry = entries.get(current);
    if (!entry) return;
    const { headings, links, active } = entry;
    let index = -1;
    while (index + 1 < headings.length && headings[index + 1].getBoundingClientRect().top <= 88) index++;
    if (index === active) return;
    if (active !== -1) links[active].removeAttribute('aria-current');
    if (index !== -1) links[index].setAttribute('aria-current', 'location');
    entry.active = index;
  }

  register(initial);
  positionWidgets();
  document.addEventListener('ranked-magazine:article-added', (event) => register(event.detail));
  document.addEventListener('ranked-magazine:article-changed', (event) => {
    if (!narrow.matches) entries.get(current)?.widget.remove();
    current = event.detail;
    register(current);
    const entry = entries.get(current);
    if (!narrow.matches && entry) position.after(entry.widget);
    updateCurrent();
  });
  narrow.addEventListener('change', positionWidgets);
  window.addEventListener('scroll', () => {
    if (!frame) frame = requestAnimationFrame(updateCurrent);
  }, { passive: true });
})();
