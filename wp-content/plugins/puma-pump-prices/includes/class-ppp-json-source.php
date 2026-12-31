<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Reads from the bundled JSON file (data/pumps.json). This is the default source.
 */
class PPP_Json_Source implements PPP_Data_Source
{
    private $settings;
    private $payload = null;

    public function __construct(array $settings)
    {
        $this->settings = $settings;
    }

    private function load()
    {
        if ($this->payload !== null) {
            return $this->payload;
        }

        $file = $this->settings['json_file'];
        if (!is_readable($file)) {
            throw new Exception('Data file not found: ' . $file);
        }

        $json = json_decode(file_get_contents($file), true);
        if (!is_array($json)) {
            throw new Exception('The data file does not contain valid JSON.');
        }

        $this->payload = [
            'meta' => isset($json['meta']) ? $json['meta'] : [],
            'data' => isset($json['data']) ? $json['data'] : $json,
        ];

        return $this->payload;
    }

    public function all()
    {
        $rows = $this->load()['data'];
        $out  = [];

        foreach ($rows as $i => $r) {
            $out[] = [
                'sno'     => isset($r['sno']) ? (int) $r['sno'] : ($i + 1),
                'code'    => isset($r['code']) ? trim($r['code']) : '',
                'name'    => isset($r['name']) ? trim($r['name']) : '',
                'address' => isset($r['address']) ? trim($r['address']) : '',
                'city'    => isset($r['city']) ? trim($r['city']) : '',
                'hsd'     => isset($r['hsd']) ? (float) $r['hsd'] : null,
                'pmg'     => isset($r['pmg']) ? (float) $r['pmg'] : null,
            ];
        }

        return $out;
    }

    public function meta()
    {
        $meta = $this->load()['meta'];
        $meta['source_type'] = 'json';
        return $meta;
    }

    /** The bundled file cannot filter server-side. */
    public function query(array $filters)
    {
        return null;
    }
}
