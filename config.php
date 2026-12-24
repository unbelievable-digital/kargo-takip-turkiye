<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    "cargoes" => array(
        "ptt" => array( 
            "company" => "PTT Kargo",
            "url" => "https://gonderitakip.ptt.gov.tr/Track/Verify?q=",
            "logo" => "assets/logos/ptt.png",
        ),
        "yurtici" => array(
            "company" => "Yurtiçi Kargo",
            "url" => "https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code=",
            "logo" => "assets/logos/yurtici.png"
        ),
        "aras" => array(
            "company" => "Aras Kargo",
            "url" => "https://ebranch.araskargo.com.tr/track/",
            "logo" => "assets/logos/aras.png"
        ),
        // Kullanımdan kaldırıldı: yeni siparişlerde seçilemez, eski siparişler etkilenmez
        "mng" => array(
            "deprecated" => array(
                "since" => "2025-05-22",
                "reason" => "MNG Kargo, DHL eCommerce Türkiye'ye devredildi.",
                "successor" => "dhlecommerce",
            ),
            "company" => "MNG Kargo",
            "url" => "http://service.mngkargo.com.tr/iactive/popup/KargoTakip/link1.asp?k=",
            "logo" => "assets/logos/mng.png"
        ),
        "horoz" => array(
            "company" => "Horoz Kargo",
            "url" => "https://app3.horoz.com.tr/wsKurumsal/_genel/frmGonderiTakip.aspx?lng=tr",
            "logo" => "assets/logos/horoz.png"
        ),
        "ups" => array(
            "company" => "UPS Kargo",
            "url" => "https://www.ups.com.tr/WaybillSorgu.aspx?Waybill=",
            "logo" => "assets/logos/ups.png"
        ),
        "surat" => array(
            "company" => "Sürat Kargo",
            "url" => "https://www.suratkargo.com.tr/KargoTakip/?kargotakipno=",
            "logo" => "assets/logos/surat.png"
        ),
        "filo" => array(
            "company" => "Filo Kargo",
            "url" => "http://filloweb.fillo.com.tr/GonderiTakip",
            "logo" => "assets/logos/filo.png"
        ),
        "tnt" => array(
            "company" => "TNT Kargo",
            "url" => "https://www.tnt.com/express/tr_tr/site/shipping-tools/tracking.html?searchType=con&cons=",
            "logo" => "assets/logos/tnt.png"
        ),
        "dhl" => array(
            "company" => "DHL Kargo",
            "url" => "https://www.dhl.com/tr-tr/home/tracking.html?tracking-id=",
            "logo" => "assets/logos/dhl.png"
        ),
        "fedex" => array(
            "company" => "Fedex Kargo",
            "url" => "https://www.fedex.com/fedextrack/?action=track&tracknumbers=",
            "logo" => "assets/logos/fedex.png"
        ),
        "foodman" => array(
            "company" => "FoodMan Kargo",
            "url" => "https://www.foodman.online/GonderiSorgu.aspx?gonderino=",
            "logo" => "assets/logos/foodman.png"
        ),
        "postman" => array(
            "company" => "Postman Kargo",
            "url" => "http://85.99.122.231/hareket.asp?har_kod=",
            "logo" => "assets/logos/postman.png"
        ),
        "iyi" => array(
            "company" => "İyi Kargo",
            "url" => "https://www.geowix.com/kargom-nerede?tracking_code=",
            "logo" => "assets/logos/iyi.png"
        ),
        "tex" => array(
            "company" => "Trendyol Express",
            "url" => "https://kargotakip.trendyol.com/?orderNumber=",
            "logo" => "assets/logos/tex.png"
        ),
        "hepsijet" => array(
            "company" => "HepsiJET",
            "url" => "https://www.hepsijet.com/gonderi-takibi/",
            "logo" => "assets/logos/hepsijet.png"
        ),
        // Kullanımdan kaldırıldı: yeni siparişlerde seçilemez, eski siparişler etkilenmez
        "sendeo" => array(
            "deprecated" => array(
                "since" => "2025-01-01",
                "reason" => "Sendeo Kargo faaliyetlerini Kolay Gelsin çatısı altına taşıdı.",
                "successor" => "kolaygelsin",
            ),
            "company" => "Sendeo Kargo",
            "url" => "https://www.sendeo.com.tr/kargo-takip/",
            "logo" => "assets/logos/sendeo.png"
        ),
        "carrtell" => array(
            "company" => "Carrtell Kargo",
            "url" => "https://takip.carrtell.co/",
            "logo" => "assets/logos/carrtell.png"
        ),
        "kolaygelsin" => array(
            "company" => "Kolay Gelsin",
            "url" => "https://kolaygelsin.com/tracking?code=",
            "logo" => "assets/logos/kolaygelsin.png"
        ),
        "dhlecommerce" => array(
            "company" => "DHL eCommerce",
            "url" => "https://www.dhlecommerce.com.tr/gonderitakip?gonderino=",
            "logo" => "assets/logos/dhlecommerce.png"
        ),
        "cdek" => array(
            "company" => "CDEK",
            "url" => "https://cdektr.com/tr/tracking?code=",
            "logo" => "assets/logos/cdek.png"
        ),
        "birgunde" => array(
            "company" => "Birgünde Kargo",
            "url" => "https://takip.birgundekargo.com/?code=",
            "logo" => "assets/logos/birgunde.png"
        ),
        "brinks" => array(
            "company" => "Brinks Kargo",
            "url" => "https://connect.brinks.com.tr/tracking?id=",
            "logo" => "assets/logos/brinks.png"
        ),
        "jetizz" => array(
            "company" => "Jetizz",
            "url" => "https://app.jetizz.com/gonderi-takip?code=",
            "logo" => "assets/logos/jetizz.png"
        ),
        "kargoturk" => array(
            "company" => "Kargo Türk",
            "url" => "http://online.kargoturk.com.tr:88/hareket.asp?har_kod=",
            "logo" => "assets/logos/kargoturk.png"
        ),
        "kargoist" => array(
            "company" => "Kargoist",
            "url" => "https://kargoist.com/tracking/{code}",
            "logo" => "assets/logos/kargoist.png"
        ),
        "packupp" => array(
            "company" => "PackUpp",
            "url" => "https://tracking.packupp.com/",
            "logo" => "assets/logos/packupp.png"
        ),
        "scotty" => array(
            "company" => "Scotty",
            "url" => "https://nerede.scotty.com.tr/kargom-nerede?code=",
            "logo" => "assets/logos/scotty.png"
        ),
        // Herkese açık takip sayfası yok: müşteriye yalnız firma adı ve takip kodu gösterilir
        "gelal" => array(
            "company" => "Gelal",
            "url" => "",
            "logo" => "assets/logos/gelal.png"
        ),

    )
);