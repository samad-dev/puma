=== Puma Lubricants Price List ===
Contributors: brandspark
Tags: price list, lubricants, table, search, filter, pdf
Requires at least: 5.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Searchable lubricants retail price list. Upload the PDF — the plugin reads it.

== Description ==

Shortcode: [puma_lube_prices]

Admin (Lubricant Prices menu):
* Upload a price-list PDF — products, API grade, pack size and both prices are read automatically
* Each upload is saved as a version; make any one LIVE
* Edit any row by hand, add rows, remove rows
* Delete old lists you no longer need
* Price mismatches (per-litre x pack size vs pack price) are flagged on upload

Front end:
* Search across product, API grade and pack size, with highlighting
* Category filter, pack size filter, price range filter
* Sortable columns, pagination, CSV export of the filtered set
* Live stats: lowest / average / highest rate
* Mobile responsive

REST endpoints:
* /wp-json/puma-lube/v1/list
* /wp-json/puma-lube/v1/export

Future: switch Settings to REST API mode to pull live prices from an external
system instead of uploaded PDFs. No code changes required.

== Shortcode options ==

[puma_lube_prices per_page="50" category="Hydraulic Oil" prices="pack" show_stats="no" show_title="no"]

prices = both | litre | pack

== Changelog ==

= 1.0.0 =
* First release. 41 products, effective 1 June 2026.
