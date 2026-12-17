<?php
/**
 * llms.txt endpoint
 */
if (!defined('ABSPATH')) exit;

if (false) {
    require_once dirname(__DIR__) . '/_wp_stubs.php';
}

class VonSEOWP_LLM {

    public function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'render_llms_txt'), 0);
    }

    /**
     * Add rewrite rule for /llms.txt
     */
    public function add_rewrite_rules(): void {
        add_rewrite_rule('llms\.txt$', 'index.php?vonseowp_llm=1', 'top');
    }

    /**
     * Register query var
     */
    public function add_query_vars(array $vars): array {
        $vars[] = 'vonseowp_llm';
        return $vars;
    }

    /**
     * Render the llms.txt content
     */
    public function render_llms_txt(): void {
        if (get_query_var('vonseowp_llm')) {
            $options = get_option('vonseowp_settings', array());
            $options = is_array($options) ? $options : array();
            $enabled = isset($options['enable_llms_txt']) ? (bool)$options['enable_llms_txt'] : true;

            if (!$enabled || !get_option('blog_public')) {
                global $wp_query;
                $wp_query->set_404();
                status_header(404);
                nocache_headers();
                header('X-Robots-Tag: noindex, nofollow');
                include(get_query_template('404'));
                exit;
            }

            header('Content-Type: text/plain; charset=utf-8');
            header('X-Robots-Tag: index, follow');
            header('X-Content-Type-Options: nosniff');
            nocache_headers();

            echo self::prepare_plain_text($this->get_content($options)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain + nosniff; HTML escaping would corrupt Markdown.
            exit;
        }
    }

    /**
     * Get default llms.txt template
     */
    public function get_content(array $options): string {
        return self::resolve_content($options);
    }

    /** Saved text, or the current default when nothing custom is saved. */
    public static function resolve_content(array $options): string {
        $saved = (string) ($options['llms_txt_content'] ?? '');
        return self::is_default_content($saved) ? self::get_default_template() : $saved;
    }

    /**
     * True when saved text is empty or one of VonSEO's own defaults for this site, current or from an earlier
     * version. Earlier versions saved their default into the setting, which froze it; such copies follow the current default.
     */
    public static function is_default_content(string $content): bool {
        $content = self::normalize_lines($content);
        if ($content === '') return true;
        foreach (self::known_defaults() as $template) {
            if (self::normalize_lines($template) === $content) return true;
        }
        return false;
    }

    private static function normalize_lines(string $text): string {
        return trim(str_replace(array("\r\n", "\r"), "\n", $text));
    }

    /** @return string[] The current default and the defaults earlier versions pre-filled into the settings field. */
    private static function known_defaults(): array {
        $templates = array(self::get_default_template());
        $home_url = home_url('/');
        $sitemap = home_url('/sitemap.xml');
        $raw_name = (string) get_bloginfo('name');
        $raw_desc = (string) get_bloginfo('description');
        $names = array_unique(array($raw_name, self::decode_site_text($raw_name)));
        $descs = array_unique(array($raw_desc, self::decode_site_text($raw_desc)));
        $abouts = array(
            'This file provides a curated summary of site content for search crawlers and specialized data agents.',
            'This file provides a curated summary of site content for Large Language Models (LLMs) and AI crawlers.',
        );
        foreach ($names as $name) {
            foreach ($descs as $desc) {
                // Settings field default and Reset button template in 2.5.4 and earlier (Reset left out an empty tagline).
                $aeo = "## Key Resources\n\n- [Home Page]({$home_url}): Main entry point.\n"
                    . "- [XML Sitemap]({$sitemap}): Full index of pages.\n\n## About\nCreated for AI Engine Optimization (AEO).";
                $templates[] = "# {$name}\n\n> {$desc}\n\n" . $aeo;
                $templates[] = "# {$name}\n\n" . $aeo;
                $resources = "## Key Resources\n\n- [Home Page]({$home_url}): Main entry point for the website.\n"
                    . "- [XML Sitemap]({$sitemap}): Detailed index of all public pages for crawling.\n\n## About\n\n";
                foreach ($abouts as $about) {
                    $templates[] = "# {$name}\n\n> {$desc}\n\n" . $resources . $about;
                    $templates[] = "# {$name}\n\n" . $resources . $about;
                }
            }
        }
        return array_unique($templates);
    }

    /**
     * Plain-text Markdown must keep literal '>' and '&'. Saved content is already tag-stripped by
     * sanitize_textarea_field(); this removes any remaining markup and NUL bytes without entity-encoding.
     */
    public static function prepare_plain_text(string $content): string {
        // Textarea submissions use CRLF; serve the conventional LF line endings for a web text file.
        return str_replace(array("\r\n", "\r", "\0"), array("\n", "\n", ''), wp_strip_all_tags($content));
    }

    private static function decode_site_text(string $text): string {
        // Core stores the site title/tagline HTML-escaped; plain text needs the literal characters.
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Default llms.txt, also used by the Reset button in the settings screen. */
    public static function get_default_template(): string {
        $site_name = self::decode_site_text((string) get_bloginfo('name'));
        $site_desc = trim(self::decode_site_text((string) get_bloginfo('description')));
        $home_url  = home_url('/');
        $sitemap   = home_url('/sitemap.xml');

        $template = "# {$site_name}\n\n";
        if ($site_desc !== '') $template .= "> {$site_desc}\n\n";
        $template .= "## " . __('Key Resources', 'vonseo') . "\n\n";
        $template .= "- [" . __('Home Page', 'vonseo') . "]({$home_url}): " . __('Main entry point for the website.', 'vonseo') . "\n";
        $template .= "- [" . __('XML Sitemap', 'vonseo') . "]({$sitemap}): " . __('Detailed index of all public pages for crawling.', 'vonseo') . "\n\n";
        $template .= "## " . __('About', 'vonseo') . "\n\n";
        $template .= __('This file summarizes the main resources of this site for AI tools that read llms.txt.', 'vonseo');

        return apply_filters('vonseowp_llms_txt_default_template', $template);
    }
}
