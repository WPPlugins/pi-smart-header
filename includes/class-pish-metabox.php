<?php
/**
 * Page header meta (type / position): whitelist helpers, registered meta, metabox, save handler.
 *
 * @package PI_Smart_Header
 */

if (!defined('ABSPATH')) exit;

final class PISH_Metabox {
  const META_TYPE     = '_pish_header_type';
  const META_POSITION = '_pish_header_position';

  const NONCE = 'pish_nonce';

  public static function init() {
    add_action('init', [__CLASS__, 'register_meta'], 20);
    add_action('add_meta_boxes', [__CLASS__, 'add_metabox']);
    add_action('save_post', [__CLASS__, 'save']);
  }

  /**
   * Post types that get the header settings box.
   *
   * @return array
   */
  public static function get_post_types() {
    $types = get_post_types(['public' => true], 'names');
    // Elementor Library, so the settings can be saved on templates.
    $types['elementor_library'] = 'elementor_library';
    $types = apply_filters('pish_post_types', $types);
    return is_array($types) ? array_values($types) : ['page', 'post', 'elementor_library'];
  }

  public static function types() {
    return PISH_Options::styles();
  }

  public static function positions() {
    return PISH_Options::positions();
  }

  /** An empty string means "use the site default". */
  public static function sanitize_type($value) {
    return (is_string($value) && in_array($value, self::types(), true)) ? $value : '';
  }

  public static function sanitize_position($value) {
    return (is_string($value) && in_array($value, self::positions(), true)) ? $value : '';
  }

  /**
   * Header style for a post: its own choice, otherwise the site default. Always one of the allowed values.
   */
  public static function get_type($post_id) {
    $value = $post_id ? self::sanitize_type(get_post_meta((int) $post_id, self::META_TYPE, true)) : '';
    if ('' !== $value) {
      return $value;
    }
    $opts     = PISH_Options::get();
    $defaults = PISH_Options::defaults();
    return in_array($opts['style'], self::types(), true) ? $opts['style'] : $defaults['style'];
  }

  public static function get_position($post_id) {
    $value = $post_id ? self::sanitize_position(get_post_meta((int) $post_id, self::META_POSITION, true)) : '';
    if ('' !== $value) {
      return $value;
    }
    $opts     = PISH_Options::get();
    $defaults = PISH_Options::defaults();
    return in_array($opts['position'], self::positions(), true) ? $opts['position'] : $defaults['position'];
  }

  public static function auth($allowed, $meta_key, $post_id, $user_id) {
    return user_can($user_id, 'edit_post', $post_id);
  }

  /**
   * Registers the meta keys so WordPress sanitizes and authorizes every write, whatever the entry point.
   */
  public static function register_meta() {
    foreach (self::get_post_types() as $post_type) {
      register_post_meta($post_type, self::META_TYPE, [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => false,
        'sanitize_callback' => [__CLASS__, 'sanitize_type'],
        'auth_callback'     => [__CLASS__, 'auth'],
      ]);
      register_post_meta($post_type, self::META_POSITION, [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => false,
        'sanitize_callback' => [__CLASS__, 'sanitize_position'],
        'auth_callback'     => [__CLASS__, 'auth'],
      ]);
    }
  }

  public static function add_metabox() {
    foreach (self::get_post_types() as $screen) {
      add_meta_box('pish_header', __('PI Smart Header', 'pi-smart-header'), [__CLASS__, 'render'], $screen, 'side', 'default');
    }
  }

  /** Labels of the header positions: value => label. */
  public static function position_labels() {
    return ['over' => __('Over the content', 'pi-smart-header'), 'top' => __('Before the content', 'pi-smart-header')];
  }

  /** Labels of the header styles: value => label. */
  public static function style_labels() {
    return [
      'dark'  => __('Dark background, light text', 'pi-smart-header'),
      'light' => __('Light background, dark text', 'pi-smart-header'),
    ];
  }

  public static function render($post) {
    wp_nonce_field(self::NONCE, self::NONCE);

    $opts      = PISH_Options::get();
    $positions = self::position_labels();
    $styles    = self::style_labels();

    $fields = [
      'pish_header_position' => [
        __('Position', 'pi-smart-header'),
        self::sanitize_position(get_post_meta($post->ID, self::META_POSITION, true)),
        /* translators: %s: name of the position chosen in the plugin settings. */
        ['' => sprintf(__('Default (%s)', 'pi-smart-header'), $positions[self::get_position(0)])] + $positions,
      ],
      'pish_header_type'     => [
        __('Header colors', 'pi-smart-header'),
        self::sanitize_type(get_post_meta($post->ID, self::META_TYPE, true)),
        /* translators: %s: name of the colors chosen in the plugin settings. */
        ['' => sprintf(_x('Default (%s)', 'colors', 'pi-smart-header'), $styles[self::get_type(0)])] + $styles,
      ],
    ];

    foreach ($fields as $name => $field) {
      list($label, $current, $choices) = $field;
      ?>
      <p>
        <label for="<?php echo esc_attr($name); ?>"><?php echo esc_html($label); ?></label><br>
        <select id="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>" class="widefat" style="box-sizing:border-box;max-width:100%">
          <?php foreach ($choices as $value => $text) : ?>
            <option value="<?php echo esc_attr($value); ?>" <?php selected($current, $value); ?>><?php echo esc_html($text); ?></option>
          <?php endforeach; ?>
        </select>
      </p>
      <?php
    }
  }

  public static function save($post_id) {
    // save_post also fires for revisions and autosaves: never write meta there.
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    if (!isset($_POST[self::NONCE])) return;
    $nonce = sanitize_text_field(wp_unslash($_POST[self::NONCE]));
    if (!wp_verify_nonce($nonce, self::NONCE)) return;

    if (!current_user_can('edit_post', $post_id)) return;
    if (!in_array(get_post_type($post_id), self::get_post_types(), true)) return;

    // Only whitelisted values are stored; anything else is ignored and the previous value is kept.
    if (isset($_POST['pish_header_type'])) {
      self::store($post_id, self::META_TYPE, sanitize_key(wp_unslash($_POST['pish_header_type'])), self::types());
    }
    if (isset($_POST['pish_header_position'])) {
      self::store($post_id, self::META_POSITION, sanitize_key(wp_unslash($_POST['pish_header_position'])), self::positions());
    }
  }

  /** "Default" (empty value) removes the page choice. */
  private static function store($post_id, $key, $value, array $allowed) {
    if ('' === $value) {
      delete_post_meta($post_id, $key);
    } elseif (in_array($value, $allowed, true)) {
      update_post_meta($post_id, $key, $value);
    }
  }
}
