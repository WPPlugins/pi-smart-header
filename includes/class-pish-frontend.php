<?php
/**
 * Frontend: critical CSS, assets, JS configuration and body classes.
 *
 * @package PI_Smart_Header
 */

if (!defined('ABSPATH')) exit;

final class PISH_Frontend {
  const STYLE_HANDLE    = 'pi-smart-header';
  const CRITICAL_HANDLE = 'pi-smart-header-critical';
  const SCRIPT_HANDLE   = 'pi-smart-header';

  public static function init() {
    add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue']);
    add_filter('body_class', [__CLASS__, 'body_class']);
  }

  /** Plugin version plus file time, so a browser never keeps an outdated copy of a changed file. */
  public static function asset_version($file) {
    return PISH_VERSION . '.' . (int) filemtime(PISH_PATH . 'assets/' . $file);
  }

  /**
   * The plugin stays inactive inside builders' editing previews, where it would alter the layout being edited.
   *
   * @return bool
   */
  public static function is_disabled() {
    $disabled = false;

    if (function_exists('is_customize_preview') && is_customize_preview()) {
      $disabled = true;
    } elseif (class_exists('\Elementor\Plugin') && isset(\Elementor\Plugin::$instance->preview)) {
      try {
        if (\Elementor\Plugin::$instance->preview->is_preview_mode()) {
          $disabled = true;
        }
      } catch (\Throwable $e) {
        // Ignore: treat as not in preview.
      }
    }

    /**
     * Filters whether the plugin is disabled for the current request.
     *
     * @param bool $disabled Current state.
     */
    return (bool) apply_filters('pish_is_disabled', $disabled);
  }

  /**
   * CSS position of a header for a given mode. This mapping is mirrored by the JS (resolvePosition).
   *
   * @param string $mode    always|autohide|static
   * @param string $method  sticky|fixed
   * @param bool   $is_over True for overlay headers.
   * @return string absolute|relative|fixed|sticky
   */
  public static function resolve_position($mode, $method, $is_over) {
    if ('static' === $mode) {
      return $is_over ? 'absolute' : 'relative';
    }
    return ($is_over || 'fixed' === $method) ? 'fixed' : 'sticky';
  }

  /**
   * Position used by the critical CSS, i.e. before the JS runs.
   * A non-overlay "fixed" header leaves the document flow: the JS creates the spacer and switches the
   * position in the same task, so until then the header stays in the flow (no layout shift).
   */
  public static function critical_position($mode, $method, $is_over) {
    $position = self::resolve_position($mode, $method, $is_over);
    if ('fixed' === $position && !$is_over) {
      return 'sticky';
    }
    return $position;
  }

  /**
   * Declarations block for a position. Every property is always set so a media query can fully override another.
   */
  public static function declarations($position) {
    if ('relative' === $position) {
      return 'position:relative;top:auto;left:auto;right:auto;width:auto;z-index:var(--pish-z)';
    }
    return 'position:' . $position . ';top:var(--pish-top);left:0;right:0;width:100%;z-index:var(--pish-z)';
  }

  public static function get_z_index() {
    return (int) apply_filters('pish_z_index', 9999);
  }

  /**
   * Validated selector (legacy stored values are re-validated here).
   */
  public static function get_selector(array $opt) {
    $selector = PISH_Options::sanitize_selector($opt['selector']);
    if ('' === $selector) {
      $defaults = PISH_Options::defaults();
      $selector = $defaults['selector'];
    }
    return $selector;
  }

  /**
   * Builds the critical CSS string. It mirrors the positioning logic of the JS for mode, method and
   * below-width mode, so the first paint already matches the final state.
   *
   * @return string
   */
  public static function get_critical_css() {
    $opt      = PISH_Options::get();
    $selector = self::get_selector($opt);
    $offset   = (int) $opt['offset_top'];
    $z        = self::get_z_index();
    $is_over  = ('over' === PISH_Metabox::get_position(PISH_Context::get_id()));
    $method   = $opt['method'];
    $mode     = $opt['mode'];
    $below    = ('inherit' === $opt['below_mode']) ? $mode : $opt['below_mode'];
    $width    = (int) $opt['below_width'];

    $desktop  = self::critical_position($mode, $method, $is_over);
    $small    = self::critical_position($below, $method, $is_over);

    $css  = ':root{--pish-offset:' . $offset . 'px;--pish-top:var(--pish-offset);--pish-z:' . $z . "}\n";
    // The WordPress admin bar is fixed only above 600px; its height is exposed by core as --wp-admin--admin-bar--height.
    $css .= '@media (min-width:601px){body.admin-bar{--pish-top:calc(var(--pish-offset) + var(--wp-admin--admin-bar--height,32px))}}' . "\n";
    // The prefix makes these rules win over the single-class rules of page builders (Elementor sets
    // "position:relative" on its containers), which would keep the header in the flow until the JS runs.
    $target = ':root body :is(' . $selector . ')';
    $css .= $target . '{' . self::declarations($desktop) . "}\n";
    if ($desktop !== $small) {
      $css .= '@media (max-width:' . $width . 'px){' . $target . '{' . self::declarations($small) . "}}\n";
    }
    $css .= "html.pish-preinit .pish{transition:none!important}\n";

    if (!empty($opt['entrance'])) {
      $css .= self::get_entrance_css($selector);
    }

    return $css;
  }

  /**
   * CSS of the page-load entrance (the header slides in from above). It is part of the critical CSS, so it applies
   * from the very first paint: the header is already out of view then, which means no flash.
   *
   * How it stays stable whatever the site does:
   *  - One animation with a delay and "backwards" fill: during the delay the header is held out of view. The delay
   *    (--pish-enter-wait) is only a ceiling: the JS ends the wait as soon as the page has finished loading, so
   *    the header never slides in while its own size (logo, fonts) is still changing. Without JS, the CSS alone
   *    brings the header in when the ceiling is reached.
   *  - The starting distance is a percentage of the header height, which hides the header whatever that height is.
   *    The JS replaces it with a fixed value (--pish-enter-from) the moment the slide begins, so a later size
   *    change cannot move the header while it slides.
   *  - The rule only applies until html gets the "pish-ready" class (set by the JS once the entrance is over),
   *    so a header that is shown later (e.g. the tablet header after a resize) never replays it.
   *  - :is() keeps any valid selector list working and, being forgiving, never invalidates the rule.
   * The hidden position mirrors .pish--hidden in assets/pi-smart-header.css: keep the two in sync. It cannot be
   * stored in a custom property on :root, because --pish-top is redefined on body.admin-bar.
   * Theme overrides: --pish-enter-duration, --pish-enter-easing, --pish-enter-wait.
   *
   * @param string $selector Validated header selector.
   * @return string
   */
  public static function get_entrance_css($selector) {
    $hidden = 'calc(-100% - var(--pish-top,0px) - var(--pish-hide-extra,24px))';
    $target = 'html:not(.pish-ready) :is(' . $selector . ')';

    $css  = '@keyframes pish-enter{from{transform:translateY(var(--pish-enter-from,' . $hidden . '))}to{transform:none}}' . "\n";
    $css .= $target . '{animation:pish-enter var(--pish-enter-duration,.4s) var(--pish-enter-easing,ease-in-out) var(--pish-enter-wait,1s) backwards}' . "\n";
    $css .= '@media (prefers-reduced-motion:reduce){' . $target . '{animation:none}}' . "\n";
    // No transform transition while entering: Firefox can start one in the middle of the animation, which then shows
    // after it as a second slide.
    $css .= 'html:not(.pish-ready) .pish.pish{transition:background-color .3s ease,box-shadow .3s ease}' . "\n";

    return $css;
  }

  /**
   * CSS of the optional background and shadow shown once the page is scrolled. The repeated class makes the rules
   * win over the usual builder rules that give the header its own background.
   *
   * @param array $opt Plugin options.
   * @return string Empty when both are off.
   */
  public static function get_scroll_css(array $opt) {
    $css = '';
    if (!empty($opt['scroll_bg'])) {
      $defaults = PISH_Options::defaults();
      foreach (['dark' => 'bg_dark', 'light' => 'bg_light'] as $style => $key) {
        $css .= '.pish.pish.pish--scrolled.pish-' . $style . '{background-color:'
          . self::css_color(PISH_Options::sanitize_color($opt[$key], $defaults[$key]), (int) $opt[$key . '_opacity']) . "}\n";
      }
    }
    if (!empty($opt['scroll_shadow'])) {
      $css .= ".pish.pish.pish--scrolled{box-shadow:0 2px 12px rgba(0,0,0,.15)}\n";
    }
    return $css;
  }

  /**
   * CSS value of a "#rrggbb" color with an opacity in percent.
   *
   * @param string $hex     Validated color.
   * @param int    $opacity 0-100.
   * @return string
   */
  private static function css_color($hex, $opacity) {
    if ($opacity >= 100) {
      return $hex;
    }
    list($r, $g, $b) = array_map('hexdec', str_split(substr($hex, 1), 2));
    return sprintf('rgba(%d,%d,%d,%s)', $r, $g, $b, number_format(max(0, $opacity) / 100, 2, '.', ''));
  }

  /**
   * Configuration passed to the JS (window.PISH_CONFIG). Values are typed (ints stay ints).
   *
   * @return array
   */
  public static function get_config() {
    $opt        = PISH_Options::get();
    $current_id = PISH_Context::get_id();

    $pin_selector = apply_filters('pish_pin_selector', '[aria-expanded="true"]');

    return [
      'version'        => PISH_VERSION,
      'selector'       => self::get_selector($opt),
      'mode'           => $opt['mode'],
      'method'         => $opt['method'],
      'minHideY'       => (int) $opt['min_hide_y'],
      'delta'          => (int) $opt['delta'],
      'offsetTop'      => (int) $opt['offset_top'],
      'belowWidth'     => (int) $opt['below_width'],
      'belowMode'      => $opt['below_mode'],
      'dynamicColor'   => (int) $opt['dynamic_color'],
      'colorSample'    => ((int) $opt['color_sample']) / 100,
      'entrance'       => (int) $opt['entrance'],
      'zIndex'         => self::get_z_index(),
      'pinSelector'    => is_string($pin_selector) ? $pin_selector : '',
      'headerType'     => PISH_Metabox::get_type($current_id),
      'headerPosition' => PISH_Metabox::get_position($current_id),
    ];
  }

  public static function enqueue() {
    if (self::is_disabled()) {
      return;
    }

    $dir = plugin_dir_url(PISH_FILE);
    // Critical CSS: printed inline in the head (a handle without a file), so it applies from the first paint.
    wp_register_style(self::CRITICAL_HANDLE, false, [], PISH_VERSION);
    wp_enqueue_style(self::CRITICAL_HANDLE);
    wp_add_inline_style(self::CRITICAL_HANDLE, wp_strip_all_tags(self::get_critical_css()));

    wp_enqueue_style(self::STYLE_HANDLE, $dir . 'assets/pi-smart-header.css', [], self::asset_version('pi-smart-header.css'));
    $scroll_css = self::get_scroll_css(PISH_Options::get());
    if ('' !== $scroll_css) {
      wp_add_inline_style(self::STYLE_HANDLE, $scroll_css);
    }
    wp_enqueue_script(self::SCRIPT_HANDLE, $dir . 'assets/pi-smart-header.js', [], self::asset_version('pi-smart-header.js'), true);

    // wp_json_encode keeps numbers as numbers and escapes </script>.
    wp_add_inline_script(self::SCRIPT_HANDLE, 'window.PISH_CONFIG = ' . wp_json_encode(self::get_config()) . ';', 'before');
  }

  /**
   * Body classes are always added: when no specific context applies the defaults are used,
   * which is exactly what the JS and the critical CSS assume.
   */
  public static function body_class($classes) {
    $current_id = PISH_Context::get_id();
    $classes[]  = 'pish-' . PISH_Metabox::get_type($current_id);
    $classes[]  = 'pish-' . PISH_Metabox::get_position($current_id);
    return $classes;
  }
}
