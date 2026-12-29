(() => {
  const placeholder = window.rankedMagazineImageFallback;
  if (!placeholder) return;

  const images = '.ph-img, .magazine-content img';
  const videoPreviews = '.magazine-youtube img, .magazine-file-video img';

  function recoverImage(image) {
    if (!(image instanceof HTMLImageElement) || !image.matches(images) || image.matches(videoPreviews)) return;
    if (image.getAttribute('src') === placeholder) return;

    const picture = image.parentElement;
    if (picture?.matches('picture')) {
      picture.querySelectorAll(':scope > source').forEach((source) => source.remove());
    }

    const original = image.closest('a[data-magazine-attachment-image][href]');
    const retry = original && /^https?:$/.test(original.protocol) &&
      original.href !== image.src && original.href !== image.currentSrc;
    for (const attribute of ['srcset', 'sizes', 'data-src', 'data-srcset', 'data-sizes', 'data-lazy-src', 'data-lazy-srcset']) {
      image.removeAttribute(attribute);
    }
    image.src = retry ? original.href : placeholder;
  }

  document.addEventListener('error', (event) => recoverImage(event.target), true);
  document.querySelectorAll(images).forEach((image) => {
    const hasSource = image.currentSrc || image.getAttribute('src') || image.getAttribute('srcset');
    if (hasSource && image.complete && !image.naturalWidth) recoverImage(image);
  });
})();
