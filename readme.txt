=== PI Smart Header ===
Contributors: playinteractive
Tags: header, sticky header, auto hide header, scroll, elementor
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control how your header behaves: keep it visible, hide it on scroll down and show it again on scroll up, or let it scroll with the page.

== Description ==

PI Smart Header gives you control over how your website header behaves. Choose your theme's header and decide whether it stays visible, hides when visitors scroll down and reappears when they scroll up, or scrolls away with the page.

* **Three behaviors**: stay visible, hide on scroll down and reappear on scroll up, or scroll away with the page.
* **Different behavior on small screens**: set a breakpoint to apply a different behavior below a chosen screen width.
* **Sticky or fixed positioning**: choose the method that works best with your theme.
* **Entrance animation**: the header slides down from above after the page has loaded, avoiding layout shifts while logos and fonts are loading. Respects the visitor's reduced motion preference and can be disabled.
* **Position**: place the header over the page content or in the normal document flow. Apply the setting site-wide or override it on individual pages.
* **Dark or light header**: choose between a dark or light header style, site-wide or on individual pages. The plugin adds the corresponding classes, while your theme or custom CSS controls the actual colors of the background, text and logo.
* **Scrolled background**: optionally apply a background color with adjustable opacity and a soft shadow when the page is scrolled.
* **Section-based appearance**: add `data-header-color="dark"` or `data-header-color="light"` to your sections to automatically change the header's appearance as visitors scroll through them.
* **No layout shifts**: the header is correctly positioned from the start, preventing unwanted jumps as the page loads.
* **Light and private**: no jQuery, no external requests, no tracking.

The plugin is disabled in page builder editors and previews, as well as in the WordPress Customizer.

= Customization =

You can further customize the header with code. The "CSS guide" tab on the settings page documents the available CSS classes, custom properties, JavaScript functions and PHP filters, with practical examples.

== Installation ==

1. Upload the `pi-smart-header` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin.
3. Go to Settings > PI Smart Header. In "Header element", enter your header's CSS selector, for example `.site-header`. The default is `.pi-smart-header`. If your header doesn't have a matching class, add `pi-smart-header` to it.
4. Optional: choose a different position or color scheme for individual pages from the PI Smart Header box in the page editor.

== Frequently Asked Questions ==

= How do I find the CSS class of my header? =

Right-click the header in your browser and choose Inspect. Find the `class` attribute on the outermost header element. Enter its value in the settings, with a dot in front, for example `.site-header`. In Elementor, you can also add `pi-smart-header` to the CSS Classes field of your header container.

= Which header does the plugin act on? =

The plugin applies to all elements matching the CSS selector configured in the settings. If your site has two headers (for example, one for desktop and one for mobile), list both: `.header-desktop, .header-mobile`.

= The header does not hide or stick. =

Make sure the selector matches the outermost header element. The Sticky positioning method (in the Advanced section) requires the header not to be constrained by a parent container with its own height or `overflow: hidden`. If these conditions cannot be met, use the Fixed positioning method instead.

= How do I turn off the entrance? =

Uncheck "Entrance" in the settings. The entrance animation is also automatically disabled for visitors who have enabled reduced motion in their system settings.

= Can I change the speed of the entrance? =

Yes, from your CSS: `:root { --pish-enter-duration: .7s; --pish-enter-easing: ease-out; }`.

= The scrolling background does not show. =

Your theme or page builder may apply a background to the header, or to an element inside it, that overrides the plugin's styles. Remove that background or customize the `.pish--scrolled` class in your CSS.

= Does it work with Elementor? =

Yes. The plugin's behavior is disabled in the Elementor editor and preview, so it won't interfere with your editing experience.

= What happens to my settings if I delete the plugin? =

Your settings are preserved when you delete the plugin, unless you enable the corresponding option in the Advanced settings to remove them during uninstallation.

== Screenshots ==

1. The header reappears as soon as the visitor scrolls up, with an optional background.
2. Configure the header's behavior and appearance.
3. Fine-tune positioning and scroll sensitivity.
4. Change position and colors on individual pages.

== Changelog ==

= 1.0.0 =
* First public release.
