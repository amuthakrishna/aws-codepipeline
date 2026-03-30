'use strict';

/**
 * Config constant
 */
app.constant('APP_MEDIAQUERY', {
    'desktopXL': 1200,
    'desktop': 992,
    'tablet': 768,
    'mobile': 480
});
app.constant('JS_REQUIRES', {
    //*** Scripts
    scripts: {
        //*** Javascript Plugins
        'modernizr': ['../bower_components/modernizr/modernizr.js'],
        'moment': ['../bower_components/moment/min/moment.min.js'],
        'spin': '../bower_components/spin.js/spin.js',

        //*** jQuery Plugins
        'perfect-scrollbar-plugin': ['../bower_components/perfect-scrollbar/js/min/perfect-scrollbar.jquery.min.js', '../bower_components/perfect-scrollbar/css/perfect-scrollbar.min.css'],
        'ladda': ['../bower_components/ladda/dist/ladda.min.js', '../bower_components/ladda/dist/ladda-themeless.min.css'],
        'sweet-alert': ['../bower_components/sweetalert/dist/sweetalert.min.js', '../bower_components/sweetalert/dist/sweetalert.css'],
        'chartjs': '../bower_components/chart.js/dist/Chart.min.js',
        'jquery-sparkline': '../bower_components/jquery.sparkline.build/dist/jquery.sparkline.min.js',
        'ckeditor-plugin': '../bower_components/ckeditor/ckeditor.js',
        'jquery-nestable-plugin': ['../bower_components/jquery-nestable/jquery.nestable.js'],
        'touchspin-plugin': ['../bower_components/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.js', '../bower_components/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css'],
		'spectrum-plugin': ['../bower_components/spectrum/spectrum.js', '../bower_components/spectrum/spectrum.css'],
		
        //*** Controllers
        'dashboardCtrl': 'assets/js/controllers/clip-theme/dashboardCtrl.js',
        'iconsCtrl': 'assets/js/controllers/iconsCtrl.js',
        'vAccordionCtrl': 'assets/js/controllers/vAccordionCtrl.js',
        'ckeditorCtrl': 'assets/js/controllers/ckeditorCtrl.js',
        'laddaCtrl': 'assets/js/controllers/laddaCtrl.js',
        'ngTableCtrl': 'assets/js/controllers/ngTableCtrl.js',
        'cropCtrl': 'assets/js/controllers/cropCtrl.js',
        'asideCtrl': 'assets/js/controllers/asideCtrl.js',
        'toasterCtrl': 'assets/js/controllers/toasterCtrl.js',
        'sweetAlertCtrl': 'assets/js/controllers/sweetAlertCtrl.js',
        'mapsCtrl': 'assets/js/controllers/mapsCtrl.js',
        'chartsCtrl': 'assets/js/controllers/chartsCtrl.js',
        'calendarCtrl': 'assets/js/controllers/calendarCtrl.js',
        'nestableCtrl': 'assets/js/controllers/nestableCtrl.js',
        'validationCtrl': ['assets/js/controllers/validationCtrl.js'],
        'userCtrl': ['assets/js/controllers/userCtrl.js'],
        'selectCtrl': 'assets/js/controllers/selectCtrl.js',
        'wizardCtrl': 'assets/js/controllers/wizardCtrl.js',
        'uploadCtrl': 'assets/js/controllers/uploadCtrl.js',
        'treeCtrl': 'assets/js/controllers/treeCtrl.js',
        'inboxCtrl': 'assets/js/controllers/inboxCtrl.js',
        'xeditableCtrl': 'assets/js/controllers/xeditableCtrl.js',
        'chatCtrl': 'assets/js/controllers/clip-theme/chatCtrl.js',
        'dynamicTableCtrl': 'assets/js/controllers/dynamicTableCtrl.js',
        'NotificationIconsCtrl': 'assets/js/controllers/notificationIconsCtrl.js',
        
        //*** Filters
        'htmlToPlaintext': 'assets/js/filters/htmlToPlaintext.js',

        /*** Application Oriented Files ***/
        'authAppCtrl': ['assets/js/controllers/authentication/authAppCtrl.js'],
        'generalSettingCtrl': ['assets/js/controllers/master/general_setting/generalSettingCtrl.js'],

        /*** Setting Files ***/
        'groupCtrl': ['assets/js/controllers/master/group/groupCtrl.js'],
        'itemCtrl': ['assets/js/controllers/master/item/itemCtrl.js'],
        'ledgerCtrl': ['assets/js/controllers/master/ledger/ledgerCtrl.js'],
        'billGroupCtrl': ['assets/js/controllers/master/bill_group/billGroupCtrl.js'],
        'companyCtrl': ['assets/js/controllers/master/company/companyCtrl.js'],

        'farmerFreightCtrl': ['assets/js/controllers/transaction/farmer_freight/farmerFreightCtrl.js'],
        'saleCtrl': ['assets/js/controllers/transaction/sale/saleCtrl.js'],
        'farmerBillCtrl': ['assets/js/controllers/transaction/farmer_bill/farmerBillCtrl.js'],
        'customerBillCtrl': ['assets/js/controllers/transaction/customer_bill/customerBillCtrl.js'],
        'consignmentInvoiceCtrl': ['assets/js/controllers/transaction/consignment_invoice/consignmentInvoiceCtrl.js'],
        'lorryInvoiceCtrl': ['assets/js/controllers/transaction/lorry_invoice/lorryInvoiceCtrl.js'],
        'paymentCtrl': ['assets/js/controllers/transaction/payment/paymentCtrl.js'],
        'receiptCtrl': ['assets/js/controllers/transaction/receipt/receiptCtrl.js'],
        'journalCtrl': ['assets/js/controllers/transaction/journal/journalCtrl.js'],
        'transferCtrl': ['assets/js/controllers/transaction/transfer/transferCtrl.js'],
        'updatePriceCtrl': ['assets/js/controllers/transaction/update_price/updatePriceCtrl.js'],

        'farmerBillReportCtrl': ['assets/js/controllers/enquiry/farmer_bill/farmerBillReportCtrl.js'],
        'farmerBillExpenseReportCtrl': ['assets/js/controllers/enquiry/farmer_bill_expenses/farmerBillExpenseReportCtrl.js'],
        'customerBillReportCtrl': ['assets/js/controllers/enquiry/customer_bill/customerBillReportCtrl.js'],
        'customerBillExpenseReportCtrl': ['assets/js/controllers/enquiry/customer_bill_expenses/customerBillExpenseReportCtrl.js'],
        'consignmentInvoiceReportCtrl': ['assets/js/controllers/enquiry/consignment_invoice/consignmentInvoiceReportCtrl.js'],
        'consignmentInvoiceExpenseReportCtrl': ['assets/js/controllers/enquiry/consignment_invoice_expenses/consignmentInvoiceExpenseReportCtrl.js'],
        'saleReportCtrl': ['assets/js/controllers/enquiry/sale/saleReportCtrl.js'],
        'weighmentIssueReportCtrl': ['assets/js/controllers/enquiry/weighment_issue/weighmentIssueReportCtrl.js'],
        'paymentReportCtrl': ['assets/js/controllers/enquiry/payment/paymentReportCtrl.js'],
        'receiptReportCtrl': ['assets/js/controllers/enquiry/receipt/receiptReportCtrl.js'],
        'journalReportCtrl': ['assets/js/controllers/enquiry/journal/journalReportCtrl.js'],
        'transferReportCtrl': ['assets/js/controllers/enquiry/transfer/transferReportCtrl.js'],
        'trialBalanceReportCtrl': ['assets/js/controllers/enquiry/trial_balance/trialBalanceReportCtrl.js'],
        'customerBalanceListReportCtrl': ['assets/js/controllers/enquiry/customer_balance_list/customerBalanceListReportCtrl.js'],
        'farmerBalanceListReportCtrl': ['assets/js/controllers/enquiry/farmer_balance_list/farmerBalanceListReportCtrl.js'],

        'consolidatedCustomerReportCtrl': ['assets/js/controllers/enquiry/consolidated_customer/consolidatedCustomerReportCtrl.js'],
        'farmerBillFreightReportCtrl': ['assets/js/controllers/enquiry/farmer_bill_freight/farmerBillFreightReportCtrl.js'],

        'customerCollectionListReportCtrl': ['assets/js/controllers/enquiry/customer_collection_list/customerCollectionListReportCtrl.js'],
        'dailyStatementReportCtrl': ['assets/js/controllers/enquiry/daily_statement/dailyStatementReportCtrl.js'],

        'customerWeeklyStatementReportCtrl': ['assets/js/controllers/enquiry/customer_weekly_statement/customerWeeklyStatementReportCtrl.js'],
        'stockReportCtrl': ['assets/js/controllers/enquiry/stock_report/stockReportCtrl.js'],
        'lotStockReportCtrl': ['assets/js/controllers/enquiry/lot_stock_report/lotStockReportCtrl.js'],
        'vilasamEnquiryReportCtrl': ['assets/js/controllers/enquiry/vilasam_enquiry/vilasamEnquiryReportCtrl.js'],
        'vilasamSalesRateWiseEnquiryReportCtrl': ['assets/js/controllers/enquiry/vilasam_sales_rate_wise_enquiry/vilasamSalesRateWiseEnquiryReportCtrl.js'],
        'consolidatedConsignmentEnquiryReportCtrl': ['assets/js/controllers/enquiry/consolidated_consignment_enquiry/consolidatedConsignmentEnquiryReportCtrl.js'],
        'lorrytInvoiceReportCtrl': ['assets/js/controllers/enquiry/lorry_invoice/lorrytInvoiceReportCtrl.js'],

        

        'sizeCtrl': ['assets/js/controllers/master/size/sizeCtrl.js'],
        'productCtrl': ['assets/js/controllers/master/product/productCtrl.js'],
        'colourCtrl': ['assets/js/controllers/master/colour/colourCtrl.js'],
        'hsnGroupCtrl': ['assets/js/controllers/master/hsn_group/hsnGroupCtrl.js'],
        

        'userCtrl': ['assets/js/controllers/master/user/userCtrl.js'],
        'userPermissionCtrl': ['assets/js/controllers/master/user_permission/userPermissionCtrl.js'],
        'financialCtrl' : ['assets/js/controllers/financialCtrl.js'],
        /*** Setting Files ***/

    },
    //*** angularJS Modules
    modules: [{
        name: 'angularMoment',
        files: ['../bower_components/angular-moment/angular-moment.min.js']
    }, {
        name: 'toaster',
        files: ['../bower_components/AngularJS-Toaster/toaster.js', '../bower_components/AngularJS-Toaster/toaster.css']
    }, {
        name: 'angularBootstrapNavTree',
        files: ['../bower_components/angular-bootstrap-nav-tree/dist/abn_tree_directive.js', '../bower_components/angular-bootstrap-nav-tree/dist/abn_tree.css']
    }, {
        name: 'angular-ladda',
        files: ['../bower_components/angular-ladda/dist/angular-ladda.min.js']
    }, {
        name: 'ngTable',
        files: ['../bower_components/ng-table/dist/ng-table.min.js', '../bower_components/ng-table/dist/ng-table.min.css']
    }, {
        name: 'ui.select',
        files: ['../bower_components/angular-ui-select/dist/select.min.js', '../bower_components/angular-ui-select/dist/select.min.css', '../bower_components/select2/dist/css/select2.min.css', '../bower_components/select2-bootstrap-css/select2-bootstrap.min.css', '../bower_components/selectize/dist/css/selectize.bootstrap3.css']
    }, {
        name: 'ui.mask',
        files: ['../bower_components/angular-ui-mask/dist/mask.min.js']
    }, {
        name: 'ngImgCrop',
        files: ['../bower_components/ng-img-crop/compile/minified/ng-img-crop.js', '../bower_components/ng-img-crop/compile/minified/ng-img-crop.css']
    }, {
        name: 'angularFileUpload',
        files: ['../bower_components/angular-file-upload/dist/angular-file-upload.min.js']
    }, {
        name: 'ngAside',
        files: ['../bower_components/angular-aside/dist/js/angular-aside.min.js', '../bower_components/angular-aside/dist/css/angular-aside.min.css']
    }, {
        name: 'truncate',
        files: ['../bower_components/angular-truncate/src/truncate.js']
    }, {
        name: 'oitozero.ngSweetAlert',
        files: ['../bower_components/ngSweetAlert/SweetAlert.min.js']
    }, {
        name: 'monospaced.elastic',
        files: ['../bower_components/angular-elastic/elastic.js']
    }, {
        name: 'ngMap',
        files: ['../bower_components/ngmap/build/scripts/ng-map.min.js']
    }, {
        name: 'tc.chartjs',
        files: ['../bower_components/tc-angular-chartjs/dist/tc-angular-chartjs.min.js']
    }, {
        name: 'flow',
        files: ['../bower_components/ng-flow/dist/ng-flow-standalone.min.js']
    }, {
        name: 'uiSwitch',
        files: ['../bower_components/angular-ui-switch/angular-ui-switch.min.js', '../bower_components/angular-ui-switch/angular-ui-switch.min.css']
    }, {
        name: 'ckeditor',
        files: ['../bower_components/angular-ckeditor/angular-ckeditor.min.js']
    }, {
        name: 'mwl.calendar',
        files: ['../bower_components/angular-bootstrap-calendar/dist/js/angular-bootstrap-calendar-tpls.js', '../bower_components/angular-bootstrap-calendar/dist/css/angular-bootstrap-calendar.min.css', 'assets/js/config/config-calendar.js']
    }, {
        name: 'ng-nestable',
        files: ['../bower_components/ng-nestable/src/angular-nestable.js']
    }, {
        name: 'vAccordion',
        files: ['../bower_components/v-accordion/dist/v-accordion.min.js', '../bower_components/v-accordion/dist/v-accordion.min.css']
    }, {
        name: 'xeditable',
        files: ['../bower_components/angular-xeditable/dist/js/xeditable.min.js', '../bower_components/angular-xeditable/dist/css/xeditable.css', 'assets/js/config/config-xeditable.js']
    }, {
        name: 'checklist-model',
        files: ['../bower_components/checklist-model/checklist-model.js']
    }, {
        name: 'angular-notification-icons',
        files: ['../bower_components/angular-notification-icons/dist/angular-notification-icons.min.js', '../bower_components/angular-notification-icons/dist/angular-notification-icons.min.css']
    }, {
        name: 'angularSpectrumColorpicker',
        files: ['../bower_components/angular-spectrum-colorpicker/dist/angular-spectrum-colorpicker.min.js']
    }]
});
