<?php if ($data['status'] === 'success'): ?>
    <div class="wc-mix-and-match-container" data-box-size="<?php echo esc_attr($data['box_size']); ?>">

        <div class="wc-box-status">
            <h3>Build Your Box :
                <span id="wc-added-count">0</span> /
                <span id="wc-box-size"><?php echo esc_html($data['box_size']); ?></span>
            </h3>
            <h4>Total: <span id="wc-total-price">0</span></h4>
        </div>


        <div class="wc-mix-products-grid">
            <?php
            // Retrieve custom images assigned in the backend
            $custom_images = get_post_meta(get_the_ID(), '_mix_and_match_images', true);
            if (!is_array($custom_images)) $custom_images = [];

            foreach ($data['products'] as $p):
                // ✅ Use custom image if available, otherwise fallback
                $custom_image_id = isset($custom_images[$p['id']]) ? $custom_images[$p['id']] : '';
                $custom_image_url = $custom_image_id ? wp_get_attachment_image_url($custom_image_id, 'medium') : '';

                $final_image = $custom_image_url ?: $p['image'];
            ?>
                <div class="wc-mix-product" data-id="<?php echo esc_attr($p['id']); ?>">
                    <img src="<?php echo esc_url($final_image); ?>" alt="<?php echo esc_attr($p['name']); ?>" />
                    <h4><?php echo esc_html($p['name']); ?></h4>
                    <div class="wc-action-container">
                        <p class="price"><?php echo wp_kses_post($p['price']); ?></p>

                        <button class="add-to-box" data-id="<?php echo esc_attr($p['id']); ?>">Add</button>

                        <div class="quantity-control" style="display:none;">
                            <button class="qty-minus" data-id="<?php echo esc_attr($p['id']); ?>">-</button>
                            <span class="qty-display">1</span>
                            <button class="qty-plus" data-id="<?php echo esc_attr($p['id']); ?>">+</button>
                            <input type="hidden" class="qty-input" value="1" min="1" />
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>


        <button id="wc-submit-box" class="wc-submit-box-btn" disabled>
            <span class="btn-text">Add Box to Cart</span>
            <span class="btn-loader"></span>
        </button>
        <p class="wc-submit-message"></p>


    </div>
<?php else: ?>
    <p><?php echo esc_html($data['message']); ?></p>
<?php endif; ?>