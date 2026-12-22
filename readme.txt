=== Linkora – Smart Contact & Social Links ===
Contributors: layoutforge
Tags: whatsapp, contact button, social icons, floating button, click to chat
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage your contact details, social profiles, AI tools and business links in one place and show them as floating buttons, popups, bars or inline.

== Description ==

**One Plugin. Every Connection.**

Linkora keeps every way to reach you in one tidy list: chat apps, phone and email, social profiles, AI assistants, business and review profiles, and any other link you need. Fill in the channels you use, switch them on, choose how they appear and save. Linkora builds correct links for you and shows them as floating buttons, an expandable popup, a bottom or side bar, or inline icons inside your content.

Every feature described on this page works as soon as you activate the plugin. There is no account to create and nothing to unlock.

= How Linkora differs from a single-button contact plugin =

Most contact-button plugins show one chat app in one place. Linkora is a central list of all your links, and widgets that decide where each set of links appears:

* One list for contact channels, social profiles, AI assistants, business and review profiles, and your own custom links, with link builders that check each address before it can be switched on.
* As many widgets as you need. Each widget has its own links, display mode (floating icons, expandable popup, bottom or side bar, or inline), position, design and visibility rules. For example, a WhatsApp button on every page and a row of review profiles on your contact page.
* The same links can be placed in content with a shortcode, a block, a classic widget, an Elementor widget or a template tag, so a change to a link updates every place it appears.

= Channels included =

* **Contact:** WhatsApp, Telegram, imo, Phone, Email
* **Social media:** LinkedIn, Facebook, X (Twitter), Instagram, YouTube
* **AI tools:** ChatGPT, Grok, Claude, Perplexity
* **Search & business:** Google Business Profile, Google Reviews, Google Maps
* **Other platforms:** DesignRush, Clutch, GoodFirms, Trustpilot, Behance, Dribbble, GitHub, Website, External link
* **Custom platforms:** add any other service with your own name, category and icon (pasted SVG or an image from the Media Library)

Predefined platforms can be added more than once, for example two WhatsApp numbers.

= Smart link building =

* **WhatsApp:** pick a country code, type the number the way you know it (the leading 0 is removed for you) and add an optional pre-filled message. Linkora builds the `https://wa.me/` link.
* **Phone and email:** proper `tel:` and `mailto:` links, with an optional email subject.
* **Telegram:** enter a username, `@username` or a `t.me` link.
* Every link shows the exact address it will open, with a **Test** button, before you save. A link can only be switched on when its address is valid.

= Widgets =

* Create, edit, rename, disable and delete as many widgets as you need under **Linkora → Display Settings**.
* Each widget has its own ID, shown next to its name, for use in the shortcode, block, classic widget and Elementor widget.

= Display modes =

* **Expandable button:** one button that opens a popup panel or a stack of icons. On phones the popup becomes a bottom sheet.
* **Floating icons:** always visible at the edge of the screen.
* **Floating bar:** a bar along the bottom or a side of the screen. On phones it can become a full-width bar whose buttons wrap into even rows (up to 5 per row by default, adjustable from 2 to 8) instead of scrolling sideways.
* **Inline only:** links appear only where you place the shortcode, block or widget, or automatically before or after your post content.

= Position and devices =

* Bottom right, left or centre, or middle right or left, with your own offsets from the screen edge and separate offsets for phones.
* Adjustable z-index, so the buttons stay above sticky headers or cookie banners.
* Show or hide the widget on desktop, tablet and mobile. Device rules use CSS screen widths, so they work with page caching.

= Design =

* Icon styles: brand colours, one colour (filled), outline or icon only.
* Shapes: circle, rounded or square. Sizes: small, medium or large.
* Icons only or icons with labels, tooltips, background, icon, text, popup and button colours, spacing, a soft shadow and hover effects (lift, grow or glow).
* Entrance animations: fade or slide (both respect the visitor's reduced-motion setting).
* Live preview for desktop, tablet and mobile while you edit.

= Where it shows =

* The whole site, the homepage only or selected pages.

= Ways to place links in content =

* Shortcode `[linkora]` with optional attributes (see below).
* A "Linkora Links" block for the block editor.
* A classic "Linkora Links" widget.
* An Elementor widget, when Elementor is active.
* Template tags `linkora_render()` and `linkora_get_widget_html()` for theme files.

= Management tools =

* Drag-and-drop ordering (keyboard reordering is supported too), switch each link on or off, and bulk actions.
* Export your configuration as JSON and import it on another site. A backup is saved automatically before every import or reset.

= Built carefully =

* Loads its stylesheet only on pages that show Linkora, and its small script only when the expandable button needs it.
* No jQuery on the front end, no external fonts, scripts or images, and no requests to outside servers.
* Accessible: keyboard support, focus handling, screen reader labels and `prefers-reduced-motion` support.
* Translation-ready and RTL-aware.
* Every setting is sanitised when saved and escaped when shown. Pasted SVG icons are cleaned with a strict allowlist.
* Documented filters and actions for developers; the main ones are listed on **Linkora → Shortcode & Integration**.

= Privacy =

Linkora does not collect data about your visitors. It does not record clicks, does not set cookies, does not use local storage and does not contact any external server.

The links you enter (for example your phone number, email address or WhatsApp number) are stored in your WordPress options table and are shown publicly on your site, because that is their purpose. Only enter details you want visitors to see.

== Installation ==

= From your WordPress dashboard =

1. Go to **Plugins → Add New Plugin** and search for "Linkora".
2. Click **Install Now**, then **Activate**.

= Manual upload =

1. Download the plugin ZIP file.
2. Go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP file and click **Install Now**.
3. Click **Activate**.

Linkora needs WordPress 6.3 or newer and PHP 8.1 or newer.

== Configuration ==

1. Open **Linkora → Manage Links**. Fill in the channels you use, switch them on and click **Save changes**. Drag rows to change their order.
2. Open **Linkora → Display Settings**. Choose a display mode (expandable button, floating icons, floating bar or inline), a position and the links to show. The live preview updates as you change options. Click **Save changes**.
3. On the **Design** and **Visibility** tabs of the same screen, adjust the look and choose where the widget appears and on which devices.
4. Optional: click **New widget** to add another widget with its own links and display. Use the selector next to the widget name to switch between widgets.
5. Optional: open **Linkora → Settings** to add `rel="nofollow"` to website links or to choose whether data is deleted when the plugin is deleted.

== Usage ==

= Shortcode =

`[linkora]` shows your links inline. All attributes are optional:

* `layout` – `row`, `column` or `grid`.
* `display` – `icon` or `icon_label`.
* `size` – `sm`, `md` or `lg`.
* `style` – `brand`, `filled`, `outline` or `minimal`.
* `shape` – `circle`, `rounded` or `square`.
* `align` – `left`, `center` or `right`.
* `title` – a heading shown above the links.
* `category` – comma-separated categories: `contact`, `social`, `ai`, `business`, `other`.
* `links` – comma-separated link IDs, shown on **Linkora → Manage Links**.
* `id` – widget ID, shown next to the widget name. Default: your first widget.

Example: `[linkora category="social" layout="row" size="sm" title="Follow us"]`

= Block, widget and Elementor =

* **Block editor:** add the "Linkora Links" block and pick options in the sidebar.
* **Classic widgets:** add "Linkora Links" under **Appearance → Widgets**.
* **Elementor:** search for "Linkora Links" in the Elementor panel.

The full list of options and developer hooks is on **Linkora → Shortcode & Integration** and **Linkora → Documentation**.

== Frequently Asked Questions ==

= The button does not appear on my site =

Check that at least one link is switched on (a link can only be switched on when it has a valid address), that the widget is enabled, and that the visibility rules include the page you are viewing. Device rules hide the widget by screen width, so resize your browser to test them. If you use a caching plugin, clear its cache after saving.

= How do I enter a WhatsApp number? =

Pick the country code, then type the number as you would dial it locally, for example `01712 345678`. Linkora removes spaces and the leading 0. You can also type a full international number starting with `+` or `00`.

= Can I show different links in different places? =

Yes. Create one widget for each set of links. Each widget chooses its own links, display mode and pages. Shortcodes and blocks can also show their own selection: pick a widget (`id="2"`), filter by category (`category="social"`) or by link (`links="..."`).

= Does Linkora collect personal data or contact other servers? =

No. Linkora records nothing about visitors, sets no cookies and makes no external requests. See the Privacy section of this page.

= Will it slow down my site? =

Linkora loads nothing on pages where it is not shown. Where it is shown, it adds one stylesheet and, only for the expandable button, one small deferred script.

= Can I use my own icons? =

Yes. Every link can use its own SVG code or an image from the Media Library. SVG code is cleaned automatically: scripts, event handlers and external references are removed.

= Are the brand logos official? =

Brand marks come from the Simple Icons project (CC0) and generic glyphs from Lucide (ISC). LinkedIn, ChatGPT, Google Business Profile, imo, Grok, Clutch, GoodFirms and DesignRush use neutral glyphs drawn for Linkora instead of a brand mark. All trademarks belong to their owners, and their use in this plugin does not imply endorsement. You can replace any icon with your own.

= Is anything locked or time-limited? =

No. Everything described on this page works without a licence key, an account or a payment, and nothing expires.

= Can developers extend Linkora? =

Yes. Linkora has documented filters and actions, for example to add platforms, display options or visibility logic. The main ones are listed on **Linkora → Shortcode & Integration**.

= What happens to my data if I delete the plugin? =

By default your links and settings are kept, so a reinstall picks up where you left off. To remove everything, switch on **Settings → Delete all Linkora data when the plugin is deleted** before deleting the plugin. Deactivating never deletes data.

== Screenshots ==

1. Dashboard: your links by category, your widgets with their shortcodes, and the ways to place your links.
2. Manage Links: fill in, switch on and reorder your contact, social, AI and business links.
3. Display Settings: the widget selector, New widget and Delete buttons, display mode, which links to show and the screen position, with the live preview.
4. Design for the selected widget: icon style, content, shape, size, spacing and colours, with the live preview.
5. Two widgets on one site: floating social icons on the left and an expandable contact button on the right.
6. The expandable contact button opened as a popup panel.
7. A phone-only widget: full-width floating bar with ten buttons wrapping into two even rows.
8. Three widgets on one page: inline links from one widget, placed with the shortcode and the block, plus the floating social icons and the contact button from two other widgets.

== Changelog ==

= 1.0.0 =
* First public release.

== Upgrade Notice ==

= 1.0.0 =
First public release.

== Credits ==

* Developed by LayoutForge – https://layoutforge.net
* Brand icons: Simple Icons – https://simpleicons.org – CC0 1.0.
* Interface glyphs: Lucide – https://lucide.dev – ISC License.
