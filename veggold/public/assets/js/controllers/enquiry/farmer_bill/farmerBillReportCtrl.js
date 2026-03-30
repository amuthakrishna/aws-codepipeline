'use strict';
app.controller('farmerBillReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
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

    vm.ledgers = response.ledgers;

    vm.customers = response.customers;

    vm.cash_credit_types = response.cash_credit_types;

    vm.items = response.items;

    vm.bill_groups = response.bill_groups;

    vm.vilasam_lists = response.vilasam_lists;

    //alert($state.$current.name);
    // if($state.$current.name == "enquiry.farmer_bill"){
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
       

        if(vm.filterParameters.customer_ledger)   
        {
          vm.search_header +=   'Customer : ' +vm.filterParameters.customer_ledger.name+ ' , ';           
        }

        if(vm.filterParameters.cash_credit_type)   
        {
          vm.search_header +=   'Type : ' +vm.filterParameters.cash_credit_type.name+ ' , ';           
        }

        if(vm.filterParameters.item)   
        {
          vm.search_header +=   'Item : ' +vm.filterParameters.item.name+ ' , ';           
        }

        if(vm.filterParameters.bill_group)   
        {
          vm.search_header +=   'Bill Group : ' +vm.filterParameters.bill_group.name+ ' , ';           
        }

        vm.search_header = vm.search_header.replace(/,\s*$/, "");
  }

  function listSuccessCallBack(response, status)
  { 
    if(vm.filterParameters.mismatch_date!=undefined && vm.filterParameters.mismatch_date>0)   
    {
      vm.mismatch_date = 1
    }
    else
    {
      vm.mismatch_date = 0;
    }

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

        var params = {"url":"transaction/farmer_bill/page.html", "controller":"farmerBillAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.selectedRecord.farmer_bill_id, "view_mode" : vm.view_mode}};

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
        
        if(vm.selectedRecord.consignment_invoice == 1  && vm.view_mode == true){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
        }
        

        if(vm.selectedRecord.max_id != vm.selectedRecord.id && vm.view_mode == true){
              var params = {"text":"If you want edit this Farmer Bill Please delete previous ledger Farmer Bill"};
              modalService.errorMessage(params);
              return false;
        }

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

    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/farmer_bill/filter_page.html", "controller":"farmerBillFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'farmers': vm.ledgers,
                    'customers':vm.customers,
                    'cash_credit_types':vm.cash_credit_types,
                    'items':vm.items,
                    "vilasam_lists":vm.vilasam_lists,
                    'bill_groups':vm.bill_groups,
                    'filter_enquiry':1,
                    'mismatch_date':1,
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

}]);

app.controller('farmerBillFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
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
    vm.postData.print =3;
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

    if(angular.isDefined(vm.postData.consignment))
    {
       vm.postData.consignment = vm.postData.consignment;
    }
    else
       vm.postData.consignment = 0;

    if(angular.isDefined(vm.postData.direct))
    {
       vm.postData.direct = vm.postData.direct;
    }
    else
       vm.postData.direct = 0;

    $uibModalInstance.close(vm.postData);
  }
/*
  vm.status_list =  [ 
                      {id: 1, name: 'Open'}, 
                      {id: 2, name: 'Closed'}  
                    ];*/

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    
    vm.postData = formParams.filterParameters;

    if(vm.postData.print == undefined)
    {
      if(formParams.filter_enquiry==1)
      {
        vm.postData.print = 3;
      }
      else
      {
        vm.postData.print = 1;
      }
    }

    if(formParams.mismatch_date==1)
      vm.mismatch_date=1;
    else
      vm.mismatch_date=0;


    vm.farmers = formParams.farmers;
    vm.customers = formParams.customers;
    vm.cash_credit_types = formParams.cash_credit_types;
    vm.items = formParams.items;
    vm.bill_groups = formParams.bill_groups;
    vm.vilasam_lists = formParams.vilasam_lists;

    if(vm.postData.farmer_date_from) vm.postData.farmer_date_from        = new Date(vm.postData.farmer_date_from);
    if(vm.postData.farmer_date_to) vm.postData.farmer_date_to        = new Date(vm.postData.farmer_date_to);
  }
  vm.init();  

}]);

