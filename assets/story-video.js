function rankedMagazineBindYouTubePreview(preview) {
  const thumbnail = preview.querySelector('img');
  function loadHdThumbnail() {
    if (!preview.isConnected) return;
    thumbnail.hidden = thumbnail.naturalWidth === 0;

    const hd = new Image();
    hd.alt = '';
    hd.decoding = 'async';
    hd.addEventListener('load', () => {
      // YouTube can return a small placeholder when maxres is unavailable.
      if (!preview.isConnected || hd.naturalWidth < 1280 || hd.naturalHeight < 720) return;

      if (hd.naturalWidth / hd.naturalHeight >= 1.75) {
        hd.className = 'magazine-youtube-thumb-wide';
      }
      thumbnail.replaceWith(hd);
    }, { once: true });
    hd.src = thumbnail.dataset.hdSrc;
  }

  if (thumbnail.complete) {
    loadHdThumbnail();
  } else {
    thumbnail.addEventListener('load', loadHdThumbnail, { once: true });
    thumbnail.addEventListener('error', loadHdThumbnail, { once: true });
  }

  preview.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();

    const player = document.createElement('iframe');
    player.className = 'magazine-youtube magazine-youtube-player';
    player.title = preview.dataset.playerTitle;
    player.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    player.allowFullscreen = true;
    player.referrerPolicy = 'strict-origin-when-cross-origin';
    player.src = preview.dataset.playerSrc;
    preview.replaceWith(player);
    player.focus({ preventScroll: true });
  });
}

document.querySelectorAll('.magazine-youtube-preview').forEach(rankedMagazineBindYouTubePreview);
document.addEventListener('ranked-magazine:article-added', (event) => {
  event.detail.querySelectorAll('.magazine-youtube-preview').forEach(rankedMagazineBindYouTubePreview);
});
