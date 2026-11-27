<?php

namespace htrxuan\hdplb;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Label definitions: storage, validation and matching -- the only place labels are written.
 *
 * Labels live in one option as an ordered list. Every field is validated on save: types,
 * shapes and positions come from fixed lists, colours must be hex colours, numbers are
 * range-checked and every category, tag and product id must exist. Label text is plain
 * text; the only placeholder is {percent}.
 */
class HDPLB_Labels
{

    const OPTION     = 'hdplb_labels';
    const MAX_LABELS = 50;

    const TYPES     = array('sale', 'new', 'featured', 'out_of_stock', 'bestseller', 'custom');
    const SHAPES    = array('rounded', 'pill', 'square', 'circle');
    const POSITIONS = array('top-left', 'top-right', 'bottom-left', 'bottom-right');

    public static function type_labels()
    {
        return array(
            'sale'         => __('On sale', 'hdwebmobile-product-labels'),
            'new'          => __('New arrival', 'hdwebmobile-product-labels'),
            'featured'     => __('Featured product', 'hdwebmobile-product-labels'),
            'out_of_stock' => __('Out of stock', 'hdwebmobile-product-labels'),
            'bestseller'   => __('Bestseller', 'hdwebmobile-product-labels'),
            'custom'       => __('Chosen products, categories or tags', 'hdwebmobile-product-labels'),
        );
    }

    public static function defaults()
    {
        return array(
            'id'         => '',
            'name'       => '',
            'enabled'    => true,
            'type'       => 'sale',
            'text'       => '',
            'bg'         => '#d63638',
            'color'      => '#ffffff',
            'shape'      => 'rounded',
            'position'   => 'top-left',
            'in_lists'   => true,
            'on_product' => true,
            'new_days'   => 14,
            'top_n'      => 10,
            'categories' => array(),
            'tags'       => array(),
            'products'   => array(),
            'date_from'  => '',
            'date_to'    => '',
        );
    }

    public static function default_text($type)
    {
        $map = array(
            'sale'         => __('-{percent}%', 'hdwebmobile-product-labels'),
            'new'          => __('New', 'hdwebmobile-product-labels'),
            'featured'     => __('Featured', 'hdwebmobile-product-labels'),
            'out_of_stock' => __('Sold out', 'hdwebmobile-product-labels'),
            'bestseller'   => __('Bestseller', 'hdwebmobile-product-labels'),
            'custom'       => __('Hot', 'hdwebmobile-product-labels'),
        );
        return isset($map[$type]) ? $map[$type] : '';
    }

    /** @return array<int, array> */
    public static function all()
    {
        $stored = get_option(self::OPTION, array());
        $out    = array();
        foreach (is_array($stored) ? $stored : array() as $label) {
            if (is_array($label) && !empty($label['id'])) {
                $out[] = array_merge(self::defaults(), array_intersect_key($label, self::defaults()));
            }
        }
        return $out;
    }

    public static function get($id)
    {
        foreach (self::all() as $label) {
            if ($label['id'] === $id) {
                return $label;
            }
        }
        return null;
    }

    public static function term_choices($taxonomy)
    {
        $terms = get_terms(array('taxonomy' => $taxonomy, 'hide_empty' => false));
        $out   = array();
        if (!is_wp_error($terms)) {
            foreach ($terms as $t) {
                $out[(int) $t->term_id] = $t->name;
            }
        }
        return $out;
    }

    private static function pick_terms($values, $taxonomy)
    {
        $allowed = self::term_choices($taxonomy);
        $out     = array();
        foreach ((array) $values as $v) {
            $v = (int) $v;
            if (isset($allowed[$v])) {
                $out[] = $v;
            }
        }
        return array_values(array_unique($out));
    }

    private static function pick_products($values)
    {
        $out = array();
        foreach ((array) $values as $v) {
            $v = absint($v);
            $p = $v ? wc_get_product($v) : null;
            if ($p && !$p->is_type('variation')) {
                $out[] = $v;
            }
        }
        return array_slice(array_values(array_unique($out)), 0, 500);
    }

    private static function clean_date($value)
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        $d     = \DateTime::createFromFormat('Y-m-d', $value);
        return ($d && $d->format('Y-m-d') === $value) ? $value : '';
    }

    /**
     * Validates and stores one label. $input must already be unslashed.
     *
     * @return string|\WP_Error The label id.
     */
    public static function save($input, $id = '')
    {
        $labels = self::all();
        $index  = null;
        if ('' !== $id) {
            foreach ($labels as $i => $l) {
                if ($l['id'] === $id) {
                    $index = $i;
                }
            }
            if (null === $index) {
                return new \WP_Error('hdplb_missing', __('That label no longer exists.', 'hdwebmobile-product-labels'));
            }
        } elseif (count($labels) >= self::MAX_LABELS) {
            return new \WP_Error('hdplb_limit', __('You have reached the maximum number of labels.', 'hdwebmobile-product-labels'));
        }

        $name = isset($input['name']) ? sanitize_text_field($input['name']) : '';
        if ('' === $name || mb_strlen($name) > 80) {
            return new \WP_Error('hdplb_name', __('Enter a label name of 1 to 80 characters.', 'hdwebmobile-product-labels'));
        }
        $type = isset($input['type']) && in_array($input['type'], self::TYPES, true) ? $input['type'] : '';
        if ('' === $type) {
            return new \WP_Error('hdplb_type', __('Choose when the label is shown.', 'hdwebmobile-product-labels'));
        }
        $text = mb_substr(sanitize_text_field($input['text'] ?? ''), 0, 40);
        if ('' === $text) {
            $text = self::default_text($type);
        }

        $label = array(
            'id'         => '' !== $id ? $id : 'l' . strtolower(wp_generate_password(10, false, false)),
            'name'       => $name,
            'enabled'    => !empty($input['enabled']),
            'type'       => $type,
            'text'       => $text,
            'bg'         => sanitize_hex_color($input['bg'] ?? '') ? sanitize_hex_color($input['bg']) : self::defaults()['bg'],
            'color'      => sanitize_hex_color($input['color'] ?? '') ? sanitize_hex_color($input['color']) : self::defaults()['color'],
            'shape'      => in_array($input['shape'] ?? '', self::SHAPES, true) ? $input['shape'] : 'rounded',
            'position'   => in_array($input['position'] ?? '', self::POSITIONS, true) ? $input['position'] : 'top-left',
            'in_lists'   => !empty($input['in_lists']),
            'on_product' => !empty($input['on_product']),
            'new_days'   => min(365, max(1, absint($input['new_days'] ?? 14))),
            'top_n'      => min(100, max(1, absint($input['top_n'] ?? 10))),
            'categories' => 'custom' === $type ? self::pick_terms($input['categories'] ?? array(), 'product_cat') : array(),
            'tags'       => 'custom' === $type ? self::pick_terms($input['tags'] ?? array(), 'product_tag') : array(),
            'products'   => 'custom' === $type ? self::pick_products($input['products'] ?? array()) : array(),
            'date_from'  => self::clean_date($input['date_from'] ?? ''),
            'date_to'    => self::clean_date($input['date_to'] ?? ''),
        );

        if ('custom' === $type && !$label['categories'] && !$label['tags'] && !$label['products']) {
            return new \WP_Error('hdplb_custom', __('Choose at least one product, category or tag for this label.', 'hdwebmobile-product-labels'));
        }
        if (!$label['in_lists'] && !$label['on_product']) {
            return new \WP_Error('hdplb_where', __('Show the label in shop lists, on product pages, or both.', 'hdwebmobile-product-labels'));
        }
        if ('' !== $label['date_from'] && '' !== $label['date_to'] && $label['date_from'] > $label['date_to']) {
            return new \WP_Error('hdplb_dates', __('The end date cannot be before the start date.', 'hdwebmobile-product-labels'));
        }

        if (null === $index) {
            $labels[] = $label;
        } else {
            $labels[$index] = $label;
        }
        update_option(self::OPTION, array_values($labels), true);
        delete_transient('hdplb_bestsellers');
        return $label['id'];
    }

    public static function delete($id)
    {
        update_option(self::OPTION, array_values(array_filter(self::all(), function ($l) use ($id) {
            return $l['id'] !== $id;
        })), true);
    }

    public static function toggle($id)
    {
        $labels = self::all();
        foreach ($labels as $i => $l) {
            if ($l['id'] === $id) {
                $labels[$i]['enabled'] = !$l['enabled'];
            }
        }
        update_option(self::OPTION, $labels, true);
    }

    /* ---------- matching ---------- */

    /** Ids of the current top sellers (largest N any label asks for), cached for 6 hours. */
    public static function bestseller_ids($n)
    {
        $cached = get_transient('hdplb_bestsellers');
        if (!is_array($cached) || !isset($cached['n']) || $cached['n'] < $n) {
            $max = $n;
            foreach (self::all() as $l) {
                if ('bestseller' === $l['type']) {
                    $max = max($max, (int) $l['top_n']);
                }
            }
            $ids = wc_get_products(array(
                'status'  => 'publish',
                'limit'   => $max,
                'orderby'  => 'meta_value_num',
                'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one cached query (6 hours) for the bestseller list.
                'order'    => 'DESC',
                'return'  => 'ids',
            ));
            $ids = array_values(array_filter(array_map('intval', $ids), function ($id) {
                return (int) get_post_meta($id, 'total_sales', true) > 0;
            }));
            $cached = array('n' => $max, 'ids' => $ids);
            set_transient('hdplb_bestsellers', $cached, 6 * HOUR_IN_SECONDS);
        }
        return array_slice($cached['ids'], 0, $n);
    }

    /** Largest discount percentage across a product (or its variations). */
    public static function discount_percent($product)
    {
        $best = 0;
        $pairs = array();
        if ($product->is_type('variable')) {
            $prices = $product->get_variation_prices(true);
            foreach ($prices['regular_price'] as $vid => $regular) {
                $pairs[] = array((float) $regular, (float) $prices['sale_price'][$vid]);
            }
        } else {
            $pairs[] = array((float) $product->get_regular_price(), (float) $product->get_sale_price());
        }
        foreach ($pairs as $p) {
            if ($p[0] > 0 && $p[1] > 0 && $p[1] < $p[0]) {
                $best = max($best, ($p[0] - $p[1]) / $p[0] * 100);
            }
        }
        return (int) round($best);
    }

    /**
     * @param array       $label
     * @param \WC_Product $product
     * @param string      $context 'list' or 'product'
     * @param int|null    $now     Unix time (tests).
     */
    public static function applies($label, $product, $context, $now = null)
    {
        if (!$label['enabled'] || !$product instanceof \WC_Product) {
            return false;
        }
        if (('list' === $context && !$label['in_lists']) || ('product' === $context && !$label['on_product'])) {
            return false;
        }
        $today = wp_date('Y-m-d', null === $now ? time() : $now);
        if (('' !== $label['date_from'] && $today < $label['date_from']) || ('' !== $label['date_to'] && $today > $label['date_to'])) {
            return false;
        }
        $id = $product->get_id();
        switch ($label['type']) {
            case 'sale':
                return $product->is_on_sale();
            case 'new':
                $created = $product->get_date_created();
                return $created && $created->getTimestamp() >= (null === $now ? time() : $now) - DAY_IN_SECONDS * (int) $label['new_days'];
            case 'featured':
                return $product->is_featured();
            case 'out_of_stock':
                return !$product->is_in_stock();
            case 'bestseller':
                return in_array($id, self::bestseller_ids((int) $label['top_n']), true);
            case 'custom':
                if (in_array($id, $label['products'], true)) {
                    return true;
                }
                if ($label['categories'] && array_intersect($label['categories'], array_map('intval', $product->get_category_ids()))) {
                    return true;
                }
                return $label['tags'] && array_intersect($label['tags'], array_map('intval', $product->get_tag_ids()));
        }
        return false;
    }

    /** Final text for one product ({percent} filled in), or '' to skip. */
    public static function text_for($label, $product)
    {
        if (false === strpos($label['text'], '{percent}')) {
            return $label['text'];
        }
        $pct = self::discount_percent($product);
        return $pct > 0 ? str_replace('{percent}', (string) $pct, $label['text']) : '';
    }
}
