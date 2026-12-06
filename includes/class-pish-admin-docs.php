<?php
/**
 * Admin: "CSS classes and variables" tab (reference for theme/custom CSS).
 *
 * @package PI_Smart_Header
 */

if (!defined('ABSPATH')) exit;

final class PISH_Admin_Docs {

  /**
   * Reference data. Every row is [ name (code, not translated), where it is set, description ].
   * Add a row here and it shows up in the tab.
   *
   * @return array
   */
  public static function get_sections() {
    return [
      [
        'title' => __('Header element', 'pi-smart-header'),
        'intro' => __('Set by the JavaScript on every element matching the Header element setting. Combine them in your CSS, for example: .pish.pish--hidden or .pish.pish--scrolled.pish-dark.', 'pi-smart-header'),
        'rows'  => [
          ['.pish', __('Always', 'pi-smart-header'), __('Base class of every managed header. Use it to scope your rules, so they never match the body.', 'pi-smart-header')],
          ['.pish--visible', __('State', 'pi-smart-header'), __('The header is shown.', 'pi-smart-header')],
          ['.pish--hidden', __('State', 'pi-smart-header'), __('The header is hidden (moved out of the viewport). Only when the header is set to hide on scroll down.', 'pi-smart-header')],
          ['.pish--scrolled', __('Scroll', 'pi-smart-header'), __('The page is scrolled away from the very top. Removed when the scroll position returns to 0.', 'pi-smart-header')],
          ['.pish--scrolling', __('Scroll (temporary)', 'pi-smart-header'), __('Present only while the user is scrolling; removed about 140 ms after the last scroll event.', 'pi-smart-header')],
          ['.pish-dir-down', __('Scroll direction', 'pi-smart-header'), __('Last scroll direction is down. It stays after the scrolling stops. The direction reverses only after a movement of at least the Sensitivity setting.', 'pi-smart-header')],
          ['.pish-dir-up', __('Scroll direction', 'pi-smart-header'), __('Last scroll direction is up. It replaces .pish-dir-down and vice versa.', 'pi-smart-header')],
          ['.pish-dark', __('Color', 'pi-smart-header'), __('Dark header style. Taken from the page or site setting; changed automatically when Color by section is on.', 'pi-smart-header')],
          ['.pish-light', __('Color', 'pi-smart-header'), __('Light header style. Replaces .pish-dark and vice versa.', 'pi-smart-header')],
          ['.pish-over', __('Position', 'pi-smart-header'), __('Overlay header: it is placed over the content.', 'pi-smart-header')],
          ['.pish-top', __('Position', 'pi-smart-header'), __('The header sits above the content (not an overlay).', 'pi-smart-header')],
          ['.pish--mode-always', __('Mode', 'pi-smart-header'), __('Effective mode: always visible. Reflects the small screens setting on small screens.', 'pi-smart-header')],
          ['.pish--mode-autohide', __('Mode', 'pi-smart-header'), __('Effective mode: auto-hide on scroll down.', 'pi-smart-header')],
          ['.pish--mode-static', __('Mode', 'pi-smart-header'), __('Effective mode: static, the header scrolls with the page.', 'pi-smart-header')],
          ['.pish--method-sticky', __('Method', 'pi-smart-header'), __('Positioning method is Sticky.', 'pi-smart-header')],
          ['.pish--method-fixed', __('Method', 'pi-smart-header'), __('Positioning method is Fixed.', 'pi-smart-header')],
          ['.pish--disabled-bp', __('Breakpoint', 'pi-smart-header'), __('Auto-hide is switched off by the small screens setting.', 'pi-smart-header')],
        ],
      ],
      [
        'title' => __('Body element', 'pi-smart-header'),
        'intro' => __('Added by PHP to the body class, based on the style and position of each page (the site settings when the page has no choice of its own). The same names are also used on the header: scope your rules with .pish to target only the header.', 'pi-smart-header'),
        'rows'  => [
          ['body.pish-dark / body.pish-light', __('Page setting', 'pi-smart-header'), __('Header style of the current page. It is not updated by Color by section.', 'pi-smart-header')],
          ['body.pish-over / body.pish-top', __('Page setting', 'pi-smart-header'), __('Header position of the current page.', 'pi-smart-header')],
        ],
      ],
      [
        'title' => __('Root element (html)', 'pi-smart-header'),
        'intro' => __('Used by the plugin on the html element. Scroll classes are never set here, only on the header.', 'pi-smart-header'),
        'rows'  => [
          ['html.pish-preinit', __('Temporary', 'pi-smart-header'), __('Present for a fraction of a second at start-up: transitions are disabled so the initial state is not animated.', 'pi-smart-header')],
          ['html:not(.pish-ready)', __('Until the entrance ends', 'pi-smart-header'), __('The page-load entrance applies only while this selector matches. The class pish-ready is added to html once the entrance is over (or not needed), and it is never removed.', 'pi-smart-header')],
          ['html[data-pish-color]', __('Dynamic color', 'pi-smart-header'), __('Attribute with the current color (dark or light) detected under the sampling line. Only when Color by section is on.', 'pi-smart-header')],
        ],
      ],
      [
        'title' => __('CSS variables', 'pi-smart-header'),
        'intro' => __('Available everywhere in your CSS with var(--name).', 'pi-smart-header'),
        'rows'  => [
          ['--pish-height', __('Updated by JS', 'pi-smart-header'), __('Current height of the header in pixels. Useful for padding or scroll offsets under an overlay header.', 'pi-smart-header')],
          ['--pish-top', __('Printed by PHP', 'pi-smart-header'), __('Top offset of the header: the Distance from the top setting, plus the admin bar height when it is shown.', 'pi-smart-header')],
          ['--pish-offset', __('Printed by PHP', 'pi-smart-header'), __('The Distance from the top setting alone.', 'pi-smart-header')],
          ['--pish-z', __('Printed by PHP', 'pi-smart-header'), __('z-index of the header (filter pish_z_index).', 'pi-smart-header')],
          ['--pish-enter-duration', __('Optional, set it in your CSS', 'pi-smart-header'), __('Duration of the page-load entrance. Default .4s.', 'pi-smart-header')],
          ['--pish-enter-easing', __('Optional, set it in your CSS', 'pi-smart-header'), __('Easing of the page-load entrance. Default ease-in-out.', 'pi-smart-header')],
          ['--pish-enter-wait', __('Optional, set it in your CSS', 'pi-smart-header'), __('Longest time the header is held out of view while the page loads. Default 1s. The JavaScript ends the wait earlier, as soon as the page and its fonts are loaded.', 'pi-smart-header')],
          ['--pish-enter-from', __('Set by JS', 'pi-smart-header'), __('Starting distance of the entrance, fixed in pixels when the slide begins. Do not set it.', 'pi-smart-header')],
          ['--pish-hide-extra', __('Optional, set it in your CSS', 'pi-smart-header'), __('Extra distance used when hiding, so shadows do not peek out. Default 24px.', 'pi-smart-header')],
        ],
      ],
      [
        'title' => __('Classes and attributes for your markup', 'pi-smart-header'),
        'intro' => __('You add these to your own elements.', 'pi-smart-header'),
        'rows'  => [
          ['data-header-color="dark|light"', __('On page sections', 'pi-smart-header'), __('With Color by section on, the header takes this color while the section is under the sampling line.', 'pi-smart-header')],
          ['.pish-offset-target', __('On anchors or sections', 'pi-smart-header'), __('Applies scroll-margin-top equal to the header height, so anchor links are not covered by an overlay header.', 'pi-smart-header')],
          ['.pish-spacer', __('Created by the plugin', 'pi-smart-header'), __('Empty element inserted before a Fixed header that is not an overlay, to keep the layout in place. Do not remove it.', 'pi-smart-header')],
        ],
      ],
      [
        'title' => __('JavaScript API', 'pi-smart-header'),
        'intro' => __('Global object window.PISmartHeader.', 'pi-smart-header'),
        'rows'  => [
          ['PISmartHeader.refresh()', __('Method', 'pi-smart-header'), __('Looks again for headers and color sections. Call it after adding a header or sections with JavaScript.', 'pi-smart-header')],
          ['PISmartHeader.pin(reason)', __('Method', 'pi-smart-header'), __('Shows the header and keeps it visible until every pin is released (for example while a custom panel is open).', 'pi-smart-header')],
          ['PISmartHeader.unpin(reason)', __('Method', 'pi-smart-header'), __('Releases a pin created with the same reason.', 'pi-smart-header')],
        ],
      ],
      [
        'title' => __('PHP hooks', 'pi-smart-header'),
        'intro' => __('Filters and actions for themes and other plugins.', 'pi-smart-header'),
        'rows'  => [
          ['pish_is_disabled', __('Filter', 'pi-smart-header'), __('Return true to switch the plugin off for the current request. Receives the current state (bool).', 'pi-smart-header')],
          ['pish_z_index', __('Filter', 'pi-smart-header'), __('Changes the z-index of the header. Default 9999.', 'pi-smart-header')],
          ['pish_pin_selector', __('Filter', 'pi-smart-header'), __('CSS selector of elements that keep the header visible while they match, for example an open menu. Default [aria-expanded="true"].', 'pi-smart-header')],
          ['pish_current_id', __('Filter', 'pi-smart-header'), __('Changes the post ID used to read the per-page header settings.', 'pi-smart-header')],
          ['pish_post_types', __('Filter', 'pi-smart-header'), __('Post types that get the PI Smart Header box.', 'pi-smart-header')],
        ],
      ],
    ];
  }

  /**
   * Selector examples shown at the bottom of the tab. Code is not translated, labels are.
   *
   * @return array
   */
  public static function get_examples() {
    return [
      [__('Style the header only after the page has been scrolled', 'pi-smart-header'), ".pish.pish--scrolled {\n  background: rgba(0, 0, 0, .85);\n}"],
      [__('Dark text on the light header, only while it is visible', 'pi-smart-header'), ".pish.pish-light.pish--visible {\n  color: #111;\n}"],
      [__('Shrink the logo while scrolling down', 'pi-smart-header'), ".pish.pish-dir-down img.custom-logo {\n  transform: scale(.85);\n}"],
      [__('Slower, softer page-load entrance', 'pi-smart-header'), ":root {\n  --pish-enter-duration: .7s;\n  --pish-enter-easing: cubic-bezier(.22, 1, .36, 1);\n}"],
      [__('Leave room for an overlay header', 'pi-smart-header'), ".my-first-section {\n  padding-top: var(--pish-height);\n}"],
    ];
  }

  public static function render() {
    ?>
    <div class="pish-docs">
      <p class="pish-intro"><?php esc_html_e('Reference of everything the plugin adds to the page. Use it to style the header in your theme or custom CSS according to the scroll state.', 'pi-smart-header'); ?></p>

      <?php foreach (self::get_sections() as $section) : ?>
        <div class="pish-card">
        <h2><?php echo esc_html($section['title']); ?></h2>
        <?php if (!empty($section['intro'])) : ?>
          <p class="description"><?php echo esc_html($section['intro']); ?></p>
        <?php endif; ?>
        <div class="pish-docs-table">
        <table class="widefat striped">
          <thead>
            <tr>
              <th scope="col"><?php esc_html_e('Name', 'pi-smart-header'); ?></th>
              <th scope="col"><?php esc_html_e('Set', 'pi-smart-header'); ?></th>
              <th scope="col"><?php esc_html_e('Description', 'pi-smart-header'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($section['rows'] as $row) : ?>
              <tr>
                <td><code><?php echo esc_html($row[0]); ?></code></td>
                <td><?php echo esc_html($row[1]); ?></td>
                <td><?php echo esc_html($row[2]); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        </div>
      <?php endforeach; ?>

      <div class="pish-card">
      <h2><?php esc_html_e('Examples', 'pi-smart-header'); ?></h2>
      <?php foreach (self::get_examples() as $example) : ?>
        <p><strong><?php echo esc_html($example[0]); ?></strong></p>
        <pre><code><?php echo esc_html($example[1]); ?></code></pre>
      <?php endforeach; ?>
      </div>
    </div>
    <?php
  }
}
