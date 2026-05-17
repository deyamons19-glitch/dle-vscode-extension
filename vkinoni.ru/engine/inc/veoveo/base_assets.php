<script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
<script>
    if (typeof Growl === 'undefined') {
        window.Growl = {
            info: function (options) {
                DLEPush.info(options.text, options.title, options.life ? options.life : 5000);
            },
            warning: function (options) {
                DLEPush.warning(options.text, options.title, options.life ? options.life : 5000);
            },
            error: function (options) {
                DLEPush.error(options.text, options.title, options.life ? options.life : 5000);
            }
        }
    }
</script>
<style>
    .DLEPush-notification .DLEPush-icon {
        display: none;
    }

    .DLEPush-notification.alert-success {
        background-color: #4CAF50 !important;
        color: #fff;
    }

    .DLEPush-notification.alert-info {
        background-color: #0391a3 !important;
        color: #fff;
    }

    .DLEPush-notification.alert-warning {
        background-color: #FF9800 !important;
    }

    .DLEPush-notification.alert-danger {
        background-color: #FF5722 !important;
        color: #fff;
    }

    .pagination {
        margin-bottom: 0;
    }

    .extend-filters-btn {
        padding: 8px 15px;
        background: none;
        border: 1px solid #1A0F39;
        border-radius: 6px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 5px;
        height: 35px;
    }

    .extend-filters-btn:hover {
        background: white;
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__rendered {
        display: flex;
        overflow: hidden;
        align-items: center;
        width: 100px;
        margin-bottom: 0;
        margin-left: 10px;
        text-overflow: ellipsis;
    }

    .veo-catalog .select2-selection.select2-selection--multiple.select2-selection--clearable .select2-selection__rendered {
        height: 32px;
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__choice {
        flex-shrink: 0;
        background: none;
        padding: 0;
        border: none;
        text-overflow: ellipsis;
        margin-left: 0;
    }

    .veo-catalog .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
        padding-right: 0;
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__choice + li:before {
        content: ',';
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__clear {
        right: 0;
        left: auto;
        font-size: 0.9em;
        background: black;
        color: white;
        border-radius: 100%;
        width: 20px;
        height: 20px;
        text-align: center;
        line-height: 18px;
        top: 3px;
    }

    .veo-catalog .select2-container--default .select2-selection--multiple.select2-selection--clearable {
        padding: 0 35px 0 0;
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__choice__remove,
    .veo-catalog .select2-selection.select2-selection--multiple.select2-selection--clearable .select2-search--inline {
        display: none;
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__clear:hover {
        background: black;
        color: white
    }

    .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__placeholder {
        margin-left: 10px;
        color: #999;
    }

    .veo-catalog .select2-selection.select2-selection--multiple.active {
        background: white;
    }

    .veo-catalog .select2-container--default .select2-selection {
        border: 1px solid #dee2e6;
        border-radius: 10px;
        min-height: 38px;
    }

    .veo-catalog .select2-container--default.error .select2-selection {
        border-color: #FF4566;
    }

    .veo-catalog .select2-container--default.error .select2-selection--single .select2-selection__rendered {
        color: #FF4566;
    }

    .veo-catalog .select2-container--default .select2-selection--single {
        padding-top: 4px;
    }

    .veo-catalog .select2-container .select2-search--inline .select2-search__field {
        margin-left: 10px;
        margin-top: 7px;
    }

    .veo-catalog .select2-container--default .select2-selection--multiple:not(.active) {
        background: none;
    }

    .veo-catalog-actions .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }

    .wider-dropdown .select2-results__option--selected {
        background: none !important;
    }

    .wider-dropdown .select2-results__option--highlighted.select2-results__option--selectable {
        background: none !important;
        color: black !important;
    }

    .veo-select2 {
        display: flex;
    }

    .veo-select2 .veo-content-select .checkmark {
        width: 18px;
        height: 18px;
    }

    .select2-results__option--selected .veo-select2 .veo-content-select .checkmark {
        width: 18px;
        height: 18px;
        background-color: #FF872D;
        border-color: #FF872D;
    }

    .select2-results__option--highlighted:not(.select2-results__option--selected) .veo-select2 .veo-content-select .checkmark {
        background-color: #ddd;
    }

    .select2-results__option--selected .veo-select2 .veo-content-select .checkmark::after {
        content: "";
        position: absolute;
        top: 45%;
        left: 50%;
        width: 6px;
        height: 12px;
        border: solid white;
        border-width: 0 3px 3px 0;
        transform: translate(-50%, -50%) rotate(45deg);
    }

    #categoryMapping .form-grid {
        grid-template-columns: 1fr 1fr 1fr;
        border-bottom: 1px solid #ddd;
    }

    #categoryMapping .select2-container {
        margin-bottom: 10px;
    }

    #categoryMapping .add-rule {
        width: 100%;
    }

    .veo-title {
        display: flex;
        text-wrap: nowrap;
    }

    .veo-watch, .veo-block {
        cursor: pointer;
        font-size: 24px;
        color: #DDDBE1;
    }

    .veo-title .additional {
        padding-left: 5px;
        color: rgb(125, 137, 176);
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .veo-quality {
        border-radius: 4px;
        padding: 4px 8px;
        background: rgb(239, 241, 245);
        color: rgb(125, 137, 176);
    }

    .veo-genre {
        font-size: .75rem;
        line-height: 1rem;
        color: rgb(125, 137, 176);
    }

    .veo-copy {
        display: flex;
        gap: 5px;
        align-items: center;
        color: rgb(93, 107, 152);
        border-radius: 6px;
        padding-left: 10px;
    }

    .veo-content-rate {
        display: flex;
        justify-content: space-between;
    }

    .veo-content-rate span {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .veo-content-rate span.kin {
        color: rgb(252, 61, 6);
    }

    .veo-content-rate span.vote {
        color: rgb(125, 137, 176);
    }

    .veo-content-rate .size-3, .veo-copy .size-3 {
        width: .75rem;
        height: .75rem;
    }

    .veo-load-bages {
        margin: 5px 0;
        display: flex;
        gap: 5px;
    }

    .veo-load-status {
        cursor: pointer;
        border-radius: 8px;
        padding: 2px 8px;
        background: rgb(239, 241, 245);
        text-align: center;
        color: rgb(125, 137, 176);
        font-size: 10px;
        margin-bottom: 5px;
    }

    .veo-load-status.with-player {
        background: #99D811;
        color: white;
    }

    .lgbt {
        border-radius: 4px;
        padding: 4px 8px;
        background: rgb(239, 241, 245);
        text-align: center;
        color: rgb(125, 137, 176);
    }

    .veo-title-column {
        margin-right: 15px;
    }

    .veo-catalog-actions {
        display: flex;
        justify-content: space-between;
        border: 1px solid #dee2e6;
        padding: 10px;
        border-radius: 10px;
        background: #FFFFFF;
        bottom: 0;
        position: sticky;
    }

    .veo-catalog-actions .task-select {
        display: none;
        margin-right: 10px;
    }

    .veo-catalog-actions .task-select.show {
        display: inline-block !important;
    }

    .veo-catalog-actions .task-select.show b {
        background: #7C3AED;
        color: #FFFFFF;
        padding: 5px 10px;
        border-radius: 10px;
    }

    .veo-catalog-actions .button-container-selection {
        display: flex;
        align-items: center;
    }

    .veo-content-modal {
        padding-bottom: 20px;
        display: flex;
        gap: 1rem;
    }

    .veo-content-modal img {
        width: 200px;
        border-radius: 10px;
    }

    .veo-content-modal h2 {
        max-width: 500px;
        margin-top: 0;
    }

    .veo-player-container {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 480px;
        border-radius: 10px;
        background-color: #000;
    }

    .veo-sidebar {
        display: flex;
        gap: 20px;
        padding: 5px 0;
        margin-bottom: 20px;
    }

    .veo-sidebar .nav-item {
        padding: 10px 30px;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        color: #aaa;
    }

    .veo-sidebar .nav-item b {
        font-weight: normal;
    }

    .veo-sidebar .nav-item .fa {
        font-size: 1.25rem;
        padding-right: 10px;
        color: #8847F3;
    }

    .veo-sidebar .nav-item:before {
        background: ;
    }

    .veo-sidebar .nav-item.active, .veo-sidebar .nav-item:hover {
        background: white;
        border-color: #8847F3;
        color: #6b7280;
    }

    #veo-content input[type=checkbox]:focus {
        box-shadow: none;
    }

    .veo-content-select input[type="checkbox"] {
        display: none;
    }

    .veo-content-select .checkmark {
        position: relative;
        display: inline-block;
        width: 24px;
        height: 24px;
        border: 1px solid #aaa;
        border-radius: 4px;
        background-color: #fff;
        margin-right: 10px;
        vertical-align: middle;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .veo-content-select input[type="checkbox"]:checked + .checkmark {
        background-color: #8847F3;
        border-color: #8847F3;
    }

    .veo-content-select input[type="checkbox"]:checked + .checkmark::after {
        content: "";
        position: absolute;
        top: 45%;
        left: 50%;
        width: 6px;
        height: 12px;
        border: solid white;
        border-width: 0 3px 3px 0;
        transform: translate(-50%, -50%) rotate(45deg);
    }

    .veo-content-select .checkmark:hover {
        border-color: #9459F4;
    }

    .veo-content-select {
        font-family: Arial, sans-serif;
        font-size: 16px;
        color: #333;
        display: inline-block !important;
        align-items: center;
        cursor: pointer;
    }

    .text-primary-600, .text-primary-600:focus, .text-primary-600:hover {
        color: #8847F3 !important;
    }

    .help-button {
        font-size: 1.5rem;
    }

    .veo-logs table {
        width: 100%;
    }

    .veo-logs table tr {
        line-height: 3;
    }

    .veo-logs .td-label {
        display: block;
        color: #6B7280;
        font-size: 14px;
    }

    .veo-logs table td {
        padding: 10px 0;
    }

    .veo-logs table td:last-child {
        text-align: right;
    }

    .player-customization {
        margin-top: 10px;
        border: 1px solid #c1c7d0;
        background: #f4f5f7;
    }

    .player-customization td {
        padding: 10px;
    }

    .player-customization input {
        border: none;
        background: none;
        cursor: pointer;
    }

    .player-customization input:focus {
        background: white;
    }

    .veo-settings-form iframe {
        width: 100%;
        height: 400px;
    }

    .veo-settings-card {
        background: white;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 20px;
        max-width: 800px;
    }

    .veo-text-label {
        display: flex !important;
        align-items: center;
        margin-bottom: 0px !important;
        height: 100%;
    }

    .veo-settings-category nav {
        display: flex;
        flex-wrap: wrap;
    }

    .veo-settings-category .nav button, #seriesModMapping .nav button {
        padding: 5px 10px;
        border: 1px solid #E5E7EB;
        border-radius: 4px;
        color: black;
        margin: 2px 5px 2px 0;
        background: #f1f5f9;
    }

    .veo-settings-category .nav button:hover, #seriesModMapping .nav button:hover, .veo-settings-category .nav .active button,
    #seriesModMapping .nav .active button {
        background: white;
        border-color: #8847F3;
    }

    .veo-settings-category .tab-pane, #seriesModMapping .tab-pane {
        padding: 20px;
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }

    .veo-settings-category h4 {
        margin-top: 0;
    }

    .veo-task-info {
        margin-bottom: 40px;
    }

    .veo-task-info.veo-info .title {
        background: #FF872D;
    }

    .veo-profile {
        background: white;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 20px;
        max-width: 800px;
    }

    .veo-profile input {
        background-color: #E5E7EB;
    }

    .veo-profile input:active, .veo-profile input:focus {
        border-color: #E5E7EB;
    }

    .disclaimer {
        margin-bottom: 0;
        align-self: center;
        color: #aaa;
    }

    #veo-loader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5); /* Прозрачный черный фон */
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        z-index: 1050;
    }

    .spinner {
        animation: rotate 2s linear infinite;
    }

    .spinner img {
        width: 100px;
        height: 100px;
    }

    .veo-status {
        color: #FFFFFF;
        margin-bottom: 20px;
    }

    #tasks tr td:nth-child(3) {
        max-width: 210px;
    }

    #tasks tr td:nth-child(6) {
        text-align: right;
        white-space: nowrap;
    }

    @keyframes rotate {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }

    .veo-fieldmap-card {
        background: white;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 20px;
        max-width: 800px;
    }

    .veo-categorymap-card {
        background: white;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 20px;
        max-width: 800px;
    }

    .veo-categorymap-card .form-grid:nth-child(1) {
        border-bottom: 1px solid #ddd;
    }

    #movieModal iframe {
        width: 100%;
        height: 100%;
        border: none;
        border-radius: 10px;
    }

    #movieModal .modal-content {
        width: 800px;
        padding: 20px;
        --bs-modal-bg: white;
    }

    #taskModal h1 {
        margin-top: 0;
        font-size: 1.6rem;
        font-weight: bold;
        position: relative;
        margin-bottom: 30px;
    }

    #taskModal h1::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 3px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 2px;
    }

    #taskModal .modal-content {
        width: 500px;
        padding: 20px;
        --bs-modal-bg: white;
        text-align: center;
        border-radius: 15px;
    }

    #taskModal .form-divider {
        height: 1px;
        background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
        margin: 30px 0;
    }

    #taskModal .select2-container .select2-selection--single {
        height: 50px !important;
        line-height: 50px !important;
        padding-top: 0;
        font-size: 16px;
    }

    #taskModal .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 50px !important;
    }

    #taskModal .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 48px;
    }

    #taskModal .task-infos {
        margin: 20px;
    }

    #taskModal .task-info {
        display: none;
    }

    #taskModal button {
        width: 100%;
        height: 50px;
        font-size: 18px;
    }

    #taskModal .veo-content-select {
        cursor: pointer;
    }

    #taskModal .filters {
        text-align: left;
    }

    #taskModal .filters .filter {
        margin-bottom: 10px;
    }

    #taskModal .filters b {
        background: #7C3AED;
        padding: 5px 10px;
        border-radius: 8px;
        color: white;
        display: inline-block;
        margin-right: 5px;
    }

    #taskModal .filters .filter.none {
        display: flex;
        justify-content: center;
    }

    #taskModal .filters .filter.none b {
        background: #FF4566;
    }

    .paginate_button {
        padding: 12px 20px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #4b5563;
    }

    .paginate_button:hover {
        background: #f3f4f6;
    }

    .paginate_button.current {
        background: #f3f4f6;
        color: #6b46c1;
    }

    .veoveo-content {
        padding: 20px;
    }

    .veo-filters {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        align-items: center;
        flex-wrap: wrap;
    }

    .clear-btn {
        padding: 8px 15px;
        background: none;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .clear-btn .fa {
        color: #9ca3af;
    }

    .clear-btn b {
        font-weight: normal;
    }

    .clear-btn:hover {
        background: white;
    }

    .search-container {
        position: relative;
    }

    .search-input {
        width: 100%;
        padding: 8px 15px;
        padding-left: 35px;
        border: 1px solid #e0e0e0;
        background: none;
        border-radius: 6px;
    }

    .search-icon {
        position: absolute;
        left: 10px;
        top: 42%;
        transform: translateY(-50%);
        color: #9ca3af;
    }

    .table-container {
        border-radius: 8px;
        border: none;
        overflow: hidden;
    }

    .table-container table {
        width: 100%;
    }

    .table-container th, .table-container td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #f1f5f9;
        background: white;
    }

    .table-container td {
        height: 62px;
    }

    .table-container th {
        background: none;
        color: #6b7280;
        font-weight: 500;
    }

    .table-container tr th:first-child, .table-container tr td:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
        padding: 12px 0px 12px 15px;
    }

    .table-container tr td:last-child {
        max-width: 290px;
        white-space: normal !important;
    }

    .table-container tr td:last-child .btn {
        width: 100%;
        margin-bottom: 5px;
    }

    .table-container tr th:last-child, .table-container tr td:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
        text-align: center;
    }

    .dataTables_info {
        display: none;
    }

    .dataTables_paginate {
        display: flex;
        justify-content: center;
        gap: 5px;
        padding: 15px 0;
        background: none;
        box-shadow: none;
        margin-bottom: 20px;
    }

    .dataTables_paginate span {
        gap: 5px;
        display: flex;
        align-self: center;
    }

    .pagination span {
        line-height: 3;
    }

    .paginate_button, .page-nav, .page-delimiter {
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e0e0e0;
        border-radius: 10px;
        cursor: pointer;
        background: none;
    }

    .paginate_button.current {
        background: white;
        border-color: #8847F3;
    }

    .paginate_button:hover {
        border-color: #9459F4;
    }

    .paginate_button.previous {
        background: url('uploads/veoveo_larrow.png') 50% #8847F3 no-repeat;
    }

    .paginate_button.next {
        background: url('uploads/veoveo_rarrow.png') 50% #8847F3 no-repeat;
    }

    .paginate_button.disabled {
        border-color: #DDDBE1 !important;
        background-color: #DDDBE1 !important;
    }

    .paginate_button.prev, .paginate_button.next {
        background-color: #8847F3;
        color: white;
        border-color: #8847F3;
    }

    .paginate_button.prev:active, .paginate_button.next:active {
        background: #8847F3;
        color: white;
        border-color: #8847F3;
    }

    .paginate_button.prev:hover:not(.disabled), .paginate_button.next:hover:not(.disabled) {
        border-color: #9459F4;
        background-color: #9459F4;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-field {
        margin-bottom: 16px;
    }

    .form-field.form-flex {
        display: flex;
        flex-direction: row-reverse;
        justify-content: flex-end;
        gap: 10px;
        align-items: center;
    }

    .form-field.form-flex label {
        margin-bottom: 0 !important;
        cursor: pointer;
        user-select: none;
    }

    .form-field-flex {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .form-field-flex .xfields-code {
        font-size: 10px
    }

    .form-label {
        display: block;
        color: #6B7280;
        font-size: 14px;
        margin-bottom: 8px;
    }

    .form-input {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        font-size: 14px;
    }

    .form-input:focus {
        outline: none;
        border-color: #7C3AED;
    }

    .button-group {
        display: flex;
        gap: 12px;
    }

    .button-sticky {
        position: sticky;
        bottom: 0;
        left: 0;
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        max-width: 800px;
    }

    .btn {
        padding: 8px 16px;
        border-radius: 10px;
        font-size: 14px;
        cursor: pointer;
    }

    .btn-primary {
        background: #7C3AED;
        color: white;
        border: none;
    }

    .btn-primary:hover {
        background: #9459F4;
    }

    .btn-primary:active, .btn-primary:focus {
        background: #8847F3 !important;
    }

    .btn-secondary {
        background: white;
        color: #7C3AED;
        border: 1px solid #E5E7EB;
    }

    .password-dots {
        letter-spacing: 2px;
    }

    .veo-info {
        border-radius: 10px;
        margin-bottom: 20px;
        max-width: 800px;
        background: white;
    }

    .veo-info .title {
        color: #ffffff;
        border-radius: 10px 10px 0 0;
        padding: 10px 24px;
    }

    .veo-info p {
        padding: 24px;
    }

    .veo-error.veo-info .title {
        background: #FF4566;
    }

    .veo-filters .select2-container {
        margin-right: 10px;
        min-width: 150px;
    }

    .veo-filters textarea {
        resize: none;
        width: 325px;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        background: none;
        padding: 10px;
        margin-right: 15px;
    }

    .veo-filters h5 {
        margin-top: 0;
        padding-left: 5px;
    }

    .veo-update-informer {
        position: fixed;
        right: -350px;
        background: white;
        z-index: 9999;
        width: 350px;
        border-radius: 0 0 0 10px;
        transition: all 0.1s;
    }

    .veo-update-informer.show {
        right: 0;
    }

    .veo-update-informer .btn.update-informer {
        font-size: 34px;
        line-height: 24px;
        font-weight: 900;
        position: absolute;
        left: -45px;
        top: 0;
        border-radius: 10px 0 0 10px;
        animation: blinkColor 1s infinite alternate;
    }

    @keyframes blinkColor {
        0% {
            color: #FF4566;
        }
        100% {
            color: white;
        }
    }

    .veo-update-content {
        padding: 20px;
    }

    .veo-update-background {
        z-index: 9998;
        display: none;
        background: rgba(0, 0, 0, 0.25);
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }

    .info-link .btn-link {
        padding: 8px 16px 8px 0;
        max-height: 40px;
    }

    .info-link .btn-link, .info-link .btn-link:active, .info-link .btn-link:focus, .info-link .btn-link:hover {
        background: none !important;
        box-shadow: none;
    }

    #collapsePageDescription {
        margin-top: 5px;
    }

    #lang-list {
        padding: 0;
        margin: 0;
        list-style-type: none;
    }

    #lang-list .lang-item {
        padding: 10px 15px;
        margin-bottom: 10px;
        border-radius: 8px;
        border: 1px solid #E5E7EB;
    }

    #lang-list .lang-item:hover {
        background: #E5E7EB;
        cursor: grab;
    }

    #lang-list .lang-item[draggable=true] {
        cursor: grabbing;
    }

    .dle_theme_dark .veo-catalog-actions, .dle_theme_dark .select2-dropdown, .dle_theme_dark .veo-update-informer {
        background: #1a1e29;
    }

    .dle_theme_dark .select2-container--default .select2-results > .select2-results__options,
    .dle_theme_dark .veoveo-content {
        background: #353f53;
    }

    .dle_theme_dark button.extend-filters-btn {
        border-color: #fff;
    }

    .dle_theme_dark button.extend-filters-btn:hover {
        color: #000;
    }

    .dle_theme_dark select2-selection__choice__display,
    .dle_theme_dark input::placeholder,
    .dle_theme_dark textarea.select2-search__field::placeholder {
        color: #fff !important;
    }

    .dle_theme_dark .wider-dropdown .select2-results__option--highlighted.select2-results__option--selectable {
        color: #ccc !important;
    }

    .dle_theme_dark .select2-container--default .select2-results > .select2-results__options {
        border-top: 1px solid #aaa;
    }

    .dle_theme_dark .wider-dropdown .select2-results__option--highlighted.select2-results__option--selectable {
        background: #03A9F2 !important;
        color: #fff !important;
    }

    .dle_theme_dark .select2-container--default.select2-container--focus .select2-selection--multiple {
        border: 1px solid #fff;
    }

    .dle_theme_dark .veo-catalog .select2-selection.select2-selection--multiple .select2-selection__clear {
        background: #fff;
        color: #000;
    }

    .dle_theme_dark .player-customization,
    .dle_theme_dark .select2-container--default .select2-selection--multiple,
    .dle_theme_dark .table-container th, .dle_theme_dark .table-container td,
    .dle_theme_dark .select2-search--dropdown .select2-search__field, .dle_theme_dark .form-input,
    .dle_theme_dark .veo-fieldmap-card, .dle_theme_dark .select2-container--default .select2-selection--single {
        background: none;
    }

    .dle_theme_dark .clear-btn:hover, .dle_theme_dark .veo-update-informer .btn,
    .dle_theme_dark .paginate_button:hover, .dle_theme_dark .paginate_button.current,
    .dle_theme_dark .veoveo-content .btn, .dle_theme_dark .paginate_button.current:hover,
    .dle_theme_dark .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
        color: black;
    }

    .dle_theme_dark .paginate_button, .dle_theme_dark .info-link .btn,
    .dle_theme_dark .veoveo-content .btn-primary, .dle_theme_dark .form-label, .dle_theme_dark .veo-logs .td-label,
    .dle_theme_dark .form-input, .dle_theme_dark .veoveo-content .btn-warning,
    .dle_theme_dark .select2-container--default .select2-selection--single .select2-selection__rendered,
    .dle_theme_dark .veo-content-select {
        color: white;
    }

    .dle_theme_dark .select2-container--default.select2-container--disabled .select2-selection--single {
        background-color: #555;
    }

    .dle_theme_dark .select2-container--default.select2-container--disabled .select2-selection__rendered {
        color: #888;
    }

    .dle_theme_dark .veo-profile,
    .dle_theme_dark .veo-info, .dle_theme_dark .veo-settings-card, .dle_theme_dark .veo-fieldmap-card,
    .dle_theme_dark .select2-container--default .select2-selection--single, .dle_theme_dark .veo-categorymap-card {
        border: 1px solid white;
        background: none;
    }

    .dle_theme_dark .text-primary-600 {
        color: #8847F3 !important;
    }

    @media (max-width: 1640px) {
        .veo-sidebar .nav-item {
            padding: 10px;
        }

        .clear-btn {
            padding: 10px 15px;
        }

        .clear-btn b {
            display: none;
        }

        .veo-filters .select2-container {
            min-width: 100px !important;
            margin-right: 0px !important;
        }

        .veo-filters .select2-selection__rendered {
            width: 55px !important;
        }

        .wider-dropdown {
            width: 160px !important;
        }

        #tasks .btn, .veo-info .btn {
            font-size: 12px;
        }
    }

    @media (max-width: 1540px) {
        #tasks tr td:last-child {
            white-space: normal;
        }

        #tasks .btn, .veo-info .btn {
            font-size: 11px;
            padding: 5px;
        }

        #tasks td:nth-child(6), #tasks td:nth-child(6) {
            max-width: 200px !important;
        }

        #tasks td:nth-child(6) a, #tasks td:nth-child(6) .btn {
            width: 100%;
            margin-bottom: 4px;
        }
    }

    @media (max-width: 1400px) {
        .veo-sidebar .nav-item i {
            display: none;
        }

        .table-container th, .table-container td {
            padding: 5px;
        }
    }

    @media (max-width: 1240px) {
        .veo-content-select .checkmark {
            margin-right: 5px !important;
        }

        .veo-sidebar .nav-item i {
            display: block;
        }

        .veo-sidebar .nav-item .fa {
            padding-right: 0;
        }

        .veo-filters .select2-container {
            max-width: 120px !important;
        }

        .veoveo-content {
            font-size: 12px;
        }

        .veo-sidebar .nav-item b {
            display: none;
        }

        .veo-watch {
            font-size: 18px !important;
        }

        .paginate_button, .page-nav, .page-delimiter {
            width: 40px;
            height: 40px;
        }

        .table-container tr th:first-child, .table-container tr td:first-child {
            padding: 12px 0px 12px 5px !important;
        }
    }

    @media (max-width: 940px) {
        .clear-btn {
            padding: 9px 15px;
        }

        #movieModal .modal-content {
            width: initial !important;
        }

        .search-input {
            padding: 8px 5px;
            padding-left: 25px;
        }

        .search-container .fa {
            font-size: .75rem;
        }

        #veo-content th:nth-child(4), #veo-content td:nth-child(4) {
            max-width: 80px !important;
            overflow-wrap: break-word;
        }

        .veo-content-select .checkmark {
            width: 20px !important;
            height: 20px !important;
        }

        .veoveo-content {
            font-size: 11px;
        }

        .table-container th, .table-container td {
            padding: 2px;
        }

        .btn {
            margin-top: 0 !important;
        }
    }
</style>

<?php

function veoUpdateChecking()
{
    global $db;

    $plugin = $db->super_query("SELECT id, version FROM " . PREFIX . "_plugins where name='Veoveo'");

    $data = http_get_contents(VeoConfig::$upgradeHost);

    if ($data) {
        $data = json_decode($data, true);

        if (version_compare($data['version'], $plugin['version'], '>')) {
            return $data;
        }
    }

    return null;
}

?>

<?php if (!isset($veoSettings['updatechecker']) && veoUpdateChecking()): ?>

    <div class="veo-update-background"></div>
    <div class="veo-update-informer">
        <div class="veo-update-title">
            <button class="btn btn-primary update-informer">!</button>
        </div>
        <div class="veo-update-content">
            <p>
                Доступна новая версия плагина, обновите плагин через страницу
                <a href="/admin.php?mod=plugins">управления плагинами</a>
            </p>

            <button class="mt-15 btn dont-show-update">Больше не показывать</button>
        </div>
    </div>

    <script>
        $('.update-informer').on('click', function () {
            $('.veo-update-background').toggle();
            $('.veo-update-informer').toggleClass('show');

            return false;
        });
        $('.veo-update-background').on('click', function () {
            $(this).toggle();
            $('.veo-update-informer').toggleClass('show');
            return false
        });
        $('.dont-show-update').on('click', function () {
            $('.veo-update-background').toggle();
            $('.veo-update-informer').toggleClass('show');
            $.ajax({
                type: 'POST',
                data: {
                    mod: "veoveo",
                    ajax: true,
                    action: 'settings',
                    fields: {
                        updatechecker: true
                    },
                },
                success: function (response) {
                    location.reload();
                },
                error: function (xhr, status, error) {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });

            return false;
        });
    </script>

<?php endif; ?>