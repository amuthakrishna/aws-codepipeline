'use strict';
app.controller('farmerBillFreightReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "farmer_bill";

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

  vm.initialPageLoad = function()
  {
    var post_data = vm.formPostData();
    post_data.report = true;
    crudService.GetData(vm.route+'_data', post_data, initialPageLoadCallBack, listErrorCallBack);    
  }


  function initialPageLoadCallBack(response, status)
  {
    
    vm.show_button  = response.parameters.show_cooly_farmer_freight_enquiry;

    vm.ledgers = response.ledgers;

    vm.cash_credit_types = response.cash_credit_types;

    vm.bill_groups = response.bill_groups;

    //vm.doFilter();
  }

  vm.initialPageLoad();

  vm.getData = function() {
    var post_data = vm.formPostData();
    
    vm.search_header = "";

        if(vm.filterParameters.report_for)
        {
            vm.search_header +=   'Report for : ' +vm.filterParameters.report_for+ ' , ';
        }
      
        if(vm.filterParameters.farmer_no_from && vm.filterParameters.farmer_no_to)
        {
            vm.search_header +=  'No : ' +vm.filterParameters.farmer_no_from+  ' to '  +vm.filterParameters.farmer_no_to+ ' , ';
           
        }
        else if(vm.filterParameters.farmer_no_from)
        {
            vm.search_header +=   'No : ' +vm.filterParameters.farmer_no_from+ ' , ';
        }
        else if(vm.filterParameters.farmer_no_to)
        {         
            vm.search_header += 'No : ' +vm.filterParameters.farmer_no_to+ ' , ';
        }
    
        if(vm.filterParameters.farmer_date_from && vm.filterParameters.farmer_date_to)
        {
            vm.search_header +=  'Date : ' +moment(vm.filterParameters.farmer_date_from).format("DD/MM/YYYY")+" to "+moment(vm.filterParameters.farmer_date_to).format("DD/MM/YYYY")+ ', ';
           
        }
        else if(vm.filterParameters.farmer_date_from)
        {
            vm.search_header +=   'Date : ' +moment(vm.filterParameters.farmer_date_from).format("DD/MM/YYYY")+ ', ';
        }
        else if(vm.filterParameters.farmer_date_to)
        {
            vm.search_header += 'Date : ' +moment(vm.filterParameters.farmer_date_to).format("DD/MM/YYYY")+ ', ';
        }

        if(vm.filterParameters.farmer_ledger){

          vm.search_header +=   'Farmer : ' +vm.filterParameters.farmer_ledger.name+ ' , ';
        }
       

        if(vm.filterParameters.cash_credit_type)   
        {
          vm.search_header +=   'Type : ' +vm.filterParameters.cash_credit_type.name+ ' , ';           
        }

        if(vm.filterParameters.bill_group)   
        {
          vm.search_header +=   'Bill Group : ' +vm.filterParameters.bill_group.name+ ' , ';           
        }

        vm.search_header = vm.search_header.replace(/,\s*$/, "");

        crudService.GetData(vm.route+'_report_farmer_bill_freight', post_data, listSuccessCallBack, listErrorCallBack);
  }

  function listSuccessCallBack(response, status)
  { 
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.rsTotal = response.totalValues;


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

      //alert(record);
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
    }


   vm.doExcel =function(reportType)
    {
       if(angular.isDefined(vm.totalRecords))
      {
        if(parseFloat(vm.totalRecords) > 0)
        {
 
        var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
        
        crudService.GetData(vm.route+'_report_farmer_bill_freight_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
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


    vm.doPrint = function(reportType)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        {
          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};

          crudService.GetData(vm.route+'_report_farmer_bill_freight_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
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

    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/farmer_bill_freight/filter_page.html", "controller":"farmerBillFreightFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'farmers': vm.ledgers,
                    'cash_credit_types':vm.cash_credit_types,
                    'bill_groups':vm.bill_groups,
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

app.controller('farmerBillFreightFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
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
      
      if(vm.postData.farmer_date_from == undefined) vm.postData.errors.farmer_date_from = 1;
            
      var isErrorFound = Object.keys(vm.postData.errors).length;
      if (isErrorFound >0){
          var params = {"text":"Date field is empty"};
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

      if(vm.postData.farmer_date_from) 
      {
        vm.postData.farmer_date_from = helperService.findAndSetDateValue(vm.postData.farmer_date_from);//moment(vm.postData.farmer_date_from).format("YYYY-MM-DD");
      }    else {
        vm.postData.farmer_date_from = undefined;
      }

      if(vm.postData.farmer_date_to)  
      {
        vm.postData.farmer_date_to = helperService.findAndSetDateValue(vm.postData.farmer_date_to);//moment(vm.postData.farmer_date_to).format("YYYY-MM-DD");
      }    else {
        vm.postData.farmer_date_to = undefined;
      }

      $uibModalInstance.close(vm.postData);
    }
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    
    vm.farmers = formParams.farmers;

    vm.cash_credit_types = formParams.cash_credit_types;

    vm.bill_groups = formParams.bill_groups;

    var date = new Date();
    var firstDay = new Date(date.getFullYear(), date.getMonth(), 1);
    var currentDay = new Date();

    if(vm.postData.farmer_date_from) vm.postData.farmer_date_from        = new Date(vm.postData.farmer_date_from); else vm.postData.farmer_date_from = firstDay;
    if(vm.postData.farmer_date_to) vm.postData.farmer_date_to        = new Date(vm.postData.farmer_date_to); else vm.postData.farmer_date_to = currentDay;
  }
  vm.init();  

}]);

