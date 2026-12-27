<?php
/**
 * cerez.io Cookie Consent: eklenti silinince ayarı kaldırır. Eklenti başka veri saklamaz.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('cerezio_cc_options');

// 1.2.0 ve öncesinin seçeneği (taşımada kopyalanmıştı): eski eklenti artık kurulu değilse kalıntı silinir. Eski eklenti hâlâ
// kuruluysa dokunulmaz; onu silince kendi uninstall.php'si kaldırır.
if (!file_exists(WP_PLUGIN_DIR . '/cerezbanner/cerezbanner.php')) {
    delete_option('cerezbanner_options');
}
