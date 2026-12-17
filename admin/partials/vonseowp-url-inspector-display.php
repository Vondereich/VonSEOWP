<?php
/** Local URL inspection view. */
if (!defined('ABSPATH')) exit;
/** @var string $kind */
/** @var string $search */
/** @var int $page */
/** @var array|WP_Error|null $result */
/** @var array $items */
/** @var bool $has_next */
$vonseowp_sources = VonSEOWP_URL_Inspector::source_labels();
$vonseowp_reasons = VonSEOWP_URL_Inspector::reason_labels();
?>
<div class="von-dashboard-wrapper von-inspector">
    <div class="von-header">
        <div class="von-header-left">
            <div class="von-brand-mark" aria-hidden="true"><?php VonSEOWP_Admin::render_icon('brand'); ?></div>
            <div class="von-brand-copy">
                <h1 class="von-logo"><?php esc_html_e('SEO URL Inspector', 'vonseo'); ?></h1>
            </div>
        </div>
        <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=vonseo')); ?>"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php esc_html_e('Settings', 'vonseo'); ?></a>
    </div>
    <p class="description von-inspector-intro"><?php esc_html_e('Local VonSEO metadata and sitemap eligibility. This is not a Google index status check or a live crawl; themes and other plugins can change the final page output.', 'vonseo'); ?></p>
    <div class="von-inspector-workspace">
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="von-inspector-search">
        <input type="hidden" name="page" value="vonseo-inspector" />
        <div>
            <label for="vonseowp-kind"><?php esc_html_e('Content', 'vonseo'); ?></label>
            <select id="vonseowp-kind" name="vonseowp_kind">
                <option value="post" <?php selected($kind, 'post'); ?>><?php esc_html_e('Posts and pages', 'vonseo'); ?></option>
                <option value="term" <?php selected($kind, 'term'); ?>><?php esc_html_e('Taxonomy terms', 'vonseo'); ?></option>
                <option value="home" <?php selected($kind, 'home'); ?>><?php esc_html_e('Homepage', 'vonseo'); ?></option>
            </select>
        </div>
        <div class="von-inspector-query">
            <label for="vonseowp-search"><?php esc_html_e('Title, name or ID', 'vonseo'); ?></label>
            <input type="search" id="vonseowp-search" name="vonseowp_search" value="<?php echo esc_attr($search); ?>" maxlength="200" />
        </div>
        <button class="button button-primary" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e('Find', 'vonseo'); ?></button>
    </form>
    <?php if (is_wp_error($result)) : ?>
        <div class="notice notice-error inline"><p><?php echo esc_html($result->get_error_message()); ?></p></div>
    <?php elseif (is_array($result)) : ?>
        <section class="von-inspector-result" aria-labelledby="vonseowp-result-title">
            <div class="von-inspector-result-heading">
                <h2 id="vonseowp-result-title"><?php esc_html_e('Inspection', 'vonseo'); ?></h2>
                <div class="von-inspector-actions">
                    <?php if (!empty($result['edit_url'])) : ?><a class="button" href="<?php echo esc_url($result['edit_url']); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span><?php esc_html_e('Edit content', 'vonseo'); ?></a><?php endif; ?>
                    <?php if (!$result['withheld']) : ?><a class="button" href="<?php echo esc_url(VonSEOWP_URL_Inspector::search_console_url($result['url'])); ?>" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-external" aria-hidden="true"></span><?php esc_html_e('Open in Search Console', 'vonseo'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'vonseo'); ?></span></a><?php endif; ?>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=vonseo')); ?>"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php esc_html_e('Settings', 'vonseo'); ?></a>
                </div>
            </div>
            <p class="von-inspector-url"><a href="<?php echo esc_url($result['url']); ?>"><?php echo esc_html($result['url']); ?></a></p>
            <?php if (!$result['withheld']) : ?><p class="description"><?php esc_html_e('Open in Search Console shows Google\'s own index status for this URL in a new tab. VonSEO does not contact Google; you need access to the site\'s Search Console property.', 'vonseo'); ?></p><?php endif; ?>
            <h3><?php esc_html_e('VonSEO sitemap', 'vonseo'); ?></h3>
            <p class="von-inspector-status <?php echo $result['sitemap']['eligible'] ? 'is-eligible' : 'is-excluded'; ?>">
                <?php echo $result['sitemap']['eligible'] ? esc_html__('Eligible for inclusion', 'vonseo') : esc_html__('Excluded', 'vonseo'); ?>
                <?php if ($result['sitemap']['eligible'] && $result['sitemap']['homepage']) : ?>
                    <span><?php esc_html_e('Listed once as the homepage URL.', 'vonseo'); ?></span>
                <?php endif; ?>
            </p>
            <?php if ($result['sitemap']['reasons']) : ?><ul class="von-inspector-reasons">
                <?php foreach ($result['sitemap']['reasons'] as $vonseowp_reason) : ?><li><?php echo esc_html($vonseowp_reasons[$vonseowp_reason] ?? $vonseowp_reason); ?></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <?php if ($result['withheld']) : ?>
                <p class="notice notice-warning inline von-inspector-withheld"><?php esc_html_e('Public metadata preview is withheld for unpublished or password-protected content. Saved SEO fields remain available in the authorized editor.', 'vonseo'); ?></p>
            <?php else :
                $vonseowp_meta = $result['metadata'];
                $vonseowp_robots = array();
                foreach ($result['robots'] as $vonseowp_directive => $vonseowp_value) {
                    if ($vonseowp_value) $vonseowp_robots[] = is_string($vonseowp_value) ? $vonseowp_directive . ':' . $vonseowp_value : $vonseowp_directive;
                }
                $vonseowp_social = $vonseowp_meta['social_enabled'];
                $vonseowp_title_source = $vonseowp_meta['sources']['title'];
                if ($vonseowp_title_source === 'content_title') $vonseowp_title_source = 'document_title';
                $vonseowp_rows = array(
                    array(__('Document title', 'vonseo'), $vonseowp_meta['document_title'], $vonseowp_sources[$vonseowp_title_source]),
                    array(__('Meta description', 'vonseo'), $vonseowp_meta['desc'], $vonseowp_sources[$vonseowp_meta['sources']['description']]),
                    array(__('Canonical URL', 'vonseo'), $vonseowp_meta['canonical'], $vonseowp_sources[$vonseowp_meta['sources']['canonical']]),
                    array(__('VonSEO robots', 'vonseo'), implode(', ', $vonseowp_robots), __('Site visibility and enabled content noindex settings; other robots filters are not evaluated.', 'vonseo')),
                    array(__('Social title', 'vonseo'), $vonseowp_social ? ($vonseowp_meta['social_title'] ?: $vonseowp_meta['title']) : '', $vonseowp_social ? $vonseowp_sources[$vonseowp_meta['sources']['social_title']] : __('Social metadata disabled', 'vonseo')),
                    array(__('Social description', 'vonseo'), $vonseowp_social ? trim(wp_strip_all_tags($vonseowp_meta['social_desc'] ?: $vonseowp_meta['desc'])) : '', $vonseowp_social ? $vonseowp_sources[$vonseowp_meta['sources']['social_description']] : __('Social metadata disabled', 'vonseo')),
                    array(__('Social image', 'vonseo'), $vonseowp_social ? $vonseowp_meta['image'] : '', $vonseowp_social ? $vonseowp_sources[$vonseowp_meta['sources']['image']] : __('Social metadata disabled', 'vonseo')),
                    array(__('X (Twitter) card', 'vonseo'), $vonseowp_social ? ($vonseowp_meta['image'] && !$vonseowp_meta['image_is_site_icon'] ? 'summary_large_image' : 'summary') : '', __('VonSEO social metadata settings', 'vonseo')),
                );
                ?>
                <table class="widefat striped von-inspector-metadata">
                    <thead><tr><th scope="col"><?php esc_html_e('Field', 'vonseo'); ?></th><th scope="col"><?php esc_html_e('Value', 'vonseo'); ?></th><th scope="col"><?php esc_html_e('Source', 'vonseo'); ?></th></tr></thead>
                    <tbody><?php foreach ($vonseowp_rows as $vonseowp_row) : ?><tr>
                        <th scope="row"><?php echo esc_html($vonseowp_row[0]); ?></th>
                        <td><?php echo esc_html($vonseowp_row[1] !== '' ? $vonseowp_row[1] : __('Not output', 'vonseo')); ?></td>
                        <td><?php echo esc_html($vonseowp_row[2]); ?></td>
                    </tr><?php endforeach; ?></tbody>
                </table>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($kind !== 'home') : ?>
        <section class="von-inspector-list" aria-labelledby="vonseowp-content-results-title">
        <h2 id="vonseowp-content-results-title"><?php esc_html_e('Content results', 'vonseo'); ?></h2>
        <table class="widefat striped von-inspector-items">
            <thead><tr><th scope="col"><?php esc_html_e('Title / name', 'vonseo'); ?></th><th scope="col"><?php esc_html_e('Type', 'vonseo'); ?></th><th scope="col"><?php echo $kind === 'term' ? esc_html__('Count', 'vonseo') : esc_html__('Status', 'vonseo'); ?></th><th scope="col"><?php esc_html_e('Action', 'vonseo'); ?></th></tr></thead>
            <tbody><?php if (!$items) : ?><tr><td colspan="4"><?php esc_html_e('No matching content.', 'vonseo'); ?></td></tr><?php endif; ?>
                <?php foreach ($items as $vonseowp_item) : ?><tr>
                    <td><strong><?php echo esc_html($vonseowp_item['name'] !== '' ? $vonseowp_item['name'] : __('(No title)', 'vonseo')); ?></strong> <span class="description">#<?php echo esc_html((string) $vonseowp_item['id']); ?></span></td>
                    <td><?php echo esc_html($vonseowp_item['type']); ?></td><td><?php echo esc_html($vonseowp_item['status']); ?></td>
                    <td><a class="button" href="<?php echo esc_url(VonSEOWP_URL_Inspector::page_url(array('vonseowp_kind' => $kind, 'vonseowp_id' => $vonseowp_item['id'], 'vonseowp_search' => $search, 'vonseowp_page' => $page))); ?>"><?php esc_html_e('Inspect', 'vonseo'); ?></a></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
        <nav class="von-inspector-pagination" aria-label="<?php esc_attr_e('Content results pagination', 'vonseo'); ?>">
            <?php if ($page > 1) : ?><a class="button" href="<?php echo esc_url(VonSEOWP_URL_Inspector::page_url(array('vonseowp_kind' => $kind, 'vonseowp_search' => $search, 'vonseowp_page' => $page - 1))); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e('Previous', 'vonseo'); ?></a><?php endif; ?>
            <span><?php /* translators: %d: current results page. */ echo esc_html(sprintf(__('Page %d', 'vonseo'), $page)); ?></span>
            <?php if ($has_next && $page < 10000) : ?><a class="button" href="<?php echo esc_url(VonSEOWP_URL_Inspector::page_url(array('vonseowp_kind' => $kind, 'vonseowp_search' => $search, 'vonseowp_page' => $page + 1))); ?>"><?php esc_html_e('Next', 'vonseo'); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a><?php endif; ?>
        </nav>
        </section>
    <?php endif; ?>
    </div>
</div>
