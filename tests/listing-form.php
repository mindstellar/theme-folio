<?php
/*
 * Folio — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Folio's real item-post.php on real Shopclass core: one call prints core's groups with their legends; labels, Required
 * marks, order, widths and help come from core's saved field settings, a field set Off prints nothing, and the theme
 * prints no label or heading of its own except Category.
 * Needs a scratch database (core's test helpers).
 * Usage:  SHOPCLASS_CORE=/path/to/shopclass/ php tests/listing-form.php
 */

$root = dirname(__DIR__);
$fail = [];
$pin  = static function (string $what, $want, $got) use (&$fail): void {
    if ($want !== $got) {
        $fail[] = $what . "\n    want " . json_encode($want) . "\n    got  " . json_encode($got);
    }
};
$run = static function (array $case = []) use ($root): string {
    $cmd = [PHP_BINARY, $root . '/tests/lib/listing-form-run.php', json_encode($case)];
    $out = (string) shell_exec(implode(' ', array_map('escapeshellarg', $cmd)) . ' 2>&1');
    $r   = json_decode(substr($out, (int) strpos($out, '{"html"')), true);
    if (!is_array($r)) {
        fwrite(STDERR, "FAIL\n  the page run crashed:\n" . $out . "\n");
        exit(1);
    }

    return $r['html'];
};
$order  = static function (string $html): array {
    preg_match_all('/class="oe-item-field oe-item-field--([a-z_]+)/', $html, $m);

    return $m[1];
};
$legends = static function (string $html): array {
    preg_match_all('#<fieldset class="oe-item-form__group oe-item-form__group--[a-z]+"><legend class="oe-item-form__legend">([^<]*)</legend>#', $html, $m);

    return $m[1];
};
$labels = static function (string $html): array {
    preg_match_all('#<label class="oe-item-field__label"[^>]*>([^<]*)#', $html, $m);

    return $m[1];
};

$html = $run();
$pin('the listing form keeps the language once', 1, substr_count($html, 'name=lang value=es'));
$pin('core prints the fields in its order', ['title', 'description', 'price', 'photos', 'location', 'city_area', 'address', 'contact_name', 'contact_email', 'contact_phone'], $order($html));
$pin('core prints the three groups with their legends', ['General information', 'Listing location', 'Your contact information'], $legends($html));
$pin('the theme prints no heading of its own in the form', 0, preg_match_all('#<h[2-6]#', explode('id="item-post"', $html)[1] ?? ''));
$pin('labels come from core', ['Title', 'Description', 'Price'], array_slice($labels($html), 0, 3));
preg_match_all('#<label(?![^>]*(?:oe-item-field|osc-uploader))[^>]*>(.*?)</label>#s', $html, $own);
$pin('the only label the theme prints is Category', ['Category'], array_map('strip_tags', $own[1]));
$pin('wrappers carry the theme class', true, str_contains($html, 'oe-item-field--title oe-item-field--full field"'));
$pin('Title is Required, Price is not', [true, false], [
    str_contains(explode('oe-item-field--description', $html)[0], 'oe-item-field__req req'),
    str_contains(explode('oe-item-field--photos', explode('oe-item-field--price', $html)[1])[0], 'oe-item-field__req'),
]);
$pin('Price is half width, Title full', [true, true], [
    str_contains($html, 'oe-item-field--price oe-item-field--half'), str_contains($html, 'oe-item-field--title oe-item-field--full'),
]);

$html = $run(['rules' => ['contact_phone' => ['mode' => 'off'], 'price' => ['mode' => 'required', 'width' => 'full']]]);
$pin('a field set Off prints no label and no input', [false, false], [str_contains($html, 'oe-item-field--contact_phone'), str_contains($html, 'name="contactPhone"')]);
$pin('the other contact fields stay', ['contact_name', 'contact_email'], array_slice($order($html), -2));
$pin('Required follows the mode', true, str_contains(explode('oe-item-field--photos', explode('oe-item-field--price', $html)[1])[0], 'oe-item-field__req req'));
$pin('width follows the setting', true, str_contains($html, 'oe-item-field--price oe-item-field--full'));

$html = $run(['order' => ['description', 'title', 'photos', 'price', 'address', 'location', 'city_area', 'contact_phone', 'contact_name', 'contact_email']]);
$pin('a saved order is followed within each group', ['description', 'title', 'photos', 'price', 'address', 'location', 'city_area', 'contact_phone', 'contact_name', 'contact_email'], $order($html));

$html = $run(['logged' => true, 'rules' => ['contact_phone' => ['mode' => 'off'], 'address' => ['mode' => 'off']]]);
$pin('a group with nothing to ask is left out, legend and all', ['General information', 'Listing location'], $legends($html));
$pin('Address set Off is not printed', false, str_contains($html, 'name="address"'));

$html = $run(['words' => ['title' => ['label' => 'Headline'], 'description' => ['help' => 'Say what it is.']]]);
$pin('the saved label replaces the default', ['Headline', 'Description'], array_slice($labels($html), 0, 2));
$pin('the help line is printed', true, str_contains($html, 'id="descriptionen_US-help">Say what it is.'));

$keys = ['captchaProvider' => 'turnstile', 'turnstileSiteKey' => 'site', 'turnstileSecretKey' => 'secret'];
$pin('the captcha shows only when core asks for it on a new listing', [true, false], [
    str_contains($run(['prefs' => $keys + ['enabled_recaptcha_items' => '1']]), 'cf-turnstile'), str_contains($run(['prefs' => $keys + ['enabled_recaptcha_items' => '0']]), 'cf-turnstile'),
]);

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "ok\n";
