<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Price-list versions ka storage.
 *
 * Har uploaded PDF ek "version" banti hai. Ek version active hoti hai —
 * wahi website par dikhti hai. Purani versions rakhi ja sakti hain
 * (history ke liye) ya delete ki ja sakti hain.
 *
 * Index  : option plp_versions        -> har version ka meta
 * Rows   : option plp_rows_<id>       -> us version ki rows
 * Active : option plp_active_version  -> active version ka id
 */
class PLP_Store
{
    const INDEX  = 'plp_versions';
    const ACTIVE = 'plp_active_version';
    const PREFIX = 'plp_rows_';

    /** Saari versions, nayi pehle */
    public static function versions()
    {
        $list = get_option(self::INDEX, []);
        if (!is_array($list)) {
            $list = [];
        }
        uasort($list, function ($a, $b) {
            return strcmp($b['uploaded_at'], $a['uploaded_at']);
        });
        return $list;
    }

    public static function active_id()
    {
        return get_option(self::ACTIVE, '');
    }

    public static function version($id)
    {
        $all = get_option(self::INDEX, []);
        return isset($all[$id]) ? $all[$id] : null;
    }

    public static function rows($id)
    {
        $rows = get_option(self::PREFIX . $id, []);
        return is_array($rows) ? $rows : [];
    }

    /** Active version ki rows + meta */
    public static function active()
    {
        $id = self::active_id();
        if (!$id) {
            return ['meta' => [], 'data' => []];
        }
        $v = self::version($id);
        if (!$v) {
            return ['meta' => [], 'data' => []];
        }
        return [
            'meta' => array_merge($v['meta'], [
                'version_id'    => $id,
                'version_label' => $v['label'],
                'uploaded_at'   => $v['uploaded_at'],
                'total'         => count(self::rows($id)),
            ]),
            'data' => self::rows($id),
        ];
    }

    /**
     * Nayi version save karo.
     *
     * @return string version id
     */
    public static function save_version($label, $filename, array $meta, array $rows, $activate = true)
    {
        $id  = 'v' . gmdate('YmdHis') . '_' . wp_generate_password(4, false, false);
        $all = get_option(self::INDEX, []);
        if (!is_array($all)) {
            $all = [];
        }

        $all[$id] = [
            'id'          => $id,
            'label'       => $label,
            'filename'    => $filename,
            'uploaded_at' => gmdate('Y-m-d H:i:s'),
            'meta'        => $meta,
            'count'       => count($rows),
        ];

        update_option(self::INDEX, $all, false);
        update_option(self::PREFIX . $id, array_values($rows), false);

        if ($activate) {
            self::activate($id);
        }

        return $id;
    }

    /** Ek version ki rows update karo (manual editing ke baad) */
    public static function update_rows($id, array $rows, array $meta = null)
    {
        $all = get_option(self::INDEX, []);
        if (!isset($all[$id])) {
            return false;
        }

        $rows = array_values($rows);
        update_option(self::PREFIX . $id, $rows, false);

        $all[$id]['count'] = count($rows);
        if ($meta !== null) {
            $all[$id]['meta'] = array_merge($all[$id]['meta'], $meta);
        }
        $all[$id]['meta']['total'] = count($rows);
        update_option(self::INDEX, $all, false);

        return true;
    }

    public static function rename($id, $label)
    {
        $all = get_option(self::INDEX, []);
        if (!isset($all[$id])) {
            return false;
        }
        $all[$id]['label'] = $label;
        update_option(self::INDEX, $all, false);
        return true;
    }

    public static function activate($id)
    {
        if (!self::version($id)) {
            return false;
        }
        update_option(self::ACTIVE, $id, false);
        return true;
    }

    /**
     * Version delete karo. Agar ye active thi, to sab se nayi bachi hui
     * version apne aap active ho jati hai.
     */
    public static function delete($id)
    {
        $all = get_option(self::INDEX, []);
        if (!isset($all[$id])) {
            return false;
        }

        unset($all[$id]);
        update_option(self::INDEX, $all, false);
        delete_option(self::PREFIX . $id);

        if (self::active_id() === $id) {
            $remaining = self::versions();
            if ($remaining) {
                $first = reset($remaining);
                update_option(self::ACTIVE, $first['id'], false);
            } else {
                delete_option(self::ACTIVE);
            }
        }

        return true;
    }

    /** Pehli baar plugin activate hone par bundled JSON import karo */
    public static function seed_from_file($file, $label = 'Bundled price list')
    {
        if (self::versions() || !is_readable($file)) {
            return false;
        }

        $json = json_decode(file_get_contents($file), true);
        if (!is_array($json) || empty($json['data'])) {
            return false;
        }

        return self::save_version(
            $label,
            isset($json['meta']['source']) ? $json['meta']['source'] : '',
            isset($json['meta']) ? $json['meta'] : [],
            $json['data'],
            true
        );
    }

    /** Row ko normalize karo (save se pehle) */
    public static function clean_row($r, $index = 0)
    {
        $numOrNull = function ($v) {
            $v = trim(str_replace(',', '', (string) $v));
            return ($v === '' || !is_numeric($v)) ? null : (float) $v;
        };

        return [
            'id'          => $index + 1,
            'category'    => sanitize_text_field(isset($r['category']) ? $r['category'] : ''),
            'product'     => sanitize_text_field(isset($r['product']) ? $r['product'] : ''),
            'api'         => sanitize_text_field(isset($r['api']) ? $r['api'] : ''),
            'sku'         => $numOrNull(isset($r['sku']) ? $r['sku'] : ''),
            'price_litre' => $numOrNull(isset($r['price_litre']) ? $r['price_litre'] : ''),
            'price_pack'  => $numOrNull(isset($r['price_pack']) ? $r['price_pack'] : ''),
        ];
    }
}
