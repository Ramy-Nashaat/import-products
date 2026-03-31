<?php

namespace PAI;

defined('ABSPATH') || exit;

class Product_CPT
{
    public const POST_TYPE = 'ai_product';

    public static function register(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name'               => __('المنتجات', 'products-import-ai'),
                'singular_name'      => __('منتج', 'products-import-ai'),
                'add_new'            => __('إضافة منتج', 'products-import-ai'),
                'add_new_item'       => __('إضافة منتج جديد', 'products-import-ai'),
                'edit_item'          => __('تعديل منتج', 'products-import-ai'),
                'view_item'          => __('عرض منتج', 'products-import-ai'),
                'search_items'       => __('بحث في المنتجات', 'products-import-ai'),
                'not_found'          => __('لم يتم العثور على منتجات', 'products-import-ai'),
            ],
            'public'       => true,
            'has_archive'  => true,
            'show_in_rest' => true,
            'menu_icon'    => 'dashicons-products',
            'supports'     => ['title', 'editor', 'thumbnail', 'custom-fields'],
            'rewrite'      => ['slug' => 'products'],
        ]);

        register_taxonomy('product_cat', self::POST_TYPE, [
            'labels' => [
                'name'          => __('أقسام المنتجات', 'products-import-ai'),
                'singular_name' => __('قسم', 'products-import-ai'),
            ],
            'public'       => true,
            'hierarchical' => true,
            'show_in_rest' => true,
            'rewrite'      => ['slug' => 'product-category'],
        ]);
    }

    /**
     * Create a product post with its metadata.
     *
     * @return int|\WP_Error Post ID on success.
     */
    public static function create_product(array $data): int|\WP_Error
    {
        // If 'name' key missing, try common fallback keys, then use first non-empty value.
        if (empty($data['name'])) {
            $fallback_name_keys = ['title', 'item', 'product', 'اسم', 'بند', 'صنف'];
            foreach ($fallback_name_keys as $k) {
                if (!empty($data[$k])) {
                    $data['name'] = $data[$k];
                    break;
                }
            }
            // Last resort: first non-empty cell value.
            if (empty($data['name'])) {
                foreach ($data as $v) {
                    if (!empty(trim((string) $v))) {
                        $data['name'] = $v;
                        break;
                    }
                }
            }
        }

        $post_id = wp_insert_post([
            'post_type'    => self::POST_TYPE,
            'post_title'   => sanitize_text_field($data['name'] ?? ''),
            'post_content' => wp_kses_post($data['description'] ?? ''),
            'post_status'  => 'publish',
        ]);

        if (is_wp_error($post_id)) {
            return $post_id;
        }

        if (!empty($data['price'])) {
            update_post_meta($post_id, '_pai_price', sanitize_text_field($data['price']));
        }
        if (!empty($data['sku'])) {
            update_post_meta($post_id, '_pai_sku', sanitize_text_field($data['sku']));
        }
        if (!empty($data['features'])) {
            update_post_meta($post_id, '_pai_features', sanitize_textarea_field($data['features']));
        }
        if (!empty($data['brand'])) {
            update_post_meta($post_id, '_pai_brand', sanitize_text_field($data['brand']));
        }
        if (!empty($data['notes'])) {
            update_post_meta($post_id, '_pai_notes', sanitize_textarea_field($data['notes']));
        }
        if (!empty($data['category'])) {
            wp_set_object_terms($post_id, sanitize_text_field($data['category']), 'product_cat');
        }

        // Save all extra unknown columns as meta too (useful for custom file structures).
        $known_keys = ['name', 'description', 'price', 'sku', 'category', 'features'];
        foreach ($data as $key => $val) {
            if (!in_array($key, $known_keys, true) && !empty(trim((string) $val))) {
                update_post_meta($post_id, '_pai_extra_' . sanitize_key($key), sanitize_textarea_field((string) $val));
            }
        }

        // Store raw row data for reference.
        update_post_meta($post_id, '_pai_raw_data', wp_json_encode($data, JSON_UNESCAPED_UNICODE));
        update_post_meta($post_id, '_pai_images_status', 'pending');

        return $post_id;
    }

    /**
     * Attach an image URL as a WordPress attachment to a product.
     */
    public static function attach_image(int $post_id, string $image_url, int $index = 0): int|\WP_Error
    {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Support local temp files returned by Hugging Face generator.
        if (str_starts_with($image_url, 'localfile://')) {
            $local_path = substr($image_url, strlen('localfile://'));
            if (!file_exists($local_path)) {
                return new \WP_Error('file_missing', 'Temp image file not found: ' . $local_path);
            }
            $tmp_file = $local_path;
        } else {
            $tmp_file = download_url($image_url, 60);
            if (is_wp_error($tmp_file)) {
                return $tmp_file;
            }
        }

        $ext        = pathinfo($tmp_file, PATHINFO_EXTENSION) ?: 'png';
        $post_title = get_the_title($post_id);
        $file_array = [
            'name'     => sanitize_file_name($post_title . '-' . ($index + 1) . '.' . $ext),
            'tmp_name' => $tmp_file,
        ];

        $attachment_id = media_handle_sideload($file_array, $post_id, $post_title . ' - صورة ' . ($index + 1));

        if (is_wp_error($attachment_id)) {
            @unlink($tmp_file);
            return $attachment_id;
        }

        // Set first image as featured image.
        if ($index === 0) {
            set_post_thumbnail($post_id, $attachment_id);
        }

        // Store in gallery meta.
        $gallery = get_post_meta($post_id, '_pai_gallery', true);
        $gallery = is_array($gallery) ? $gallery : [];
        $gallery[] = $attachment_id;
        update_post_meta($post_id, '_pai_gallery', $gallery);

        return $attachment_id;
    }
}
