'use strict';
app.controller('consolidatedConsignmentEnquiryReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "farmer_bill";

  vm.postData = {};

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

 
  vm.initialPageLoad = function() {
    var post_data = {};
 
    crudService.GetData('farmer_bill_data', post_data, initialPageLoadCallBack, listErrorCallback);
  }

  function initialPageLoadCallBack(response)
  {
     
    vm.vilasam_lists = response.vilasam_lists;
    vm.doFilter();
  }


  function listErrorCallback(response)
  {
     
  } 
  
  vm.initialPageLoad();
    
    //*** Index Form Actions Method End Here
     vm.doExport =function(reportType)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        { 
          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
          
          crudService.GetData(vm.route+'_stock_report_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
        }
        
      }
    }
    vm.excelSuccessCallBack = function(response)
    {
       var mywindow = window.open(response.path);
    }

    vm.excelErrorCallBack = function(response)
    {
      alert("Something went wrong");
    }  


    vm.doFilter = function(reportType)
    {
      var params = {"url":"enquiry/consolidated_consignment_enquiry/filter_page.html", "controller":"consolidatedConsignmentEnquiryFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {},
                    "vilasam_lists":vm.vilasam_lists,
                  }};

      modalService.windowNormal("lg", params, vm.filterSuccessCallback, vm.filterErrorCallback);
    }

    vm.filterSuccessCallback = function(response)
    {
      vm.filterParameters = response;

      vm.getData();
    }

    vm.filterErrorCallback = function()
    {

    }

    //vm.doFilter();
}]);

app.controller('consolidatedConsignmentEnquiryFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http)
{
  var vm = this;
  vm.postData = {};
  
  vm.formTitle = "Search Parameters";

  vm.datepickerOptions = {
    showWeeks : false,
    startingDay : 1
  };

  vm.dateOptions = {
    formatYear : 'yy',
    startingDay : 1
  };

  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];
  
  vm.doReset = function(){
    vm.postData = {};

    vm.postData.date_from = new Date();
    vm.postData.date_to = new Date();
  }


  vm.getLedger = function(val,leder_type) {        
      if(val.length>=2){
        if(leder_type == 5)vm.noFarmers = false;
        if(leder_type == 3)vm.noCustomers = false;
        return $http.post('../api/ledger_get', {          
            ledger_name: val,
            leder_type_id:leder_type,          
        }).then(function(response){          
          if(response.data.length <= 0){
            if(leder_type == 5)vm.noFarmers = true;
            if(leder_type == 3)vm.noCustomers = true;
          }
          return response.data.map(function(item){                
            return item;
          });
        });
      }
      else{
        if(leder_type == 5)vm.noFarmers = false;
        if(leder_type == 3)vm.noCustomers = false;
      }
  };

  vm.formValidation = function(){

      vm.postData.errors = {};
      
      if(vm.postData.bill_no_from == undefined && vm.postData.bill_no_to == undefined) vm.postData.errors.bill_no = 1;
      if(vm.postData.vilasam == undefined) vm.postData.errors.vilasam = 1;
      if(vm.postData.farmer_ledger == undefined) vm.postData.errors.farmer_ledger = 1;

      var isErrorFound = Object.keys(vm.postData.errors).length;
      if (isErrorFound >2){
          var params = {"text":"Please fill the any one field(s)"};
          modalService.errorMessage(params);

          return false;
      }

      return true;
 
  }

  vm.doExport = function()
  {

    if(vm.formValidation())
    {
       var post_data =  vm.postData;
          
        crudService.GetData('consolidated_consignment_report_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
    }
        
  }

  vm.excelSuccessCallBack = function(response)
  {
     var mywindow = window.open(response.path);
  }

  vm.excelErrorCallBack = function(response)
  {
    alert("Something went wrong");
  }  

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    vm.vilasam_lists = formParams.vilasam_lists;


    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from); else vm.postData.date_from = new Date();
    if(vm.postData.date_to) vm.postData.date_to        = new Date(vm.postData.date_to); else vm.postData.date_to = new Date();
  }
  vm.init();  

 
}]);