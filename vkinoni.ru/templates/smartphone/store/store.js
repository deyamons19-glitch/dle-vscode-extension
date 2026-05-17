// STORE 8.2
function initStore() {
    let store = JSON.parse(localStorage.getItem('storeData') || '{}');
    if(!store.cart) store.cart = [];
    if(!store.address) store.address = '';
    if(!store.address1) store.address1 = '';
    if (typeof store.devtype === 'undefined') {
        store.devtype = 1;
    }
    localStorage.setItem('storeData', JSON.stringify(store));
    return store;
}

// Проверка остатка
function checkStock(item, callback){
    if (window.storeConfig.counts === 0) {
        callback(1);
        return;
    }
    
    if (window.storeConfig.ware === 0) {
        callback(999999);
        return;
    }
    
    let store = initStore();
    let data = { action: 'stock', id: item.id, pattern: item.pattern, devtype: store.devtype };
    
    // 0 - самовывоз, 1 - доставка
    if (store.devtype === 0) {
        data.address = store.address;
    } else {
        data.city = store.address.split(',')[0];
    }

    $.ajax({
        url: '/index.php?controller=ajax&mod=store',
        type: 'POST',
        dataType: 'json',
        data: data,
        success: function(res){
            callback(res.stock || 0);
        }
    });
}

// Добавление в корзину
$(document).on('click', 'a[data-store]', function(e){
    e.preventDefault();

    let item = JSON.parse($(this).attr("data-store"));
    item.count = 1;

    if (item.type === 0 && item.pattern && item.pattern.trim() !== '') {
        let patternSum = 0;

        item.pattern.split('||').forEach(p => {
            let sub = p.split('|');
            if (sub.length === 3) {
                patternSum += parseInt(sub[2].replace(/\s+/g, ''), 10);
            }
        });

        item.price = patternSum;
    } else {
        item.price = parseInt(
            item.price.toString().replace(/\s+/g, ''),
            10
        );
    }

    let store = initStore();

    checkStock(item, function(stock){
        if (stock < 1) {
            DLEPush.error("Товар отсутствует на складе");
            return;
        }

        item.stock = stock;

        let key = item.id + '~' + item.pattern;
        let index = store.cart.findIndex(c => c.id + '~' + c.pattern === key);

        if (index !== -1) {
            if (store.cart[index].count < stock) {
                store.cart[index].count++;
            } else {
                DLEPush.error("Достигнут максимальный остаток на складе");
            }
        } else {
            store.cart.push(item);
            $('<a>', { href: '#store-basketadd', name: 'modal', style: 'display:none' }).appendTo('body').trigger('click').remove();
            var $img = $('.storeadd-modal > div > img');
            if ($img.length) {
                $img.replaceWith($img.clone(true, true));
            }
        }

        localStorage.setItem('storeData', JSON.stringify(store));
        updateCartModal();
    });
});

// Прибавить, уменьшить кол-вл
$(document).on('click', '#cart_max, #cart_min', function(){
    let $item = $(this).closest('.store-cart_item');
    let key = $item.data('id');
    let store = initStore();
    let item = store.cart.find(c => c.id + '~' + c.pattern === key);
    if (!item) return;

    if(this.id === 'cart_max'){
        // Проверяем склад через AJAX
        checkStock(item, function(stock){
            const isFakeStockMode = window.storeConfig.counts === 0;
            const maxAllowed = isFakeStockMode ? 1 : (stock || 999999);

            if(item.count < maxAllowed){
                item.count++;
                item.stock = stock;
            } else {
                DLEPush.error("Достигнут максимальный остаток на складе");
            }

            localStorage.setItem('storeData', JSON.stringify(store));
            updateCartModal();
        });
    } 
    else if(this.id === 'cart_min'){
        // Просто уменьшаем, минимум 1
        if(item.count > 1){
            item.count--;
            localStorage.setItem('storeData', JSON.stringify(store));
            updateCartModal();
        }
    }
});

// Промокоды
let appliedPromo = { code: '', sale: 0 };
$('.store-bask_promo > a').on('click', function(e){
    e.preventDefault();
    let promo = $('#promocode').val().trim();
    if(!promo) return;

    $.ajax({
        url: '/index.php?controller=ajax&mod=store',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'promo',
            code: promo,
            cart: JSON.stringify(initStore().cart)
        },
        success: function(res){
            if(res.success){
                appliedPromo.code = promo;
                appliedPromo.sale = res.sale || 0;
                $('#cart_promo').text(appliedPromo.sale);
                $('#cart_promob').show();
            } else {
                DLEPush.error(res.message || 'Промо-код не действует');
                appliedPromo = { code:'', sale:0 };
                $('#cart_promob').hide();
            }
            updateCartModal();
        },
        error: function(xhr, status, err){
            console.log('Ошибка AJAX промо-кода:', status, err);
        }
    });
});

// Рендер корзины
function updateCartModal() {
    let store = initStore();
    
    let totalCount = store.cart.reduce((sum, item) => sum + (item.count || 0), 0);
    $('#cart_counts').text(totalCount);
    
    $('#store_cart').val(JSON.stringify(store.cart));
    $('#store_address').val(store.address || '');
    $('#store_devtype').val(store.devtype);
    $('#store_delivery').text(store.address);
    
    let $list = $('#cart_lists').empty();
    let totalSum = 0;

    if (store.cart.length === 0) {
        $list.append('<div class="store-cart_itemno">В корзине пусто</div>');
    } else {
        store.cart.forEach(item => {
            let html = `
            <div class="store-cart_item" data-id="${item.id}~${item.pattern}" data-stock="${item.stock}">
                <img src="${item.img}" />
                <div class="store-cart_title">
                    <b>${item.title}</b>
                    <span>${item.price.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " ")} ${window.storeConfig.currency}</span>
                    <div>${(item.pattern || '').split('||').filter(p => p.trim() !== '').map(p => {let parts = p.split('|');return parts.length >= 2 ? `${parts[0]}: ${parts[1]}` : p;}).join(', ')}</div>
                </div>
                <div class="store-cart_count">
                    <a id="cart_min">-</a>
                    <input type="text" value="${item.count}">
                    <a id="cart_max">+</a>
                </div>
                <i id="cart_del" class="fa-regular fa-trash"></i>
            </div>`;
            $list.append(html);
            totalSum += item.price * item.count;
        });
    }

    // Сумма без бонусов и промо
    let sumWithoutDiscounts = totalSum;

    // Бонусы
    let bonusUsed = 0;
    if($('#bonus').is(':checked')){
        bonusUsed = Math.min(totalSum, window.storeConfig.bonus || 0);
        totalSum -= bonusUsed;
        $('#cart_bonus').text(bonusUsed);
        $('#cart_bonusb').show();
    } else {
        $('#cart_bonusb').hide();
    }

    // Промо-код
    if(appliedPromo.sale > 0){
        let discount = Math.floor(totalSum * appliedPromo.sale / 100);
        totalSum -= discount;
        $('#cart_promo').text(appliedPromo.sale);
        $('#cart_promob').show();
    } else {
        $('#cart_promob').hide();
    }
    
    // Вывод выбранной доставки в корзине
    if (store.devtype === 1) {
        $('#store_deliveryt').text('Доставка');
    } else {
        $('#store_deliveryt').text('Самовывоз');
    }
    
    let address = store.address || '';
    let address1 = store.address1 || '';
    $('#store_deliverya').html(address + (address1 ? `<div>${address1}</div>` : ''));
    
    // Доставка
    if(window.storeConfig.address === 1 && store.devtype === 1) {
        let deliveryAddress = store.address || '';
        let city = deliveryAddress.split(',')[0] || '';
    
        if(city){
            $.ajax({
                url: '/index.php?controller=ajax&mod=store',
                type: 'POST',
                dataType: 'json',
                data: { action: 'deliveryPrice', city: city },
                success: function(res){
                    let deliveryPrice = parseFloat(res.price || 0);
                    let totalSumWithDelivery = totalSum + deliveryPrice;
    
                    $('#cart_devprice').text(deliveryPrice.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
                    $('#cart_devpriceb').show();
    
                    $('#cart_sumof').text(totalSumWithDelivery.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
                },
                error: function(xhr, status, err){
                    $('#cart_devpriceb').hide();
                    $('#cart_sumof').text(totalSum.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
                }
            });
        } else {
            $('#cart_devpriceb').hide();
            $('#cart_sumof').text(totalSum.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
        }
    } else {
        $('#cart_devpriceb').hide();
        $('#cart_sumof').text(totalSum.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
    }

    $('#cart_sum').text(store.cart.reduce((sum,i)=>sum+i.price*i.count,0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
}

// Выбор адреса доставки или самовывоз
$("#devadd, #devaddr, #devfilial").on("submit", function (e) {
    e.preventDefault();
    var $form = $(this);
    var formId = $form.attr("id");
    var deliveryData = {};
    var store = initStore();

    if (formId === "devadd") {
        deliveryData = {
            type: 1,
            city: $("#address").val().split(",")[0] || "Город",
            address: $("#address").val(),
            entrance: $('[name="entrance"]').val(),
            floor: $('[name="floor"]').val(),
            apartment: $('[name="apartment"]').val(),
        };
        store.devtype = 1;
        store.address = deliveryData.address;
        store.address1 = `Подъезд: ${deliveryData.entrance}, Этаж: ${deliveryData.floor}, Квартира: ${deliveryData.apartment}`;
    } else {
        var $selected = $form.find('input[name="filial"]:checked');
        if (!$selected.length) return alert("Выберите адрес/офис");
        var textDiv = $selected.closest("label").find("div");
        var officeText = textDiv.clone().children().remove().end().text().trim();

        deliveryData = {
            type: formId === "devfilial" ? 0 : 1,
            city: officeText.split(",")[0],
            address: officeText,
            phone: formId === "devfilial" ? textDiv.find("span").text() : "",
            entrance: "",
            floor: "",
            apartment: "",
        };

        store.devtype = (formId === "devfilial" ? 0 : 1);
        store.address = deliveryData.address;
    }    

    $.ajax({
        url: '/index.php?controller=ajax&mod=store',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'delivery',
            delivery: deliveryData
        },
        success: function(res){
            DLEPush.info('Адрес успешно выбран');
            store.address1 = [res.entrance ? `Подъезд: ${res.entrance}` : '', res.floor ? `Этаж: ${res.floor}` : '', res.apartment ? `Квартира: ${res.apartment}` : ''].filter(Boolean).join(', ');
            localStorage.setItem('storeData', JSON.stringify(store));
            updateCartModal();
        },
        error: function(xhr, status, err){
            console.log('Ошибка AJAX доставки:', status, err);
        }
    });

    $(".modal").hide();
    $("body").css("overflow", "auto");
    $(".e-overlay").remove();
    localStorage.setItem('storeData', JSON.stringify(store));
    updateCartModal();
});

// Удаление адреса доставки
$(document).on("click", ".store-deliv1_list #del", function (e) {
    e.preventDefault();
    e.stopPropagation();

    let $label = $(this).closest("label");
    let addrId = $label.find('input[name="filial"]').val();
    if (!addrId) return;

    $.ajax({
        url: '/index.php?controller=ajax&mod=store',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'deliverydel',
            id: addrId
        },
        success: function (res) {
            if (!res.success) {
                alert(res.message || 'Ошибка удаления');
                return;
            }

            let store = initStore();
            store.address = 'Москва';
            localStorage.setItem('storeData', JSON.stringify(store));
            window.storeConfig.devtype = 1;
            $label.remove();
            updateCartModal();
        },
        error: function () {
            alert('Ошибка AJAX при удалении адреса');
        }
    });
});

// Удаление товара
$(document).on('click', '#cart_del', function(){
    let $item = $(this).closest('.store-cart_item');
    let key = $item.data('id');
    let store = initStore();

    store.cart = store.cart.filter(c => c.id + '~' + c.pattern !== key);

    localStorage.setItem('storeData', JSON.stringify(store));
    updateCartModal();
});

// Очистка корзины
$('#cart_dels').on('click', function(){
    let store = { cart: [], address: '' };
    localStorage.setItem('storeData', JSON.stringify(store));
    updateCartModal();
});

// Слушаем чекбокс бонусов
$('#bonus').on('change', function(){
    updateCartModal();
});

$(document).ready(function(){
    $('#bonus_user').text(window.storeConfig.bonus || 0);
    updateCartModal();
});

// Характеристики
$(document).on("change", ".store-pattern input[type=radio]", function () {
    let belliBuy = $(this).closest(".store-item");
    let btn = belliBuy.find("a[data-store]");
    let patterns = [];
    let totalPrice = 0;
    belliBuy.find(".store-pattern").each(function () {
        let selectedInput = $(this).find("input[type=radio]:checked");
        if (selectedInput.length) {
            let val = selectedInput.val();
            patterns.push(val);
            let parts = val.split("|");
            let pricePart = (parts[2] || "0").replace(/\s+/g, "");
            totalPrice += parseFloat(pricePart) || 0;
        }
    });
    if (btn.length) {
        let storeData = btn.attr("data-store");
        storeData = storeData ? JSON.parse(storeData) : {};
        storeData.pattern = patterns.join("||");
        storeData.price = totalPrice;
        btn.attr("data-store", JSON.stringify(storeData));
    }
    belliBuy.find(".store-pattern_price").text(totalPrice.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " "));
});

$('input[type="radio"]').on('change', function () {
    const $group = $(this).closest('.store-pattern');
    $group.find('label').removeClass('active');
    $(this).parent('label').addClass('active');
    const selectedValue = $(this).val();
    const parts = selectedValue.split("|");
    const name = parts[1];
    $(".mor-full_buy > ul").hide();
    $("#" + name).show();
});

// TABS
$(window).on('load hashchange', () => location.hash && switchTab(location.hash.slice(1)));
$('[data-tab]').on('click', function () { switchTab($(this).data('tab')); });
function switchTab(tab) {
    $('.tab-content, [data-tab]').removeClass('active');
    $('#' + tab).addClass('active');
    $('[data-tab="' + tab + '"]').addClass('active');
}

// Очищение корзины
document.addEventListener("DOMContentLoaded", function () {
    const params = new URLSearchParams(location.search);
    if (params.has('result') || params.has('payment')) {
        let store = JSON.parse(localStorage.getItem("storeData"));
        if (store) {
            store.cart = [];
            localStorage.setItem("storeData", JSON.stringify(store));
        }
    }
});