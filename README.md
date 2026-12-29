# Ranked Magazine

Ranked Magazine is a classic WordPress theme for news sites and editorial publications. It pairs a lead story with a chronological news homepage and gives readers control over color mode and article text size.

![Ranked Magazine homepage preview](screenshot.png)

## Installation

Requires WordPress and PHP 7.4 or later. The theme ships with its CSS, JavaScript, and translations, so there is no build step.

1. Download the repository and extract it. Rename the extracted directory to `ranked-magazine` if needed.
2. Copy the directory to `wp-content/themes/`. The theme's stylesheet should be at `wp-content/themes/ranked-magazine/style.css`.
3. In WordPress, open **Appearance → Themes** and activate **Ranked Magazine**. You can also zip the `ranked-magazine` directory and upload it through **Appearance → Themes → Add New → Upload Theme**.
4. Publish a few posts with featured images to populate the homepage. To select a lead story, open a post and use its **Featured story** panel.

## Changelog

### 0.1.47

- Synchronized the sidebar table of contents with the active article when scrolling in either direction.
- Added a full-width featured image option for posts, pages and custom post types.
- Restored article previews after image format conversions and added a fallback to the original image.

- Preserved transparent PNG logos in the footer.
- Removed duplicate title headings and converted other H1 headings inside posts to H2.
- Removed duplicate featured images from the post body without removing captions or other photos.
- Images linked to image files open in the lightbox by default on posts, pages and custom post types.
- Redirected legacy image attachment links to their files and removed linked copies of featured images.
- Kept compact header logos small when the full header has a custom logo size.
- Displayed header menu items in uppercase.

### 0.1.45

- Fixed WP SyntaxHighlighter and text-size controls in articles loaded by continuous reading.
- Added a HEX input next to the accent color picker.
- Preserved transparent PNG logos in both header layouts.

### 0.1.44

- Added continuous reading with a choice of 20, 40, 60, 80, or 100 additional articles. The next story preloads near the end of long articles, and the browser address follows the story being read.
- Moved each discussion to its own page, accessible from the article's comments button.
- Added a compact header that appears when scrolling up. It keeps the full site name visible and switches to a menu button on mobile.
- Refined mobile article controls. The date and reading time stack, social icons fit in one row, and the comments button spans the full width.

### 0.1.43

- Added WordPress update checks for stable GitHub releases and support for WordPress background updates.
- Updates use a dedicated ZIP that installs into the existing `ranked-magazine` directory.

### 0.1.42

- First version published on GitHub. It includes the editorial homepage, news archives, light and dark modes, article reading tools, and Ukrainian and Russian translations.

See [CHANGELOG.md](CHANGELOG.md) for the full history and version comparisons.

## Updates

Find installation packages on [GitHub Releases](https://github.com/nmskvideo-dot/ranked-magazine/releases).

On WordPress 6.1 or later, the active theme checks this repository's latest stable GitHub release through the standard WordPress update screen. Install an available update under **Dashboard → Updates**, or select **Enable auto-updates** in the theme details under **Appearance → Themes**.

The update installs into `wp-content/themes/ranked-magazine/`. Use the `ranked-magazine.zip` release asset for installation. GitHub's automatically generated source ZIP uses a different folder name.

### Publishing a release

1. Bump `Version` in `style.css`, record the changes in `CHANGELOG.md` and the README summary, and tag the commit with the matching version, such as `v0.1.43`.
2. From the repository root, create the ZIP from that tag. The prefix puts every file under the existing WordPress theme directory.

   ```sh
   git archive --format=zip --prefix=ranked-magazine/ --output=../ranked-magazine.zip v0.1.43
   ```

3. Create a GitHub release for that tag, copy that version's entry from `CHANGELOG.md` into the release notes, attach `ranked-magazine.zip`, and publish it as the latest stable release.

## Configuration

| Where | What you can set up |
| --- | --- |
| **Appearance → Ranked Magazine → Appearance** | Accent color, default light or dark mode, a logo for each mode, header logo width, font pair, homepage headline length, photo treatment, and sidebar widgets. Color photos are the default. The photo setting also applies to related news. |
| **Appearance → Ranked Magazine → Advertising** | Ad placements below the title, after a chosen paragraph, and below the article. Each placement supports a delay after publication. Site-wide HTML snippets can be added in the head or footer. |
| **Appearance → Customize → Sidebar layout** | Set the sidebar to left, right, or hidden independently for posts and pages. |
| **Appearance → Menus** | Assign a primary, footer, or bottom footer menu. The primary menu switches to a mobile toggle when the items stop fitting on a single line. |
| **Appearance → Widgets** | Arrange the story sidebar and the three footer widget columns. |
| **Settings → General** | Set the site name, tagline, and language. The theme includes Ukrainian and Russian translations. |

The footer can display the site description and a custom copyright line. Use `{year}` in the copyright text to insert the current year automatically.

## Reading experience

- The homepage groups recent stories into editorial sections. Older stories and archives offer numbered pagination and a **Load more** button.
- Article pages include estimated reading time, resizable article text, social sharing, and related stories. The sidebar can build a table of contents from H2 and H3 headings when they are present.
- Enable **Continuous reading** under **Appearance → Ranked Magazine** to load older articles as readers scroll. Choose a limit between 20 and 100 additional articles. The address and sidebar table of contents follow the article being read, and each article links to its own discussion page.
- YouTube embeds load the player when a reader clicks the preview. Uploaded videos can open in a modal player. Featured images and images linked to image files open at full size in a lightbox. Enable the full-width featured image under **Appearance → Ranked Magazine** to display it above the text.
- Individual posts include `NewsArticle` structured data. Video metadata is included as `VideoObject` when available. The theme uses existing WordPress image sizes.

## Caching and optimization

Critical CSS is off by default. If you enable it, you can use the bundled rules or enter your own in the theme settings. If a cache or optimization plugin already manages critical CSS or defers stylesheets, leave the theme option off and clear the plugin cache after changing CSS settings.
