<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', 'DefaultList\DefaultListController@doInitialPage');

Route::post('/user_signin', 'User\UserController@doSignIn');
Route::post('/api/user_account_manager', 'User\UserController@accountManager');
//Route::post('/api/sale_list1', 'Sale\SaleController@index');
//Route::post('/api/ledger_list1', 'Ledger\LedgerController@index');
Route::group(['middleware' =>  'app_custom_auth'], function() {

		
	/*** SETTINGS => ITEM ***/ 
	Route::post('/api/item_list', 'Item\ItemController@index');
	Route::post('/api/item_data', 'Item\ItemController@loadPreFormData');
	Route::post('/api/item_store', 'Item\ItemController@store');
	Route::post('/api/item_delete', 'Item\ItemController@destroy');
	Route::post('/api/item_print', 'Item\ItemController@doPrint');
	Route::post('/api/item_archive', 'Item\ItemController@archive');

	Route::post('/api/item_stock_report', 'Item\ItemController@doReportItemStock');
    Route::post('/api/item_stock_report_print', 'Item\ItemController@doReportItemStockPrint');
    Route::post('/api/item_stock_report_excel', 'Item\ItemController@doReportItemStockExcel');
	/**********/

	/*** SETTINGS => GROUP ***/ 
	Route::post('/api/group_list', 'Group\GroupController@index');
	Route::post('/api/group_data', 'Group\GroupController@loadPreFormData');
	Route::post('/api/group_store', 'Group\GroupController@store');
	Route::post('/api/group_delete', 'Group\GroupController@destroy');
	Route::post('/api/group_archive', 'Group\GroupController@archive');
	/**********/

	/*** SETTINGS => BILL GROUP ***/ 
	Route::post('/api/bill_group_list', 'BillGroup\BillGroupController@index');
	Route::post('/api/bill_group_data', 'BillGroup\BillGroupController@loadPreFormData');
	Route::post('/api/bill_group_store', 'BillGroup\BillGroupController@store');
	Route::post('/api/bill_group_delete', 'BillGroup\BillGroupController@destroy');
	Route::post('/api/bill_group_archive', 'BillGroup\BillGroupController@archive');
	/**********/

	/*** SETTINGS => LEDGER***/ 
	Route::post('/api/ledger_list', 'Ledger\LedgerController@index');
	Route::post('/api/ledger_data', 'Ledger\LedgerController@loadPreFormData');
	Route::post('/api/ledger_store', 'Ledger\LedgerController@store');
	Route::post('/api/ledger_delete', 'Ledger\LedgerController@destroy');
	Route::post('/api/ledger_print', 'Ledger\LedgerController@doPrint');
	Route::post('/api/ledger_archive', 'Ledger\LedgerController@archive');
	Route::post('/api/ledger_get', 'Ledger\LedgerController@getLedger');

	Route::post('/api/change_user_dropdown_item', 'Ledger\LedgerController@doDropDownByFarmer'); 

	Route::post('/api/ledger_trial_balance', 'Ledger\LedgerController@doTrialBalance');
	Route::post('/api/ledger_trial_balance_detail', 'Ledger\LedgerController@doTrialBalanceDetail');

	Route::post('/api/ledger_customer_balance_list', 'Ledger\LedgerController@doCustomerBalanceList');

	Route::post('/api/ledger_report_customer_balance_list_print', 'Ledger\LedgerController@doCustomerBalanceListPrint');

	Route::post('/api/ledger_report_customer_balance_list_excel', 'Ledger\LedgerController@doCustomerBalanceListExcel');

	Route::post('/api/ledger_farmer_balance_list','Ledger\LedgerController@doFarmerBalanceList');

	Route::post('/api/ledger_report_farmer_balance_list_print', 'Ledger\LedgerController@doFarmerBalanceListPrint');

	Route::post('/api/ledger_report_farmer_balance_list_excel', 'Ledger\LedgerController@doFarmerBalanceListExcel');

	Route::post('/api/ledger_customer_collection_list', 'Ledger\LedgerController@doCustomerCollectionList');

	Route::post('/api/ledger_report_customer_collection_list_print', 'Ledger\LedgerController@doCustomerCollectionListPrint');

	Route::post('/api/ledger_report_customer_collection_list_excel', 'Ledger\LedgerController@doCustomerCollectionListExcel');

	Route::post('/api/ledger_report_print', 'Ledger\LedgerController@doReportPrint');
	Route::post('/api/ledger_report_excel', 'Ledger\LedgerController@doReportExcel');
	Route::post('/api/ledger_report_detail_print', 'Ledger\LedgerController@doReportDetailPrint');
    Route::post('/api/ledger_report_detail_excel', 'Ledger\LedgerController@doReportDetailExcel');
	Route::post('/api/ledger_daily_statement_data', 'Ledger\LedgerController@doDailyReport');

	Route::post('/api/ledger_daily_statement_print', 'Ledger\LedgerController@doDailyStatementPrint');
	Route::post('/api/ledger_daily_statement_excel', 'Ledger\LedgerController@doDailyStatementExcel');
	Route::post('/api/ledger_update_price_list', 'Ledger\LedgerController@updatePriceList');

	Route::post('/api/ledger_update_rate', 'Ledger\LedgerController@doUpdateRate');

	Route::post('/api/ledger_list_by_closing_balance', 'Ledger\LedgerController@doListByClosingBalance');
    
    Route::post('/api/customer_weekly_statement_report', 'Ledger\LedgerController@doCustomerWeeklyStatement');
    Route::post('/api/customer_weekly_statement_report_print', 'Ledger\LedgerController@doCustomerWeeklyStatementPrint');
    Route::post('/api/customer_weekly_statement_report_excel', 'Ledger\LedgerController@doCustomerWeeklyStatementExcel');

    Route::post('/api/customer_balance_list_report', 'Ledger\LedgerController@doShowCustomerBalanceList');
    Route::post('/api/customer_balance_list_report_print', 'Ledger\LedgerController@doShowCustomerBalanceListPrint');
    Route::post('/api/customer_balance_list_report_excel', 'Ledger\LedgerController@doShowCustomerBalanceListExcel');

	/*** SETTINGS => COMPANY***/ 
	Route::post('/api/company_data', 'Company\CompanyController@loadPreFormData');
	Route::post('/api/company_store', 'Company\CompanyController@store');
	/**********/

	
    /**********/

    /*** SETTINGS => GENERAL SETTING ***/
	Route::post('/api/general_setting_data', 'GeneralSetting\GeneralSettingController@index');
	Route::post('/api/general_setting_store', 'GeneralSetting\GeneralSettingController@store');
	/**********/

	 /*** TRANSACTIONS => FARMER FREIGHT ***/ 
	Route::post('/api/farmer_freight_list', 'FarmerFreight\FarmerFreightController@index');
	Route::post('/api/farmer_freight_data', 'FarmerFreight\FarmerFreightController@loadPreFormData');
	Route::post('/api/farmer_freight_store', 'FarmerFreight\FarmerFreightController@store');
	Route::post('/api/farmer_freight_delete', 'FarmerFreight\FarmerFreightController@destroy');
    /**********/


    /*** TRANSACTIONS => SALES ***/ 
	Route::post('/api/sale_list', 'Sale\SaleController@index');
	Route::post('/api/sale_data', 'Sale\SaleController@loadPreFormData');
	Route::post('/api/sale_store', 'Sale\SaleController@store');
	Route::post('/api/sale_delete', 'Sale\SaleController@destroy');

	Route::post('/api/farmer_list_by_item', 'Sale\SaleController@doListByFarmer');

	Route::post('/api/sale_report_summary', 'Sale\SaleController@doReportSummary');
	Route::post('/api/sale_report_detail', 'Sale\SaleController@doReportDetail');

	Route::post('/api/sale_report_summary_print', 'Sale\SaleController@doReportSummaryPrint');
	Route::post('/api/sale_report_summary_excel', 'Sale\SaleController@doReportSummaryExcel');
	Route::post('/api/sale_report_print_farmer_wise', 'Sale\SaleController@doReportPrintFarmerWise');

	Route::post('/api/sale_report_weighment_issue', 'Sale\SaleController@doReportWeighmentIssue');

	Route::post('/api/sale_report_weighment_issue_print', 'Sale\SaleController@doReportWeighmentIssuePrint');
	Route::post('/api/sale_report_weighment_issue_excel', 'Sale\SaleController@doReportWeighmentIssueExcel');

	// Route::post('/api/sale_farmer', 'Sale\SaleController@doFindFarmer');
	// Route::post('/api/sale_customer', 'Sale\SaleController@doFindCustomer');
	/**********/

	/*** TRANSACTIONS => FARMER BILL ***/ 
	Route::post('/api/farmer_bill_list', 'FarmerBill\FarmerBillController@index');
	Route::post('/api/farmer_bill_data', 'FarmerBill\FarmerBillController@loadPreFormData');
	Route::post('/api/farmer_bill_store', 'FarmerBill\FarmerBillController@store');
	Route::post('/api/farmer_bill_delete', 'FarmerBill\FarmerBillController@destroy');

	Route::post('/api/customer_list_by_item', 'FarmerBill\FarmerBillController@doListByCustomer');

	Route::post('/api/change_farmer_dropdown_item', 'FarmerBill\FarmerBillController@doDropDownByCustomer');

	Route::post('/api/farmer_bill_report_summary', 'FarmerBill\FarmerBillController@doReportSummary');
	Route::post('/api/farmer_bill_report_detail', 'FarmerBill\FarmerBillController@doReportDetail');

	Route::post('/api/farmer_bill_report_summary_print', 'FarmerBill\FarmerBillController@doReportSummaryPrint');
	Route::post('/api/farmer_bill_report_summary_excel', 'FarmerBill\FarmerBillController@doReportSummaryExcel');

	Route::post('/api/farmer_bill_report_detail_print', 'FarmerBill\FarmerBillController@doReportDetailPrint');

    Route::post('/api/farmer_bill_report_detail_excel', 'FarmerBill\FarmerBillController@doReportDetailExcel');

	Route::post('/api/farmer_bill_report_farmer_bill_freight', 'FarmerBill\FarmerBillController@doReportFarmerBillFreight');
	
	Route::post('/api/farmer_bill_report_farmer_bill_freight_print', 'FarmerBill\FarmerBillController@doReportFarmerBillFreightPrint');

	Route::post('/api/farmer_bill_report_farmer_bill_freight_excel', 'FarmerBill\FarmerBillController@doReportFarmerBillFreightExcel');
   
    Route::post('/api/farmer_bill_get_purchase_detail_list', 'FarmerBill\FarmerBillController@doGetConsignmentInvoiceDetails');
    
    Route::post('/api/farmer_bill_get_expense_detail_list', 'FarmerBill\FarmerBillController@doGetConsignmentInvoiceExpenseDetails');

    Route::post('/api/farmer_bill_report_expense_detail', 'FarmerBill\FarmerBillController@doReportExpenseDetail');
    Route::post('/api/farmer_bill_report_expense_detail_print', 'FarmerBill\FarmerBillController@doReportExpenseDetailPrint');
    Route::post('/api/farmer_bill_report_expense_detail_excel', 'FarmerBill\FarmerBillController@doReportExpenseDetailExcel');


	Route::post('/api/farmer_bill_print', 'FarmerBill\FarmerBillController@doPrint');
	Route::post('/api/get_vilasam', 'FarmerBill\FarmerBillController@doGetVilasam');
	Route::post('/api/vilasam_duplicate_check', 'FarmerBill\FarmerBillController@doDuplicateCheckVilasam');

	Route::post('/api/lot_stock_report', 'FarmerBill\FarmerBillController@doReportLotStock');
    Route::post('/api/lot_stock_report_print', 'FarmerBill\FarmerBillController@doReportLotStockPrint');
    Route::post('/api/lot_stock_report_excel', 'FarmerBill\FarmerBillController@doReportLotStockExcel');

    Route::post('/api/vilasam_enquiry_report', 'FarmerBill\FarmerBillController@doReportVilasamEnquiry');
    Route::post('/api/vilasam_enquiry_report_print', 'FarmerBill\FarmerBillController@doReportVilasamEnquiryPrint');
    Route::post('/api/vilasam_enquiry_report_excel', 'FarmerBill\FarmerBillController@doReportVilasamEnquiryExcel');

    Route::post('/api/consolidated_consignment_report_excel', 'FarmerBill\FarmerBillController@doConsolidatedConsignmentReport');
	 
	/**********/

	/*** TRANSACTIONS => CUSTOMERS ***/ 
	Route::post('/api/customer_bill_list', 'CustomerBill\CustomerBillController@index');
	Route::post('/api/customer_bill_data', 'CustomerBill\CustomerBillController@loadPreFormData');
	Route::post('/api/customer_bill_store', 'CustomerBill\CustomerBillController@store');
	Route::post('/api/customer_bill_delete', 'CustomerBill\CustomerBillController@destroy');

	Route::post('/api/item_list_by_customer_bill', 'CustomerBill\CustomerBillController@doListByCustomerFromItem');

	Route::post('/api/customer_bill_report_summary', 'CustomerBill\CustomerBillController@doReportSummary');
	Route::post('/api/customer_bill_report_detail', 'CustomerBill\CustomerBillController@doReportDetail');

	Route::post('/api/customer_bill_consolidated_customer', 'CustomerBill\CustomerBillController@doConsolidatedCustomer');

	Route::post('/api/customer_bill_report_consolidated_customer_print', 'CustomerBill\CustomerBillController@doReportConsolidatedCustomerPrint');

	Route::post('/api/customer_bill_report_consolidated_customer_excel', 'CustomerBill\CustomerBillController@doReportConsolidatedCustomerExcel');
 
	Route::post('/api/customer_bill_report_summary_print', 'CustomerBill\CustomerBillController@doReportSummaryPrint');
	Route::post('/api/customer_bill_report_summary_excel', 'CustomerBill\CustomerBillController@doReportSummaryExcel');
	Route::post('/api/customer_bill_report_detail_print', 'CustomerBill\CustomerBillController@doReportDetailPrint');

	Route::post('/api/customer_bill_report_detail_excel', 'CustomerBill\CustomerBillController@doReportDetailExcel');

	Route::post('/api/customer_bill_print', 'CustomerBill\CustomerBillController@doPrint');

	Route::post('/api/farmer_bill_get_sales_detail_list', 'CustomerBill\CustomerBillController@doGetVilasamSalesList');
	 

	Route::post('/api/change_customer_dropdown_item', 'CustomerBill\CustomerBillController@doDropDownByCustomerList');

	Route::post('/api/customer_bill_report_expense_detail', 'CustomerBill\CustomerBillController@doReportExpenseDetail');
    Route::post('/api/customer_bill_report_expense_detail_print', 'CustomerBill\CustomerBillController@doReportExpenseDetailPrint');
    Route::post('/api/customer_bill_report_expense_detail_excel', 'CustomerBill\CustomerBillController@doReportExpenseDetailExcel');

    Route::post('/api/vilasam_sales_rate_wise_enquiry_report', 'CustomerBill\CustomerBillController@doReportVilasamSalesRateWise');
    Route::post('/api/vilasam_sales_rate_wise_enquiry_report_print', 'CustomerBill\CustomerBillController@doReportVilasamSalesRateWisePrint');
    Route::post('/api/vilasam_sales_rate_wise_enquiry_report_excel', 'CustomerBill\CustomerBillController@doReportVilasamSalesRateWiseExcel');

    Route::post('/api/customer_cover_note_detail_list', 'CustomerBill\CustomerBillController@LoadCustomerCoverNoteDetails');
    
	/**********/


    /*** TRANSACTIONS => CONSIGNMENT INVOICE ***/ 
	Route::post('/api/consignment_invoice_list', 'ConsignmentInvoice\ConsignmentInvoiceController@index');
	Route::post('/api/consignment_invoice_data', 'ConsignmentInvoice\ConsignmentInvoiceController@loadPreFormData');
	Route::post('/api/consignment_invoice_store', 'ConsignmentInvoice\ConsignmentInvoiceController@store');
	Route::post('/api/consignment_invoice_delete', 'ConsignmentInvoice\ConsignmentInvoiceController@destroy');
	Route::post('/api/consignment_invoice_print', 'ConsignmentInvoice\ConsignmentInvoiceController@doPrint');

	Route::post('/api/consignment_invoice_report_summary', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportSummary');
	Route::post('/api/consignment_invoice_report_detail', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportDetail');

	Route::post('/api/consignment_invoice_report_summary_print', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportSummaryPrint');
	Route::post('/api/consignment_invoice_report_summary_excel', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportSummaryExcel');

	Route::post('/api/consignment_invoice_report_detail_print', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportDetailPrint');

    Route::post('/api/consignment_invoice_report_detail_excel', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportDetailExcel');

    Route::post('/api/consignment_invoice_report_expense_detail', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportExpenseDetail');
    Route::post('/api/consignment_invoice_report_expense_detail_print', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportExpenseDetailPrint');
    Route::post('/api/consignment_invoice_report_expense_detail_excel', 'ConsignmentInvoice\ConsignmentInvoiceController@doReportExpenseDetailExcel');

	 
	/**********/

	/*** TRANSACTIONS => LORRY INVOICE ***/ 
	Route::post('/api/lorry_invoice_list', 'LorryInvoice\LorryInvoiceController@index');
	Route::post('/api/lorry_invoice_data', 'LorryInvoice\LorryInvoiceController@loadPreFormData');
	Route::post('/api/lorry_invoice_store', 'LorryInvoice\LorryInvoiceController@store');
	Route::post('/api/lorry_invoice_delete', 'LorryInvoice\LorryInvoiceController@destroy');
	Route::post('/api/lorry_invoice_print', 'LorryInvoice\LorryInvoiceController@doPrint');
	Route::post('/api/lorry_invoice_report_summary', 'LorryInvoice\LorryInvoiceController@doReportSummary');
	Route::post('/api/lorry_invoice_customer_report_detail', 'LorryInvoice\LorryInvoiceController@doReportDetail');
	Route::post('/api/lorry_invoice_supplier_report_detail', 'LorryInvoice\LorryInvoiceController@doReportDetail');
	Route::post('/api/lorry_invoice_report_summary_print', 'LorryInvoice\LorryInvoiceController@doReportSummaryPrint');
	Route::post('/api/lorry_invoice_report_summary_excel', 'LorryInvoice\LorryInvoiceController@doReportSummaryExcel');
	Route::post('/api/lorry_invoice_customer_report_detail_print', 'LorryInvoice\LorryInvoiceController@doReportDetailPrint');
    Route::post('/api/lorry_invoice_customer_report_detail_excel', 'LorryInvoice\LorryInvoiceController@doReportDetailExcel');
    Route::post('/api/lorry_invoice_supplier_report_detail_print', 'LorryInvoice\LorryInvoiceController@doReportDetailPrint');
    Route::post('/api/lorry_invoice_supplier_report_detail_excel', 'LorryInvoice\LorryInvoiceController@doReportDetailExcel');
	/**********/


	/*** TRANSACTIONS => PAYMENTS ***/ 
	Route::post('/api/payment_list', 'Payment\PaymentController@index');
	Route::post('/api/payment_data', 'Payment\PaymentController@loadPreFormData');
	Route::post('/api/payment_store', 'Payment\PaymentController@store');
	Route::post('/api/payment_delete', 'Payment\PaymentController@destroy');

	Route::post('/api/payment_report_summary', 'Payment\PaymentController@doReportSummary');
	
	Route::post('/api/payment_report_summary_print', 'Payment\PaymentController@doReportSummaryPrint');

	Route::post('/api/payment_report_summary_excel', 'Payment\PaymentController@doReportSummaryExcel');

	Route::post('/api/payment_print', 'Payment\PaymentController@doPrint');
	
	/**********/

	/*** TRANSACTIONS => RECEIPTS ***/ 
	Route::post('/api/receipt_list', 'Receipt\ReceiptController@index');
	Route::post('/api/receipt_data', 'Receipt\ReceiptController@loadPreFormData');
	Route::post('/api/receipt_store', 'Receipt\ReceiptController@store');
	Route::post('/api/receipt_delete', 'Receipt\ReceiptController@destroy');

	Route::post('/api/receipt_report_summary', 'Receipt\ReceiptController@doReportSummary');
	
	Route::post('/api/receipt_report_summary_print', 'Receipt\ReceiptController@doReportSummaryPrint');

	Route::post('/api/receipt_report_summary_excel', 'Receipt\ReceiptController@doReportSummaryExcel');

	Route::post('/api/receipt_print', 'Receipt\ReceiptController@doPrint');
	/**********/

	/*** TRANSACTIONS => JOURNALS ***/ 
	Route::post('/api/journal_list', 'Journal\JournalController@index');
	Route::post('/api/journal_data', 'Journal\JournalController@loadPreFormData');
	Route::post('/api/journal_store', 'Journal\JournalController@store');
	Route::post('/api/journal_delete', 'Journal\JournalController@destroy');

	Route::post('/api/journal_report_summary', 'Journal\JournalController@doReportSummary');
	
	Route::post('/api/journal_report_summary_print', 'Journal\JournalController@doReportSummaryPrint');

	Route::post('/api/journal_report_summary_excel', 'Journal\JournalController@doReportSummaryExcel');

	Route::post('/api/journal_print', 'Journal\JournalController@doPrint');
	/**********/

	/*** TRANSACTIONS => TRANSFERS ***/ 
	Route::post('/api/transfer_list', 'Transfer\TransferController@index');
	Route::post('/api/transfer_data', 'Transfer\TransferController@loadPreFormData');
	Route::post('/api/transfer_store', 'Transfer\TransferController@store');
	Route::post('/api/transfer_delete', 'Transfer\TransferController@destroy');

	Route::post('/api/transfer_report_summary', 'Transfer\TransferController@doReportSummary');
	Route::post('/api/transfer_report_detail', 'Transfer\TransferController@doReportDetail');

	Route::post('/api/transfer_report_summary_print', 'Transfer\TransferController@doReportSummaryPrint');
	Route::post('/api/transfer_report_summary_excel', 'Transfer\TransferController@doReportSummaryExcel');
	Route::post('/api/transfer_report_detail_print', 'Transfer\TransferController@doReportDetailPrint');
	Route::post('/api/transfer_report_detail_excel', 'Transfer\TransferController@doReportDetailExcel');

	Route::post('/api/transfer_print', 'Transfer\TransferController@doPrint');

	Route::post('/api/transfer_bulk_print', 'Transfer\TransferController@doBulkPrint');
	/**********/

	/*** SETTINGS => USER PERMISSION ***/ 
	Route::post('/api/user_permission_list', 'UserPermission\UserPermissionController@index');
	Route::post('/api/user_permission_data', 'UserPermission\UserPermissionController@loadPreFormData');
	Route::post('/api/user_permission_store', 'UserPermission\UserPermissionController@store');
	Route::post('/api/user_permission_delete', 'UserPermission\UserPermissionController@destroy');
	Route::post('/api/user_permission_archive', 'UserPermission\UserPermissionController@archive');
	/**********/

	/*** SETTINGS => USERS ***/ 
	Route::post('/api/user_list', 'User\UserController@index');
	Route::post('/api/user_data', 'User\UserController@loadPreFormData');
	Route::post('/api/user_store', 'User\UserController@store');
	Route::post('/api/user_delete', 'User\UserController@destroy');
	Route::post('/api/user_archive', 'User\UserController@archive');

	Route::post('/api/user_logout', 'User\UserController@doLogOut');
	/**********/

});