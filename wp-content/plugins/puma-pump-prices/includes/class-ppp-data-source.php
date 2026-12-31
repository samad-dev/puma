<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Every data source (bundled file, REST API, database) implements this contract.
 * The repository does not care where the data came from.
 */
interface PPP_Data_Source
{
    /** All rows, each with: sno, code, name, address, city, hsd, pmg */
    public function all();

    /** Dataset information: company, effective date, currency and so on */
    public function meta();

    /**
     * If the source can filter, sort and paginate on its own, return
     * ['rows' => [...], 'total' => int]. Otherwise return null and the
     * repository will do the work in PHP.
     */
    public function query(array $filters);
}
