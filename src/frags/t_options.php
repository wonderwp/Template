<?php

defined('ABSPATH') || exit;

if (!empty($notification)) {
    echo $notification;
}
$request = \WonderWp\Component\HttpFoundation\Request::getInstance();
$options = !empty($options) ? $options : [];
$defaultFormAttributes = [
    "method"=>"post"
];
if(!isset($formAttributes)){
    $formAttributes = [];
}
$_formAttributes = \WonderWp\Functions\array_merge_recursive_distinct($defaultFormAttributes,$formAttributes);

// D4 (point 6): no text domain = WordPress can never actually translate this string, so the
// call just hid the fact that it stays in whatever language it is written in. Default to
// English, and let the caller override it with an already-translated string.
$submitLabel = isset($submitLabel) && is_string($submitLabel) ? $submitLabel : 'Save';

// TPL-001: a user needs this capability (default edit_pages, matching the capability every
// known WonderWp module already grants its admin menu — see WwpAdminChangerService's
// DEFAULTMODULECAP) and a valid nonce to save. Pass a stricter 'optionsCapability' (e.g.
// 'manage_options') to lock a given page down further.
$optionsCapability = !empty($optionsCapability) ? (string) $optionsCapability : 'edit_pages';
$nonceAction = 'wwp_save_options';
$nonceName   = '_wwp_options_nonce';

/* @var $options array */
$posted = $request->request->all(); // all() never throws on array values, unlike InputBag::get()
if ($request->isMethod('POST') && !empty($posted['saveOptions'])) {
    $nonce = $posted[$nonceName] ?? '';
    if (!current_user_can($optionsCapability) || !is_string($nonce) || !wp_verify_nonce($nonce, $nonceAction)) {
        echo '<div class="notice notice-error"><p>' . esc_html__('Options not saved: you are not allowed to change them, or the page has expired.') . '</p></div>';
    } else {
        foreach ($options as $value) {
            if (empty($value['id']) || empty($value['type'])) {
                continue;
            }
            $raw = $posted[$value['id']] ?? null;
            if ($raw !== null && !is_scalar($raw)) {
                continue;
            }
            switch ($value['type']) {
                case 'checkbox':
                    $new = $raw ? 'true' : '';
                    break;
                case 'select':
                case 'radio':
                    if ($raw === null || !array_key_exists((string) $raw, (array) ($value['options'] ?? []))) {
                        continue 2;
                    }
                    $new = (string) $raw;
                    break;
                case 'password':
                    if ($raw === null || $raw === '') {
                        continue 2; // empty field = keep the stored secret (TPL-003)
                    }
                    $new = (string) $raw;
                    break;
                case 'text':
                case 'textarea':
                    if ($raw === null) {
                        continue 2; // field absent from the POST: do not wipe the option
                    }
                    $new = $value['type'] === 'text' ? sanitize_text_field((string) $raw) : sanitize_textarea_field((string) $raw);
                    break;
                default:
                    continue 2;
            }
            if (isset($value['sanitize']) && is_callable($value['sanitize'])) {
                $new = call_user_func($value['sanitize'], (string) $raw);
            }
            update_option($value['id'], $new);
        }
    }
}

?>
<div class="options-wrap">
    <form <?php echo \WonderWp\Functions\paramsToHtml($_formAttributes) ?>>

        <table class="form-table">
            <?php
            foreach ($options as $value) {

                // TPL-002: every value printed below is escaped, since it may come from any user
                // able to save this page (or, for $current, from the developer's own 'std').
                $id      = (string) ($value['id'] ?? '');
                $stored  = get_option($id, '');
                $current = ($stored !== '' && $stored !== false) ? (string) $stored : (string) ($value['std'] ?? '');

                switch ($value['type']) {
            case 'password' :
            case 'text':
                ?>
                <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($value['name'] ?? ''); ?></label></th>
                <td>
                    <input name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>"
                           type="<?php echo esc_attr($value['type']); ?>"
                           value="<?php echo $value['type'] === 'password' ? '' : esc_attr($current); ?>"/>
                    <span class="description"><?php echo wp_kses_post($value['desc'] ?? ''); ?></span>
                </td>
                </tr><?php
                break;

            case 'select':
                ?>
                <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($value['name'] ?? ''); ?></label></th>
                <td>
                    <select name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>" <?php if (!empty($value['attributes'])) {
                        echo \WonderWp\Functions\paramsToHtml($value['attributes']);
                    } ?>>
                        <?php foreach ($value['options'] as $val => $option) { ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($current, (string) $val); ?>><?php echo esc_html($option); ?></option>
                        <?php } ?>
                    </select>
                </td>
                </tr><?php
                break;

            case 'textarea':
                $ta_options = $value['options'];
                ?>
                <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($value['name'] ?? ''); ?></label></th>
                <td>
                    <textarea name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>"
                              cols="<?php echo (int) ($ta_options['cols'] ?? 40); ?>" rows="<?php echo (int) ($ta_options['rows'] ?? 5); ?>"><?php
                        echo esc_textarea($current); ?></textarea>
                    <span class="description"><?php echo wp_kses_post($value['desc'] ?? ''); ?></span>
                </td>
                </tr><?php
                break;

            case 'title':
            ?></table>
        <?php echo '<h3 class="opt-group opt-group-title" data-group="' . esc_attr(sanitize_title($value['desc'])) . '">' . esc_html($value['desc'] ?? '') . '</h3>';
        ?>
        <table class="form-table opt-group" data-group="<?php echo esc_attr(sanitize_title($value['desc'])); ?>">
            <?php
            break;

            case 'radio':
                ?>
                <tr>
                <th scope="row"><?php echo esc_html($value['name'] ?? ''); ?></th>
                <td>
                    <?php foreach ($value['options'] as $key => $option) { ?>
                        <div class="blocRadioSetting">
                            <input type="radio" name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id . $key); ?>"
                                   value="<?php echo esc_attr($key); ?>" <?php checked($current, (string) $key); ?> /><label
                                for="<?php echo esc_attr($id . $key); ?>"><?php echo esc_html($option); ?></label>
                        </div>
                    <?php } ?>
                </td>
                </tr><?php
                break;

            case 'checkbox':
                ?>
                <tr>
                <th scope="row"><?php echo esc_html($value['name'] ?? ''); ?></th>
                <td>
                    <input type="checkbox" name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>"
                           value="true" <?php checked((bool) $stored, true); ?> />
                    <label for="<?php echo esc_attr($id); ?>"><?php echo wp_kses_post($value['desc'] ?? ''); ?></label>
                </td>
                </tr><?php
                break;

            default:

                break;
                }
            }
            ?>
        </table>

        <p class="submit">
            <?php wp_nonce_field($nonceAction, $nonceName); ?>
            <input name="save" type="submit" value="<?php echo esc_attr($submitLabel); ?>" class="button-primary"/>
            <input type="hidden" name="saveOptions" value="true"/>
        </p>
    </form>
</div>
