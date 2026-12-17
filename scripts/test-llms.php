<?php
/** llms.txt default handling: saved copies of VonSEO's own defaults follow the current template. */
declare(strict_types=1);
define('ABSPATH', __DIR__);
$assertions = 0;
$site = array('name' => 'Kedai A &amp; B', 'description' => 'Barang &amp; servis');
function add_action(string $hook, $callback, int $priority = 10, int $args = 1): void {}
function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): void {}
/** @param mixed $value @return mixed */
function apply_filters(string $hook, $value) { return $value; }
function __(string $text, string $domain = ''): string { return $text; }
function get_bloginfo(string $key): string { return $GLOBALS['site'][$key] ?? ''; }
function home_url(string $path = ''): string { return 'https://example.invalid' . $path; }
function wp_strip_all_tags(string $text): string { return strip_tags($text); }
require dirname(__DIR__) . '/includes/class-vonseowp-llm.php';
function vonseowp_llms_check(bool $condition, string $message): void {
    $GLOBALS['assertions']++;
    if (!$condition) throw new RuntimeException($message);
}
$default = VonSEOWP_LLM::get_default_template();
vonseowp_llms_check(strpos($default, '# Kedai A & B') === 0, 'The default template must decode the site title.');
vonseowp_llms_check(VonSEOWP_LLM::is_default_content('') && VonSEOWP_LLM::resolve_content(array()) === $default, 'Empty content is the default.');
vonseowp_llms_check(VonSEOWP_LLM::is_default_content(str_replace("\n", "\r\n", $default) . "\r\n"),
    'The current default submitted from the textarea (CRLF) must stay automatic.');
// 2.5.4 pre-filled the field with the escaped site title, which browsers submitted back as typed text.
$legacy = "# Kedai A &amp; B\r\n\r\n> Barang &amp; servis\r\n\r\n## Key Resources\r\n\r\n- [Home Page](https://example.invalid/): Main entry point.\r\n"
    . "- [XML Sitemap](https://example.invalid/sitemap.xml): Full index of pages.\r\n\r\n## About\r\nCreated for AI Engine Optimization (AEO).";
vonseowp_llms_check(VonSEOWP_LLM::resolve_content(array('llms_txt_content' => $legacy)) === $default,
    'A saved 2.5.4 default must be replaced by the current default.');
$reset_without_tagline = "# Kedai A & B\n\n## Key Resources\n\n- [Home Page](https://example.invalid/): Main entry point.\n"
    . "- [XML Sitemap](https://example.invalid/sitemap.xml): Full index of pages.\n\n## About\nCreated for AI Engine Optimization (AEO).";
vonseowp_llms_check(VonSEOWP_LLM::is_default_content($reset_without_tagline), 'The 2.5.4 Reset template without a tagline must count as the default.');
$older = "# Kedai A & B\n\n> Barang & servis\n\n## Key Resources\n\n- [Home Page](https://example.invalid/): Main entry point for the website.\n"
    . "- [XML Sitemap](https://example.invalid/sitemap.xml): Detailed index of all public pages for crawling.\n\n## About\n\n"
    . 'This file provides a curated summary of site content for search crawlers and specialized data agents.';
vonseowp_llms_check(VonSEOWP_LLM::is_default_content($older), 'An earlier public-file default must count as the default.');
$custom = $legacy . "\n\n## Products\n\n- [Shop](https://example.invalid/shop/)";
vonseowp_llms_check(!VonSEOWP_LLM::is_default_content($custom) && VonSEOWP_LLM::resolve_content(array('llms_txt_content' => $custom)) === $custom,
    'Edited content must be kept exactly.');
$site['name'] = 'Kedai Baru';
vonseowp_llms_check(!VonSEOWP_LLM::is_default_content($legacy), 'A default saved under an older site title is treated as the owner\'s text.');
echo 'llms.txt tests passed (' . $assertions . ' assertions)' . PHP_EOL;
