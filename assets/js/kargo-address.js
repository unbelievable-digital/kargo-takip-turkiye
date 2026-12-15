/**
 * Kargo Takip: Türkiye il / ilçe / mahalle seçim listeleri
 *
 * Türkiye seçiliyken {type}_city ilçe, {type}_address_1 mahalle seçim listesi
 * olur; başka ülke seçilince yeniden metin kutusuna döner. Veri statik JSON
 * dosyalarından okunur (assets/address/).
 */
jQuery(function ($) {
    if (typeof kargoTRAddress === 'undefined') {
        return;
    }

    var cfg = kargoTRAddress;
    var cache = {};

    function getJSON(path) {
        if (!cache[path]) {
            cache[path] = $.ajax({
                url: cfg.base + path + '?v=' + encodeURIComponent(cfg.version),
                dataType: 'json',
                cache: true
            });
            // Başarısız istek önbellekte kalmasın; sonraki seçimde yeniden denenir.
            cache[path].fail(function () {
                delete cache[path];
            });
        }
        return cache[path];
    }

    function country(type) {
        var el = $('#' + type + '_country');
        return el.length ? el.val() : '';
    }

    function enhance($select, placeholder) {
        if (!$.fn.selectWoo) {
            return;
        }
        if ($select.data('select2')) {
            $select.selectWoo('destroy');
        }
        $select.selectWoo({ width: '100%', placeholder: placeholder, allowClear: false });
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
        var $select = $('<select></select>')
            .attr({ id: id, name: $el.attr('name') })
            .addClass(($el.attr('class') || '').replace('input-text', '').trim())
            .addClass(cls)
            .data('pending', $el.val());
        $el.replaceWith($select);
        return $select;
    }

    // Seçim listesini metin kutusuna geri çevirir.
    function toInput(id, cls) {
        var $el = $('#' + id);
        if (!$el.length || !$el.is('select.' + cls)) {
            return;
        }
        if ($el.data('select2')) {
            $el.selectWoo('destroy');
        }
        var $input = $('<input type="text" />')
            .attr({ id: id, name: $el.attr('name') })
            .addClass('input-text')
            .val('');
        $el.replaceWith($input);
    }

    function fill($select, items, placeholder) {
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
        $select.html(html).val(found ? current : '');
        enhance($select, placeholder);
        return found;
    }

    function ilceId(type, tr) {
        var state = $('#' + type + '_state').val();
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
        var $mah = toSelect(type + '_address_1', 'kargotr-mahalle');
        var state = $('#' + type + '_state').val();
        getJSON('tr.json').then(function (tr) {
            var id = ilceId(type, tr);
            if (!id || !tr[state]) {
                fill($mah, [], cfg.i18n.mahalle);
                return;
            }
            getJSON('mahalle/' + state + '.json').then(function (data) {
                if (ilceId(type, tr) === id) {
                    fill($mah, data[String(id)] || [], cfg.i18n.mahalle);
                }
            });
        });
    }

    function updateIlce(type) {
        var $ilce = toSelect(type + '_city', 'kargotr-ilce');
        var state = $('#' + type + '_state').val();
        getJSON('tr.json').then(function (tr) {
            if ($('#' + type + '_state').val() !== state) {
                return;
            }
            fill($ilce, tr[state] ? tr[state].d : [], cfg.i18n.ilce);
            updateMahalle(type);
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
