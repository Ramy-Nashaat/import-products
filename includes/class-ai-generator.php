<?php

namespace PAI;

defined('ABSPATH') || exit;

class AI_Generator
{
    private const DALLE_URL        = 'https://api.openai.com/v1/images/generations';
    private const HF_INFERENCE_URL = 'https://router.huggingface.co/hf-inference/models/';
    private const HF_DEFAULT_MODEL = 'black-forest-labs/FLUX.1-schnell';

    /**
     * Generate images for a product. Routes to the configured provider.
     *
     * @param  array  $product_data  Product data with name, description, features, category.
     * @param  int    $count         Number of images to generate.
     * @return string[]              Array of image URLs or localfile:// paths.
     */
    public static function generate_images(array $product_data, int $count = 5): array
    {
        $provider = get_option('pai_image_provider', 'huggingface');

        if ($provider === 'huggingface') {
            return self::generate_images_hf($product_data, $count);
        }

        // ── OpenAI DALL-E ─────────────────────────────────────────
        $api_key = get_option('pai_openai_api_key', '');
        if (empty($api_key)) {
            return [];
        }

        $model = get_option('pai_dalle_model', 'dall-e-3');
        $size  = get_option('pai_image_size', '1024x1024');

        $prompts    = self::build_prompts($product_data, $count);
        $image_urls = [];

        foreach ($prompts as $prompt) {
            $body = [
                'model'  => $model,
                'prompt' => $prompt,
                'n'      => 1,
                'size'   => $size,
            ];

            $response = wp_remote_post(self::DALLE_URL, [
                'timeout' => 120,
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'body' => wp_json_encode($body),
            ]);

            if (is_wp_error($response)) {
                continue;
            }

            $status = wp_remote_retrieve_response_code($response);
            $result = json_decode(wp_remote_retrieve_body($response), true);

            if ($status === 200 && !empty($result['data'][0]['url'])) {
                $image_urls[] = $result['data'][0]['url'];
            }
        }

        return $image_urls;
    }

    /**
     * Generate images via Hugging Face Inference API.
     * Returns localfile:// paths pointing to saved temp files.
     */
    private static function generate_images_hf(array $product_data, int $count): array
    {
        $api_key = get_option('pai_hf_api_key', '');
        if (empty($api_key)) {
            return [];
        }

        $model   = get_option('pai_hf_model', self::HF_DEFAULT_MODEL);
        $prompts = self::build_prompts($product_data, $count);
        $results = [];

        foreach ($prompts as $prompt) {
            $response = wp_remote_post(self::HF_INFERENCE_URL . $model, [
                'timeout' => 120,
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type'  => 'application/json',
                    'x-wait-for-model' => 'true',
                ],
                'body' => wp_json_encode(['inputs' => $prompt]),
            ]);

            if (is_wp_error($response)) {
                continue;
            }

            $code = wp_remote_retrieve_response_code($response);
            if ($code !== 200) {
                continue;
            }

            $binary = wp_remote_retrieve_body($response);
            if (empty($binary)) {
                continue;
            }

            // Verify we got actual image bytes, not a JSON error response.
            $first = substr($binary, 0, 4);
            $is_png  = $first === "\x89PNG";
            $is_jpeg = substr($binary, 0, 2) === "\xFF\xD8";
            if (!$is_png && !$is_jpeg) {
                continue;
            }

            $ext = $is_png ? 'png' : 'jpg';
            $tmp = tempnam(sys_get_temp_dir(), 'pai_hf_') . '.' . $ext;
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            file_put_contents($tmp, $binary);
            $results[] = 'localfile://' . $tmp;
        }

        return $results;
    }

    /**
     * Build varied prompts for different angles/styles of product images.
     */
    private static function build_prompts(array $data, int $count): array
    {
        $name        = $data['name'] ?? 'Product';
        $description = $data['description'] ?? '';
        $features    = $data['features'] ?? '';
        $category    = $data['category'] ?? '';

        $context = $name;
        if ($description) {
            $context .= ': ' . $description;
        }
        if ($features) {
            $context .= '. Features: ' . $features;
        }
        if ($category) {
            $context .= '. Category: ' . $category;
        }

        // Limit context length for API.
        $context = mb_substr($context, 0, 500);

        $styles = [
            "Professional product photography of {$context}. Clean white background, studio lighting, high-end commercial shot, sharp focus, centered composition.",
            "Lifestyle product photo of {$context}. Natural setting, warm lighting, product in use, realistic scene, professional quality.",
            "Close-up detail shot of {$context}. Macro photography, showing texture and quality details, soft bokeh background, studio lighting.",
            "Creative angled product photo of {$context}. Dynamic 45-degree angle, dramatic lighting with soft shadows, modern minimalist backdrop.",
            "Product showcase of {$context}. Premium presentation, elegant dark background, accent lighting, luxury feel, advertising quality.",
        ];

        return array_slice($styles, 0, $count);
    }

    /**
     * Test an OpenAI API key.
     */
    public static function test_api_key(string $api_key): bool
    {
        $response = wp_remote_get('https://api.openai.com/v1/models', [
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
            ],
        ]);

        return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
    }

    /**
     * Test a Hugging Face API key by calling whoami endpoint.
     */
    public static function test_hf_api_key(string $api_key): bool
    {
        $response = wp_remote_get('https://huggingface.co/api/whoami-v2', [
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
            ],
        ]);

        return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
    }
}
