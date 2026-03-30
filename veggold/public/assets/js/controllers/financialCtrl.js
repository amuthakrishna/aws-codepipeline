'use strict';
app.controller('financialCtrl', ["$rootScope", "$scope", "$state", "$localStorage", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService","$stateParams", "$translate", "dataService", function ($rootScope, $scope, $state, $localStorage, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, $stateParams, $translate, dataService) {
  /*if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;*/
  
  var vm = this;
  vm.route='user';
  var formParams = dataService.getFormParams();
  vm.rsList = formParams.account_manager;
  
  vm.setSelectedRow = function(record)
  {
    vm.idSelectedRow = record.id;
    vm.selectedRecord = record;
  }
  
  vm.init = function(){
    if(vm.rsList.length>0)
    {
      vm.setSelectedRow(vm.rsList[0]);
    }
  }
  
  vm.init();
  //console.log(vm.rsList);
  
  
  vm.doSave = function()
  {
    $localStorage.account_active = vm.selectedRecord.account_active;
    $localStorage.financial_yr = vm.selectedRecord.financial_year;
    $rootScope.account_active = $localStorage.account_active;
    $rootScope.financial_yr = $localStorage.financial_yr;

    var post_data = {                 
                'account_manager':vm.selectedRecord,
               
            }

    crudService.GetData(vm.route+'_account_manager', post_data, loginSuccessCallBack, loginErrorCallBack);
    
  }
   function loginSuccessCallBack(response, status)
    {
      $localStorage.print_option = response.general_setting.print_option;
      $localStorage.continuous_add = response.general_setting.continuous_add;
      $localStorage.customer_bill_include_bag_weight = response.general_setting.customer_bill_include_bag_weight;

      $localStorage.hide_discount = response.general_setting.hide_discount;
      $localStorage.payment_type = response.general_setting.payment_type;
      $localStorage.skip_commission = response.general_setting.skip_commission;

      $localStorage.skip_cess = response.general_setting.skip_cess;
      $localStorage.skip_cooly = response.general_setting.skip_cooly;
      $localStorage.skip_payment_type = response.general_setting.skip_payment_type;
      $localStorage.skip_description = response.general_setting.skip_description;
      $localStorage.skip_place = response.general_setting.skip_place;
      $localStorage.calculate_qty_from_consignment_bill = response.general_setting.calculate_qty_from_consignment_bill;
      $localStorage.calculate_qty_from_direct_bill = response.general_setting.calculate_qty_from_direct_bill;
      $localStorage.disable_weight_validation_in_sales_bill = response.general_setting.disable_weight_validation_in_sales_bill;
      $localStorage.enable_vilasam_for_direct_bills = response.general_setting.enable_vilasam_for_direct_bills;
      $localStorage.commission_account_id = response.general_setting.commission_account_id;
      $localStorage.direct_purchase_commission = response.general_setting.direct_purchase_commission;
      $localStorage.consignment_purchase_commission = response.general_setting.consignment_purchase_commission;
      $localStorage.allow_edit_vilasam_in_sales_bill = response.general_setting.allow_edit_vilasam_in_sales_bill;
      $localStorage.combine_vilasam_direct_sale = response.general_setting.combine_vilasam_direct_sale;



      $rootScope.print_option = $localStorage.print_option;
      $rootScope.continuous_add = $localStorage.continuous_add;
      $rootScope.customer_bill_include_bag_weight = $localStorage.customer_bill_include_bag_weight;

      $rootScope.hide_discount = $localStorage.hide_discount;
      $rootScope.payment_type = $localStorage.payment_type;
      $rootScope.skip_commission = $localStorage.skip_commission;

      $rootScope.skip_cess = $localStorage.skip_cess;
      $rootScope.skip_cooly = $localStorage.skip_cooly;
      $rootScope.skip_payment_type = $localStorage.skip_payment_type;
      $rootScope.skip_description = $localStorage.skip_description;
      $rootScope.skip_place = $localStorage.skip_place;
      $rootScope.calculate_qty_from_consignment_bill = $localStorage.calculate_qty_from_consignment_bill;
      $rootScope.calculate_qty_from_direct_bill = $localStorage.calculate_qty_from_direct_bill;
      $rootScope.disable_weight_validation_in_sales_bill = $localStorage.disable_weight_validation_in_sales_bill;
      $rootScope.enable_vilasam_for_direct_bills = $localStorage.enable_vilasam_for_direct_bills;
      $rootScope.commission_account_id = $localStorage.commission_account_id;
      $rootScope.direct_purchase_commission = $localStorage.direct_purchase_commission;
      $rootScope.consignment_purchase_commission = $localStorage.consignment_purchase_commission;
      $rootScope.allow_edit_vilasam_in_sales_bill = $localStorage.allow_edit_vilasam_in_sales_bill;
      $rootScope.combine_vilasam_direct_sale = $localStorage.combine_vilasam_direct_sale;

      var page_name = helperService.initialPageLoad();
      $state.go(page_name);    
    }

    function loginErrorCallBack(response, status)
    {
    }
  
}]);

