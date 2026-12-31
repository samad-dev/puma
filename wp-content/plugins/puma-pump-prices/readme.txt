=== Puma Pump Prices ===
Contributors: brandspark
Tags: fuel, prices, table, search, filter, api
Requires at least: 5.6
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later

Searchable HSD & PMG pump price table, from a bundled file or a live API.

== Description ==

Shortcode: [puma_pump_prices]

Two data sources, switchable in Settings -> Pump Prices:

* Bundled file  - data/pumps.json inside the plugin
* Live API      - prices pulled from a REST endpoint on every request (cached)

The live API mode handles two response shapes:

* One row per product (a station sends an HSD row and a PMG row).
  The plugin groups them on the station code into a single table row.
* One row per station, with HSD and PMG as separate fields.

Field names are configurable, so a different API only needs a settings change.

Front end:
* Multi-word search across name, address, city, S.No and station code
* City filter, HSD/PMG price range filters
* Sortable columns, pagination, CSV export of the filtered set
* Live stats: lowest / average / highest rate
* Price date shown in the header, with a LIVE badge in API mode
* Mobile responsive

Reliability:
* Successful API responses are kept as a last-known-good copy. If the API
  later becomes unreachable, the table keeps working from that copy instead
  of showing an error.
* Test connection button reports station count, cities, price date, parse
  warnings and a sample of the rows.

REST endpoints:
* /wp-json/puma-pumps/v1/list
* /wp-json/puma-pumps/v1/cities
* /wp-json/puma-pumps/v1/export

== Shortcode options ==

[puma_pump_prices per_page="50" city="Karachi" show_stats="no" show_title="no"]

== Changelog ==

= 1.2.0 =
* All admin screens, messages and code comments rewritten in English
* Cache guidance updated for once-a-day pricing

= 1.1.0 =
* Live API support with per-product row grouping
* Configurable field mapping for both response shapes
* Test connection and clear cache buttons in Settings
* Last-known-good fallback when the API is unreachable
* Price date and LIVE badge in the table header
* Station code is now searchable
* Decimal comma handled in price values

= 1.0.0 =
* First release - 563 stations, effective 1 February 2026.
