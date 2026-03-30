'use strict';

/**
 * Config for the router
 */
app.config(['$stateProvider', '$urlRouterProvider', '$controllerProvider', '$compileProvider', '$filterProvider', '$provide', '$ocLazyLoadProvider', 'JS_REQUIRES',
function ($stateProvider, $urlRouterProvider, $controllerProvider, $compileProvider, $filterProvider, $provide, $ocLazyLoadProvider, jsRequires) {

    app.controller = $controllerProvider.register;
    app.directive = $compileProvider.directive;
    app.filter = $filterProvider.register;
    app.factory = $provide.factory;
    app.service = $provide.service;
    app.constant = $provide.constant;
    app.value = $provide.value;

    // LAZY MODULES

    $ocLazyLoadProvider.config({
        debug: false,
        events: true,
        modules: jsRequires.modules
    });

    // APPLICATION ROUTES
    // -----------------------------------
    // For any unmatched url, redirect to /app/dashboard
    //$urlRouterProvider.otherwise("/app/clip-theme/dashboard");
    $urlRouterProvider.otherwise("/login/signin");

    //
    // Set up the states
    $stateProvider.state('app', {
        url: "/app",
        templateUrl: "assets/views/clip-theme/app.html",
        resolve: loadSequence('modernizr', 'moment', 'angularMoment', 'uiSwitch', 'perfect-scrollbar-plugin', 'toaster', 'ngAside', 'vAccordion', 'sweet-alert', 'chartjs', 'tc.chartjs', 'oitozero.ngSweetAlert', 'chatCtrl', 'truncate', 'htmlToPlaintext', 'angular-notification-icons'),
        abstract: true
    }).state('app.dashboard', {
        url: "/dashboard",
        templateUrl: "assets/views/clip-theme/dashboard.html",
        resolve: loadSequence('jquery-sparkline', 'dashboardCtrl'),
        title: 'Dashboard',
        ncyBreadcrumb: {
            label: 'Dashboard'
        }
    })

    .state('login', {
        url: '/login',
        template: '<div ui-view class="fade-in-right-big smooth"></div>',
        abstract: true
    }).state('login.signin', {
        url: '/signin',
        templateUrl: "assets/views/authentication/signin.html",
        resolve: loadSequence('authAppCtrl', 'toaster'),
    })

    .state('master', {
        url: "/master",
        templateUrl: "assets/views/master/app.html",
       resolve: loadSequence(  'moment', 'perfect-scrollbar-plugin', 'toaster', 'ui.select', 'truncate', 'htmlToPlaintext'),
        abstract: true
    })
    .state('master.item', {
        url: "/item",
        templateUrl: "assets/views/master/item/index.html",
        title: 'Item',
        resolve: loadSequence('itemCtrl'),
    }) 

   .state('master.company', {
        url: "/company",
        templateUrl: "assets/views/master/company/index.html",
        title: 'Company',
        resolve: loadSequence('companyCtrl'),
    })  

    .state('master.group', {
        url: "/group",
        templateUrl: "assets/views/master/group/index.html",
        title: 'Group',
        resolve: loadSequence('groupCtrl'),
    }) 
    .state('master.bill_group', {
        url: "/bill_group",
        templateUrl: "assets/views/master/bill_group/index.html",
        title: 'Bill Group',
        resolve: loadSequence('billGroupCtrl'),
    })          
    .state('master.ledger', {
        url: "/ledger",
        templateUrl: "assets/views/master/ledger/index.html",
        title: 'Ledger',
        resolve: loadSequence('ledgerCtrl'),
    })
    .state('master.general_setting', {
        url: "/general_setting",
        templateUrl: "assets/views/master/general_setting/index.html",
        title: 'General Settings',
        resolve: loadSequence('generalSettingCtrl'),
    })
    .state('master.user_details', {
        url: '/user_details',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'User Details',
    }) 
    .state('master.user_details.user_permission', {
        url: "/user_permission",
        templateUrl: "assets/views/master/user_permission/index.html",
        title: 'User Permissions',
        resolve: loadSequence('userPermissionCtrl'),
    })

    .state('master.user_details.user', {
        url: "/user",
        templateUrl: "assets/views/master/user/index.html",
        title: 'Users',
        resolve: loadSequence('userCtrl'),
    })
    .state('financial', {
        url: "/financial",
        templateUrl: "assets/views/app_financial.html",
        resolve: loadSequence(  'moment', 'perfect-scrollbar-plugin', 'toaster', 'ui.select', 'truncate', 'htmlToPlaintext'),
        abstract: true
    })

    .state('financial.year', {
        url: '/year',
        templateUrl: "assets/views/financial_year.html",
        resolve: loadSequence('financialCtrl'),
        params: {account_manager: null},
    })
    .state('transaction', {
        url: "/transaction",
        templateUrl: "assets/views/transaction/app.html",
       resolve: loadSequence('moment', 'perfect-scrollbar-plugin', 'toaster', 'ui.select', 'truncate', 'htmlToPlaintext'),
        abstract: true
    })
     .state('transaction.farmer_freight', {
        url: "/farmer_freight",
        templateUrl: "assets/views/transaction/farmer_freight/index.html",
        title: 'Farmer Freight',
        resolve: loadSequence('farmerFreightCtrl', 'ledgerCtrl', 'saleCtrl'),
    }) 
    .state('transaction.sale', {
        url: "/sale",
        templateUrl: "assets/views/transaction/sale/index.html",
        title: 'Weighment',
        resolve: loadSequence('saleCtrl', 'farmerBillCtrl', 'itemCtrl', 'ledgerCtrl', 'billGroupCtrl', 'saleReportCtrl'),
    }) 
    .state('transaction.farmer_bill', {
        url: "/farmer_bill",
        templateUrl: "assets/views/transaction/farmer_bill/index.html",
        title: 'Farmer Bill',
        resolve: loadSequence('farmerBillCtrl', 'saleCtrl', 'ledgerCtrl', 'farmerBillReportCtrl','paymentCtrl','itemCtrl'),
    }) 
    .state('transaction.customer_bill', {
        url: "/customer_bill",
        templateUrl: "assets/views/transaction/customer_bill/index.html",
        title: 'Customer Bill',
        resolve: loadSequence('customerBillCtrl', 'saleCtrl','ledgerCtrl', 'receiptCtrl', 'customerBillReportCtrl','itemCtrl'),
    }) 
    .state('transaction.consignment_invoice', {
        url: "/consignment_invoice",
        templateUrl: "assets/views/transaction/consignment_invoice/index.html",
        title: 'Consignment Invoice',
        resolve: loadSequence('consignmentInvoiceCtrl', 'saleCtrl','ledgerCtrl', 'farmerBillCtrl','consignmentInvoiceReportCtrl'),
    }) 
    .state('transaction.lorry_invoice', {
        url: "/lorry_invoice",
        templateUrl: "assets/views/transaction/lorry_invoice/index.html",
        title: 'Lorry Invoice',
        resolve: loadSequence('lorryInvoiceCtrl', 'ledgerCtrl','lorrytInvoiceReportCtrl'),
    }) 
    .state('transaction.payment', {
        url: "/payment",
        templateUrl: "assets/views/transaction/payment/index.html",
        title: 'Payment',
        resolve: loadSequence('paymentCtrl', 'ledgerCtrl', 'paymentReportCtrl'),
    }) 
    .state('transaction.receipt', {
        url: "/receipt",
        templateUrl: "assets/views/transaction/receipt/index.html",
        title: 'Receipt',
        resolve: loadSequence('receiptCtrl', 'ledgerCtrl', 'receiptReportCtrl'),
    })
    .state('transaction.journal', {
        url: "/journal",
        templateUrl: "assets/views/transaction/journal/index.html",
        title: 'Journal',
        resolve: loadSequence('journalCtrl', 'ledgerCtrl', 'journalReportCtrl'),
    }) 
    .state('transaction.update_price', {
        url: "/update_price",
        templateUrl: "assets/views/transaction/update_price/index.html",
        title: 'Update Price',
        resolve: loadSequence('updatePriceCtrl', 'ledgerCtrl'),
    })
    .state('transaction.transfer', {
        url: "/transfer",
        templateUrl: "assets/views/transaction/transfer/index.html",
        title: 'Transfer',
        resolve: loadSequence('transferCtrl', 'ledgerCtrl', 'saleCtrl', 'transferReportCtrl'),
    }) 
    .state('enquiry', {
        url: "/enquiry",
        templateUrl: "assets/views/enquiry/app.html",
        resolve: loadSequence(  'moment', 'perfect-scrollbar-plugin', 'toaster', 'ui.select', 'truncate', 'htmlToPlaintext'),
        abstract: true
    })
    .state('enquiry.sale', {
        url: "/sale",
        templateUrl: "assets/views/enquiry/sale/index.html",
        title: 'Sale',
        resolve: loadSequence('saleReportCtrl', 'saleCtrl'),
    })

    .state('enquiry.transaction_details', {
        url: '/transaction_details',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Transaction Details',
    }) 

    .state('enquiry.transaction_details.farmer_bill', {
        url: "/farmer_bill",
        templateUrl: "assets/views/enquiry/farmer_bill/index.html",
        title: 'Farmer Bill',
        resolve: loadSequence('farmerBillReportCtrl', 'farmerBillCtrl'),
    })

    .state('enquiry.transaction_details.farmer_bill_detail', {
        url: "/farmer_bill_detail",
        templateUrl: "assets/views/enquiry/farmer_bill/index_detail.html",
        title: 'Farmer Bill Detail',
        resolve: loadSequence('farmerBillReportCtrl', 'farmerBillCtrl'),
    }) 

    .state('enquiry.transaction_details.farmer_bill_expense_detail', {
        url: "/farmer_bill_expense_detail",
        templateUrl: "assets/views/enquiry/farmer_bill_expenses/index.html",
        title: 'Farmer Bill Expense  Detail',
        resolve: loadSequence('farmerBillExpenseReportCtrl', 'farmerBillCtrl'),
    }) 

    .state('enquiry.transaction_details.customer_bill', {
        url: "/customer_bill",
        templateUrl: "assets/views/enquiry/customer_bill/index.html",
        title: 'Customer Bill',
        resolve: loadSequence('customerBillReportCtrl', 'customerBillCtrl'),
    })

    .state('enquiry.transaction_details.customer_bill_detail', {
        url: "/customer_bill_detail",
        templateUrl: "assets/views/enquiry/customer_bill/index_detail.html",
        title: 'Customer Bill Detail',
        resolve: loadSequence('customerBillReportCtrl', 'customerBillCtrl'),
    }) 

    .state('enquiry.transaction_details.customer_bill_expense_detail', {
        url: "/customer_bill_expense_detail",
        templateUrl: "assets/views/enquiry/customer_bill_expenses/index.html",
        title: 'Customer Bill Expense  Detail',
        resolve: loadSequence('customerBillExpenseReportCtrl', 'customerBillCtrl'),
    }) 

    .state('enquiry.transaction_details.consignment_invoice', {
        url: "/consignment_invoice",
        templateUrl: "assets/views/enquiry/consignment_invoice/index.html",
        title: 'Consignment Invoice',
        resolve: loadSequence('consignmentInvoiceReportCtrl', 'consignmentInvoiceCtrl'),
    })

    .state('enquiry.transaction_details.consignment_invoice_detail', {
        url: "/consignment_invoice_detail",
        templateUrl: "assets/views/enquiry/consignment_invoice/index_detail.html",
        title: 'Consignment Invoice Detail',
        resolve: loadSequence('consignmentInvoiceReportCtrl', 'consignmentInvoiceCtrl'),
    }) 

    .state('enquiry.transaction_details.consignment_invoice_expense_detail', {
        url: "/consignment_invoice_expense_detail",
        templateUrl: "assets/views/enquiry/consignment_invoice_bill_expenses/index.html",
        title: 'Consignment Invoice Expense Detail',
        resolve: loadSequence('consignmentInvoiceExpenseReportCtrl', 'consignmentInvoiceCtrl'),
    }) 

    .state('enquiry.transaction_details.lorry_invoice', {
        url: "/lorry_invoice",
        templateUrl: "assets/views/enquiry/lorry_invoice/index.html",
        title: 'Lorry Invoice',
        resolve: loadSequence('lorrytInvoiceReportCtrl', 'lorryInvoiceCtrl'),
        params:{
            report_type: 1,
        },
    })

    .state('enquiry.transaction_details.customer_lorry_invoice_detail', {
        url: "/customer_lorry_invoice_detail",
        templateUrl: "assets/views/enquiry/lorry_invoice/index_detail.html",
        title: 'Customer Lorry Invoice Detail',
        resolve: loadSequence('lorrytInvoiceReportCtrl', 'lorryInvoiceCtrl'),
        params:{
            report_type: 2,
        },
    }) 

    .state('enquiry.transaction_details.supplier_lorry_invoice_detail', {
        url: "/supplier_lorry_invoice_detail",
        templateUrl: "assets/views/enquiry/lorry_invoice/index_detail.html",
        title: 'Supplier Lorry Invoice  Detail',
        resolve: loadSequence('lorrytInvoiceReportCtrl', 'lorryInvoiceCtrl'),
        params:{
            report_type: 3,
        },
    }) 

    .state('enquiry.bulk_prints', {
        url: '/bulk_prints',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Bulk Prints',
    }) 

    .state('enquiry.bulk_prints.farmer_bulk_print', {
        url: "/farmer_bulk_print",
        templateUrl: "assets/views/transaction/farmer_bill/index.html",
        title: 'Farmer Bulk Print',
        resolve: loadSequence('farmerBillCtrl', 'saleCtrl', 'ledgerCtrl', 'farmerBillReportCtrl'),
        params:{
            farmer_bulk_print: 1,
        },
    }) 
    .state('enquiry.bulk_prints.customer_bulk_print', {
        url: "/customer_bill",
        templateUrl: "assets/views/transaction/customer_bill/index.html",
        title: 'Customer Bill',
        resolve: loadSequence('customerBillCtrl', 'ledgerCtrl', 'customerBillReportCtrl'),
        params:{
            farmer_bulk_print: 1,
        },
    }) 

    .state('enquiry.account_details', {
        url: '/account_details',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Account Details',
    }) 

    .state('enquiry.account_details.payment', {
        url: "/payment",
        templateUrl: "assets/views/enquiry/payment/index.html",
        title: 'Payment',
        resolve: loadSequence('paymentReportCtrl', 'paymentCtrl', 'ledgerCtrl'),
    }) 
    .state('enquiry.account_details.receipt', {
        url: "/receipt",
        templateUrl: "assets/views/enquiry/receipt/index.html",
        title: 'Receipt',
        resolve: loadSequence('receiptReportCtrl', 'receiptCtrl'),
    }) 
    .state('enquiry.account_details.journal', {
        url: "/journal",
        templateUrl: "assets/views/enquiry/journal/index.html",
        title: 'Journal',
        resolve: loadSequence('journalReportCtrl', 'journalCtrl'),
    })

    .state('enquiry.account_details.trial_balance', {
        url: "/trial_balance",
        templateUrl: "assets/views/enquiry/trial_balance/index.html",
        title: 'Trial Balanace',
        resolve: loadSequence('trialBalanceReportCtrl','ledgerCtrl','farmerBillCtrl','customerBillCtrl','paymentCtrl','receiptCtrl','journalCtrl','transferCtrl'),
        params:{
            date :0,
        },
    })  
    .state('enquiry.account_details.trial_balance_detail', {
        url: "/trial_balance_detail",
        templateUrl: "assets/views/enquiry/trial_balance/index_detail.html",
        title: 'Trial Balanace Details',
        resolve: loadSequence('trialBalanceReportCtrl'),
    }) 


    .state('enquiry.stock_details', {
        url: '/stock_details',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Stock Details',
    }) 

    .state('enquiry.account_details.daily_statement', {
        url: "/daily_statement",
        templateUrl: "assets/views/enquiry/daily_statement/index.html",
        title: 'Daily Statement',
        resolve: loadSequence('dailyStatementReportCtrl','ledgerCtrl'),
    }) 
    .state('enquiry.account_details.consolidated_customer', {
        url: "/consolidated_customer",
        templateUrl: "assets/views/enquiry/consolidated_customer/index.html",
        title: 'Consolidated Customer',
        resolve: loadSequence('consolidatedCustomerReportCtrl','ledgerCtrl', 'customerBillCtrl', 'transferCtrl'),
    })
    .state('enquiry.account_details.farmer_balance_list', {
        url: "/farmer_balance_list",
        templateUrl: "assets/views/enquiry/farmer_balance_list/index.html",
        title: 'Farmer Balanace List',
        resolve: loadSequence('farmerBalanceListReportCtrl','ledgerCtrl'),
    })
    .state('enquiry.account_details.customer_balance_list', {
        url: "/customer_balance_list",
        templateUrl: "assets/views/enquiry/customer_balance_list/index.html",
        title: 'Customer Balanace List',
        resolve: loadSequence('customerBalanceListReportCtrl','ledgerCtrl'),
    }) 
    .state('enquiry.account_details.customer_collection_list', {
        url: "/customer_collection_list",
        templateUrl: "assets/views/enquiry/customer_collection_list/index.html",
        title: 'Customer Collection List',
        resolve: loadSequence('customerCollectionListReportCtrl','ledgerCtrl'),
    }) 

    .state('enquiry.account_details.customer_weekly_statement', {
        url: "/customer_weekly_statement",
        templateUrl: "assets/views/enquiry/customer_weekly_statement/index.html",
        title: 'Customer Weekly Statement',
        resolve: loadSequence('customerWeeklyStatementReportCtrl'),
        params:{
            agent: 0,
        },
    })  
 
    .state('enquiry.account_details.agent_weekly_statement', {
        url: "/agent_weekly_statement",
        templateUrl: "assets/views/enquiry/customer_weekly_statement/index.html",
        title: 'Agent Weekly Statement',
        resolve: loadSequence('customerWeeklyStatementReportCtrl'),
        params:{
            agent: 1,
        },
    }) 

    .state('enquiry.stock_details.stock_report', {
        url: "/stock_report",
        templateUrl: "assets/views/enquiry/stock_report/index.html",
        title: 'Stock',
        resolve: loadSequence('stockReportCtrl'),
    })  

    .state('enquiry.stock_details.lot_stock_report', {
        url: "/lot_stock_report",
        templateUrl: "assets/views/enquiry/lot_stock_report/index.html",
        title: 'Lot Stock',
        resolve: loadSequence('lotStockReportCtrl'),
    }) 

    .state('enquiry.stock_details.vilasam_enquiry', {
        url: "/vilasam_enquiry",
        templateUrl: "assets/views/enquiry/vilasam_enquiry/index.html",
        title: 'Vilasam Enquiry',
        resolve: loadSequence('vilasamEnquiryReportCtrl'),
    })  

    .state('enquiry.stock_details.vilasam_sales_rate_wise_enquiry', {
        url: "/vilasam_sales_rate_wise_enquiry",
        templateUrl: "assets/views/enquiry/vilasam_sales_rate_wise_enquiry/index.html",
        title: 'Vilasam Sales Rate Wise Enquiry',
        resolve: loadSequence('vilasamSalesRateWiseEnquiryReportCtrl'),
    })  


    .state('enquiry.stock_details.consolidated_consignment_enquiry', {
        url: "/consolidated_consignment_enquiry",
        templateUrl: "assets/views/enquiry/consolidated_consignment_enquiry/index.html",
        title: 'Consolidated Consignment Enquiry',
        resolve: loadSequence('consolidatedConsignmentEnquiryReportCtrl'),
    })  



    .state('enquiry.weighment_issue', {
        url: "/weighment_issue",
        templateUrl: "assets/views/enquiry/weighment_issue/index.html",
        title: 'Weighment Issue',
        resolve: loadSequence('weighmentIssueReportCtrl', 'saleCtrl'),
    })

    .state('enquiry.transfer', {
        url: "/transfer",
        templateUrl: "assets/views/enquiry/transfer/index.html",
        title: 'Transfer',
        resolve: loadSequence('transferReportCtrl', 'transferCtrl'),
    })

    .state('enquiry.transfer_detail', {
        url: "/transfer_detail",
        templateUrl: "assets/views/enquiry/transfer/index_detail.html",
        title: 'Transfer Detail',
        resolve: loadSequence('transferReportCtrl', 'transferCtrl'),
    })

    .state('enquiry.farmer_bill_freight', {
        url: "/farmer_bill_freight",
        templateUrl: "assets/views/enquiry/farmer_bill_freight/index.html",
        title: 'Farmer Bill Freight',
        resolve: loadSequence('farmerBillFreightReportCtrl'),
    })  

    .state('app.ui', {
        url: '/ui',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'UI Elements',
        ncyBreadcrumb: {
            label: 'UI Elements'
        }
    }).state('app.ui.elements', {
        url: '/elements',
        templateUrl: "assets/views/ui_elements.html",
        title: 'Elements',
        icon: 'ti-layout-media-left-alt',
        ncyBreadcrumb: {
            label: 'Elements'
        }
    }).state('app.ui.buttons', {
        url: '/buttons',
        templateUrl: "assets/views/ui_buttons.html",
        title: 'Buttons',
        resolve: loadSequence('spin', 'ladda', 'angular-ladda', 'laddaCtrl'),
        ncyBreadcrumb: {
            label: 'Buttons'
        }
    }).state('app.ui.links', {
        url: '/links',
        templateUrl: "assets/views/ui_links.html",
        title: 'Link Effects',
        ncyBreadcrumb: {
            label: 'Link Effects'
        }
    }).state('app.ui.icons', {
        url: '/icons',
        templateUrl: "assets/views/ui_icons.html",
        title: 'Font Awesome Icons',
        ncyBreadcrumb: {
            label: 'Font Awesome Icons'
        },
        resolve: loadSequence('iconsCtrl')
    }).state('app.ui.lineicons', {
        url: '/line-icons',
        templateUrl: "assets/views/ui_line_icons.html",
        title: 'Linear Icons',
        ncyBreadcrumb: {
            label: 'Linear Icons'
        },
        resolve: loadSequence('iconsCtrl')
    }).state('app.ui.modals', {
        url: '/modals',
        templateUrl: "assets/views/ui_modals.html",
        title: 'Modals',
        ncyBreadcrumb: {
            label: 'Modals'
        },
        resolve: loadSequence('asideCtrl')
    }).state('app.ui.toggle', {
        url: '/toggle',
        templateUrl: "assets/views/ui_toggle.html",
        title: 'Toggle',
        ncyBreadcrumb: {
            label: 'Toggle'
        }
    }).state('app.ui.tabs_accordions', {
        url: '/accordions',
        templateUrl: "assets/views/ui_tabs_accordions.html",
        title: "Tabs & Accordions",
        ncyBreadcrumb: {
            label: 'Tabs & Accordions'
        },
        resolve: loadSequence('vAccordionCtrl')
    }).state('app.ui.panels', {
        url: '/panels',
        templateUrl: "assets/views/ui_panels.html",
        title: 'Panels',
        ncyBreadcrumb: {
            label: 'Panels'
        }
    }).state('app.ui.notifications', {
        url: '/notifications',
        templateUrl: "assets/views/ui_notifications.html",
        title: 'Notifications',
        ncyBreadcrumb: {
            label: 'Notifications'
        },
        resolve: loadSequence('toasterCtrl', 'sweetAlertCtrl', 'NotificationIconsCtrl')
    }).state('app.ui.treeview', {
        url: '/treeview',
        templateUrl: "assets/views/ui_tree.html",
        title: 'TreeView',
        ncyBreadcrumb: {
            label: 'Treeview'
        },
        resolve: loadSequence('angularBootstrapNavTree', 'treeCtrl')
    }).state('app.ui.media', {
        url: '/media',
        templateUrl: "assets/views/ui_media.html",
        title: 'Media',
        ncyBreadcrumb: {
            label: 'Media'
        }
    }).state('app.ui.nestable', {
        url: '/nestable2',
        templateUrl: "assets/views/ui_nestable.html",
        title: 'Nestable List',
        ncyBreadcrumb: {
            label: 'Nestable List'
        },
        resolve: loadSequence('jquery-nestable-plugin', 'ng-nestable', 'nestableCtrl')
    }).state('app.ui.typography', {
        url: '/typography',
        templateUrl: "assets/views/ui_typography.html",
        title: 'Typography',
        ncyBreadcrumb: {
            label: 'Typography'
        }
    }).state('app.table', {
        url: '/table',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Tables',
        ncyBreadcrumb: {
            label: 'Tables'
        }
    }).state('app.table.basic', {
        url: '/basic',
        templateUrl: "assets/views/table_basic.html",
        title: 'Basic Tables',
        ncyBreadcrumb: {
            label: 'Basic'
        }
    }).state('app.table.responsive', {
        url: '/responsive',
        templateUrl: "assets/views/table_responsive.html",
        title: 'Responsive Tables',
        ncyBreadcrumb: {
            label: 'Responsive'
        }
    }).state('app.table.dynamic', {
        url: '/dynamic',
        templateUrl: "assets/views/table_dynamic.html",
        title: 'Dynamic Tables',
        ncyBreadcrumb: {
            label: 'Dynamic'
        },
        resolve: loadSequence('dynamicTableCtrl')
    }).state('app.table.data', {
        url: '/data',
        templateUrl: "assets/views/table_data.html",
        title: 'ngTable',
        ncyBreadcrumb: {
            label: 'ngTable'
        },
        resolve: loadSequence('ngTable', 'ngTableCtrl')
    }).state('app.table.export', {
        url: '/export',
        templateUrl: "assets/views/table_export.html",
        title: 'Table'
    }).state('app.form', {
        url: '/form',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Forms',
        ncyBreadcrumb: {
            label: 'Forms'
        }
    }).state('app.form.elements', {
        url: '/elements',
        templateUrl: "assets/views/form_elements.html",
        title: 'Forms Elements',
        ncyBreadcrumb: {
            label: 'Elements'
        },
        resolve: loadSequence('ui.select', 'monospaced.elastic', 'ui.mask', 'touchspin-plugin', 'selectCtrl', 'spectrum-plugin', 'angularSpectrumColorpicker')
    }).state('app.form.xeditable', {
        url: '/xeditable',
        templateUrl: "assets/views/form_xeditable.html",
        title: 'Angular X-Editable',
        ncyBreadcrumb: {
            label: 'X-Editable'
        },
        resolve: loadSequence('xeditable', 'checklist-model', 'xeditableCtrl')
    }).state('app.form.texteditor', {
        url: '/editor',
        templateUrl: "assets/views/form_text_editor.html",
        title: 'Text Editor',
        ncyBreadcrumb: {
            label: 'Text Editor'
        },
        resolve: loadSequence('ckeditor-plugin', 'ckeditor', 'ckeditorCtrl')
    }).state('app.form.wizard', {
        url: '/wizard',
        templateUrl: "assets/views/form_wizard.html",
        title: 'Form Wizard',
        ncyBreadcrumb: {
            label: 'Wizard'
        },
        resolve: loadSequence('wizardCtrl')
    }).state('app.form.validation', {
        url: '/validation',
        templateUrl: "assets/views/form_validation.html",
        title: 'Form Validation',
        ncyBreadcrumb: {
            label: 'Validation'
        },
        resolve: loadSequence('validationCtrl')
    }).state('app.form.cropping', {
        url: '/image-cropping',
        templateUrl: "assets/views/form_image_cropping.html",
        title: 'Image Cropping',
        ncyBreadcrumb: {
            label: 'Image Cropping'
        },
        resolve: loadSequence('ngImgCrop', 'cropCtrl')
    }).state('app.form.upload', {
        url: '/file-upload',
        templateUrl: "assets/views/form_file_upload.html",
        title: 'Multiple File Upload',
        ncyBreadcrumb: {
            label: 'File Upload'
        },
        resolve: loadSequence('angularFileUpload', 'uploadCtrl')
    }).state('app.pages', {
        url: '/pages',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Pages',
        ncyBreadcrumb: {
            label: 'Pages'
        }
    }).state('app.pages.user', {
        url: '/user',
        templateUrl: "assets/views/pages_user_profile.html",
        title: 'User Profile',
        ncyBreadcrumb: {
            label: 'User Profile'
        },
        resolve: loadSequence('flow', 'userCtrl')
    }).state('app.pages.invoice', {
        url: '/invoice',
        templateUrl: "assets/views/pages_invoice.html",
        title: 'Invoice',
        ncyBreadcrumb: {
            label: 'Invoice'
        }
    }).state('app.pages.timeline', {
        url: '/timeline',
        templateUrl: "assets/views/pages_timeline.html",
        title: 'Timeline',
        ncyBreadcrumb: {
            label: 'Timeline'
        },
        resolve: loadSequence('ngMap')
    }).state('app.pages.calendar', {
        url: '/calendar',
        templateUrl: "assets/views/pages_calendar.html",
        title: 'Calendar',
        ncyBreadcrumb: {
            label: 'Calendar'
        },
        resolve: loadSequence('moment', 'mwl.calendar', 'calendarCtrl')
    }).state('app.pages.messages', {
        url: '/messages',
        templateUrl: "assets/views/pages_messages.html",
        resolve: loadSequence('truncate', 'htmlToPlaintext', 'inboxCtrl')
    }).state('app.pages.messages.inbox', {
        url: '/inbox/:inboxID',
        templateUrl: "assets/views/pages_inbox.html",
        controller: 'ViewMessageCrtl'
    }).state('app.pages.blank', {
        url: '/blank',
        templateUrl: "assets/views/pages_blank_page.html",
        ncyBreadcrumb: {
            label: 'Starter Page'
        }
    }).state('app.utilities', {
        url: '/utilities',
        template: '<div ui-view class="fade-in-up"></div>',
        title: 'Utilities',
        ncyBreadcrumb: {
            label: 'Utilities'
        }
    }).state('app.utilities.search', {
        url: '/search',
        templateUrl: "assets/views/utility_search_result.html",
        title: 'Search Results',
        ncyBreadcrumb: {
            label: 'Search Results'
        }
    }).state('app.utilities.pricing', {
        url: '/pricing',
        templateUrl: "assets/views/utility_pricing_table.html",
        title: 'Pricing Table',
        ncyBreadcrumb: {
            label: 'Pricing Table'
        }
    }).state('app.maps', {
        url: "/maps",
        templateUrl: "assets/views/maps.html",
        resolve: loadSequence('ngMap', 'mapsCtrl'),
        title: "Maps",
        ncyBreadcrumb: {
            label: 'Maps'
        }
    }).state('app.charts', {
        url: "/charts",
        templateUrl: "assets/views/charts.html",
        resolve: loadSequence('chartjs', 'tc.chartjs', 'chartsCtrl'),
        title: "Charts",
        ncyBreadcrumb: {
            label: 'Charts'
        }
    }).state('app.documentation', {
        url: "/documentation",
        templateUrl: "assets/views/documentation.html",
        title: "Documentation",
        ncyBreadcrumb: {
            label: 'Documentation'
        }
    }).state('error', {
        url: '/error',
        template: '<div ui-view class="fade-in-up"></div>'
    }).state('error.404', {
        url: '/404',
        templateUrl: "assets/views/utility_404.html",
    }).state('error.500', {
        url: '/500',
        templateUrl: "assets/views/utility_500.html",
    })

	// Login routes

	.state('login1', {
	    url: '/login',
	    template: '<div ui-view class="fade-in-right-big smooth"></div>',
	    abstract: true
	}).state('login1.signin', {
	    url: '/signin',
	    templateUrl: "assets/views/login_login.html"
	}).state('login1.forgot', {
	    url: '/forgot',
	    templateUrl: "assets/views/login_forgot.html"
	}).state('login1.registration', {
	    url: '/registration',
	    templateUrl: "assets/views/login_registration.html"
	}).state('login1.lockscreen', {
	    url: '/lock',
	    templateUrl: "assets/views/login_lock_screen.html"
	});

    // Generates a resolve object previously configured in constant.JS_REQUIRES (config.constant.js)
    function loadSequence() {
        var _args = arguments;
        return {
            deps: ['$ocLazyLoad', '$q',
			function ($ocLL, $q) {
			    var promise = $q.when(1);
			    for (var i = 0, len = _args.length; i < len; i++) {
			        promise = promiseThen(_args[i]);
			    }
			    return promise;

			    function promiseThen(_arg) {
			        if (typeof _arg == 'function')
			            return promise.then(_arg);
			        else
			            return promise.then(function () {
			                var nowLoad = requiredData(_arg);
			                if (!nowLoad)
			                    return $.error('Route resolve: Bad resource name [' + _arg + ']');
			                return $ocLL.load(nowLoad);
			            });
			    }

			    function requiredData(name) {
			        if (jsRequires.modules)
			            for (var m in jsRequires.modules)
			                if (jsRequires.modules[m].name && jsRequires.modules[m].name === name)
			                    return jsRequires.modules[m];
			        return jsRequires.scripts && jsRequires.scripts[name];
			    }
			}]
        };
    }
}]);