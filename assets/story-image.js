(() => {
  const dialog = document.querySelector('[data-story-lightbox]');
  if (!dialog || typeof dialog.showModal !== 'function') return;

  const fullImage = dialog.querySelector('img');
  const closeButton = dialog.querySelector('button');
  const fallback = dialog.querySelector('.magazine-lightbox-fallback');
  const links = dialog.hasAttribute('data-linked-images')
    ? '.magazine-content a[href]'
    : '.magazine-image-link';
  const imagePath = /\.(?:avif|apng|bmp|gif|heic|heif|ico|jpe?g|jfif|png|svgz?|tiff?|webp)$/i;
  let trigger;

  function linkedImage(link) {
    if (link.hasAttribute('download')) return null;
    const preview = link.querySelector('img');
    if (!preview) return null;

    let url;
    try {
      url = new URL(link.href);
    } catch {
      return null;
    }
    if (!['http:', 'https:'].includes(url.protocol)) return null;
    if (!link.classList.contains('magazine-image-link') && !link.hasAttribute('data-magazine-attachment-image') && !imagePath.test(url.pathname)) return null;
    return { url, preview };
  }

  function markImageLinks(scope) {
    for (const link of scope.querySelectorAll(links)) {
      if (linkedImage(link)) link.setAttribute('aria-haspopup', 'dialog');
    }
  }

  markImageLinks(document);
  document.addEventListener('ranked-magazine:article-added', (event) => markImageLinks(event.detail));
  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest(links);
    const image = link && linkedImage(link);
    if (!image) return;

    event.preventDefault();
    trigger = link;
    fallback.href = image.url.href;
    fallback.hidden = true;
    fullImage.hidden = false;
    fullImage.alt = image.preview.alt;
    fullImage.src = image.url.href;
    dialog.showModal();
  });

  fullImage.addEventListener('error', () => {
    if (dialog.open) {
      fullImage.hidden = true;
      fallback.hidden = false;
    }
  });
  closeButton.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => {
    fullImage.removeAttribute('src');
    trigger?.focus({ preventScroll: true });
  });
})();
