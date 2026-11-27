<?php

namespace htrxuan\hdplb;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Prints labels on product images.
 *
 * Shop lists: inside WooCommerce's Product Image block (block themes) or the classic loop
 * hook. Single product: inside the main gallery image, through WooCommerce's gallery image
 * filter, which block and classic themes both use. Every label text is escaped and every colour is
 * a validated hex value.
 */
final class HDPLB_Frontend
{

    const SETTINGS = 'hdplb_settings';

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
        add_action('wp_enqueue_scripts', array($this, 'enqueue'));

        // Block themes.
        add_filter('render_block_woocommerce/product-image', array($this, 'block_product_image'), 10, 3);
        add_filter('render_block_woocommerce/product-sale-badge', array($this, 'maybe_hide_block_sale_badge'));

        // Classic themes.
        add_action('woocommerce_before_shop_loop_item_title', array($this, 'classic_loop'), 9);

        // Single product, block and classic themes: inside the main gallery image.
        add_filter('woocommerce_single_product_image_thumbnail_html', array($this, 'gallery_main_image'), 20, 2);
        add_filter('woocommerce_sale_flash', array($this, 'maybe_hide_sale_flash'), 20);
    }

    public static function settings()
    {
        $s = get_option(self::SETTINGS, array());
        return array('replace_wc_sale' => is_array($s) && array_key_exists('replace_wc_sale', $s) ? (bool) $s['replace_wc_sale'] : true);
    }

    public function enqueue()
    {
        if (!function_exists('is_woocommerce')) {
            return;
        }
        wp_enqueue_style('hdplb', HDPLB_PLUGIN_URL . 'assets/css/hdplb.css', array(), HDPLB_VERSION);
    }

    /**
     * Labels HTML for one product, or '' when none apply.
     *
     * @param \WC_Product $product
     * @param string      $context 'list' or 'product'
     * @param string      $extra_class
     */
    public static function render($product, $context, $extra_class = '')
    {
        if (!$product instanceof \WC_Product) {
            return '';
        }
        $groups = array();
        foreach (HDPLB_Labels::all() as $label) {
            if (!HDPLB_Labels::applies($label, $product, $context)) {
                continue;
            }
            $text = HDPLB_Labels::text_for($label, $product);
            if ('' === $text) {
                continue;
            }
            $groups[$label['position']][] = sprintf(
                '<span class="hdplb-label hdplb-shape-%1$s" style="background:%2$s;color:%3$s;">%4$s</span>',
                esc_attr($label['shape']),
                esc_attr($label['bg']),
                esc_attr($label['color']),
                esc_html($text)
            );
        }
        if (!$groups) {
            return '';
        }
        $html = '<div class="hdplb-labels ' . esc_attr($extra_class) . '">';
        foreach ($groups as $position => $items) {
            $html .= '<div class="hdplb-pos hdplb-' . esc_attr($position) . '">' . implode('', $items) . '</div>';
        }
        return $html . '</div>';
    }

    private static function is_main_product($product_id)
    {
        return function_exists('is_product') && is_product() && (int) get_queried_object_id() === (int) $product_id;
    }

    /* ---------- block themes ---------- */

    public function block_product_image($content, $block, $instance = null)
    {
        $id = 0;
        if ($instance instanceof \WP_Block && isset($instance->context['postId'])) {
            $id = (int) $instance->context['postId'];
        }
        if (!$id && isset($GLOBALS['product']) && $GLOBALS['product'] instanceof \WC_Product) {
            $id = $GLOBALS['product']->get_id();
        }
        $item = $id ? wc_get_product($id) : null;
        if (!$item) {
            return $content;
        }
        $labels = self::render($item, self::is_main_product($id) ? 'product' : 'list');
        if ('' === $labels) {
            return $content;
        }
        $pos = strrpos($content, '</div>');
        return false === $pos ? $content : substr($content, 0, $pos) . $labels . substr($content, $pos);
    }

    private static function hiding_wc_sale()
    {
        if (!self::settings()['replace_wc_sale']) {
            return false;
        }
        foreach (HDPLB_Labels::all() as $label) {
            if ($label['enabled'] && 'sale' === $label['type']) {
                return true;
            }
        }
        return false;
    }

    public function maybe_hide_block_sale_badge($content)
    {
        return self::hiding_wc_sale() ? '' : $content;
    }

    /* ---------- classic themes ---------- */

    public function classic_loop()
    {
        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            return; // Handled by the Product Image block.
        }
        global $product;
        echo self::render($product, 'list', 'hdplb-classic-loop'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every value it prints.
    }

    /**
     * WooCommerce passes the main image first, then each thumbnail, through this filter;
     * the labels go only into the main image of the product being viewed.
     */
    public function gallery_main_image($html, $attachment_id = 0)
    {
        static $done = array();
        if (!function_exists('is_product') || !is_product()) {
            return $html;
        }
        $id = (int) get_queried_object_id();
        if (isset($done[$id])) {
            return $html;
        }
        $done[$id] = true;
        $item   = wc_get_product($id);
        $labels = $item ? self::render($item, 'product', 'hdplb-gallery') : '';
        $pos    = strpos($html, '>');
        return ('' === $labels || false === $pos) ? $html : substr($html, 0, $pos + 1) . $labels . substr($html, $pos + 1);
    }

    public function maybe_hide_sale_flash($html)
    {
        return self::hiding_wc_sale() ? '' : $html;
    }
}
