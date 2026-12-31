<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Pure-PHP PDF price-list parser.
 *
 * Server par Python ya koi external library ki zaroorat nahi — sirf zlib
 * (PHP mein by default hoti hai). PDF ke content streams inflate karke
 * text operators (Tm + Tj/TJ) se har word ki x,y position nikaalta hai,
 * phir rows aur columns banata hai.
 *
 * Text-based PDFs ke liye kaam karta hai (jaise Excel se export kiya gaya
 * price list). Scanned / image PDF ke liye nahi — us case mein parser
 * saaf keh dega ke koi row nahi mili.
 */
class PLP_PDF_Parser
{
    /** Column boundaries (PDF points, left edge of each column) */
    private $bounds = [
        'product' => 265,
        'api'     => 337,
        'sku'     => 370,
        'litre'   => 425,
    ];

    private $warnings = [];

    public function warnings()
    {
        return $this->warnings;
    }

    /**
     * @return array ['meta' => [...], 'data' => [...]]
     * @throws Exception
     */
    public function parse($file)
    {
        if (!is_readable($file)) {
            throw new Exception('PDF file padhi nahi ja saki.');
        }

        $raw = file_get_contents($file);
        if (strpos($raw, '%PDF') !== 0) {
            throw new Exception('Ye valid PDF file nahi lag rahi.');
        }

        $words = $this->extract_words($raw);
        if (!$words) {
            throw new Exception(
                'Is PDF se koi text nahi nikal saka. Teen wajuhaat ho sakti hain: '
                . '(1) ye scanned / image-based PDF hai, '
                . '(2) ye lubricants price list nahi hai, ya '
                . '(3) PDF kisi aur software se bana hai jiska format alag hai. '
                . 'Aisi soorat mein purani list Edit karke rows manually update kar lein.'
            );
        }

        return $this->build_rows($words);
    }

    /* ------------------------------------------------------------------ */
    /* Step 1 — PDF se (x, y, text) words nikaalo                          */
    /* ------------------------------------------------------------------ */

    private function extract_words($raw)
    {
        $words = [];
        $page  = 0;
        $offset = 0;

        while (($start = strpos($raw, 'stream', $offset)) !== false) {
            $contentStart = $start + 6;
            if (substr($raw, $contentStart, 2) === "\r\n") {
                $contentStart += 2;
            } elseif (substr($raw, $contentStart, 1) === "\n" || substr($raw, $contentStart, 1) === "\r") {
                $contentStart += 1;
            }

            $end = strpos($raw, 'endstream', $contentStart);
            if ($end === false) {
                break;
            }

            $chunk  = substr($raw, $contentStart, $end - $contentStart);
            $offset = $end + 9;

            $text = @gzuncompress($chunk);
            if ($text === false) {
                $text = @gzinflate($chunk);
            }
            if ($text === false) {
                // Uncompressed stream? Only use it if it looks like page content.
                if (strpos($chunk, 'BT') !== false && strpos($chunk, 'Tf') !== false) {
                    $text = $chunk;
                } else {
                    continue;
                }
            }

            if (strpos($text, 'BT') === false) {
                continue;
            }

            $found = $this->parse_content_stream($text, $page);
            if ($found) {
                $words = array_merge($words, $found);
                $page++;
            }
        }

        return $words;
    }

    private function parse_content_stream($content, $page)
    {
        $words = [];

        // Har text block: "x y Tm" ke baad "[(..)..] TJ" ya "(..) Tj"
        $pattern = '/1\s+0\s+0\s+1\s+(-?[\d.]+)\s+(-?[\d.]+)\s+Tm(.*?)(?:ET|BT)/s';

        if (!preg_match_all($pattern, $content, $blocks, PREG_SET_ORDER)) {
            return $words;
        }

        foreach ($blocks as $b) {
            $x    = (float) $b[1];
            $y    = (float) $b[2];
            $body = $b[3];

            $text = '';

            // [(Pr)-7(o)3(duct)] TJ   — kerning numbers hata kar text jodo
            if (preg_match_all('/\[(.*?)\]\s*TJ/s', $body, $tjs)) {
                foreach ($tjs[1] as $tj) {
                    if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $tj, $parts)) {
                        foreach ($parts[1] as $p) {
                            $text .= $this->unescape($p);
                        }
                    }
                }
            }

            // (Simple text) Tj
            if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)\s*Tj/s', $body, $single)) {
                foreach ($single[1] as $p) {
                    $text .= $this->unescape($p);
                }
            }

            $text = trim($text);
            if ($text === '') {
                continue;
            }

            $words[] = ['page' => $page, 'x' => $x, 'y' => $y, 'text' => $text];
        }

        return $words;
    }

    private function unescape($s)
    {
        $map = [
            '\\n' => "\n", '\\r' => "\r", '\\t' => "\t",
            '\\(' => '(', '\\)' => ')', '\\\\' => '\\',
        ];
        $s = strtr($s, $map);
        // Octal escapes \050 etc.
        $s = preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
            return chr(octdec($m[1]));
        }, $s);
        return $s;
    }

    /* ------------------------------------------------------------------ */
    /* Step 2 — words ko rows / columns mein badlo                         */
    /* ------------------------------------------------------------------ */

    private function build_rows($words)
    {
        // Page, phir y descending (PDF mein y upar se neeche ghatti hai)
        usort($words, function ($a, $b) {
            if ($a['page'] !== $b['page']) {
                return $a['page'] - $b['page'];
            }
            if (abs($a['y'] - $b['y']) > 0.01) {
                return ($a['y'] < $b['y']) ? 1 : -1;
            }
            return ($a['x'] < $b['x']) ? -1 : 1;
        });

        // Lines banao (3pt tolerance)
        $lines = [];
        foreach ($words as $w) {
            $n = count($lines);
            if ($n && $lines[$n - 1]['page'] === $w['page'] && abs($lines[$n - 1]['y'] - $w['y']) <= 3) {
                $lines[$n - 1]['words'][] = $w;
            } else {
                $lines[] = ['page' => $w['page'], 'y' => $w['y'], 'words' => [$w]];
            }
        }

        $rows      = [];
        $category  = '';
        $effective = '';
        $note      = '';
        $title     = 'Retail Price List';
        $seen      = [];

        foreach ($lines as $line) {
            $ws = $line['words'];
            usort($ws, function ($a, $b) {
                return ($a['x'] < $b['x']) ? -1 : 1;
            });

            $flat = trim(preg_replace('/\s+/', ' ', implode(' ', wp_list_pluck($ws, 'text'))));
            if ($flat === '') {
                continue;
            }

            // Header / footer lines
            if (stripos($flat, 'Retail Price List') === 0) {
                $title = $flat;
                continue;
            }
            if (stripos($flat, 'Effective') === 0) {
                $effective = trim(substr($flat, strlen('Effective')));
                continue;
            }
            if (stripos($flat, 'Product') === 0 || stripos($flat, 'Price/Litre') !== false
                || preg_match('/^Retail( Price\/Pack)?$/i', $flat) || stripos($flat, 'SKU') === 0) {
                continue;
            }
            if (substr($flat, 0, 1) === '-') {
                $note = trim(ltrim($flat, '- '));
                continue;
            }

            // Columns
            $cols = ['product' => [], 'api' => [], 'sku' => [], 'litre' => [], 'pack' => []];
            foreach ($ws as $w) {
                $x = $w['x'];
                if ($x < $this->bounds['product']) {
                    $cols['product'][] = $w['text'];
                } elseif ($x < $this->bounds['api']) {
                    $cols['api'][] = $w['text'];
                } elseif ($x < $this->bounds['sku']) {
                    $cols['sku'][] = $w['text'];
                } elseif ($x < $this->bounds['litre']) {
                    $cols['litre'][] = $w['text'];
                } else {
                    $cols['pack'][] = $w['text'];
                }
            }

            $sku   = $this->num(implode('', $cols['sku']));
            $litre = $this->num(implode('', $cols['litre']));
            $pack  = $this->num(implode('', $cols['pack']));

            // Category banner — koi price nahi
            if ($litre === null && $pack === null) {
                if (!preg_match('/\d+\.\d\d/', $flat)) {
                    $category = $flat;
                }
                continue;
            }

            $product = trim(preg_replace('/\s+/', ' ', implode(' ', $cols['product'])));
            if ($product === '') {
                continue;
            }

            // Overlapping text layers se duplicate rows hata do
            $key = $product . '|' . $sku . '|' . $litre . '|' . $pack;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $rows[] = [
                'id'          => count($rows) + 1,
                'category'    => $category,
                'product'     => $product,
                'api'         => trim(preg_replace('/\s+/', ' ', implode(' ', $cols['api']))),
                'sku'         => $sku,
                'price_litre' => $litre,
                'price_pack'  => $pack,
            ];
        }

        if (!$rows) {
            throw new Exception(
                'PDF mein koi price row nahi mili. Layout shayad alag hai — '
                . 'rows manually add karein ya purana format istemaal karein.'
            );
        }

        // Sanity checks — parse ke baad admin ko batane ke liye
        foreach ($rows as $r) {
            if ($r['sku'] !== null && $r['price_litre'] !== null && $r['price_pack'] !== null) {
                $expected = $r['sku'] * $r['price_litre'];
                if ($expected > 0 && abs($expected - $r['price_pack']) / $expected > 0.05) {
                    $this->warnings[] = sprintf(
                        '%s (%s L): pack price %s hai, lekin %s × %s = %s banta hai — check kar lein.',
                        $r['product'], $this->fmt($r['sku']),
                        number_format($r['price_pack'], 2),
                        $this->fmt($r['sku']), number_format($r['price_litre'], 2),
                        number_format($expected, 2)
                    );
                }
            }
        }

        return [
            'meta' => [
                'company'         => 'Puma Lubricants',
                'title'           => $title,
                'effective_label' => $effective,
                'currency'        => 'PKR',
                'note'            => $note,
                'total'           => count($rows),
            ],
            'data' => $rows,
        ];
    }

    private function num($s)
    {
        $s = trim(str_replace([',', ' '], '', $s));
        return preg_match('/^\d+(?:\.\d+)?$/', $s) ? (float) $s : null;
    }

    private function fmt($n)
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    }
}
