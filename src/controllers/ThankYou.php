<?php

namespace WooMixAndMatch\controllers;

class ThankYou
{
    public static function init()
    {
        if (!is_admin()) {

            // Hide WooCommerce's default meta output
            add_filter('woocommerce_display_item_meta', [self::class, 'hide_mix_and_match_meta'], 10, 3);

            // Show our custom Mix & Match box layout under the product name
            add_filter('woocommerce_order_item_name', [self::class, 'display_mix_and_match_items'], 10, 2);

            // Add CSS for the layout
            add_action('wp_footer', [self::class, 'thank_you_page_css']);

            add_filter('woocommerce_order_item_get_formatted_meta_data', [self::class, 'filter_mix_and_match_meta'], 10, 2);
        }
    }

    /**
     * Hide WooCommerce's default "Your Box" meta output
     */
    public static function hide_mix_and_match_meta($html, $item, $args)
    {
        $meta_data = $item->get_formatted_meta_data();

        if (isset($meta_data['Your Box'])) {
            unset($meta_data['Your Box']);
        }

        // Rebuild without "Your Box"
        $new_html = '';
        foreach ($meta_data as $meta) {
            $new_html .= '<div class="wc-item-meta"><strong class="wc-item-meta-label">'
                . esc_html($meta->display_key) . ':</strong> ' . wp_kses_post($meta->display_value) . '</div>';
        }

        return $new_html;
    }

    /**
     * Display Mix & Match box items in a modern layout on the Thank You page / emails.
     */
    public static function display_mix_and_match_items($item_name, $item)
    {
        $product = $item->get_product();

        // ✅ Only show for Mix & Match products
        if (!$product || $product->get_type() !== 'mix_and_match') {
            return $item_name;
        }
        
        $box_contents = $item->get_meta('Your Box');

        if (empty($box_contents)) {
            return $item_name;
        }

        // Decode JSON
        if (is_string($box_contents)) {
            $decoded = json_decode($box_contents, true);
            if (is_array($decoded)) {
                $box_contents = $decoded;
            }
        }

        // Only proceed if we have structured data
        if (!is_array($box_contents)) {
            return $item_name;
        }

        $html  = '<div class="wc-thankyou-box-contents">';
        $html .= '<strong style="display:block; margin-bottom:5px;">' . esc_html__('Your Box Contents:', 'woo-mix-and-match') . '</strong>';
        $html .= '<div class="wc-thankyou-box-grid">';

        foreach ($box_contents as $pid => $data) {
            $p = wc_get_product($pid);
            if (!$p) continue;

            $thumb = wp_get_attachment_image_url($p->get_image_id(), 'thumbnail');
            $thumb_html = $thumb
                ? '<img src="' . esc_url($thumb) . '" alt="' . esc_attr($p->get_name()) . '" class="mix-thumb">'
                : '<div class="mix-thumb placeholder"></div>';

            $name  = esc_html($p->get_name());
            $price = wc_price($data['price']);
            $qty   = intval($data['qty']);

            $html .= '<div class="mix-item">';
            $html .= $thumb_html;
            $html .= '<div class="mix-item-info">';
            $html .= '<span class="mix-item-name">' . $name . '</span>';
            $html .= '<span class="mix-item-meta">' . esc_html__('Price:', 'woo-mix-and-match') . ' ' . $price . '</span>';
            $html .= '<span class="mix-item-meta">' . esc_html__('Qty:', 'woo-mix-and-match') . ' ' . $qty . '</span>';
            $html .= '</div></div>';
        }

        $html .= '</div></div>';

        return $item_name . $html;
    }

    /**
     * CSS for the modern Mix & Match display on the Thank You page
     */
    public static function thank_you_page_css()
    {
        if (is_wc_endpoint_url('order-received')) {
?>
            <style>
                .wc-thankyou-box-contents {
                    margin-top: 10px;
                    padding: 10px 12px;
                    background: #f9f9f9;
                    border-left: 3px solid #0073aa;
                    border-radius: 4px;
                }

                .wc-thankyou-box-grid {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 10px;
                    margin-top: 8px;
                }

                .mix-item {
                    display: flex;
                    align-items: center;
                    background: #fff;
                    border: 1px solid #e0e0e0;
                    border-radius: 6px;
                    padding: 6px 10px;
                    width: 100%;
                }

                .mix-thumb {
                    width: 100px;
                    height: 100px;
                    object-fit: cover;
                    border-radius: 4px;
                    border: 1px solid #ddd;
                    margin-right: 10px;
                }

                .mix-thumb.placeholder {
                    background: #eee;
                }

                .mix-item-info {
                    display: flex;
                    flex-direction: column;
                }

                .mix-item-name {
                    font-weight: 500;
                    color: #333;
                }

                .mix-item-meta {
                    font-size: 12px;
                    color: #555;
                }

                @media(max-width: 600px) {
                    .wc-thankyou-box-grid {
                        grid-template-columns: repeat(2, 1fr);
                    }

                    .mix-item {
                        flex-direction: column;
                    }

                    .mix-thumb {
                        width: 100%;
                        height: auto;
                        margin: 0px;
                        margin-bottom: 12px;
                    }

                    .mix-item-name {
                        font-size: 12px;
                        line-height: 16px;
                    }
                }
            </style>
<?php
        }
    }

    /**
     * Remove the "Your Box" meta completely from WooCommerce's formatted meta output.
     * Works for the Thank You page, order details, and emails.
     *
     * @param array $formatted_meta WooCommerce meta data array.
     * @param WC_Order_Item $item   The order item object.
     * @return array
     */
    public static function filter_mix_and_match_meta($formatted_meta, $item)
    {
        foreach ($formatted_meta as $key => $meta) {
            // If this meta key matches our Mix & Match box, remove it
            if (isset($meta->key) && $meta->key === 'Your Box') {
                unset($formatted_meta[$key]);
            }
        }
        return $formatted_meta;
    }
}
