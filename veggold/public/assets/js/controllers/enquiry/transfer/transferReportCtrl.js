'use strict';
app.controller('transferReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "transfer";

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

    vm.from_customers = response.customers;

    vm.to_customers = response.customers;

    vm.items = response.items;

    //alert($state.$current.name);
    // if($state.$current.name == "enquiry.transfer"){
    //   vm.doFilter(1);
    // }
    // else{
    //   vm.doFilter(2);
    // }
  }

  vm.initialPageLoad();

  vm.getData = function() {
    var post_data = vm.formPostData();
    if(vm.report_type == 1) //Normal
    {
      vm.searchParameters();
      crudService.GetData(vm.route+'_report_summary', post_data, listSuccessCallBack, listErrorCallBack);
    } else if(vm.report_type == 2){
      vm.searchParameters();
      crudService.GetData(vm.route+'_report_detail', post_data, listSuccessCallBack, listErrorCallBack);
    }
  }
  //vm.getData();


  vm.searchParameters = function()
  {
    vm.search_header = "";
      
      if(vm.filterParameters.transfer_no_from && vm.filterParameters.transfer_no_to)
        {
            vm.search_header +=  'No : ' +vm.filterParameters.transfer_no_from+  ' to '  +vm.filterParameters.transfer_no_to+ ' , ';
           
        }
        else if(vm.filterParameters.transfer_no_from)
        {
            vm.search_header +=   'No : ' +vm.filterParameters.transfer_no_from+ ' , ';
        }
        else if(vm.filterParameters.transfer_no_to)
        {         
            vm.search_header += 'No : ' +vm.filterParameters.transfer_no_to+ ' , ';
        }
    
        if(vm.filterParameters.transfer_date_from && vm.filterParameters.transfer_date_to)
        {
            vm.search_header +=  'Date : ' +moment(vm.filterParameters.transfer_date_from).format("DD/MM/YYYY")+" to "+moment(vm.filterParameters.transfer_date_to).format("DD/MM/YYYY")+ ', ';
           
        }
        else if(vm.filterParameters.transfer_date_from)
        {
            vm.search_header +=   'Date : ' +moment(vm.filterParameters.transfer_date_from).format("DD/MM/YYYY")+ ', ';
        }
        else if(vm.filterParameters.transfer_date_to)
        {
            vm.search_header += 'Date : ' +moment(vm.filterParameters.transfer_date_to).format("DD/MM/YYYY")+ ', ';
        }

        if(vm.filterParameters.from_customer){

          vm.search_header +=   'From : ' +vm.filterParameters.from_customer.name+ ' , ';
        }
       

        if(vm.filterParameters.to_customer)   
        {
          vm.search_header +=   'To : ' +vm.filterParameters.to_customer.name+ ' , ';           
        }

        if(vm.filterParameters.item)   
        {
          vm.search_header +=   'Item : ' +vm.filterParameters.item.name+ ' , ';           
        }

        vm.search_header = vm.search_header.replace(/,\s*$/, "");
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


    vm.resolveParams = function (fromAction){

        var params = {"url":"transaction/transfer/page.html", "controller":"transferAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.selectedRecord.transfer_id, "view_mode" : vm.view_mode}};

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
          var method_for = (reportType == 1) ? "_report_summary_print" : "_report_detail_print";
          
          crudService.GetData(vm.route + method_for, post_data, vm.printSuccessCallBack, vm.printErrorCallBack);  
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
  
        var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
        
        var method_for = (reportType == 1) ? "_report_summary_excel" : "_report_detail_excel";

        crudService.GetData(vm.route+method_for, post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
       
      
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
      var params = {"url":"enquiry/transfer/filter_page.html", "controller":"transferFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'from_customers': vm.from_customers,
                    'to_customers':vm.to_customers,
                    'items':vm.items,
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

app.controller('transferFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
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
    if(vm.postData.transfer_date_from) 
    {
      vm.postData.transfer_date_from = helperService.findAndSetDateValue(vm.postData.transfer_date_from);//moment(vm.postData.farmer_date_from).format("YYYY-MM-DD");
    }    else {
      vm.postData.transfer_date_from = undefined;
    }

    if(vm.postData.transfer_date_to)  
    {
      vm.postData.transfer_date_to = helperService.findAndSetDateValue(vm.postData.transfer_date_to);//moment(vm.postData.farmer_date_to).format("YYYY-MM-DD");
    }    else {
      vm.postData.transfer_date_to = undefined;
    }

    $uibModalInstance.close(vm.postData);
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    vm.from_customers = formParams.from_customers;
    vm.to_customers = formParams.to_customers;
    vm.items = formParams.items;

    if(vm.postData.transfer_date_from) vm.postData.transfer_date_from        = new Date(vm.postData.transfer_date_from);
    if(vm.postData.transfer_date_to) vm.postData.transfer_date_to        = new Date(vm.postData.transfer_date_to);
  }
  vm.init();  

}]);

