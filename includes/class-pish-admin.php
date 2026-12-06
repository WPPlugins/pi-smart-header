<?php
/**
 * Admin: settings page (Settings > PI Smart Header).
 *
 * @package PI_Smart_Header
 */

if (!defined('ABSPATH')) exit;

final class PISH_Admin {
  const CAPABILITY = 'manage_options';
  const PAGE       = 'pi-smart-header';

  public function __construct() {
    add_action('admin_init', [$this, 'register_settings']);
    add_action('admin_menu', [$this, 'add_settings_page']);
    add_action('admin_enqueue_scripts', [$this, 'enqueue']);
    add_filter('plugin_action_links_' . plugin_basename(PISH_FILE), [$this, 'add_action_links']);
  }

  /**
   * Sections of the settings page: id => title. "advanced" is shown collapsed.
   *
   * @return array
   */
  private function get_sections() {
    return [
      'behavior'   => __('Behavior', 'pi-smart-header'),
      'appearance' => __('Appearance', 'pi-smart-header'),
      'advanced'   => __('Advanced', 'pi-smart-header'),
    ];
  }

  /**
   * Field definitions: one entry per row, rendered by render_field().
   *
   * @return array
   */
  private function get_fields() {
    $mode_choices = [
      'autohide' => __('Hides on scroll down, returns on scroll up', 'pi-smart-header'),
      'always'   => __('Stays always visible', 'pi-smart-header'),
      'static'   => __('Scrolls away with the page', 'pi-smart-header'),
    ];

    return [
      'selector' => [
        'section'     => 'behavior',
        'label'       => __('Header element', 'pi-smart-header'),
        'type'        => 'text',
        'description' => __('The class or ID of your header, for example .site-header', 'pi-smart-header'),
      ],
      'mode' => [
        'section' => 'behavior',
        'label'   => __('When the page is scrolled', 'pi-smart-header'),
        'type'    => 'select',
        'choices' => $mode_choices,
      ],
      'below_mode' => [
        'section' => 'behavior',
        'label'   => __('On small screens', 'pi-smart-header'),
        'type'    => 'small_screens',
        'choices' => ['inherit' => __('Same as above', 'pi-smart-header')] + $mode_choices,
      ],
      'entrance' => [
        'section'        => 'behavior',
        'label'          => __('Entrance', 'pi-smart-header'),
        'type'           => 'checkbox',
        'checkbox_label' => __('Slide the header in from above when the page opens', 'pi-smart-header'),
      ],
      'position' => [
        'section'     => 'appearance',
        'label'       => __('Position', 'pi-smart-header'),
        'type'        => 'select',
        'choices'     => PISH_Metabox::position_labels(),
        'description' => __('Used on every page, unless a single page chooses otherwise.', 'pi-smart-header'),
      ],
      'style' => [
        'section'     => 'appearance',
        'label'       => __('Header colors', 'pi-smart-header'),
        'type'        => 'select',
        'choices'     => PISH_Metabox::style_labels(),
        'description' => __('Color text and logo in your theme or CSS.', 'pi-smart-header'),
      ],
      'scroll_bg' => [
        'section' => 'appearance',
        'label'   => __('Background while scrolling', 'pi-smart-header'),
        'type'    => 'scroll_background',
      ],
      'dynamic_color' => [
        'section'        => 'appearance',
        'label'          => __('Color by section', 'pi-smart-header'),
        'type'           => 'checkbox',
        'checkbox_label' => __('Change the header colors according to the section below it', 'pi-smart-header'),
        /* translators: keep the attribute and its values unchanged. */
        'description'    => __('Add data-header-color="light" or "dark" to your sections.', 'pi-smart-header'),
      ],
      'method' => [
        'section' => 'advanced',
        'label'   => __('Positioning method', 'pi-smart-header'),
        'type'    => 'select',
        'choices' => [
          'sticky' => __('Sticky (recommended)', 'pi-smart-header'),
          'fixed'  => __('Fixed (if Sticky does not work)', 'pi-smart-header'),
        ],
      ],
      'offset_top' => [
        'section' => 'advanced',
        'label'   => __('Distance from the top', 'pi-smart-header'),
        'type'    => 'number',
        'suffix'  => __('px', 'pi-smart-header'),
      ],
      'min_hide_y' => [
        'section' => 'advanced',
        'label'   => __('Do not hide at the start', 'pi-smart-header'),
        'type'    => 'number',
        'suffix'  => __('px from the top of the page', 'pi-smart-header'),
      ],
      'delta' => [
        'section' => 'advanced',
        'label'   => __('Sensitivity', 'pi-smart-header'),
        'type'    => 'number',
        'suffix'  => __('px of scrolling before reacting', 'pi-smart-header'),
      ],
      'color_sample' => [
        'section' => 'advanced',
        'label'   => __('Color reading point', 'pi-smart-header'),
        'type'    => 'number',
        'suffix'  => __('% of the header height (50 = center)', 'pi-smart-header'),
      ],
      'delete_on_uninstall' => [
        'section'        => 'advanced',
        'label'          => __('Uninstall', 'pi-smart-header'),
        'type'           => 'checkbox',
        'checkbox_label' => __('Delete all settings when the plugin is deleted', 'pi-smart-header'),
      ],
    ];
  }

  public function register_settings() {
    register_setting(PISH_Options::KEY, PISH_Options::KEY, [
      'type'              => 'array',
      'sanitize_callback' => [$this, 'sanitize'],
      'default'           => PISH_Options::defaults(),
    ]);

    foreach ($this->get_sections() as $section => $title) {
      add_settings_section('pish_' . $section, $title, '__return_false', self::PAGE);
    }

    foreach ($this->get_fields() as $key => $field) {
      $args = ['key' => $key, 'field' => $field];
      // Rows with more than one control label each of them on their own.
      if ('scroll_background' !== $field['type']) {
        $args['label_for'] = 'pish_' . $key;
      }
      add_settings_field($key, $field['label'], [$this, 'render_field'], self::PAGE, 'pish_' . $field['section'], $args);
    }
  }

  public function add_settings_page() {
    add_options_page(
      __('PI Smart Header', 'pi-smart-header'),
      __('PI Smart Header', 'pi-smart-header'),
      self::CAPABILITY,
      self::PAGE,
      [$this, 'render_page']
    );
  }

  public function enqueue($hook_suffix) {
    if ('settings_page_' . self::PAGE !== $hook_suffix) {
      return;
    }
    wp_enqueue_style('pi-smart-header-admin', plugin_dir_url(PISH_FILE) . 'assets/admin.css', [], PISH_Frontend::asset_version('admin.css'));
    wp_enqueue_script('pi-smart-header-admin', plugin_dir_url(PISH_FILE) . 'assets/admin.js', [], PISH_Frontend::asset_version('admin.js'), true);
  }

  public function add_action_links($links) {
    $url = admin_url('options-general.php?page=' . self::PAGE);
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'pi-smart-header') . '</a>');
    return $links;
  }

  /**
   * Tabs of the settings page: slug => label.
   *
   * @return array
   */
  private function get_tabs() {
    return [
      'settings' => __('Settings', 'pi-smart-header'),
      'classes'  => __('CSS guide', 'pi-smart-header'),
    ];
  }

  public function render_page() {
    if (!current_user_can(self::CAPABILITY)) {
      wp_die(esc_html__('You do not have permission to access this page.', 'pi-smart-header'), '', ['response' => 403]);
    }

    $tabs = $this->get_tabs();
    $tab  = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation, whitelisted below.
    if (!isset($tabs[$tab])) {
      $tab = 'settings';
    }
    ?>
    <div class="wrap pish-wrap">
      <h1 class="screen-reader-text"><?php echo esc_html(get_admin_page_title()); ?></h1>
      <hr class="wp-header-end">
      <header class="pish-header">
        <span class="pish-icon dashicons dashicons-welcome-widgets-menus" aria-hidden="true"></span>
        <span class="pish-title"><?php echo esc_html(get_admin_page_title()); ?></span>
        <span class="pish-badge">v<?php echo esc_html(PISH_VERSION); ?></span>
      </header>
      <nav class="pish-tabs" aria-label="<?php echo esc_attr__('Secondary menu', 'pi-smart-header'); ?>">
        <?php foreach ($tabs as $slug => $label) :
          $url = add_query_arg(['page' => self::PAGE, 'tab' => $slug], admin_url('options-general.php'));
          ?>
          <a href="<?php echo esc_url($url); ?>" class="pish-tab<?php echo $slug === $tab ? ' is-active' : ''; ?>"<?php echo $slug === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
      </nav>
      <?php if ('classes' === $tab) : ?>
        <?php PISH_Admin_Docs::render(); ?>
      <?php else : ?>
        <form method="post" action="options.php" class="pish-settings">
          <?php
          settings_fields(PISH_Options::KEY);
          foreach ($this->get_sections() as $section => $title) {
            $this->render_section($section, $title);
          }
          ?>
          <div class="pish-actions"><?php submit_button(null, 'primary', 'submit', false); ?></div>
        </form>
      <?php endif; ?>
      <p class="pish-credit">
        <?php
        /* translators: %s: PlayInteractive, linked to its website. */
        printf(esc_html__('Developed by %s', 'pi-smart-header'), '<a href="https://playinteractive.it" target="_blank" rel="noopener">PlayInteractive</a>');
        ?>
      </p>
    </div>
    <?php
  }

  /** One card per section; the advanced one starts collapsed. */
  private function render_section($section, $title) {
    $collapsed = 'advanced' === $section;
    echo $collapsed ? '<details class="pish-card"><summary><h2>' : '<div class="pish-card"><h2>';
    echo esc_html($title);
    echo $collapsed ? '</h2></summary>' : '</h2>';
    echo '<table class="form-table" role="presentation">';
    do_settings_fields(self::PAGE, 'pish_' . $section);
    echo '</table>';
    echo $collapsed ? '</details>' : '</div>';
  }

  /**
   * Settings API sanitize callback: delegates to PISH_Options::normalize() and reports errors.
   */
  public function sanitize($input) {
    $errors   = [];
    $previous = get_option(PISH_Options::KEY, []);
    $output   = PISH_Options::normalize($input, $previous, $errors);

    foreach ($errors as $code => $message) {
      add_settings_error(PISH_Options::KEY, 'pish_' . $code, $message, 'error');
    }
    return $output;
  }

  /**
   * Renders one row. Receives ['key' => ..., 'field' => ...] from add_settings_field().
   */
  public function render_field($args) {
    $key   = $args['key'];
    $field = $args['field'];
    $opts  = PISH_Options::get();

    switch ($field['type']) {
      case 'select':
        $this->select($key, $field['choices'], $opts[$key]);
        break;

      case 'number':
        $this->number($key, $opts[$key]);
        echo ' <label for="' . esc_attr('pish_' . $key) . '">' . esc_html($field['suffix']) . '</label>';
        break;

      case 'checkbox':
        $this->checkbox($key, $field['checkbox_label'], $opts[$key]);
        break;

      case 'small_screens':
        $this->select($key, $field['choices'], $opts[$key]);
        echo '<p><label for="pish_below_width">' . esc_html__('Screens up to this width', 'pi-smart-header') . '</label> ';
        $this->number('below_width', $opts['below_width']);
        echo ' ' . esc_html__('px', 'pi-smart-header') . '</p>';
        break;

      case 'scroll_background':
        echo '<fieldset><legend class="screen-reader-text">' . esc_html($field['label']) . '</legend>';
        $this->checkbox('scroll_bg', __('Add a background when the page is scrolled', 'pi-smart-header'), $opts['scroll_bg']);
        echo '<div class="pish-colors">';
        $this->color('bg_dark', __('Dark background', 'pi-smart-header'), $opts);
        $this->color('bg_light', __('Light background', 'pi-smart-header'), $opts);
        echo '</div>';
        $this->checkbox('scroll_shadow', __('Add a soft shadow', 'pi-smart-header'), $opts['scroll_shadow']);
        echo '</fieldset>';
        break;

      default:
        printf(
          '<input type="text" id="%1$s" name="%2$s" value="%3$s" maxlength="200" class="regular-text" />',
          esc_attr('pish_' . $key), esc_attr($this->name($key)), esc_attr($opts[$key])
        );
    }

    if (!empty($field['description'])) {
      echo '<p class="description">' . esc_html($field['description']) . '</p>';
    }
  }

  private function name($key) {
    return PISH_Options::KEY . '[' . $key . ']';
  }

  private function select($key, array $choices, $current) {
    printf('<select id="%1$s" name="%2$s">', esc_attr('pish_' . $key), esc_attr($this->name($key)));
    foreach ($choices as $value => $label) {
      printf('<option value="%1$s"%2$s>%3$s</option>', esc_attr($value), selected($current, $value, false), esc_html($label));
    }
    echo '</select>';
  }

  private function number($key, $value) {
    $ranges = PISH_Options::ranges();
    printf(
      '<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="1" class="small-text" />',
      esc_attr('pish_' . $key), esc_attr($this->name($key)), esc_attr($value), (int) $ranges[$key][0], (int) $ranges[$key][1]
    );
  }

  private function checkbox($key, $label, $value) {
    // Hidden field first: an unchecked box is still submitted (as 0), so "off" can be told apart from "missing".
    printf('<input type="hidden" name="%1$s" value="0" />', esc_attr($this->name($key)));
    printf(
      '<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
      esc_attr('pish_' . $key), esc_attr($this->name($key)), checked(1, (int) $value, false), esc_html($label)
    );
  }

  /** One background: color picker and opacity slider. */
  private function color($key, $label, array $opts) {
    $opacity = $key . '_opacity';
    echo '<div class="pish-color">';
    printf(
      '<label for="%1$s"><span class="pish-color-name">%4$s</span> <input type="color" id="%1$s" name="%2$s" value="%3$s" /></label>',
      esc_attr('pish_' . $key), esc_attr($this->name($key)), esc_attr($opts[$key]), esc_html($label)
    );
    printf(
      '<label for="%1$s">%4$s <input type="range" id="%1$s" name="%2$s" value="%3$d" min="0" max="100" step="1" /> <output for="%1$s">%3$d%%</output></label>',
      esc_attr('pish_' . $opacity), esc_attr($this->name($opacity)), (int) $opts[$opacity], esc_html__('Opacity', 'pi-smart-header')
    );
    echo '</div>';
  }
}
