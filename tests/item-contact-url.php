<?php
/*
 * Folio — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The item page's contact link comes from core's route table, so it keeps the page language;
 * a core without the route helper gets the plain query link.
 *
 * DB-free.  Usage: php tests/item-contact-url.php
 */

define('ABS_PATH', __DIR__);
function osc_base_url($withIndex = false)
{
    return 'http://example.com/' . ($withIndex ? 'index.php' : '');
}
function osc_core_url($name, $args = array())
{
    return 'http://example.com/hi/item/contact/' . $args['id'];
}
require dirname(__DIR__) . '/inc/url.php';

$item  = file_get_contents(dirname(__DIR__) . '/item.php');
$checks = array(
    'the contact link keeps the language' => folio_item_contact_url(7) === 'http://example.com/hi/item/contact/7',
    'the item page uses the helper' => str_contains($item, 'folio_item_contact_url('),
    'the item page builds no query link by hand' => !str_contains($item, 'action=contact'),
);

$failed = 0;
foreach ($checks as $label => $ok) {
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $label . "\n";
    $failed += $ok ? 0 : 1;
}
exit($failed > 0 ? 1 : 0);
