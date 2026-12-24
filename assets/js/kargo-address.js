/**
 * Kargo Takip: Türkiye il / ilçe / mahalle seçim listeleri
 *
 * Türkiye seçiliyken {type}_city ilçe, {type}_address_1 mahalle seçim listesi
 * olur; başka ülke seçilince yeniden metin kutusuna döner. Veri statik JSON
 * dosyalarından okunur (assets/address/): ilçeler tek dosyada, mahalleler ilçe
 * başına bir dosyada.
 *
 * Liste inerken "Yükleniyor…" gösterilir. Denemeler sonuç vermezse alan metin
 * kutusuna döner ve {type}_kargotr_manual gizli alanı gönderilir; sunucu bu
 * durumda elle yazılan değeri kabul eder.
 */
jQuery(function ($) {
    if (typeof kargoTRAddress === 'undefined') {
        return;
    }

    var cfg = kargoTRAddress;
    var cache = {};

    // Bağlantı hatasında 3, zaman aşımında 2 deneme (en kötü durumda ~25 sn).
    var TIMEOUT = 12000;
    var RETRY_DELAYS = [500, 1500];

    function getJSON(path) {
        if (cache[path]) {
            return cache[path];
        }
        var result = $.Deferred();
        var timeouts = 0;

        function attempt(n) {
            $.ajax({
                url: cfg.base + path + '?v=' + encodeURIComponent(cfg.version),
                dataType: 'json',
                cache: true,
                timeout: TIMEOUT
            }).done(function (data) {
                result.resolve(data);
            }).fail(function (xhr, status) {
                if (status === 'timeout') {
                    timeouts++;
                }
                if (n < RETRY_DELAYS.length && timeouts < 2) {
                    setTimeout(function () {
                        attempt(n + 1);
                    }, RETRY_DELAYS[n]);
                    return;
                }
                // Başarısız istek önbellekte kalmasın; sonraki seçimde yeniden denenir.
                delete cache[path];
                result.reject();
            });
        }

        cache[path] = result.promise();
        attempt(0);
        return cache[path];
    }

    function country(type) {
        var el = $('#' + type + '_country');
        return el.length ? el.val() : '';
    }

    function stateOf(type) {
        return $('#' + type + '_state').val() || '';
    }

    // Mahalle listesinin ait olduğu il ve ilçe.
    function mahalleKey(type) {
        return stateOf(type) + '|' + ($('#' + type + '_city').val() || '');
    }

    function enhance($select, placeholder) {
        if (!$.fn.selectWoo) {
            return;
        }
        if ($select.data('select2')) {
            $select.selectWoo('destroy');
        }
        // selectWoo, data-placeholder niteliğini buradaki seçenekten öncelikli sayar.
        $select.attr('data-placeholder', placeholder).removeData('placeholder');
        $select.selectWoo({ width: '100%', placeholder: placeholder, allowClear: false });
    }

    function isManual($el) {
        return $el.hasClass('kargotr-manual');
    }

    // Hangi alanların elle yazıldığını sunucuya bildirir.
    function syncManual(type) {
        var id = type + '_kargotr_manual';
        var $mah = $('#' + type + '_address_1');
        var value = isManual($('#' + type + '_city')) ? 'ilce' : (isManual($mah) ? 'mahalle' : '');
        $('#' + id).remove();
        if (value) {
            $('<input type="hidden" />').attr({ id: id, name: id }).val(value).insertAfter($mah);
        }
    }

    // Alanı seçim listesine çevirir (zaten listeyse olduğu gibi döner).
    function toSelect(id, cls) {
        var $el = $('#' + id);
        if (!$el.length) {
            return $el;
        }
        if ($el.is('select')) {
            return $el.addClass(cls);
        }
        $('#' + id + '_note').remove();
        var $select = $('<select></select>')
            .attr({ id: id, name: $el.attr('name') })
            .addClass(($el.attr('class') || '').replace('input-text', '').replace('kargotr-manual', '').trim())
            .addClass(cls)
            .data('pending', $el.val());
        $el.replaceWith($select);
        return $select;
    }

    // Seçim listesini (veya elle yazma kutusunu) boş metin kutusuna çevirir.
    function toInput(id, cls) {
        var $el = $('#' + id);
        if (!$el.length || !($el.is('select.' + cls) || isManual($el))) {
            return $el;
        }
        if ($el.data('select2')) {
            $el.selectWoo('destroy');
        }
        $('#' + id + '_note').remove();
        var $input = $('<input type="text" />')
            .attr({ id: id, name: $el.attr('name') })
            .addClass('input-text')
            .val('');
        $el.replaceWith($input);
        return $input;
    }

    // Liste inmedi: müşteri elle yazar. key değişene kadar kutu korunur.
    function toManual(id, cls, key) {
        toInput(id, cls)
            .addClass('kargotr-manual')
            .attr({ 'data-kargotr-key': key, 'aria-describedby': id + '_note' })
            .after($('<span class="kargotr-address-note" role="status"></span>')
                .attr('id', id + '_note')
                .css({ display: 'block', fontSize: '0.875em' })
                .text(cfg.i18n.manual));
    }

    // Eski seçenekleri hemen kaldırır; önceki değer liste gelince yeniden seçilir.
    function setLoading($select) {
        if ($select.data('pending') === undefined) {
            $select.data('pending', $select.val());
        }
        $select
            .removeAttr('data-kargotr-key')
            .html($('<option value=""></option>').text(cfg.i18n.loading))
            .prop('disabled', true)
            .attr('aria-busy', 'true');
        enhance($select, cfg.i18n.loading);
    }

    function fill($select, items, placeholder, key) {
        var current = $select.data('pending') !== undefined ? $select.data('pending') : $select.val();
        $select.removeData('pending');
        var html = '<option value="">' + $('<div>').text(placeholder).html() + '</option>';
        var found = false;
        for (var i = 0; i < items.length; i++) {
            var name = items[i][1];
            if (name === current) {
                found = true;
            }
            html += '<option value="' + $('<div>').text(name).html().replace(/"/g, '&quot;') + '">' +
                $('<div>').text(name).html() + '</option>';
        }
        $select.html(html).val(found ? current : '').prop('disabled', false).removeAttr('aria-busy');
        if (items.length) {
            $select.attr('data-kargotr-key', key);
        } else {
            $select.removeAttr('data-kargotr-key');
        }
        enhance($select, placeholder);
        return found;
    }

    function ilceId(type, tr) {
        var state = stateOf(type);
        var name = $('#' + type + '_city').val();
        var list = tr[state] ? tr[state].d : [];
        for (var i = 0; i < list.length; i++) {
            if (list[i][1] === name) {
                return list[i][0];
            }
        }
        return null;
    }

    function updateMahalle(type) {
        var id = type + '_address_1';
        var key = mahalleKey(type);
        var state = stateOf(type);

        // Bu ilçenin listesi (veya elle yazma kutusu) zaten yerinde.
        if ($('#' + id).attr('data-kargotr-key') === key) {
            return;
        }

        var $mah = toSelect(id, 'kargotr-mahalle');
        syncManual(type);
        if (!$('#' + type + '_city').val()) {
            fill($mah, [], cfg.i18n.mahalle);
            return;
        }

        // Yanıt geldiğinde müşteri başka il, ilçe veya ülke seçmişse yok sayılır.
        function stale() {
            return country(type) !== 'TR' || mahalleKey(type) !== key || !$('#' + id).is('select');
        }
        function failed() {
            if (!stale()) {
                toManual(id, 'kargotr-mahalle', key);
                syncManual(type);
            }
        }

        setLoading($mah);
        getJSON('tr.json').then(function (tr) {
            if (stale()) {
                return;
            }
            var ilce = ilceId(type, tr);
            if (!ilce) {
                fill($('#' + id), [], cfg.i18n.mahalle);
                return;
            }
            getJSON('mahalle/' + state + '/' + ilce + '.json').then(function (items) {
                if (!stale()) {
                    fill($('#' + id), items, cfg.i18n.mahalle, key);
                }
            }, failed);
        }, failed);
    }

    function updateIlce(type) {
        var id = type + '_city';
        var state = stateOf(type);

        if (state && $('#' + id).attr('data-kargotr-key') === state) {
            if (!isManual($('#' + id))) {
                updateMahalle(type);
            }
            return;
        }

        var $ilce = toSelect(id, 'kargotr-ilce');
        var $mah = toSelect(type + '_address_1', 'kargotr-mahalle');
        syncManual(type);
        if (!state) {
            fill($ilce, [], cfg.i18n.ilce);
            fill($mah, [], cfg.i18n.mahalle);
            return;
        }

        function stale() {
            return country(type) !== 'TR' || stateOf(type) !== state || !$('#' + id).is('select');
        }

        setLoading($ilce);
        setLoading($mah);
        getJSON('tr.json').then(function (tr) {
            if (stale()) {
                return;
            }
            fill($('#' + id), tr[state] ? tr[state].d : [], cfg.i18n.ilce, state);
            updateMahalle(type);
        }, function () {
            if (stale()) {
                return;
            }
            toManual(id, 'kargotr-ilce', state);
            toManual(type + '_address_1', 'kargotr-mahalle', state);
            syncManual(type);
        });
    }

    function apply(type) {
        if (!$('#' + type + '_city').length) {
            return;
        }
        if (country(type) === 'TR') {
            updateIlce(type);
        } else {
            toInput(type + '_city', 'kargotr-ilce');
            toInput(type + '_address_1', 'kargotr-mahalle');
            syncManual(type);
        }
    }

    $(document.body)
        .on('change', '#billing_state, #shipping_state', function () {
            apply(this.id.indexOf('shipping') === 0 ? 'shipping' : 'billing');
        })
        .on('change', '#billing_city.kargotr-ilce, #shipping_city.kargotr-ilce', function () {
            updateMahalle(this.id.indexOf('shipping') === 0 ? 'shipping' : 'billing');
        })
        .on('country_to_state_changed', function () {
            apply('billing');
            apply('shipping');
        });

    // Sunucu listeleri zaten doldurdu; burada yalnız arama kutusu eklenir.
    $('select.kargotr-ilce').each(function () {
        enhance($(this), cfg.i18n.ilce);
    });
    $('select.kargotr-mahalle').each(function () {
        enhance($(this), cfg.i18n.mahalle);
    });
});
