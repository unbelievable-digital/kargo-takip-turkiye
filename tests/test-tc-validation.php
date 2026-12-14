<?php
/**
 * Ödeme sayfasındaki T.C. Kimlik No doğrulaması
 */

require_once __DIR__ . '/bootstrap.php';

echo "TC Kimlik No doğrulaması\n";

// wc_add_notice oturum ister; WP-CLI içinde oturum kendiliğinden açılmaz
if (null === WC()->session) {
    wc_load_cart();
}

/**
 * Verilen numarayla ödeme doğrulamasını çalıştırır, hata sayısını döndürür
 */
function kargotr_tc_error_count($tc_no) {
    wc_clear_notices();
    $_POST['billing_tc_id'] = $tc_no;
    kargoTR_checkout_validation();
    $count = wc_notice_count('error');
    wc_clear_notices();
    unset($_POST['billing_tc_id']);
    return $count;
}

$previous = get_option('kargo_tc_id_enabled', 'no');
update_option('kargo_tc_id_enabled', 'yes');

// Numaralar algoritmaya uygun, uydurma numaralardır
kargotr_assert('Geçerli numara kabul edilir', kargotr_tc_error_count('10000000146') === 0);

// tek*7 - çift negatif: 4*7 - 36 = -8, doğru 10. hane 2 (PHP'de -8 % 10 = -8)
kargotr_assert('Ara sonucu negatif çıkan geçerli numara kabul edilir', kargotr_tc_error_count('19191909122') === 0);

kargotr_assert('10. hanesi yanlış numara reddedilir', kargotr_tc_error_count('19191909132') === 1);
kargotr_assert('11. hanesi yanlış numara reddedilir', kargotr_tc_error_count('10000000148') === 1);
kargotr_assert('Sıfırla başlayan numara reddedilir', kargotr_tc_error_count('01234567890') === 1);
kargotr_assert('Eksik haneli numara reddedilir', kargotr_tc_error_count('1000000014') === 1);
kargotr_assert('Boş alan doğrulanmaz', kargotr_tc_error_count('') === 0);

// Alan kapalıyken doğrulama çalışmaz
update_option('kargo_tc_id_enabled', 'no');
kargotr_assert('Alan kapalıyken numara denetlenmez', kargotr_tc_error_count('19191909132') === 0);

update_option('kargo_tc_id_enabled', $previous);

kargotr_test_summary('TC Kimlik No doğrulaması');
