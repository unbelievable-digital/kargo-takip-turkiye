<?php
/**
 * Kargo firma verisi: anahtar çözümleme, kullanımdan kaldırma ve takip adresleri
 */

require_once __DIR__ . '/bootstrap.php';

echo "Kargo firma verisi\n";

// --- Anahtar çözümleme ---
kargotr_assert('Sendeo anahtarı harf duyarsız çözülür', kargoTR_resolve_cargo_key('Sendeo') === 'sendeo');
kargotr_assert('ARAS anahtarı çözülür', kargoTR_resolve_cargo_key('ARAS') === 'aras');
kargotr_assert('Bilinmeyen anahtar boş döner', kargoTR_resolve_cargo_key('bilinmeyen') === '');
kargotr_assert('Boş anahtar boş döner', kargoTR_resolve_cargo_key('') === '');

// --- Kullanımdan kaldırılan firmalar ---
kargotr_assert('MNG kullanımdan kaldırıldı', kargoTR_is_deprecated_cargo('mng'));
kargotr_assert('Sendeo kullanımdan kaldırıldı', kargoTR_is_deprecated_cargo('sendeo'));
kargotr_assert('Aras kullanımda', !kargoTR_is_deprecated_cargo('aras'));

$mng_info = kargoTR_get_deprecated_info('mng');
kargotr_assert('MNG bilgisinde devralan ve sebep var', $mng_info && $mng_info['successor'] === 'dhlecommerce' && $mng_info['reason'] !== '');

kargotr_assert('MNG devralana eşlenir', kargoTR_map_deprecated_key('mng') === 'dhlecommerce');
kargotr_assert('Sendeo devralana eşlenir', kargoTR_map_deprecated_key('sendeo') === 'kolaygelsin');
kargotr_assert('Kullanımda olan firma değişmez', kargoTR_map_deprecated_key('aras') === 'aras');

$list = kargoTR_cargo_company_list();
kargotr_assert('Seçim listesinde MNG yok', !isset($list['mng']));
kargotr_assert('Seçim listesinde Sendeo yok', !isset($list['sendeo']));
kargotr_assert('Seçim listesinde devralanlar var', isset($list['dhlecommerce']) && isset($list['kolaygelsin']));

// --- Eski siparişler çalışmaya devam eder ---
$old_order = kargotr_test_order('processing', array('tracking_company' => 'mng', 'tracking_code' => 'MNG555'));
kargotr_assert('Eski sipariş anahtarını korur', wc_get_order($old_order)->get_meta('tracking_company', true) === 'mng');
kargotr_assert('Eski siparişin firma adı çözülür', kargoTR_get_company_name('mng') === 'MNG Kargo');

$info = kargoTR_get_order_cargo_information($old_order);
kargotr_assert('Eski sipariş listede firma ve logo verir', is_array($info) && $info['company'] === 'MNG Kargo' && $info['logo'] !== '');

// --- Takip adresi oluşturma ---
$encoded = kargoTR_build_tracking_url('https://example.com/track?code=', 'AB 12#34&x');
kargotr_assert('Takip kodu URL için kodlanır', strpos($encoded, 'AB%2012%2334%26x') !== false, $encoded);
kargotr_assert('{code} yer tutucusu da kodlanır', kargoTR_build_tracking_url('https://x.test/{code}/detay', 'A B') === 'https://x.test/A%20B/detay');
kargotr_assert('Bilinmeyen firmada adres boş döner', kargoTR_getCargoTrack('bilinmeyen', 'X1') === '');

// --- Takip sayfası olmayan firma (Gelal) ---
$all = kargoTR_get_all_cargoes();
kargotr_assert('Gelal seçim listesinde', isset($list['gelal']) && kargoTR_get_company_name('gelal') === 'Gelal');
kargotr_assert('Gelal logosu dosyada var', is_file(dirname(__DIR__) . '/' . $all['gelal']['logo']));
kargotr_assert('Gelal takip adresi boş', kargoTR_getCargoTrack('gelal', 'GL123') === '');
foreach ($all as $key => $cargo) {
    if ($key !== 'gelal' && $cargo['url'] === '') {
        kargotr_assert("$key takip adresi dolu", false);
    }
}

$gelal_order = wc_get_order(kargotr_test_order('processing', array('tracking_company' => 'gelal', 'tracking_code' => 'GL123')));
$aras_order = wc_get_order(kargotr_test_order('processing', array('tracking_company' => 'aras', 'tracking_code' => 'AR123')));

$details = function ($order) {
    ob_start();
    kargoTR_shipment_details($order);
    return ob_get_clean();
};
$html = $details($gelal_order);
kargotr_assert('Sipariş sayfasında Gelal ve kod var, bağlantı yok', strpos($html, 'Gelal') !== false && strpos($html, 'GL123') !== false && strpos($html, '<a ') === false, $html);
kargotr_assert('Aras sipariş sayfasında bağlantı kalır', strpos($details($aras_order), 'araskargo.com.tr/track/AR123') !== false);
kargotr_assert('Hesabım listesinde Gelal butonu yok', kargoTR_add_kargo_button_in_order(array(), $gelal_order) === array());
kargotr_assert('Hesabım listesinde Aras butonu var', isset(kargoTR_add_kargo_button_in_order(array(), $aras_order)['kargoButonu']));

$sms = 'Kargo: {company_name}. Takip No: {tracking_number}. Takip: {tracking_url}';
kargotr_assert('Gelal SMS metninde boş "Takip:" kalmaz', kargoTR_get_sms_template($gelal_order->get_id(), $sms) === 'Kargo: Gelal. Takip No: GL123.', kargoTR_get_sms_template($gelal_order->get_id(), $sms));
kargotr_assert('Aras SMS metninde adres kalır', strpos(kargoTR_get_sms_template($aras_order->get_id(), $sms), 'Takip: https://') !== false);

$old_template = get_option('kargoTr_email_template');
update_option('kargoTr_email_template', 'Firma: {company_name} No: {tracking_number} <a href="{tracking_url}" style="color:#fff">Kargonuzu Takip Edin</a> İyi günler');
$mail = kargoTR_kargo_bildirim_icerik($gelal_order, WC()->mailer());
kargotr_assert('Gelal e-postasında takip butonu yok', strpos($mail, 'GL123') !== false && strpos($mail, 'İyi günler') !== false && strpos($mail, 'Kargonuzu Takip Edin') === false && strpos($mail, 'href=""') === false);
kargotr_assert('Aras e-postasında takip butonu var', strpos(kargoTR_kargo_bildirim_icerik($aras_order, WC()->mailer()), 'Kargonuzu Takip Edin') !== false);
$old_template === false ? delete_option('kargoTr_email_template') : update_option('kargoTr_email_template', $old_template);

foreach (array('email-shipment-template.php', 'email-shipment-update-template.php') as $file) {
    foreach (array('gelal' => 'GL123', 'aras' => 'AR123') as $company => $code) {
        $body = wc_get_template_html($file, array(
            'order' => $company === 'gelal' ? $gelal_order : $aras_order,
            'tracking_company' => $company,
            'tracking_code' => $code,
            'email_heading' => 'Test',
            'sent_to_admin' => false,
            'plain_text' => false,
            'email' => null,
        ), '', dirname(__DIR__) . '/mail-template/');
        $has_link = strpos($body, 'buraya tıklayın') !== false;
        kargotr_assert("$file: $company bağlantısı " . ($company === 'gelal' ? 'yok' : 'var'), strpos($body, $code) !== false && $has_link === ($company === 'aras'));
    }
}

// --- Eski "Sendeo" anahtarının taşınması ---
$legacy_order = kargotr_test_order('processing', array('tracking_company' => 'Sendeo', 'tracking_code' => 'LEGACY1'));
delete_option('kargoTR_legacy_cargo_keys_migrated');
kargoTR_migrate_legacy_cargo_keys();
kargotr_assert('Eski Sendeo anahtarı taşınır', wc_get_order($legacy_order)->get_meta('tracking_company', true) === 'sendeo', wc_get_order($legacy_order)->get_meta('tracking_company', true));
kargotr_assert('Taşıma bayrağı kaydedilir', get_option('kargoTR_legacy_cargo_keys_migrated') === '1');

kargotr_test_summary('Kargo firma verisi');
