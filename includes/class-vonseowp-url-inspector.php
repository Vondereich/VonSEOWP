<?php
/**
 * Administrator-only, local metadata inspection. No HTTP fetching or data writes.
 */
if (!defined('ABSPATH')) exit;

class VonSEOWP_URL_Inspector {
    private const PAGE_SIZE = 20;
    /** @var VonSEOWP_Frontend */
    private $frontend;
    /** @var VonSEOWP_Sitemap */
    private $sitemap;
    /** @var string */
    private $page_hook = '';

    public function __construct(VonSEOWP_Frontend $frontend, VonSEOWP_Sitemap $sitemap) {
        $this->frontend = $frontend;
        $this->sitemap = $sitemap;
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function add_menu(): void {
        $this->page_hook = add_submenu_page('vonseo', __('SEO URL Inspector', 'vonseo'),
            __('URL Inspector', 'vonseo'), 'manage_options', 'vonseo-inspector', array($this, 'render_page'));
    }

    public function enqueue_assets(string $hook): void {
        if ($hook !== $this->page_hook) return;
        wp_enqueue_style('vonseo-admin-css', VONSEOWP_URL . 'admin/css/vonseowp-admin.css', array(), VONSEOWP_VERSION);
        $style_version = VONSEOWP_VERSION . '.' . (string) filemtime(VONSEOWP_PATH . 'admin/css/vonseowp-inspector.css');
        wp_enqueue_style('vonseo-inspector', VONSEOWP_URL . 'admin/css/vonseowp-inspector.css', array('vonseo-admin-css'), $style_version);
    }

    /** @return WP_Post|WP_Term|null */
    private function get_object(string $kind, int $id) {
        if ($kind === 'home') return null;
        if ($kind === 'post') {
            $post = get_post($id);
            if ($post instanceof WP_Post && isset(VonSEOWP_Content_Types::get_available()[$post->post_type])
                && current_user_can('edit_post', $id)) return $post;
        } elseif ($kind === 'term') {
            $term = get_term($id);
            if ($term instanceof WP_Term && isset(VonSEOWP_Taxonomies::get_available()[$term->taxonomy])
                && current_user_can('edit_term', $id)) return $term;
        }
        return null;
    }

    /** Never expose non-public post content, even to a password-unlocked administrator.
     * @return array|WP_Error
     */
    public function inspect(string $kind, int $id = 0) {
        if (!current_user_can('manage_options')) return new WP_Error('forbidden', __('Administrator access is required.', 'vonseo'));
        if (!in_array($kind, array('home', 'post', 'term'), true) || ($kind !== 'home' && $id < 1)) {
            return new WP_Error('invalid_object', __('Select a valid content item.', 'vonseo'));
        }
        $object = $this->get_object($kind, $id);
        if ($kind !== 'home' && !$object) return new WP_Error('invalid_object', __('Content not found or not permitted.', 'vonseo'));
        $url = $kind === 'home' ? home_url('/') : ($kind === 'term' ? get_term_link($object) : get_permalink($id));
        if (is_wp_error($url) || !$url) return new WP_Error('invalid_url', __('This item has no public URL.', 'vonseo'));
        $eligibility = $this->sitemap->inspect_entry($object);
        $public_post = $object instanceof WP_Post ? $object
            : ($kind === 'home' && get_option('show_on_front') === 'page' ? get_post((int) get_option('page_on_front')) : null);
        $result = array('url' => $url, 'sitemap' => $eligibility, 'metadata' => array(), 'robots' => array(),
            'edit_url' => $kind === 'post' ? get_edit_post_link($id, 'raw') : ($kind === 'term' ? get_edit_term_link($id) : ''),
            'withheld' => $public_post && ($public_post->post_status !== 'publish' || $public_post->post_password !== ''));
        if ($result['withheld']) return $result;

        // Query conditionals are required by the real frontend resolver. Restore all globals we replace,
        // including on a filter exception; do not run the loop, wp_head or template_redirect.
        $saved = array();
        foreach (array('wp_query', 'wp_the_query', 'post') as $key) {
            $saved[$key] = array('exists' => array_key_exists($key, $GLOBALS), 'value' => $GLOBALS[$key] ?? null);
        }
        try {
            $query = new WP_Query();
            $GLOBALS['wp_query'] = $query;
            $GLOBALS['wp_the_query'] = $query;
            $args = array('posts_per_page' => 1, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'post_status' => 'publish');
            if ($kind === 'post') {
                $args['post_type'] = $object->post_type;
                $args[$object->post_type === 'page' ? 'page_id' : 'p'] = $id;
            } elseif ($kind === 'term') {
                $args['tax_query'] = array(array('taxonomy' => $object->taxonomy, 'field' => 'term_id', 'terms' => array($id))); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One validated term; one post maximum, no totals query.
            } elseif (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') > 0) {
                $args['page_id'] = (int) get_option('page_on_front');
            }
            $query->query($args);
            // WP_Query suppresses is_home in wp-admin. This query represents a public URL,
            // not the Inspector screen; a blog homepage has no explicit page_id to set its flags.
            $query->is_admin = false;
            if ($kind === 'home' && empty($args['page_id'])) $query->is_home = true;
            $GLOBALS['post'] = $query->post;
            if ($kind !== 'home' && (int) get_queried_object_id() !== $id) {
                return new WP_Error('query_mismatch', __('WordPress did not resolve the selected content.', 'vonseo'));
            }
            $result['metadata'] = $this->frontend->resolve_meta_tags();
            $result['metadata']['document_title'] = wp_get_document_title();
            $result['robots'] = $this->frontend->filter_robots(array());
        } finally {
            foreach ($saved as $key => $value) {
                if ($value['exists']) $GLOBALS[$key] = $value['value']; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restoring WordPress-owned wp_query, wp_the_query and post globals.
                else unset($GLOBALS[$key]);
            }
        }
        return $result;
    }

    /** Bounded discovery, including disabled public types so exclusions can be explained. */
    public function search(string $kind, string $search, int $page): array {
        $result = array('items' => array(), 'has_next' => false);
        if (!current_user_can('manage_options')) return $result;
        $offset = (max(1, min(10000, $page)) - 1) * self::PAGE_SIZE;
        $items = array();
        if ($kind === 'post') {
            $types = array_keys(VonSEOWP_Content_Types::get_available());
            if (!$types) return $result;
            $args = array('post_type' => $types, 'post_status' => array('publish', 'draft', 'pending', 'future', 'private'),
                'posts_per_page' => self::PAGE_SIZE + 1, 'offset' => $offset, 'no_found_rows' => true,
                'orderby' => 'ID', 'order' => 'DESC', 'ignore_sticky_posts' => true);
            if (ctype_digit($search) && $search !== '') $args['p'] = (int) $search;
            else $args['s'] = $search;
            $posts = (new WP_Query($args))->posts;
            $result['has_next'] = count($posts) > self::PAGE_SIZE;
            // Slice the raw page before permission filtering; the lookahead belongs to the next page.
            foreach (array_slice($posts, 0, self::PAGE_SIZE) as $post) {
                if (current_user_can('edit_post', $post->ID)) {
                    $items[] = array('id' => $post->ID, 'name' => $post->post_title, 'type' => $post->post_type, 'status' => $post->post_status);
                }
            }
        } elseif ($kind === 'term') {
            $taxonomies = array_keys(VonSEOWP_Taxonomies::get_available());
            if (!$taxonomies) return $result;
            $args = array('taxonomy' => $taxonomies, 'hide_empty' => false, 'hierarchical' => false,
                'number' => self::PAGE_SIZE + 1, 'offset' => $offset, 'orderby' => 'term_id', 'order' => 'DESC');
            if (ctype_digit($search) && $search !== '') $args['include'] = array((int) $search);
            else $args['search'] = $search;
            $terms = get_terms($args);
            if (!is_wp_error($terms)) {
                $result['has_next'] = count($terms) > self::PAGE_SIZE;
                foreach (array_slice($terms, 0, self::PAGE_SIZE) as $term) {
                    if (current_user_can('edit_term', $term->term_id)) {
                        $items[] = array('id' => $term->term_id, 'name' => $term->name, 'type' => $term->taxonomy, 'status' => (string) $term->count);
                    }
                }
            }
        }
        $result['items'] = $items;
        return $result;
    }

    /** Scalar-only query input; malformed arrays never reach WordPress queries. */
    private function input(string $key, string $default = ''): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin view, no state-changing action.
        return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : $default;
    }

    public function render_page(): void {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Administrator access is required.', 'vonseo'), '', array('response' => 403));
        $kind = $this->input('vonseowp_kind', 'post');
        if (!in_array($kind, array('post', 'term', 'home'), true)) $kind = 'post';
        $search = substr($this->input('vonseowp_search'), 0, 200);
        $page = max(1, min(10000, (int) $this->input('vonseowp_page', '1')));
        $id = max(0, (int) $this->input('vonseowp_id'));
        $result = $kind === 'home' || $id ? $this->inspect($kind, $id) : null;
        $results = $kind !== 'home' ? $this->search($kind, $search, $page) : array('items' => array(), 'has_next' => false);
        $has_next = $results['has_next'];
        $items = $results['items'];
        require VONSEOWP_PATH . 'admin/partials/vonseowp-url-inspector-display.php';
    }

    /**
     * Google Search Console URL Inspection link for a public URL. This is a user-initiated link: VonSEO makes
     * no request to Google. The property defaults to the site's URL-prefix property; sites verified as a
     * domain property can return "sc-domain:example.com" from the vonseowp_search_console_property filter.
     */
    public static function search_console_url(string $url): string {
        $default = home_url('/');
        $property = apply_filters('vonseowp_search_console_property', $default);
        if (!is_string($property) || !preg_match('#^(https?://\S+/|sc-domain:[a-z0-9.-]+)$#iD', $property)) {
            $property = $default;
        }
        return 'https://search.google.com/search-console/inspect?resource_id=' . rawurlencode($property)
            . '&id=' . rawurlencode($url);
    }

    public static function page_url(array $args = array()): string {
        return add_query_arg(array_merge(array('page' => 'vonseo-inspector'), $args), admin_url('admin.php'));
    }

    public static function source_labels(): array {
        return array('post_description' => __('Saved SEO description', 'vonseo'), 'excerpt' => __('Post excerpt', 'vonseo'),
            'generated_description' => __('WordPress AI description', 'vonseo'), 'content' => __('Content summary', 'vonseo'),
            'home_description' => __('Homepage description setting', 'vonseo'), 'tagline' => __('WordPress tagline', 'vonseo'),
            'post_image' => __('Saved social image', 'vonseo'), 'featured_image' => __('Featured image', 'vonseo'),
            'default_image' => __('Default social image setting', 'vonseo'), 'site_icon' => __('WordPress site icon', 'vonseo'),
            'none' => __('Not set', 'vonseo'), 'permalink' => __('WordPress URL', 'vonseo'),
            'canonical_host' => __('Canonical host setting', 'vonseo'), 'term_canonical' => __('Saved taxonomy canonical', 'vonseo'),
            'document_title' => __('WordPress document title and filters', 'vonseo'), 'term_title' => __('Saved taxonomy SEO title', 'vonseo'),
            'post_title' => __('Saved SEO title', 'vonseo'), 'content_title' => __('Post title', 'vonseo'),
            'home_title' => __('Homepage title setting', 'vonseo'), 'term_description' => __('Saved taxonomy SEO description', 'vonseo'),
            'term_content' => __('Taxonomy description summary', 'vonseo'), 'social_title' => __('Saved social title', 'vonseo'),
            'social_description' => __('Saved social description', 'vonseo'));
    }

    public static function reason_labels(): array {
        return array('sitemap_disabled' => __('VonSEO sitemap is disabled; WordPress or another plugin may provide one.', 'vonseo'),
            'site_private' => __('Search engine visibility is discouraged in WordPress Reading settings.', 'vonseo'),
            'not_published' => __('The post is not published.', 'vonseo'), 'password' => __('The post is password-protected.', 'vonseo'),
            'noindex' => __('The saved VonSEO noindex flag excludes this item.', 'vonseo'),
            'post_type_disabled' => __('This content type is not selected for the VonSEO sitemap.', 'vonseo'),
            'taxonomy_disabled' => __('This taxonomy is not enabled in VonSEO.', 'vonseo'),
            'empty_term' => __('The taxonomy term has no counted published content.', 'vonseo'),
            'term_canonical' => __('A saved taxonomy canonical override excludes the native term URL.', 'vonseo'),
            'missing_homepage' => __('No valid static homepage is configured.', 'vonseo'),
            'query_excluded' => __('The sitemap query excluded this item, possibly through a WordPress filter.', 'vonseo'));
    }
}
