'use strict';
app.controller('customerWeeklyStatementReportCtrl', ["$rootScope", "$scope", "$stateParams", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $stateParams, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  $rootScope.agent = $stateParams.agent;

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

    crudService.GetData(vm.route+'_data', post_data, initialPageLoadCallBack, listErrorCallBack);
  }

  function initialPageLoadCallBack(response, status)
  {
    vm.customers = response.customers;

    //vm.doFilter();
  }
  
  vm.initialPageLoad();

  vm.getData = function() {
      var post_data = vm.formPostData();
          post_data.agent = $rootScope.agent;
    
      crudService.GetData('customer_weekly_statement_report', post_data, listSuccessCallBack, listErrorCallBack);
    
  }
  //vm.getData();

  function listSuccessCallBack(response, status)
  { 
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.rsTotal      = response.total_sum_values;
    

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

 
    vm.doShowCustomerBalance = function(id,date,type = null){

         if(type == 'bill_total')
         {
           var show_billtotal =1;
           var show_cashpaid  =0;
         }
         else if(type == 'cash_paid')
         {
           var show_billtotal =0;
           var show_cashpaid  =1;
         }
         else
         {
           var show_billtotal =0;
           var show_cashpaid  =0;
         }

         var params = {};
   
         params = {"url":"enquiry/customer_weekly_statement/customer_balance.html", "controller":"customerBalanceDetailCtrl", "formParams":{"id": id, "date" : date,'show_billtotal': show_billtotal, 'show_cashpaid':show_cashpaid}};

        modalService.windowNormal('lg',params, vm.returnSaveCompleted, vm.returnSaveError);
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
          post_data.agent = $rootScope.agent;

          crudService.GetData('customer_weekly_statement_report_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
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
            post_data.agent = $rootScope.agent;

        crudService.GetData('customer_weekly_statement_report_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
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
      var params = {"url":"enquiry/customer_weekly_statement/filter_page.html", "controller":"customerWeeklyStatementFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'customers': vm.customers,
                  }};

      modalService.windowNormal("lg", params, vm.filterSuccessCallback, vm.filterErrorCallback);
    }

    vm.filterSuccessCallback = function(response)
    {
      vm.filterParameters = response;
      
      vm.date1 = vm.filterParameters.date1;
      vm.date2 = vm.filterParameters.date2;
      vm.date3 = vm.filterParameters.date3;
      vm.date4 = vm.filterParameters.date4;
      vm.date5 = vm.filterParameters.date5;
      vm.date6 = vm.filterParameters.date6;
      vm.date7 = vm.filterParameters.date7;

      vm.getData();
    }

    vm.filterErrorCallback = function()
    {

    }

    vm.doFilter();

}]);

app.controller('customerWeeklyStatementFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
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
      
      if(vm.postData.date_from == undefined) vm.postData.errors.date_from = 1;  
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
      if(leder_type == 10)vm.noAgents = false;
      if(leder_type == 3)vm.noCustomers = false;
      return $http.post('../api/ledger_get', {          
          ledger_name: val,
          leder_type_id:leder_type,          
      }).then(function(response){          
        if(response.data.length <= 0){
          if(leder_type == 10)vm.noAgents = true;
          if(leder_type == 3)vm.noCustomers = true;
        }
        return response.data.map(function(item){                
          return item;
        });
      });
    }
    else{
      if(leder_type == 10)vm.noAgents = false;
      if(leder_type == 3)vm.noCustomers = false;
    }
  };

  vm.doSearch = function()
  {
    if(vm.formValidation())
      {
          if(vm.postData.date_from) 
          {
            vm.postData.date_from = helperService.findAndSetDateValue(vm.postData.date_from);
          }    else {
            vm.postData.date_from = undefined;
          }

             var myDate = new Date(vm.postData.date_from);
  
          vm.postData.date1 = join(myDate, a, '/');
          vm.postData.date2 = join(myDate.setDate(myDate.getDate() + 1), a, '/');
          vm.postData.date3 = join(myDate.setDate(myDate.getDate() + 1), a, '/');
          vm.postData.date4 = join(myDate.setDate(myDate.getDate() + 1), a, '/');
          vm.postData.date5 = join(myDate.setDate(myDate.getDate() + 1), a, '/');
          vm.postData.date6 = join(myDate.setDate(myDate.getDate() + 1), a, '/');
          vm.postData.date7 = join(myDate.setDate(myDate.getDate() + 1), a, '/');

          vm.postData.date_to = helperService.findAndSetDateValue(vm.postData.date7);
 
          $uibModalInstance.close(vm.postData);
      }
  }


  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  function join(t, a, s) {
     function format(m) {
        let f = new Intl.DateTimeFormat('en', m);
        return f.format(t);
     }
     return a.map(format).join(s);

  }

  let a = [{day: 'numeric'}, {month: 'short'}, {year: 'numeric'}];
  let s = join(new Date, a, '-')

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    
    vm.customers = formParams.customers;

    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from); 
  }

  vm.init();  

}]);

app.controller('customerBalanceDetailCtrl', ["$rootScope", "$scope", "$state", "$uibModalInstance", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "formParams","dataService", function ($rootScope, $scope, $state, $uibModalInstance, $window, $filter, $timeout, crudService, helperService, windowService, modalService, formParams, dataService) {

  var vm = this;
  vm.route = "tag";

  vm.postData = {};
 
  //This function is help to show the total no of records per page
  vm.NumberOfRows = 10;
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  vm.id = formParams.id;
  vm.date = helperService.findAndSetDateValue(new Date(formParams.date));
  vm.show_billtotal = formParams.show_billtotal;
  vm.show_cashpaid  = formParams.show_cashpaid;

  if($rootScope.agent ==0)
     vm.formTitle ="Customer Balance";
  else
     vm.formTitle ="Agent Balance";


  var fromDetail = dataService.getFormParams();
  vm.fromBackButton = false;


      console.log(formParams);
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
          'from':'customer_weekly_statement',
          'id':vm.id,
          'date':vm.date,
          'show_billtotal':vm.show_billtotal,
          'show_cashpaid':vm.show_cashpaid,
          'agent':$rootScope.agent,
      }

      return post_data;    
  }

 
  vm.doRefresh = function(){
        vm.filterParameters = {};
        vm.initDefaultValues();

        vm.init();
  }

  vm.init = function() {
      
      vm.getData();
  }

  vm.getData = function() {
      
      var post_data = vm.formPostData();

      crudService.GetData('customer_balance_list_report', post_data, listSuccessCallBack, listErrorCallBack);

  }
 
    vm.pageAlreadyLoad = false;
    if(angular.isDefined(fromDetail))
    {

      var formParams ={};
      dataService.setFormParams(formParams); 

      if(angular.isDefined(fromDetail.filterParameters))
      {
        vm.pageAlreadyLoad = true;
        vm.CurrentPageNumber = fromDetail.CurrentPageNumber;
        vm.filterParameters = fromDetail.filterParameters;

        vm.getData();
      }


    }

  function listSuccessCallBack(response)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.rsTotal = response.total_sum_values;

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

  }

  function listErrorCallBack()
  {
    alert("list error call back");
  }

  vm.pageChanged = function()
  {
    if(!vm.pageAlreadyLoad)
    {
      vm.init();
    }else {
      vm.CurrentPageNumber = fromDetail.CurrentPageNumber;
    }
    vm.pageAlreadyLoad = false;
  }

  //*** Form Table Related Code Start Here
  vm.setSelectedRow = function(record)
  {
      vm.idSelectedRow = record.id;
      vm.selectedRecord = record;

  }


    
  vm.doCancel = function(){
     $uibModalInstance.dismiss();
 }

  vm.init();



  vm.doPrint = function(reportType)
  {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        {

          var post_data = vm.formPostData();
              post_data.exclude_pagination = true;

          crudService.GetData('customer_balance_list_report_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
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

            var post_data = vm.formPostData();
                post_data.exclude_pagination = true;
 
 
        crudService.GetData('customer_balance_list_report_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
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


 
}]);
 

