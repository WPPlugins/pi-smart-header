<?php
/**
 * Uninstall routine. Runs only when the plugin is deleted from the Plugins screen.
 *
 * Data is removed only if the administrator enabled "Remove data on uninstall" in the settings,
 * so that deleting and re-installing the plugin never silently wipes per-page header choices.
 *
 * @package PI_Smart_Header
 */

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

$pish_cleanup = static function () {
  $opts = get_option('pish_options', []);
  if (!is_array($opts) || empty($opts['delete_on_uninstall'])) {
    return;
  }

  delete_option('pish_options');
  delete_option('pish_db_version');

  // Removes the meta from all posts, including revisions and Elementor templates.
  delete_post_meta_by_key('_pish_header_type');
  delete_post_meta_by_key('_pish_header_position');
};

if (is_multisite()) {
  $pish_sites = get_sites(['fields' => 'ids', 'number' => 0]);
  foreach ($pish_sites as $pish_site_id) {
    switch_to_blog($pish_site_id);
    $pish_cleanup();
    restore_current_blog();
  }
} else {
  $pish_cleanup();
}
