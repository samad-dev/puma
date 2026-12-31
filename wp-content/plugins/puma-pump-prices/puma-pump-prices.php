<?php
/**
 * Plugin Name:       Puma Pump Prices
 * Plugin URI:        https://brandspark.pk
 * Description:       Searchable, filterable HSD and PMG pump price table. Add the [puma_pump_prices] shortcode to any page. Reads from a bundled file or a live pricing API, switchable in Settings.
 * Version:           1.2.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            BrandSpark Agency
 * Author URI:        https://brandspark.pk
 * License:           GPL-2.0-or-later
 * Text Domain:       puma-pump-prices
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PPP_VERSION', '1.2.0');
define('PPP_FILE', __FILE__);
define('PPP_PATH', plugin_dir_path(__FILE__));
define('PPP_URL', plugin_dir_url(__FILE__));
define('PPP_OPTION', 'ppp_settings');

require_once PPP_PATH . 'includes/class-ppp-data-source.php';
require_once PPP_PATH . 'includes/class-ppp-json-source.php';
require_once PPP_PATH . 'includes/class-ppp-api-source.php';
require_once PPP_PATH . 'includes/class-ppp-repository.php';
require_once PPP_PATH . 'includes/class-ppp-settings.php';

/**
 * All plugin settings: defaults merged with whatever the admin has saved.
 */
function ppp_settings()
{
    $defaults = [
        'data_source'           => 'json',   // json | api
        'json_file'             => PPP_PATH . 'data/pumps.json',
        'per_page'              => 25,
        'brand_title'           => 'Puma Energy Pakistan',
        'brand_sub'             => 'Pumps Retail Prices — HSD & PMG',

        // ---- live API ----
        'api_base_url'          => '',
        'api_format'            => 'pivot',  // pivot | flat
        'api_auth_type'         => 'none',   // none | bearer | header | query
        'api_auth_key'          => 'X-API-KEY',
        'api_auth_token'        => '',
        'api_rows_path'         => '',       // khaali = seedha array
        'api_cache_ttl'         => 300,

        // pivot mapping (Puma Bridge Portal defaults)
        'map_group'             => 'customer_no',
        'map_name'              => 'customer_name',
        'map_address'           => 'location',
        'map_city'              => 'city',
        'map_product'           => 'product_name',
        'map_price'             => 'nozzle_price',
        'map_date'              => 'price_date',
        'hsd_value'             => 'HSD',
        'pmg_value'             => 'PMG',

        // flat mapping
        'map_sno'               => 'sno',
        'map_hsd'               => 'hsd',
        'map_pmg'               => 'pmg',
    ];

    $saved = get_option(PPP_OPTION, []);
    $settings = wp_parse_args(is_array($saved) ? $saved : [], $defaults);

    // Developers can override these via the ppp_settings filter (wp-config or theme functions.php)
    return apply_filters('ppp_settings', $settings);
}

/* -------------------------------------------------------------------------
 |  REST API endpoint
 |  GET /wp-json/puma-pumps/v1/list?search=&city=&sort=&dir=&page=&per_page=
 |  GET /wp-json/puma-pumps/v1/cities
 |  GET /wp-json/puma-pumps/v1/export   (CSV download)
 | ------------------------------------------------------------------------- */
add_action('rest_api_init', function () {

    $args = [
        'search'   => ['sanitize_callback' => 'sanitize_text_field'],
        'city'     => ['sanitize_callback' => 'sanitize_text_field'],
        'min_hsd'  => ['sanitize_callback' => 'sanitize_text_field'],
        'max_hsd'  => ['sanitize_callback' => 'sanitize_text_field'],
        'min_pmg'  => ['sanitize_callback' => 'sanitize_text_field'],
        'max_pmg'  => ['sanitize_callback' => 'sanitize_text_field'],
        'sort'     => ['sanitize_callback' => 'sanitize_key'],
        'dir'      => ['sanitize_callback' => 'sanitize_key'],
        'page'     => ['sanitize_callback' => 'absint'],
        'per_page' => ['sanitize_callback' => 'absint'],
    ];

    register_rest_route('puma-pumps/v1', '/list', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'args'                => $args,
        'callback'            => 'ppp_rest_list',
    ]);

    register_rest_route('puma-pumps/v1', '/cities', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function () {
            $repo = new PPP_Repository(ppp_settings());
            return rest_ensure_response(['ok' => true, 'cities' => $repo->cities()]);
        },
    ]);

    register_rest_route('puma-pumps/v1', '/export', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'args'                => $args,
        'callback'            => 'ppp_rest_export',
    ]);
});

function ppp_request_filters(WP_REST_Request $request)
{
    $s = ppp_settings();
    return [
        'search'   => (string) $request->get_param('search'),
        'city'     => (string) $request->get_param('city'),
        'min_hsd'  => (string) $request->get_param('min_hsd'),
        'max_hsd'  => (string) $request->get_param('max_hsd'),
        'min_pmg'  => (string) $request->get_param('min_pmg'),
        'max_pmg'  => (string) $request->get_param('max_pmg'),
        'sort'     => $request->get_param('sort') ?: 'sno',
        'dir'      => $request->get_param('dir') ?: 'asc',
        'page'     => max(1, (int) $request->get_param('page')),
        'per_page' => $request->get_param('per_page') !== null
            ? (int) $request->get_param('per_page')
            : (int) $s['per_page'],
    ];
}

function ppp_rest_list(WP_REST_Request $request)
{
    try {
        $repo    = new PPP_Repository(ppp_settings());
        $filters = ppp_request_filters($request);
        $result  = $repo->search($filters);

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
        return new WP_Error('ppp_error', $e->getMessage(), ['status' => 500]);
    }
}

function ppp_rest_export(WP_REST_Request $request)
{
    $repo    = new PPP_Repository(ppp_settings());
    $filters = ppp_request_filters($request);
    $filters['per_page'] = 0; // sab rows
    $result  = $repo->search($filters);

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pump-prices-' . gmdate('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // Excel BOM
    fputcsv($out, ['S.No', 'Customer Name', 'Address', 'City', 'HSD (Rs/L)', 'PMG (Rs/L)']);
    foreach ($result['rows'] as $r) {
        fputcsv($out, [$r['sno'], $r['name'], $r['address'], $r['city'], $r['hsd'], $r['pmg']]);
    }
    fclose($out);
    exit;
}

/* -------------------------------------------------------------------------
 |  Assets - enqueued only on pages that use the shortcode
 | ------------------------------------------------------------------------- */
add_action('wp_enqueue_scripts', function () {
    wp_register_style('ppp-style', PPP_URL . 'assets/style.css', [], PPP_VERSION);
    wp_register_script('ppp-app', PPP_URL . 'assets/app.js', [], PPP_VERSION, true);
});

/* -------------------------------------------------------------------------
 |  Shortcode:  [puma_pump_prices]
 |  Options:    [puma_pump_prices per_page="50" city="Karachi" show_stats="no" title="no"]
 | ------------------------------------------------------------------------- */
add_shortcode('puma_pump_prices', 'ppp_shortcode');

function ppp_shortcode($atts)
{
    $s = ppp_settings();

    $atts = shortcode_atts([
        'per_page'   => (int) $s['per_page'],
        'city'       => '',
        'search'     => '',
        'show_stats' => 'yes',
        'show_title' => 'yes',
        'title'      => $s['brand_title'],
        'subtitle'   => $s['brand_sub'],
    ], $atts, 'puma_pump_prices');

    wp_enqueue_style('ppp-style');
    wp_enqueue_script('ppp-app');

    wp_localize_script('ppp-app', 'PPP_CONFIG', [
        'endpoint' => esc_url_raw(rest_url('puma-pumps/v1/list')),
        'export'   => esc_url_raw(rest_url('puma-pumps/v1/export')),
        'perPage'  => (int) $atts['per_page'],
        'city'     => $atts['city'],
        'search'   => $atts['search'],
    ]);

    try {
        $repo   = new PPP_Repository($s);
        $meta   = $repo->meta();
        $cities = $repo->cities();
    } catch (Exception $e) {
        return '<div class="ppp-alert">Pump price data could not be loaded: '
            . esc_html($e->getMessage()) . '</div>';
    }

    ob_start();
    include PPP_PATH . 'includes/view-table.php';
    return ob_get_clean();
}

/* "Settings" link on the Plugins list screen */
add_filter('plugin_action_links_' . plugin_basename(PPP_FILE), function ($links) {
    $url = admin_url('options-general.php?page=puma-pump-prices');
    array_unshift($links, '<a href="' . esc_url($url) . '">' . __('Settings', 'puma-pump-prices') . '</a>');
    return $links;
});
