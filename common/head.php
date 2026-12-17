<?php
/*
 * Folio — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Contents of <head>. Included by common/header.php.
 */

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

$folio_on_search = osc_is_search_page();

// Readers get the current search's feed on a results page, the site-wide one
// everywhere else. Core serves RSS on the search route when sFeed=rss.
$folio_feed = $folio_on_search
    ? osc_update_search_url(array('sFeed' => 'rss'))
    : osc_search_url(array('sFeed' => 'rss'));
?>
<?php // Charset, viewport, title, description, keywords, canonical, and every
      // enqueued style and script -- this theme and every plugin. ?>
<?php osc_head(); ?>
<?php echo folio_brand_style(); ?>
<meta name="theme-color" content="<?php echo osc_esc_html(folio_brand_color()); ?>">

<link rel="alternate" type="application/rss+xml"
      title="<?php echo osc_esc_html($folio_on_search ? __('Search results', 'folio') : __('Latest listings', 'folio')); ?>"
      href="<?php echo osc_esc_html($folio_feed); ?>">
