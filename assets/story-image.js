function rankedMagazineBindFeaturedImage(article) {
  const featuredImageLink = article.querySelector('.magazine-image-link');
  const featuredImageDialog = article.querySelector('.magazine-lightbox');

  if (!featuredImageLink || !featuredImageDialog || typeof featuredImageDialog.showModal !== 'function') return;
  const fullImage = featuredImageDialog.querySelector('img');
  const closeButton = featuredImageDialog.querySelector('button');
  featuredImageLink.setAttribute('aria-haspopup', 'dialog');

  featuredImageLink.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    fullImage.alt = featuredImageLink.querySelector('img').alt;
    fullImage.src = featuredImageLink.href;
    featuredImageDialog.showModal();
  });

  closeButton.addEventListener('click', () => featuredImageDialog.close());
  featuredImageDialog.addEventListener('click', (event) => {
    if (event.target === featuredImageDialog) featuredImageDialog.close();
  });
  featuredImageDialog.addEventListener('close', () => featuredImageLink.focus());
}

rankedMagazineBindFeaturedImage(document);
document.addEventListener('ranked-magazine:article-added', (event) => rankedMagazineBindFeaturedImage(event.detail));
