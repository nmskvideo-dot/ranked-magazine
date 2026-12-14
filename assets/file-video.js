function rankedMagazineBindFileVideo(card) {
  const preview = card.querySelector('.magazine-file-video-preview');
  const thumbnail = preview.querySelector('video');
  const template = card.querySelector('template');
  const dialog = card.querySelector('dialog');

  if (thumbnail) {
    function loadFrame() {
      thumbnail.addEventListener('loadedmetadata', () => {
        card.classList.toggle('is-portrait', thumbnail.videoHeight > thumbnail.videoWidth);
        if (Number.isFinite(thumbnail.duration) && thumbnail.duration > 0) {
          thumbnail.currentTime = Math.min(0.5, thumbnail.duration / 4);
        }
      }, { once: true });
      thumbnail.addEventListener('loadeddata', () => {
        if (!thumbnail.seeking) thumbnail.classList.add('is-ready');
      }, { once: true });
      thumbnail.addEventListener('seeked', () => thumbnail.classList.add('is-ready'), { once: true });
      thumbnail.preload = 'metadata';
      thumbnail.src = preview.href;
    }

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
          observer.disconnect();
          loadFrame();
        }
      }, { rootMargin: '200px' });
      observer.observe(preview);
    } else {
      loadFrame();
    }
  }

  if (typeof dialog.showModal !== 'function') return;

  preview.setAttribute('aria-haspopup', 'dialog');
  preview.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();

    const player = template.content.querySelector('video').cloneNode(true);
    dialog.append(player);
    dialog.showModal();
    player.play().catch(() => {});
    dialog.addEventListener('close', () => {
      player.pause();
      player.remove();
      preview.focus({ preventScroll: true });
    }, { once: true });
  });

  dialog.querySelector('button').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
}

document.querySelectorAll('.magazine-file-video').forEach(rankedMagazineBindFileVideo);
document.addEventListener('ranked-magazine:article-added', (event) => {
  event.detail.querySelectorAll('.magazine-file-video').forEach(rankedMagazineBindFileVideo);
});
