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

function folio_home_url(): string
{
    return function_exists('osc_home_url') ? osc_home_url() : osc_base_url();
}

function folio_language_field(): string
{
    return function_exists('osc_language_field') ? osc_language_field() : '';
}
