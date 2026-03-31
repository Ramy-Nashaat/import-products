<?php

namespace PAI;

defined('ABSPATH') || exit;

class Admin
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'add_menu']);
        add_action('wp_ajax_pai_upload_excel', [self::class, 'ajax_upload_excel']);
        add_action('wp_ajax_pai_import_products', [self::class, 'ajax_import_products']);
        add_action('wp_ajax_pai_generate_images', [self::class, 'ajax_generate_images']);
        add_action('wp_ajax_pai_save_settings', [self::class, 'ajax_save_settings']);
    }

    public static function add_menu(): void
    {
        add_menu_page(
            __('استيراد المنتجات', 'products-import-ai'),
            __('استيراد المنتجات', 'products-import-ai'),
            'manage_options',
            'products-import-ai',
            [self::class, 'render_page'],
            'dashicons-upload',
            26
        );
    }

    public static function render_page(): void
    {
        $provider    = get_option('pai_image_provider', 'huggingface');
        $hf_api_key  = get_option('pai_hf_api_key', '');
        $hf_model    = get_option('pai_hf_model', 'black-forest-labs/FLUX.1-schnell');
        $api_key     = get_option('pai_openai_api_key', '');
        $dalle_model = get_option('pai_dalle_model', 'dall-e-3');
        $image_size  = get_option('pai_image_size', '1024x1024');
        $image_count = get_option('pai_image_count', 5);
        ?>
        <div class="wrap pai-wrap">
            <h1><span class="dashicons dashicons-upload"></span> <?php esc_html_e('استيراد المنتجات بالذكاء الاصطناعي', 'products-import-ai'); ?></h1>

            <!-- Tabs -->
            <nav class="pai-tabs">
                <a href="#pai-tab-import" class="pai-tab active" data-tab="pai-tab-import">
                    <span class="dashicons dashicons-upload"></span> <?php esc_html_e('استيراد', 'products-import-ai'); ?>
                </a>
                <a href="#pai-tab-products" class="pai-tab" data-tab="pai-tab-products">
                    <span class="dashicons dashicons-grid-view"></span> <?php esc_html_e('المنتجات', 'products-import-ai'); ?>
                </a>
                <a href="#pai-tab-settings" class="pai-tab" data-tab="pai-tab-settings">
                    <span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e('الإعدادات', 'products-import-ai'); ?>
                </a>
            </nav>

            <!-- Import Tab -->
            <div id="pai-tab-import" class="pai-tab-content active">
                <div class="pai-card">
                    <h2><?php esc_html_e('رفع ملف Excel', 'products-import-ai'); ?></h2>
                    <p class="pai-desc"><?php esc_html_e('ارفع ملف Excel يحتوي على بيانات المنتجات. يجب أن يحتوي الصف الأول على أسماء الأعمدة.', 'products-import-ai'); ?></p>
                    <div class="pai-columns-info">
                        <strong><?php esc_html_e('الأعمدة المدعومة:', 'products-import-ai'); ?></strong>
                        <span class="pai-badge">اسم المنتج / Name</span>
                        <span class="pai-badge">الوصف / Description</span>
                        <span class="pai-badge">السعر / Price</span>
                        <span class="pai-badge">الكود / SKU</span>
                        <span class="pai-badge">القسم / Category</span>
                        <span class="pai-badge">المميزات / Features</span>
                    </div>
                    <div id="pai-dropzone" class="pai-dropzone">
                        <div class="pai-dropzone-inner">
                            <span class="dashicons dashicons-media-spreadsheet"></span>
                            <p><?php esc_html_e('اسحب ملف Excel هنا أو اضغط للاختيار', 'products-import-ai'); ?></p>
                            <span class="pai-formats">.xlsx, .xls, .csv</span>
                        </div>
                        <input type="file" id="pai-file-input" accept=".xlsx,.xls,.csv" style="display:none">
                    </div>
                    <div id="pai-upload-progress" class="pai-progress" style="display:none">
                        <div class="pai-progress-bar"><div class="pai-progress-fill"></div></div>
                        <span class="pai-progress-text"></span>
                    </div>
                </div>

                <!-- Preview -->
                <div id="pai-preview" class="pai-card" style="display:none">
                    <h2><?php esc_html_e('معاينة المنتجات', 'products-import-ai'); ?></h2>
                    <div class="pai-preview-stats">
                        <span id="pai-total-count" class="pai-stat"></span>
                    </div>
                    <div class="pai-table-wrap">
                        <table class="wp-list-table widefat striped" id="pai-preview-table">
                            <thead><tr></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="pai-actions">
                        <button id="pai-import-btn" class="button button-primary button-hero">
                            <span class="dashicons dashicons-database-import"></span>
                            <?php esc_html_e('استيراد وتوليد الصور', 'products-import-ai'); ?>
                        </button>
                        <button id="pai-cancel-btn" class="button button-secondary">
                            <?php esc_html_e('إلغاء', 'products-import-ai'); ?>
                        </button>
                    </div>
                </div>

                <!-- Generation Progress -->
                <div id="pai-generation" class="pai-card" style="display:none">
                    <h2><?php esc_html_e('جاري توليد الصور بالذكاء الاصطناعي', 'products-import-ai'); ?></h2>
                    <div class="pai-generation-status">
                        <div class="pai-progress">
                            <div class="pai-progress-bar"><div class="pai-progress-fill" id="pai-gen-fill"></div></div>
                        </div>
                        <p id="pai-gen-status"></p>
                    </div>
                    <div id="pai-gen-log" class="pai-log"></div>
                </div>

                <!-- Done -->
                <div id="pai-done" class="pai-card" style="display:none">
                    <div class="pai-done-icon">✓</div>
                    <h2><?php esc_html_e('تم بنجاح!', 'products-import-ai'); ?></h2>
                    <p id="pai-done-msg"></p>
                    <div class="pai-shortcode-box">
                        <label><?php esc_html_e('الشورتكود لعرض المنتجات:', 'products-import-ai'); ?></label>
                        <code id="pai-shortcode-output">[pai_products]</code>
                        <button class="button pai-copy-btn" data-copy="[pai_products]">
                            <span class="dashicons dashicons-clipboard"></span> <?php esc_html_e('نسخ', 'products-import-ai'); ?>
                        </button>
                    </div>
                    <p class="pai-shortcode-help">
                        <?php esc_html_e('خيارات إضافية:', 'products-import-ai'); ?>
                        <code>[pai_products columns="3" limit="12" category="electronics"]</code>
                    </p>
                </div>
            </div>

            <!-- Products Tab -->
            <div id="pai-tab-products" class="pai-tab-content">
                <div class="pai-card">
                    <h2><?php esc_html_e('المنتجات المستوردة', 'products-import-ai'); ?></h2>
                    <?php self::render_products_list(); ?>
                </div>
            </div>

            <!-- Settings Tab -->
            <div id="pai-tab-settings" class="pai-tab-content">
                <div class="pai-card">
                    <h2><?php esc_html_e('إعدادات توليد الصور', 'products-import-ai'); ?></h2>
                    <form id="pai-settings-form">
                        <table class="form-table">
                            <!-- Provider selector -->
                            <tr>
                                <th scope="row"><?php esc_html_e('مزود الذكاء الاصطناعي', 'products-import-ai'); ?></th>
                                <td>
                                    <label style="margin-left:16px">
                                        <input type="radio" name="pai_provider" value="huggingface" <?php checked($provider, 'huggingface'); ?>>
                                        Hugging Face <?php echo '<span style="background:#fef9c3;padding:2px 6px;border-radius:4px;font-size:11px">مجاني</span>'; ?>
                                    </label>
                                    <label>
                                        <input type="radio" name="pai_provider" value="openai" <?php checked($provider, 'openai'); ?>>
                                        OpenAI DALL-E
                                    </label>
                                </td>
                            </tr>

                            <!-- Hugging Face section -->
                            <tr class="pai-provider-hf" <?php echo $provider !== 'huggingface' ? 'style="display:none"' : ''; ?>>
                                <th scope="row"><label for="pai_hf_api_key"><?php esc_html_e('مفتاح Hugging Face API', 'products-import-ai'); ?></label></th>
                                <td>
                                    <input type="password" id="pai_hf_api_key" class="regular-text" value="<?php echo esc_attr($hf_api_key); ?>" autocomplete="off">
                                    <button type="button" id="pai-test-hf-key" class="button"><?php esc_html_e('اختبار', 'products-import-ai'); ?></button>
                                    <span id="pai-hf-key-status"></span>
                                    <p class="description"><?php esc_html_e('مجاني — سجّل على huggingface.co واحصل على Access Token', 'products-import-ai'); ?></p>
                                </td>
                            </tr>
                            <tr class="pai-provider-hf" <?php echo $provider !== 'huggingface' ? 'style="display:none"' : ''; ?>>
                                <th scope="row"><label for="pai_hf_model"><?php esc_html_e('موديل Hugging Face', 'products-import-ai'); ?></label></th>
                                <td>
                                    <select id="pai_hf_model">
                                        <option value="black-forest-labs/FLUX.1-schnell" <?php selected($hf_model, 'black-forest-labs/FLUX.1-schnell'); ?>>FLUX.1-schnell (سريع)</option>
                                        <option value="black-forest-labs/FLUX.1-dev" <?php selected($hf_model, 'black-forest-labs/FLUX.1-dev'); ?>>FLUX.1-dev (أعلى جودة)</option>
                                        <option value="stabilityai/stable-diffusion-xl-base-1.0" <?php selected($hf_model, 'stabilityai/stable-diffusion-xl-base-1.0'); ?>>Stable Diffusion XL</option>
                                    </select>
                                </td>
                            </tr>

                            <!-- OpenAI section -->
                            <tr class="pai-provider-openai" <?php echo $provider !== 'openai' ? 'style="display:none"' : ''; ?>>
                                <th scope="row"><label for="pai_api_key"><?php esc_html_e('مفتاح OpenAI API', 'products-import-ai'); ?></label></th>
                                <td>
                                    <input type="password" id="pai_api_key" class="regular-text" value="<?php echo esc_attr($api_key); ?>" autocomplete="off">
                                    <button type="button" id="pai-test-key" class="button"><?php esc_html_e('اختبار', 'products-import-ai'); ?></button>
                                    <span id="pai-key-status"></span>
                                </td>
                            </tr>
                            <tr class="pai-provider-openai" <?php echo $provider !== 'openai' ? 'style="display:none"' : ''; ?>>
                                <th scope="row"><label for="pai_dalle_model"><?php esc_html_e('موديل DALL-E', 'products-import-ai'); ?></label></th>
                                <td>
                                    <select id="pai_dalle_model">
                                        <option value="dall-e-3" <?php selected($dalle_model, 'dall-e-3'); ?>>DALL-E 3</option>
                                        <option value="dall-e-2" <?php selected($dalle_model, 'dall-e-2'); ?>>DALL-E 2</option>
                                    </select>
                                </td>
                            </tr>
                            <tr class="pai-provider-openai" <?php echo $provider !== 'openai' ? 'style="display:none"' : ''; ?>>
                                <th scope="row"><label for="pai_image_size"><?php esc_html_e('حجم الصورة', 'products-import-ai'); ?></label></th>
                                <td>
                                    <select id="pai_image_size">
                                        <option value="1024x1024" <?php selected($image_size, '1024x1024'); ?>>1024×1024</option>
                                        <option value="1792x1024" <?php selected($image_size, '1792x1024'); ?>>1792×1024 (عريضة)</option>
                                        <option value="1024x1792" <?php selected($image_size, '1024x1792'); ?>>1024×1792 (طويلة)</option>
                                    </select>
                                </td>
                            </tr>

                            <!-- Shared -->
                            <tr>
                                <th scope="row"><label for="pai_image_count"><?php esc_html_e('عدد الصور لكل منتج', 'products-import-ai'); ?></label></th>
                                <td>
                                    <input type="number" id="pai_image_count" min="1" max="5" value="<?php echo esc_attr($image_count); ?>">
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <button type="submit" class="button button-primary"><?php esc_html_e('حفظ الإعدادات', 'products-import-ai'); ?></button>
                        </p>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    private static function render_products_list(): void
    {
        $products = get_posts([
            'post_type'      => Product_CPT::POST_TYPE,
            'posts_per_page' => 50,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);

        if (empty($products)) {
            echo '<p class="pai-empty">' . esc_html__('لا توجد منتجات مستوردة بعد.', 'products-import-ai') . '</p>';
            return;
        }
        ?>
        <div class="pai-products-grid">
            <?php foreach ($products as $product): ?>
                <?php
                $price   = get_post_meta($product->ID, '_pai_price', true);
                $brand   = get_post_meta($product->ID, '_pai_brand', true);
                $status  = get_post_meta($product->ID, '_pai_images_status', true);
                $gallery = get_post_meta($product->ID, '_pai_gallery', true);
                $thumb   = get_the_post_thumbnail_url($product->ID, 'medium');
                ?>
                <div class="pai-product-card-admin">
                    <div class="pai-product-thumb">
                        <?php if ($thumb): ?>
                            <img src="<?php echo esc_url($thumb); ?>" alt="">
                        <?php else: ?>
                            <div class="pai-no-image"><span class="dashicons dashicons-format-image"></span></div>
                        <?php endif; ?>
                        <span class="pai-status-badge pai-status-<?php echo esc_attr($status); ?>">
                            <?php echo $status === 'done' ? esc_html__('تم', 'products-import-ai') : esc_html__('قيد الانتظار', 'products-import-ai'); ?>
                        </span>
                    </div>
                    <div class="pai-product-info">
                        <h3><?php echo esc_html($product->post_title); ?></h3>
                        <?php if ($brand): ?>
                            <span class="pai-brand"><?php echo esc_html($brand); ?></span>
                        <?php endif; ?>
                        <?php if ($price): ?>
                            <span class="pai-price"><?php echo esc_html($price); ?></span>
                        <?php endif; ?>
                        <span class="pai-images-count">
                            <?php
                            $count = is_array($gallery) ? count($gallery) : 0;
                            printf(esc_html__('%d صور', 'products-import-ai'), $count);
                            ?>
                        </span>
                    </div>
                    <div class="pai-product-actions">
                        <a href="<?php echo get_edit_post_link($product->ID); ?>" class="button button-small"><?php esc_html_e('تعديل', 'products-import-ai'); ?></a>
                        <?php if ($status !== 'done'): ?>
                            <button class="button button-small pai-regen-btn" data-id="<?php echo esc_attr($product->ID); ?>"><?php esc_html_e('توليد الصور', 'products-import-ai'); ?></button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    // ─── AJAX Handlers ─────────────────────────────────────────────

    /**
     * Handle Excel file upload and return parsed preview.
     */
    public static function ajax_upload_excel(): void
    {
        check_ajax_referer('pai_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('غير مصرح', 'products-import-ai'));
        }

        if (empty($_FILES['file'])) {
            wp_send_json_error(__('لم يتم اختيار ملف', 'products-import-ai'));
        }

        $file     = $_FILES['file'];
        $allowed  = ['xlsx', 'xls', 'csv'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed, true)) {
            wp_send_json_error(__('نوع ملف غير مدعوم. استخدم xlsx أو xls أو csv', 'products-import-ai'));
        }

        // Validate MIME type – xlsx is a ZIP archive so finfo returns various ZIP mimes depending on OS/PHP version.
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = (string) finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed_mimes = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel',
            'application/msexcel',
            'application/x-ms-excel',
            'text/csv',
            'text/plain',
            'application/octet-stream',
            'application/zip',
            'application/x-zip',
            'application/x-zip-compressed',
            'multipart/x-zip',
        ];

        // If MIME is not recognised but extension is valid, allow it (MIME detection is unreliable for xlsx on some servers).
        $is_zip_like = str_contains($mime, 'zip') || str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet');
        if (!in_array($mime, $allowed_mimes, true) && !$is_zip_like) {
            wp_send_json_error(
                __('نوع MIME غير مدعوم', 'products-import-ai') . ' (' . $mime . ')'
            );
        }

        $upload_dir = wp_upload_dir();
        $dest_dir   = $upload_dir['basedir'] . '/pai-imports';
        wp_mkdir_p($dest_dir);

        $filename = wp_unique_filename($dest_dir, sanitize_file_name($file['name']));
        $dest     = $dest_dir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            wp_send_json_error(__('فشل في رفع الملف', 'products-import-ai'));
        }

        try {
            $result = Excel_Reader::parse($dest);
        } catch (\Throwable $e) {
            @unlink($dest);
            wp_send_json_error(__('فشل في قراءة الملف: ', 'products-import-ai') . $e->getMessage());
        }

        if (empty($result['rows'])) {
            @unlink($dest);
            wp_send_json_error(__('الملف لا يحتوي على بيانات', 'products-import-ai'));
        }

        // Store file path in transient for import step.
        set_transient('pai_import_file', $dest, HOUR_IN_SECONDS);
        set_transient('pai_import_data', $result, HOUR_IN_SECONDS);

        wp_send_json_success([
            'headers' => $result['headers'],
            'rows'    => array_slice($result['rows'], 0, 100), // Preview max 100.
            'total'   => count($result['rows']),
            'file'    => $filename,
        ]);
    }

    /**
     * Import products from the parsed Excel data.
     */
    public static function ajax_import_products(): void
    {
        check_ajax_referer('pai_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('غير مصرح', 'products-import-ai'));
        }

        $data = get_transient('pai_import_data');
        if (!$data || empty($data['rows'])) {
            wp_send_json_error(__('لا توجد بيانات للاستيراد. أعد رفع الملف.', 'products-import-ai'));
        }

        $imported_ids = [];
        foreach ($data['rows'] as $row) {
            $post_id = Product_CPT::create_product($row);
            if (!is_wp_error($post_id)) {
                $imported_ids[] = $post_id;
            }
        }

        delete_transient('pai_import_data');
        $file = get_transient('pai_import_file');
        if ($file && file_exists($file)) {
            @unlink($file);
        }
        delete_transient('pai_import_file');

        wp_send_json_success([
            'imported' => count($imported_ids),
            'ids'      => $imported_ids,
        ]);
    }

    /**
     * Generate AI images for a single product (called per-product via AJAX).
     */
    public static function ajax_generate_images(): void
    {
        check_ajax_referer('pai_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('غير مصرح', 'products-import-ai'));
        }

        $post_id = absint($_POST['product_id'] ?? 0);
        if (!$post_id || get_post_type($post_id) !== Product_CPT::POST_TYPE) {
            wp_send_json_error(__('منتج غير صحيح', 'products-import-ai'));
        }

        $raw = get_post_meta($post_id, '_pai_raw_data', true);
        $data = $raw ? json_decode($raw, true) : [];

        if (empty($data['name'])) {
            $data['name'] = get_the_title($post_id);
        }

        $image_count = (int) get_option('pai_image_count', 5);
        $image_urls  = AI_Generator::generate_images($data, $image_count);

        if (empty($image_urls)) {
            wp_send_json_error(__('فشل في توليد الصور. تأكد من مفتاح API.', 'products-import-ai'));
        }

        $attached = 0;
        foreach ($image_urls as $i => $url) {
            $result = Product_CPT::attach_image($post_id, $url, $i);
            if (!is_wp_error($result)) {
                $attached++;
            }
        }

        update_post_meta($post_id, '_pai_images_status', 'done');

        wp_send_json_success([
            'product_id' => $post_id,
            'images'     => $attached,
            'title'      => get_the_title($post_id),
        ]);
    }

    /**
     * Save plugin settings.
     */
    public static function ajax_save_settings(): void
    {
        check_ajax_referer('pai_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('غير مصرح', 'products-import-ai'));
        }

        $provider    = sanitize_text_field($_POST['provider'] ?? 'huggingface');
        $hf_api_key  = sanitize_text_field($_POST['hf_api_key'] ?? '');
        $hf_model    = sanitize_text_field($_POST['hf_model'] ?? 'black-forest-labs/FLUX.1-schnell');
        $api_key     = sanitize_text_field($_POST['api_key'] ?? '');
        $dalle_model = sanitize_text_field($_POST['dalle_model'] ?? 'dall-e-3');
        $image_size  = sanitize_text_field($_POST['image_size'] ?? '1024x1024');
        $image_count = absint($_POST['image_count'] ?? 5);

        // Validate allowed values.
        if (!in_array($provider, ['huggingface', 'openai'], true)) {
            $provider = 'huggingface';
        }
        $allowed_hf_models = [
            'black-forest-labs/FLUX.1-schnell',
            'black-forest-labs/FLUX.1-dev',
            'stabilityai/stable-diffusion-xl-base-1.0',
        ];
        if (!in_array($hf_model, $allowed_hf_models, true)) {
            $hf_model = 'black-forest-labs/FLUX.1-schnell';
        }
        if (!in_array($dalle_model, ['dall-e-2', 'dall-e-3'], true)) {
            $dalle_model = 'dall-e-3';
        }
        if (!in_array($image_size, ['1024x1024', '1792x1024', '1024x1792'], true)) {
            $image_size = '1024x1024';
        }
        $image_count = max(1, min(5, $image_count));

        update_option('pai_image_provider', $provider);
        update_option('pai_hf_api_key', $hf_api_key);
        update_option('pai_hf_model', $hf_model);
        update_option('pai_openai_api_key', $api_key);
        update_option('pai_dalle_model', $dalle_model);
        update_option('pai_image_size', $image_size);
        update_option('pai_image_count', $image_count);

        wp_send_json_success(__('تم حفظ الإعدادات', 'products-import-ai'));
    }
}
