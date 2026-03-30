'use strict';
app.controller('trialBalanceReportCtrl', ["$rootScope", "$scope", "$state", "$stateParams", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $stateParams, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "ledger";

  vm.postData = {};

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  var fromDetail = dataService.getFormParams();
  vm.fromBackButton = false;

  
   vm.rsSearchByField = [
    {id:1, field:'ledgers.name', type:'str', name:"Name"}
    ]; 

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;

      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];


      if($stateParams.date ==0)
      {

        $rootScope.date_from = undefined;
        $rootScope.date_to = undefined;
      }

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

  //intial date values

  var filter_parms = angular.isDefined(fromDetail.filterParameters);
  if(filter_parms == false)
  {
    var currentDay = moment(new Date()).format("YYYY-MM-DD");
    vm.filterParameters = {'date_from':currentDay,'date_to':currentDay, 'suppress_zero_value':1};
  }
  else
  {
    vm.filterParameters = fromDetail.filterParameters;

  }
  

  vm.initDefaultValues();

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'show_toal' : vm.postData.show_toal,
          'dataType' : vm.searchList.type,
          'search' : vm.search,
          'is_search' : vm.searchFlag,
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,
          'filterParameters': vm.filterParameters,
          'from':'trial_balance'
      }
      return post_data;    
  }

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.getData = function() {
    var post_data = vm.formPostData();

    if($rootScope.search != undefined && vm.pageAlreadyLoad == true){
      vm.search = post_data.search;
      post_data.searchField = vm.searchList.field;
      post_data.search = vm.search;
      post_data.show_toal = vm.postData.show_toal;
      post_data.is_search = 1;
    }

    vm.search_header = "";

    if(vm.filterParameters.date_from)
    {
        vm.search_header +=   'Date : ' +moment(vm.filterParameters.date_from).format("DD/MM/YYYY")+ ', ';
    }

    if(vm.filterParameters.ledger_type){

        vm.search_header +=   'Ledger : ' +vm.filterParameters.ledger_type.name+ ' , ';
    }

    if(vm.filterParameters.account_type){

        vm.search_header +=   'Ledger Type : ' +vm.filterParameters.account_type.name+ ' , ';
    }

    vm.search_header = vm.search_header.replace(/,\s*$/, "");
    
    //vm.date_header =  "("+moment(vm.filterParameters.date_from).format("DD/MM/YYYY")+" to "+moment(vm.filterParameters.date_to).format("DD/MM/YYYY")+")";
    crudService.GetData(vm.route+'_trial_balance', post_data, listSuccessCallBack, listErrorCallBack);
  }
    
    /*if($rootScope.search == undefined || $rootScope.search=='')
    {
      vm.init();
    }

    var flag_val = angular.isDefined(fromDetail.filterParameters);

    if(flag_val == false && ($rootScope.selected_row != undefined || $rootScope.search != undefined))
    {
      vm.init();
      $rootScope.search = '';
      $rootScope.selected_row = undefined;
    }*/

    vm.pageAlreadyLoad = false;
    if(angular.isDefined(fromDetail))
    {
      var formParams ={};

      dataService.setFormParams(formParams); 

      if(angular.isDefined(fromDetail.filterParameters))
      {
        if($rootScope.search != undefined){
          vm.search = $rootScope.search;
        }
                
        vm.pageAlreadyLoad = true;
        vm.CurrentPageNumber = fromDetail.CurrentPageNumber;
        vm.filterParameters = fromDetail.filterParameters;
        vm.getData();
      }
      else{
        vm.getData();
      }
    }
    else{
         vm.getData();
    }


  function listSuccessCallBack(response, status)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.total_sum_values     = response.total_sum_values;
    
    //Set Row First  Record as a default selected
    if(vm.rsList.length>0)
    {
      if($rootScope.selected_row!=undefined)
      {
        vm.setSelectedRow($rootScope.selected_row);
      }else
      {
        vm.setSelectedRow(vm.rsList[0]);
      }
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
    if(!vm.pageAlreadyLoad)
    {
      vm.init();
    }else {
      vm.CurrentPageNumber = fromDetail.CurrentPageNumber;
    }
    vm.pageAlreadyLoad = false;
  }

  vm.searchValidation = function(){
        if(!vm.search){
            //var params = {"text":"Please enter your search criteria."};

            //This is toaster error message from modal service.
            //modalService.errorMessage(params);

            angular.element('#txtSearch').focus();
            return false
        }

        return true;
    }

    vm.doSearch = function(){

        if(vm.searchValidation())
        {
            //blockUI.start();
            vm.CurrentPageNumber = 1;
            vm.searchFlag = 1;
            $rootScope.selected_row=undefined;
            vm.getData();
        }   
    }

    vm.doRefresh = function(){
        vm.initDefaultValues();

        vm.search = "";
        $rootScope.search = "";
        $rootScope.selected_row = undefined;
        vm.init();
    }

    vm.dokeypress = function($event,id){
      
      var totalRecords_val = Math.round(vm.totalRecords/vm.NumberOfRows);      

      if ($event.keyCode == 13)
      {
        var j = 1;
        for(var i=0;i<vm.rsList.length;i++) {
          if(id == vm.rsList[i]['id'])
          { 
            j= j-2;
            vm.doDetailShow(vm.rsList[j]);
          }
          j++;
        }
      }
      else if ($event.keyCode == 40) //$event.keyCode == 40
      {
        var j = 1;
        for(var i=0;i<vm.rsList.length;i++) {
          if(id == vm.rsList[i]['id'])
          { 
            if(vm.rsList[j]['id']>0)
            {
              vm.setSelectedRow(vm.rsList[j]);
              $rootScope.selected_row=undefined;
            }
          }
          
          j++;
        }

      }  
      else if ($event.keyCode == 38) //$event.keyCode == 38
      {
        var j = 1;
        for(var i=0;i<vm.rsList.length;i++) {
          if(id == vm.rsList[i]['id'])
          { 
            j= j-2;
            vm.setSelectedRow(vm.rsList[j]);
            $rootScope.selected_row=undefined;
          }
          j++;
        }
      }
      else if ($event.keyCode == 34) //$event.keyCode == 39
      {
        if(totalRecords_val>=vm.CurrentPageNumber)
        {
          $rootScope.selected_row=undefined;
          vm.CurrentPageNumber = vm.CurrentPageNumber+1;
          vm.init();
        }
      } 
      else if ($event.keyCode == 33) //$event.keyCode == 37
      {
        if(vm.CurrentPageNumber>1)
        { 
          $rootScope.selected_row=undefined;
          vm.CurrentPageNumber = vm.CurrentPageNumber-1;
          vm.init();
        }
      } 
      
      // var j = 1;
      // for(var i=0;i<vm.rsList.length;i++) {
      //   if(id == vm.rsList[i]['id'])
      //   { 
      //     vm.setSelectedRow(vm.rsList[j]);
      //   }
      //   j++;
      // }      
    }


    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record)
    {  
      angular.element('#txtSearch').focus();
      $rootScope.selected_row= record;
      if(record!=undefined)
      {
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
      }
    }

    vm.doPrint = function()
    {

      if(angular.isDefined(vm.totalRecords)){

        if(parseFloat(vm.totalRecords) > 0){

          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
          
          crudService.GetData(vm.route+'_report_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);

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
        
        crudService.GetData(vm.route+'_report_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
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
      var params = {"url":"enquiry/trial_balance/filter_page.html", "controller":"trialBalanceFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    "account_types":vm.account_types,
                    "ledgers":vm.ledgers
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

    vm.doDetailShow = function()    
    {
      
      var params = {};//vm.filterParameters;
      params.filterParameters = vm.filterParameters;
      params.selected_row = vm.selectedRecord;
      params.CurrentPageNumber = vm.CurrentPageNumber;
      params.search = vm.search;
      //params.PageSize = vm.NumberOfRows;
      //params.fParam = vm.formPostData();

      dataService.setFormParams(params); 
      //$state.go('report.trial_balance_detail');
      $timeout(function() {$state.go('enquiry.account_details.trial_balance_detail', {"abc":1});}, 100);
    }

    if(angular.isDefined(fromDetail))
    {
      if(angular.isUndefined(fromDetail.filterParameters))
      {
          //vm.doFilter();
      }
    }

    if(angular.isDefined(fromDetail))
    {

      var formParams ={};
      dataService.setFormParams(formParams); 
    }

}]);

app.controller('trialBalanceFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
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
    vm.postData.suppress_zero_value = 1;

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

  vm.doSearch = function(){
    if(vm.postData.date_from) 
    {
      vm.postData.date_from = moment(vm.postData.date_from).format("YYYY-MM-DD");
    }    else {
      vm.postData.date_from = undefined;
    }

    if(vm.postData.date_to)  
    {
      vm.postData.date_to = moment(vm.postData.date_to).format("YYYY-MM-DD");
    }    else {
      vm.postData.date_to = undefined;
    }

    $uibModalInstance.close(vm.postData);
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;

    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from); else vm.postData.date_from = new Date();
    if(vm.postData.date_to) vm.postData.date_to        = new Date(vm.postData.date_to); else vm.postData.date_to = new Date();

  }


   vm.initData = function() {
    var post_data = '';

    crudService.GetData('ledger'+'_data', post_data, dataSuccessCallBack, dataErrorCallBack);
  }

  function dataSuccessCallBack(response, status)
  {
    vm.account_types = response.account_types;
    vm.ledgers = response.ledgers;
  }

  function dataErrorCallBack()
  {
    alert("Some thing went wrong.");
  }

 vm.initData();

  vm.init();  
}]);

app.controller('trialBalanceDetailReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
  //if(!helperService.GetIsAuthenticatedStatus()) return false;
  //if(!helperService.isPageAvailable($state.current.name)) return false;
  var formParams = dataService.getFormParams();
  
  if(formParams.search != ""){
    $rootScope.search = formParams.search;
  }
  else{
    $rootScope.search = undefined;
  }
  
  if(angular.isUndefined(formParams.filterParameters))
  {
    $state.go('enquiry.account_details.trial_balance');
    return false;
  }

  var vm = this;
  vm.route = "ledger";

  vm.ledger_name = angular.isDefined(formParams.selected_row) ? formParams.selected_row.name : "";
  vm.postData = {};

  //This function is help to show the total no of records per page
  vm.NumberOfRows = 8; //windowService.rowLimitTo(8)
  vm.tableHeight = (vm.NumberOfRows*40)+8;

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.esc_falg = 0;

      vm.CurrentPageNumber = 1;

      angular.element('#btnfocus').focus();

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

  vm.sort_date_of_verified = 0;
  vm.sort_name = 0;
  vm.sort_field=[];
  vm.sort_value=[];
  vm.sort = function(value){
    vm.value = value;
    if(vm.value == 'transaction_date'){
        if(vm.sort_field == 1){
          vm.sort_value = 0;
          vm.sort_field = 0;
        }
        else{
          vm.sort_value = 1;
          vm.sort_field = 1;
        }
    }
    if(vm.value == 'transaction_no'){
        if(vm.sort_field == 1){
          vm.sort_value = 2;
          vm.sort_field = 0;
        }
        else{
          vm.sort_value = 3;
          vm.sort_field = 1;
        }
    }
 
    vm.getData();
  }

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,
          'filterParameters': vm.filterParameters,
          'Sort': vm.sort_value 
      }
      return post_data;    
  }

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.getData = function() {
    var post_data = vm.formPostData();

    crudService.GetData(vm.route+'_trial_balance_detail', post_data, listSuccessCallBack, listErrorCallBack);
  }
  //vm.getData();

  function listSuccessCallBack(response, status)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    //vm.total_sum_values     = response.total_sum_values;
    vm.opening_values     = response.opening_values;
    vm.closing_values     = response.closing_values;
    vm.total_values       = response.total_values; 
    vm.transaction_values = response.transaction_values; 

    vm.opening_values.cash_credit     = response.opening_values.cash_credit; 
    vm.opening_values.cash_debit      = response.opening_values.cash_debit; 

    vm.closing_values.cash_credit     = response.closing_values.cash_credit; 
    vm.closing_values.cash_debit      = response.closing_values.cash_debit;    

    vm.total_values.cash_credit       = response.total_values.cash_credit; 
    vm.total_values.cash_debit        = response.total_values.cash_debit;    

    vm.transaction_values.cash_credit = response.transaction_values.cash_credit; 
    vm.transaction_values.cash_debit  = response.transaction_values.cash_debit;  
    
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

  
  document.onkeydown = function(evt, record) {
      evt = evt || window.event;

      var totalRecords_val = Math.round(vm.totalRecords/vm.NumberOfRows); 

      if (evt.keyCode == 27) {
          if(vm.esc_falg==0)
          {
            vm.doBack();
          }          
      }
      // else if (evt.keyCode == 40) //$event.keyCode == 40
      // { 
      //   vm.rsList_old='';
      //   var j = 1;
      //   for(var i=0;i<vm.rsList.length;i++) {

      //     if(vm.idSelectedRow == vm.rsList[i]['id'])
      //     { 
      //       vm.rsList_old = vm.rsList[j];
      //       //vm.setSelectedRow(vm.rsList[j]);
      //     }
      //     j++;
      //   }
      //   if(vm.rsList_old!='')
      //   {
      //     vm.setSelectedRow(vm.rsList_old);
      //   }        
      // }  
      // else if (evt.keyCode == 38) //$event.keyCode == 38
      // { 
      //   vm.rsList_old='';
      //   var j = 1;
      //   for(var i=0;i<vm.rsList.length;i++) {
      //     if(vm.idSelectedRow == vm.rsList[i]['id'])
      //     { 
      //       j= j-2;
      //       vm.rsList_old = vm.rsList[j];
      //     }
      //     j++;
      //   }
      //   if(vm.rsList_old!='')
      //   {
      //     vm.setSelectedRow(vm.rsList_old);
      //   }
      // }
      // else if (evt.keyCode == 34) //$event.keyCode == 39
      // {
      //   if(totalRecords_val>vm.CurrentPageNumber)
      //   {
      //     vm.CurrentPageNumber = vm.CurrentPageNumber+1;
      //     vm.init();
      //   }
      // } 
      // else if (evt.keyCode == 33) //$event.keyCode == 37
      // {
      //   if(vm.CurrentPageNumber>1)
      //   { 
      //     vm.CurrentPageNumber = vm.CurrentPageNumber-1;
      //     vm.init();
      //   }
      // }
  };

  vm.dokeypress = function(evt){
      var totalRecords_val = Math.round(vm.totalRecords/vm.NumberOfRows); 
      if (evt.keyCode == 40) //$event.keyCode == 40
      { 
        vm.rsList_old='';
        var j = 1;
        for(var i=0;i<vm.rsList.length;i++) {

          if(vm.idSelectedRow == vm.rsList[i]['id'])
          { 
            if(vm.rsList[j]['id']>0)
            {
              vm.rsList_old = vm.rsList[j];
              //vm.setSelectedRow(vm.rsList[j]);
            }
          }
          j++;
        }
        if(vm.rsList_old!='')
        {
          vm.setSelectedRow(vm.rsList_old);
        }        
      }  
      else if (evt.keyCode == 38) //$event.keyCode == 38
      { 
        vm.rsList_old='';
        var j = 1;
        for(var i=0;i<vm.rsList.length;i++) {
          if(vm.idSelectedRow == vm.rsList[i]['id'])
          { 
            j= j-2;
            vm.rsList_old = vm.rsList[j];
          }
          j++;
        }
        if(vm.rsList_old!='')
        {
          vm.setSelectedRow(vm.rsList_old);
        }
      }
      else if (evt.keyCode == 34) //$event.keyCode == 39
      {
        if(totalRecords_val>vm.CurrentPageNumber)
        {
          vm.CurrentPageNumber = vm.CurrentPageNumber+1;
          vm.init();
        }
      } 
      else if (evt.keyCode == 33) //$event.keyCode == 37
      {
        if(vm.CurrentPageNumber>1)
        { 
          vm.CurrentPageNumber = vm.CurrentPageNumber-1;
          vm.init();
        }
      }
  }

     //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record)
    { 
      angular.element('#btnfocus').focus();

      if(record!=undefined)
      { 
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
        vm.transactionTypeSelectedRow = record.transaction_name;
      }
    }


    vm.doPrint = function()
    {

        var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
  
        crudService.GetData(vm.route+'_report_detail_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
         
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
      angular.element('#btnfocus').focus();
      //close window
    }

    vm.doExcel = function(reportType)
    {
     
          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
          
          crudService.GetData(vm.route+'_report_detail_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);     
        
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
      vm.esc_falg = 1;

      var params = {"url":"enquiry/trial_balance/filter_page_detail.html", "controller":"trialBalanceDetailFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    "account_types":vm.account_types,
                    "ledgers":vm.ledgers,
                    "esc_falg": vm.esc_falg,
                  }};

      modalService.windowNormal("lg", params, vm.filterSuccessCallback, vm.filterErrorCallback);
    }

    vm.filterSuccessCallback = function(response)
    {
      vm.filterParameters = response;
      vm.filterParameters.ledger_id = formParams.selected_row.id;

      vm.filterParameters.ledger_name = formParams.selected_row.name;

      $rootScope.selected_row = formParams.selected_row;

      $rootScope.date_from = response.date_from;

      $rootScope.date_to = response.date_to;

      vm.search_header = "";

      if(vm.filterParameters.date_from && vm.filterParameters.date_to)
      {
           vm.search_header +=  'Date : ' +moment(vm.filterParameters.date_from).format("DD/MM/YYYY")+" to "+moment(vm.filterParameters.date_to).format("DD/MM/YYYY")+ ', ';
      }

      vm.search_header +=   'Ledger : ' +vm.filterParameters.ledger_name+ ' , ';

      vm.search_header = vm.search_header.replace(/,\s*$/, "");

      vm.esc_falg = 0;
      //vm.date_header = "("+moment(vm.filterParameters.date_from).format("DD/MM/YYYY")+" to "+moment(vm.filterParameters.date_to).format("DD/MM/YYYY")+")";
      vm.getData();
    }

    vm.filterErrorCallback = function()
    { 
      $rootScope.selected_row = formParams.selected_row;
      vm.esc_falg = 0;
      dataService.setFormParams(formParams); 
      $timeout(function() {$state.go('enquiry.account_details.trial_balance', {"abc":1,'date':1});}, 100);
    }

    vm.doFilter(); 
  
    vm.doDetailShow = function()    
    {
      var params = angular.isDefined(vm.filterParameters) ? vm.filterParameters : {};
      params.selected_row = vm.selectedRecord;
    }

    vm.doBack = function()
    {
      //alert(JSON.stringify(formParams.when_search));
      dataService.setFormParams(formParams); 
      $timeout(function() {$state.go('enquiry.account_details.trial_balance', {"abc":1, "filterParameters":angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 'date':1});}, 100);
      
    }

    vm.doSummary = function()
    {
      $state.go('enquiry.trial_balance_summary');
    }
 


     vm.resolveParams = function (fromAction){

      if(vm.transactionTypeSelectedRow =="FARMER BILL"){
        var params = {"url":"transaction/farmer_bill/page.html", "controller":"farmerBillAddEditCtrl", "formParams":{"id":vm.selectedRecord.transaction_id,"view_mode" : false}};
        modalService.windowLarge(params, vm.returnSaveCompleted, vm.returnSaveError);
      }
   
      if(vm.transactionTypeSelectedRow =="CUSTOMER BILL"){
        var params = {"url":"transaction/customer_bill/page.html", "controller":"customerBillAddEditCtrl", "formParams":{"id": vm.selectedRecord.transaction_id,"view_mode" : false}};
        modalService.windowLarge(params, vm.returnSaveCompleted, vm.returnSaveError);
      }

      if(vm.transactionTypeSelectedRow =="PAYMENT"){
         var params = {"url":"transaction/payment/page.html", "controller":"paymentAddEditCtrl", "formParams":{"id": vm.selectedRecord.transaction_id, "view_mode" : false}};
         modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
      }

      if(vm.transactionTypeSelectedRow =="RECEIPT"){
        var params = {"url":"transaction/receipt/page.html", "controller":"receiptAddEditCtrl", "formParams":{"id": vm.selectedRecord.transaction_id,"view_mode" : false}};
        modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
      }

      if(vm.transactionTypeSelectedRow =="JOURNAL"){
        var params = {"url":"transaction/journal/page.html", "controller":"journalAddEditCtrl", "formParams":{"id": vm.selectedRecord.transaction_id, "view_mode" : false}};
        modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
      }

      if(vm.transactionTypeSelectedRow =="TRANSFER"){
        var params = {"url":"transaction/transfer/page.html", "controller":"transferAddEditCtrl", "formParams":{"id":vm.selectedRecord.transaction_id,"view_mode" : false}};
         modalService.windowLarge(params, vm.returnSaveCompleted, vm.returnSaveError);
      }

       
    }

    vm.checkActionCanDo = function(){ 
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

    vm.doEdit = function(fromAction){
      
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

}]);

app.controller('trialBalanceDetailFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.postData = {};
  

  vm.esc_falg = formParams.esc_falg;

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

  document.onkeyup = function(evt) {
    evt = evt || window.event;
  
    if (evt.keyCode == 27) {
        if(vm.esc_falg==1)
        {
          $uibModalInstance.dismiss();
        }          
    }
  };
  
  vm.doReset = function(){
    vm.postData = {};
  }

  vm.doSearch = function(){
    if(vm.postData.date_from) 
    {
      vm.postData.date_from = moment(vm.postData.date_from).format("YYYY-MM-DD");
    }    else {
      vm.postData.date_from = undefined;
    }

    if(vm.postData.date_to)  
    {
      vm.postData.date_to = moment(vm.postData.date_to).format("YYYY-MM-DD");
    }    else {
      vm.postData.date_to = undefined;
    }

    $uibModalInstance.close(vm.postData);
  }

  vm.doCancel = function(){
    //$uibModalInstance.close();
    $uibModalInstance.dismiss();
  }

  vm.init = function() {

    vm.postData = formParams.filterParameters;

    var date = new Date();
    var firstDay = new Date(date.getFullYear(), date.getMonth(), 1);
    var currentDay = new Date();

    if(angular.isDefined($rootScope.date_from))
        vm.postData.date_from = $rootScope.date_from;
    if(angular.isDefined($rootScope.date_to))
        vm.postData.date_to = $rootScope.date_to;


    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from); else vm.postData.date_from = firstDay;
    if(vm.postData.date_to) vm.postData.date_to        = new Date(vm.postData.date_to); else vm.postData.date_to = currentDay;

  }
  vm.init(); 
}]);