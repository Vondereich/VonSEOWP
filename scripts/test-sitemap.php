<?php
/** Sitemap homepage entry and address, using the real class with modeled WordPress state. */
declare(strict_types=1);
define('ABSPATH', __DIR__);
$assertions = 0;
$state = array('show_on_front' => 'posts', 'page_on_front' => 0, 'blog_public' => 1, 'last_modified' => '2026-12-17 15:37:10',
    'front' => null, 'query' => array());
class VonSEOWP_Content_Types { public static function get_sitemap_types(array $options): array { return array(); } }
class VonSEOWP_Taxonomies { public static function get_enabled(): array { return array(); } }
function add_action(string $hook, $callback, int $priority = 10, int $args = 1): void {}
function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): void {}
/** @param mixed $default @return mixed */
function get_option(string $name, $default = false) { return $GLOBALS['state'][$name] ?? $default; }
/** @return object|null */
function get_post(int $id) { $front = $GLOBALS['state']['front']; return $front && $front->ID === $id ? $front : null; }
/** @return mixed */
function get_post_meta(int $id, string $key, bool $single = false) { return ''; }
function get_the_modified_date(string $format, ?object $post = null): string { return $post ? $post->modified : ''; }
/** @return string|false */
function get_lastpostmodified(string $timezone = 'server', string $post_type = 'any') { return $GLOBALS['state']['last_modified'] ?: false; }
/** @param mixed $default @return mixed */
function get_query_var(string $name, $default = '') { return $GLOBALS['state']['query'][$name] ?? $default; }
function home_url(string $path = ''): string { return 'https://example.invalid' . $path; }
function esc_url(string $url): string { return $url; }
function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
require dirname(__DIR__) . '/includes/class-vonseowp-sitemap.php';
function vonseowp_sitemap_check(bool $condition, string $message): void {
    $GLOBALS['assertions']++;
    if (!$condition) throw new RuntimeException($message);
}
function vonseowp_sitemap_xml(): string {
    // Private methods are invokable through reflection since PHP 8.1; 7.4 and 8.0 still need setAccessible().
    $method = new ReflectionMethod('VonSEOWP_Sitemap', 'output_xml');
    if (PHP_VERSION_ID < 80100) $method->setAccessible(true);
    ob_start();
    $method->invoke(new VonSEOWP_Sitemap(), array());
    return (string) ob_get_clean();
}
// A posts homepage changes with its latest post: GMT time in W3C format.
vonseowp_sitemap_check(strpos(vonseowp_sitemap_xml(), '<url><loc>https://example.invalid/</loc><lastmod>2026-12-17T15:37:10+00:00</lastmod></url>') !== false,
    'A posts homepage needs the latest post time as a W3C lastmod.');
$state['last_modified'] = '';
vonseowp_sitemap_check(strpos(vonseowp_sitemap_xml(), '<url><loc>https://example.invalid/</loc></url>') !== false, 'Without posts the homepage has no lastmod.');
// A static front page changes when that page is edited.
$state['show_on_front'] = 'page';
$state['page_on_front'] = 5;
$state['front'] = (object) array('ID' => 5, 'post_status' => 'publish', 'post_password' => '', 'modified' => '2026-11-01T10:00:00+08:00');
vonseowp_sitemap_check(strpos(vonseowp_sitemap_xml(), '<url><loc>https://example.invalid/</loc><lastmod>2026-11-01T10:00:00+08:00</lastmod></url>') !== false,
    'A static front page needs its own modified time as lastmod.');
$xml = vonseowp_sitemap_xml();
vonseowp_sitemap_check(strpos($xml, '<priority>') === false && strpos($xml, '<changefreq>') === false, 'Priority and changefreq are not output.');
// /sitemap.xml must not be redirected to /sitemap.xml/ by the canonical redirect.
$sitemap = new VonSEOWP_Sitemap();
$state['query'] = array('vonseowp_sitemap' => '1');
vonseowp_sitemap_check($sitemap->keep_sitemap_url('https://example.invalid/sitemap.xml/') === false, 'Sitemap requests must not be canonically redirected.');
$state['query'] = array();
vonseowp_sitemap_check($sitemap->keep_sitemap_url('https://example.invalid/page/') === 'https://example.invalid/page/', 'Other redirects must be left alone.');
echo 'Sitemap tests passed (' . $assertions . ' assertions; actual class, modeled WordPress state)' . PHP_EOL;
