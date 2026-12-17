<?php
/**
 * XML Sitemap Generator
 */
if (!defined('ABSPATH')) exit;

class VonSEOWP_Sitemap {

    public function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_filter('wp_sitemaps_enabled', array($this, 'filter_core_sitemaps'));
        add_action('template_redirect', array($this, 'render_sitemap'));
        add_filter('redirect_canonical', array($this, 'keep_sitemap_url'));
        add_action('vonseowp_flush_sitemap', 'flush_rewrite_rules');
    }

    /**
     * Serve /sitemap.xml at its own address. Without this, permalink structures that end
     * in a slash send it to /sitemap.xml/ with a 301 before the sitemap is rendered.
     *
     * @param string|false $redirect_url
     * @return string|false
     */
    public function keep_sitemap_url($redirect_url) {
        return get_query_var('vonseowp_sitemap') ? false : $redirect_url;
    }

    public function add_rewrite_rules(): void {
        add_rewrite_rule('sitemap\.xml$', 'index.php?vonseowp_sitemap=1', 'top');
        add_rewrite_rule('sitemap_index\.xml$', 'index.php?vonseowp_sitemap=1', 'top');
    }

    public function add_query_vars(array $vars): array {
        $vars[] = 'vonseowp_sitemap';
        $vars[] = 'vonseowp_sitemap_page';
        return $vars;
    }

    public function filter_core_sitemaps(bool $enabled): bool {
        $options = get_option('vonseowp_settings', array());
        $vonseo_enabled = !isset($options['enable_sitemap']) || (int) $options['enable_sitemap'] === 1;
        return $vonseo_enabled ? false : $enabled;
    }

    public function render_sitemap(): void {
        if (!get_query_var('vonseowp_sitemap')) {
            return;
        }

        $options = get_option('vonseowp_settings', array());
        $options = is_array($options) ? $options : array();
        $enabled = isset($options['enable_sitemap']) ? (bool) $options['enable_sitemap'] : true;

        if (!$enabled) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            include(get_query_template('404'));
            exit;
        }

        $paged = get_query_var('vonseowp_sitemap_page');
        $total_posts = $this->get_total_entries();
        if ($paged !== '' && ((!is_string($paged) && !is_int($paged)) || !ctype_digit((string) $paged)
            || (int) $paged < 1 || (int) $paged > max(1, (int) ceil($total_posts / 1000)))) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            exit;
        }
        
        // If no page is specified, check if we need an index
        if ($paged === '') {
            if ($total_posts > 1000) {
                $this->output_index($total_posts);
                exit;
            }
        }

        $this->output_xml($options);
        exit;
    }

    private function get_total_entries(): int {
        if (!get_option('blog_public')) return 0;
        $options = get_option('vonseowp_settings', array());
        $options = is_array($options) ? $options : array();
        $count = $this->include_homepage() ? 1 : 0;
        return $count + $this->get_post_count($options) + $this->get_term_count();
    }

    private function get_post_count(array $options): int {
        $args = $this->get_content_query($options);
        if (!empty($args['post_type'])) {
            $args['fields'] = 'ids';
            $args['posts_per_page'] = 1;
            $args['no_found_rows'] = false;
            $query = new WP_Query($args);
            return (int) $query->found_posts;
        }
        return 0;
    }

    private function get_term_query(): array {
        return array(
            'taxonomy' => class_exists('VonSEOWP_Taxonomies') ? VonSEOWP_Taxonomies::get_enabled() : array(),
            'hide_empty' => true,
            'hierarchical' => false,
            'orderby' => 'term_id',
            'order' => 'ASC',
            // Keep count and bounded output identical; overridden canonicals are not native sitemap URLs.
            'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required indexability filters on this plugin's term keys.
                'relation' => 'AND',
                array('relation' => 'OR',
                    array('key' => '_vonseowp_noindex', 'compare' => 'NOT EXISTS'),
                    array('key' => '_vonseowp_noindex', 'value' => '1', 'compare' => '!=')),
                array('relation' => 'OR',
                    array('key' => '_vonseowp_canonical', 'compare' => 'NOT EXISTS'),
                    array('key' => '_vonseowp_canonical', 'value' => '', 'compare' => '=')),
            ),
        );
    }

    private function get_term_count(): int {
        $args = $this->get_term_query();
        if (!$args['taxonomy']) return 0;
        $args['fields'] = 'count';
        $args['vonseowp_sitemap_count'] = true;
        // Core's COUNT(*) can count joined metadata rows instead of unique terms.
        $distinct_count = static function (array $clauses, array $taxonomies, array $query): array {
            if (!empty($query['vonseowp_sitemap_count']) && $query['fields'] === 'count') {
                $clauses['fields'] = 'COUNT(DISTINCT t.term_id)';
            }
            return $clauses;
        };
        add_filter('terms_clauses', $distinct_count, 10, 3);
        try {
            $count = get_terms($args);
        } finally {
            remove_filter('terms_clauses', $distinct_count, 10);
        }
        return is_wp_error($count) ? 0 : (int) $count;
    }

    /** A static front page changes when it is edited; a posts homepage changes with its latest post. */
    private function get_homepage_lastmod(): string {
        if (get_option('show_on_front') === 'page') {
            $front = get_post((int) get_option('page_on_front'));
            return $front ? (string) get_the_modified_date('c', $front) : '';
        }
        $modified = get_lastpostmodified('gmt', 'post');
        $time = $modified ? strtotime($modified . ' UTC') : false;
        return $time ? gmdate('c', $time) : '';
    }

    private function include_homepage(): bool {
        if (!get_option('blog_public')) return false;
        if (get_option('show_on_front') !== 'page') return true;
        $front = get_post((int) get_option('page_on_front'));
        return $front && $front->post_status === 'publish' && $front->post_password === ''
            && get_post_meta($front->ID, '_vonseowp_noindex', true) !== '1';
    }

    /** Explain eligibility using the same bounded queries as the XML output, not a Google index check.
     * @param WP_Post|WP_Term|null $object Null represents the site homepage.
     */
    public function inspect_entry($object = null): array {
        $options = get_option('vonseowp_settings', array());
        $options = is_array($options) ? $options : array();
        $reasons = array();
        if (isset($options['enable_sitemap']) && !$options['enable_sitemap']) $reasons[] = 'sitemap_disabled';
        if (!get_option('blog_public')) $reasons[] = 'site_private';
        $home = $object === null || ($object instanceof WP_Post && get_option('show_on_front') === 'page'
            && $object->ID === (int) get_option('page_on_front'));
        if ($home) {
            $front = get_option('show_on_front') === 'page' ? get_post((int) get_option('page_on_front')) : null;
            if (get_option('show_on_front') === 'page' && !$front) $reasons[] = 'missing_homepage';
            $object = $front;
        }
        if ($object instanceof WP_Post) {
            if ($object->post_status !== 'publish') $reasons[] = 'not_published';
            if ($object->post_password !== '') $reasons[] = 'password';
            if (get_post_meta($object->ID, '_vonseowp_noindex', true) === '1') $reasons[] = 'noindex';
            if (!$home && !in_array($object->post_type, VonSEOWP_Content_Types::get_sitemap_types($options), true)) {
                $reasons[] = 'post_type_disabled';
            }
        } elseif ($object instanceof WP_Term) {
            if (!in_array($object->taxonomy, VonSEOWP_Taxonomies::get_enabled(), true)) $reasons[] = 'taxonomy_disabled';
            if ((int) $object->count < 1) $reasons[] = 'empty_term';
            if (get_term_meta($object->term_id, '_vonseowp_noindex', true) === '1') $reasons[] = 'noindex';
            if (get_term_meta($object->term_id, '_vonseowp_canonical', true) !== '') $reasons[] = 'term_canonical';
        }
        if (!$reasons && !$home) {
            if ($object instanceof WP_Post) {
                $args = $this->get_content_query($options);
                $args['p'] = $object->ID;
                $args['fields'] = 'ids';
                $args['posts_per_page'] = 1;
                $found = in_array($object->ID, array_map('intval', (new WP_Query($args))->posts), true);
            } elseif ($object instanceof WP_Term) {
                $args = $this->get_term_query();
                $args['include'] = array($object->term_id);
                $args['fields'] = 'ids';
                $args['number'] = 1;
                $terms = get_terms($args);
                $found = !is_wp_error($terms) && in_array($object->term_id, array_map('intval', $terms), true);
            } else {
                $found = false;
            }
            if (!$found) $reasons[] = 'query_excluded';
        }
        return array('eligible' => !$reasons, 'reasons' => $reasons, 'homepage' => $home);
    }

    private function get_content_query(array $options): array {
        $args = array(
            'post_type' => VonSEOWP_Content_Types::get_sitemap_types($options),
            'post_status' => 'publish',
            'has_password' => false,
            // Filter before pagination; only this plugin's noindex key is queried.
            'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required indexability filter; bounded sitemap output, ID-only count query, no custom storage.
                'relation' => 'OR',
                array('key' => '_vonseowp_noindex', 'compare' => 'NOT EXISTS'),
                array('key' => '_vonseowp_noindex', 'value' => '1', 'compare' => '!='),
            ),
            'orderby' => array('modified' => 'DESC', 'ID' => 'DESC'),
            'ignore_sticky_posts' => true,
            'no_found_rows' => true,
        );
        if (get_option('show_on_front') === 'page') {
            $args['post__not_in'] = array((int) get_option('page_on_front')); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Exactly one static homepage ID; prevents duplicate URLs and counts.
        }
        return $args;
    }

    private function output_index(int $total): void {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $pages = ceil($total / 1000);
        $base_url = home_url('/sitemap.xml');

        for ($i = 1; $i <= $pages; $i++) {
            echo '<sitemap>';
            // lastmod is optional; the request time would misreport every batch as freshly modified.
            echo '<loc>' . esc_url(add_query_arg('vonseowp_sitemap_page', $i, $base_url)) . '</loc>';
            echo '</sitemap>';
        }

        echo '</sitemapindex>';
    }

    private function output_xml(array $options = array()): void {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        if (!get_option('blog_public')) {
            echo '</urlset>';
            return;
        }

        $paged = max(1, (int) get_query_var('vonseowp_sitemap_page', 1));
        $home = $this->include_homepage();
        if ($home && $paged === 1) {
            echo '<url>';
            echo '<loc>' . esc_url(home_url('/')) . '</loc>';
            $home_modified = $this->get_homepage_lastmod();
            if ($home_modified !== '') echo '<lastmod>' . esc_html($home_modified) . '</lastmod>';
            echo '</url>';
        }

        $args = $this->get_content_query($options);
        // The homepage occupies one slot on the first page, not every page.
        $limit = ($home && $paged === 1) ? 999 : 1000;
        $offset = max(0, ($paged - 1) * 1000 - ($home ? 1 : 0));
        $post_count = $this->get_post_count($options);
        $emitted = 0;
        if (!empty($args['post_type']) && $offset < $post_count) {
            $args['posts_per_page'] = $limit;
            $args['offset'] = $offset;
            $query = new WP_Query($args);

            while ($query->have_posts()) {
                $query->the_post();
                $emitted++;
                
                echo '<url>';
                echo '<loc>' . esc_url(get_permalink()) . '</loc>';
                echo '<lastmod>' . esc_html(get_the_modified_date('c')) . '</lastmod>';
                echo '</url>';
            }
            wp_reset_postdata();
        }

        $terms = $this->get_term_query();
        if ($terms['taxonomy'] && $emitted < $limit) {
            $terms['number'] = $limit - $emitted;
            $terms['offset'] = max(0, $offset - $post_count);
            $results = get_terms($terms);
            if (!is_wp_error($results)) {
                foreach ($results as $term) {
                    $url = get_term_link($term);
                    if (is_wp_error($url)) continue;
                    echo '<url><loc>' . esc_url($url) . '</loc></url>';
                }
            }
        }

        echo '</urlset>';
    }
}
