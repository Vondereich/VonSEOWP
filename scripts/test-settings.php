<?php
/** Portable settings lifecycle regressions; native database coverage is separate. */
declare(strict_types=1);
define('ABSPATH', __DIR__);
$options = array('blogname' => 'Old title', 'blogdescription' => 'Old tagline');
$actions = array();
$sanitizers = array();
$assertions = 0;
function add_action(string $hook, callable $callback, int $priority = 10, int $accepted = 1): void {
    $GLOBALS['actions'][$hook][] = array($callback, $accepted);
}
function remove_action(string $hook, callable $callback, int $priority = 10): void {
    foreach ($GLOBALS['actions'][$hook] ?? array() as $key => $entry) {
        if ($entry[0] === $callback) unset($GLOBALS['actions'][$hook][$key]);
    }
}
/** @param mixed ...$args */
function do_action(string $hook, ...$args): void {
    foreach ($GLOBALS['actions'][$hook] ?? array() as $entry) call_user_func_array($entry[0], array_slice($args, 0, $entry[1]));
}
function register_setting(string $group, string $name, array $args): void { $GLOBALS['sanitizers'][$name] = $args['sanitize_callback']; }
/** @param mixed $default @return mixed */
function get_option(string $name, $default = false) { return $GLOBALS['options'][$name] ?? $default; }
/** @param mixed $value */
function update_option(string $name, $value): bool {
    $old = get_option($name);
    $exists = array_key_exists($name, $GLOBALS['options']);
    if (isset($GLOBALS['sanitizers'][$name])) {
        $value = call_user_func($GLOBALS['sanitizers'][$name], $value);
        if (!$exists) $value = call_user_func($GLOBALS['sanitizers'][$name], $value);
    }
    $GLOBALS['options'][$name] = $value;
    if ($exists && $value !== $old) do_action('update_option_' . $name, $old, $value, $name);
    return $value !== $old;
}
function get_post_types(array $args = array(), string $output = 'names'): array {
    return array('post' => (object) array('_builtin' => true), 'page' => (object) array('_builtin' => true));
}
function sanitize_key(string $text): string { return strtolower($text); }
function get_taxonomies(array $args = array(), string $output = 'names'): array {
    return array_fill_keys(array('category', 'post_tag'), (object) array('public' => true, 'publicly_queryable' => true, '_builtin' => true));
}
/** @param mixed $value @return mixed */
function wp_unslash($value) { return is_array($value) ? array_map('wp_unslash', $value) : (is_string($value) ? stripslashes($value) : $value); }
function sanitize_text_field(string $text): string { return trim(strip_tags($text)); }
function sanitize_textarea_field(string $text): string { return sanitize_text_field($text); }
function esc_url_raw(string $text): string { return $text; }
function vonseowp_settings_check(bool $condition, string $message): void {
    $GLOBALS['assertions']++;
    if (!$condition) throw new RuntimeException($message);
}
require dirname(__DIR__) . '/includes/class-vonseowp-content-types.php';
require dirname(__DIR__) . '/includes/class-vonseowp-taxonomies.php';
require dirname(__DIR__) . '/includes/class-vonseowp-admin.php';
require dirname(__DIR__) . '/includes/class-vonseowp-frontend.php';
$admin = new VonSEOWP_Admin();
do_action('admin_init');
$flags = array('enable_og', 'enable_sitemap', 'sitemap_posts', 'sitemap_pages', 'enable_404_log',
    'auto_image_alt', 'auto_image_title', 'redirect_attachments', 'enable_indexnow',
    'enable_rss_footer', 'enable_toc', 'enable_llms_txt');
$raw = array('seo_post_types' => array('post', 'page'), 'home_title' => 'Old title', 'home_desc' => 'Old tagline');
$once = $admin->sanitize_settings($raw);
vonseowp_settings_check($admin->sanitize_settings($once) === $once, 'Sanitization must be idempotent, including saved OFF flags.');
foreach (array(0, '0', false, null, '', 'false', 'yes', 'on', 2, '2', array(1)) as $value) {
    $result = $admin->sanitize_settings(array_merge($raw, array_fill_keys($flags, $value)));
    foreach ($flags as $flag) vonseowp_settings_check($result[$flag] === 0, 'Disabled/malformed flag became enabled: ' . $flag);
}
foreach (array(1, '1', true) as $value) {
    $result = $admin->sanitize_settings(array_merge($raw, array_fill_keys($flags, $value)));
    foreach ($flags as $flag) vonseowp_settings_check($result[$flag] === 1, 'Explicit checked value must remain enabled: ' . $flag);
    vonseowp_settings_check($admin->sanitize_settings($result) === $result, 'Enabled settings must also be idempotent.');
}
update_option('vonseowp_settings', $raw);
foreach ($flags as $flag) vonseowp_settings_check(get_option('vonseowp_settings')[$flag] === 0, 'First-save double sanitization enabled: ' . $flag);
update_option('blogname', 'New title');
update_option('blogdescription', 'New tagline');
$saved = get_option('vonseowp_settings');
foreach ($flags as $flag) vonseowp_settings_check($saved[$flag] === 0, 'Core title/tagline synchronization enabled: ' . $flag);
vonseowp_settings_check($saved['home_title'] === 'New title' && $saved['home_desc'] === 'New tagline', 'Core sync must still update text.');
$saved = array_merge($saved, array_fill_keys($flags, 1), array('home_title' => 'Plugin title', 'home_desc' => 'Plugin tagline'));
update_option('vonseowp_settings', $saved);
vonseowp_settings_check(get_option('blogname') === 'Plugin title' && get_option('blogdescription') === 'Plugin tagline', 'Plugin-to-core synchronization must remain functional.');
update_option('blogname', 'Final title');
foreach ($flags as $flag) vonseowp_settings_check(get_option('vonseowp_settings')[$flag] === 1, 'Core sync must preserve explicit ON: ' . $flag);
// options.php passes unslashed values; first-save double sanitization and core sync must keep backslashes.
unset($options['vonseowp_settings']);
$backslash = array('seo_post_types' => array('post', 'page'), 'home_title' => 'AC\\DC title',
    'robots_txt' => "User-agent: *\nDisallow: /a\\b", 'llms_txt_content' => 'C:\\docs\\llms', 'redirects_list' => '/old\\x -> /new');
update_option('vonseowp_settings', $backslash);
$saved = get_option('vonseowp_settings');
foreach (array('home_title', 'robots_txt', 'llms_txt_content', 'redirects_list') as $key) {
    vonseowp_settings_check($saved[$key] === $backslash[$key], 'First save must preserve backslashes: ' . $key);
}
update_option('blogdescription', 'Tagline after backslash save');
$saved = get_option('vonseowp_settings');
foreach (array('robots_txt', 'llms_txt_content', 'redirects_list') as $key) {
    vonseowp_settings_check($saved[$key] === $backslash[$key], 'Core tagline sync must preserve backslashes: ' . $key);
}
vonseowp_settings_check(!array_key_exists('remove_category_base', $admin->sanitize_settings(array('remove_category_base' => 1))),
    'Retired Category Base control must not be saved.');
foreach (array('|' => '|', "\xE2\x80\xA2" => "\xE2\x80\xA2", '-' => '-', '<b>' => '-', '>>' => '-', '' => '-') as $input => $expected) {
    vonseowp_settings_check($admin->sanitize_settings(array('separator' => (string) $input))['separator'] === $expected,
        'Title separator must be restricted to the offered choices: ' . $input);
}
$help = (string) file_get_contents(dirname(__DIR__) . '/admin/partials/vonseowp-admin-display.php');
vonseowp_settings_check(strpos($help, 'remove_category_base') === false, 'Retired Category Base control must not render.');
vonseowp_settings_check(strpos($help, "\$vonseowp_options['enable_rss_footer'] ?? 0") !== false,
    'RSS footer UI default must match the OFF runtime default.');
foreach (array('How to Use VonSEO', 'Category and Tag SEO', 'SEO & Indexing Disclaimer', 'Privacy & Data Policy',
    'does not guarantee', 'not background telemetry', '12-hour expiry', 'public text endpoint',
    'up to 50 requested URLs', 'does not store visitor IP addresses', 'sessionStorage only') as $copy) {
    vonseowp_settings_check(strpos($help, $copy) !== false, 'Tutorial/policy disclosure missing: ' . $copy);
}
vonseowp_settings_check(strpos($help, 'Getting Started with VonSEOWP v2.0') === false
    && strpos($help, 'zero database bloat') === false, 'Stale tutorial version or absolute performance claim remains.');
foreach (array('' => '', '0' => '0', '160' => '160', '-1' => '', '9000' => '', 'abc' => '') as $input => $expected) {
    vonseowp_settings_check($admin->sanitize_settings(array('max_snippet' => (string) $input))['max_snippet'] === $expected,
        'Site snippet limit must be empty or 0-5000: ' . $input);
}
vonseowp_settings_check($admin->sanitize_settings(array())['block_google_extended'] === 0
    && $admin->sanitize_settings(array('block_google_extended' => '1'))['block_google_extended'] === 1, 'Google-Extended must be an off-by-default flag.');
foreach (array('Organization' => 'Organization', 'Person' => 'Person', 'person' => 'Organization', 'Thing' => 'Organization', '' => 'Organization') as $input => $expected) {
    vonseowp_settings_check($admin->sanitize_settings(array('schema_org_type' => (string) $input))['schema_org_type'] === $expected,
        'Site entity type must be Organization or Person: ' . $input);
}
vonseowp_settings_check(strpos($help, 'name="vonseowp_settings[schema_org_type]"') !== false, 'The Organization/Person choice must render.');
vonseowp_settings_check(strpos($help, 'name="vonseowp_settings[max_snippet]"') !== false
    && strpos($help, 'name="vonseowp_settings[block_google_extended]"') !== false, 'The snippet and Google-Extended settings must render.');
vonseowp_settings_check(strpos($help, 'AEO') === false && strpos($help, 'Pro Rules') === false, 'Settings must not use promotional AEO or Pro wording.');
// Saving VonSEO's own llms.txt default (as the textarea submits it) keeps llms.txt automatic; edited text is kept.
function get_bloginfo(string $key): string { return $key === 'name' ? 'Site' : ''; }
function home_url(string $path = ''): string { return 'https://example.invalid' . $path; }
/** @param mixed $value @return mixed */
function apply_filters(string $hook, $value) { return $value; }
function __(string $text, string $domain = ''): string { return $text; }
require dirname(__DIR__) . '/includes/class-vonseowp-llm.php';
$llms_default = str_replace("\n", "\r\n", VonSEOWP_LLM::get_default_template());
vonseowp_settings_check($admin->sanitize_settings(array('llms_txt_content' => $llms_default))['llms_txt_content'] === '',
    'Saving the default llms.txt text must store it as automatic.');
vonseowp_settings_check($admin->sanitize_settings(array('llms_txt_content' => '# Site custom'))['llms_txt_content'] === '# Site custom',
    'Edited llms.txt text must be stored.');
echo 'Settings tests passed (' . $assertions . ' assertions; modeled options lifecycle and help contracts)' . PHP_EOL;
