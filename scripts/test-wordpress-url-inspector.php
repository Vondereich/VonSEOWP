<?php
/** Native Inspector workflow tests. Creates fixtures only in a marker-owned disposable database. */
declare(strict_types=1);
// Exercise the same query conditionals as the real admin screen, not just CLI frontend defaults.
if (!defined('WP_ADMIN')) define('WP_ADMIN', true);
$root = realpath($argv[1] ?? '');
if (!$root || !is_file($root . '/qc-owner.json')) throw new RuntimeException('Pass an owned disposable WordPress root.');
require $root . '/wp-load.php';
global $wpdb, $wp_rewrite;
$owner = json_decode((string) file_get_contents($root . '/qc-owner.json'), true);
if (($owner['database'] ?? '') !== $wpdb->dbname || ($owner['root'] ?? '') !== $root
    || !preg_match('/^vonseoqc250_[a-f0-9]{8}_$/D', $wpdb->base_prefix)) throw new RuntimeException('Refusing a non-QC database.');
wp_set_current_user(1);
add_filter('pre_http_request', static function () { throw new RuntimeException('Inspector attempted a network request.'); });
$assertions = 0;
function vonseowp_inspector_check(bool $condition, string $message): void {
    $GLOBALS['assertions']++;
    if (!$condition) throw new RuntimeException($message);
}
$settings = array('enable_sitemap' => 1, 'enable_og' => 1, 'enable_indexnow' => 0,
    'seo_post_types' => array('post', 'page'), 'seo_taxonomies' => array('category', 'post_tag'),
    'home_title' => 'Inspector Home', 'home_desc' => 'Global description');
update_option('vonseowp_settings', $settings);
update_option('blog_public', 1);
update_option('show_on_front', 'posts');
$wp_rewrite->set_permalink_structure('/%postname%/');
register_post_type('vonseqc_book', array('public' => true, 'publicly_queryable' => true));
$frontend = new VonSEOWP_Frontend();
$sitemap = new VonSEOWP_Sitemap();
$inspector = new VonSEOWP_URL_Inspector($frontend, $sitemap);
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=vonseo-inspector&vonseowp_kind=home';
$blog_home = $inspector->inspect('home');
vonseowp_inspector_check(!is_wp_error($blog_home) && $blog_home['metadata']['canonical'] === home_url('/'), 'Blog homepage canonical must not inherit the admin request.');
vonseowp_inspector_check($blog_home['metadata']['document_title'] === 'Inspector Home' && $blog_home['metadata']['sources']['title'] === 'home_title', 'Blog homepage title context mismatch.');
$run = substr(bin2hex(random_bytes(8)), 0, 8);
$post_id = wp_insert_post(array('post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Inspector article <b>name</b>',
    'post_content' => 'Content fallback from Inspector.', 'post_excerpt' => 'Manual excerpt.'));
$page_id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Inspector page'));
$posts_page = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Inspector blog'));
$draft = wp_insert_post(array('post_status' => 'draft', 'post_title' => 'Inspector unpublished secret', 'post_content' => 'DO-NOT-LEAK'));
$book = wp_insert_post(array('post_type' => 'vonseqc_book', 'post_status' => 'publish', 'post_title' => 'Inspector book'));
$term_data = wp_insert_term('Inspector topic ' . $run, 'category', array('description' => 'Taxonomy body fallback.'));
if (is_wp_error($term_data)) throw new RuntimeException($term_data->get_error_message());
$term_id = (int) $term_data['term_id'];
wp_set_post_terms($post_id, array($term_id), 'category');
update_post_meta($post_id, '_vonseowp_title', 'Manual SEO title');
update_post_meta($post_id, '_vonseowp_description', 'Manual SEO description');
update_post_meta($post_id, '_vonseowp_image', '/wp-content/uploads/inspector.jpg');
update_post_meta($post_id, '_vonseowp_social_title', 'Social override');
$before = array(get_option('vonseowp_settings'), get_post_meta($post_id), get_term_meta($term_id));
$original_query = $GLOBALS['wp_query'];
$original_main = $GLOBALS['wp_the_query'];
$original_post = $GLOBALS['post'] ?? null;
$result = $inspector->inspect('post', $post_id);
vonseowp_inspector_check(!is_wp_error($result), 'Native post query failed.');
vonseowp_inspector_check($result['metadata']['document_title'] === 'Manual SEO title', 'Document title must use the live title filters.');
vonseowp_inspector_check($result['metadata']['desc'] === 'Manual SEO description', 'Saved description mismatch.');
vonseowp_inspector_check($result['metadata']['sources']['description'] === 'post_description', 'Description source mismatch.');
vonseowp_inspector_check($result['metadata']['image'] === home_url('/wp-content/uploads/inspector.jpg'), 'Relative social image mismatch.');
vonseowp_inspector_check($result['sitemap']['eligible'], 'Published selected post should be sitemap eligible.');
vonseowp_inspector_check($GLOBALS['wp_query'] === $original_query && $GLOBALS['wp_the_query'] === $original_main
    && ($GLOBALS['post'] ?? null) === $original_post, 'Query/post globals not restored.');
vonseowp_inspector_check($before === array(get_option('vonseowp_settings'), get_post_meta($post_id), get_term_meta($term_id)), 'Inspector changed persisted content/settings.');

delete_post_meta($post_id, '_vonseowp_description');
foreach (array('excerpt', 'generated_description', 'content') as $source) {
    if ($source === 'generated_description') {
        wp_update_post(array('ID' => $post_id, 'post_excerpt' => ''));
        update_post_meta($post_id, 'wpai_meta_description', 'Generated fallback.');
    } elseif ($source === 'content') delete_post_meta($post_id, 'wpai_meta_description');
    $result = $inspector->inspect('post', $post_id);
    vonseowp_inspector_check($result['metadata']['sources']['description'] === $source, 'Native fallback mismatch: ' . $source);
}
update_post_meta($post_id, '_vonseowp_noindex', '1');
$result = $inspector->inspect('post', $post_id);
vonseowp_inspector_check(!$result['sitemap']['eligible'] && !empty($result['robots']['noindex']), 'Noindex eligibility/directive mismatch.');
delete_post_meta($post_id, '_vonseowp_noindex');
foreach (array('secret', '0') as $password) {
    wp_update_post(array('ID' => $post_id, 'post_password' => $password));
    $result = $inspector->inspect('post', $post_id);
    vonseowp_inspector_check($result['withheld'] && !$result['metadata'] && in_array('password', $result['sitemap']['reasons'], true), 'Password privacy failure.');
}
wp_update_post(array('ID' => $post_id, 'post_password' => ''));
vonseowp_inspector_check($inspector->inspect('post', $draft)['withheld'], 'Draft preview should be withheld.');
vonseowp_inspector_check(in_array('post_type_disabled', $inspector->inspect('post', $book)['sitemap']['reasons'], true), 'Disabled CPT exclusion missing.');
update_term_meta($term_id, '_vonseowp_title', 'Taxonomy SEO title');
$result = $inspector->inspect('term', $term_id);
vonseowp_inspector_check(!is_wp_error($result) && $result['metadata']['document_title'] === 'Taxonomy SEO title', 'Taxonomy query/title failed.');
vonseowp_inspector_check($result['metadata']['sources']['description'] === 'term_content' && $result['metadata']['desc'] === 'Taxonomy body fallback.', 'Taxonomy content fallback mismatch.');
vonseowp_inspector_check($result['sitemap']['eligible'], 'Non-empty selected term should be included.');
update_term_meta($term_id, '_vonseowp_description', 'Taxonomy saved description');
update_term_meta($term_id, '_vonseowp_canonical', 'https://example.invalid/target/');
$result = $inspector->inspect('term', $term_id);
vonseowp_inspector_check($result['metadata']['sources']['description'] === 'term_description' && $result['metadata']['canonical'] === 'https://example.invalid/target/', 'Saved taxonomy fields mismatch.');
vonseowp_inspector_check(in_array('term_canonical', $result['sitemap']['reasons'], true), 'Term canonical exclusion missing.');
delete_term_meta($term_id, '_vonseowp_canonical');
$empty = wp_insert_term('Inspector empty ' . $run, 'category');
vonseowp_inspector_check(in_array('empty_term', $inspector->inspect('term', (int) $empty['term_id'])['sitemap']['reasons'], true), 'Empty taxonomy exclusion missing.');
$settings['seo_taxonomies'] = array();
update_option('vonseowp_settings', $settings);
$old_request = $_SERVER['REQUEST_URI'] ?? null;
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=vonseo-inspector&vonseowp_kind=term';
$result = $inspector->inspect('term', $term_id);
vonseowp_inspector_check($result['metadata']['canonical'] === get_term_link($term_id), 'Disabled taxonomy canonical must never point at the admin request.');
vonseowp_inspector_check($result['metadata']['desc'] === 'Global description' && in_array('taxonomy_disabled', $result['sitemap']['reasons'], true), 'Disabled taxonomy must ignore saved SEO fields.');
$settings['canonical_host'] = 'https://canonical.example.invalid';
update_option('vonseowp_settings', $settings);
$result = $inspector->inspect('term', $term_id);
vonseowp_inspector_check(strpos($result['metadata']['canonical'], 'https://canonical.example.invalid/category/') === 0, 'Disabled taxonomy canonical host mismatch.');
if ($old_request === null) unset($_SERVER['REQUEST_URI']);
else $_SERVER['REQUEST_URI'] = $old_request;
unset($settings['canonical_host']);
$settings['seo_taxonomies'] = array('category', 'post_tag');
update_option('vonseowp_settings', $settings);
update_option('show_on_front', 'page');
update_option('page_on_front', $page_id);
update_option('page_for_posts', $posts_page);
update_post_meta($page_id, '_vonseowp_description', 'Static page description');
$result = $inspector->inspect('home');
vonseowp_inspector_check($result['metadata']['document_title'] === 'Inspector Home' && $result['metadata']['desc'] === 'Static page description', 'Static homepage metadata mismatch.');
vonseowp_inspector_check($result['sitemap']['eligible'] && $result['sitemap']['homepage'], 'Homepage must be listed once.');
update_option('page_on_front', 0);
$result = $inspector->inspect('home');
vonseowp_inspector_check(!is_wp_error($result) && $result['metadata']['canonical'] === home_url('/')
    && $result['metadata']['document_title'] === 'Inspector Home', 'Unconfigured static homepage must not become the separate posts page URL.');
update_option('page_on_front', $page_id);
update_post_meta($posts_page, '_vonseowp_title', 'Posts page SEO');
update_post_meta($posts_page, '_vonseowp_description', 'Posts page description');
$result = $inspector->inspect('post', $posts_page);
vonseowp_inspector_check(!is_wp_error($result) && $result['metadata']['document_title'] === 'Posts page SEO'
    && $result['metadata']['desc'] === 'Posts page description', 'Separate posts page metadata mismatch.');
update_option('blog_public', 0);
vonseowp_inspector_check(in_array('site_private', $inspector->inspect('home')['sitemap']['reasons'], true), 'Site visibility reason missing.');
update_option('blog_public', 1);
$settings['enable_sitemap'] = 0;
update_option('vonseowp_settings', $settings);
vonseowp_inspector_check(in_array('sitemap_disabled', $inspector->inspect('post', $post_id)['sitemap']['reasons'], true), 'Disabled sitemap reason missing.');
$settings['enable_sitemap'] = 1;
$settings['enable_og'] = 0;
update_option('vonseowp_settings', $settings);
vonseowp_inspector_check(!$inspector->inspect('post', $post_id)['metadata']['social_enabled'], 'Social disabled state missing.');
$settings['enable_og'] = 1;
update_option('vonseowp_settings', $settings);
foreach (array(array('remote', 1), array('post', 0), array('post', -1), array('post', PHP_INT_MAX), array('term', PHP_INT_MAX)) as $invalid) {
    vonseowp_inspector_check(is_wp_error($inspector->inspect($invalid[0], $invalid[1])), 'Invalid object accepted.');
}
wp_set_current_user(0);
vonseowp_inspector_check(is_wp_error($inspector->inspect('post', $post_id)) && !$inspector->search('post', '', 1)['items'], 'Anonymous access permitted.');
wp_set_current_user(1);
$failure = static function ($value, $id, $key) use ($post_id) {
    if ($id === $post_id && $key === 'wpai_meta_description') throw new RuntimeException('Expected resolver failure');
    return $value;
};
add_filter('get_post_metadata', $failure, 10, 3);
$caught = false;
try { $inspector->inspect('post', $post_id); } catch (RuntimeException $error) { $caught = $error->getMessage() === 'Expected resolver failure'; }
remove_filter('get_post_metadata', $failure, 10);
vonseowp_inspector_check($caught && $GLOBALS['wp_query'] === $original_query && $GLOBALS['wp_the_query'] === $original_main, 'Exception must restore query globals.');
for ($i = 0; $i < 23; $i++) wp_insert_post(array('post_status' => 'publish', 'post_title' => 'Inspector pagination ' . $run . ' ' . $i));
$first = $inspector->search('post', 'Inspector pagination ' . $run, 1);
$second = $inspector->search('post', 'Inspector pagination ' . $run, 2);
vonseowp_inspector_check(count($first['items']) === 20 && $first['has_next'] && count($second['items']) === 3 && !$second['has_next'], 'Bounded result pagination mismatch.');
vonseowp_inspector_check(!array_intersect(array_column($first['items'], 'id'), array_column($second['items'], 'id')), 'Result pages overlap.');
$denied_ids = array_column($first['items'], 'id');
$deny_edit = static function ($caps, $cap, $user_id, $args) use ($denied_ids) {
    return $cap === 'edit_post' && in_array($args[0] ?? 0, $denied_ids, true) ? array('do_not_allow') : $caps;
};
add_filter('map_meta_cap', $deny_edit, 10, 4);
$filtered_first = $inspector->search('post', 'Inspector pagination ' . $run, 1);
$filtered_second = $inspector->search('post', 'Inspector pagination ' . $run, 2);
remove_filter('map_meta_cap', $deny_edit, 10);
vonseowp_inspector_check($filtered_first['items'] === array() && $filtered_first['has_next'], 'Inaccessible rows must not hide navigation to older authorized content.');
vonseowp_inspector_check(count($filtered_second['items']) === 3 && $filtered_second['items'][0]['id'] === $second['items'][0]['id'], 'Authorized lookahead must appear only on the next page.');
vonseowp_inspector_check(count($inspector->search('post', (string) $post_id, 1)['items']) === 1, 'Post ID search failed.');
vonseowp_inspector_check(count($inspector->search('term', (string) $term_id, 1)['items']) === 1, 'Term ID search failed.');
$_GET = array('vonseowp_kind' => 'post', 'vonseowp_id' => (string) $post_id, 'vonseowp_search' => array('malformed'));
update_post_meta($post_id, '_vonseowp_description', '<script>alert("xss")</script> & safe text');
update_post_meta($post_id, '_vonseowp_title', '<img src=x onerror=alert(1)>');
ob_start();
$inspector->render_page();
$html = (string) ob_get_clean();
vonseowp_inspector_check(strpos($html, '<img src=x onerror=') === false && strpos($html, '<script>alert(') === false, 'Inspector HTML escaping failed.');
vonseowp_inspector_check(strpos($html, 'Source') !== false && strpos($html, 'Next') !== false, 'Metadata/results navigation missing.');
update_post_meta($post_id, '_vonseowp_title', 'Inspector SEO title');
update_post_meta($post_id, '_vonseowp_description', 'Inspector saved description for browser QC.');
file_put_contents($root . '/inspector-fixtures.json', json_encode(array('post' => $post_id, 'page' => $page_id, 'posts_page' => $posts_page, 'term' => $term_id, 'draft' => $draft)));
echo 'Native URL Inspector passed (' . $assertions . ' assertions, WordPress ' . $wp_version . ', PHP ' . PHP_VERSION . ').' . PHP_EOL;
