<?php
/**
 * Shortcode output. Variables available: $atts, $s, $meta, $cities
 */
if (!defined('ABSPATH')) {
    exit;
}

// API mode supplies a formatted label; the bundled file supplies a raw date
if (!empty($meta['effective_label'])) {
    $effLabel = $meta['effective_label'];
} else {
    $effective = isset($meta['effective_from']) ? $meta['effective_from'] : '';
    $effLabel  = $effective ? date_i18n('j F Y', strtotime($effective)) : '';
}

$isLive    = (($meta['source_type'] ?? '') === 'api') && empty($meta['stale']);
$showStats = ($atts['show_stats'] !== 'no');
$showTitle = ($atts['show_title'] !== 'no');
?>
<div class="ppp-app" id="ppp-app">

    <?php if ($showTitle): ?>
        <div class="ppp-head">
            <div class="ppp-brand">
                <span class="ppp-mark" aria-hidden="true"></span>
                <div>
                    <h2 class="ppp-title"><?php echo esc_html($atts['title']); ?></h2>
                    <p class="ppp-sub"><?php echo esc_html($atts['subtitle']); ?></p>
                </div>
            </div>
            <?php if ($effLabel): ?>
                <dl class="ppp-eff">
                    <dt><?php echo $isLive ? 'Prices As Of' : 'Effective From'; ?></dt>
                    <dd>
                        <?php echo esc_html($effLabel); ?>
                        <?php if ($isLive): ?><span class="ppp-live" title="Live from Puma">LIVE</span><?php endif; ?>
                    </dd>
                    <dt>Unit</dt>
                    <dd>Rs / Litre</dd>
                </dl>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($showStats): ?>
        <div class="ppp-stats">
            <div class="ppp-stat ppp-stat--count">
                <span class="ppp-stat-label">Stations Shown</span>
                <strong class="ppp-stat-value" data-stat="count">—</strong>
            </div>
            <div class="ppp-stat ppp-stat--hsd">
                <span class="ppp-stat-label">HSD <em>Low / Avg / High</em></span>
                <strong class="ppp-stat-value">
                    <span data-stat="hsd-min">—</span><i>/</i><span data-stat="hsd-avg">—</span><i>/</i><span data-stat="hsd-max">—</span>
                </strong>
            </div>
            <div class="ppp-stat ppp-stat--pmg">
                <span class="ppp-stat-label">PMG <em>Low / Avg / High</em></span>
                <strong class="ppp-stat-value">
                    <span data-stat="pmg-min">—</span><i>/</i><span data-stat="pmg-avg">—</span><i>/</i><span data-stat="pmg-max">—</span>
                </strong>
            </div>
        </div>
    <?php endif; ?>

    <div class="ppp-toolbar">
        <div class="ppp-field ppp-field--search">
            <label for="ppp-q">Search</label>
            <input type="search" id="ppp-q" data-ppp="search" autocomplete="off"
                   placeholder="Station name, address, city or serial number...">
        </div>

        <div class="ppp-field">
            <label for="ppp-city">City</label>
            <select id="ppp-city" data-ppp="city">
                <option value="">All cities (<?php echo count($cities); ?>)</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?php echo esc_attr($c); ?>"
                        <?php selected(strtolower($atts['city']), strtolower($c)); ?>>
                        <?php echo esc_html($c); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="ppp-field">
            <label>HSD range (Rs)</label>
            <div class="ppp-range">
                <input type="number" step="0.01" inputmode="decimal" placeholder="min" data-ppp="min_hsd">
                <span>–</span>
                <input type="number" step="0.01" inputmode="decimal" placeholder="max" data-ppp="max_hsd">
            </div>
        </div>

        <div class="ppp-field">
            <label>PMG range (Rs)</label>
            <div class="ppp-range">
                <input type="number" step="0.01" inputmode="decimal" placeholder="min" data-ppp="min_pmg">
                <span>–</span>
                <input type="number" step="0.01" inputmode="decimal" placeholder="max" data-ppp="max_pmg">
            </div>
        </div>

        <div class="ppp-field ppp-field--small">
            <label for="ppp-per">Rows</label>
            <select id="ppp-per" data-ppp="per_page">
                <option value="25" <?php selected((int) $atts['per_page'], 25); ?>>25</option>
                <option value="50" <?php selected((int) $atts['per_page'], 50); ?>>50</option>
                <option value="100" <?php selected((int) $atts['per_page'], 100); ?>>100</option>
                <option value="0">All</option>
            </select>
        </div>

        <div class="ppp-field ppp-field--actions">
            <button type="button" class="ppp-btn ppp-btn--ghost" data-ppp="reset">Reset</button>
            <a href="#" class="ppp-btn ppp-btn--solid" data-ppp="export">Export CSV</a>
        </div>
    </div>

    <p class="ppp-resultline" data-ppp="count">Loading…</p>

    <div class="ppp-tablewrap">
        <table class="ppp-table">
            <thead>
            <tr>
                <th class="ppp-c-sno" data-sort="sno" aria-sort="ascending"><button type="button">#</button></th>
                <th data-sort="name"><button type="button">Customer Name</button></th>
                <th class="ppp-c-addr">Address</th>
                <th data-sort="city"><button type="button">City</button></th>
                <th class="ppp-c-num" data-sort="hsd"><button type="button">HSD</button></th>
                <th class="ppp-c-num" data-sort="pmg"><button type="button">PMG</button></th>
            </tr>
            </thead>
            <tbody data-ppp="rows">
            <tr><td colspan="6" class="ppp-empty">Loading data…</td></tr>
            </tbody>
        </table>
    </div>

    <nav class="ppp-pager" data-ppp="pager" aria-label="Pagination"></nav>
</div>
