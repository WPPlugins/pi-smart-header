<?php
/**
 * Options: single source of truth for defaults, limits, sanitization and upgrades.
 *
 * @package PI_Smart_Header
 */

if (!defined('ABSPATH')) exit;

final class PISH_Options {
  const KEY            = 'pish_options';
  const DB_VERSION_KEY = 'pish_db_version';

  /**
   * Default values. This is the only place where defaults are defined.
   *
   * @return array
   */
  public static function defaults() {
    return [
      'selector'            => '.pi-smart-header',
      'mode'                => 'autohide',
      'method'              => 'sticky',
      'min_hide_y'          => 120,
      'delta'               => 8,
      'offset_top'          => 0,
      'below_width'         => 768,
      'below_mode'          => 'inherit',
      'position'            => 'over',
      'style'               => 'dark',
      'scroll_bg'           => 0,
      'bg_dark'             => '#111111',
      'bg_light'            => '#ffffff',
      'bg_dark_opacity'     => 100,
      'bg_light_opacity'    => 100,
      'scroll_shadow'       => 0,
      'dynamic_color'       => 0,
      'color_sample'        => 50,
      'entrance'            => 1,
      'delete_on_uninstall' => 0,
    ];
  }

  public static function modes() {
    return ['always', 'autohide', 'static'];
  }

  public static function methods() {
    return ['sticky', 'fixed'];
  }

  public static function below_modes() {
    return ['inherit', 'always', 'autohide', 'static'];
  }

  /** Header positions: over the content (overlay) or before it. */
  public static function positions() {
    return ['over', 'top'];
  }

  /** Header styles. */
  public static function styles() {
    return ['dark', 'light'];
  }

  /**
   * A "#rrggbb" color, or the fallback.
   *
   * @param mixed  $value    Raw value.
   * @param string $fallback Returned when the value is not a valid color.
   * @return string
   */
  public static function sanitize_color($value, $fallback) {
    return (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value)) ? strtolower($value) : $fallback;
  }

  /**
   * Allowed [min, max] range for numeric options.
   *
   * @return array
   */
  public static function ranges() {
    return [
      'min_hide_y'  => [0, 5000],
      'delta'       => [0, 500],
      'offset_top'  => [-500, 500],
      'below_width' => [0, 5000],
      'color_sample' => [0, 100], // Percent of the header height used as color sampling line.
      'bg_dark_opacity'  => [0, 100],
      'bg_light_opacity' => [0, 100],
    ];
  }

  /**
   * Returns the stored options merged with defaults. Always an array with every key present.
   *
   * @return array
   */
  public static function get() {
    $stored = get_option(self::KEY, []);
    if (!is_array($stored)) {
      $stored = [];
    }
    $opts = wp_parse_args($stored, self::defaults());

    // An empty selector would produce a broken critical CSS rule: fall back to the default.
    if ('' === trim((string) $opts['selector'])) {
      $defaults         = self::defaults();
      $opts['selector'] = $defaults['selector'];
    }
    return $opts;
  }

  /**
   * Validates a CSS selector used in the critical CSS and in querySelectorAll().
   * Returns an empty string when the selector is not acceptable.
   *
   * @param mixed $value Raw value.
   * @return string
   */
  public static function sanitize_selector($value) {
    if (!is_string($value)) {
      return '';
    }
    $value = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($value)));

    if ('' === $value || strlen($value) > 200) {
      return '';
    }
    // Whitelist of characters needed by common selectors. Excludes { } ; < @ and backslashes.
    if (!preg_match('/^[A-Za-z0-9_\-\s.#,>+~\[\]=:"\'*()^$|]+$/D', $value)) {
      return '';
    }
    // No empty entry in a selector list and no dangling combinator: either one would invalidate the whole CSS rule.
    if (preg_match('/(^|,)\s*(,|$)|(^|,)\s*[>+~]|[>+~]\s*(,|$)/', $value)) {
      return '';
    }
    // Balanced brackets, parentheses and quotes.
    if (substr_count($value, '[') !== substr_count($value, ']')
      || substr_count($value, '(') !== substr_count($value, ')')
      || substr_count($value, '"') % 2 !== 0
      || substr_count($value, "'") % 2 !== 0) {
      return '';
    }
    return $value;
  }

  /**
   * Normalizes a raw option array. Pure function: it never touches the database.
   *
   * @param mixed $input    Raw input (e.g. from $_POST).
   * @param mixed $previous Previously stored options, used as fallback for the selector.
   * @param array $errors   Filled by reference with [code => message] for invalid user input.
   * @return array
   */
  public static function normalize($input, $previous = [], &$errors = []) {
    $defaults = self::defaults();
    $input    = is_array($input) ? $input : [];
    $previous = is_array($previous) ? wp_parse_args($previous, $defaults) : $defaults;
    $out      = [];

    // Selector: on invalid input keep the previous valid value, so a typo never breaks a working site.
    $fallback = self::sanitize_selector($previous['selector']);
    if ('' === $fallback) {
      $fallback = $defaults['selector'];
    }
    $selector = self::sanitize_selector(isset($input['selector']) ? $input['selector'] : '');
    if ('' === $selector) {
      if (isset($input['selector'])) {
        $errors['selector'] = __('The CSS selector is empty or contains characters that are not allowed. The previous value has been kept.', 'pi-smart-header');
      }
      $selector = $fallback;
    }
    $out['selector'] = $selector;

    // Enums (strict comparison).
    $out['mode']       = self::pick($input, 'mode', self::modes(), $defaults['mode']);
    $out['method']     = self::pick($input, 'method', self::methods(), $defaults['method']);
    $out['below_mode'] = self::pick($input, 'below_mode', self::below_modes(), $defaults['below_mode']);

    $out['position']   = self::pick($input, 'position', self::positions(), $defaults['position']);
    $out['style']      = self::pick($input, 'style', self::styles(), $defaults['style']);

    foreach (['bg_dark', 'bg_light'] as $key) {
      $out[$key] = self::sanitize_color(isset($input[$key]) ? $input[$key] : null, $defaults[$key]);
    }

    // Numbers: 0 is a valid value and is never replaced by the default.
    foreach (self::ranges() as $key => $range) {
      $out[$key] = self::clamp($input, $key, $range[0], $range[1], $defaults[$key]);
    }

    // Checkboxes.
    $out['dynamic_color']       = !empty($input['dynamic_color']) ? 1 : 0;
    $out['scroll_bg']           = !empty($input['scroll_bg']) ? 1 : 0;
    $out['scroll_shadow']       = !empty($input['scroll_shadow']) ? 1 : 0;
    $out['delete_on_uninstall'] = !empty($input['delete_on_uninstall']) ? 1 : 0;

    // Checkbox that is ON by default: a missing key keeps the default,
    // while the settings form always sends the key (hidden field), so an unchecked box is saved as 0.
    $out['entrance'] = isset($input['entrance']) ? (!empty($input['entrance']) ? 1 : 0) : (int) $defaults['entrance'];

    return $out;
  }

  private static function pick($input, $key, array $allowed, $default) {
    if (isset($input[$key]) && is_string($input[$key]) && in_array($input[$key], $allowed, true)) {
      return $input[$key];
    }
    return $default;
  }

  private static function clamp($input, $key, $min, $max, $default) {
    if (!isset($input[$key]) || !is_numeric($input[$key])) {
      return $default;
    }
    return max($min, min($max, (int) $input[$key]));
  }

  /**
   * Runs once per plugin version: adds new keys with defaults and repairs invalid stored values.
   * Hooked on init and called on activation.
   */
  public static function maybe_upgrade() {
    if (PISH_VERSION === get_option(self::DB_VERSION_KEY, '')) {
      return;
    }
    $stored = get_option(self::KEY, []);
    if (!is_array($stored)) {
      $stored = [];
    }
    update_option(self::KEY, self::normalize($stored, $stored));
    update_option(self::DB_VERSION_KEY, PISH_VERSION);
  }
}
