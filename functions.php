<?php
/*
 * Folio — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

define('FOLIO_VERSION', '0.9.0');

/** Kept in step with the --navy token default at the top of style.css. */
define('FOLIO_DEFAULT_NAVY', '#1b2c5e');

require_once __DIR__ . '/inc/url.php';
require_once __DIR__ . '/inc/text.php';

/**
 * Where core should open and close a page it owns itself -- the account-delete
 * confirmation, the credits pages. Without this, core probes for header.php +
 * footer.php and then common/header.php + common/footer.php; Folio declares the
 * pair outright so the resolution never depends on where the files happen to sit.
 */
osc_add_theme_support('chrome', array(
    'header' => 'common/header.php',
    'footer' => 'common/footer.php',
));

/**
 * Core owns the document head: charset, viewport, title, description, keywords
 * and canonical all come from osc_head(), so a page core renders itself is
 * described as well as one of this theme's own.
 *
 * The feed link is the exception. Core's is titled after the site; this theme
 * names the current search on a results page, which is what a reader subscribing
 * from there expects to get.
 */
osc_add_theme_support('head', array(
    'feed'  => false,
    'image' => static function () {
        $logo = (string) osc_settings_image_url('folio', 'logo');

        return preg_match('/\.svg$/i', (string) parse_url($logo, PHP_URL_PATH)) ? '' : $logo;
    },
));

/**
 * Folio styles core's own pages and the comments block in style.css, so core's
 * stylesheets are not printed. Cores before 7.1 ignore this and print them.
 */
osc_add_theme_support('core-styles', false);

/**
 * The two places this theme renders widgets, named for the admin screen that
 * places them. Declared on `init` rather than at load: the labels are
 * translated, and the translation layer is initialised after a theme's
 * functions.php has already been required.
 */
function folio_widget_locations(): void
{
    osc_add_theme_support('widget_locations', array(
        'header' => array(
            'label'       => __('Masthead', 'folio'),
            'description' => __('Below the navigation, inside the navy band.', 'folio'),
        ),
        'footer' => array(
            'label'       => __('Colophon', 'folio'),
            'description' => __('In the footer, above the copyright line.', 'folio'),
        ),
    ));
}

osc_add_hook('init', 'folio_widget_locations');

/**
 * One widget zone. Rendered into a buffer first so a zone holding nothing --
 * which is every zone on most sites -- emits no wrapper at all, rather than an
 * empty block with padding and a rule above it.
 */
function folio_widget_zone(string $location, string $class): void
{
    ob_start();
    osc_show_widgets($location);
    $html = trim((string) ob_get_clean());

    if ($html === '') {
        return;
    }

    echo '<div class="' . osc_esc_html($class) . '">' . $html . '</div>';
}

/**
 * Appearance settings: a logo, a brand colour, and a footer note. Declared
 * only in the admin -- the front end reads the saved values straight from
 * their preferences instead, through folio_setting() below.
 *
 * Registered on 'init' like folio_widget_locations() above, because the
 * labels are translated and translation is not ready when functions.php loads.
 */
function folio_register_settings(): void
{
    if (!defined('OC_ADMIN') || OC_ADMIN !== true) {
        return;
    }

    (new \mindstellar\admin\ui\FormSpec('folio'))
        ->title(__('Folio', 'folio'))
        ->menu('appearance')
        ->image(
            'logo',
            __('Logo', 'folio'),
            __('Shown in the masthead instead of the site name. A transparent PNG fits best.', 'folio')
        )
        ->color(
            'brand_color',
            __('Brand colour', 'folio'),
            __('Replaces the navy the masthead and footer are painted in. Leave it as the default to change nothing.', 'folio')
        )
            ->default(FOLIO_DEFAULT_NAVY)
            ->set('pattern', '/^#[0-9a-fA-F]{6}$/')
        ->text(
            'footer_note',
            __('Footer note', 'folio'),
            __('A short line shown in the colophon above the copyright. Leave empty to omit it.', 'folio')
        )
            ->translate()
        ->register();
}

osc_add_hook('init', 'folio_register_settings');

/**
 * A saved appearance setting, or $default when nothing is stored.
 *
 * osc_settings_value() answers null on the front end, where the settings page
 * is never registered (see folio_register_settings() above), so this reads
 * the preference it writes to directly instead. The footer note is one value
 * per language and is read by folio_text_setting().
 *
 * @param string $name
 * @param mixed  $default
 *
 * @return mixed
 */
function folio_setting(string $name, $default = '')
{
    $value = osc_get_preference($name, 'folio');

    return $value === null || $value === '' ? $default : $value;
}

/**
 * The saved brand colour as a #rrggbb hex, or the default navy when nothing
 * valid is stored.
 */
function folio_brand_color(): string
{
    $color = (string) folio_setting('brand_color', FOLIO_DEFAULT_NAVY);

    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : FOLIO_DEFAULT_NAVY;
}

/**
 * The inline <style> overriding the navy tokens with the saved brand colour,
 * or '' when nothing is saved, the value is the default navy, or it is not a
 * valid #rrggbb hex -- so nothing unvalidated ever reaches the page.
 *
 * The dependent tokens are derived with color-mix() rather than stored as
 * settings of their own, so one colour choice stays in step with itself in
 * both light and dark mode.
 */
function folio_brand_style(): string
{
    $color = folio_brand_color();

    if (strcasecmp($color, FOLIO_DEFAULT_NAVY) === 0) {
        return '';
    }

    $hex = osc_esc_html($color);

    return '<style>:root{'
        . '--navy:' . $hex . ';'
        . '--navy-deep:color-mix(in srgb,' . $hex . ' 78%,black);'
        . '--navy-line:color-mix(in srgb,' . $hex . ' 62%,white);'
        . '--navy-tint:light-dark(color-mix(in srgb,' . $hex . ' 12%,white),color-mix(in srgb,' . $hex . ' 30%,black));'
        . '--navy-ink:light-dark(' . $hex . ',color-mix(in srgb,' . $hex . ' 35%,white));'
        . '}</style>' . "\n";
}

/**
 * One stylesheet. Registered under an id so a plugin can depend on it, and
 * cache-busted by file mtime rather than the theme version, so an edit during
 * development is picked up without a version bump.
 */
function folio_enqueue(): void
{
    osc_enqueue_style('folio', osc_asset_url_versioned(osc_current_web_theme_url('style.css')));
}

osc_add_hook('header', 'folio_enqueue', 5);

/**
 * The item's price as markup: the figure and the currency in separate spans so
 * the stylesheet can weight them apart. Core renders a whole formatted string
 * ("940 Dollar US$") and the currency name can be long enough to outshout the
 * number, so the symbol is located inside core's own output rather than
 * reassembled here -- locale order, separators and decimals stay core's.
 *
 * "Check with seller" and "Free" have no figure, so they come back as a note.
 */
function folio_price_html(): string
{
    $formatted = osc_item_formatted_price();
    $price     = osc_item_price();

    if ($price === null || (float) $price === 0.0) {
        return '<span class="price-note">' . osc_esc_html($formatted) . '</span>';
    }

    $out    = osc_esc_html($formatted);
    $symbol = osc_esc_html(osc_item_currency_symbol());

    if ($symbol !== '') {
        $at = strpos($out, $symbol);
        if ($at !== false) {
            $out = substr_replace($out, '<span class="cur">' . $symbol . '</span>', $at, strlen($symbol));
        }
    }

    return '<span class="amount">' . $out . '</span>';
}

/**
 * The searched category as one integer, or 0.
 *
 * Core returns this as an array of ids on a category route and as a string
 * elsewhere, and `(int)` on a non-empty array is 1 -- so every place that casts
 * it where it is used silently rewrites the search into category 1. It is
 * normalised here and read nowhere else in its raw form. A theme reading this
 * value has to do the same.
 */
function folio_search_category_id(): int
{
    $raw = osc_search_category_id();

    return is_array($raw) ? (int) reset($raw) : (int) $raw;
}

/**
 * The whole catalogue, with nothing narrowing it.
 *
 * Not osc_search_show_all_url(): despite the name that one is
 * osc_update_search_url(), which merges into the current request and so keeps
 * every parameter it was meant to drop. On a results page it returns the page
 * the visitor is already on -- which made "Show everything" on a zero-result
 * page a link back to the zero result. osc_search_url() builds from the params
 * it is given and nothing else.
 */
function folio_browse_all_url(): string
{
    return osc_search_url(array('page' => 'search'));
}

/** Core's Messages link with its unread badge, or '' when core has no messaging. */
function folio_messaging_link(): string
{
    return function_exists('osc_messaging_link') ? osc_messaging_link() : '';
}

/** Whether the contact form on the current listing sends a message instead of an e-mail. */
function folio_item_uses_messaging(): bool
{
    return function_exists('osc_item_contact_form') && osc_item_uses_messaging();
}

/**
 * The shelf marks above a category, root first, as [id, name, url] rows.
 *
 * A listing's breadcrumb named its own category and nothing above it, so
 * "Cell Phones - Accessories" was a step back to a shelf whose parent aisle the
 * visitor could not see, let alone climb to. The walk is bounded rather than
 * trusting the data to be acyclic: a category that is its own ancestor would
 * otherwise hang the page.
 */
function folio_category_trail(int $id): array
{
    $trail = array();
    $seen  = array();

    while ($id > 0 && count($trail) < 10 && !isset($seen[$id])) {
        $seen[$id] = true;
        $row       = osc_get_category('id', $id);

        if (!is_array($row) || !isset($row['s_name'])) {
            break;
        }

        array_unshift($trail, array(
            'id'   => $id,
            'name' => $row['s_name'],
            'url'  => osc_search_url(array('sCategory' => $id)),
        ));

        $id = (int) ($row['fk_i_parent_id'] ?? 0);
    }

    return $trail;
}

/**
 * ISO date for a <time datetime>, from whatever core hands back.
 */
function folio_iso_date(?string $date): string
{
    $stamp = $date === null || $date === '' ? false : strtotime($date);

    return $stamp === false ? '' : date('Y-m-d', $stamp);
}

/**
 * The "Full width" page template: the theme's own page.php without the narrow reading column.
 * The id is shared by our themes, so a page keeps the template when the site changes theme.
 */
function folio_page_templates(): void
{
    if (function_exists('osc_register_page_template')) {
        osc_register_page_template('theme.full_width', array(
            'label'       => __('Full width', 'folio'),
            'description' => __('The page uses the whole width of the content area.', 'folio'),
            'render'      => 'page.php',
        ));
    }
}

osc_add_hook('init', 'folio_page_templates');

/** Names the menu places the theme shows in Appearance > Menus. Older cores have no menus. */
function folio_menu_places(): void
{
    if (function_exists('osc_menu')) {
        osc_add_theme_support('menus', array(
            'main'   => array('label' => __('Masthead', 'folio'), 'depth' => 1),
            'footer' => array('label' => __('Colophon', 'folio'), 'depth' => 1),
        ));
    }
}

osc_add_hook('init', 'folio_menu_places');

/**
 * The menu the owner saved in Appearance > Menus, or null when there is none (or the core has no menus).
 *
 * @return array{label:string,items:array<int,array<string,mixed>>}|null
 */
function folio_saved_menu(string $id): ?array
{
    if (!function_exists('osc_menu') || !class_exists('mindstellar\\menu\\MenuService')) {
        return null;
    }
    $saved = \mindstellar\menu\MenuService::getInstance()->load($id);
    if ($saved === null) {
        return null;
    }
    $items = array();
    foreach (osc_menu($id) as $item) {
        if (!empty($item['url']) && isset($item['label']) && (string) $item['label'] !== '') {
            $items[] = $item;
        }
    }

    return $items === array() ? null : array('label' => (string) $saved['label'], 'items' => $items);
}

/** A URL reduced to path and sorted query, so two links to the same page compare equal. */
function folio_url_key(string $url): string
{
    $path = rtrim((string) preg_replace('#/index\.php$#', '', (string) parse_url($url, PHP_URL_PATH)), '/');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    ksort($query);

    return $path . '?' . http_build_query($query);
}

/** True when a menu link points at the page being shown. */
function folio_menu_current(string $url): bool
{
    return folio_url_key($url) === folio_url_key((string) ($_SERVER['REQUEST_URI'] ?? '/'));
}

/** Whether the current static page uses the Full width template. */
function folio_is_full_width(): bool
{
    if (!osc_is_static_page()) {
        return false;
    }
    $meta = json_decode((string) osc_static_page_field('s_meta'), true);

    return is_array($meta) && ($meta['template'] ?? '') === 'theme.full_width';
}

osc_add_filter('body_class', static function ($classes) {
    if (folio_is_full_width()) {
        $classes[] = 'layout-full-width';
    }

    return $classes;
});
