'use strict';
app.controller('generalSettingCtrl', ['$rootScope', '$scope', '$state', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "blockUI", 
function($rootScope, $scope, $state, helperService, crudService, modalService, toaster, $window, $timeout, $filter, blockUI)
{
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;
  
  var vm = this;
  vm.route = "general_setting";

  vm.postData = {};

  vm.font_name =  [ {id: 1, name: 'times', display_name: 'Times New Roman'}, 
                    {id: 2, name: 'courier', display_name: 'Courier'},
                    {id: 3, name: 'calibri', display_name : 'Calibri'},
                    {id: 4, name: 'saxmono', display_name: 'SaxMono'},
                    {id: 5, name: 'helvetica', display_name: 'Helvetica'},
                    {id: 6, name: 'micross', display_name: 'Microsoft Sans Serif'},
                    {id: 7, name: 'arlrdbd', display_name: 'Arial Rounded MT Bold'},
                    {id: 8, name: 'coopbl', display_name: 'Cooper Black'},
                  ];

  vm.print_format =  [ {id: 1, name: 'Pre Printed'}, 
                       {id: 2, name: 'Plain Paper Print'},
                     ];



  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = 1;//formParams.id;

  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.payment_ledgers          = response.payment_ledgers; //Store Original Record
      vm.receipt_ledgers          = response.receipt_ledgers;
      vm.purchase_accounts        = response.purchase_accounts;  
      vm.sales_accounts           = response.sales_accounts;
      vm.income_accounts          = response.income_accounts;  
      vm.expense_accounts         = response.expense_accounts;
      vm.discount_accounts        = response.discount_accounts;

      if( vm.postData.id > 0 )
      {
        vm.postData.customer_bill_delete     = response.data.customer_bill_delete;
        
        vm.postData.commission_percent       = response.data.commission_percent;

        vm.postData.direct_purchase_commission      = response.data.direct_purchase_commission;

        vm.postData.consignment_purchase_commission = response.data.consignment_purchase_commission;

        vm.postData.discount_percent         = response.data.discount_percent;

        vm.postData.receipt_discount_percent = response.data.receipt_discount_percent;

        vm.postData.from_cooly_min           = response.data.from_cooly_min;

        vm.postData.to_cooly_min             = response.data.to_cooly_min;

        vm.postData.rate_cooly_min           = response.data.rate_cooly_min;

        vm.postData.from_cooly_max           = response.data.from_cooly_max;

        vm.postData.to_cooly_max             = response.data.to_cooly_max;

        vm.postData.rate_cooly_max           = response.data.rate_cooly_max;

        vm.postData.rate_cooly_no            = response.data.rate_cooly_no;

        vm.postData.from_cess_min            = response.data.from_cess_min;

        vm.postData.to_cess_min              = response.data.to_cess_min;

        vm.postData.rate_cess_min            = response.data.rate_cess_min;

        vm.postData.from_cess_max            = response.data.from_cess_max;

        vm.postData.to_cess_max              = response.data.to_cess_max;

        vm.postData.rate_cess_max            = response.data.rate_cess_max;

        vm.postData.rate_cess_no             = response.data.rate_cess_no;

        vm.postData.farmer_bill_print_header = response.data.farmer_bill_print_header;

        vm.postData.with_space               = response.data.with_space;

        vm.postData.show_cooly_farmer_freight_enquiry = response.data.show_cooly_farmer_freight_enquiry;

        vm.postData.print_regional_name      = response.data.print_regional_name;

        vm.postData.print_weight_farmer_bill = response.data.print_weight_farmer_bill;

        vm.postData.customer_collection_list = response.data.customer_collection_list;

        vm.postData.print_weight_enquiry     = response.data.print_weight_enquiry;

        vm.postData.sleek_customer_balance_list = response.data.sleek_customer_balance_list;

        vm.postData.font_name     = $filter('filter')(vm.font_name, {name: response.data.font_name}, true)[0];

        vm.postData.font_size     = response.data.font_size;

        vm.postData.print_format     = $filter('filter')(vm.print_format, {id: response.data.print_format}, true)[0];

        vm.postData.payment_ledger      = $filter('filter')(vm.payment_ledgers, {id: response.data.payment_cash_account_id}, true)[0];

        vm.postData.receipt_ledger      = $filter('filter')(vm.receipt_ledgers, {id: response.data.receipt_cash_account_id}, true)[0];

        vm.postData.print_option     = response.data.print_option;

        vm.postData.continuous_add     = response.data.continuous_add;

        vm.postData.payment_type     = response.data.payment_type;

        vm.postData.calculate_qty_from_consignment_bill     = response.data.calculate_qty_from_consignment_bill;
        vm.postData.calculate_qty_from_direct_bill          = response.data.calculate_qty_from_direct_bill;

        vm.postData.disable_weight_validation_in_sales_bill = response.data.disable_weight_validation_in_sales_bill;

        vm.postData.enable_vilasam_for_direct_bills = response.data.enable_vilasam_for_direct_bills;

        vm.postData.purchase_account    = $filter('filter')(vm.purchase_accounts, {id: response.data.purchase_account_id}, true)[0];

        vm.postData.sales_account       = $filter('filter')(vm.sales_accounts, {id: response.data.sales_account_id}, true)[0];
        
        vm.postData.frieght_account     = $filter('filter')(vm.income_accounts, {id: response.data.frieght_account_id}, true)[0];

        vm.postData.commission_account  = $filter('filter')(vm.income_accounts, {id: response.data.commission_account_id}, true)[0];

        vm.postData.Unloading_charges_account      = $filter('filter')(vm.income_accounts, {id: response.data.Unloading_charges_account_id}, true)[0];

        vm.postData.farmer_expense_account      = $filter('filter')(vm.income_accounts, {id: response.data.farmer_expense_account_id}, true)[0];

        vm.postData.add_account         = $filter('filter')(vm.income_accounts, {id: response.data.add_account_id}, true)[0];

        vm.postData.less_account        = $filter('filter')(vm.expense_accounts, {id: response.data.less_account_id}, true)[0];

        vm.postData.discount_account        = $filter('filter')(vm.discount_accounts, {id: response.data.discount_account_id}, true)[0];


        vm.postData.print_header_in_customer_bill   = response.data.print_header_in_customer_bill;
        vm.postData.print_header_in_farmer_bill     = response.data.print_header_in_farmer_bill;
        vm.postData.print_header_in_consignment_invoice     = response.data.print_header_in_consignment_invoice;

        vm.postData.consignment_invoice_print     = response.data.consignment_invoice_print;

        vm.postData.allow_edit_vilasam_in_sales_bill     = response.data.allow_edit_vilasam_in_sales_bill;
        
        vm.postData.combine_vilasam_direct_sale     = response.data.combine_vilasam_direct_sale;

      }

      // vm.doFormat();

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }

  vm.init();

    vm.isFormDirty = function()
    { 
        if (!angular.equals(vm.changedFormData, vm.postData)) 
        {
            return true;
        }
        return false;
    }

    vm.doCancel = function(){
        if(vm.isFormDirty())
        {
            var params = "";

            params = {"url":"common/confirm_cancel.html", "controller":"formValidationForCancelCtrl"};

            modalService.windowNormal("", params, vm.returnCancelYes, vm.returnCancelNo);
        }else{
            vm.returnCancelYes();
        }
    }

    vm.returnCancelYes = function(){
        $uibModalInstance.dismiss();
    }

    vm.returnCancelNo = function(){
        //Noop dont do any action here.
        //$modalInstance.close();
    }

    //Registration Form Submit
    vm.doSave = function(){
      
      if(vm.formValidation() && vm.fontValidation())
      {        
          blockUI.start();

          var post_data = vm.postData;// vm.formPostData();  //
          post_data.payment_cash_account_id = vm.postData.payment_ledger.id;
          post_data.receipt_cash_account_id = vm.postData.receipt_ledger.id;
          post_data.purchase_account_id     = vm.postData.purchase_account.id;
          post_data.sales_account_id        = vm.postData.sales_account.id;
          post_data.frieght_account_id      = vm.postData.frieght_account.id;
          post_data.commission_account_id   = vm.postData.commission_account.id;
          post_data.Unloading_charges_account_id = vm.postData.Unloading_charges_account.id;
          post_data.farmer_expense_account_id = vm.postData.farmer_expense_account.id;
          post_data.add_account_id          = vm.postData.add_account.id;
          post_data.less_account_id          = vm.postData.less_account.id;
          post_data.discount_account_id          = vm.postData.discount_account.id;
          crudService.GetData(vm.route+'_store', post_data, vm.storeSuccessCallBack, vm.storeErrorCallBack);
      }
    }

    vm.storeSuccessCallBack = function (response) {
        var actionName = "ADD";
        if(vm.postData.id >0 )
        {
            actionName = "UPDATE";
        }
        modalService.successMessage({'text':$filter('translate')('form.common.'+actionName)});
        
        //$uibModalInstance.close(response);

      // if(vm.postData.id == 0) // 0 =>  Sale created here so we leave it window after add the record. 
      // {

      //   if(vm.continuous_add == 1)
      //   {
      //     vm.isContinuousAdd = true;
          
      //     vm.doFormat();
      //   }
      //   else
      //   {
      //     $uibModalInstance.close(response);
      //   }
      // }
      // else
      // {
      //   $uibModalInstance.close(response);

      // }

       blockUI.stop();
    }

    vm.storeErrorCallBack = function (response) {
        var actionName = "NOT_ADD";
        if(vm.postData.id >0 )
        {
            actionName = "NOT_UPDATE";
        }

        vm.showErrorMessages(response);

        modalService.errorMessage({'text':$filter('translate')('form.common.'+actionName)});
        
        blockUI.stop();
    }

    vm.formValidation = function(){
     
      vm.postData.errors = {};
      
      if(!vm.postData.font_name) vm.postData.errors.font_name = 1;  

      if(!vm.postData.font_size) vm.postData.errors.font_size = 1; 

      if(!vm.postData.purchase_account) vm.postData.errors.purchase_account = 1; 
      if(!vm.postData.sales_account) vm.postData.errors.sales_account = 1;   
      if(!vm.postData.frieght_account) vm.postData.errors.frieght_account = 1;   
      if(!vm.postData.commission_account) vm.postData.errors.commission_account = 1;  
      if(!vm.postData.Unloading_charges_account) vm.postData.errors.Unloading_charges_account = 1; 
      if(!vm.postData.farmer_expense_account) vm.postData.errors.farmer_expense_account = 1;  
      if(!vm.postData.add_account) vm.postData.errors.add_account = 1;  
      if(!vm.postData.less_account) vm.postData.errors.less_account = 1;  
      if(!vm.postData.discount_account) vm.postData.errors.discount_account = 1;   
  

      var isErrorFound = Object.keys(vm.postData.errors).length;
      if (isErrorFound >0){
          var params = {"text":"Please select the required field(s)"};
          //var params = {"text":$filter('translate')('modules.common.error_message.FILL_REQUIRED_FIELDS')};

          //This is toaster error message from modal service.
          modalService.errorMessage(params);

          return false
      }

      return true;
  }

  vm.fontValidation = function()
  {
    if(vm.postData.font_size > 5 && vm.postData.font_size < 73)
    {
      return true;
    }
    else
    {
      var params = {"text":"Please enter Font Size Between 6 to 72"};
          
      modalService.errorMessage(params);

      return false;
    }
    
  }

    vm.doFormat = function () {
        
        var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.commission_percent));
        vm.postData.commission_percent =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.discount_percent));
        vm.postData.discount_percent =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.receipt_discount_percent));
        vm.postData.receipt_discount_percent =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_cooly_min));
        vm.postData.rate_cooly_min =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_cooly_max));
        vm.postData.rate_cooly_max =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_cooly_no));
        vm.postData.rate_cooly_no =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_cess_min));
        vm.postData.rate_cess_min =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_cess_max));
        vm.postData.rate_cess_max =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_cess_no));
        vm.postData.rate_cess_no =  formatValue.toFixed(2);


        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.direct_purchase_commission));
        vm.postData.direct_purchase_commission =  formatValue.toFixed(2);


        formatValue = helperService.currencyToNumber($filter('number')(vm.postData.consignment_purchase_commission));
        vm.postData.consignment_purchase_commission =  formatValue.toFixed(2);
    }

    vm.showErrorMessages = function(mess){
       angular.forEach(mess, function(filterObj , filterIndex) {
            angular.forEach(filterObj, function(value , key) {
                modalService.serverErrorMessage({'text':value});
            })
        })        
    }
    
    
}]);