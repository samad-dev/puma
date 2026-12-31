<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Settings → Pump Prices
 * Switches between the bundled JSON file and the live pricing API.
 */
class PPP_Settings
{
    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'register']);
        add_action('admin_post_ppp_test_api', [__CLASS__, 'handle_test']);
        add_action('admin_post_ppp_flush', [__CLASS__, 'handle_flush']);
    }

    public static function menu()
    {
        add_options_page(
            'Pump Prices',
            'Pump Prices',
            'manage_options',
            'puma-pump-prices',
            [__CLASS__, 'render']
        );
    }

    public static function register()
    {
        register_setting('ppp_group', PPP_OPTION, [
            'sanitize_callback' => [__CLASS__, 'sanitize'],
        ]);
    }

    public static function sanitize($input)
    {
        $out  = [];
        $text = [
            'brand_title', 'brand_sub',
            'api_base_url', 'api_auth_key', 'api_auth_token', 'api_rows_path',
            // pivot mapping
            'map_group', 'map_product', 'map_price', 'map_date', 'hsd_value', 'pmg_value',
            // shared + flat mapping
            'map_sno', 'map_name', 'map_address', 'map_city', 'map_hsd', 'map_pmg',
        ];

        foreach ($text as $k) {
            $out[$k] = isset($input[$k]) ? sanitize_text_field($input[$k]) : '';
        }

        $out['data_source']   = (($input['data_source'] ?? 'json') === 'api') ? 'api' : 'json';
        $out['api_format']    = (($input['api_format'] ?? 'pivot') === 'flat') ? 'flat' : 'pivot';
        $out['api_auth_type'] = in_array(($input['api_auth_type'] ?? 'none'), ['none', 'bearer', 'header', 'query'], true)
            ? $input['api_auth_type'] : 'none';
        $out['per_page']      = max(5, (int) ($input['per_page'] ?? 25));
        $out['api_cache_ttl'] = max(0, (int) ($input['api_cache_ttl'] ?? 300));
        $out['api_base_url']  = esc_url_raw($out['api_base_url']);

        self::flush_all();

        return $out;
    }

    public static function flush_all()
    {
        global $wpdb;
        $wpdb->query(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE '_transient_ppp_api_%'
                OR option_name LIKE '_transient_timeout_ppp_api_%'"
        );
    }

    /* ================================================================== */
    /*  Test connection                                                   */
    /* ================================================================== */

    public static function handle_test()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to do this.');
        }
        check_admin_referer('ppp_test_api');

        $s = ppp_settings();

        try {
            $source = new PPP_Api_Source($s);
            $report = $source->diagnose();
            set_transient('ppp_test_result', ['ok' => true, 'report' => $report], 120);
        } catch (Exception $e) {
            set_transient('ppp_test_result', ['ok' => false, 'error' => $e->getMessage()], 120);
        }

        wp_safe_redirect(admin_url('options-general.php?page=puma-pump-prices&tested=1'));
        exit;
    }

    public static function handle_flush()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to do this.');
        }
        check_admin_referer('ppp_flush');

        self::flush_all();
        set_transient('ppp_test_result', ['ok' => true, 'flushed' => true], 120);

        wp_safe_redirect(admin_url('options-general.php?page=puma-pump-prices&flushed=1'));
        exit;
    }

    /* ================================================================== */
    /*  Screen                                                            */
    /* ================================================================== */

    public static function render()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to do this.');
        }

        $s      = ppp_settings();
        $isApi  = ($s['data_source'] === 'api');
        $result = get_transient('ppp_test_result');
        if ($result) {
            delete_transient('ppp_test_result');
        }
        $opt = PPP_OPTION;
        ?>
        <div class="wrap">
            <h1>Puma Pump Prices</h1>

            <div class="notice notice-info inline" style="padding:10px 14px;margin:14px 0;">
                <p style="margin:0 0 6px;"><strong>Shortcode:</strong>
                    <code>[puma_pump_prices]</code> - paste this into any page or post.</p>
                <p style="margin:0;"><strong>Options:</strong>
                    <code>[puma_pump_prices per_page="50" city="Karachi" show_stats="no" show_title="no"]</code></p>
            </div>

            <?php self::current_status($s); ?>
            <?php self::test_result($result); ?>

            <form method="post" action="options.php">
                <?php settings_fields('ppp_group'); ?>

                <h2 class="title">Display</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ppp_title">Heading</label></th>
                        <td><input id="ppp_title" class="regular-text" type="text"
                                   name="<?php echo $opt; ?>[brand_title]"
                                   value="<?php echo esc_attr($s['brand_title']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_sub">Sub-heading</label></th>
                        <td><input id="ppp_sub" class="regular-text" type="text"
                                   name="<?php echo $opt; ?>[brand_sub]"
                                   value="<?php echo esc_attr($s['brand_sub']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_per">Rows per page</label></th>
                        <td><input id="ppp_per" type="number" min="5" step="5" class="small-text"
                                   name="<?php echo $opt; ?>[per_page]"
                                   value="<?php echo esc_attr($s['per_page']); ?>"></td>
                    </tr>
                </table>

                <h2 class="title">Data Source</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Where prices come from</th>
                        <td>
                            <label style="display:block;margin-bottom:6px;">
                                <input type="radio" name="<?php echo $opt; ?>[data_source]" value="json"
                                    <?php checked($s['data_source'], 'json'); ?>>
                                <strong>Bundled file</strong> - <code>data/pumps.json</code> inside the plugin
                            </label>
                            <label style="display:block;">
                                <input type="radio" name="<?php echo $opt; ?>[data_source]" value="api"
                                    <?php checked($s['data_source'], 'api'); ?>>
                                <strong>Live API</strong> - current prices on every request
                            </label>
                        </td>
                    </tr>
                </table>

                <h2 class="title">Live API</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ppp_url">API URL</label></th>
                        <td>
                            <input id="ppp_url" class="large-text code" type="url"
                                   placeholder="https://example.com/api/prices.php?key=..."
                                   name="<?php echo $opt; ?>[api_base_url]"
                                   value="<?php echo esc_attr($s['api_base_url']); ?>">
                            <p class="description">If the key is already part of the URL, leave Authentication set to "None".</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Response shape</th>
                        <td>
                            <label style="display:block;margin-bottom:8px;">
                                <input type="radio" name="<?php echo $opt; ?>[api_format]" value="pivot"
                                    <?php checked($s['api_format'], 'pivot'); ?>>
                                <strong>One row per product</strong> - each station sends two rows (HSD + PMG)
                            </label>
                            <label style="display:block;">
                                <input type="radio" name="<?php echo $opt; ?>[api_format]" value="flat"
                                    <?php checked($s['api_format'], 'flat'); ?>>
                                <strong>One row per station</strong> - HSD and PMG as separate fields
                            </label>
                            <p class="description">
                                The Puma Bridge Portal uses the first shape. The plugin groups those
                                rows on the station code into a single table row.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_path">Rows path</label></th>
                        <td>
                            <input id="ppp_path" class="regular-text code" type="text"
                                   name="<?php echo $opt; ?>[api_rows_path]"
                                   value="<?php echo esc_attr($s['api_rows_path']); ?>">
                            <p class="description">
                                <strong>Leave empty</strong> if the response is a plain array.
                                If the rows sit under a key, name it here, for example <code>data</code>
                                or <code>result.items</code>.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_auth">Authentication</label></th>
                        <td>
                            <select id="ppp_auth" name="<?php echo $opt; ?>[api_auth_type]">
                                <?php foreach (['none' => 'None (or key already in the URL)', 'bearer' => 'Bearer token', 'header' => 'Custom header', 'query' => 'Query parameter'] as $k => $l): ?>
                                    <option value="<?php echo $k; ?>" <?php selected($s['api_auth_type'], $k); ?>><?php echo esc_html($l); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_key">Auth key name</label></th>
                        <td><input id="ppp_key" class="regular-text code" type="text"
                                   name="<?php echo $opt; ?>[api_auth_key]"
                                   value="<?php echo esc_attr($s['api_auth_key']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_token">Token / API key</label></th>
                        <td><input id="ppp_token" class="large-text code" type="password" autocomplete="off"
                                   name="<?php echo $opt; ?>[api_auth_token]"
                                   value="<?php echo esc_attr($s['api_auth_token']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ppp_ttl">Cache</label></th>
                        <td>
                            <input id="ppp_ttl" type="number" min="0" step="30" class="small-text"
                                   name="<?php echo $opt; ?>[api_cache_ttl]"
                                   value="<?php echo esc_attr($s['api_cache_ttl']); ?>"> seconds
                            <p class="description">
                                How long a response is reused before the API is called again.
                                Prices usually change once a day, so 3600 (1 hour) is a sensible
                                value. Set 0 to disable caching.
                            </p>
                        </td>
                    </tr>
                </table>

                <h2 class="title">Field Mapping</h2>
                <p class="description" style="max-width:720px">
                    Enter the field names used by the API. These are pre-filled for the Puma Bridge
                    Portal and only need changing if you move to a different API.
                </p>

                <table class="form-table" role="presentation" id="ppp-map-pivot">
                    <tr>
                        <th scope="row">Station fields</th>
                        <td>
                            <?php
                            self::map_input($opt, 'map_group', 'Station code (group by)', $s, 'customer_no');
                            self::map_input($opt, 'map_name', 'Station name', $s, 'customer_name');
                            self::map_input($opt, 'map_address', 'Address', $s, 'location');
                            self::map_input($opt, 'map_city', 'City', $s, 'city');
                            ?>
                            <p class="description">
                                The <strong>station code</strong> matters most: it is what joins a station's
                                HSD and PMG rows together. If it is empty the plugin falls back to grouping
                                on name and city, which is less reliable.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Price fields</th>
                        <td>
                            <?php
                            self::map_input($opt, 'map_product', 'Product field', $s, 'product_name');
                            self::map_input($opt, 'map_price', 'Price field', $s, 'nozzle_price');
                            self::map_input($opt, 'map_date', 'Price date', $s, 'price_date');
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Product values</th>
                        <td>
                            <?php
                            self::map_input($opt, 'hsd_value', 'Diesel is called', $s, 'HSD');
                            self::map_input($opt, 'pmg_value', 'Petrol is called', $s, 'PMG');
                            ?>
                            <p class="description">
                                The value the product field carries for diesel and for petrol.
                                Matching is not case-sensitive.
                            </p>
                        </td>
                    </tr>
                </table>

                <table class="form-table" role="presentation" id="ppp-map-flat">
                    <tr>
                        <th scope="row">Row fields</th>
                        <td>
                            <?php
                            self::map_input($opt, 'map_sno', 'S.No', $s, 'sno');
                            self::map_input($opt, 'map_name', 'Name', $s, 'name', 'flat');
                            self::map_input($opt, 'map_address', 'Address', $s, 'address', 'flat');
                            self::map_input($opt, 'map_city', 'City', $s, 'city', 'flat');
                            self::map_input($opt, 'map_hsd', 'HSD price', $s, 'hsd');
                            self::map_input($opt, 'map_pmg', 'PMG price', $s, 'pmg');
                            ?>
                            <p class="description">
                                These fields apply only to the "one row per station" shape.
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save settings'); ?>
            </form>

            <h2 class="title">Connection</h2>
            <p class="description" style="max-width:720px">
                Save your settings first, then run a test. It bypasses the cache, calls the API
                directly and reports how many stations came back.
            </p>
            <p>
                <a class="button button-primary"
                   href="<?php echo esc_url(wp_nonce_url(
                       add_query_arg('action', 'ppp_test_api', admin_url('admin-post.php')),
                       'ppp_test_api'
                   )); ?>">Test connection</a>

                <a class="button"
                   href="<?php echo esc_url(wp_nonce_url(
                       add_query_arg('action', 'ppp_flush', admin_url('admin-post.php')),
                       'ppp_flush'
                   )); ?>">Clear cache now</a>
            </p>
        </div>

        <script>
        (function () {
            function sync() {
                var pivot = document.querySelector('input[name="<?php echo $opt; ?>[api_format]"][value="pivot"]');
                var on = pivot && pivot.checked;
                var p = document.getElementById('ppp-map-pivot');
                var f = document.getElementById('ppp-map-flat');
                if (p) { p.style.display = on ? '' : 'none'; }
                if (f) { f.style.display = on ? 'none' : ''; }
            }
            var radios = document.querySelectorAll('input[name="<?php echo $opt; ?>[api_format]"]');
            for (var i = 0; i < radios.length; i++) {
                radios[i].addEventListener('change', sync);
            }
            sync();
        })();
        </script>
        <?php
    }

    private static function map_input($opt, $key, $label, $s, $placeholder, $group = '')
    {
        $id = 'ppp_' . $key . ($group ? '_' . $group : '');
        echo '<label style="display:inline-block;margin:0 16px 8px 0;font-size:12px;">'
            . esc_html($label) . '<br>'
            . '<input type="text" class="code" style="width:190px" id="' . esc_attr($id) . '" name="'
            . $opt . '[' . $key . ']" value="' . esc_attr(isset($s[$key]) ? $s[$key] : '') . '" '
            . 'placeholder="' . esc_attr($placeholder) . '"></label>';
    }

    /* ---------------- status + test output ---------------- */

    private static function current_status($s)
    {
        try {
            $repo = new PPP_Repository($s);
            $meta = $repo->meta();
            $rows = $repo->all_count();

            $src = ($meta['source_type'] ?? 'json') === 'api' ? 'Live API' : 'Bundled file';
            $eff = $meta['effective_label'] ?? ($meta['effective_from'] ?? '');

            echo '<div class="notice notice-success inline" style="padding:10px 14px;margin:14px 0;"><p style="margin:0">'
                . '<span class="dashicons dashicons-yes-alt" style="color:#00944a"></span> '
                . '<strong>' . esc_html($src) . '</strong> — '
                . esc_html($rows) . ' stations'
                . ($eff ? ', prices ' . esc_html($eff) : '')
                . (!empty($meta['cached']) ? ' <em>(cached copy)</em>' : '')
                . '</p></div>';
        } catch (Exception $e) {
            echo '<div class="notice notice-error inline" style="padding:10px 14px;margin:14px 0;"><p style="margin:0">'
                . '<strong>Data is not loading:</strong> ' . esc_html($e->getMessage())
                . '</p></div>';
        }
    }

    private static function test_result($result)
    {
        if (!$result) {
            return;
        }

        if (!empty($result['flushed'])) {
            echo '<div class="notice notice-success is-dismissible"><p>Cache cleared. The next request will go to the API.</p></div>';
            return;
        }

        if (empty($result['ok'])) {
            echo '<div class="notice notice-error"><p><strong>Connection failed:</strong> '
                . esc_html($result['error']) . '</p></div>';
            return;
        }

        $r = $result['report'];
        ?>
        <div class="notice notice-success" style="padding:12px 14px;">
            <p style="margin:0 0 8px"><strong>Connection OK</strong> - <?php echo (int) $r['ms']; ?> ms</p>
            <ul style="margin:0 0 10px 18px;list-style:disc">
                <li>The API returned <strong><?php echo (int) $r['raw_count']; ?></strong> rows</li>
                <li>These produced <strong><?php echo (int) $r['stations']; ?></strong> stations across
                    <strong><?php echo (int) $r['cities']; ?></strong> cities</li>
                <?php if ($r['date']): ?>
                    <li>Price date: <strong><?php echo esc_html($r['date']); ?></strong></li>
                <?php endif; ?>
            </ul>

            <?php if (!empty($r['notes'])): ?>
                <p style="margin:0 0 4px"><strong>Worth checking:</strong></p>
                <ul style="margin:0 0 10px 18px;list-style:disc">
                    <?php foreach ($r['notes'] as $n): ?>
                        <li><?php echo esc_html($n); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($r['sample'])): ?>
                <p style="margin:0 0 4px"><strong>First five rows:</strong></p>
                <table class="widefat striped" style="max-width:900px;margin-bottom:10px">
                    <thead><tr>
                        <th>#</th><th>Code</th><th>Name</th><th>City</th>
                        <th style="text-align:right">HSD</th><th style="text-align:right">PMG</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($r['sample'] as $row): ?>
                        <tr>
                            <td><?php echo (int) $row['sno']; ?></td>
                            <td><code><?php echo esc_html($row['code']); ?></code></td>
                            <td><?php echo esc_html($row['name']); ?></td>
                            <td><?php echo esc_html($row['city']); ?></td>
                            <td style="text-align:right"><?php echo $row['hsd'] === null ? '—' : esc_html(number_format($row['hsd'], 2)); ?></td>
                            <td style="text-align:right"><?php echo $row['pmg'] === null ? '—' : esc_html(number_format($row['pmg'], 2)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if (!empty($r['raw_sample'])): ?>
                <details>
                    <summary style="cursor:pointer">View the first raw row from the API</summary>
                    <pre style="background:#f6f7f7;padding:10px;overflow:auto;max-width:900px;font-size:12px"><?php
                        echo esc_html(wp_json_encode($r['raw_sample'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                    ?></pre>
                </details>
            <?php endif; ?>
        </div>
        <?php
    }
}

PPP_Settings::init();
