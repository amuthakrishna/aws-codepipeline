'use strict';
app.controller('dailyStatementReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "ledger_daily_statement";

  vm.postData = {};

  vm.item_group = $rootScope.item;

  vm.heading1 = "Purchase";
  vm.heading2 = "Sales";


  //This function is help to show the total no of records per page
  //vm.NumberOfRows = windowService.rowLimitTo();
  //vm.tableHeight = (vm.NumberOfRows*40)+11;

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

  vm.initialPageLoad = function()
  {
    var post_data = vm.formPostData();
    post_data.report = true;
    //vm.doFilter(); 
    //crudService.GetData(vm.route+'_data', post_data, initialPageLoadCallBack, listErrorCallBack);    
  }

  vm.doFilter = function()
    {   


      var params = {"url":"enquiry/daily_statement/filter_page.html", "controller":"dailyStatementFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                  }};

      modalService.windowNormal("lg", params, vm.filterSuccessCallback, vm.filterErrorCallback);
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

    // vm.heading1 = "";
    // vm.heading2 = "";
    vm.filterSuccessCallback = function(response)
    {
      vm.filterParameters = response;
      //vm.filterParameters.search_value = 3;

      if(vm.filterParameters.search_value == 1){
        vm.heading1 = "Purchase";
        vm.heading2 = "All";
      }else if(vm.filterParameters.search_value == 2){
        vm.heading1 = "Edited Sales";
        vm.heading2 = "Act Sales";
      }
      else if(vm.filterParameters.search_value == 3){
        vm.heading1 = "Purchase";
        vm.heading2 = "Sales";
      }
  
      
      vm.getData();
    }

    vm.filterErrorCallback = function()
    {

    }


  function initialPageLoadCallBack(response, status)
  {
    //vm.doFilter(); 
  }

  vm.initialPageLoad();

  vm.getData = function() {
      var post_data = vm.formPostData();
    
      crudService.GetData(vm.route+'_data', post_data, listSuccessCallBack, listErrorCallBack);
    
  }
  //vm.getData();


  vm.show_net_loss   = 0;
  vm.show_net_profit = 0;

  function listSuccessCallBack(response, status)
  { 
    vm.list         = response.index;
    vm.income       = response.income;
    vm.expense      = response.expense;
    vm.consignment  = response.consignment;
    vm.totalRecords = response.totalRows;
    vm.total        = response.total;

    vm.excess_no = vm.total.n4 - vm.total.n1;
    vm.excess_qty = vm.total.n5 - vm.total.n2;
    vm.excess_value = vm.total.n6 - vm.total.n3; 
 
    vm.excess_qty = parseFloat(vm.excess_qty).toFixed(2);
    vm.excess_value  = parseFloat(vm.excess_value).toFixed(2);
    
    if(parseFloat(vm.consignment.total) >0)
    {
      vm.consignment_profit = parseFloat(vm.consignment.total).toFixed(2);
      vm.show_consignment_profit   = 1;
      vm.show_consignment_loss   = 0;
    }
    else
    {
       vm.consignment_loss =parseFloat(Math.abs(vm.consignment.total)).toFixed(2);
       vm.show_consignment_loss   = 1;
       vm.show_consignment_profit   = 0;
    }
  

    vm.net_calculation = parseFloat(parseFloat(vm.total.n6) + parseFloat(vm.total.income_total)) - parseFloat(parseFloat(vm.total.n3) + parseFloat(vm.total.expense_total));

     vm.net_calculation = parseFloat(vm.net_calculation);

    if(vm.net_calculation < 0){
      vm.show_net_loss   = 1;
      vm.net_loss        = vm.net_calculation.toFixed(2); 
      vm.show_net_profit  = 0; 
    }
    else{
     vm.show_net_loss   = 0;
     vm.show_net_profit  = 1; 
     vm.net_profit       = vm.net_calculation.toFixed(2); 
    }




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

    /*vm.doEdit = function(record)
    {
      
      var params = {};
   
      params = {"url":"transaction/consolidated_customer/page.html", "controller":"consolidatedCustomerAddEditCtrl", "formParams":{"from_receipt": 1, "selected_record":vm.idSelectedRow}};
      modalService.windowNormal("", params, vm.successCallbackAddModule, vm.errorCallbackAddModule);
    }*/

    vm.successCallbackAddModule = function()
    {

    }

    vm.errorCallbackAddModule = function()
    {
      
    }


    vm.doPrint = function(reportType)
    {
      var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
        
      crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);  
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
       
 
        var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
        
        crudService.GetData(vm.route+'_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
      
  }
    vm.excelSuccessCallBack = function(response)
    {
       var mywindow = window.open(response.path);
    }

    vm.excelErrorCallBack = function(response)
    {
      alert("Something went wrong");
    }  


}]);

app.controller('dailyStatementFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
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
    var date = new Date();
    
      vm.postData.date_from = new Date(date.getFullYear(), date.getMonth(), 1);
      vm.postData.date_to = new Date();
    if($rootScope.combine_vilasam_direct_sale ==1)
    {
      vm.postData.search_value =3;
    }
    else
      vm.postData.search_value =1;
  }

  vm.doSearch = function()
  {
    if(vm.formValidation()){
      if(vm.postData.date_from) 
      {
        vm.postData.date_from = helperService.findAndSetDateValue(vm.postData.date_from);
      }    else {
        vm.postData.date_from = undefined;
      }

      if(vm.postData.date_to)  
      {
        vm.postData.date_to = helperService.findAndSetDateValue(vm.postData.date_to);
      }    else {
        vm.postData.date_to = undefined;
      }

      $uibModalInstance.close(vm.postData);
    }
  }


  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    var date = new Date();
    
    if(vm.postData.date_from) 
      vm.postData.date_from  = new Date(vm.postData.date_from); 
    else  
      vm.postData.date_from  = new Date(date.getFullYear(), date.getMonth(), 1);
    if(vm.postData.date_to) 
      vm.postData.date_to    = new Date(vm.postData.date_to);  
    else
      vm.postData.date_to = new Date();
    
    if($rootScope.combine_vilasam_direct_sale ==1)
    {
        if(angular.isDefined(vm.postData.search_value))
        {
          vm.postData.search_value = vm.postData.search_value;
        }
        else
          vm.postData.search_value =3;
    }
    else
    {
      vm.postData.search_value =1;
    }
     

  }
  vm.init();  

  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      
      if(vm.postData.date_from == undefined) vm.postData.errors.date_from = 1;
      if(vm.postData.date_to == undefined) vm.postData.errors.date_to = 1;
   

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

}]);

