<?php

namespace WooMixAndMatch\controllers;

use WooMixAndMatch\core\Helper;

class Products
{
    public static function init()
    {
        add_shortcode('woo_mix_and_match', [self::class, 'render_woo_mix_and_match']);

        // Optional: AJAX endpoint
        add_action('wp_ajax_get_mix_and_match_products', [self::class, 'ajax_get_mix_and_match_products']);
        add_action('wp_ajax_nopriv_get_mix_and_match_products', [self::class, 'ajax_get_mix_and_match_products']);

        add_action('wp_enqueue_scripts', [self::class, 'enqueue_product_scripts']);

        add_action('wp_ajax_wc_mix_and_match_add_to_cart', [self::class, 'wc_mix_and_match_add_to_cart']);
        add_action('wp_ajax_nopriv_wc_mix_and_match_add_to_cart', [self::class, 'wc_mix_and_match_add_to_cart']);

        add_action('woocommerce_checkout_create_order_line_item', [self::class, 'save_mix_and_match_to_order'], 10, 4);
    }

    public static function render_woo_mix_and_match()
    {
        $product_id = get_the_ID();
        $product = wc_get_product($product_id);

        // ✅ Restrict rendering to "mix_and_match" product type
        if (!$product || $product->get_type() !== 'mix_and_match') {
            return;
        }

        $product_data = self::get_woo_mix_and_match_products();
        echo Helper::view('single/products', ['data' => $product_data]);
    }

    public static function get_woo_mix_and_match_products()
    {
        $product_id = get_the_ID();
        $product = wc_get_product($product_id);

        // ✅ Guard: Only process if product is Mix & Match
        if (!$product || $product->get_type() !== 'mix_and_match') {
            return [
                'status'  => 'error',
                'message' => 'Not a Mix & Match product.'
            ];
        }

        $box_size = get_post_meta($product_id, '_mix_and_match_box_size', true);
        $product_arr = get_post_meta($product_id, '_mix_and_match_products', true);

        if (!is_array($product_arr) || empty($product_arr)) {
            return [
                'status'  => 'error',
                'message' => 'No products found for this Mix & Match box.'
            ];
        }

        $products_data = [];
        foreach ($product_arr as $pid) {
            $p = wc_get_product($pid);
            if (!$p) continue;

            $products_data[] = [
                'id'    => $pid,
                'name'  => $p->get_name(),
                'price' => wc_price($p->get_price()),
                'image' => wp_get_attachment_image_url($p->get_image_id(), 'medium'),
            ];
        }

        return [
            'status'   => 'success',
            'box_size' => intval($box_size),
            'products' => $products_data
        ];
    }

    public static function ajax_get_mix_and_match_products()
    {
        $data = self::get_woo_mix_and_match_products();
        wp_send_json($data);
    }

    public static function enqueue_product_scripts()
    {
        // Only enqueue on single product pages
        if (!is_product()) {
            return;
        }

        global $post;

        if (empty($post) || !isset($post->ID)) {
            return;
        }

        $product = wc_get_product($post->ID);

        // ✅ Guard against null or non-objects
        if (!$product instanceof \WC_Product) {
            return;
        }

        // ✅ Only enqueue for mix_and_match type
        if ($product->get_type() !== 'mix_and_match') {
            return;
        }

        wp_enqueue_style(
            'wc-products-css',
            Helper::asset('/scss/single/product/products.css'),
            [],
            '1.0'
        );

        wp_enqueue_script(
            'wc-products-js',
            Helper::asset('/js/single/product/products.js'),
            ['jquery'],
            '1.0',
            true
        );

        wp_localize_script('wc-products-js', 'mixAndMatchData', [
            'ajax_url' => admin_url('admin-ajax.php'),
        ]);

        wp_localize_script('wc-products-js', 'wc_add_to_cart', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'product_id' => get_the_ID(),
            'cart_url' => home_url() . '/cart',
        ]);
    }


    public static function wc_mix_and_match_add_to_cart()
    {
        // Step 1: Validate input
        if (empty($_POST['products']) || empty($_POST['main_product_id'])) {
            wp_send_json_error(['message' => 'No products selected or main product missing']);
        }

        // Step 2: Decode inputs
        $main_product_id = intval($_POST['main_product_id']);
        $products = json_decode(stripslashes($_POST['products']), true);

        if (!is_array($products)) {
            wp_send_json_error(['message' => 'Invalid product data']);
        }

        // Step 3: Make sure WooCommerce cart exists
        if (null === WC()->cart) {
            wc_load_cart();
        }

        // Step 4: Verify product exists and is purchasable
        $product = wc_get_product($main_product_id);
        if (!$product || !$product->is_purchasable()) {
            wp_send_json_error(['message' => 'Main product is not purchasable', 'product_id' => $main_product_id]);
        }

        // Step 5: Prepare custom data
        $cart_item_data = [
            'mix_and_match_items' => $products,
        ];

        // Step 6: Try adding to cart
        $cart_item_key = WC()->cart->add_to_cart($main_product_id, 1, 0, [], $cart_item_data);

        if ($cart_item_key) {
            wp_send_json_success(['message' => 'Box added to cart']);
        } else {
            wp_send_json_error([
                'message' => 'Could not add box to cart',
                'debug' => [
                    'main_product_id' => $main_product_id,
                    'is_cart_loaded' => (WC()->cart ? 'yes' : 'no'),
                    'is_session' => (WC()->session ? 'yes' : 'no'),
                    'is_purchasable' => ($product->is_purchasable() ? 'yes' : 'no'),
                ],
            ]);
        }
    }

    /**
     * Save Mix & Match box items into the order line item as structured JSON data.
     *
     * @param WC_Order_Item_Product $item
     * @param string                $cart_item_key
     * @param array                 $values
     * @param WC_Order              $order
     */
    public static function save_mix_and_match_to_order($item, $cart_item_key, $values, $order)
    {
        if (isset($values['mix_and_match_items']) && is_array($values['mix_and_match_items'])) {
            $box_data = [];

            foreach ($values['mix_and_match_items'] as $pid => $data) {
                $product = wc_get_product($pid);
                if (!$product) continue;

                $box_data[$pid] = [
                    'id'    => $pid,
                    'qty'   => intval($data['qty'] ?? 1),
                    'price' => floatval($product->get_price()),
                ];
            }

            // ✅ Save JSON-encoded data under meta key "Your Box"
            $item->add_meta_data('Your Box', wp_json_encode($box_data));
        } else {
            // ⚠️ Debug fallback: no products found
            $item->add_meta_data('Your Box', wp_json_encode([
                'error' => 'No Mix & Match data found for this order item.'
            ]));

            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('WooMixAndMatch Debug: No Mix & Match data found for order item ' . $item->get_id());
            }
        }
    }
}
