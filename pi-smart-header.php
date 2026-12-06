<?php
/**
 * Plugin Name: PI Smart Header
 * Description: Smart header for any theme: sticky, hide on scroll down, color change by section and a smooth page-load entrance.
 * Version: 1.0.0
 * Author: PlayInteractive
 * Author URI: https://playinteractive.it
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: pi-smart-header
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('PISH_VERSION', '1.0.0');
define('PISH_FILE', __FILE__);
define('PISH_PATH', plugin_dir_path(__FILE__));

require_once PISH_PATH . 'includes/class-pish-options.php';
require_once PISH_PATH . 'includes/class-pish-metabox.php';
require_once PISH_PATH . 'includes/class-pish-context.php';
require_once PISH_PATH . 'includes/class-pish-frontend.php';
if (is_admin()) {
  require_once PISH_PATH . 'includes/class-pish-admin-docs.php';
  require_once PISH_PATH . 'includes/class-pish-admin.php';
}

final class PISH_Plugin {
  public static function init() {
    add_action('init', ['PISH_Options', 'maybe_upgrade']);
    PISH_Metabox::init();
    PISH_Frontend::init();

    if (is_admin()) {
      new PISH_Admin();
    }
  }

  /**
   * Activation: stores the defaults (no-op if the option already exists) and runs the upgrade routine.
   * Deactivation keeps all data; removal is handled by uninstall.php, only when the administrator opted in.
   */
  public static function activate() {
    add_option(PISH_Options::KEY, PISH_Options::defaults());
    PISH_Options::maybe_upgrade();
  }
}

register_activation_hook(__FILE__, ['PISH_Plugin', 'activate']);
PISH_Plugin::init();
