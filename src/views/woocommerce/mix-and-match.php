<?php
global $post;
$box_size = get_post_meta($post->ID, '_mix_and_match_box_size', true);
$product_ids = get_post_meta($post->ID, '_mix_and_match_products', true);
$custom_images = get_post_meta($post->ID, '_mix_and_match_images', true);

if (!is_array($product_ids)) $product_ids = [];
if (!is_array($custom_images)) $custom_images = [];

echo '<div id="mix_and_match_options" class="panel woocommerce_options_panel show_if_mix_and_match">';
echo '<div class="options_group">';

// Box size
woocommerce_wp_text_input([
    'id' => '_mix_and_match_box_size',
    'label' => __('Box Size', 'woo-mix-and-match'),
    'desc_tip' => true,
    'description' => __('How many products can be added to this box.', 'woo-mix-and-match'),
    'type' => 'number',
    'custom_attributes' => ['min' => '1'],
    'value' => $box_size ? $box_size : '',
]);
?>

<p class="form-field">
    <label for="mix_and_match_products"><?php _e('Select Products', 'woo-mix-and-match'); ?></label>
    <select id="mix_and_match_products" name="mix_and_match_products[]" class="wc-product-search" multiple="multiple"
        style="width: 50%;" data-placeholder="<?php esc_attr_e('Search for products…', 'woo-mix-and-match'); ?>"
        data-action="woocommerce_json_search_products">
        <?php
        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                echo '<option value="' . esc_attr($product_id) . '" selected="selected">' . esc_html($product->get_formatted_name()) . '</option>';
            }
        }
        ?>
    </select>
</p>

<div id="mix_and_match_custom_images" style="margin-top:10px;">
    <strong><?php _e('Custom Product Images', 'woo-mix-and-match'); ?></strong>
    <p style="margin-bottom:8px; font-size:12px; color:#666;">
        <?php _e('Assign a custom image for each selected product in this Mix & Match box.', 'woo-mix-and-match'); ?>
    </p>
    <div id="custom_image_fields"></div>
</div>

<script type="text/javascript">
    jQuery(function($) {
        // Get preloaded PHP image data (with URLs and IDs)
        const existingImages = <?php
                                $image_data = [];
                                foreach ($custom_images as $pid => $img_id) {
                                    $url = wp_get_attachment_image_url($img_id, 'thumbnail');
                                    if ($url) {
                                        $image_data[$pid] = ['id' => $img_id, 'url' => $url];
                                    }
                                }
                                echo json_encode($image_data);
                                ?>;

        function renderImageFields(selectedIds, existingImages) {
            const container = $('#custom_image_fields');
            container.empty();

            selectedIds.forEach(function(id) {
                const existing = existingImages[id] || {
                    id: '',
                    url: ''
                };

                const field = `
                <div class="mix-image-field" data-id="${id}" style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                    <span style="min-width:180px;">${$('#mix_and_match_products option[value="'+id+'"]').text()}</span>
                    <input type="hidden" name="mix_and_match_images[${id}]" value="${existing.id}">
                    <img src="${existing.url}" style="width:60px; height:60px; object-fit:cover; border:1px solid #ccc; display:${existing.url ? 'block' : 'none'};">
                    <button type="button" class="button upload-image"><?php _e('Upload', 'woo-mix-and-match'); ?></button>
                    <button type="button" class="button remove-image" style="display:${existing.url ? 'inline-block' : 'none'};"><?php _e('Remove', 'woo-mix-and-match'); ?></button>
                </div>`;
                container.append(field);
            });
        }

        const selected = $('#mix_and_match_products').val() || [];
        renderImageFields(selected, existingImages);

        $('#mix_and_match_products').on('change', function() {
            renderImageFields($(this).val() || [], existingImages);
        });

        // Upload new image
        $(document).on('click', '.upload-image', function(e) {
            e.preventDefault();
            const button = $(this);
            const field = button.closest('.mix-image-field');

            const frame = wp.media({
                title: '<?php _e('Select or Upload Image', 'woo-mix-and-match'); ?>',
                button: {
                    text: '<?php _e('Use this image', 'woo-mix-and-match'); ?>'
                },
                multiple: false
            });

            frame.on('select', function() {
                const attachment = frame.state().get('selection').first().toJSON();
                field.find('input').val(attachment.id);
                field.find('img').attr('src', attachment.url).show();
                field.find('.remove-image').show();
            });

            frame.open();
        });

        // Remove selected image
        $(document).on('click', '.remove-image', function() {
            const field = $(this).closest('.mix-image-field');
            field.find('input').val('');
            field.find('img').hide();
            $(this).hide();
        });
    });
</script>


<?php echo '</div></div>'; ?>