# Changelog

User-facing changes to Ranked Magazine are listed here by version.

## 0.1.47 · 2026-12-29

Includes the changes from the 0.1.46 development builds.

- Keep the sidebar table of contents in sync with the current article while scrolling in either direction.
- Added a full-width featured image option for posts, pages and custom post types. The default layout still wraps text around the image.
- Fixed broken article previews after image format conversions and retried missing previews using the linked original.
- Preserved PNG logo transparency in the footer by using the original image.
- Removed repeated post titles from the article HTML and lowered other article headings from H1 to H2.
- Removed duplicate featured images from the post body while keeping captions and other photos.
- Images linked to image files now open in the lightbox by default, even without a featured image.
- Replaced legacy image attachment-page links with file links and removed linked copies of the featured image.
- Limited compact header logos to their intended size independently of full header logo styles.
- Displayed header menu items in uppercase in both desktop and mobile navigation.

## [0.1.45][release-0145] · 2026-12-14

- Fixed WP SyntaxHighlighter in continuously loaded articles, including when the opening article has no code.
- Fixed article text-size controls in continuously loaded articles and kept the controls in sync across the reading stream.
- Added a directly editable HEX field next to the accent color picker in theme settings.
- Preserved PNG logo transparency by using the original image in both header layouts.

[Compare 0.1.44 and 0.1.45][compare-0145].

## [0.1.44][release-0144] · 2026-12-14

- Added an optional continuous reading mode with a limit of 20, 40, 60, 80, or 100 additional articles. It preloads the next article at about 80% of a long story, keeps the reader's scroll position, and updates the browser address as readers move between stories.
- Continuous reading replaces the related news section. A button opens each article's discussion on its own page.
- Added a compact header that appears when scrolling upward and hides when scrolling downward. It shows a smaller logo or the full site name on the left and responsive navigation on the right.
- Refined mobile article controls. The date and reading time stack beside the header buttons, social links appear as a single row of icons, and the discussion button spans the full width.

[Compare 0.1.43 and 0.1.44][compare-0144].

## [0.1.43][release-0143] · 2026-12-14

- Added update checks for stable GitHub releases through WordPress 6.1 or later. Site administrators can enable background updates in the theme details.
- Updates install into the existing `ranked-magazine` directory. The theme rejects packages with an unexpected root directory, including GitHub source archives that use a `-main` suffix.
- Added an installable `ranked-magazine.zip` to the GitHub release.

[Compare 0.1.42 and 0.1.43][compare-0143].

## [0.1.42][source-0142] · 2026-12-14

First version published in this repository. It includes the editorial homepage, archives with paginated and on-demand loading, light and dark modes, article reading tools, configurable sidebars, media previews, structured data, and Ukrainian and Russian translations.

[release-0145]: https://github.com/nmskvideo-dot/ranked-magazine/releases/tag/v0.1.45
[compare-0145]: https://github.com/nmskvideo-dot/ranked-magazine/compare/v0.1.44...v0.1.45
[release-0144]: https://github.com/nmskvideo-dot/ranked-magazine/releases/tag/v0.1.44
[compare-0144]: https://github.com/nmskvideo-dot/ranked-magazine/compare/v0.1.43...v0.1.44
[release-0143]: https://github.com/nmskvideo-dot/ranked-magazine/releases/tag/v0.1.43
[compare-0143]: https://github.com/nmskvideo-dot/ranked-magazine/compare/4cf2af137837c1ad091bbfdce4e43d8b1bf4fd72...v0.1.43
[source-0142]: https://github.com/nmskvideo-dot/ranked-magazine/tree/4cf2af137837c1ad091bbfdce4e43d8b1bf4fd72
