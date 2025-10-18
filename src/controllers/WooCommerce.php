<?php

namespace WooMixAndMatch\controllers;

use WooMixAndMatch\core\Helper;
use WooMixAndMatch\models\WC_Product_Mix_And_Match;

class WooCommerce
{

    public static function init()
    {
        // Add product type
        add_filter('product_type_selector', [self::class, 'add_mix_and_match_type']);
        add_filter('woocommerce_product_class', [self::class, 'register_product_class'], 10, 2);

        // Admin enhancements
        add_action('admin_footer', [self::class, 'admin_js']);

        // Add custom tab + panel
        add_filter('woocommerce_product_data_tabs', [self::class, 'add_mix_and_match_tab']);
        add_action('woocommerce_product_data_panels', [self::class, 'add_mix_and_match_panel']);

        add_action('woocommerce_admin_process_product_object', [self::class, 'save_mix_and_match_data']);

        add_filter('woocommerce_is_purchasable', [self::class, 'make_mix_and_match_products_purchaseable'], 10, 2);

        // ✅ Show Mix & Match contents inside Admin Order details
        add_action('woocommerce_after_order_itemmeta', [self::class, 'display_mix_and_match_box_admin'], 10, 3);

        // 🧹 Hide the default "Your Box" meta in Admin Order screen
        add_filter('woocommerce_order_item_get_formatted_meta_data', [self::class, 'hide_admin_mix_and_match_meta'], 10, 2);
    }

    /**
     * Add "Mix and Match" to product type dropdown
     */
    public static function add_mix_and_match_type($types)
    {
        $types['mix_and_match'] = __('Mix and Match', 'woo-mix-and-match');
        return $types;
    }

    /**
     * Tell WooCommerce which class handles our product type
     */
    public static function register_product_class($classname, $product_type)
    {
        if ($product_type === 'mix_and_match') {
            $classname = WC_Product_Mix_And_Match::class;
        }
        return $classname;
    }

    /**
     * Add custom "Mix & Match" product data tab
     */
    public static function add_mix_and_match_tab($tabs)
    {
        $tabs['mix_and_match'] = [
            'label'    => __('Mix & Match', 'woo-mix-and-match'),
            'target'   => 'mix_and_match_options', // ID of panel div
            'class'    => ['show_if_mix_and_match'],
            'priority' => 60,
        ];
        return $tabs;
    }

    /**
     * Add custom panel content under the Mix & Match tab
     */
    public static function add_mix_and_match_panel()
    {
        echo  Helper::view('woocommerce/mix-and-match');
    }

    /**
     * Optional JS tweak for admin (to hide other panels)
     */
    public static function admin_js()
    {
        global $post;
        if (!isset($post) || $post->post_type !== 'product') return;
?>
        <script type="text/javascript">
            jQuery(function($) {
                $('#product_type').on('change', function() {
                    var isMix = $(this).val() === 'mix_and_match';
                    $('.show_if_mix_and_match').toggle(isMix);
                });
            });
        </script>
<?php
    }

    /**
     * Save The Data In The Database Of the Mix & Match Tab
     */
    public static function save_mix_and_match_data($product)
    {
        if (isset($_POST['_mix_and_match_box_size'])) {
            $product->update_meta_data('_mix_and_match_box_size', sanitize_text_field($_POST['_mix_and_match_box_size']));
        }

        if (isset($_POST['mix_and_match_products'])) {
            $product->update_meta_data('_mix_and_match_products', array_map('intval', $_POST['mix_and_match_products']));
        }

        if (isset($_POST['mix_and_match_images']) && is_array($_POST['mix_and_match_images'])) {
            $images = array_map('intval', $_POST['mix_and_match_images']);
            $product->update_meta_data('_mix_and_match_images', $images);
        }
    }

    public static function make_mix_and_match_products_purchaseable($purchasable, $product)
    {
        if ($product && $product->get_type() === 'mix_and_match') {
            return true;
        }
        return $purchasable;
    }

    /**
     * Display Mix & Match box contents under order items in the admin order page,
     * in a modern card grid (image, title link, price, qty).
     * Only runs for parent Mix & Match items.
     *
     * @param int             $item_id Order item ID.
     * @param WC_Order_Item   $item    Order item object.
     * @param WC_Product|null $product Product object.
     */
    public static function display_mix_and_match_box_admin($item_id, $item, $product)
    {
        // ✅ Only run for Mix & Match parent products
        if (!$product || $product->get_type() !== 'mix_and_match') {
            return;
        }

        // Retrieve the saved Mix & Match box meta
        $box_contents = $item->get_meta('Your Box');

        if (empty($box_contents)) {
            echo '<div class="mix-and-match-admin-box empty">';
            echo '<strong>' . esc_html__('No Mix & Match data found for this order item.', 'woo-mix-and-match') . '</strong>';
            echo '</div>';
            return;
        }

        // ✅ Decode JSON
        if (is_string($box_contents)) {
            $decoded = json_decode($box_contents, true);
            if (is_array($decoded)) {
                $box_contents = $decoded;
            }
        }

        // ✅ Ensure valid data
        if (!is_array($box_contents)) {
            echo '<div class="mix-and-match-admin-box error">';
            echo '<p>' . esc_html__('Invalid Mix & Match data format.', 'woo-mix-and-match') . '</p>';
            echo '</div>';
            return;
        }

        // ✅ Only include inline CSS once (first time per page)
        static $css_loaded = false;
        if (!$css_loaded) {
            $css_loaded = true;
            echo '<style>
            .mix-and-match-admin-box {
                margin: 10px 0;
                padding: 10px 12px;
                background: #f9f9f9;
                border-left: 3px solid #2271b1;
                border-radius: 4px;
            }
            .mix-and-match-admin-box strong {
                display: block;
                margin-bottom: 8px;
                font-weight: 600;
                color: #1e1e1e;
            }
            .mix-and-match-admin-items {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            .mix-and-match-admin-box .mix-item {
                display: flex;
                align-items: center;
                gap: 8px;
                background: #fff;
                border: 1px solid #e0e0e0;
                border-radius: 6px;
                padding: 8px;
                transition: all 0.2s ease-in-out;
            }
            .mix-and-match-admin-box .mix-item:hover {
                background: #f1faff;
                border-color: #b3d4fc;
            }
            .mix-and-match-admin-box .mix-thumb {
                width: 60px;
                height: 60px;
                object-fit: cover;
                border-radius: 4px;
                border: 1px solid #ddd;
            }
            .mix-and-match-admin-box .mix-item-info {
                display: flex;
                flex-direction: column;
                gap: 2px;
                font-size: 12px;
            }
            .mix-and-match-admin-box .mix-item-info a {
                font-weight: 500;
                color: #2271b1;
                text-decoration: none;
            }
            .mix-and-match-admin-box .mix-item-info a:hover {
                text-decoration: underline;
            }
            .mix-and-match-admin-box.empty {
                background: #fff0f0;
                border-left-color: #d63638;
            }
            .mix-and-match-admin-box.error {
                background: #fff8e5;
                border-left-color: #ffb900;
            }
        </style>';
        }

        // ✅ Render the grid only once per parent
        echo '<div class="mix-and-match-admin-box">';
        echo '<strong>' . esc_html__('Mix & Match Box Contents:', 'woo-mix-and-match') . '</strong>';
        echo '<div class="mix-and-match-admin-items">';

        foreach ($box_contents as $pid => $data) {
            $p = wc_get_product($pid);
            if (!$p) continue;

            $thumb = wp_get_attachment_image_url($p->get_image_id(), 'thumbnail');
            $thumb_html = $thumb
                ? '<img src="' . esc_url($thumb) . '" alt="' . esc_attr($p->get_name()) . '" class="mix-thumb">'
                : '<div class="mix-thumb" style="background:#eee;"></div>';

            $link  = get_edit_post_link($p->get_id());
            $name  = '<a href="' . esc_url($link) . '">' . esc_html($p->get_name()) . '</a>';
            $price = wc_price($data['price'] ?? $p->get_price());
            $qty   = intval($data['qty'] ?? 1);

            echo '<div class="mix-item">';
            echo $thumb_html;
            echo '<div class="mix-item-info">';
            echo '<span>' . $name . '</span>';
            echo '<span>' . esc_html__('Price:', 'woo-mix-and-match') . ' ' . wp_kses_post($price) . '</span>';
            echo '<span>' . esc_html__('Qty:', 'woo-mix-and-match') . ' ' . esc_html($qty) . '</span>';
            echo '</div></div>';
        }

        echo '</div></div>';
    }



    /**
     * Completely remove "Your Box" meta from WooCommerce admin order item display.
     *
     * @param array $formatted_meta
     * @param WC_Order_Item $item
     * @return array
     */
    public static function hide_admin_mix_and_match_meta($formatted_meta, $item)
    {
        foreach ($formatted_meta as $key => $meta) {
            if (isset($meta->key) && $meta->key === 'Your Box') {
                unset($formatted_meta[$key]);
            }
        }
        return $formatted_meta;
    }
}
