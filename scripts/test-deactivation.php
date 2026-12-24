<?php
/** Deactivation cleanup, using the real plugin file with recorded WordPress calls. */
declare(strict_types=1);
define('ABSPATH', __DIR__);
$assertions = 0;
$hooks = array();
$deleted = array();
$unscheduled = array();
function plugin_dir_path(string $file): string { return dirname($file) . '/'; }
function plugin_dir_url(string $file): string { return 'https://example.invalid/'; }
function add_action(string $hook, $callback, int $priority = 10, int $args = 1): void {}
function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): void {}
function register_activation_hook(string $file, $callback): void { $GLOBALS['hooks']['activation'] = $callback; }
function register_deactivation_hook(string $file, $callback): void { $GLOBALS['hooks']['deactivation'] = $callback; }
function delete_option(string $name): bool { $GLOBALS['deleted'][] = $name; return true; }
function wp_unschedule_hook(string $hook): void { $GLOBALS['unscheduled'][] = $hook; }
require dirname(__DIR__) . '/vonseo.php';
function vonseowp_deactivation_check(bool $condition, string $message): void {
    $GLOBALS['assertions']++;
    if (!$condition) throw new RuntimeException($message);
}
vonseowp_deactivation_check(isset($hooks['deactivation']) && is_callable($hooks['deactivation']), 'The deactivation hook must be registered.');
call_user_func($hooks['deactivation']);
// Stored rules would keep sending /sitemap.xml and /llms.txt to the homepage after deactivation.
vonseowp_deactivation_check($deleted === array('rewrite_rules'), 'Deactivation must clear only the stored rewrite rules, never settings.');
vonseowp_deactivation_check($unscheduled === array('vonseowp_indexnow_submit'), 'Deactivation must unschedule IndexNow submissions.');
echo 'Deactivation tests passed (' . $assertions . ' assertions; actual plugin file, recorded WordPress calls)' . PHP_EOL;
