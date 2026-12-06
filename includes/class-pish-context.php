<?php
/**
 * Context: resolves the post ID whose header settings apply to the current request.
 *
 * @package PI_Smart_Header
 */

if (!defined('ABSPATH')) exit;

final class PISH_Context {
  /** @var int|null Cached ID for the current request. */
  private static $id = null;

  /**
   * ID of the current context. Supports Singular, Blog Page, WooCommerce shop/archives and
   * Elementor Theme Builder Templates (Archives, Search, 404). Result is cached per request.
   *
   * @return int 0 when no specific context applies (defaults are used).
   */
  public static function get_id() {
    if (null !== self::$id) {
      return self::$id;
    }

    $id = self::resolve();
    /**
     * Filters the post ID used to read the header type/position meta.
     *
     * @param int $id Resolved ID (0 = none).
     */
    $id = max(0, (int) apply_filters('pish_current_id', $id));

    // Cache only once the main query is parsed, so an early call can never freeze a wrong value.
    if (did_action('wp')) {
      self::$id = $id;
    }
    return $id;
  }

  /**
   * Clears the cached value (useful in tests or after switch_to_blog()).
   */
  public static function reset() {
    self::$id = null;
  }

  private static function resolve() {
    if (is_singular()) {
      return (int) get_queried_object_id();
    }
    if (is_home()) {
      return (int) get_option('page_for_posts');
    }

    // WooCommerce shop page and product archives use the settings of the Shop page.
    if (function_exists('is_shop') && function_exists('wc_get_page_id')) {
      if (is_shop() || (function_exists('is_product_taxonomy') && is_product_taxonomy())) {
        $shop_id = (int) wc_get_page_id('shop');
        if ($shop_id > 0) {
          return $shop_id;
        }
      }
    }

    // Handle Elementor Archive/Search/404 templates
    if (class_exists('\ElementorPro\Modules\ThemeBuilder\Module')) {
      try {
        $module = \ElementorPro\Modules\ThemeBuilder\Module::instance();
        $locations = ['archive', 'search', 'error_404', 'single'];
        foreach ($locations as $location) {
          $documents = $module->get_conditions_manager()->get_documents_for_location($location);
          if (!empty($documents)) {
            return (int) key($documents);
          }
        }
      } catch (\Throwable $e) {
        // Elementor internals changed or are unavailable: fall back to defaults.
        return 0;
      }
    }
    return 0;
  }
}
