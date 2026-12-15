<?php
/**
 * Adres alanları: il / ilçe / mahalle verisi, alanlar, denetim ve sipariş meta'sı
 */

require_once __DIR__ . '/bootstrap.php';

echo "Adres alanları\n";

// --- Veri ---
$tr = kargoTR_address_tr();
kargotr_assert('81 il yüklenir', count($tr) === 81, (string) count($tr));
$ilce_total = 0;
foreach ($tr as $il) {
    $ilce_total += count($il['d']);
}
kargotr_assert('973 ilçe yüklenir', $ilce_total === 973, (string) $ilce_total);
kargotr_assert('Plaka kodu WooCommerce il koduyla aynı', isset($tr['TR34']) && $tr['TR34']['n'] === 'İstanbul');

$wc_states = WC()->countries->get_states('TR');
$missing = array_diff(array_keys($tr), array_keys($wc_states));
kargotr_assert('Tüm il kodları WooCommerce\'te var', empty($missing), implode(',', $missing));

$ilceler = kargoTR_address_ilceler('TR34');
$kadikoy = array_search('Kadıköy', $ilceler, true);
kargotr_assert('Kadıköy ilçesi bulunur', $kadikoy !== false);
$mahalleler = kargoTR_address_mahalleler('TR34', $kadikoy);
kargotr_assert('Caferağa Mahallesi bulunur', in_array('Caferağa Mahallesi', $mahalleler, true));
kargotr_assert('Geçersiz il kodu boş döner', kargoTR_address_ilceler('TR99') === array() && kargoTR_address_mahalleler('../x', 1) === array());

// --- Eşleştirme ---
$r = kargoTR_address_resolve('TR34', 'KADIKÖY', 'Caferağa Mah');
kargotr_assert('Büyük harf ve "Mah" kısaltması eşleşir', $r['ilce'] === 'Kadıköy' && $r['mahalle'] === 'Caferağa Mahallesi', wp_json_encode($r));
$r = kargoTR_address_resolve('TR34', 'Kadıköy', 'Olmayan Mahallesi');
kargotr_assert('Bilinmeyen mahalle eşleşmez', $r['ilce_id'] !== null && $r['mahalle_id'] === null);
kargotr_assert('İ/I harfleri doğru küçülür', kargoTR_address_normalize('IĞDIR İLİ') === 'ığdır ili');

// --- Kapalıyken hiçbir şey değişmez ---
update_option('kargoTR_address_fields', 'no');
$fields = WC()->countries->get_address_fields('TR', 'billing_');
kargotr_assert('Kapalıyken ilçe metin kutusu', ($fields['billing_city']['type'] ?? 'text') !== 'select');

// --- Açıkken ---
update_option('kargoTR_address_fields', 'yes');
// Yeni WooCommerce kurulumunda ödeme sayfası blok tabanlıdır; bu testler klasik sayfayı varsayar.
add_filter('kargoTR_address_block_checkout', '__return_false');
WC()->countries->locale = null; // ülke ayarları istek başına önbelleğe alınır
if (!WC()->customer) {
    WC()->customer = new WC_Customer(0, true);
}
kargotr_assert('Hezarfen yokken modül açık', kargoTR_address_enabled());

WC()->customer->set_billing_country('TR');
WC()->customer->set_billing_state('TR34');
WC()->customer->set_billing_city('KADIKÖY');
WC()->customer->set_billing_address_1('Caferağa Mah');

$fields = WC()->countries->get_address_fields('TR', 'billing_');
kargotr_assert('İlçe seçim listesi olur', $fields['billing_city']['type'] === 'select');
kargotr_assert('İlçe listesinde İstanbul ilçeleri var', isset($fields['billing_city']['options']['Kadıköy']));
kargotr_assert('Mahalle seçim listesi olur', $fields['billing_address_1']['type'] === 'select');
kargotr_assert('Mahalle listesi kayıtlı ilçeye göre dolar', isset($fields['billing_address_1']['options']['Caferağa Mahallesi']));
kargotr_assert('Sokak alanı zorunlu', !empty($fields['billing_address_2']['required']));
kargotr_assert(
    'Sıra: il, ilçe, mahalle, sokak',
    $fields['billing_state']['priority'] < $fields['billing_city']['priority']
        && $fields['billing_city']['priority'] < $fields['billing_address_1']['priority']
        && $fields['billing_address_1']['priority'] < $fields['billing_address_2']['priority']
);

$other = WC()->countries->get_address_fields('DE', 'billing_');
kargotr_assert('Başka ülkede ilçe metin kutusu kalır', ($other['billing_city']['type'] ?? 'text') !== 'select');

kargotr_assert('Eski kayıt listedeki adla gösterilir', kargoTR_address_checkout_value(null, 'billing_city') === 'Kadıköy');
kargotr_assert('Eski mahalle kaydı listedeki adla gösterilir', kargoTR_address_checkout_value(null, 'billing_address_1') === 'Caferağa Mahallesi');

// --- Ödeme denetimi ---
$check = function ($data) {
    $errors = new WP_Error();
    kargoTR_address_checkout_validation($data, $errors);
    return $errors->get_error_messages();
};
$base = array('billing_country' => 'TR', 'billing_state' => 'TR34', 'billing_city' => 'Kadıköy', 'billing_address_1' => 'Caferağa Mahallesi');
kargotr_assert('Doğru adres geçer', $check($base) === array());
kargotr_assert('Yanlış ilçe reddedilir', count($check(array_merge($base, array('billing_city' => 'Çankaya')))) === 1);
kargotr_assert('Yanlış mahalle reddedilir', count($check(array_merge($base, array('billing_address_1' => 'Kızılay Mahallesi')))) === 1);
kargotr_assert('Başka ülke denetlenmez', $check(array_merge($base, array('billing_country' => 'DE', 'billing_city' => 'Berlin'))) === array());

// --- Sipariş meta'sı ---
$order = wc_create_order();
$order->set_billing_country('TR');
$order->set_billing_state('TR34');
$order->set_billing_city('Kadıköy');
$order->set_billing_address_1('Caferağa Mahallesi');
$order->set_shipping_country('TR');
$order->set_shipping_state('TR06');
$order->set_shipping_city('Çankaya');
$order->set_shipping_address_1('Kızılay Mahallesi');
kargoTR_address_save_order_meta($order);
$order->save();
$order = wc_get_order($order->get_id());
$expected = kargoTR_address_resolve('TR34', 'Kadıköy', 'Caferağa Mahallesi');
kargotr_assert('Fatura mahalle kimliği yazılır', (int) $order->get_meta('_kargotr_billing_mahalle_id') === $expected['mahalle_id'] && $expected['mahalle_id'] > 0);
kargotr_assert('Fatura ilçe kimliği yazılır', (int) $order->get_meta('_kargotr_billing_ilce_id') === $kadikoy);
kargotr_assert('Teslimat mahalle kimliği yazılır', (int) $order->get_meta('_kargotr_shipping_mahalle_id') > 0);

// --- Eski kayıtta sokak satırı kaybolmaz ---
WC()->customer->set_billing_city('Kadıköy');
WC()->customer->set_billing_address_1('Atatürk Cad. No 5');
WC()->customer->set_billing_address_2('');
kargotr_assert('Eşleşmeyen eski adres mahalle alanını boş bırakır', kargoTR_address_checkout_value(null, 'billing_address_1') === '');
kargotr_assert('Eski adres sokak alanına taşınır', kargoTR_address_checkout_value(null, 'billing_address_2') === 'Atatürk Cad. No 5');
WC()->customer->set_billing_address_2('Daire 3');
kargotr_assert('Sokak alanı doluysa eski adres taşınmaz', kargoTR_address_checkout_value(null, 'billing_address_2') === null);
WC()->customer->set_billing_address_1('Caferağa Mah');
kargotr_assert('Eşleşen mahallede sokak alanı korunur', kargoTR_address_checkout_value(null, 'billing_address_2') === null);

// --- Blok tabanlı ödeme sayfasında alanlar değişmez ---
remove_filter('kargoTR_address_block_checkout', '__return_false');
add_filter('kargoTR_address_block_checkout', '__return_true');
WC()->countries->locale = null;
$locale = WC()->countries->get_country_locale();
kargotr_assert('Blok ödemede TR etiketleri değişmez', !isset($locale['TR']['city']['label']) || $locale['TR']['city']['label'] !== 'İlçe');
$fields = WC()->countries->get_address_fields('TR', 'billing_');
kargotr_assert('Blok ödemede ilçe metin kutusu kalır', ($fields['billing_city']['type'] ?? 'text') !== 'select');
remove_filter('kargoTR_address_block_checkout', '__return_true');
add_filter('kargoTR_address_block_checkout', '__return_false');
WC()->countries->locale = null;

// --- Hezarfen etkinse kapanır ---
add_filter('kargoTR_address_fields_enabled', '__return_false');
WC()->countries->locale = null;
$fields = WC()->countries->get_address_fields('TR', 'billing_');
kargotr_assert('Filtreyle kapatılabilir', ($fields['billing_city']['type'] ?? 'text') !== 'select');
remove_filter('kargoTR_address_fields_enabled', '__return_false');

update_option('kargoTR_address_fields', 'no');

kargotr_test_summary('Adres alanları');
