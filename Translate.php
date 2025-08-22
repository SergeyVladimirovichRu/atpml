<?php
/**
 * Plugin Name: Auto Translate Posts for Multilingual
 * Plugin URI: https://sergey-vladimirovich.ru/
 * Description: Automatically creates translated posts in English when publishing in Russian
 * Version: 1.0.0
 * Author: sergeyvladimirovich
 * License: GPL v2 or later
 * Text Domain: atpml
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class ATPML_Auto_Translate_Posts {

    private $prefix = 'atpml_';
    private $api_key = '';
    private $api_service = 'deepl';

    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_init', array($this, 'check_admin_access'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('save_post', array($this, 'auto_translate_post'), 10, 3);
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        $this->api_key = get_option($this->prefix . 'api_key', '');
        $this->api_service = get_option($this->prefix . 'api_service', 'deepl');
    }

    /**
     * Check if current user is administrator
     */
    public function check_admin_access() {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have sufficient permissions to access this page.', 'atpml'),
                esc_html__('Access Denied', 'atpml'),
                array('response' => 403)
            );
        }
    }

    /**
     * Load plugin textdomain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain('atpml', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('Auto Translate Settings', 'atpml'),
            __('Auto Translate', 'atpml'),
            'manage_options',
            'atpml-settings',
            array($this, 'settings_page')
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting($this->prefix . 'settings_group', $this->prefix . 'api_key', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        register_setting($this->prefix . 'settings_group', $this->prefix . 'api_service', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'deepl'
        ));

        register_setting($this->prefix . 'settings_group', $this->prefix . 'enabled_post_types', array(
            'type' => 'array',
            'sanitize_callback' => array($this, 'sanitize_array'),
            'default' => array('post')
        ));
    }

    /**
     * Sanitize array input
     */
    public function sanitize_array($input) {
        if (!is_array($input)) {
            return array();
        }
        return array_map('sanitize_text_field', $input);
    }

    /**
     * Settings page
     */
    public function settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields($this->prefix . 'settings_group');
                do_settings_sections($this->prefix . 'settings_group');
                ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="<?php echo esc_attr($this->prefix); ?>api_key">
                                <?php esc_html_e('API Key', 'atpml'); ?>
                            </label>
                        </th>
                        <td>
                            <input type="password"
                                   id="<?php echo esc_attr($this->prefix); ?>api_key"
                                   name="<?php echo esc_attr($this->prefix); ?>api_key"
                                   value="<?php echo esc_attr($this->api_key); ?>"
                                   class="regular-text">
                            <p class="description">
                                <?php esc_html_e('Enter your translation API key', 'atpml'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="<?php echo esc_attr($this->prefix); ?>api_service">
                                <?php esc_html_e('Translation Service', 'atpml'); ?>
                            </label>
                        </th>
                        <td>
                            <select id="<?php echo esc_attr($this->prefix); ?>api_service"
                                    name="<?php echo esc_attr($this->prefix); ?>api_service">
                                <option value="deepl" <?php selected($this->api_service, 'deepl'); ?>>
                                    DeepL
                                </option>
                                <option value="google" <?php selected($this->api_service, 'google'); ?>>
                                    Google Translate
                                </option>
                                <option value="yandex" <?php selected($this->api_service, 'yandex'); ?>>
                                    Yandex Translate
                                </option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Post Types', 'atpml'); ?>
                        </th>
                        <td>
                            <?php
                            $post_types = get_post_types(array('public' => true), 'objects');
                            $enabled_types = get_option($this->prefix . 'enabled_post_types', array('post'));

                            foreach ($post_types as $post_type) {
                                if ($post_type->name === 'attachment') continue;
                                ?>
                                <label>
                                    <input type="checkbox"
                                           name="<?php echo esc_attr($this->prefix); ?>enabled_post_types[]"
                                           value="<?php echo esc_attr($post_type->name); ?>"
                                           <?php checked(in_array($post_type->name, $enabled_types, true)); ?>>
                                    <?php echo esc_html($post_type->label); ?>
                                </label><br>
                                <?php
                            }
                            ?>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Auto translate post when published
     */
    public function auto_translate_post($post_id, $post, $update) {
        // Проверяем права
        if (!current_user_can('publish_posts')) {
            return;
        }

        // Проверяем автосохранение
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Проверяем ревизию
        if (wp_is_post_revision($post_id)) {
            return;
        }

        // Проверяем тип поста
        $enabled_types = get_option($this->prefix . 'enabled_post_types', array('post'));
        if (!in_array($post->post_type, $enabled_types, true)) {
            return;
        }

        // Проверяем статус поста
        if ($post->post_status !== 'publish') {
            return;
        }

        // Проверяем, не является ли пост уже переводом
        if (get_post_meta($post_id, $this->prefix . 'is_translation', true)) {
            return;
        }

        // Проверяем язык оригинала
        $content = $post->post_content . ' ' . $post->post_title;
        if (!$this->is_russian_text($content)) {
            return;
        }

        // Проверяем, не создан ли уже перевод
        $translated_id = get_post_meta($post_id, $this->prefix . 'translated_post_id', true);
        if ($translated_id && get_post_status($translated_id) === 'publish') {
            return;
        }

        // Создаем перевод
        $this->create_translation($post_id, $post);
    }

    /**
     * Check if text is in Russian
     */
    private function is_russian_text($text) {
        return preg_match('/[А-Яа-яЁё]/u', $text);
    }

    /**
     * Create translated post
     */
    private function create_translation($original_id, $original_post) {
        // Переводим заголовок и контент
        $translated_title = $this->translate_text($original_post->post_title, 'ru', 'en');
        $translated_content = $this->translate_text($original_post->post_content, 'ru', 'en');

        if (!$translated_title || !$translated_content) {
            error_log('ATPML: Translation failed for post ' . $original_id);
            return false;
        }

        // Создаем новый пост
        $translated_post = array(
            'post_title'    => wp_strip_all_tags($translated_title),
            'post_content'  => $translated_content,
            'post_status'   => 'publish',
            'post_type'     => $original_post->post_type,
            'post_author'   => $original_post->post_author,
            'post_excerpt'  => $original_post->post_excerpt ?
                $this->translate_text($original_post->post_excerpt, 'ru', 'en') : '',
        );

        $translated_id = wp_insert_post(wp_slash($translated_post));

        if (is_wp_error($translated_id)) {
            error_log('ATPML: Error creating translated post: ' . $translated_id->get_error_message());
            return false;
        }

        // Копируем метаданные
        $this->copy_post_meta($original_id, $translated_id);

        // Копируем таксономии
        $this->copy_post_taxonomies($original_id, $translated_id);

        // Копируем избранное изображение
        $this->copy_featured_image($original_id, $translated_id);

        // Сохраняем связь между постами
        update_post_meta($original_id, $this->prefix . 'translated_post_id', $translated_id);
        update_post_meta($translated_id, $this->prefix . 'original_post_id', $original_id);
        update_post_meta($translated_id, $this->prefix . 'is_translation', true);

        // Добавляем EN к slug
        $this->update_post_slug($translated_id, 'en');

        return true;
    }

    /**
     * Update post slug with language suffix
     */
    private function update_post_slug($post_id, $lang) {
        $post = get_post($post_id);
        $new_slug = $post->post_name . '-' . strtolower($lang);

        wp_update_post(array(
            'ID' => $post_id,
            'post_name' => $new_slug
        ));
    }

    /**
     * Copy post meta data
     */
    private function copy_post_meta($source_id, $target_id) {
        $meta_data = get_post_meta($source_id);

        foreach ($meta_data as $key => $values) {
            // Пропускаем служебные метаданные
            if ($this->should_skip_meta($key)) {
                continue;
            }

            foreach ($values as $value) {
                $value = maybe_unserialize($value);
                update_post_meta($target_id, $key, wp_slash($value));
            }
        }
    }

    /**
     * Check if meta key should be skipped
     */
    private function should_skip_meta($key) {
        $skip_keys = array(
            '_edit_lock',
            '_edit_last',
            $this->prefix . 'translated_post_id',
            $this->prefix . 'original_post_id',
            $this->prefix . 'is_translation'
        );

        return in_array($key, $skip_keys, true) ||
               strpos($key, '_wp_') === 0;
    }

    /**
     * Copy post taxonomies
     */
    private function copy_post_taxonomies($source_id, $target_id) {
        $taxonomies = get_object_taxonomies(get_post_type($source_id));

        foreach ($taxonomies as $taxonomy) {
            $terms = wp_get_object_terms($source_id, $taxonomy, array('fields' => 'ids'));
            if (!empty($terms) && !is_wp_error($terms)) {
                wp_set_object_terms($target_id, $terms, $taxonomy);
            }
        }
    }

    /**
     * Copy featured image
     */
    private function copy_featured_image($source_id, $target_id) {
        $thumb_id = get_post_thumbnail_id($source_id);
        if ($thumb_id) {
            set_post_thumbnail($target_id, $thumb_id);
        }
    }

    /**
     * Translate text using API
     */
    private function translate_text($text, $source_lang, $target_lang) {
        if (empty($text) || empty($this->api_key)) {
            return $text;
        }

        // Ограничиваем длину текста для API
        $text = substr($text, 0, 5000);

        try {
            switch ($this->api_service) {
                case 'deepl':
                    return $this->translate_deepl($text, $source_lang, $target_lang);
                case 'google':
                    return $this->translate_google($text, $source_lang, $target_lang);
                case 'yandex':
                    return $this->translate_yandex($text, $source_lang, $target_lang);
                default:
                    return $text;
            }
        } catch (Exception $e) {
            error_log('ATPML: Translation error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Translate using DeepL API
     */
    private function translate_deepl($text, $source_lang, $target_lang) {
        $url = 'https://api.deepl.com/v2/translate';

        $response = wp_remote_post($url, array(
            'body' => array(
                'auth_key' => $this->api_key,
                'text' => $text,
                'source_lang' => strtoupper($source_lang),
                'target_lang' => strtoupper($target_lang),
                'tag_handling' => 'html'
            ),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            throw new Exception(esc_html($response->get_error_message()));
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['translations'][0]['text'])) {
            return sanitize_text_field($data['translations'][0]['text']);
        }

        throw new Exception('DeepL API error: ' . esc_html($body));
    }

    /**
     * Translate using Google Translate API
     */
    private function translate_google($text, $source_lang, $target_lang) {
        $url = 'https://translation.googleapis.com/language/translate/v2';

        $response = wp_remote_post($url, array(
            'body' => array(
                'q' => $text,
                'source' => $source_lang,
                'target' => $target_lang,
                'format' => 'html',
                'key' => $this->api_key
            ),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            throw new Exception(esc_html($response->get_error_message()));
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['data']['translations'][0]['translatedText'])) {
            return wp_kses_post($data['data']['translations'][0]['translatedText']);
        }

        throw new Exception('Google Translate API error: ' . esc_html($body));
    }

    /**
     * Translate using Yandex Translate API
     */
    private function translate_yandex($text, $source_lang, $target_lang) {
        $url = 'https://translate.yandex.net/api/v1.5/tr.json/translate';

        $response = wp_remote_post($url, array(
            'body' => array(
                'text' => $text,
                'lang' => $source_lang . '-' . $target_lang,
                'format' => 'html',
                'key' => $this->api_key
            ),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            throw new Exception(esc_html($response->get_error_message()));
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['text'][0])) {
            return wp_kses_post($data['text'][0]);
        }

        throw new Exception('Yandex Translate API error: ' . esc_html($body));
    }
}

// Initialize the plugin
function atpml_init() {
    new ATPML_Auto_Translate_Posts();
}
add_action('plugins_loaded', 'atpml_init');

// Activation hook
register_activation_hook(__FILE__, 'atpml_activate');
function atpml_activate() {
    if (!current_user_can('activate_plugins')) {
        return;
    }

    // Проверяем версию PHP
    if (version_compare(PHP_VERSION, '8.0.0', '<')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(esc_html__('This plugin requires PHP 8.0 or higher.', 'atpml'));
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'atpml_deactivate');
function atpml_deactivate() {
    // Cleanup if needed
}
