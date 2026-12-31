<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Live API source.
 *
 * Supports two response shapes:
 *
 *  1) "pivot"  - As used by the Puma Bridge Portal. The API returns TWO rows per
 *                station (one for HSD, one for PMG). The plugin groups them on the
 *                station code into a single row carrying both prices.
 *
 *                [{"customer_no":"25860001","customer_name":"AL-QAIM PETROLEUM SERVICE",
 *                  "nozzle_price":"336.3500","product_name":"HSD","city":"GUJRAT",
 *                  "location":"Bhimber Rd...","price_date":"2026-12-10"}, ...]
 *
 *  2) "flat"   - The API already returns one row per station, with HSD and PMG
 *                as separate fields.
 */
class PPP_Api_Source implements PPP_Data_Source
{
    private $s;
    private $rows = null;
    private $meta = [];
    private $notes = [];

    public function __construct(array $settings)
    {
        $this->s = $settings;
    }

    /* ------------------------------------------------------------------ */
    /* Contract                                                            */
    /* ------------------------------------------------------------------ */

    public function all()
    {
        if ($this->rows === null) {
            $this->load();
        }
        return $this->rows;
    }

    public function meta()
    {
        if ($this->rows === null) {
            $this->load();
        }
        $m = $this->meta;
        $m['source_type'] = 'api';
        return $m;
    }

    /** Filtering always happens in PHP; this API has no server-side filtering. */
    public function query(array $filters)
    {
        return null;
    }

    /** Warnings raised while parsing, surfaced on the settings screen */
    public function notes()
    {
        return $this->notes;
    }

    /* ------------------------------------------------------------------ */
    /* Loading                                                             */
    /* ------------------------------------------------------------------ */

    const LAST_GOOD = 'ppp_api_last_good';

    /**
     * A failing API must not take the page down. Fall back to the last
     * successful response and flag it as out of date.
     */
    private function fallback(Exception $e)
    {
        $saved = get_option(self::LAST_GOOD, []);

        if (!is_array($saved) || empty($saved['rows'])) {
            throw $e;   // nothing stored yet, so surface the real error
        }

        $this->rows = $saved['rows'];
        $this->meta = isset($saved['meta']) && is_array($saved['meta']) ? $saved['meta'] : [];

        $this->meta['stale']       = true;
        $this->meta['stale_since'] = isset($saved['saved_at']) ? $saved['saved_at'] : '';
        $this->meta['stale_error'] = $e->getMessage();
        $this->meta['total']       = count($this->rows);

        $this->notes[] = 'The API could not be reached, so prices saved on '
            . ($this->meta['stale_since'] ?: 'an earlier date') . ' are being shown instead. '
            . 'Underlying error: ' . $e->getMessage();
    }

    private function load()
    {
        try {
            $response = $this->fetch_and_build();
        } catch (Exception $e) {
            $this->fallback($e);
            return;
        }

        // Success - keep a copy for the next outage
        update_option(self::LAST_GOOD, [
            'rows'     => $this->rows,
            'meta'     => $this->meta,
            'saved_at' => gmdate('Y-m-d H:i'),
        ], false);
    }

    private function fetch_and_build()
    {
        $response = $this->request();
        $raw      = $this->extract_rows($response);

        if (!$raw) {
            throw new Exception(
                'The API responded but no rows were found. '
                . 'Check the "Rows path" setting (leave it empty if the response is a plain array).'
            );
        }

        if ($this->format() === 'pivot') {
            $this->rows = $this->pivot($raw);
        } else {
            $this->rows = $this->flat($raw);
        }

        if (!$this->rows) {
            throw new Exception('The API rows could not be parsed. Check the field mapping.');
        }

        $this->meta['total']      = count($this->rows);
        $this->meta['fetched_at'] = gmdate('Y-m-d H:i:s');

        if (isset($response['meta']) && is_array($response['meta'])) {
            $this->meta = array_merge($response['meta'], $this->meta);
        }
    }

    private function format()
    {
        return (isset($this->s['api_format']) && $this->s['api_format'] === 'flat') ? 'flat' : 'pivot';
    }

    private function f($key, $fallback)
    {
        $v = isset($this->s[$key]) ? trim((string) $this->s[$key]) : '';
        return ($v === '') ? $fallback : $v;
    }

    /* ------------------------------------------------------------------ */
    /* Pivot: two rows (HSD + PMG)  ->  one station row                    */
    /* ------------------------------------------------------------------ */

    private function pivot(array $raw)
    {
        $fGroup   = $this->f('map_group', 'customer_no');
        $fName    = $this->f('map_name', 'customer_name');
        $fAddress = $this->f('map_address', 'location');
        $fCity    = $this->f('map_city', 'city');
        $fProduct = $this->f('map_product', 'product_name');
        $fPrice   = $this->f('map_price', 'nozzle_price');
        $fDate    = $this->f('map_date', 'price_date');

        $hsdLabel = self::norm($this->f('hsd_value', 'HSD'));
        $pmgLabel = self::norm($this->f('pmg_value', 'PMG'));

        $stations    = [];
        $unknown     = [];
        $latestDate  = '';
        $skipped     = 0;

        foreach ($raw as $r) {
            if (!is_array($r)) {
                $skipped++;
                continue;
            }

            $name = isset($r[$fName]) ? self::clean($r[$fName]) : '';
            if ($name === '') {
                $skipped++;
                continue;
            }

            // Group key: the station code is best; fall back to name + city.
            $city = isset($r[$fCity]) ? self::clean($r[$fCity]) : '';
            $key  = (isset($r[$fGroup]) && trim((string) $r[$fGroup]) !== '')
                ? 'c:' . trim((string) $r[$fGroup])
                : 'n:' . PPP_Repository::lower($name . '|' . $city);

            if (!isset($stations[$key])) {
                $stations[$key] = [
                    'code'    => isset($r[$fGroup]) ? self::clean($r[$fGroup]) : '',
                    'name'    => $name,
                    'address' => isset($r[$fAddress]) ? self::clean($r[$fAddress]) : '',
                    'city'    => $city,
                    'hsd'     => null,
                    'pmg'     => null,
                ];
            }

            // First non-empty address or city wins
            if ($stations[$key]['address'] === '' && isset($r[$fAddress])) {
                $stations[$key]['address'] = self::clean($r[$fAddress]);
            }
            if ($stations[$key]['city'] === '' && $city !== '') {
                $stations[$key]['city'] = $city;
            }

            $product = isset($r[$fProduct]) ? self::norm($r[$fProduct]) : '';
            $price   = isset($r[$fPrice]) ? self::num($r[$fPrice]) : null;

            if ($price !== null) {
                if ($product === $hsdLabel) {
                    $stations[$key]['hsd'] = $price;
                } elseif ($product === $pmgLabel) {
                    $stations[$key]['pmg'] = $price;
                } elseif ($product !== '') {
                    $unknown[$product] = true;
                }
            }

            if (isset($r[$fDate])) {
                $d = self::clean($r[$fDate]);
                if ($d !== '' && $d > $latestDate) {
                    $latestDate = $d;
                }
            }
        }

        // Sort by name, then number sequentially - the same order the PDF used
        $list = array_values($stations);
        usort($list, function ($a, $b) {
            $c = strcasecmp($a['name'], $b['name']);
            return ($c !== 0) ? $c : strcasecmp($a['city'], $b['city']);
        });

        $out        = [];
        $noPrice    = 0;
        $partial    = 0;

        foreach ($list as $i => $st) {
            if ($st['hsd'] === null && $st['pmg'] === null) {
                $noPrice++;
                continue;   // no price at all, nothing worth showing
            }
            if ($st['hsd'] === null || $st['pmg'] === null) {
                $partial++;
            }
            $st['sno'] = count($out) + 1;
            $out[]     = $st;
        }

        /* ---- diagnostics ---- */
        if ($skipped) {
            $this->notes[] = $skipped . ' record(s) were skipped because they had no customer name.';
        }
        if ($unknown) {
            $this->notes[] = 'Unrecognised product type(s) were ignored: '
                . implode(', ', array_keys($unknown))
                . '. To include them, correct the HSD and PMG product values in Settings.';
        }
        if ($noPrice) {
            $this->notes[] = $noPrice . ' station(s) were dropped because they carried no price.';
        }
        if ($partial) {
            $this->notes[] = $partial . ' station(s) have a price for only one product. '
                . 'The missing price shows as a dash in the table.';
        }

        $this->meta['effective_from']  = $latestDate;
        $this->meta['effective_label'] = $latestDate ? self::pretty_date($latestDate) : '';
        $this->meta['stations_raw']    = count($raw);

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* Flat: the API already returns one row per station                   */
    /* ------------------------------------------------------------------ */

    private function flat(array $raw)
    {
        $fName    = $this->f('map_name', 'name');
        $fAddress = $this->f('map_address', 'address');
        $fCity    = $this->f('map_city', 'city');
        $fHsd     = $this->f('map_hsd', 'hsd');
        $fPmg     = $this->f('map_pmg', 'pmg');
        $fSno     = $this->f('map_sno', 'sno');
        $fDate    = $this->f('map_date', 'price_date');

        $out        = [];
        $latestDate = '';

        foreach ($raw as $i => $r) {
            if (!is_array($r)) {
                continue;
            }
            $out[] = [
                'sno'     => isset($r[$fSno]) ? (int) $r[$fSno] : ($i + 1),
                'code'    => '',
                'name'    => isset($r[$fName]) ? self::clean($r[$fName]) : '',
                'address' => isset($r[$fAddress]) ? self::clean($r[$fAddress]) : '',
                'city'    => isset($r[$fCity]) ? self::clean($r[$fCity]) : '',
                'hsd'     => isset($r[$fHsd]) ? self::num($r[$fHsd]) : null,
                'pmg'     => isset($r[$fPmg]) ? self::num($r[$fPmg]) : null,
            ];

            if (isset($r[$fDate])) {
                $d = self::clean($r[$fDate]);
                if ($d !== '' && $d > $latestDate) {
                    $latestDate = $d;
                }
            }
        }

        $this->meta['effective_from']  = $latestDate;
        $this->meta['effective_label'] = $latestDate ? self::pretty_date($latestDate) : '';

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* HTTP                                                                */
    /* ------------------------------------------------------------------ */

    /** @param bool $fresh true = cache ignore karo */
    private function request($fresh = false)
    {
        $url = trim((string) $this->s['api_base_url']);
        if ($url === '') {
            throw new Exception('No API URL has been set. Add one in Settings.');
        }

        if (($this->s['api_auth_type'] ?? 'none') === 'query') {
            $url = add_query_arg([$this->s['api_auth_key'] => $this->s['api_auth_token']], $url);
        }

        $ttl = (int) ($this->s['api_cache_ttl'] ?? 300);
        $key = self::cache_key($url);

        if (!$fresh && $ttl > 0) {
            $cached = get_transient($key);
            if (is_array($cached)) {
                $this->meta['cached'] = true;
                return $cached;
            }
        }

        $headers = ['Accept' => 'application/json'];
        if (($this->s['api_auth_type'] ?? '') === 'bearer') {
            $headers['Authorization'] = 'Bearer ' . $this->s['api_auth_token'];
        } elseif (($this->s['api_auth_type'] ?? '') === 'header') {
            $headers[$this->s['api_auth_key']] = $this->s['api_auth_token'];
        }

        $res = wp_remote_get($url, [
            'timeout'   => 45,     // the full list is large, so allow 45 seconds
            'headers'   => $headers,
            'sslverify' => true,
        ]);

        if (is_wp_error($res)) {
            throw new Exception('The API could not be reached: ' . $res->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($res);
        if ($code < 200 || $code >= 300) {
            throw new Exception('The API returned HTTP ' . $code . '. Check the URL and the key.');
        }

        $body = wp_remote_retrieve_body($res);
        $json = json_decode($body, true);

        if (!is_array($json)) {
            $peek = trim(substr(wp_strip_all_tags($body), 0, 140));
            throw new Exception(
                'The API response is not valid JSON. It began: "' . $peek . '"'
            );
        }

        if ($ttl > 0) {
            set_transient($key, $json, $ttl);
        }

        $this->meta['cached'] = false;
        return $json;
    }

    private function extract_rows($response)
    {
        $path = trim((string) ($this->s['api_rows_path'] ?? ''));

        if ($path === '') {
            // Seedha array? to wahi. Warna pehla array-of-objects dhoondo.
            if (self::is_list($response)) {
                return $response;
            }
            foreach ($response as $v) {
                if (is_array($v) && self::is_list($v)) {
                    return $v;
                }
            }
            return [];
        }

        $node = $response;
        foreach (explode('.', $path) as $seg) {
            if (!is_array($node) || !array_key_exists($seg, $node)) {
                return [];
            }
            $node = $node[$seg];
        }

        return is_array($node) ? $node : [];
    }

    /* ------------------------------------------------------------------ */
    /* Admin helpers                                                       */
    /* ------------------------------------------------------------------ */

    /** Clear the cache so the next request goes to the API */
    public function flush_cache()
    {
        $url = trim((string) $this->s['api_base_url']);
        if ($url === '') {
            return;
        }
        if (($this->s['api_auth_type'] ?? 'none') === 'query') {
            $url = add_query_arg([$this->s['api_auth_key'] => $this->s['api_auth_token']], $url);
        }
        delete_transient(self::cache_key($url));
    }

    /**
     * Powers the "Test connection" button: a live call that bypasses the
     * cache and reports what came back.
     */
    public function diagnose()
    {
        $started  = microtime(true);
        $response = $this->request(true);
        $ms       = round((microtime(true) - $started) * 1000);

        $raw = $this->extract_rows($response);

        $this->rows = ($this->format() === 'pivot')
            ? $this->pivot($raw)
            : $this->flat($raw);

        $cities = [];
        foreach ($this->rows as $r) {
            if ($r['city'] !== '') {
                $cities[$r['city']] = true;
            }
        }

        return [
            'ms'         => $ms,
            'raw_count'  => count($raw),
            'stations'   => count($this->rows),
            'cities'     => count($cities),
            'date'       => isset($this->meta['effective_label']) ? $this->meta['effective_label'] : '',
            'notes'      => $this->notes,
            'sample'     => array_slice($this->rows, 0, 5),
            'raw_sample' => isset($raw[0]) && is_array($raw[0]) ? $raw[0] : [],
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Utilities                                                           */
    /* ------------------------------------------------------------------ */

    private static function cache_key($url)
    {
        return 'ppp_api_' . md5($url);
    }

    /** "336.3500" / "1,250.00" / "336,50" / 336.35  ->  336.35 */
    private static function num($v)
    {
        if (is_numeric($v)) {
            return round((float) $v, 2);
        }

        $s = trim(str_replace([' ', "\xc2\xa0"], '', (string) $v));
        if ($s === '') {
            return null;
        }

        // "336,50" - here the comma is a decimal point, not a thousands separator
        if (preg_match('/^-?\d+,\d{1,2}$/', $s)) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);   // "1,250.00" -> "1250.00"
        }

        return is_numeric($s) ? round((float) $s, 2) : null;
    }

    private static function clean($v)
    {
        return trim(preg_replace('/\s+/', ' ', (string) $v));
    }

    /** Normalises a product label for comparison */
    private static function norm($v)
    {
        return strtoupper(trim((string) $v));
    }

    private static function pretty_date($ymd)
    {
        $ts = strtotime($ymd);
        return $ts ? date_i18n('j F Y', $ts) : $ymd;
    }

    /** PHP 7.4 safe array_is_list() */
    private static function is_list($a)
    {
        if (!is_array($a) || $a === []) {
            return false;
        }
        return array_keys($a) === range(0, count($a) - 1);
    }
}
