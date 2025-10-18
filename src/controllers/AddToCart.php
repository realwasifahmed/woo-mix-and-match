<?php

namespace WooMixAndMatch\controllers;

class AddToCart
{
    public static function init()
    {
        // ✅ Show box contents under main product in cart
        add_filter('woocommerce_get_item_data', [self::class, 'add_to_cart_data_mix_and_match'], 10, 2);

        // ✅ Dynamically set total box price based on selected products
        add_action('woocommerce_before_calculate_totals', [self::class, 'set_mix_and_match_total_price'], 20, 1);
    }

    /**
     * Display bundle items in the cart.
     */
    public static function add_to_cart_data_mix_and_match($item_data, $cart_item)
    {
        if (!empty($cart_item['mix_and_match_items'])) {
            $item_data[] = [
                'key'     => __('Your Box', 'textdomain'),
                'value'   => wp_kses_post(self::format_mix_and_match_items($cart_item['mix_and_match_items'])),
                'display' => '',
            ];
        }

        return $item_data;
    }

    /**
     * Format bundle items as a list (HTML safe).
     */
    public static function format_mix_and_match_items($items)
    {
        $html = '<ul class="mix-and-match-items">';
        foreach ($items as $id => $data) {
            $product = wc_get_product($id);
            if ($product) {
                $html .= sprintf(
                    '<li>%s × %d</li>',
                    esc_html($product->get_name()),
                    intval($data['qty'])
                );
            }
        }
        $html .= '</ul>';

        return $html;
    }

    /**
     * Calculate and set the total price of the “box” dynamically.
     */
    public static function set_mix_and_match_total_price($cart)
    {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        // Loop by reference to make price changes persist
        foreach ($cart->get_cart() as $cart_item_key => &$cart_item) {
            if (!empty($cart_item['mix_and_match_items'])) {
                $total = 0;

                foreach ($cart_item['mix_and_match_items'] as $pid => $data) {
                    $product = wc_get_product($pid);
                    if (!$product) continue;

                    $qty   = intval($data['qty']);
                    $price = floatval($product->get_price());
                    $total += $price * $qty;
                }

                // ✅ Safely update the main bundle product’s price
                if (isset($cart_item['data']) && is_object($cart_item['data'])) {
                    $cart_item['data']->set_price($total);
                }
            }
        }
    }
}
