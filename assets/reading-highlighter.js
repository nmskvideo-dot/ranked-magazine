(() => {
  const pending = new Map();
  const brushes = window.rankedMagazineBrushes || {};

  function hasBrush(engine, alias) {
    return Object.values(engine.brushes).some((brush) => brush.aliases?.includes(alias));
  }

  function loadBrush(engine, alias) {
    if (hasBrush(engine, alias)) return Promise.resolve(true);
    const url = Object.hasOwn(brushes, alias) ? brushes[alias] : null;
    if (!url) return Promise.resolve(false);

    if (!pending.has(url)) {
      const request = new Promise((resolve) => {
        const script = document.createElement('script');
        script.src = url;
        script.addEventListener('load', () => {
          engine.vars.discoveredBrushes = null;
          resolve(true);
        }, { once: true });
        script.addEventListener('error', () => resolve(false), { once: true });
        document.head.append(script);
      });
      pending.set(url, request);
    }
    return pending.get(url).then((loaded) => loaded && hasBrush(engine, alias));
  }

  document.addEventListener('ranked-magazine:article-added', async (event) => {
    const engine = window.SyntaxHighlighter;
    if (typeof engine?.highlight !== 'function' || !engine.brushes) return;

    for (const block of event.detail.querySelectorAll('pre[class*="brush"]')) {
      const alias = /\bbrush\s*:\s*['"]?([\w-]+)/i.exec(block.className)?.[1];
      if (!alias || !(await loadBrush(engine, alias)) || !block.isConnected) continue;

      // SyntaxHighlighter 2.x otherwise scans script-based snippets in the whole document.
      const useScriptTags = engine.config.useScriptTags;
      engine.config.useScriptTags = false;
      try {
        engine.highlight({}, block);
      } catch {
        // Keep the source readable if the configured brush cannot render the block.
      } finally {
        engine.config.useScriptTags = useScriptTags;
      }
    }
  });
})();
