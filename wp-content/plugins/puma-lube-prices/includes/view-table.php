<?php
/**
 * Shortcode output. Available: $atts, $s, $meta, $categories, $packs
 */
if (!defined('ABSPATH')) {
    exit;
}

$showStats = ($atts['show_stats'] !== 'no');
$showTitle = ($atts['show_title'] !== 'no');
$mode      = in_array($atts['prices'], ['both', 'litre', 'pack'], true) ? $atts['prices'] : 'both';
$showLitre = ($mode !== 'pack');
$showPack  = ($mode !== 'litre');
$colspan   = 3 + (int) $showLitre + (int) $showPack;
$effective = $meta['effective_label'] ?? '';
$note      = $meta['note'] ?? '';
?>
<div class="plp-app" id="plp-app" data-mode="<?php echo esc_attr($mode); ?>">

    <?php if ($showTitle): ?>
        <div class="plp-head">
            <div class="plp-brand">
                <span class="plp-mark" aria-hidden="true"></span>
                <div>
                    <h2 class="plp-title"><?php echo esc_html($atts['title']); ?></h2>
                    <p class="plp-sub"><?php echo esc_html($atts['subtitle']); ?></p>
                </div>
            </div>
            <dl class="plp-eff">
                <?php if ($effective): ?>
                    <dt>Effective</dt>
                    <dd><?php echo esc_html($effective); ?></dd>
                <?php endif; ?>
                <dt>Currency</dt>
                <dd>PKR</dd>
            </dl>
        </div>
    <?php endif; ?>

    <?php if ($showStats): ?>
        <div class="plp-stats">
            <div class="plp-stat plp-stat--count">
                <span class="plp-stat-label">Products Shown</span>
                <strong class="plp-stat-value">
                    <span data-stat="count">—</span>
                    <small data-stat="categories"></small>
                </strong>
            </div>
            <?php if ($showLitre): ?>
                <div class="plp-stat plp-stat--litre">
                    <span class="plp-stat-label">Per Litre <em>Low / Avg / High</em></span>
                    <strong class="plp-stat-value">
                        <span data-stat="litre-min">—</span><i>/</i><span data-stat="litre-avg">—</span><i>/</i><span data-stat="litre-max">—</span>
                    </strong>
                </div>
            <?php endif; ?>
            <?php if ($showPack): ?>
                <div class="plp-stat plp-stat--pack">
                    <span class="plp-stat-label">Per Pack <em>Low / High</em></span>
                    <strong class="plp-stat-value">
                        <span data-stat="pack-min">—</span><i>/</i><span data-stat="pack-max">—</span>
                    </strong>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="plp-toolbar">
        <div class="plp-field plp-field--search">
            <label for="plp-q">Search</label>
            <input type="search" id="plp-q" data-plp="search" autocomplete="off"
                   placeholder="Product, API grade ya pack size…">
        </div>

        <div class="plp-field">
            <label for="plp-cat">Category</label>
            <select id="plp-cat" data-plp="category">
                <option value="">All categories (<?php echo count($categories); ?>)</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo esc_attr($c); ?>"
                        <?php selected(strtolower($atts['category']), strtolower($c)); ?>>
                        <?php echo esc_html($c); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="plp-field">
            <label for="plp-pack">Pack size</label>
            <select id="plp-pack" data-plp="pack">
                <option value="">All sizes</option>
                <?php foreach ($packs as $p): ?>
                    <option value="<?php echo esc_attr($p); ?>">
                        <?php echo esc_html(rtrim(rtrim(number_format((float) $p, 2, '.', ''), '0'), '.')); ?> L
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($showLitre): ?>
            <div class="plp-field">
                <label>Price / litre (Rs)</label>
                <div class="plp-range">
                    <input type="number" step="1" inputmode="decimal" placeholder="min" data-plp="min_litre">
                    <span>–</span>
                    <input type="number" step="1" inputmode="decimal" placeholder="max" data-plp="max_litre">
                </div>
            </div>
        <?php else: ?>
            <div class="plp-field">
                <label>Price / pack (Rs)</label>
                <div class="plp-range">
                    <input type="number" step="1" inputmode="decimal" placeholder="min" data-plp="min_pack">
                    <span>–</span>
                    <input type="number" step="1" inputmode="decimal" placeholder="max" data-plp="max_pack">
                </div>
            </div>
        <?php endif; ?>

        <div class="plp-field plp-field--small">
            <label for="plp-per">Rows</label>
            <select id="plp-per" data-plp="per_page">
                <option value="25" <?php selected((int) $atts['per_page'], 25); ?>>25</option>
                <option value="50" <?php selected((int) $atts['per_page'], 50); ?>>50</option>
                <option value="0">All</option>
            </select>
        </div>

        <div class="plp-field plp-field--actions">
            <button type="button" class="plp-btn plp-btn--ghost" data-plp="reset">Reset</button>
            <a href="#" class="plp-btn plp-btn--solid" data-plp="export">Export CSV</a>
        </div>
    </div>

    <p class="plp-resultline" data-plp="count">Loading…</p>

    <div class="plp-tablewrap">
        <table class="plp-table" data-colspan="<?php echo (int) $colspan; ?>">
            <thead>
            <tr>
                <th data-sort="product"><button type="button">Product</button></th>
                <th class="plp-c-api">API</th>
                <th class="plp-c-num" data-sort="sku"><button type="button">Pack</button></th>
                <?php if ($showLitre): ?>
                    <th class="plp-c-num" data-sort="price_litre"><button type="button">Rs / Litre</button></th>
                <?php endif; ?>
                <?php if ($showPack): ?>
                    <th class="plp-c-num" data-sort="price_pack"><button type="button">Rs / Pack</button></th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody data-plp="rows">
            <tr><td colspan="<?php echo (int) $colspan; ?>" class="plp-empty">Loading data…</td></tr>
            </tbody>
        </table>
    </div>

    <nav class="plp-pager" data-plp="pager" aria-label="Pagination"></nav>

    <?php if ($note): ?>
        <p class="plp-note"><?php echo esc_html($note); ?></p>
    <?php endif; ?>
</div>
