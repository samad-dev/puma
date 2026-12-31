<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin: Price Lists (upload / activate / edit / delete) + Settings
 */
class PLP_Admin
{
    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('admin_post_plp_upload', [__CLASS__, 'handle_upload']);
        add_action('admin_post_plp_action', [__CLASS__, 'handle_action']);
        add_action('admin_post_plp_save_rows', [__CLASS__, 'handle_save_rows']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
    }

    public static function menu()
    {
        add_menu_page(
            'Lubricant Prices',
            'Lubricant Prices',
            'manage_options',
            'puma-lube-prices',
            [__CLASS__, 'page_lists'],
            'dashicons-list-view',
            58
        );

        add_submenu_page(
            'puma-lube-prices',
            'Price Lists',
            'Price Lists',
            'manage_options',
            'puma-lube-prices',
            [__CLASS__, 'page_lists']
        );

        add_submenu_page(
            'puma-lube-prices',
            'Settings',
            'Settings',
            'manage_options',
            'puma-lube-settings',
            [__CLASS__, 'page_settings']
        );
    }

    public static function assets($hook)
    {
        if (strpos($hook, 'puma-lube') === false) {
            return;
        }
        wp_enqueue_style('plp-admin', PLP_URL . 'assets/admin.css', [], PLP_VERSION);
    }

    /* ================================================================== */
    /*  Price Lists screen                                                */
    /* ================================================================== */

    public static function page_lists()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission nahi hai.');
        }

        // Edit mode?
        $editId = isset($_GET['edit']) ? sanitize_text_field(wp_unslash($_GET['edit'])) : '';
        if ($editId && PLP_Store::version($editId)) {
            self::render_editor($editId);
            return;
        }

        $versions = PLP_Store::versions();
        $activeId = PLP_Store::active_id();
        $notice   = get_transient('plp_notice');
        if ($notice) {
            delete_transient('plp_notice');
        }
        ?>
        <div class="wrap plp-wrap">
            <h1>Lubricant Price Lists</h1>

            <?php if ($notice): ?>
                <div class="notice notice-<?php echo esc_attr($notice['type']); ?> is-dismissible">
                    <p><?php echo wp_kses_post($notice['text']); ?></p>
                    <?php if (!empty($notice['list'])): ?>
                        <ul style="margin:6px 0 10px 18px;list-style:disc;">
                            <?php foreach ($notice['list'] as $li): ?>
                                <li><?php echo esc_html($li); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="notice notice-info inline plp-shortcode">
                <p><strong>Shortcode:</strong> <code>[puma_lube_prices]</code> — kisi bhi page ya post par paste karein.</p>
                <p class="description">
                    Options: <code>[puma_lube_prices per_page="50" category="Diesel Engine Oil (DEO)" prices="pack" show_title="no"]</code>
                </p>
            </div>

            <div class="plp-upload-card">
                <h2>Nayi price list upload karein</h2>
                <p class="description">
                    Puma ka price-list PDF choose karein. Plugin khud products, API grade, pack size
                    aur dono prices nikaal lega. Upload ke baad aap preview dekh kar rows edit bhi kar sakte hain.
                </p>

                <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('plp_upload'); ?>
                    <input type="hidden" name="action" value="plp_upload">

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="plp_pdf">PDF file</label></th>
                            <td><input type="file" id="plp_pdf" name="plp_pdf" accept="application/pdf,.pdf" required></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="plp_label">Label</label></th>
                            <td>
                                <input type="text" id="plp_label" name="plp_label" class="regular-text"
                                       placeholder="e.g. July 2026">
                                <p class="description">Khaali chhor dein to PDF ki "Effective" date khud label ban jayegi.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Activate</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="plp_activate" value="1" checked>
                                    Upload hote hi isay live kar dein
                                </label>
                            </td>
                        </tr>
                    </table>

                    <?php submit_button('Upload & Parse PDF'); ?>
                </form>
            </div>

            <h2>Saved price lists</h2>

            <?php if (!$versions): ?>
                <p>Abhi koi price list nahi hai. Upar se pehla PDF upload karein.</p>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                    <tr>
                        <th style="width:26%">Label</th>
                        <th style="width:18%">Effective</th>
                        <th style="width:9%">Products</th>
                        <th style="width:14%">Uploaded</th>
                        <th style="width:15%">Source file</th>
                        <th style="width:18%">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($versions as $v):
                        $isActive = ($v['id'] === $activeId);
                        $base = admin_url('admin-post.php');
                        ?>
                        <tr<?php echo $isActive ? ' class="plp-active-row"' : ''; ?>>
                            <td>
                                <strong><?php echo esc_html($v['label']); ?></strong>
                                <?php if ($isActive): ?>
                                    <span class="plp-badge">LIVE</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($v['meta']['effective_label'] ?? '—'); ?></td>
                            <td><?php echo (int) $v['count']; ?></td>
                            <td><?php echo esc_html(mysql2date('j M Y', $v['uploaded_at'])); ?></td>
                            <td><code style="font-size:11px"><?php echo esc_html($v['filename'] ?: '—'); ?></code></td>
                            <td class="plp-actions">
                                <?php if (!$isActive): ?>
                                    <a class="button button-small button-primary"
                                       href="<?php echo esc_url(wp_nonce_url(
                                           add_query_arg(['action' => 'plp_action', 'do' => 'activate', 'id' => $v['id']], $base),
                                           'plp_action_' . $v['id']
                                       )); ?>">Make live</a>
                                <?php endif; ?>

                                <a class="button button-small"
                                   href="<?php echo esc_url(admin_url('admin.php?page=puma-lube-prices&edit=' . $v['id'])); ?>">Edit</a>

                                <a class="button button-small plp-delete"
                                   href="<?php echo esc_url(wp_nonce_url(
                                       add_query_arg(['action' => 'plp_action', 'do' => 'delete', 'id' => $v['id']], $base),
                                       'plp_action_' . $v['id']
                                   )); ?>"
                                   onclick="return confirm('Ye price list permanently delete ho jayegi. Confirm?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="description" style="margin-top:8px">
                    Sirf <strong>LIVE</strong> list website par dikhti hai. Purani lists record ke liye rakhi ja sakti hain,
                    ya Delete se hata dein.
                </p>
            <?php endif; ?>
        </div>
        <?php
    }

    /* ================================================================== */
    /*  Row editor                                                        */
    /* ================================================================== */

    private static function render_editor($id)
    {
        $v    = PLP_Store::version($id);
        $rows = PLP_Store::rows($id);
        ?>
        <div class="wrap plp-wrap">
            <h1>
                Edit: <?php echo esc_html($v['label']); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=puma-lube-prices')); ?>"
                   class="page-title-action">&larr; Back to lists</a>
            </h1>

            <p class="description">
                Koi bhi value seedha table mein badal sakte hain. Row hatane ke liye Remove dabayein,
                nayi row ke liye "Add row". Aakhir mein Save zaroor karein.
            </p>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="plp-editor-form">
                <?php wp_nonce_field('plp_save_rows_' . $id); ?>
                <input type="hidden" name="action" value="plp_save_rows">
                <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="plp_edit_label">Label</label></th>
                        <td><input type="text" id="plp_edit_label" name="label" class="regular-text"
                                   value="<?php echo esc_attr($v['label']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_eff">Effective text</label></th>
                        <td><input type="text" id="plp_eff" name="effective_label" class="regular-text"
                                   value="<?php echo esc_attr($v['meta']['effective_label'] ?? ''); ?>"
                                   placeholder="1st June 2026"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_note">Footer note</label></th>
                        <td><input type="text" id="plp_note" name="note" class="large-text"
                                   value="<?php echo esc_attr($v['meta']['note'] ?? ''); ?>"
                                   placeholder="Prices are inclusive of 18% GST"></td>
                    </tr>
                </table>

                <table class="wp-list-table widefat fixed striped plp-editor">
                    <thead>
                    <tr>
                        <th style="width:20%">Category</th>
                        <th style="width:25%">Product</th>
                        <th style="width:11%">API</th>
                        <th style="width:10%">Pack (L)</th>
                        <th style="width:13%">Price / Litre</th>
                        <th style="width:13%">Price / Pack</th>
                        <th style="width:8%"></th>
                    </tr>
                    </thead>
                    <tbody id="plp-rows">
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><input type="text" name="rows[<?php echo $i; ?>][category]"
                                       value="<?php echo esc_attr($r['category']); ?>"></td>
                            <td><input type="text" name="rows[<?php echo $i; ?>][product]"
                                       value="<?php echo esc_attr($r['product']); ?>"></td>
                            <td><input type="text" name="rows[<?php echo $i; ?>][api]"
                                       value="<?php echo esc_attr($r['api']); ?>"></td>
                            <td><input type="text" inputmode="decimal" name="rows[<?php echo $i; ?>][sku]"
                                       value="<?php echo esc_attr($r['sku']); ?>"></td>
                            <td><input type="text" inputmode="decimal" name="rows[<?php echo $i; ?>][price_litre]"
                                       value="<?php echo esc_attr($r['price_litre']); ?>"></td>
                            <td><input type="text" inputmode="decimal" name="rows[<?php echo $i; ?>][price_pack]"
                                       value="<?php echo esc_attr($r['price_pack']); ?>"></td>
                            <td><button type="button" class="button button-small plp-remove">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <p>
                    <button type="button" class="button" id="plp-add-row">+ Add row</button>
                </p>

                <?php submit_button('Save price list'); ?>
            </form>
        </div>

        <script>
        (function () {
            var tbody = document.getElementById('plp-rows');
            var next  = <?php echo count($rows); ?>;

            document.getElementById('plp-add-row').addEventListener('click', function () {
                var tr = document.createElement('tr');
                var fields = ['category', 'product', 'api', 'sku', 'price_litre', 'price_pack'];
                tr.innerHTML = fields.map(function (f) {
                    return '<td><input type="text" name="rows[' + next + '][' + f + ']" value=""></td>';
                }).join('') + '<td><button type="button" class="button button-small plp-remove">Remove</button></td>';
                tbody.appendChild(tr);
                next++;
                tr.querySelector('input').focus();
            });

            tbody.addEventListener('click', function (e) {
                if (e.target.classList.contains('plp-remove')) {
                    e.target.closest('tr').remove();
                }
            });
        })();
        </script>
        <?php
    }

    /* ================================================================== */
    /*  Handlers                                                          */
    /* ================================================================== */

    private static function notice($type, $text, $list = [])
    {
        set_transient('plp_notice', ['type' => $type, 'text' => $text, 'list' => $list], 60);
    }

    private static function back($args = [])
    {
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php?page=puma-lube-prices')));
        exit;
    }

    public static function handle_upload()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission nahi hai.');
        }
        check_admin_referer('plp_upload');

        if (empty($_FILES['plp_pdf']['tmp_name']) || !is_uploaded_file($_FILES['plp_pdf']['tmp_name'])) {
            self::notice('error', 'Koi file upload nahi hui.');
            self::back();
        }

        $name  = sanitize_file_name($_FILES['plp_pdf']['name']);
        $check = wp_check_filetype($name, ['pdf' => 'application/pdf']);
        if ($check['ext'] !== 'pdf') {
            self::notice('error', 'Sirf PDF file upload karein.');
            self::back();
        }

        try {
            $parser = new PLP_PDF_Parser();
            $parsed = $parser->parse($_FILES['plp_pdf']['tmp_name']);
        } catch (Exception $e) {
            self::notice('error', 'PDF parse nahi ho saki: ' . esc_html($e->getMessage()));
            self::back();
        }

        $label = sanitize_text_field(wp_unslash($_POST['plp_label'] ?? ''));
        if ($label === '') {
            $label = $parsed['meta']['effective_label'] ?: ('Uploaded ' . gmdate('j M Y'));
        }

        $rows = [];
        foreach ($parsed['data'] as $i => $r) {
            $rows[] = PLP_Store::clean_row($r, $i);
        }

        $activate = !empty($_POST['plp_activate']);
        $id = PLP_Store::save_version($label, $name, $parsed['meta'], $rows, $activate);

        $warnings = $parser->warnings();
        $text = sprintf(
            '<strong>%d products</strong> import ho gaye ("%s")%s. Neeche Edit se check kar lein.',
            count($rows),
            esc_html($label),
            $activate ? ' aur list live kar di gayi hai' : ''
        );

        if ($warnings) {
            self::notice(
                'warning',
                $text . ' ' . count($warnings) . ' row(s) mein price mismatch mila — PDF mein per-litre × pack size, pack price se match nahi kar raha:',
                $warnings
            );
        } else {
            self::notice('success', $text);
        }

        wp_safe_redirect(admin_url('admin.php?page=puma-lube-prices&edit=' . $id));
        exit;
    }

    public static function handle_action()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission nahi hai.');
        }

        $id = sanitize_text_field(wp_unslash($_GET['id'] ?? ''));
        $do = sanitize_key(wp_unslash($_GET['do'] ?? ''));
        check_admin_referer('plp_action_' . $id);

        $v = PLP_Store::version($id);
        if (!$v) {
            self::notice('error', 'Ye price list mojood nahi hai.');
            self::back();
        }

        if ($do === 'activate') {
            PLP_Store::activate($id);
            self::notice('success', '"' . esc_html($v['label']) . '" ab live hai.');
        } elseif ($do === 'delete') {
            PLP_Store::delete($id);
            $active = PLP_Store::active_id();
            $msg = '"' . esc_html($v['label']) . '" delete kar di gayi.';
            if (!$active) {
                $msg .= ' Ab koi list live nahi hai — nayi PDF upload karein.';
            }
            self::notice('success', $msg);
        }

        self::back();
    }

    public static function handle_save_rows()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission nahi hai.');
        }

        $id = sanitize_text_field(wp_unslash($_POST['id'] ?? ''));
        check_admin_referer('plp_save_rows_' . $id);

        if (!PLP_Store::version($id)) {
            self::notice('error', 'Ye price list mojood nahi hai.');
            self::back();
        }

        $posted = isset($_POST['rows']) && is_array($_POST['rows']) ? wp_unslash($_POST['rows']) : [];

        $rows = [];
        foreach (array_values($posted) as $r) {
            $clean = PLP_Store::clean_row($r, count($rows));
            if ($clean['product'] === '') {
                continue;   // khaali row skip
            }
            $rows[] = $clean;
        }

        $label = sanitize_text_field(wp_unslash($_POST['label'] ?? ''));
        if ($label !== '') {
            PLP_Store::rename($id, $label);
        }

        PLP_Store::update_rows($id, $rows, [
            'effective_label' => sanitize_text_field(wp_unslash($_POST['effective_label'] ?? '')),
            'note'            => sanitize_text_field(wp_unslash($_POST['note'] ?? '')),
        ]);

        self::notice('success', count($rows) . ' rows save ho gayin.');
        wp_safe_redirect(admin_url('admin.php?page=puma-lube-prices&edit=' . $id));
        exit;
    }

    /* ================================================================== */
    /*  Settings screen                                                   */
    /* ================================================================== */

    public static function register_settings()
    {
        register_setting('plp_group', PLP_OPTION, ['sanitize_callback' => [__CLASS__, 'sanitize']]);
    }

    public static function sanitize($input)
    {
        $out = [];
        $text = [
            'brand_title', 'brand_sub', 'api_base_url', 'api_auth_key', 'api_auth_token',
            'api_rows_path', 'map_category', 'map_product', 'map_api', 'map_sku',
            'map_price_litre', 'map_price_pack',
        ];
        foreach ($text as $k) {
            $out[$k] = isset($input[$k]) ? sanitize_text_field($input[$k]) : '';
        }

        $out['data_source']   = (($input['data_source'] ?? 'local') === 'api') ? 'api' : 'local';
        $out['price_mode']    = in_array(($input['price_mode'] ?? 'both'), ['both', 'litre', 'pack'], true)
            ? $input['price_mode'] : 'both';
        $out['api_auth_type'] = in_array(($input['api_auth_type'] ?? 'none'), ['none', 'bearer', 'header', 'query'], true)
            ? $input['api_auth_type'] : 'none';
        $out['per_page']      = max(5, (int) ($input['per_page'] ?? 25));
        $out['api_cache_ttl'] = max(0, (int) ($input['api_cache_ttl'] ?? 300));
        $out['api_base_url']  = esc_url_raw($out['api_base_url']);

        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_plp_api_%'");

        return $out;
    }

    public static function page_settings()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission nahi hai.');
        }
        $s = plp_settings();
        ?>
        <div class="wrap plp-wrap">
            <h1>Lubricant Prices — Settings</h1>

            <form method="post" action="options.php">
                <?php settings_fields('plp_group'); ?>

                <h2 class="title">Display</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="plp_t">Heading</label></th>
                        <td><input id="plp_t" type="text" class="regular-text"
                                   name="<?php echo PLP_OPTION; ?>[brand_title]"
                                   value="<?php echo esc_attr($s['brand_title']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_s">Sub-heading</label></th>
                        <td><input id="plp_s" type="text" class="regular-text"
                                   name="<?php echo PLP_OPTION; ?>[brand_sub]"
                                   value="<?php echo esc_attr($s['brand_sub']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row">Which prices to show</th>
                        <td>
                            <?php foreach (['both' => 'Both (per litre + per pack)', 'litre' => 'Per litre only', 'pack' => 'Per pack only'] as $k => $label): ?>
                                <label style="margin-right:16px;">
                                    <input type="radio" name="<?php echo PLP_OPTION; ?>[price_mode]"
                                           value="<?php echo $k; ?>" <?php checked($s['price_mode'], $k); ?>>
                                    <?php echo esc_html($label); ?>
                                </label>
                            <?php endforeach; ?>
                            <p class="description">Shortcode mein <code>prices="pack"</code> se per-page override bhi kar sakte hain.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_pp">Rows per page</label></th>
                        <td><input id="plp_pp" type="number" min="5" step="5" class="small-text"
                                   name="<?php echo PLP_OPTION; ?>[per_page]"
                                   value="<?php echo esc_attr($s['per_page']); ?>"></td>
                    </tr>
                </table>

                <h2 class="title">Data Source</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Source</th>
                        <td>
                            <label style="margin-right:18px;">
                                <input type="radio" name="<?php echo PLP_OPTION; ?>[data_source]" value="local"
                                    <?php checked($s['data_source'], 'local'); ?>>
                                Uploaded price list <em>(Price Lists screen)</em>
                            </label>
                            <label>
                                <input type="radio" name="<?php echo PLP_OPTION; ?>[data_source]" value="api"
                                    <?php checked($s['data_source'], 'api'); ?>>
                                REST API <em>(future)</em>
                            </label>
                        </td>
                    </tr>
                </table>

                <h2 class="title">API Settings <span style="font-weight:400;font-size:13px;">— sirf "REST API" mode mein</span></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="plp_url">API URL</label></th>
                        <td><input id="plp_url" type="url" class="large-text code"
                                   placeholder="https://erp.company.com/api/v1/lubricant-prices"
                                   name="<?php echo PLP_OPTION; ?>[api_base_url]"
                                   value="<?php echo esc_attr($s['api_base_url']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_auth">Authentication</label></th>
                        <td>
                            <select id="plp_auth" name="<?php echo PLP_OPTION; ?>[api_auth_type]">
                                <?php foreach (['none' => 'None', 'bearer' => 'Bearer token', 'header' => 'Custom header', 'query' => 'Query parameter'] as $k => $l): ?>
                                    <option value="<?php echo $k; ?>" <?php selected($s['api_auth_type'], $k); ?>><?php echo $l; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_k">Auth key name</label></th>
                        <td><input id="plp_k" type="text" class="regular-text code"
                                   name="<?php echo PLP_OPTION; ?>[api_auth_key]"
                                   value="<?php echo esc_attr($s['api_auth_key']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_tok">Token / API key</label></th>
                        <td><input id="plp_tok" type="password" class="large-text code" autocomplete="off"
                                   name="<?php echo PLP_OPTION; ?>[api_auth_token]"
                                   value="<?php echo esc_attr($s['api_auth_token']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_path">Rows path</label></th>
                        <td>
                            <input id="plp_path" type="text" class="regular-text code"
                                   name="<?php echo PLP_OPTION; ?>[api_rows_path]"
                                   value="<?php echo esc_attr($s['api_rows_path']); ?>">
                            <p class="description">Response mein rows kis key ke andar hain, e.g. <code>data</code> ya <code>result.items</code>.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Field mapping</th>
                        <td>
                            <?php
                            $fields = [
                                'map_category'    => 'Category',
                                'map_product'     => 'Product',
                                'map_api'         => 'API grade',
                                'map_sku'         => 'Pack size',
                                'map_price_litre' => 'Price/Litre',
                                'map_price_pack'  => 'Price/Pack',
                            ];
                            foreach ($fields as $key => $label) {
                                echo '<label style="display:inline-block;margin:0 14px 8px 0;">'
                                    . esc_html($label) . ' &rarr; <input type="text" class="small-text code" name="'
                                    . PLP_OPTION . '[' . $key . ']" value="' . esc_attr($s[$key]) . '"></label>';
                            }
                            ?>
                            <p class="description">API ke apne field names yahan likhein.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="plp_ttl">Cache (seconds)</label></th>
                        <td><input id="plp_ttl" type="number" min="0" step="30" class="small-text"
                                   name="<?php echo PLP_OPTION; ?>[api_cache_ttl]"
                                   value="<?php echo esc_attr($s['api_cache_ttl']); ?>">
                            <p class="description">0 = cache off.</p></td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

PLP_Admin::init();
