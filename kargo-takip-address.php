<?php
/**
 * Türkiye il / ilçe / mahalle adres alanları
 *
 * Klasik ödeme sayfasında ve Hesabım > Adreslerim ekranında, Türkiye seçiliyken
 * ilçe (city) ve mahalle (address_1) alanlarını birbirine bağlı seçim
 * listelerine çevirir. Sokak, bina ve daire no address_2 alanında serbest
 * metin olarak kalır.
 *
 * Veri: assets/address/ (NVİ, melihozkara/il-ilce-mahalle-sokak-veritabani).
 * bin/build-address-data.mjs ile üretilir. Kimlikler NVİ kimlikNo değerleridir.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Modül açık mı?
 *
 * Hezarfen aynı alanları değiştirdiği için Hezarfen etkinken modül kapalı kalır.
 *
 * @return bool
 */
function kargoTR_address_enabled() {
    $enabled = get_option( 'kargoTR_address_fields', 'no' ) === 'yes' && ! kargoTR_address_conflict();
    return (bool) apply_filters( 'kargoTR_address_fields_enabled', $enabled );
}

/**
 * Aynı alanları değiştiren bir eklenti etkin mi?
 *
 * @return bool
 */
function kargoTR_address_conflict() {
    return defined( 'WC_HEZARFEN_VERSION' );
}

/**
 * Ödeme sayfası blok tabanlı mı?
 *
 * @return bool
 */
function kargoTR_address_block_checkout() {
    static $is_block = null;
    if ( null === $is_block ) {
        $page_id  = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0;
        $is_block = $page_id > 0 && has_block( 'woocommerce/checkout', $page_id );
    }
    return (bool) apply_filters( 'kargoTR_address_block_checkout', $is_block );
}

/**
 * Alanlar bu istekte değiştirilsin mi?
 *
 * Blok tabanlı ödeme sayfası seçim listelerini desteklemez; orada etiket ve
 * zorunluluk da değişmesin diye yalnız Hesabım > Adreslerim ekranında çalışır.
 *
 * @return bool
 */
function kargoTR_address_active() {
    if ( ! kargoTR_address_enabled() ) {
        return false;
    }
    if ( kargoTR_address_block_checkout() ) {
        return function_exists( 'is_wc_endpoint_url' ) && did_action( 'wp' ) && is_wc_endpoint_url( 'edit-address' );
    }
    return true;
}

/**
 * Veri klasörünün yolu
 *
 * @return string
 */
function kargoTR_address_data_dir() {
    return plugin_dir_path( __FILE__ ) . 'assets/address/';
}

/**
 * Veri sürümü (önbellek kırmak için)
 *
 * @return string
 */
function kargoTR_address_data_version() {
    static $version = null;
    if ( null === $version ) {
        $manifest = json_decode( (string) file_get_contents( kargoTR_address_data_dir() . 'manifest.json' ), true );
        $version  = is_array( $manifest ) && ! empty( $manifest['data_date'] ) ? $manifest['data_date'] : '1';
    }
    return $version;
}

/**
 * İl kodu geçerli mi? (TR01..TR81)
 *
 * @param string $code il kodu
 * @return bool
 */
function kargoTR_address_valid_state( $code ) {
    return is_string( $code ) && (bool) preg_match( '/^TR(0[1-9]|[1-7][0-9]|8[01])$/', $code );
}

/**
 * Tüm iller ve ilçeleri
 *
 * @return array kod => array( 'n' => il adı, 'd' => array( array( ilçe id, ilçe adı ), ... ) )
 */
function kargoTR_address_tr() {
    static $data = null;
    if ( null === $data ) {
        $data = json_decode( (string) file_get_contents( kargoTR_address_data_dir() . 'tr.json' ), true );
        if ( ! is_array( $data ) ) {
            $data = array();
        }
    }
    return $data;
}

/**
 * Bir ilin ilçeleri
 *
 * @param string $state il kodu (TR34)
 * @return array ilçe id => ilçe adı
 */
function kargoTR_address_ilceler( $state ) {
    $tr = kargoTR_address_tr();
    if ( ! kargoTR_address_valid_state( $state ) || empty( $tr[ $state ]['d'] ) ) {
        return array();
    }
    $list = array();
    foreach ( $tr[ $state ]['d'] as $row ) {
        $list[ (int) $row[0] ] = $row[1];
    }
    return $list;
}

/**
 * Bir ilçenin mahalleleri
 *
 * @param string $state il kodu
 * @param int    $ilce_id ilçe kimlik no
 * @return array mahalle id => mahalle adı
 */
function kargoTR_address_mahalleler( $state, $ilce_id ) {
    static $cache = array();
    if ( ! kargoTR_address_valid_state( $state ) ) {
        return array();
    }
    $key = $state . '/' . (int) $ilce_id;
    if ( ! isset( $cache[ $key ] ) ) {
        $file    = kargoTR_address_data_dir() . 'mahalle/' . $key . '.json';
        $decoded = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
        $list    = array();
        foreach ( is_array( $decoded ) ? $decoded : array() as $row ) {
            $list[ (int) $row[0] ] = $row[1];
        }
        $cache[ $key ] = $list;
    }
    return $cache[ $key ];
}

/**
 * Karşılaştırma için Türkçe küçük harfe çevirir, "Mah", "Mah." ve
 * "Mahallesi" eklerini atar. Hezarfen gibi eklentilerden kalan
 * "Caferağa Mah" değerleri böylece "Caferağa Mahallesi" ile eşleşir.
 *
 * @param string $value metin
 * @return string
 */
function kargoTR_address_normalize( $value ) {
    $value = strtr( (string) $value, array( 'İ' => 'i', 'I' => 'ı' ) );
    $value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
    $value = trim( preg_replace( '/\s+/u', ' ', $value ) );
    $value = preg_replace( '/\s+(mahallesi|mah\.?)$/u', '', $value );
    return trim( $value );
}

/**
 * Listede adıyla arar
 *
 * @param array  $list id => ad
 * @param string $name aranan ad
 * @return int|null bulunan id
 */
function kargoTR_address_find( $list, $name ) {
    if ( '' === trim( (string) $name ) ) {
        return null;
    }
    foreach ( $list as $id => $item ) {
        if ( $item === $name ) {
            return (int) $id;
        }
    }
    $needle = kargoTR_address_normalize( $name );
    foreach ( $list as $id => $item ) {
        if ( kargoTR_address_normalize( $item ) === $needle ) {
            return (int) $id;
        }
    }
    return null;
}

/**
 * İl, ilçe ve mahalle adından NVİ kimliklerini bulur
 *
 * @param string $state il kodu
 * @param string $ilce ilçe adı
 * @param string $mahalle mahalle adı
 * @return array array( 'ilce_id' => int|null, 'ilce' => string|null, 'mahalle_id' => int|null, 'mahalle' => string|null )
 */
function kargoTR_address_resolve( $state, $ilce, $mahalle ) {
    $result  = array( 'ilce_id' => null, 'ilce' => null, 'mahalle_id' => null, 'mahalle' => null );
    $ilceler = kargoTR_address_ilceler( $state );
    $ilce_id = kargoTR_address_find( $ilceler, $ilce );
    if ( null === $ilce_id ) {
        return $result;
    }
    $result['ilce_id'] = $ilce_id;
    $result['ilce']    = $ilceler[ $ilce_id ];

    $mahalleler = kargoTR_address_mahalleler( $state, $ilce_id );
    $mahalle_id = kargoTR_address_find( $mahalleler, $mahalle );
    if ( null !== $mahalle_id ) {
        $result['mahalle_id'] = $mahalle_id;
        $result['mahalle']    = $mahalleler[ $mahalle_id ];
    }
    return $result;
}

/**
 * Alanın şu anki değeri (ödeme sayfası veya Hesabım ekranı)
 *
 * @param string $key alan adı (billing_city gibi)
 * @return string
 */
function kargoTR_address_current_value( $key ) {
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- yalnız seçenek listesini kurmak için okunur; kaydı WooCommerce nonce ile yapar.
    if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
        return wc_clean( wp_unslash( $_POST[ $key ] ) );
    }
    // phpcs:enable

    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'edit-address' ) ) {
        return (string) get_user_meta( get_current_user_id(), $key, true );
    }

    if ( function_exists( 'WC' ) && WC()->customer ) {
        $getter = 'get_' . $key;
        if ( is_callable( array( WC()->customer, $getter ) ) ) {
            return (string) WC()->customer->$getter();
        }
    }
    return '';
}

/**
 * Kayıtlı değeri listedeki adıyla değiştirir ("KADIKÖY" -> "Kadıköy",
 * "Caferağa Mah" -> "Caferağa Mahallesi"). Eşleşmezse değer aynen döner.
 *
 * @param string $key alan adı
 * @param string $value kayıtlı değer
 * @return string
 */
function kargoTR_address_canonical_value( $key, $value ) {
    if ( ! preg_match( '/^(billing|shipping)_(city|address_1)$/', $key, $m ) || '' === (string) $value ) {
        return $value;
    }
    $type  = $m[1];
    $state = kargoTR_address_current_value( $type . '_state' );
    if ( ! kargoTR_address_valid_state( $state ) ) {
        return $value;
    }
    if ( 'city' === $m[2] ) {
        $id = kargoTR_address_find( kargoTR_address_ilceler( $state ), $value );
        return null === $id ? $value : kargoTR_address_ilceler( $state )[ $id ];
    }
    $resolved = kargoTR_address_resolve( $state, kargoTR_address_current_value( $type . '_city' ), $value );
    return null === $resolved['mahalle'] ? $value : $resolved['mahalle'];
}

/**
 * Seçim listesi seçenekleri (boş seçenek başta)
 *
 * @param array  $list id => ad
 * @param string $placeholder boş seçenek metni
 * @return array ad => ad
 */
function kargoTR_address_options( $list, $placeholder ) {
    $options = array( '' => $placeholder );
    foreach ( $list as $name ) {
        $options[ $name ] = $name;
    }
    return $options;
}

/**
 * Türkiye için alan etiketleri, sırası ve zorunluluğu
 *
 * Ülke değiştiğinde WooCommerce bunları tarayıcıda da uygular.
 *
 * @param array $locale ülke ayarları
 * @return array
 */
function kargoTR_address_country_locale( $locale ) {
    if ( ! kargoTR_address_active() ) {
        return $locale;
    }
    $tr = isset( $locale['TR'] ) ? $locale['TR'] : array();

    $tr['state']     = array_merge( isset( $tr['state'] ) ? $tr['state'] : array(), array( 'label' => __( 'İl', 'kargo-takip-turkiye' ), 'priority' => 42 ) );
    $tr['city']      = array_merge( isset( $tr['city'] ) ? $tr['city'] : array(), array( 'label' => __( 'İlçe', 'kargo-takip-turkiye' ), 'priority' => 43 ) );
    $tr['address_1'] = array_merge(
        isset( $tr['address_1'] ) ? $tr['address_1'] : array(),
        array(
            'label'       => __( 'Mahalle / Köy', 'kargo-takip-turkiye' ),
            'placeholder' => '',
            'priority'    => 44,
        )
    );
    $tr['address_2'] = array_merge(
        isset( $tr['address_2'] ) ? $tr['address_2'] : array(),
        array(
            'label'       => __( 'Sokak, bina ve daire no', 'kargo-takip-turkiye' ),
            'placeholder' => __( 'Sokak / cadde, bina no, daire no', 'kargo-takip-turkiye' ),
            'required'    => true,
            'hidden'      => false,
            'priority'    => 45,
        )
    );

    $locale['TR'] = $tr;
    return $locale;
}
add_filter( 'woocommerce_get_country_locale', 'kargoTR_address_country_locale' );

/**
 * address_2 etiketini görünür yapar (WooCommerce varsayılanında yalnız ekran okuyucuya açık)
 *
 * @param array $fields varsayılan adres alanları
 * @return array
 */
function kargoTR_address_default_fields( $fields ) {
    if ( kargoTR_address_active() && isset( $fields['address_2']['label_class'] ) && is_array( $fields['address_2']['label_class'] ) ) {
        $fields['address_2']['label_class'] = array_values( array_diff( $fields['address_2']['label_class'], array( 'screen-reader-text' ) ) );
    }
    return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'kargoTR_address_default_fields' );

/**
 * Türkiye seçiliyken ilçe ve mahalle alanlarını seçim listesine çevirir
 *
 * Bu filtre hem ödeme sayfasında hem Hesabım > Adreslerim ekranında çalışır.
 *
 * @param array  $fields adres alanları (billing_ veya shipping_ önekli)
 * @param string $country ülke kodu
 * @param string $type billing veya shipping
 * @return array
 */
function kargoTR_address_fields( $fields, $country, $type ) {
    if ( 'TR' !== $country || ! kargoTR_address_active() ) {
        return $fields;
    }
    $city_key = $type . '_city';
    $mah_key  = $type . '_address_1';
    if ( ! isset( $fields[ $city_key ], $fields[ $mah_key ] ) ) {
        return $fields;
    }

    $state   = kargoTR_address_current_value( $type . '_state' );
    $ilceler = kargoTR_address_ilceler( $state );
    $ilce    = kargoTR_address_canonical_value( $city_key, kargoTR_address_current_value( $city_key ) );
    $ilce_id = kargoTR_address_find( $ilceler, $ilce );

    $fields[ $city_key ]['type']    = 'select';
    $fields[ $city_key ]['options'] = kargoTR_address_options( $ilceler, __( 'İlçe seçin', 'kargo-takip-turkiye' ) );
    $fields[ $city_key ]['input_class'][] = 'kargotr-ilce';
    if ( $ilceler ) {
        // Betik, sunucunun doldurduğu listeyi yeniden indirmesin diye hangi il için olduğunu bilir.
        $fields[ $city_key ]['custom_attributes']['data-kargotr-key'] = $state;
    }

    $mahalleler = null === $ilce_id ? array() : kargoTR_address_mahalleler( $state, $ilce_id );
    $fields[ $mah_key ]['type']    = 'select';
    $fields[ $mah_key ]['options'] = kargoTR_address_options( $mahalleler, __( 'Mahalle / köy seçin', 'kargo-takip-turkiye' ) );
    $fields[ $mah_key ]['input_class'][] = 'kargotr-mahalle';
    if ( $mahalleler ) {
        $fields[ $mah_key ]['custom_attributes']['data-kargotr-key'] = $state . '|' . $ilceler[ $ilce_id ];
    }
    unset( $fields[ $mah_key ]['placeholder'] );

    return $fields;
}
add_filter(
    'woocommerce_billing_fields',
    function ( $fields, $country = '' ) {
        return kargoTR_address_fields( $fields, $country, 'billing' );
    },
    20,
    2
);
add_filter(
    'woocommerce_shipping_fields',
    function ( $fields, $country = '' ) {
        return kargoTR_address_fields( $fields, $country, 'shipping' );
    },
    20,
    2
);

/**
 * Kayıtlı eski değerleri listedeki adla gösterir (ödeme sayfası)
 *
 * @param mixed  $value null ise WooCommerce kendi değerini kullanır
 * @param string $input alan adı
 * @return mixed
 */
function kargoTR_address_checkout_value( $value, $input ) {
    if ( null !== $value || ! kargoTR_address_active() || ! preg_match( '/^(billing|shipping)_(city|address_1|address_2)$/', $input, $m ) ) {
        return $value;
    }
    if ( 'TR' !== kargoTR_address_current_value( $m[1] . '_country' ) || ! function_exists( 'WC' ) || ! WC()->customer ) {
        return $value;
    }
    $type  = $m[1];
    $saved = array();
    foreach ( array( 'city', 'address_1', 'address_2' ) as $name ) {
        $getter         = 'get_' . $type . '_' . $name;
        $saved[ $name ] = (string) WC()->customer->$getter();
    }
    $result = kargoTR_address_display_value( $type, $m[2], $saved );
    return null === $result ? $value : $result;
}

/**
 * Kayıtlı adresin formda nasıl görüneceği
 *
 * Eski kayıtlarda address_1 genellikle sokak ve bina no'dur ("Atatürk Cad.
 * No 5"). Mahalle olarak eşleşmiyorsa ve address_2 boşsa, bu metin
 * kaybolmasın diye sokak alanına (address_2) taşınır.
 *
 * @param string $type billing veya shipping
 * @param string $name city, address_1 veya address_2
 * @param array  $saved kayıtlı city, address_1, address_2
 * @return string|null null ise kayıtlı değer aynen kullanılır
 */
function kargoTR_address_display_value( $type, $name, $saved ) {
    if ( 'city' === $name ) {
        return '' === $saved['city'] ? null : kargoTR_address_canonical_value( $type . '_city', $saved['city'] );
    }
    $state    = kargoTR_address_current_value( $type . '_state' );
    $resolved = kargoTR_address_resolve( $state, $saved['city'], $saved['address_1'] );
    $legacy   = '' !== $saved['address_1'] && null === $resolved['mahalle_id'] && '' === $saved['address_2'];

    if ( 'address_1' === $name ) {
        if ( null !== $resolved['mahalle'] ) {
            return $resolved['mahalle'];
        }
        return $legacy ? '' : null;
    }
    return $legacy ? $saved['address_1'] : null;
}
add_filter( 'woocommerce_checkout_get_value', 'kargoTR_address_checkout_value', 10, 2 );

/**
 * Kayıtlı eski değerleri listedeki adla gösterir (Hesabım > Adreslerim)
 *
 * @param string $value kayıtlı değer
 * @param string $key alan adı
 * @param string $load_address billing veya shipping
 * @return string
 */
function kargoTR_address_edit_value( $value, $key, $load_address ) {
    if ( ! kargoTR_address_active() || ! preg_match( '/^(billing|shipping)_(city|address_1|address_2)$/', $key, $m ) ) {
        return $value;
    }
    $user_id = get_current_user_id();
    if ( 'TR' !== get_user_meta( $user_id, $load_address . '_country', true ) ) {
        return $value;
    }
    $saved = array();
    foreach ( array( 'city', 'address_1', 'address_2' ) as $name ) {
        $saved[ $name ] = (string) get_user_meta( $user_id, $m[1] . '_' . $name, true );
    }
    $result = kargoTR_address_display_value( $m[1], $m[2], $saved );
    return null === $result ? $value : $result;
}
add_filter( 'woocommerce_my_account_edit_address_field_value', 'kargoTR_address_edit_value', 10, 3 );

/**
 * Liste indirilemediği için elle yazılan alan
 *
 * Betik, liste dosyası inmediğinde alanı metin kutusuna çevirir ve
 * {type}_kargotr_manual alanını gönderir. Bu bir güvenlik denetimi değildir;
 * yalnız bağlantısı kopan müşterinin sipariş verebilmesini sağlar.
 *
 * @param string $type billing veya shipping
 * @return string 'ilce' (ilçe ve mahalle elle), 'mahalle' veya ''
 */
function kargoTR_address_manual( $type ) {
    $key = $type . '_kargotr_manual';
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce denetim kancalarından önce nonce'u doğrular.
    $value = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';
    return in_array( $value, array( 'ilce', 'mahalle' ), true ) ? $value : '';
}

/**
 * Gönderilen adresi denetler; hatalar dizi olarak döner
 *
 * @param string $type billing veya shipping
 * @param string $state il kodu
 * @param string $ilce ilçe adı
 * @param string $mahalle mahalle adı
 * @param string $manual elle yazılan alan: 'ilce', 'mahalle' veya ''
 * @return string[]
 */
function kargoTR_address_validate( $type, $state, $ilce, $mahalle, $manual = '' ) {
    $label    = 'shipping' === $type ? __( 'Teslimat', 'kargo-takip-turkiye' ) : __( 'Fatura', 'kargo-takip-turkiye' );
    $errors   = array();
    $resolved = kargoTR_address_resolve( $state, $ilce, $mahalle );

    if ( ! kargoTR_address_valid_state( $state ) ) {
        return $errors; // İl alanını WooCommerce kendisi denetler.
    }
    if ( 'ilce' === $manual || ( 'mahalle' === $manual && null !== $resolved['ilce_id'] ) ) {
        return $errors; // Liste indirilemedi, müşteri elle yazdı. Boş alanı WooCommerce denetler.
    }
    if ( '' !== (string) $ilce && null === $resolved['ilce_id'] ) {
        /* translators: %s: Fatura veya Teslimat */
        $errors[] = sprintf( __( '%s adresi: lütfen ilçeyi listeden seçin.', 'kargo-takip-turkiye' ), $label );
    } elseif ( '' !== (string) $mahalle && null === $resolved['mahalle_id'] && null !== $resolved['ilce_id'] ) {
        /* translators: %s: Fatura veya Teslimat */
        $errors[] = sprintf( __( '%s adresi: lütfen mahalle / köyü listeden seçin.', 'kargo-takip-turkiye' ), $label );
    }
    return $errors;
}

/**
 * Ödeme sayfası denetimi
 *
 * @param array    $data gönderilen veriler
 * @param WP_Error $errors hatalar
 */
function kargoTR_address_checkout_validation( $data, $errors ) {
    if ( ! kargoTR_address_enabled() ) {
        return;
    }
    $types = array( 'billing' );
    if ( ! empty( $data['ship_to_different_address'] ) && WC()->cart && WC()->cart->needs_shipping_address() ) {
        $types[] = 'shipping';
    }
    foreach ( $types as $type ) {
        if ( ! isset( $data[ $type . '_country' ] ) || 'TR' !== $data[ $type . '_country' ] ) {
            continue;
        }
        $messages = kargoTR_address_validate(
            $type,
            isset( $data[ $type . '_state' ] ) ? $data[ $type . '_state' ] : '',
            isset( $data[ $type . '_city' ] ) ? $data[ $type . '_city' ] : '',
            isset( $data[ $type . '_address_1' ] ) ? $data[ $type . '_address_1' ] : '',
            kargoTR_address_manual( $type )
        );
        foreach ( $messages as $message ) {
            $errors->add( 'validation', $message );
        }
    }
}
add_action( 'woocommerce_after_checkout_validation', 'kargoTR_address_checkout_validation', 10, 2 );

/**
 * Hesabım > Adreslerim kaydı denetimi
 *
 * @param int    $user_id kullanıcı
 * @param string $load_address billing veya shipping
 */
function kargoTR_address_save_validation( $user_id, $load_address ) {
    if ( ! kargoTR_address_enabled() ) {
        return;
    }
    $field = function ( $name ) use ( $load_address ) {
        $key = $load_address . '_' . $name;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce bu kancadan önce nonce'u doğrular.
        return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wc_clean( wp_unslash( $_POST[ $key ] ) ) : '';
    };
    if ( 'TR' !== $field( 'country' ) ) {
        return;
    }
    foreach ( kargoTR_address_validate( $load_address, $field( 'state' ), $field( 'city' ), $field( 'address_1' ), kargoTR_address_manual( $load_address ) ) as $message ) {
        wc_add_notice( $message, 'error' );
    }
}
add_action( 'woocommerce_after_save_address_validation', 'kargoTR_address_save_validation', 10, 2 );

/**
 * Siparişe NVİ ilçe ve mahalle kimliklerini yazar
 *
 * Meta: _kargotr_{billing|shipping}_ilce_id, _kargotr_{billing|shipping}_mahalle_id
 *
 * @param WC_Order $order sipariş
 */
function kargoTR_address_save_order_meta( $order ) {
    if ( ! kargoTR_address_enabled() ) {
        return;
    }
    foreach ( array( 'billing', 'shipping' ) as $type ) {
        $get = function ( $name ) use ( $order, $type ) {
            $getter = 'get_' . $type . '_' . $name;
            return is_callable( array( $order, $getter ) ) ? (string) $order->$getter() : '';
        };
        if ( 'TR' !== $get( 'country' ) ) {
            continue;
        }
        $resolved = kargoTR_address_resolve( $get( 'state' ), $get( 'city' ), $get( 'address_1' ) );
        if ( null !== $resolved['ilce_id'] ) {
            $order->update_meta_data( '_kargotr_' . $type . '_ilce_id', $resolved['ilce_id'] );
        }
        if ( null !== $resolved['mahalle_id'] ) {
            $order->update_meta_data( '_kargotr_' . $type . '_mahalle_id', $resolved['mahalle_id'] );
        }
    }
}
add_action( 'woocommerce_checkout_create_order', 'kargoTR_address_save_order_meta', 20 );

/**
 * Ödeme sayfası ve Hesabım > Adreslerim için betik
 */
function kargoTR_address_enqueue() {
    if ( ! kargoTR_address_active() || ! function_exists( 'is_checkout' ) ) {
        return;
    }
    $on_checkout = is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' );
    if ( ! $on_checkout && ! is_wc_endpoint_url( 'edit-address' ) ) {
        return;
    }

    $deps = array( 'jquery' );
    if ( wp_script_is( 'selectWoo', 'registered' ) ) {
        $deps[] = 'selectWoo';
        wp_enqueue_style( 'select2' );
    }
    wp_enqueue_script(
        'kargotr-address',
        plugins_url( 'assets/js/kargo-address.js', __FILE__ ),
        $deps,
        '0.8.0',
        true
    );
    wp_localize_script(
        'kargotr-address',
        'kargoTRAddress',
        array(
            'base'    => plugins_url( 'assets/address/', __FILE__ ),
            'version' => kargoTR_address_data_version(),
            'i18n'    => array(
                'ilce'    => __( 'İlçe seçin', 'kargo-takip-turkiye' ),
                'mahalle' => __( 'Mahalle / köy seçin', 'kargo-takip-turkiye' ),
                'loading' => __( 'Yükleniyor…', 'kargo-takip-turkiye' ),
                'manual'  => __( 'Liste yüklenemedi. Lütfen elle yazın.', 'kargo-takip-turkiye' ),
            ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'kargoTR_address_enqueue' );
