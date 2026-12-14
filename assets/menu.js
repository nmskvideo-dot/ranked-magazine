document.querySelectorAll('button[aria-controls]').forEach((button) => {
  const panel = document.getElementById(button.getAttribute('aria-controls'));
  if (!panel || !['site-menu', 'site-search'].includes(panel.id)) return;

  function setExpanded(expanded) {
    panel.hidden = !expanded;
    button.setAttribute('aria-expanded', String(expanded));

    if (expanded && panel.id === 'site-search') {
      panel.querySelector('input[type="search"]').focus();
    }
  }

  button.addEventListener('click', () => {
    const expanded = panel.hidden;
    if (expanded) {
      const otherId = panel.id === 'site-menu' ? 'site-search' : 'site-menu';
      document.getElementById(otherId).hidden = true;
      document.querySelector('button[aria-controls="' + otherId + '"]').setAttribute('aria-expanded', 'false');
    }
    setExpanded(expanded);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !event.defaultPrevented && !panel.hidden) {
      event.preventDefault();
      setExpanded(false);
      button.focus();
    }
  });

  if (panel.id === 'site-search') {
    document.addEventListener('click', (event) => {
      if (!panel.hidden && !panel.contains(event.target) && !button.contains(event.target)) {
        setExpanded(false);
      }
    });
  }
});

document.querySelectorAll('nav[data-submenu-label]').forEach((nav, navIndex) => {
  const desktop = nav.classList.contains('mainnav');
  const branches = [];

  function fitDropdown(branch) {
    if (!branch.dropdown) return;
    branch.list.style.removeProperty('--rm-submenu-offset');
    const bounds = branch.list.getBoundingClientRect();
    const viewport = document.documentElement.clientWidth;
    const offset = Math.max(12 - bounds.left, 0) - Math.max(bounds.right - viewport + 12, 0);
    branch.list.style.setProperty('--rm-submenu-offset', offset + 'px');
  }

  function setOpen(branch, open) {
    branch.button.setAttribute('aria-expanded', String(open));
    branch.list.hidden = !open;
    if (open) fitDropdown(branch);
  }

  function closeBranch(branch) {
    setOpen(branch, false);
    for (const child of branches) {
      if (branch.list.contains(child.button)) setOpen(child, false);
    }
  }

  nav.querySelectorAll('.menu-item-has-children').forEach((item, index) => {
    const list = item.querySelector(':scope > .sub-menu');
    if (!list) return;
    const link = item.querySelector(':scope > a');
    const button = document.createElement('button');
    const title = link?.textContent.trim() || '';
    const branch = { item, button, list, dropdown: desktop && item.parentElement === nav.firstElementChild };

    list.id ||= 'ranked-submenu-' + navIndex + '-' + index;
    button.type = 'button';
    button.className = 'magazine-submenu-toggle';
    button.setAttribute('aria-controls', list.id);
    button.setAttribute('aria-label', nav.dataset.submenuLabel.replace('%s', () => title).trim());
    list.before(button);
    branches.push(branch);
    setOpen(branch, false);

    button.addEventListener('click', () => {
      if (!list.hidden) {
        closeBranch(branch);
        return;
      }
      for (const sibling of branches) {
        if (sibling !== branch && sibling.item.parentElement === item.parentElement && !sibling.list.hidden) {
          closeBranch(sibling);
        }
      }
      setOpen(branch, true);
    });
  });

  nav.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openList = event.target.closest('.sub-menu');
    const branch = branches.find(({ button, list }) => button === event.target && !list.hidden)
      || branches.find(({ list }) => list === openList);
    if (!branch) return;
    event.preventDefault();
    branch.button.focus();
    closeBranch(branch);
  });

  if (desktop) {
    const closeMenu = () => branches.forEach((branch) => setOpen(branch, false));
    const header = nav.parentElement;
    const menu = nav.firstElementChild;
    const burger = header.querySelector('.burger');
    const panel = document.getElementById('site-menu');

    function updateLayout() {
      const fits = menu.getBoundingClientRect().width <= nav.getBoundingClientRect().width;
      const mode = fits ? 'full' : 'compact';
      if (header.dataset.menuMode !== mode) {
        const focused = document.activeElement;
        header.dataset.menuMode = mode;
        if (fits) {
          panel.hidden = true;
          burger.setAttribute('aria-expanded', 'false');
          if (focused === burger || panel.contains(focused)) nav.querySelector('a')?.focus();
        } else {
          closeMenu();
          if (nav.contains(focused)) burger.focus();
        }
      }

      if (fits) {
        for (const branch of branches) {
          if (!branch.list.hidden) fitDropdown(branch);
        }
      }
    }

    document.addEventListener('click', (event) => {
      if (!nav.contains(event.target)) closeMenu();
    });
    nav.addEventListener('focusout', (event) => {
      if (event.relatedTarget && !nav.contains(event.relatedTarget)) closeMenu();
    });
    updateLayout();
    window.addEventListener('resize', updateLayout);
    if ('ResizeObserver' in window) {
      const observer = new ResizeObserver(updateLayout);
      observer.observe(nav);
      observer.observe(menu);
    }
  }
});

(() => {
  const backToTop = document.querySelector('.magazine-scroll-top');
  if (!backToTop) return;

  function updateVisibility() {
    const hidden = window.scrollY < 400;
    if (backToTop.hidden !== hidden) backToTop.hidden = hidden;
  }

  backToTop.addEventListener('click', (event) => {
    if (event.detail === 0) document.querySelector('.magazine-brand')?.focus({ preventScroll: true });
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
  });

  updateVisibility();
  window.addEventListener('scroll', updateVisibility, { passive: true });
  window.addEventListener('pageshow', updateVisibility);
})();
