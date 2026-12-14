(() => {
  const placeholder = window.rankedMagazineImageFallback;
  if (!placeholder) return;

  const images = '.ph-img, .magazine-content img, .magazine-lightbox > img';
  const videoPreviews = '.magazine-youtube img, .magazine-file-video img';

  function showPlaceholder(image) {
    if (!(image instanceof HTMLImageElement) || !image.matches(images) || image.matches(videoPreviews)) return;
    if (image.getAttribute('src') === placeholder) return;

    const picture = image.parentElement;
    if (picture?.matches('picture')) {
      picture.querySelectorAll(':scope > source').forEach((source) => source.remove());
    }

    for (const attribute of ['srcset', 'sizes', 'data-src', 'data-srcset', 'data-sizes']) {
      image.removeAttribute(attribute);
    }
    image.src = placeholder;
  }

  document.addEventListener('error', (event) => showPlaceholder(event.target), true);
  document.querySelectorAll(images).forEach((image) => {
    const hasSource = image.currentSrc || image.getAttribute('src') || image.getAttribute('srcset');
    if (hasSource && image.complete && !image.naturalWidth) showPlaceholder(image);
  });
})();
