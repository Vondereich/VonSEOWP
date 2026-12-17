<?php
declare(strict_types=1);
define('ABSPATH', __DIR__);
define('VONSEOWP_URL', 'https://example.test/wp-content/plugins/vonseo/');
define('VONSEOWP_VERSION', 'test');
$context = array();
$hooks = array();
$removed = array();
$assets = array();
$assertions = 0;
function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) { $GLOBALS['hooks'][$hook][] = $callback; }
function add_action($hook, $callback, $priority = 10, $accepted_args = 1) { add_filter($hook, $callback, $priority, $accepted_args); }
function remove_action($hook, $callback, $priority = 10) { $GLOBALS['removed'][] = $callback; }
function get_post() { return $GLOBALS['context']['post'] ?? (object)array('ID' => 7, 'post_type' => 'post', 'post_content' => ''); }
function get_option($name, $default = false) { return $GLOBALS['context'][$name] ?? $default; }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['context'][$key] ?? ''; }
function is_singular() { return $GLOBALS['context']['singular'] ?? true; }
function is_search() { return $GLOBALS['context']['search'] ?? false; }
function is_404() { return $GLOBALS['context']['404'] ?? false; }
function has_shortcode($content, $tag) { return strpos($content, '[' . $tag . ']') !== false; }
function wp_enqueue_style($handle, $url, $dependencies, $version) { $GLOBALS['assets'][$handle] = $url; }
function wp_enqueue_script($handle, $url, $dependencies, $version, $footer) { $GLOBALS['assets'][$handle] = $url; }
function get_post_types(array $args = array(), string $output = 'names'): array {
    return array('post' => (object) array(), 'page' => (object) array());
}
function sanitize_key(string $key): string { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $key)); }
require_once dirname(__DIR__) . '/includes/class-vonseowp-content-types.php';
require_once dirname(__DIR__) . '/includes/class-vonseowp-frontend.php';
function check($condition, $message) { $GLOBALS['assertions']++; if (!$condition) throw new RuntimeException($message); }
$frontend = new VonSEOWP_Frontend();
check(isset($hooks['wp_robots']), 'VonSEO must use the native robots filter.');
check(!in_array('wp_robots', $removed, true), 'VonSEO must not remove the core emitter.');
$context = array('blog_public' => 1);
$robots = $frontend->filter_robots(array());
check($robots === array('index' => true, 'max-image-preview' => 'large', 'follow' => true), 'Public content must retain the default indexing policy.');
foreach (array(array('blog_public' => 0), array('search' => true), array('404' => true), array('_vonseowp_noindex' => '1')) as $flags) {
    $context = array_replace(array('blog_public' => 1), $flags);
    $robots = $frontend->filter_robots(array('index' => true, 'follow' => true, 'noarchive' => true));
    check(!empty($robots['noindex']) && !empty($robots['nofollow']) && !isset($robots['index']) && !isset($robots['follow']), 'Private/search/404/per-post rules must not have conflicting directives: ' . json_encode(array($flags, $robots)));
    check($robots['noarchive'] === true, 'Independent core/plugin directives must be preserved.');
}
$context = array('blog_public' => 1);
$robots = $frontend->filter_robots(array('noindex' => true, 'follow' => true, 'nosnippet' => true));
check(!isset($robots['index']) && $robots['noindex'] && $robots['follow'] && $robots['nosnippet'] && !isset($robots['nofollow']), 'Core embed noindex/follow and third-party restrictions must survive.');
$robots = $frontend->filter_robots(array('nofollow' => true, 'max-image-preview' => 'none', 'max-snippet' => 0, 'max-video-preview' => 0));
check(!isset($robots['follow']) && $robots['max-image-preview'] === 'none' && $robots['max-snippet'] === 0 && $robots['max-video-preview'] === 0, 'Third-party crawler limits must not be weakened.');
$robots = $frontend->filter_robots(array('noimageindex' => true));
check(!isset($robots['max-image-preview']) && $robots['noimageindex'], 'Noimageindex must not acquire a new preview allowance.');
$context = array('blog_public' => 1, 'singular' => false, '_vonseowp_noindex' => '1');
check(empty($frontend->filter_robots(array())['noindex']), 'A global post must not noindex archives.');
foreach (array(array('', false, ''), array('', true, ''), array('0', false, '0'), array('160', false, '160'), array(' 50 ', false, '50'),
    array('5000', false, '5000'), array('5001', false, ''), array('-1', false, ''), array('-1', true, '-1'), array('-2', true, ''),
    array('1e3', false, ''), array('12abc', false, ''), array("50\n", false, '50'), array(array('5'), true, ''), array(null, true, '')) as $case) {
    check(VonSEOWP_Frontend::sanitize_snippet_limit($case[0], $case[1]) === $case[2], 'Snippet limit sanitizing failed: ' . json_encode($case));
}
$context = array('blog_public' => 1, 'vonseowp_settings' => array('max_snippet' => '160'));
check($frontend->filter_robots(array())['max-snippet'] === '160', 'The site-wide snippet limit must reach the robots tag as a string, which wp_robots() prints as max-snippet:160.');
$context['vonseowp_settings']['max_snippet'] = '0';
$robots = $frontend->filter_robots(array());
check(!empty($robots['nosnippet']) && !isset($robots['max-snippet']), 'A zero snippet limit must become nosnippet.');
$context = array('blog_public' => 1, 'vonseowp_settings' => array('max_snippet' => '160'), '_vonseowp_max_snippet' => '50');
check($frontend->filter_robots(array())['max-snippet'] === '50', 'A post limit must override the site limit.');
$context['_vonseowp_max_snippet'] = '-1';
$robots = $frontend->filter_robots(array());
check(!isset($robots['max-snippet']) && !isset($robots['nosnippet']), 'A post set to no limit must clear the site limit.');
$context['_vonseowp_max_snippet'] = '0';
check(!empty($frontend->filter_robots(array())['nosnippet']), 'A post set to 0 must output nosnippet.');
$context = array('blog_public' => 1, 'singular' => false, 'vonseowp_settings' => array('max_snippet' => '160'), '_vonseowp_max_snippet' => '0');
check($frontend->filter_robots(array())['max-snippet'] === '160', 'Archives must use the site limit, not a global post value.');
$context = array('blog_public' => 1, 'vonseowp_settings' => array('max_snippet' => '0'));
check($frontend->filter_robots(array('max-snippet' => 300))['max-snippet'] === 300 && !isset($frontend->filter_robots(array('max-snippet' => 300))['nosnippet']),
    'An existing third-party snippet directive must be left alone.');
$robots = $frontend->filter_robots(array('noindex' => true));
check(!isset($robots['nosnippet']) && !isset($robots['max-snippet']), 'Noindex pages need no snippet directive.');
$context = array('blog_public' => 1, 'vonseowp_settings' => array('max_snippet' => '0'), 'post' => (object) array('ID' => 9, 'post_type' => 'attachment', 'post_content' => ''), '_vonseowp_max_snippet' => '-1');
check(!empty($frontend->filter_robots(array())['nosnippet']), 'Post values must apply only to managed content types.');

$rules = "User-agent: *\nDisallow: /wp-admin/\n\nSitemap: https://example.test/sitemap.xml";
check(VonSEOWP_Frontend::add_google_extended_rule($rules, array()) === $rules, 'Google-Extended must stay off by default.');
$blocked = VonSEOWP_Frontend::add_google_extended_rule($rules, array('block_google_extended' => 1));
check(strpos($blocked, "User-agent: Google-Extended\nDisallow: /\n\nUser-agent: *\n") === 0 && substr($blocked, -strlen($rules)) === $rules,
    'The Google-Extended group must come first, as its own group: ' . json_encode($blocked));
$dangling = "Sitemap: https://example.test/sitemap.xml\nUser-agent: *\n";
check(strpos(VonSEOWP_Frontend::add_google_extended_rule($dangling, array('block_google_extended' => 1)), "User-agent: Google-Extended\nDisallow: /\n\n") === 0,
    'A trailing User-agent line must never share the Google-Extended Disallow rule.');
foreach (array("User-agent: Google-Extended\r\nAllow: /\r\n", "user-agent:google-extended # mine\nDisallow: /private/") as $own) {
    check(VonSEOWP_Frontend::add_google_extended_rule($own, array('block_google_extended' => 1)) === $own, 'An owner-written Google-Extended group must win: ' . json_encode($own));
}
$context = array('vonseowp_settings' => array('robots_txt' => $rules, 'block_google_extended' => 1));
check($frontend->handle_robots_txt('core', true) === $blocked, 'Custom robots.txt must also carry the Google-Extended rule.');
check($frontend->handle_robots_txt('core', false) === 'core', 'Private sites keep the core robots.txt.');

$context = array('vonseowp_settings' => array('enable_toc' => 0));
$frontend->enqueue_assets();
check(empty($assets), 'Pages without TOC must not load TOC assets.');
$context['vonseowp_settings']['enable_toc'] = 1;
$frontend->enqueue_assets();
check(count($assets) === 2, 'Automatic TOC must enqueue both assets.');
$assets = array();
$context['_vonseowp_disable_toc'] = '1';
$frontend->enqueue_assets();
check(empty($assets), 'Disabled automatic TOC must not enqueue assets.');
$context['post'] = (object)array('ID' => 7, 'post_content' => '[vonseo_toc]');
$frontend->enqueue_assets();
check(count($assets) === 2, 'Explicit shortcodes must load assets even with automatic TOC disabled.');
$assets = array();
$context = array('singular' => false, 'vonseowp_settings' => array());
$wp_query = (object)array('posts' => array((object)array('post_content' => ''), (object)array('post_content' => '[vonseo_toc]')));
$frontend->enqueue_assets();
check(count($assets) === 2, 'Archive shortcodes outside the first post must load assets.');
$bom = "\xEF\xBB\xBF";
$bom_blocked = VonSEOWP_Frontend::add_google_extended_rule($bom . "User-agent: *\nDisallow: /wp-admin/\n", array('block_google_extended' => 1));
check(strpos($bom_blocked, "User-agent: Google-Extended\nDisallow: /\n\nUser-agent: *\n") === 0 && strpos($bom_blocked, $bom) === false,
    'A leading BOM must not end up after the Google-Extended group: ' . json_encode($bom_blocked));
$bom_owner = VonSEOWP_Frontend::add_google_extended_rule($bom . "User-agent: Google-Extended\nDisallow: /private/\n", array('block_google_extended' => 1));
check(substr_count(strtolower($bom_owner), 'user-agent: google-extended') === 1 && strpos($bom_owner, 'Disallow: /private/') !== false,
    'An owner group after a BOM must win, with no second Google-Extended group: ' . json_encode($bom_owner));

// Meta box: an empty field clears the post limit; an out-of-range one keeps the saved value.
$saved_meta = array();
function wp_verify_nonce($nonce, $action) { return $nonce === 'ok' && $action === 'vonseowp_meta_box' ? 1 : false; }
function wp_unslash($value) { return $value; }
function current_user_can($capability, $id = 0) { return true; }
function wp_is_post_revision($id) { return false; }
function get_post_type($id = null) { return 'post'; }
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function sanitize_textarea_field($value) { return trim(strip_tags((string) $value)); }
function update_post_meta($id, $key, $value) { $GLOBALS['saved_meta'][$key] = $value; return true; }
function delete_post_meta($id, $key) { unset($GLOBALS['saved_meta'][$key]); return true; }
require_once dirname(__DIR__) . '/includes/class-vonseowp-meta-box.php';
$meta_box = new VonSEOWP_Meta_Box();
$context = array('vonseowp_settings' => array());
foreach (array(array('50', '50'), array('6000', '50'), array('abc', '50'), array('-1', '-1'), array('0', '0'), array('', null)) as [$input, $expected]) {
    $_POST = array('vonseowp_meta_box_nonce' => 'ok', 'vonseowp_max_snippet' => $input);
    $meta_box->save_meta_box(7);
    check(($saved_meta['_vonseowp_max_snippet'] ?? null) === $expected, 'Meta box snippet limit for ' . json_encode($input) . ' gave ' . json_encode($saved_meta['_vonseowp_max_snippet'] ?? null));
}
$_POST = array();
echo 'Robots and asset tests passed (' . $assertions . ' assertions)' . PHP_EOL;
