(() => {
  const contents = document.querySelector('.magazine-story-content');
  const toc = document.querySelector('.magazine-story-toc');
  const widget = toc?.closest('.magazine-story-toc-widget');
  if (!contents || !widget) return;

  const headings = Array.from(contents.querySelectorAll('h2, h3'))
    .filter((heading) => heading.textContent.trim() && !heading.closest('dialog, [hidden]'));
  if (!headings.length) return;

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

  const placeholder = document.createComment('Story contents position');
  widget.before(placeholder);
  const narrow = window.matchMedia('(max-width: 860px)');
  function positionWidget() {
    if (narrow.matches) contents.before(widget);
    else placeholder.after(widget);
  }

  let active = -1;
  let frame = 0;
  function updateCurrent() {
    frame = 0;
    const line = 88;
    let current = -1;
    for (let index = 0; index < headings.length; index++) {
      if (headings[index].getBoundingClientRect().top > line) break;
      current = index;
    }
    if (current === active) return;
    if (active !== -1) links[active].removeAttribute('aria-current');
    if (current !== -1) links[current].setAttribute('aria-current', 'location');
    active = current;
  }

  toc.hidden = false;
  positionWidget();
  narrow.addEventListener('change', positionWidget);
  updateCurrent();
  window.addEventListener('scroll', () => {
    if (!frame) frame = requestAnimationFrame(updateCurrent);
  }, { passive: true });
})();
