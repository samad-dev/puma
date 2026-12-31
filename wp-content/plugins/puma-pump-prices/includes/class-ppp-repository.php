<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Search, filtering, sorting and pagination. Independent of the data source.
 */
class PPP_Repository
{
    private $source;
    private $settings;

    public function __construct(array $settings)
    {
        $this->settings = $settings;
        $this->source   = self::make_source($settings);
    }

    public static function make_source(array $s)
    {
        if (isset($s['data_source']) && $s['data_source'] === 'api') {
            return new PPP_Api_Source($s);
        }
        return new PPP_Json_Source($s);
    }

    public function meta()
    {
        return $this->source->meta();
    }

    /** Used by the status line on the settings screen */
    public function all_count()
    {
        return count($this->source->all());
    }

    public function cities()
    {
        $map = [];
        foreach ($this->source->all() as $r) {
            if ($r['city'] !== '') {
                $map[$r['city']] = true;
            }
        }
        $list = array_keys($map);
        sort($list, SORT_NATURAL | SORT_FLAG_CASE);
        return $list;
    }

    public function search(array $f)
    {
        // 1) Let the source filter if it is able to
        $delegated = $this->source->query($f);
        if ($delegated !== null) {
            $per = max(1, (int) $f['per_page']);
            return [
                'rows'  => $delegated['rows'],
                'total' => $delegated['total'],
                'stats' => $this->stats($delegated['rows']),
                'page'  => (int) $f['page'],
                'pages' => max(1, (int) ceil($delegated['total'] / $per)),
            ];
        }

        // 2) Otherwise filter in PHP
        $rows = $this->source->all();

        $term = trim((string) $f['search']);
        if ($term !== '') {
            $needles = preg_split('/\s+/', self::lower($term));
            $rows = array_values(array_filter($rows, function ($r) use ($needles) {
                $hay = self::lower(
                    $r['name'] . ' ' . $r['address'] . ' ' . $r['city'] . ' '
                    . $r['sno'] . ' ' . (isset($r['code']) ? $r['code'] : '')
                );
                foreach ($needles as $n) {
                    if ($n !== '' && strpos($hay, $n) === false) {
                        return false;
                    }
                }
                return true;
            }));
        }

        $city = trim((string) $f['city']);
        if ($city !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($city) {
                return self::lower($r['city']) === self::lower($city);
            }));
        }

        $ranges = [
            ['hsd', 'min_hsd', 'max_hsd'],
            ['pmg', 'min_pmg', 'max_pmg'],
        ];
        foreach ($ranges as $range) {
            list($field, $minKey, $maxKey) = $range;

            if (isset($f[$minKey]) && $f[$minKey] !== '') {
                $min = (float) $f[$minKey];
                $rows = array_values(array_filter($rows, function ($r) use ($field, $min) {
                    return $r[$field] !== null && $r[$field] >= $min;
                }));
            }
            if (isset($f[$maxKey]) && $f[$maxKey] !== '') {
                $max = (float) $f[$maxKey];
                $rows = array_values(array_filter($rows, function ($r) use ($field, $max) {
                    return $r[$field] !== null && $r[$field] <= $max;
                }));
            }
        }

        $total = count($rows);
        $stats = $this->stats($rows);

        $sort = in_array($f['sort'], ['sno', 'name', 'city', 'hsd', 'pmg'], true) ? $f['sort'] : 'sno';
        $dir  = (strtolower((string) $f['dir']) === 'desc') ? -1 : 1;

        usort($rows, function ($a, $b) use ($sort, $dir) {
            $x = $a[$sort];
            $y = $b[$sort];
            if (is_string($x)) {
                $cmp = strcasecmp($x, (string) $y);
            } else {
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

        return [
            'rows'  => $rows,
            'total' => $total,
            'stats' => $stats,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /** mbstring is not available on every server */
    public static function lower($str)
    {
        return function_exists('mb_strtolower') ? mb_strtolower($str, 'UTF-8') : strtolower($str);
    }

    private function stats(array $rows)
    {
        $pick = function ($field) use ($rows) {
            $vals = [];
            foreach ($rows as $r) {
                if ($r[$field] !== null) {
                    $vals[] = $r[$field];
                }
            }
            if (!$vals) {
                return ['min' => null, 'max' => null, 'avg' => null];
            }
            return [
                'min' => round(min($vals), 2),
                'max' => round(max($vals), 2),
                'avg' => round(array_sum($vals) / count($vals), 2),
            ];
        };

        return [
            'count' => count($rows),
            'hsd'   => $pick('hsd'),
            'pmg'   => $pick('pmg'),
        ];
    }
}
