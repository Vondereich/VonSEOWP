<?php
/** Render every settings section with native WordPress APIs; no database writes. */
declare(strict_types=1);
// WordPress root: first argument, or the VONSEOWP_WP_ROOT environment variable.
$root = rtrim((string) ($argv[1] ?? getenv('VONSEOWP_WP_ROOT') ?: ''), '/\\');
if ($root === '') {
    echo 'Native settings render SKIPPED: pass a WordPress root or set VONSEOWP_WP_ROOT.' . PHP_EOL;
    exit(0);
}
if (!is_file($root . '/wp-load.php')) throw new RuntimeException('No wp-load.php in ' . $root . '.');
define('DISABLE_WP_CRON', true);
require_once $root . '/wp-includes/plugin.php';
add_filter('option_active_plugins', static function (): array { return array(); });
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once dirname(__DIR__) . '/includes/class-vonseowp-admin.php';
require_once dirname(__DIR__) . '/includes/class-vonseowp-content-types.php';
require_once dirname(__DIR__) . '/includes/class-vonseowp-taxonomies.php';
require_once dirname(__DIR__) . '/includes/class-vonseowp-frontend.php';
require_once dirname(__DIR__) . '/includes/class-vonseowp-llm.php';
$before = get_option('vonseowp_settings');
$assertions = 0;
// Override the final read, including false for an absent option, without changing stored data.
foreach (array(false, array(), 'invalid', array('llms_txt_content' => '# Custom summary')) as $fixture) {
    $filter = static function () use ($fixture) { return $fixture; };
    add_filter('option_vonseowp_settings', $filter);
    add_filter('default_option_vonseowp_settings', $filter);
    ob_start();
    try {
        include dirname(__DIR__) . '/admin/partials/vonseowp-admin-display.php';
        $html = (string) ob_get_contents();
    } finally {
        ob_end_clean();
        remove_filter('option_vonseowp_settings', $filter);
        remove_filter('default_option_vonseowp_settings', $filter);
    }
    foreach (array('id="tab-llm"', 'id="tab-transfer"', 'class="von-form-actions"', '</textarea>') as $marker) {
        if (strpos($html, $marker) === false) throw new RuntimeException('Settings render incomplete: ' . $marker);
        $assertions++;
    }
    $expected = is_array($fixture) && isset($fixture['llms_txt_content'])
        ? $fixture['llms_txt_content'] : VonSEOWP_LLM::get_default_template();
    if (strpos($html, esc_textarea($expected)) === false) throw new RuntimeException('llms.txt text changed or failed to render.');
    $assertions++;
}
// Saving must be confirmed once. The partial is already loaded above, so only the notice prints here.
if (!defined('VONSEOWP_PATH')) define('VONSEOWP_PATH', dirname(__DIR__) . '/');
$allow = static function (array $caps): array { return array('manage_options' => true) + $caps; };
add_filter('user_has_cap', $allow);
add_settings_error('general', 'settings_updated', 'Settings saved.', 'success');
ob_start();
(new ReflectionClass('VonSEOWP_Admin'))->newInstanceWithoutConstructor()->render_settings_page();
$notice = (string) ob_get_clean();
remove_filter('user_has_cap', $allow);
if (substr_count($notice, 'Settings saved.') !== 1 || strpos($notice, 'notice-success') === false) {
    throw new RuntimeException('The settings page must confirm a save with one success notice.');
}
$assertions++;
if (get_option('vonseowp_settings') !== $before) throw new RuntimeException('Rendering changed stored settings.');
echo 'Native settings render passed (' . $assertions . ' assertions; missing, empty, malformed and saved settings)' . PHP_EOL;
