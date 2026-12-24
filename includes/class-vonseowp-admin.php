<?php
/**
 * Admin Settings Page with Tabs
 */
if (!defined('ABSPATH')) exit;

if (false) {
    require_once dirname(__DIR__) . '/_wp_stubs.php';
}

class VonSEOWP_Admin {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));

        // Bi-directional Title & Tagline Sync
        add_action('update_option_vonseowp_settings', array($this, 'sync_options_to_wp'), 10, 3);
        add_action('update_option_blogname', array($this, 'sync_title_from_wp'), 10, 2);
        add_action('update_option_blogdescription', array($this, 'sync_tagline_from_wp'), 10, 2);
    }

    /**
     * Sync Plugin Settings to WP core (Title & Tagline)
     *
     * @param mixed  $old_value Old value.
     * @param mixed  $new_value New value.
     * @param string $option    Option name.
     */
    public function sync_options_to_wp($old_value, $new_value, string $option): void {
        if (!is_array($new_value)) return;
        
        // Sync Title
        $home_title = $new_value['home_title'] ?? '';
        if (!empty($home_title) && $home_title !== get_option('blogname')) {
            remove_action('update_option_blogname', array($this, 'sync_title_from_wp'), 10);
            update_option('blogname', $home_title);
            add_action('update_option_blogname', array($this, 'sync_title_from_wp'), 10, 2);
        }

        // Sync Tagline
        $home_desc = $new_value['home_desc'] ?? '';
        if (!empty($home_desc) && $home_desc !== get_option('blogdescription')) {
            remove_action('update_option_blogdescription', array($this, 'sync_tagline_from_wp'), 10);
            update_option('blogdescription', $home_desc);
            add_action('update_option_blogdescription', array($this, 'sync_tagline_from_wp'), 10, 2);
        }
    }

    /**
     * Sync WP Site Title (blogname) to Plugin Homepage Title
     *
     * @param mixed $old_value Old value.
     * @param mixed $new_value New value.
     */
    public function sync_title_from_wp($old_value, $new_value): void {
        $options = get_option('vonseowp_settings', array());
        if (!is_array($options)) {
            $options = array();
        }
        $current_home_title = $options['home_title'] ?? '';

        if ($current_home_title !== $new_value) {
            $options['home_title'] = $new_value;
            remove_action('update_option_vonseowp_settings', array($this, 'sync_options_to_wp'), 10);
            update_option('vonseowp_settings', $options);
            add_action('update_option_vonseowp_settings', array($this, 'sync_options_to_wp'), 10, 3);
        }
    }

    /**
     * Sync WP Tagline (blogdescription) to Plugin Homepage Description
     *
     * @param mixed $old_value Old value.
     * @param mixed $new_value New value.
     */
    public function sync_tagline_from_wp($old_value, $new_value): void {
        $options = get_option('vonseowp_settings', array());
        if (!is_array($options)) {
            $options = array();
        }
        $current_home_desc = $options['home_desc'] ?? '';

        if ($current_home_desc !== $new_value) {
            $options['home_desc'] = $new_value;
            remove_action('update_option_vonseowp_settings', array($this, 'sync_options_to_wp'), 10);
            update_option('vonseowp_settings', $options);
            add_action('update_option_vonseowp_settings', array($this, 'sync_options_to_wp'), 10, 3);
        }
    }

    public function add_menu() {
        add_menu_page(
            __('VonSEO', 'vonseo'),
            __('VonSEO', 'vonseo'),
            'manage_options',
            'vonseo',
            array($this, 'render_settings_page'),
            'dashicons-chart-area',
            80
        );
    }

    public function enqueue_assets(string $hook): void {
        if ('toplevel_page_vonseo' !== $hook) return;
        $style_version = VONSEOWP_VERSION . '.' . (string) filemtime(VONSEOWP_PATH . 'admin/css/vonseowp-admin.css');
        $script_version = VONSEOWP_VERSION . '.' . (string) filemtime(VONSEOWP_PATH . 'admin/js/vonseowp-admin.js');
        wp_enqueue_style('vonseo-admin-css', VONSEOWP_URL . 'admin/css/vonseowp-admin.css', array(), $style_version);
        wp_enqueue_script('vonseo-admin-js', VONSEOWP_URL . 'admin/js/vonseowp-admin.js', array('jquery'), $script_version, false);

        wp_localize_script('vonseo-admin-js', 'vonseowp_admin_data', array(
            'default_robots_txt' => VonSEOWP_Frontend::get_default_robots_txt(),
            'default_llms_txt' => class_exists('VonSEOWP_LLM') ? VonSEOWP_LLM::get_default_template() : '',
            'confirm_reset_robots' => __('Reset robots.txt to the default rules?', 'vonseo'),
            'confirm_reset_llm'    => __('Reset llms.txt to the default template?', 'vonseo'),
        ));
    }

    public function register_settings() {
        register_setting('vonseowp_options_group', 'vonseowp_settings', array(
            'sanitize_callback' => array($this, 'sanitize_settings')
        ));
    }

    /**
     * Sanitize plugin settings.
     *
     * @param mixed $input Raw settings input from WordPress.
     */
    public function sanitize_settings($input): array {
        // wp-admin/options.php unslashes $_POST before update_option(); this callback also re-runs on
        // first save and during core title/tagline sync, so it must never unslash again.
        $sanitized = array();
        
        if (!is_array($input)) {
            return $sanitized;
        }

        $previous = get_option('vonseowp_settings', array());
        $previous = is_array($previous) ? $previous : array();
        $sanitized['seo_post_types'] = array_key_exists('seo_post_types', $input)
            ? VonSEOWP_Content_Types::sanitize_selection($input['seo_post_types'], $previous)
            : VonSEOWP_Content_Types::get_saved($previous);
        $sanitized['seo_taxonomies'] = array_key_exists('seo_taxonomies', $input)
            ? VonSEOWP_Taxonomies::sanitize_selection($input['seo_taxonomies'], $previous)
            : VonSEOWP_Taxonomies::get_saved($previous);

        // --- General ---
        if (isset($input['separator'])) {
            $separator = sanitize_text_field($input['separator']);
            $sanitized['separator'] = in_array($separator, self::title_separators(), true) ? $separator : '-';
        }
        
        if (isset($input['home_title'])) {
            $sanitized['home_title'] = sanitize_text_field($input['home_title']);
        }

        if (isset($input['home_desc'])) {
            $sanitized['home_desc'] = sanitize_textarea_field($input['home_desc']);
        }

        if (isset($input['google_verify'])) {
            $sanitized['google_verify'] = sanitize_text_field($input['google_verify']);
        }

        if (isset($input['bing_verify'])) {
            $sanitized['bing_verify'] = sanitize_text_field($input['bing_verify']);
        }

        // --- Social ---
        if (isset($input['facebook_url'])) {
            $sanitized['facebook_url'] = esc_url_raw($input['facebook_url']);
        }

        if (isset($input['twitter_username'])) {
            $sanitized['twitter_username'] = sanitize_text_field($input['twitter_username']);
        }

        $sanitized['enable_og'] = $this->sanitize_checkbox($input, 'enable_og');

        if (isset($input['default_image'])) {
            $sanitized['default_image'] = esc_url_raw($input['default_image']);
        }

        if (isset($input['breadcrumb_separator'])) {
            $separator = sanitize_text_field($input['breadcrumb_separator']);
            $sanitized['breadcrumb_separator'] = '' !== $separator ? substr($separator, 0, 5) : '/';
        }
        // --- Sitemap ---
        $sanitized['enable_sitemap'] = $this->sanitize_checkbox($input, 'enable_sitemap');
        $sanitized['sitemap_posts'] = $this->sanitize_checkbox($input, 'sitemap_posts');
        $sanitized['sitemap_pages'] = $this->sanitize_checkbox($input, 'sitemap_pages');

        // --- Redirects ---
        $sanitized['enable_404_log'] = $this->sanitize_checkbox($input, 'enable_404_log');
        
        if (isset($input['redirects_list'])) {
            $sanitized['redirects_list'] = sanitize_textarea_field($input['redirects_list']);
        }

        // --- Local SEO ---
        if (isset($input['schema_org_type'])) {
            $sanitized['schema_org_type'] = in_array($input['schema_org_type'], array('Organization', 'Person'), true)
                ? $input['schema_org_type'] : 'Organization';
        }

        $local_fields = array('business_name', 'address', 'city', 'state', 'zip', 'country', 'phone');
        foreach ($local_fields as $field) {
            if (isset($input[$field])) {
                $sanitized[$field] = sanitize_text_field($input[$field]);
            }
        }

        // --- Image SEO ---
        $sanitized['auto_image_alt'] = $this->sanitize_checkbox($input, 'auto_image_alt');
        $sanitized['auto_image_title'] = $this->sanitize_checkbox($input, 'auto_image_title');

        // --- Advanced ---
        $sanitized['redirect_attachments'] = $this->sanitize_checkbox($input, 'redirect_attachments');
        $sanitized['enable_indexnow'] = $this->sanitize_checkbox($input, 'enable_indexnow');
        $sanitized['enable_rss_footer'] = $this->sanitize_checkbox($input, 'enable_rss_footer');

        // --- Robots.txt ---
        if (isset($input['robots_txt'])) {
            $sanitized['robots_txt'] = sanitize_textarea_field($input['robots_txt']);
        }

        // --- Search snippets and AI ---
        if (isset($input['max_snippet'])) {
            $sanitized['max_snippet'] = VonSEOWP_Frontend::sanitize_snippet_limit($input['max_snippet'], false);
        }
        $sanitized['block_google_extended'] = $this->sanitize_checkbox($input, 'block_google_extended');

        // --- TOC ---
        $sanitized['enable_toc'] = $this->sanitize_checkbox($input, 'enable_toc');
        if (isset($input['toc_title'])) {
            $sanitized['toc_title'] = sanitize_text_field($input['toc_title']);
        }
        if (isset($input['toc_position'])) {
            $sanitized['toc_position'] = sanitize_text_field($input['toc_position']);
        }
        if (isset($input['toc_min_headings'])) {
            $sanitized['toc_min_headings'] = max(1, min(10, (int) $input['toc_min_headings']));
        }

        // --- AI & LLM ---
        $sanitized['enable_llms_txt'] = $this->sanitize_checkbox($input, 'enable_llms_txt');
        if (isset($input['llms_txt_content'])) {
            $llms_txt = sanitize_textarea_field($input['llms_txt_content']);
            // Saving the default unchanged keeps it automatic, so it follows later Site Title and template changes.
            $sanitized['llms_txt_content'] = class_exists('VonSEOWP_LLM') && VonSEOWP_LLM::is_default_content($llms_txt) ? '' : $llms_txt;
        }

        return $sanitized;
    }

    /** Line icons for the settings screen: drawn for VonSEO, inline, no icon font or extra request. */
    public static function render_icon(string $name): void {
        $icons = array(
            'general' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
            'social' => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.6M8.2 13.2l7.6 4.6"/>',
            'sitemap' => '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/>',
            'redirects' => '<path d="M4 19v-5a6 6 0 0 1 6-6h10"/><path d="M16 4l4 4-4 4"/>',
            'local' => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-8 9"/>',
            'toc' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
            'tutorial' => '<path d="M12 6.5C10.3 5.3 7.6 4.8 4 5v13c3.6-.2 6.3.3 8 1.5 1.7-1.2 4.4-1.7 8-1.5V5c-3.6-.2-6.3.3-8 1.5zM12 6.5v13"/>',
            'advanced' => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
            'transfer' => '<path d="M7 20V5M3.5 8.5L7 5l3.5 3.5M17 4v15M13.5 15.5L17 19l3.5-3.5"/>',
            'robots' => '<path d="M12 3v18M8 21h8M12 5h6.5l2 2.5-2 2.5H12M12 12H5.5l-2 2.5 2 2.5H12"/>',
            'coffee' => '<path d="M5 9h11v5a5 5 0 0 1-5 5h-1a5 5 0 0 1-5-5zM16 11h1.5a2.5 2.5 0 0 1 0 5H16M8.5 3.5c-.6.8.6 1.7 0 2.5M12 3.5c-.6.8.6 1.7 0 2.5"/>',
            'brand' => '<path d="M12 5C12 3.6 10.9 2.7 9.6 2.9 8.4 3 7.6 3.9 7.5 5 5.9 4.9 4.6 6.1 4.7 7.7 3.4 8.4 2.9 10.1 3.6 11.4 2.8 12.6 3 14.3 4.2 15.2 4.1 16.9 5.5 18.3 7.2 18.2 7.8 19.7 9.4 20.6 11 20.1 11.6 19.9 12 19.4 12 18.8V5"/><path d="M12 5C12 3.6 13.1 2.7 14.4 2.9 15.6 3 16.4 3.9 16.5 5 18.1 4.9 19.4 6.1 19.3 7.7 20.6 8.4 21.1 10.1 20.4 11.4 21.2 12.6 21 14.3 19.8 15.2 19.9 16.9 18.5 18.3 16.8 18.2 16.2 19.7 14.6 20.6 13 20.1 12.4 19.9 12 19.4 12 18.8"/><path d="M7.5 5c.1 1.2.9 2.1 2 2.4M3.6 11.4c.7.9 1.8 1.3 2.9 1.1M7.2 18.2c-.2-1.2.3-2.3 1.3-2.9M12 11.5c-1.1 0-2.1.6-2.5 1.6"/><path d="M16.5 5c-.1 1.2-.9 2.1-2 2.4M20.4 11.4c-.7.9-1.8 1.3-2.9 1.1M16.8 18.2c.2-1.2-.3-2.3-1.3-2.9M12 11.5c1.1 0 2.1.6 2.5 1.6"/>',
            'chevron' => '<path d="M6 9l6 6 6-6"/>',
            'health' => '<path d="M3 12h4l2.5-6 5 12 2.5-6h4"/>',
            'llms' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M10.2 12l-.9 6M13.7 12l-.9 6M8.6 14h5.8M8.2 16.2h5.8"/>',
        );
        if (!isset($icons[$name])) return;
        $svg = '<svg class="von-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' . $icons[$name] . '</svg>';
        echo wp_kses($svg, array(
            'svg'    => array('class' => true, 'viewbox' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true),
            'path'   => array('d' => true),
            'circle' => array('cx' => true, 'cy' => true, 'r' => true),
            'rect'   => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true),
        ));
    }

    /** Title separators offered in the settings UI and accepted by imports. */
    public static function title_separators(): array {
        return array('-', '|', "\xE2\x80\xA2", "\xE2\x80\x94");
    }

    private function sanitize_checkbox(array $input, string $key): int {
        // WordPress can sanitize twice on first save and re-sanitize stored settings during core sync.
        return in_array($input[$key] ?? 0, array(1, '1', true), true) ? 1 : 0;
    }

    public function render_settings_page() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // WordPress prints these itself only on pages under its own Settings menu.
        settings_errors();

        require_once VONSEOWP_PATH . 'admin/partials/vonseowp-admin-display.php';
    }
}
