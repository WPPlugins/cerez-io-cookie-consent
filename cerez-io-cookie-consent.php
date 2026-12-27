<?php
/**
 * Plugin Name:       cerez.io Cookie Consent
 * Plugin URI:        https://cerez.io/cerez-yonetimi
 * Description:       Adds the cerez.io cookie consent banner to your site with a single site key. Banner design, texts and categories are managed in the cerez.io dashboard.
 * Version:           1.3.0
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Author:            cerez.io
 * Author URI:        https://cerez.io
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cerez-io-cookie-consent
 * Domain Path:       /languages
 */

/*
 * 1.3.0 (K-28, 2026-12-21): WordPress.org için yeni ad. Slug ve metin alanı cerez-io-cookie-consent; sınıf, seçenek, ayar grubu
 *    ve HTML kimlikleri cerezio_cc önekiyle. Eski ZIP sürümünün (cerezbanner/) seçeneği cerezbanner_options yeni seçenek henüz
 *    yokken bir kez kopyalanır: önce bu eklentiyi kurup etkinleştiren kullanıcının site anahtarı korunur. Eski seçenek
 *    silinmez (eski eklenti hâlâ kuruluysa onu bozmasın); eski eklenti silinince kendi uninstall.php'si onu kaldırır.
 *    load_plugin_textdomain() kaldırıldı (Plugin Check uyarısı): WordPress 6.8'den beri etkin eklentinin Domain Path'i
 *    (/languages) çekirdekçe kaydedilir ve çeviri gerektiğinde kendiliğinden yüklenir; translate.wordpress.org çevirileri de.
 *
 * 1.2.0 (Faz 6 d, 2026-11-06):
 *  - Ayar ekranında yalnız site anahtarı ve banner dili. Sunucu adresi ayar değildir; varsayılan https://cerez.io,
 *    yalnız wp-config.php'de CEREZIO_HOST sabitiyle (yerel test) değişir.
 *  - Eklentinin kendisi dışarıya istek atmaz: etkinleştirme, ayar ekranı ve yönetim panelinde uzak kaynak yüklenmez;
 *    sitede yalnız cerez.io yükleyicisi (sdk/loader.js) basılır, rızaya bağlı her şeyi o yönetir.
 *  - Yükleyici senkron ve wp_head'in en başında (async/defer yok): rızadan önce engelleme ve Consent Mode varsayılanı
 *    diğer betiklerden önce çalışır.
 *  - Kaldırınca ayar silinir (uninstall.php).
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Cerezio_Cookie_Consent
{
    const OPTION = 'cerezio_cc_options';
    /** 1.2.0 ve öncesinin (eski ZIP, cerezbanner/ klasörü) seçeneği; yalnız taşımada okunur */
    const ESKI_OPTION = 'cerezbanner_options';
    const SLUG = 'cerez-io-cookie-consent';
    const DILLER = ['auto', 'tr', 'en', 'de'];

    public static function init()
    {
        self::migrate();
        $p = new self();
        add_action('admin_menu', [$p, 'add_admin_menu']);
        add_action('admin_init', [$p, 'register_settings']);
        // PHP_INT_MIN: wp_head içinde her şeyden önce (senkron yükleyici ilk çalışmalı)
        add_action('wp_head', [$p, 'inject_script'], PHP_INT_MIN);
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$p, 'add_settings_link']);
    }

    /**
     * Eski sürümün ayarını yeni seçeneğe bir kez kopyalar. Yeni seçenek varsa (kaydedilmiş ya da boş bırakılmış) dokunmaz.
     */
    public static function migrate()
    {
        if (false !== get_option(self::OPTION)) {
            return;
        }
        $eski = get_option(self::ESKI_OPTION);
        if (is_array($eski)) {
            add_option(self::OPTION, $eski);
        }
    }

    public static function options()
    {
        $o = get_option(self::OPTION, []);

        return [
            'api_key'  => isset($o['api_key']) ? (string) $o['api_key'] : '',
            'language' => isset($o['language']) && in_array($o['language'], self::DILLER, true) ? $o['language'] : 'auto',
        ];
    }

    /** Sunucu adresi: yalnız CEREZIO_HOST sabiti (wp-config.php) değiştirir */
    public static function host()
    {
        $host = defined('CEREZIO_HOST') ? (string) CEREZIO_HOST : 'https://cerez.io';

        return untrailingslashit(esc_url_raw($host));
    }

    public function add_admin_menu()
    {
        add_options_page(
            __('cerez.io Settings', 'cerez-io-cookie-consent'),
            'cerez.io',
            'manage_options',
            self::SLUG,
            [$this, 'settings_page']
        );
    }

    public function register_settings()
    {
        register_setting('cerezio_cc_settings', self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize'],
            'default'           => ['api_key' => '', 'language' => 'auto'],
        ]);
    }

    public function sanitize($input)
    {
        $key = isset($input['api_key']) ? trim(sanitize_text_field($input['api_key'])) : '';
        if ($key !== '' && !preg_match('/^[A-Za-z0-9]{20,64}$/', $key)) {
            add_settings_error(self::OPTION, 'cerezio_cc_key', __('The site key may only contain letters and digits (20-64 characters).', 'cerez-io-cookie-consent'));
            $key = self::options()['api_key'];
        }
        $lang = isset($input['language']) && in_array($input['language'], self::DILLER, true) ? $input['language'] : 'auto';

        return ['api_key' => $key, 'language' => $lang];
    }

    public function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $o = self::options();
        $diller = [
            'auto' => __('Automatic (dashboard setting)', 'cerez-io-cookie-consent'),
            'tr'   => 'Türkçe',
            'en'   => 'English',
            'de'   => 'Deutsch',
        ];
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('cerez.io Settings', 'cerez-io-cookie-consent'); ?></h1>
            <p><?php echo esc_html__('Enter your site key from the cerez.io dashboard. Banner design, texts and cookie categories are managed in the dashboard.', 'cerez-io-cookie-consent'); ?></p>
            <?php settings_errors(self::OPTION); ?>
            <form method="post" action="options.php">
                <?php settings_fields('cerezio_cc_settings'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="cerezio-cc-api-key"><?php echo esc_html__('Site key', 'cerez-io-cookie-consent'); ?></label></th>
                        <td>
                            <input type="text" id="cerezio-cc-api-key" name="<?php echo esc_attr(self::OPTION); ?>[api_key]"
                                   value="<?php echo esc_attr($o['api_key']); ?>" class="regular-text code" autocomplete="off" spellcheck="false"
                                   aria-describedby="cerezio-cc-api-key-help">
                            <p class="description" id="cerezio-cc-api-key-help"><?php
                                printf(
                                    /* translators: %s: link to the cerez.io dashboard installation page */
                                    esc_html__('Find it in the cerez.io dashboard under %s. Leave empty to turn the banner off.', 'cerez-io-cookie-consent'),
                                    '<a href="' . esc_url(self::host() . '/dashboard/installation') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Installation', 'cerez-io-cookie-consent') . '</a>'
                                );
                            ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cerezio-cc-language"><?php echo esc_html__('Banner language', 'cerez-io-cookie-consent'); ?></label></th>
                        <td>
                            <select id="cerezio-cc-language" name="<?php echo esc_attr(self::OPTION); ?>[language]">
                                <?php foreach ($diller as $kod => $ad) : ?>
                                    <option value="<?php echo esc_attr($kod); ?>" <?php selected($o['language'], $kod); ?>><?php echo esc_html($ad); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>
                <?php submit_button(__('Save Settings', 'cerez-io-cookie-consent')); ?>
            </form>
        </div>
        <?php
    }

    public function inject_script()
    {
        if (is_admin() || is_feed()) {
            return;
        }
        $o = self::options();
        // 1.1.0'dan kalan "Banner aktif" kapalıysa ayarlar yeniden kaydedilene kadar kapalı kalır
        $eski = get_option(self::OPTION, []);
        if ($o['api_key'] === '' || (isset($eski['enabled']) && empty($eski['enabled']))) {
            return;
        }
        $atr = [
            'src'            => self::host() . '/sdk/loader.js',
            'data-cerez-key' => $o['api_key'],
        ];
        if ($o['language'] !== 'auto') {
            $atr['data-cerez-lang'] = $o['language'];
        }
        // Senkron: async/defer yok. Temanız wp_head'den önce betik basıyorsa o etiketleri type="text/plain" ile işaretleyin.
        echo "<!-- cerez.io Cookie Consent -->\n";
        wp_print_script_tag($atr);
    }

    public function add_settings_link($links)
    {
        array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=' . self::SLUG)) . '">' . esc_html__('Settings', 'cerez-io-cookie-consent') . '</a>');

        return $links;
    }
}

Cerezio_Cookie_Consent::init();
