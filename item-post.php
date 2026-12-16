<?php
/*
 * Folio — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Publish and edit share this file; $folio_edit decides which. The fields come
 * from core's ItemForm so the contract stays core's, not the theme's.
 */

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

// Publishing and editing are the same form. Core decides which one this is --
// the action, the hidden fields, which record the location defaults come from --
// so the only thing left here is the wording.
$folio_edit = osc_is_edit_page();

// Core prints the built-in fields in the admin's order, with its words, marks and help.
$folio_args = array('class' => 'field', 'req_class' => 'req', 'hint_class' => 'hint', 'item' => $folio_edit ? osc_item() : null);
// Queued before the header so the place field's scripts print with the page.
osc_enqueue_style('osc-ui-common');
osc_enqueue_script('osc-place-field');

osc_get_header();
?>
<div class="sheet-wide stack">
    <div class="ruled"><h1><?php echo $folio_edit ? osc_esc_html(__('Edit your listing', 'folio')) : osc_esc_html(__('Publish a listing', 'folio')); ?></h1></div>

    <form name="item" action="<?php echo osc_esc_html(osc_base_url(true)); ?>" method="post"
          enctype="multipart/form-data" id="item-post">
        <?php echo folio_language_field(); ?>
        <?php ItemForm::route_hidden(); ?>

        <div class="field">
            <label for="catId"><?php _e('Category', 'folio'); ?></label>
            <?php ItemForm::category_select(); ?>
        </div>

        <?php osc_item_form_fields($folio_args); ?>

        <?php if (osc_recaptcha_items_enabled() && osc_captcha_enabled()) { ?>
            <div class="field"><?php osc_show_captcha('item_post'); ?></div>
        <?php } ?>

        <div class="actions">
            <button class="btn" type="submit"><?php echo $folio_edit
                ? osc_esc_html(__('Save changes', 'folio'))
                : osc_esc_html(osc_item_post_submit_label()); ?></button>
        </div>
    </form>
</div>
<?php osc_get_footer(); ?>
