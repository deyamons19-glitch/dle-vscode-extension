<div class="store-recep">
    <h2>Номер заказа: {id}</h2>
    <ul class="store-recep_head">
        <li><span>Заказ поступил: </span>{date}</li>
        <li><span>Имя: </span>{user-login}</li>
        <li><span>Тип: </span>{dev-type}</li>
        [dev-price]
        <li><span>Адрес склада: </span>{dev-office} ({dev-km} km)</li>
        <li><span>Стоимость доставки: </span>{dev-price}{currency}</li>
        [/dev-price]
        <li><span>Адрес: </span>{address}</li>
        [sale]
        <li><span>Промокод: </span>{promocode} {sale}%</li>
        [/sale]
        <li><span>Телефон: </span>{phone}</li>
    </ul><br><br>
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Наименование</th>
                <th>Характеристики</th>
                <th>Цена</th>
                <th>Кол-во</th>
            </tr>
        </thead>
        <tbody>
            [list]
            <tr>
                <th><a href="{item-link}">{item-id}</a></th>
                <th>{item-title}</th>
                <th>{item-pattern}</th>
                <th>{item-price} {currency}</th>
                <th>{item-quantity}</th>
            </tr>
    		[/list]
        </tbody>
        <tfoot>
        [dev-price]
        <tr>
            <td colspan="3">Итого за доставку:</td>
            <td>{dev-price}{currency}</td>
        </tr>
        [/dev-price]
        <tr>
            <td colspan="3">Итого:</td>
            <td>{total}{currency}</td>
        </tr>
    </tfoot>
    </table>
    
    <div class="store-recep_sign">
        <div>Сотрудник магазина: <span></span></div>
        <div>Покупатель: <span></span></div>
    </div>
</div>

<br><br><button class="e-btn" id="printBtn">Печать</button>

<script>
document.addEventListener("DOMContentLoaded", function() {
    document.getElementById('printBtn').addEventListener('click', function() {
        var printContents = document.querySelector('.store-recep').outerHTML;
        var styles = document.head.querySelectorAll('link[rel="stylesheet"]');
        var printWindow = window.open('', '_blank');
        printWindow.document.write('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Распечатать чек</title>');
        styles.forEach(function(style) {
            printWindow.document.write(style.outerHTML);
        });
        printWindow.document.write('</head><body style="background: #fff;color: #000;">');
        printWindow.document.write(printContents);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    });
});
</script>