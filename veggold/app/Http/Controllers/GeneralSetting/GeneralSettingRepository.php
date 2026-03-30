<?php

namespace App\Http\Controllers\GeneralSetting;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;

use App\Libraries\AppUtils;

//Models
use App\Models\GeneralSetting;

class GeneralSettingRepository
{
    /**
     * Get all of the data for index page.
     *
     * @param  empty
     * @return JSON response
     */
    public function index($request)
    {
        $fields     = array('general_settings.id', 'general_settings.customer_bill_delete', 'general_settings.commission_percent', 'general_settings.discount_percent', 'general_settings.receipt_discount_percent',
                                'general_settings.from_cooly_min', 'general_settings.to_cooly_min', 'general_settings.rate_cooly_min',
                                'general_settings.from_cooly_max', 'general_settings.to_cooly_max', 'general_settings.rate_cooly_max', 'general_settings.rate_cooly_no',
                                'general_settings.from_cess_min', 'general_settings.to_cess_min', 'general_settings.rate_cess_min',
                                'general_settings.from_cess_max', 'general_settings.to_cess_max', 'general_settings.rate_cess_max', 'general_settings.rate_cess_no', 'general_settings.farmer_bill_print_header', 'general_settings.with_space',
                                'general_settings.show_cooly_farmer_freight_enquiry', 'general_settings.print_regional_name', 'general_settings.print_weight_farmer_bill', 'general_settings.print_weight_enquiry', 'general_settings.sleek_customer_balance_list', 'general_settings.font_name', 'general_settings.font_size', 'general_settings.print_format', 'general_settings.print_option', 'general_settings.continuous_add', 'general_settings.customer_collection_list', 'general_settings.payment_type', 'general_settings.receipt_cash_account_id', 'general_settings.payment_cash_account_id', 'general_settings.calculate_qty_from_consignment_bill', 'general_settings.calculate_qty_from_direct_bill','general_settings.disable_weight_validation_in_sales_bill', 'general_settings.enable_vilasam_for_direct_bills', 'general_settings.purchase_account_id', 'general_settings.sales_account_id', 'general_settings.frieght_account_id', 'general_settings.commission_account_id', 'general_settings.Unloading_charges_account_id', 'general_settings.add_account_id', 'general_settings.less_account_id','general_settings.discount_account_id','general_settings.farmer_expense_account_id', 'general_settings.print_header_in_customer_bill', 'general_settings.print_header_in_farmer_bill', 'general_settings.print_header_in_consignment_invoice', 'general_settings.consignment_invoice_print','general_settings.direct_purchase_commission','general_settings.consignment_purchase_commission','general_settings.allow_edit_vilasam_in_sales_bill', 'general_settings.combine_vilasam_direct_sale',  DB::raw('true as setActive'));
        
        $result      = GeneralSetting::first($fields);
                
        return array('index'         => $result,
                    );       
    }

    /**
     * Create a new registration instance.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store($request){
        $rs = GeneralSetting::find(1);

        
        $customer_bill_delete         = isset($request->customer_bill_delete) ? $request->customer_bill_delete : 1;
        $rs->customer_bill_delete     = $customer_bill_delete;

        $rs->commission_percent       = $request->commission_percent;

        $rs->direct_purchase_commission      = $request->direct_purchase_commission;

        $rs->consignment_purchase_commission = $request->consignment_purchase_commission;

        $rs->discount_percent         = $request->discount_percent;

        $rs->receipt_discount_percent = $request->receipt_discount_percent;

        $rs->from_cooly_min           = $request->from_cooly_min;
        $rs->to_cooly_min             = $request->to_cooly_min;
        $rs->rate_cooly_min           = $request->rate_cooly_min;
        $rs->from_cooly_max           = $request->from_cooly_max;
        $rs->to_cooly_max             = $request->to_cooly_max;
        $rs->rate_cooly_max           = $request->rate_cooly_max;
        $rs->rate_cooly_no            = $request->rate_cooly_no;

        $rs->from_cess_min            = $request->from_cess_min;
        $rs->to_cess_min              = $request->to_cess_min;
        $rs->rate_cess_min            = $request->rate_cess_min;
        $rs->from_cess_max            = $request->from_cess_max;
        $rs->to_cess_max              = $request->to_cess_max;
        $rs->rate_cess_max            = $request->rate_cess_max;
        $rs->rate_cess_no             = $request->rate_cess_no;

        $rs->farmer_bill_print_header = $request->farmer_bill_print_header;

        $rs->with_space               = $request->with_space;

        $rs->show_cooly_farmer_freight_enquiry = $request->show_cooly_farmer_freight_enquiry;

        $rs->print_regional_name      = $request->print_regional_name;

        $rs->print_weight_farmer_bill = $request->print_weight_farmer_bill;

        $rs->customer_collection_list = $request->customer_collection_list;

        $rs->print_weight_enquiry     = $request->print_weight_enquiry;

        $rs->sleek_customer_balance_list = $request->sleek_customer_balance_list;

        $rs->font_name             = $request->font_name['name'];

        $rs->font_size             = $request->font_size;

        $rs->print_format             = $request->print_format['id'];

        $rs->print_option      = $request->print_option;

        $rs->continuous_add      = $request->continuous_add;

        $rs->payment_type = $request->payment_type;
        $rs->receipt_cash_account_id = $request->receipt_cash_account_id;
        $rs->payment_cash_account_id = $request->payment_cash_account_id;
        $rs->calculate_qty_from_consignment_bill = $request->calculate_qty_from_consignment_bill;
        $rs->calculate_qty_from_direct_bill = $request->calculate_qty_from_direct_bill;
        $rs->disable_weight_validation_in_sales_bill = $request->disable_weight_validation_in_sales_bill;
        $rs->enable_vilasam_for_direct_bills = $request->enable_vilasam_for_direct_bills;

        $rs->purchase_account_id      = $request->purchase_account_id;
        $rs->sales_account_id         = $request->sales_account_id;
        $rs->frieght_account_id       = $request->frieght_account_id;
        $rs->commission_account_id    = $request->commission_account_id;
        $rs->Unloading_charges_account_id      = $request->Unloading_charges_account_id;
        $rs->farmer_expense_account_id  = $request->farmer_expense_account_id;
        $rs->add_account_id           = $request->add_account_id;
        $rs->less_account_id          = $request->less_account_id;

        $rs->discount_account_id      = $request->discount_account_id;

        $rs->print_header_in_customer_bill        = $request->print_header_in_customer_bill;
        $rs->print_header_in_farmer_bill          = $request->print_header_in_farmer_bill;
        $rs->print_header_in_consignment_invoice  = $request->print_header_in_consignment_invoice;

        $rs->consignment_invoice_print  = $request->consignment_invoice_print;

        $rs->allow_edit_vilasam_in_sales_bill  = $request->allow_edit_vilasam_in_sales_bill;

        $rs->combine_vilasam_direct_sale  = $request->combine_vilasam_direct_sale;

        $rs->save();

        return Response::json(array('rs' =>  $rs));                   
    }
}