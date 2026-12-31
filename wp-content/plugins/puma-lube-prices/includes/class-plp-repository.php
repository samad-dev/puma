<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Search / filter / sort / pagination.
 *
 * Data kahan se aata hai is se farq nahi padta — abhi WordPress ke
 * andar saved version se, future mein REST API se (Settings se switch).
 */
class PLP_Repository
{
    private $settings;
    private $payload = null;

    public function __construct(array $settings)
    {
        $this->settings = $settings;
    }

    /* ---------------- data loading ---------------- */

    private function payload()
    {
        if ($this->payload !== null) {
            return $this->payload;
        }

        if (($this->settings['data_source'] ?? 'local') === 'api') {
            $this->payload = $this->from_api();
        } else {
            $p = PLP_Store::active();
            $p['meta']['source_type'] = 'local';
            $this->payload = $p;
        }

        return $this->payload;
    }

    private function from_api()
    {
        $s   = $this->settings;
        $url = trim($s['api_base_url']);

        if ($url === '') {
            throw new Exception('API URL set nahi hai. Settings mein daalein.');
        }

        if ($s['api_auth_type'] === 'query') {
            $url = add_query_arg([$s['api_auth_key'] => $s['api_auth_token']], $url);
        }

        $key    = 'plp_api_' . md5($url);
        $ttl    = (int) $s['api_cache_ttl'];
        $cached = $ttl > 0 ? get_transient($key) : false;

        if (!is_array($cached)) {
            $headers = ['Accept' => 'application/json'];
            if ($s['api_auth_type'] === 'bearer') {
                $headers['Authorization'] = 'Bearer ' . $s['api_auth_token'];
            } elseif ($s['api_auth_type'] === 'header') {
                $headers[$s['api_auth_key']] = $s['api_auth_token'];
            }

            $res = wp_remote_get($url, ['timeout' => 20, 'headers' => $headers]);
            if (is_wp_error($res)) {
                throw new Exception('API request fail: ' . $res->get_error_message());
            }

            $code = wp_remote_retrieve_response_code($res);
            if ($code < 200 || $code >= 300) {
                throw new Exception('API ne HTTP ' . $code . ' return kiya.');
            }

            $cached = json_decode(wp_remote_retrieve_body($res), true);
            if (!is_array($cached)) {
                throw new Exception('API response valid JSON nahi hai.');
            }

            if ($ttl > 0) {
                set_transient($key, $cached, $ttl);
            }
        }

        // rows nikaalo (dot path)
        $node = $cached;
        $path = trim($s['api_rows_path']);
        if ($path !== '') {
            foreach (explode('.', $path) as $seg) {
                if (!is_array($node) || !array_key_exists($seg, $node)) {
                    $node = [];
                    break;
                }
                $node = $node[$seg];
            }
        }

        $map  = [
            'category'    => $s['map_category'],
            'product'     => $s['map_product'],
            'api'         => $s['map_api'],
            'sku'         => $s['map_sku'],
            'price_litre' => $s['map_price_litre'],
            'price_pack'  => $s['map_price_pack'],
        ];

        $rows = [];
        foreach ((array) $node as $i => $r) {
            if (!is_array($r)) {
                continue;
            }
            $rows[] = [
                'id'          => $i + 1,
                'category'    => isset($r[$map['category']]) ? (string) $r[$map['category']] : '',
                'product'     => isset($r[$map['product']]) ? (string) $r[$map['product']] : '',
                'api'         => isset($r[$map['api']]) ? (string) $r[$map['api']] : '',
                'sku'         => isset($r[$map['sku']]) ? (float) $r[$map['sku']] : null,
                'price_litre' => isset($r[$map['price_litre']]) ? (float) $r[$map['price_litre']] : null,
                'price_pack'  => isset($r[$map['price_pack']]) ? (float) $r[$map['price_pack']] : null,
            ];
        }

        $meta = isset($cached['meta']) && is_array($cached['meta']) ? $cached['meta'] : [];
        $meta['source_type'] = 'api';
        $meta['total']       = count($rows);

        return ['meta' => $meta, 'data' => $rows];
    }

    /* ---------------- public API ---------------- */

    public function meta()
    {
        return $this->payload()['meta'];
    }

    public function all()
    {
        return $this->payload()['data'];
    }

    public function categories()
    {
        $out = [];
        foreach ($this->all() as $r) {
            if ($r['category'] !== '') {
                $out[$r['category']] = true;
            }
        }
        return array_keys($out);   // PDF ka apna order rehne do
    }

    public function packs()
    {
        $out = [];
        foreach ($this->all() as $r) {
            if ($r['sku'] !== null) {
                $out[(string) $r['sku']] = $r['sku'];
            }
        }
        $vals = array_values($out);
        sort($vals, SORT_NUMERIC);
        return $vals;
    }

    public function search(array $f)
    {
        $rows = $this->all();

        $term = trim((string) $f['search']);
        if ($term !== '') {
            $needles = preg_split('/\s+/', self::lower($term));
            $rows = array_values(array_filter($rows, function ($r) use ($needles) {
                $hay = self::lower($r['product'] . ' ' . $r['api'] . ' ' . $r['category'] . ' ' . $r['sku']);
                foreach ($needles as $n) {
                    if ($n !== '' && strpos($hay, $n) === false) {
                        return false;
                    }
                }
                return true;
            }));
        }

        $cat = trim((string) $f['category']);
        if ($cat !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($cat) {
                return self::lower($r['category']) === self::lower($cat);
            }));
        }

        if (isset($f['pack']) && $f['pack'] !== '') {
            $pack = (float) $f['pack'];
            $rows = array_values(array_filter($rows, function ($r) use ($pack) {
                return $r['sku'] !== null && abs($r['sku'] - $pack) < 0.001;
            }));
        }

        foreach ([['price_litre', 'min_litre', 'max_litre'], ['price_pack', 'min_pack', 'max_pack']] as $rg) {
            list($field, $minK, $maxK) = $rg;
            if (isset($f[$minK]) && $f[$minK] !== '') {
                $min = (float) $f[$minK];
                $rows = array_values(array_filter($rows, function ($r) use ($field, $min) {
                    return $r[$field] !== null && $r[$field] >= $min;
                }));
            }
            if (isset($f[$maxK]) && $f[$maxK] !== '') {
                $max = (float) $f[$maxK];
                $rows = array_values(array_filter($rows, function ($r) use ($field, $max) {
                    return $r[$field] !== null && $r[$field] <= $max;
                }));
            }
        }

        $total = count($rows);
        $stats = $this->stats($rows);

        $sort = in_array($f['sort'], ['id', 'product', 'category', 'sku', 'price_litre', 'price_pack'], true)
            ? $f['sort'] : 'id';
        $dir = (strtolower((string) $f['dir']) === 'desc') ? -1 : 1;

        usort($rows, function ($a, $b) use ($sort, $dir) {
            $x = $a[$sort];
            $y = $b[$sort];
            if (is_string($x)) {
                $cmp = strcasecmp($x, (string) $y);
            } else {
                $x = ($x === null) ? -INF : $x;
                $y = ($y === null) ? -INF : $y;
                $cmp = ($x == $y) ? 0 : (($x < $y) ? -1 : 1);
            }
            return $cmp * $dir;
        });

        $per  = (int) $f['per_page'];
        $page = max(1, (int) $f['page']);

        if ($per > 0) {
            $pages = max(1, (int) ceil($total / $per));
            $page  = min($page, $pages);
            $rows  = array_slice($rows, ($page - 1) * $per, $per);
        } else {
            $pages = 1;
            $page  = 1;
        }

        return compact('rows', 'total', 'stats', 'page', 'pages');
    }

    private function stats(array $rows)
    {
        $pick = function ($field) use ($rows) {
            $v = [];
            foreach ($rows as $r) {
                if ($r[$field] !== null) {
                    $v[] = $r[$field];
                }
            }
            if (!$v) {
                return ['min' => null, 'max' => null, 'avg' => null];
            }
            return [
                'min' => round(min($v), 2),
                'max' => round(max($v), 2),
                'avg' => round(array_sum($v) / count($v), 2),
            ];
        };

        $cats = [];
        foreach ($rows as $r) {
            if ($r['category'] !== '') {
                $cats[$r['category']] = true;
            }
        }

        return [
            'count'       => count($rows),
            'categories'  => count($cats),
            'price_litre' => $pick('price_litre'),
            'price_pack'  => $pick('price_pack'),
        ];
    }

    public static function lower($s)
    {
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }
}
