<?php

namespace PAI;

defined('ABSPATH') || exit;

class Shortcode
{
    public static function init(): void
    {
        add_shortcode('pai_products', [self::class, 'render']);
    }

    /**
     * [pai_products columns="3" limit="48" category="" brand="" orderby="date" order="DESC"]
     */
    public static function render(array $atts = []): string
    {
        $atts = shortcode_atts([
            'columns'  => 3,
            'limit'    => 48,
            'category' => '',
            'brand'    => '',
            'orderby'  => 'date',
            'order'    => 'DESC',
            'search'   => '1',  // show search bar
            'filters'  => '1',  // show filter bar
        ], $atts, 'pai_products');

        $args = [
            'post_type'      => Product_CPT::POST_TYPE,
            'posts_per_page' => (int) $atts['limit'],
            'orderby'        => $atts['orderby'],
            'order'          => $atts['order'],
            'post_status'    => 'publish',
        ];

        if (!empty($atts['category'])) {
            $args['tax_query'] = [[
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => sanitize_text_field($atts['category']),
            ]];
        }

        if (!empty($atts['brand'])) {
            $args['meta_query'] = [[
                'key'     => '_pai_brand',
                'value'   => sanitize_text_field($atts['brand']),
                'compare' => '=',
            ]];
        }

        $products = new \WP_Query($args);

        if (!$products->have_posts()) {
            return '<p class="pai-no-products">' . esc_html__('لا توجد منتجات لعرضها', 'products-import-ai') . '</p>';
        }

        // Collect all categories & brands for filter bar.
        $all_cats   = [];
        $all_brands = [];
        $product_items = [];

        while ($products->have_posts()) {
            $products->the_post();
            $pid      = get_the_ID();
            $price    = get_post_meta($pid, '_pai_price', true);
            $sku      = get_post_meta($pid, '_pai_sku', true);
            $brand    = get_post_meta($pid, '_pai_brand', true);
            $features = get_post_meta($pid, '_pai_features', true);
            $gallery  = get_post_meta($pid, '_pai_gallery', true);
            $gallery  = is_array($gallery) ? $gallery : [];
            $cats     = get_the_terms($pid, 'product_cat');
            $cat_name = ($cats && !is_wp_error($cats)) ? $cats[0]->name : '';
            $cat_slug = ($cats && !is_wp_error($cats)) ? $cats[0]->slug : '';

            if ($cat_name) $all_cats[$cat_slug] = $cat_name;
            if ($brand)    $all_brands[]         = $brand;

            $product_items[] = [
                'id'       => $pid,
                'title'    => get_the_title(),
                'content'  => get_the_content(),
                'price'    => $price,
                'sku'      => $sku,
                'brand'    => $brand,
                'features' => $features,
                'gallery'  => $gallery,
                'cat_name' => $cat_name,
                'cat_slug' => $cat_slug,
                'thumb'    => get_the_post_thumbnail_url($pid, 'large'),
            ];
        }
        wp_reset_postdata();

        $all_brands = array_values(array_unique($all_brands));
        $columns    = max(1, min(6, (int) $atts['columns']));
        $show_search  = $atts['search'] === '1';
        $show_filters = $atts['filters'] === '1';

        ob_start();
        ?>
        <div class="pai-wrap-outer" dir="rtl">

            <?php if ($show_search || $show_filters): ?>
            <div class="pai-toolbar">
                <?php if ($show_search): ?>
                <div class="pai-search-box">
                    <svg class="pai-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" id="pai-search-input" placeholder="<?php esc_attr_e('ابحث عن منتج...', 'products-import-ai'); ?>" autocomplete="off">
                </div>
                <?php endif; ?>

                <?php if ($show_filters && (!empty($all_cats) || !empty($all_brands))): ?>
                <div class="pai-filters">
                    <button class="pai-filter-btn active" data-filter="all"><?php esc_html_e('الكل', 'products-import-ai'); ?></button>
                    <?php foreach ($all_cats as $slug => $name): ?>
                        <button class="pai-filter-btn" data-filter="cat:<?php echo esc_attr($slug); ?>"><?php echo esc_html($name); ?></button>
                    <?php endforeach; ?>
                    <?php foreach ($all_brands as $br): ?>
                        <button class="pai-filter-btn" data-filter="brand:<?php echo esc_attr($br); ?>"><?php echo esc_html($br); ?></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="pai-results-count">
                    <span id="pai-count"><?php echo count($product_items); ?></span> <?php esc_html_e('منتج', 'products-import-ai'); ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="pai-products-showcase pai-cols-<?php echo esc_attr($columns); ?>" id="pai-products-grid">
                <?php foreach ($product_items as $p): ?>
                <article class="pai-product"
                    data-title="<?php echo esc_attr(mb_strtolower($p['title'])); ?>"
                    data-cat="<?php echo esc_attr($p['cat_slug']); ?>"
                    data-brand="<?php echo esc_attr(mb_strtolower($p['brand'])); ?>"
                    data-id="<?php echo esc_attr($p['id']); ?>">

                    <div class="pai-product-images">
                        <?php if (!empty($p['gallery'])): ?>
                            <div class="pai-carousel">
                                <div class="pai-carousel-track">
                                    <?php foreach ($p['gallery'] as $img_id): ?>
                                        <div class="pai-carousel-slide">
                                            <img src="<?php echo esc_url(wp_get_attachment_image_url($img_id, 'large')); ?>"
                                                 alt="<?php echo esc_attr($p['title']); ?>" loading="lazy">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (count($p['gallery']) > 1): ?>
                                    <button class="pai-carousel-btn pai-prev" aria-label="السابق">‹</button>
                                    <button class="pai-carousel-btn pai-next" aria-label="التالي">›</button>
                                    <div class="pai-carousel-dots">
                                        <?php foreach ($p['gallery'] as $i => $img_id): ?>
                                            <span class="pai-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-index="<?php echo esc_attr($i); ?>"></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($p['thumb']): ?>
                            <img src="<?php echo esc_url($p['thumb']); ?>" alt="<?php echo esc_attr($p['title']); ?>" loading="lazy">
                        <?php else: ?>
                            <div class="pai-placeholder-img">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                            </div>
                        <?php endif; ?>

                        <?php if ($p['cat_name']): ?>
                            <span class="pai-product-cat-badge"><?php echo esc_html($p['cat_name']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="pai-product-body">
                        <div class="pai-product-meta-top">
                            <?php if ($p['brand']): ?>
                                <span class="pai-product-brand"><?php echo esc_html($p['brand']); ?></span>
                            <?php endif; ?>
                            <?php if ($p['sku']): ?>
                                <span class="pai-product-sku"># <?php echo esc_html($p['sku']); ?></span>
                            <?php endif; ?>
                        </div>

                        <h3 class="pai-product-title"><?php echo esc_html($p['title']); ?></h3>

                        <?php if ($p['content']): ?>
                            <p class="pai-product-desc"><?php echo esc_html(wp_trim_words(strip_tags($p['content']), 18)); ?></p>
                        <?php endif; ?>

                        <?php if ($p['features']): ?>
                            <div class="pai-product-features">
                                <?php
                                $feats = preg_split('/[,،\n]+/', $p['features']);
                                foreach (array_slice($feats, 0, 3) as $feat):
                                    $feat = trim($feat);
                                    if ($feat):
                                ?>
                                    <span class="pai-feature-tag"><?php echo esc_html($feat); ?></span>
                                <?php endif; endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="pai-product-footer">
                            <?php if ($p['price']): ?>
                                <div class="pai-product-price">
                                    <?php echo esc_html($p['price']); ?>
                                    <span class="pai-currency">ج.م</span>
                                </div>
                            <?php endif; ?>
                            <button class="pai-btn-details" data-id="<?php echo esc_attr($p['id']); ?>"><?php esc_html_e('التفاصيل', 'products-import-ai'); ?></button>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <p class="pai-no-results" style="display:none"><?php esc_html_e('لا توجد نتائج للبحث', 'products-import-ai'); ?></p>
        </div>

        <!-- Lightbox -->
        <div class="pai-lightbox" id="pai-lightbox" role="dialog" aria-modal="true">
            <button class="pai-lightbox-close" aria-label="إغلاق">&times;</button>
            <button class="pai-lightbox-nav pai-lightbox-prev" aria-label="السابق">‹</button>
            <img src="" alt="" id="pai-lightbox-img">
            <button class="pai-lightbox-nav pai-lightbox-next" aria-label="التالي">›</button>
        </div>
        <?php
        return ob_get_clean();
    }
}
