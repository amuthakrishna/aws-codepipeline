'use strict';
app.controller('consolidatedCustomerReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "customer_bill";

  vm.postData = {};

  vm.item_group = $rootScope.item;

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;

      vm.fillEmptyRecords();
  }

  vm.fillEmptyRecords = function()
  {
      if(vm.NumberOfRows > vm.rsList.length){
          var diff = vm.NumberOfRows - vm.rsList.length;
          for(var i=0;i<diff;i++) {
            vm.rsList.push({'id':-1,'setActive':false});
          }            
      }
  }

  vm.initDefaultValues();

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,
          'filterParameters': vm.filterParameters
      }
      return post_data;    
  }

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.initialPageLoad = function() {
    var post_data = vm.formPostData();
    post_data.report = true;

    crudService.GetData('customer_bill'+'_data', post_data, initialPageLoadCallBack, listErrorCallBack);
  }

  function initialPageLoadCallBack(response, status)
  {
    vm.customers = response.customers;

    //vm.doFilter();
  }
  
  vm.initialPageLoad();

  vm.getData = function() {
      var post_data = vm.formPostData();
    
      crudService.GetData(vm.route+'_consolidated_customer', post_data, listSuccessCallBack, listErrorCallBack);
    
  }
  //vm.getData();

  function listSuccessCallBack(response, status)
  { 
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.total_sum_values     = response.total_sum_values;
    

    //Set Row First  Record as a default selected
    if(vm.rsList.length>0)
    {
      vm.setSelectedRow(vm.rsList[0]);
    }else{
        vm.idSelectedRow = undefined;
    }

    if(vm.NumberOfRows > vm.rsList.length){
        var diff = vm.NumberOfRows - vm.rsList.length;
        for(var i=0;i<diff;i++) {
          vm.rsList.push({'id':-1,'setActive':false});
        }            
    }
    blockUI.stop();
  }

  function listErrorCallBack()
  {
    blockUI.stop();
    alert("list error call back");
  }

  vm.pageChanged = function()
  {
      vm.init();
  }

    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record)
    {
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
    }

    vm.resolveParams = function (fromAction)
    {
      if(vm.selectedRecord.transaction_name == "CUSTOMER BILL")
      {
         var params = {};
   
         params = {"url":"transaction/customer_bill/page.html", "controller":"customerBillAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.selectedRecord.transaction_id, "view_mode" : vm.view_mode}};
      }
      else
      {
         var params = {};
   
         params = {"url":"transaction/transfer/page.html", "controller":"transferAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.selectedRecord.transaction_id, "view_mode" : vm.view_mode}};
      }
           
        modalService.windowLarge(params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.checkActionCanDo = function(){
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

    vm.doEdit = function(fromAction){
        vm.view_mode = (fromAction === 1) ? true : false;
        if(vm.checkActionCanDo())
        {
            vm.resolveParams(1);
        }
    }

    vm.returnSaveCompleted = function()
    {
        vm.init();
    }

    vm.returnSaveError = function()
    {
      
    }


    vm.doPrint = function(reportType)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        {

          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};

          crudService.GetData(vm.route+'_report_consolidated_customer_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
        }
      }
    }

    vm.printSuccessCallBack = function(response)
    {
       /*var mywindow = window.open(response.path);

        setTimeout(function() {
        mywindow.focus();                                         
        mywindow.print();
    }, 1000);*/
    var params = "";
        params = {"url":"common/page_show_pdf.html", 
                  "controller":"pdfCtrl",
                  "formParams":{"pdf_path":response.path,
                                "heading":'Print Preview',
                               }
                };
        
        modalService.windowLargeForForms("lg", params, vm.returnFormWindowClose, vm.returnFormWindowClose);
    }

    vm.printErrorCallBack = function(response)
    {
      alert("Something went wrong");
    }

    vm.returnFormWindowClose = function(response)
    {
      //close window
    }

    vm.doExcel =function(reportType)
    {
       if(angular.isDefined(vm.totalRecords))
      {
        if(parseFloat(vm.totalRecords) > 0)
        {
 
        var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
        
        crudService.GetData(vm.route+'_report_consolidated_customer_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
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
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/consolidated_customer/filter_page.html", "controller":"consolidatedCustomerFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'customers': vm.customers,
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

}]);

app.controller('consolidatedCustomerFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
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
  }

  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      
      if(vm.postData.consolidated_date_from == undefined) vm.postData.errors.consolidated_date_from = 1;
      if(vm.postData.consolidated_date_to == undefined) vm.postData.errors.consolidated_date_to = 1;

      if(!vm.postData.customer_ledger) vm.postData.errors.customer_ledger = 1;   
      
      var isErrorFound = Object.keys(vm.postData.errors).length;
      if (isErrorFound >0){
          var params = {"text":"Please Search the required field(s)"};
          //var params = {"text":$filter('translate')('modules.common.error_message.FILL_REQUIRED_FIELDS')};

          //This is toaster error message from modal service.
          modalService.errorMessage(params);

          return false
      }

      return true;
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

  vm.doSearch = function()
  {
    if(vm.formValidation())
      {
          if(vm.postData.consolidated_date_from) 
          {
            vm.postData.consolidated_date_from = helperService.findAndSetDateValue(vm.postData.consolidated_date_from);
          }    else {
            vm.postData.consolidated_date_from = undefined;
          }

          if(vm.postData.consolidated_date_to)  
          {
            vm.postData.consolidated_date_to = helperService.findAndSetDateValue(vm.postData.consolidated_date_to);
          }    else {
            vm.postData.consolidated_date_to = undefined;
          }

          $uibModalInstance.close(vm.postData);
      }
  }


  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    
    vm.customers = formParams.customers;

    var date = new Date();
    var firstDay = new Date(date.getFullYear(), date.getMonth(), 1);
    var currentDay = new Date();
    
    if(vm.postData.consolidated_date_from) vm.postData.consolidated_date_from        = new Date(vm.postData.consolidated_date_from); else vm.postData.consolidated_date_from = firstDay;
    if(vm.postData.consolidated_date_to) vm.postData.consolidated_date_to        = new Date(vm.postData.consolidated_date_to); else vm.postData.consolidated_date_to = currentDay;
  }

  vm.init();  

}]);

