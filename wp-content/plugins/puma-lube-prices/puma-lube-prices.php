<?php
/**
 * Plugin Name:       Puma Lubricants Price List
 * Plugin URI:        https://brandspark.pk
 * Description:       Searchable & filterable lubricants retail price list. PDF upload karein, plugin khud parse kar leta hai — purani list delete bhi ho sakti hai. Kisi bhi page par [puma_lube_prices] shortcode daalein.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            BrandSpark Agency
 * Author URI:        https://brandspark.pk
 * License:           GPL-2.0-or-later
 * Text Domain:       puma-lube-prices
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PLP_VERSION', '1.0.0');
define('PLP_FILE', __FILE__);
define('PLP_PATH', plugin_dir_path(__FILE__));
define('PLP_URL', plugin_dir_url(__FILE__));
define('PLP_OPTION', 'plp_settings');

require_once PLP_PATH . 'includes/class-plp-pdf-parser.php';
require_once PLP_PATH . 'includes/class-plp-store.php';
require_once PLP_PATH . 'includes/class-plp-repository.php';
require_once PLP_PATH . 'includes/class-plp-admin.php';

/** Saari settings */
function plp_settings()
{
    $defaults = [
        'data_source'     => 'local',   // local | api
        'per_page'        => 25,
        'brand_title'     => 'Puma Lubricants',
        'brand_sub'       => 'Retail Price List',
        'price_mode'      => 'both',    // both | litre | pack

        // ---- future API ----
        'api_base_url'    => '',
        'api_auth_type'   => 'none',
        'api_auth_key'    => 'X-API-KEY',
        'api_auth_token'  => '',
        'api_rows_path'   => 'data',
        'api_cache_ttl'   => 300,
        'map_category'    => 'category',
        'map_product'     => 'product',
        'map_api'         => 'api',
        'map_sku'         => 'sku',
        'map_price_litre' => 'price_litre',
        'map_price_pack'  => 'price_pack',
    ];

    $saved = get_option(PLP_OPTION, []);
    return wp_parse_args(is_array($saved) ? $saved : [], $defaults);
}

/** Pehli baar activate hone par bundled price list import karo */
register_activation_hook(PLP_FILE, function () {
    PLP_Store::seed_from_file(PLP_PATH . 'data/lubricants.json', 'June 2026 (bundled)');
});

/* -------------------------------------------------------------------------
 |  REST API
 | ------------------------------------------------------------------------- */
add_action('rest_api_init', function () {

    $args = [
        'search'    => ['sanitize_callback' => 'sanitize_text_field'],
        'category'  => ['sanitize_callback' => 'sanitize_text_field'],
        'pack'      => ['sanitize_callback' => 'sanitize_text_field'],
        'min_litre' => ['sanitize_callback' => 'sanitize_text_field'],
        'max_litre' => ['sanitize_callback' => 'sanitize_text_field'],
        'min_pack'  => ['sanitize_callback' => 'sanitize_text_field'],
        'max_pack'  => ['sanitize_callback' => 'sanitize_text_field'],
        'sort'      => ['sanitize_callback' => 'sanitize_key'],
        'dir'       => ['sanitize_callback' => 'sanitize_key'],
        'page'      => ['sanitize_callback' => 'absint'],
        'per_page'  => ['sanitize_callback' => 'absint'],
    ];

    register_rest_route('puma-lube/v1', '/list', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'args'                => $args,
        'callback'            => 'plp_rest_list',
    ]);

    register_rest_route('puma-lube/v1', '/export', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'args'                => $args,
        'callback'            => 'plp_rest_export',
    ]);
});

function plp_filters(WP_REST_Request $r)
{
    $s = plp_settings();
    return [
        'search'    => (string) $r->get_param('search'),
        'category'  => (string) $r->get_param('category'),
        'pack'      => (string) $r->get_param('pack'),
        'min_litre' => (string) $r->get_param('min_litre'),
        'max_litre' => (string) $r->get_param('max_litre'),
        'min_pack'  => (string) $r->get_param('min_pack'),
        'max_pack'  => (string) $r->get_param('max_pack'),
        'sort'      => $r->get_param('sort') ?: 'id',
        'dir'       => $r->get_param('dir') ?: 'asc',
        'page'      => max(1, (int) $r->get_param('page')),
        'per_page'  => $r->get_param('per_page') !== null ? (int) $r->get_param('per_page') : (int) $s['per_page'],
    ];
}

function plp_rest_list(WP_REST_Request $request)
{
    try {
        $repo   = new PLP_Repository(plp_settings());
        $result = $repo->search(plp_filters($request));

        return rest_ensure_response([
            'ok'    => true,
            'meta'  => $repo->meta(),
            'total' => $result['total'],
            'page'  => $result['page'],
            'pages' => $result['pages'],
            'stats' => $result['stats'],
            'data'  => $result['rows'],
        ]);
    } catch (Exception $e) {
        return new WP_Error('plp_error', $e->getMessage(), ['status' => 500]);
    }
}

function plp_rest_export(WP_REST_Request $request)
{
    $repo = new PLP_Repository(plp_settings());
    $f = plp_filters($request);
    $f['per_page'] = 0;
    $result = $repo->search($f);

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="lubricant-prices-' . gmdate('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['Category', 'Product', 'API', 'Pack Size (L)', 'Price / Litre', 'Price / Pack']);
    foreach ($result['rows'] as $r) {
        fputcsv($out, [$r['category'], $r['product'], $r['api'], $r['sku'], $r['price_litre'], $r['price_pack']]);
    }
    fclose($out);
    exit;
}

/* -------------------------------------------------------------------------
 |  Assets
 | ------------------------------------------------------------------------- */
add_action('wp_enqueue_scripts', function () {
    wp_register_style('plp-style', PLP_URL . 'assets/style.css', [], PLP_VERSION);
    wp_register_script('plp-app', PLP_URL . 'assets/app.js', [], PLP_VERSION, true);
});

/* -------------------------------------------------------------------------
 |  Shortcode: [puma_lube_prices]
 | ------------------------------------------------------------------------- */
add_shortcode('puma_lube_prices', function ($atts) {
    $s = plp_settings();

    $atts = shortcode_atts([
        'per_page'   => (int) $s['per_page'],
        'category'   => '',
        'prices'     => $s['price_mode'],   // both | litre | pack
        'show_stats' => 'yes',
        'show_title' => 'yes',
        'title'      => $s['brand_title'],
        'subtitle'   => $s['brand_sub'],
    ], $atts, 'puma_lube_prices');

    wp_enqueue_style('plp-style');
    wp_enqueue_script('plp-app');
    wp_localize_script('plp-app', 'PLP_CONFIG', [
        'endpoint' => esc_url_raw(rest_url('puma-lube/v1/list')),
        'export'   => esc_url_raw(rest_url('puma-lube/v1/export')),
        'perPage'  => (int) $atts['per_page'],
        'category' => $atts['category'],
        'prices'   => $atts['prices'],
    ]);

    try {
        $repo       = new PLP_Repository($s);
        $meta       = $repo->meta();
        $categories = $repo->categories();
        $packs      = $repo->packs();
    } catch (Exception $e) {
        return '<div class="plp-alert">Price list load nahi ho saki: ' . esc_html($e->getMessage()) . '</div>';
    }

    if (empty($meta['total'])) {
        if (current_user_can('manage_options')) {
            return '<div class="plp-alert">Abhi koi price list upload nahi hui. '
                . '<a href="' . esc_url(admin_url('admin.php?page=puma-lube-prices')) . '">Yahan se PDF upload karein</a>.</div>';
        }
        return '';
    }

    ob_start();
    include PLP_PATH . 'includes/view-table.php';
    return ob_get_clean();
});

/* Plugins list mein quick link */
add_filter('plugin_action_links_' . plugin_basename(PLP_FILE), function ($links) {
    array_unshift(
        $links,
        '<a href="' . esc_url(admin_url('admin.php?page=puma-lube-prices')) . '">Price Lists</a>'
    );
    return $links;
});
