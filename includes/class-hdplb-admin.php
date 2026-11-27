<?php

namespace htrxuan\hdplb;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The "Product Labels" hub tab. The admin_post handlers are the only write paths; each
 * checks manage_woocommerce and a nonce before reading input, and HDPLB_Labels validates
 * every value.
 */
class HDPLB_Admin
{

    const NONCE_SAVE     = 'hdplb_save_label';
    const NONCE_OP       = 'hdplb_label_op';
    const NONCE_SETTINGS = 'hdplb_save_settings';
    const TAB            = 'product-labels';

    private static $instance = null;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        require_once HDPLB_PLUGIN_DIR . 'includes/class-hdplb-hub.php';
        add_filter('hdwebmobile_hub_tabs', array($this, 'register_hub_tabs'));
        add_action('admin_post_hdplb_save_label', array($this, 'handle_save'));
        add_action('admin_post_hdplb_label_op', array($this, 'handle_op'));
        add_action('admin_post_hdplb_save_settings', array($this, 'handle_settings'));
    }

    public function register_hub_tabs($tabs)
    {
        $tabs[self::TAB] = array(
            'label'  => __('Product Labels', 'hdwebmobile-product-labels'),
            'order'  => 171,
            'render' => array($this, 'render_page'),
        );
        return $tabs;
    }

    private static function page_url($args = array())
    {
        return add_query_arg($args, admin_url('admin.php?page=hdwebmobile&tab=' . self::TAB));
    }

    private static function finish($type, $message, $args = array())
    {
        set_transient('hdplb_notice_' . get_current_user_id(), array('type' => $type, 'message' => $message), 60);
        wp_safe_redirect(self::page_url($args));
        exit;
    }

    public function handle_save()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-product-labels'));
        }
        if (!isset($_POST['hdplb_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hdplb_nonce'])), self::NONCE_SAVE)) {
            wp_die(esc_html__('Security check failed. Please try again.', 'hdwebmobile-product-labels'));
        }
        $id    = isset($_POST['label_id']) ? sanitize_key(wp_unslash($_POST['label_id'])) : '';
        $input = array(
            'enabled'    => !empty($_POST['enabled']),
            'in_lists'   => !empty($_POST['in_lists']),
            'on_product' => !empty($_POST['on_product']),
        );
        foreach (array('name', 'type', 'text', 'bg', 'color', 'shape', 'position', 'new_days', 'top_n', 'date_from', 'date_to') as $key) {
            $input[$key] = isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
        }
        foreach (array('categories', 'tags', 'products') as $key) {
            $input[$key] = isset($_POST[$key]) && is_array($_POST[$key]) ? array_map('absint', wp_unslash($_POST[$key])) : array();
        }
        $result = HDPLB_Labels::save($input, $id);
        if (is_wp_error($result)) {
            self::finish('error', $result->get_error_message(), '' !== $id ? array('edit' => $id) : array('add' => 1));
        }
        self::finish('success', __('Label saved.', 'hdwebmobile-product-labels'));
    }

    public function handle_op()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-product-labels'));
        }
        if (!isset($_POST['hdplb_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hdplb_nonce'])), self::NONCE_OP)) {
            wp_die(esc_html__('Security check failed. Please try again.', 'hdwebmobile-product-labels'));
        }
        $id = isset($_POST['label_id']) ? sanitize_key(wp_unslash($_POST['label_id'])) : '';
        $op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : '';
        if (!HDPLB_Labels::get($id)) {
            self::finish('error', __('That label no longer exists.', 'hdwebmobile-product-labels'));
        }
        if ('delete' === $op) {
            HDPLB_Labels::delete($id);
            self::finish('success', __('Label deleted.', 'hdwebmobile-product-labels'));
        }
        if ('toggle' === $op) {
            HDPLB_Labels::toggle($id);
        }
        wp_safe_redirect(self::page_url());
        exit;
    }

    public function handle_settings()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-product-labels'));
        }
        if (!isset($_POST['hdplb_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hdplb_nonce'])), self::NONCE_SETTINGS)) {
            wp_die(esc_html__('Security check failed. Please try again.', 'hdwebmobile-product-labels'));
        }
        update_option(HDPLB_Frontend::SETTINGS, array('replace_wc_sale' => !empty($_POST['replace_wc_sale'])), true);
        self::finish('success', __('Settings saved.', 'hdwebmobile-product-labels'));
    }

    /* ---------- screens ---------- */

    public function render_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-product-labels'));
        }
        $notice = get_transient('hdplb_notice_' . get_current_user_id());
        if ($notice) {
            delete_transient('hdplb_notice_' . get_current_user_id());
            printf('<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', 'error' === $notice['type'] ? 'error' : 'success', esc_html($notice['message']));
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen switches; writes go through nonce-checked admin_post handlers.
        $edit = isset($_GET['edit']) ? sanitize_key(wp_unslash($_GET['edit'])) : '';
        $add  = !empty($_GET['add']);
        // phpcs:enable
        if ($add || ('' !== $edit && HDPLB_Labels::get($edit))) {
            $this->render_form($add ? null : HDPLB_Labels::get($edit));
            return;
        }
        $this->render_list();
    }

    private static function preview($label)
    {
        $text = str_replace('{percent}', '25', $label['text']);
        $radius = array('rounded' => '4px', 'pill' => '999px', 'square' => '0', 'circle' => '50%');
        return sprintf(
            '<span style="display:inline-block;padding:3px 9px;font-weight:700;font-size:12px;text-transform:uppercase;border-radius:%1$s;background:%2$s;color:%3$s;">%4$s</span>',
            esc_attr($radius[$label['shape']]),
            esc_attr($label['bg']),
            esc_attr($label['color']),
            esc_html($text)
        );
    }

    private function op_button($id, $op, $label, $class = 'button button-small', $confirm = '')
    {
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;" <?php echo $confirm ? 'onsubmit="return confirm(' . esc_attr(wp_json_encode($confirm)) . ');"' : ''; ?>>
            <input type="hidden" name="action" value="hdplb_label_op" />
            <input type="hidden" name="label_id" value="<?php echo esc_attr($id); ?>" />
            <input type="hidden" name="op" value="<?php echo esc_attr($op); ?>" />
            <?php wp_nonce_field(self::NONCE_OP, 'hdplb_nonce', false); ?>
            <button type="submit" class="<?php echo esc_attr($class); ?>"><?php echo esc_html($label); ?></button>
        </form>
        <?php
    }

    private function render_list()
    {
        $labels = HDPLB_Labels::all();
        $types  = HDPLB_Labels::type_labels();
        $set    = HDPLB_Frontend::settings();
        ?>
        <p><?php esc_html_e('Labels appear on product images and update by themselves: a sale label shows only while a product is on sale, a "New" label only for recently added products, and so on.', 'hdwebmobile-product-labels'); ?></p>
        <p><a class="button button-primary" href="<?php echo esc_url(self::page_url(array('add' => 1))); ?>"><?php esc_html_e('Add label', 'hdwebmobile-product-labels'); ?></a></p>
        <table class="widefat striped" style="max-width:1000px;">
            <thead><tr>
                <th><?php esc_html_e('Preview', 'hdwebmobile-product-labels'); ?></th>
                <th><?php esc_html_e('Name', 'hdwebmobile-product-labels'); ?></th>
                <th><?php esc_html_e('Shown for', 'hdwebmobile-product-labels'); ?></th>
                <th><?php esc_html_e('Where', 'hdwebmobile-product-labels'); ?></th>
                <th style="width:90px;"><?php esc_html_e('Status', 'hdwebmobile-product-labels'); ?></th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php if (!$labels) : ?>
                <tr><td colspan="6"><?php esc_html_e('No labels yet.', 'hdwebmobile-product-labels'); ?></td></tr>
            <?php endif; ?>
            <?php foreach ($labels as $label) : ?>
                <?php
                $where = array();
                if ($label['in_lists']) {
                    $where[] = __('Shop lists', 'hdwebmobile-product-labels');
                }
                if ($label['on_product']) {
                    $where[] = __('Product page', 'hdwebmobile-product-labels');
                }
                ?>
                <tr>
                    <td><?php echo self::preview($label); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- preview() escapes every value. ?></td>
                    <td><strong><?php echo esc_html($label['name']); ?></strong></td>
                    <td><?php echo esc_html($types[$label['type']]); ?></td>
                    <td><?php echo esc_html(implode(', ', $where) . ' · ' . str_replace('-', ' ', $label['position'])); ?></td>
                    <td><?php $this->op_button($label['id'], 'toggle', $label['enabled'] ? __('Enabled', 'hdwebmobile-product-labels') : __('Disabled', 'hdwebmobile-product-labels'), $label['enabled'] ? 'button button-small button-primary' : 'button button-small'); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="button button-small" href="<?php echo esc_url(self::page_url(array('edit' => $label['id']))); ?>"><?php esc_html_e('Edit', 'hdwebmobile-product-labels'); ?></a>
                        <?php $this->op_button($label['id'], 'delete', __('Delete', 'hdwebmobile-product-labels'), 'button button-small', __('Delete this label?', 'hdwebmobile-product-labels')); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:2em;">
            <input type="hidden" name="action" value="hdplb_save_settings" />
            <?php wp_nonce_field(self::NONCE_SETTINGS, 'hdplb_nonce'); ?>
            <label><input type="checkbox" name="replace_wc_sale" value="1" <?php checked($set['replace_wc_sale']); ?> /> <?php esc_html_e('Hide WooCommerce\'s own "Sale!" badge while an "On sale" label is enabled', 'hdwebmobile-product-labels'); ?></label>
            <?php submit_button(__('Save', 'hdwebmobile-product-labels'), 'secondary', 'submit', false, array('style' => 'margin-left:8px;')); ?>
        </form>
        <?php
    }

    private function multiselect($name, $choices, $selected, $placeholder)
    {
        printf('<select name="%1$s[]" multiple="multiple" class="wc-enhanced-select" style="width:100%%;max-width:520px;" data-placeholder="%2$s">', esc_attr($name), esc_attr($placeholder));
        foreach ($choices as $value => $label) {
            printf('<option value="%1$s" %2$s>%3$s</option>', esc_attr($value), selected(in_array((int) $value, $selected, true), true, false), esc_html($label));
        }
        echo '</select>';
    }

    private function render_form($label)
    {
        wp_enqueue_script('wc-enhanced-select');
        wp_enqueue_style('woocommerce_admin_styles');
        $is_new = null === $label;
        $label  = $is_new ? HDPLB_Labels::defaults() : $label;
        ?>
        <h2><?php echo $is_new ? esc_html__('Add label', 'hdwebmobile-product-labels') : esc_html__('Edit label', 'hdwebmobile-product-labels'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="hdplb_save_label" />
            <input type="hidden" name="label_id" value="<?php echo esc_attr($label['id']); ?>" />
            <?php wp_nonce_field(self::NONCE_SAVE, 'hdplb_nonce'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="hdplb-name"><?php esc_html_e('Name (admin only)', 'hdwebmobile-product-labels'); ?></label></th>
                    <td><input type="text" id="hdplb-name" name="name" class="regular-text" maxlength="80" required value="<?php echo esc_attr($label['name']); ?>" />
                        <label style="margin-left:12px;"><input type="checkbox" name="enabled" value="1" <?php checked($label['enabled']); ?> /> <?php esc_html_e('Enabled', 'hdwebmobile-product-labels'); ?></label></td>
                </tr>
                <tr>
                    <th scope="row"><label for="hdplb-type"><?php esc_html_e('Show it for', 'hdwebmobile-product-labels'); ?></label></th>
                    <td>
                        <select id="hdplb-type" name="type">
                            <?php foreach (HDPLB_Labels::type_labels() as $key => $text) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($label['type'], $key); ?>><?php echo esc_html($text); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p>
                            <label><?php esc_html_e('New arrival: added in the last', 'hdwebmobile-product-labels'); ?> <input type="number" name="new_days" min="1" max="365" value="<?php echo esc_attr($label['new_days']); ?>" style="width:70px;" /> <?php esc_html_e('days', 'hdwebmobile-product-labels'); ?></label>
                            <label style="margin-left:16px;"><?php esc_html_e('Bestseller: top', 'hdwebmobile-product-labels'); ?> <input type="number" name="top_n" min="1" max="100" value="<?php echo esc_attr($label['top_n']); ?>" style="width:70px;" /> <?php esc_html_e('products by sales', 'hdwebmobile-product-labels'); ?></label>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Chosen products, categories or tags', 'hdwebmobile-product-labels'); ?></th>
                    <td>
                        <p class="description"><?php esc_html_e('Only for "Chosen products, categories or tags". A product matching any of them gets the label.', 'hdwebmobile-product-labels'); ?></p>
                        <p><select class="wc-product-search" multiple="multiple" style="width:100%;max-width:520px;" name="products[]" data-placeholder="<?php esc_attr_e('Search for a product…', 'hdwebmobile-product-labels'); ?>" data-action="woocommerce_json_search_products">
                            <?php foreach ($label['products'] as $pid) : ?>
                                <?php $p = wc_get_product($pid); ?>
                                <?php if ($p) : ?>
                                    <option value="<?php echo esc_attr($pid); ?>" selected="selected"><?php echo esc_html(wp_strip_all_tags($p->get_formatted_name())); ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select></p>
                        <p><?php $this->multiselect('categories', HDPLB_Labels::term_choices('product_cat'), $label['categories'], __('Categories', 'hdwebmobile-product-labels')); ?></p>
                        <p><?php $this->multiselect('tags', HDPLB_Labels::term_choices('product_tag'), $label['tags'], __('Tags', 'hdwebmobile-product-labels')); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="hdplb-text"><?php esc_html_e('Label text', 'hdwebmobile-product-labels'); ?></label></th>
                    <td><input type="text" id="hdplb-text" name="text" maxlength="40" value="<?php echo esc_attr($label['text']); ?>" placeholder="<?php echo esc_attr(HDPLB_Labels::default_text($label['type'])); ?>" />
                        <p class="description"><?php esc_html_e('Up to 40 characters. {percent} shows the discount, for example "-{percent}%". Leave empty for the default text.', 'hdwebmobile-product-labels'); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Style', 'hdwebmobile-product-labels'); ?></th>
                    <td>
                        <label><?php esc_html_e('Background', 'hdwebmobile-product-labels'); ?> <input type="color" name="bg" value="<?php echo esc_attr($label['bg']); ?>" /></label>
                        <label style="margin-left:12px;"><?php esc_html_e('Text', 'hdwebmobile-product-labels'); ?> <input type="color" name="color" value="<?php echo esc_attr($label['color']); ?>" /></label>
                        <label style="margin-left:12px;"><?php esc_html_e('Shape', 'hdwebmobile-product-labels'); ?>
                            <select name="shape">
                                <?php foreach (array('rounded' => __('Rounded', 'hdwebmobile-product-labels'), 'pill' => __('Pill', 'hdwebmobile-product-labels'), 'square' => __('Square', 'hdwebmobile-product-labels'), 'circle' => __('Circle', 'hdwebmobile-product-labels')) as $key => $text) : ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($label['shape'], $key); ?>><?php echo esc_html($text); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label style="margin-left:12px;"><?php esc_html_e('Position', 'hdwebmobile-product-labels'); ?>
                            <select name="position">
                                <?php foreach (array('top-left' => __('Top left', 'hdwebmobile-product-labels'), 'top-right' => __('Top right', 'hdwebmobile-product-labels'), 'bottom-left' => __('Bottom left', 'hdwebmobile-product-labels'), 'bottom-right' => __('Bottom right', 'hdwebmobile-product-labels')) as $key => $text) : ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($label['position'], $key); ?>><?php echo esc_html($text); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Show on', 'hdwebmobile-product-labels'); ?></th>
                    <td>
                        <label><input type="checkbox" name="in_lists" value="1" <?php checked($label['in_lists']); ?> /> <?php esc_html_e('Shop and category lists', 'hdwebmobile-product-labels'); ?></label>
                        <label style="margin-left:12px;"><input type="checkbox" name="on_product" value="1" <?php checked($label['on_product']); ?> /> <?php esc_html_e('Product page', 'hdwebmobile-product-labels'); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Schedule (optional)', 'hdwebmobile-product-labels'); ?></th>
                    <td><input type="date" name="date_from" value="<?php echo esc_attr($label['date_from']); ?>" /> – <input type="date" name="date_to" value="<?php echo esc_attr($label['date_to']); ?>" />
                        <p class="description"><?php esc_html_e('Uses your site\'s time zone. Leave empty to always show.', 'hdwebmobile-product-labels'); ?></p></td>
                </tr>
            </table>
            <p>
                <?php submit_button($is_new ? __('Add label', 'hdwebmobile-product-labels') : __('Save label', 'hdwebmobile-product-labels'), 'primary', 'submit', false); ?>
                <a class="button" href="<?php echo esc_url(self::page_url()); ?>"><?php esc_html_e('Cancel', 'hdwebmobile-product-labels'); ?></a>
            </p>
        </form>
        <?php
    }
}
