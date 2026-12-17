<?php
/** Portable inspector regressions; shared frontend fixtures also verify rendered head parity. */
declare(strict_types=1);
require __DIR__ . '/test-social-meta.php';

class WP_Post {
    public int $ID;
    public string $post_type = 'post';
    public string $post_status = 'publish';
    public string $post_password = '';
    public string $post_title = 'Inspector title';
    public string $post_content = 'Inspector content';
    public int $post_author = 1;
    public function __construct(int $id) { $this->ID = $id; }
}
class WP_Term {
    public int $term_id = 1;
    public string $taxonomy = 'category';
    public int $count = 1;
    public function __construct(object $term) {}
}
class WP_Error {
    public string $code;
    public function __construct(string $code, string $message) { $this->code = $code; }
}
class WP_Query {
    public array $posts = array();
    public ?WP_Post $post = null;
    public bool $is_admin = true;
    public bool $is_home = false;
    public function __construct(array $args = array()) {
        if ($args) $this->query($args);
    }
    public function query(array $args): void {
        $id = $args['p'] ?? $args['page_id'] ?? 11;
        $this->post = $GLOBALS['state']['posts'][$id] ?? null;
        $this->posts = $this->post ? array(($args['fields'] ?? '') === 'ids' ? $id : $this->post) : array();
        if (($args['has_password'] ?? null) === false && $this->post && $this->post->post_password !== '') $this->posts = array();
        $GLOBALS['state']['queried'] = $id;
    }
}
class VonSEOWP_Taxonomies {
    public static function get_current(): ?WP_Term { return null; }
    public static function get_enabled(): array { return array('category'); }
    public static function get_available(): array { return array('category' => (object) array()); }
}
function current_user_can(string $capability, int $id = 0): bool { return $GLOBALS['inspector_allowed']; }
function flush_rewrite_rules(): void {}
function is_category(): bool { return false; }
function is_tag(): bool { return false; }
function is_tax(): bool { return false; }
/** @param mixed $value */
function is_wp_error($value): bool { return $value instanceof WP_Error; }
function get_term(int $id): ?WP_Term { return $id === 1 ? new WP_Term((object) array()) : null; }
/** @return mixed */
function get_term_meta(int $id, string $key, bool $single = true) { return $GLOBALS['inspector_term_meta'][$key] ?? ''; }
function get_term_link(WP_Term $term): string { return 'https://example.invalid/category/test/'; }
function get_terms(array $args): array { return array(1); }
function get_edit_post_link(int $id, string $context = ''): string { return 'edit.php?post=' . $id; }
function get_edit_term_link(int $id): string { return 'term.php?tag_ID=' . $id; }

require dirname(__DIR__) . '/includes/class-vonseowp-sitemap.php';
require dirname(__DIR__) . '/includes/class-vonseowp-url-inspector.php';
$inspector_allowed = true;
$inspector_term_meta = array();
$assertions = 0;
$item = new WP_Post(11);
vonseowp_social_reset(array('posts' => array(11 => $item), 'current' => 11, 'queried' => 11,
    'meta' => array(11 => array('_vonseowp_description' => 'Manual', '_vonseowp_image' => '/media/card.jpg'))));
$frontend = new VonSEOWP_Frontend();
$sitemap = new VonSEOWP_Sitemap();
$inspector = new VonSEOWP_URL_Inspector($frontend, $sitemap);
$state_before = serialize($state);
$meta = $frontend->resolve_meta_tags();
vonseowp_social_check($meta['sources']['description'] === 'post_description' && $meta['desc'] === 'Manual', 'Description value/provenance must resolve together.');
vonseowp_social_check($meta['sources']['image'] === 'post_image' && $meta['image'] === 'https://example.invalid/media/card.jpg', 'Image provenance must follow URL normalization.');
vonseowp_social_check(serialize($state) === $state_before, 'Resolver must not mutate settings or post data.');
foreach (array('excerpt' => 'Excerpt', 'generated_description' => 'Generated', 'content' => 'Inspector content') as $source => $expected) {
    $state['meta'][11]['_vonseowp_description'] = '';
    $state['excerpts'] = $source === 'excerpt' ? array(11 => 'Excerpt') : array();
    $state['meta'][11]['wpai_meta_description'] = $source === 'generated_description' ? 'Generated' : '';
    $details = VonSEOWP_Frontend::resolve_description_details($item);
    vonseowp_social_check($details === array('value' => $expected, 'source' => $source), 'Wrong description source: ' . $source);
}
$inspector_allowed = false;
vonseowp_social_check(is_wp_error($inspector->inspect('post', 11)), 'Direct inspection must check administrator access.');
vonseowp_social_check($inspector->search('post', '', 1) === array('items' => array(), 'has_next' => false), 'Search must check administrator access.');
$inspector_allowed = true;
foreach (array(array('remote', 11), array('post', 0), array('post', -1), array('post', 999), array('term', 999)) as $invalid) {
    vonseowp_social_check(is_wp_error($inspector->inspect($invalid[0], $invalid[1])), 'Invalid/unavailable objects must be rejected.');
}
foreach (array('secret', '0') as $password) {
    $item->post_password = $password;
    $result = $inspector->inspect('post', 11);
    vonseowp_social_check($result['withheld'] && $result['metadata'] === array(), 'Protected content must not expose a metadata preview.');
    vonseowp_social_check(in_array('password', $result['sitemap']['reasons'], true), 'Every literal password must exclude sitemap output.');
}
$item->post_password = '';
foreach (array('draft', 'private', 'future', 'trash') as $status) {
    $item->post_status = $status;
    $result = $inspector->inspect('post', 11);
    vonseowp_social_check($result['withheld'] && in_array('not_published', $result['sitemap']['reasons'], true), 'Non-public status must withhold metadata: ' . $status);
}
$item->post_status = 'publish';
$original_query = $GLOBALS['wp_query'] = new stdClass();
$original_main = $GLOBALS['wp_the_query'] = new stdClass();
$original_post = $GLOBALS['post'];
$result = $inspector->inspect('post', 11);
vonseowp_social_check(!is_wp_error($result) && $result['metadata']['desc'] === 'Inspector content', 'Valid post should resolve.');
vonseowp_social_check($GLOBALS['wp_query'] === $original_query && $GLOBALS['wp_the_query'] === $original_main && $GLOBALS['post'] === $original_post, 'Inspection must restore replaced query/post globals.');
$state['meta'][11]['_vonseowp_noindex'] = '1';
vonseowp_social_check(in_array('noindex', $sitemap->inspect_entry($item)['reasons'], true), 'Noindex sitemap reason missing.');
$state['meta'][11]['_vonseowp_noindex'] = '';
$state['settings']['seo_post_types'] = array('page');
vonseowp_social_check(in_array('post_type_disabled', $sitemap->inspect_entry($item)['reasons'], true), 'Disabled content type reason missing.');
$state['settings']['enable_sitemap'] = 0;
vonseowp_social_check(in_array('sitemap_disabled', $sitemap->inspect_entry($item)['reasons'], true), 'Disabled sitemap reason missing.');
$term = new WP_Term((object) array());
$term->count = 0;
$inspector_term_meta = array('_vonseowp_noindex' => '1', '_vonseowp_canonical' => 'https://other.invalid/');
$reasons = $sitemap->inspect_entry($term)['reasons'];
foreach (array('empty_term', 'noindex', 'term_canonical') as $reason) {
    vonseowp_social_check(in_array($reason, $reasons, true), 'Term sitemap reason missing: ' . $reason);
}
// Search Console link: a user-initiated link with an encoded property and URL; invalid properties fall back.
$gsc = VonSEOWP_URL_Inspector::search_console_url('https://example.invalid/p/7/?a=1&b=2');
vonseowp_social_check($gsc === 'https://search.google.com/search-console/inspect?resource_id=' . rawurlencode('https://example.invalid/')
    . '&id=' . rawurlencode('https://example.invalid/p/7/?a=1&b=2'), 'Search Console link must encode the property and URL: ' . $gsc);
$gsc_base = 'https://search.google.com/search-console/inspect?resource_id=';
foreach (array('sc-domain:example.invalid' => 'sc-domain:example.invalid', 'https://www.example.invalid/' => 'https://www.example.invalid/',
    'javascript:alert(1)' => 'https://example.invalid/', 'https://no-trailing-slash.invalid' => 'https://example.invalid/',
    "sc-domain:example.invalid\n" => 'https://example.invalid/', 'sc-domain:bad host' => 'https://example.invalid/', 42 => 'https://example.invalid/') as $property => $expected) {
    $GLOBALS['filter_overrides'] = array('vonseowp_search_console_property' => $property === 42 ? 42 : (string) $property);
    vonseowp_social_check(strpos(VonSEOWP_URL_Inspector::search_console_url('https://example.invalid/x/'), $gsc_base . rawurlencode($expected) . '&') === 0,
        'Search Console property must be validated: ' . json_encode($property));
}
unset($GLOBALS['filter_overrides']);
echo 'URL Inspector tests passed (' . $assertions . ' inspector assertions; portable model).' . PHP_EOL;
