'use strict';
app.controller('farmerBalanceListReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService, blockUI) {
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
    {id:1, field:'ledgers.name', type:'str', name:"Name"},
    {id:1, field:'groups.name', type:'str', name:"Groups"}
    ]; 

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;

      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];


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
  var currentDay = moment(new Date()).format("YYYY-MM-DD");
  vm.filterParameters = {'date_from':currentDay,'date_to':currentDay,'account_type_id':3};

  vm.initDefaultValues();

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'dataType' : vm.searchList.type,
          'search' : vm.search,
          'is_search' : vm.searchFlag,
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,

          'filterParameters': vm.filterParameters
      }
      return post_data;    
  }

  vm.doLoadInitData = function()
  {
     var post_data ={};
     crudService.GetData('ledger_data', post_data, initSuccessCallBack,  initErrorCallBack);
  }

  function initSuccessCallBack(response)
  {
     vm.groups = response.groups;
  }


  function initErrorCallBack()
  {
    blockUI.stop();
    alert("list error call back");
  }

 vm.doLoadInitData();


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
      post_data.is_search = 1;
    }
    
    vm.date_header =  "Date : ("+moment(vm.filterParameters.date_from).format("DD/MM/YYYY")+" to "+moment(vm.filterParameters.date_to).format("DD/MM/YYYY")+")";
    if(angular.isDefined(vm.filterParameters.group))
      vm.date_header = vm.date_header + '/' + 'Group :'+ vm.filterParameters.group.name;
    
    crudService.GetData(vm.route+'_farmer_balance_list', post_data, listSuccessCallBack, listErrorCallBack);
  }

  vm.getData();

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


    }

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
            var params = {"text":"Please enter your search criteria."};

            //This is toaster error message from modal service.
            modalService.errorMessage(params);

            angular.element('#txtSearch').focus();
            return false
        }

        return true;
    }

    vm.doSearch = function(){

        if(vm.searchValidation())
        {
            blockUI.start();
            vm.CurrentPageNumber = 1;
            vm.searchFlag = 1;

            vm.getData();
        }   
    }

    vm.doRefresh = function(){
        vm.initDefaultValues();

        vm.search = "";
        $rootScope.search = "";
        vm.init();
    }

    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record)
    {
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
        
        crudService.GetData(vm.route+'_report_farmer_balance_list_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
 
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


    vm.doPrint = function(print_type)
    {

      if(angular.isDefined(vm.totalRecords)){

        if(parseFloat(vm.totalRecords) > 0){

          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true,'print_type':print_type};
          
          crudService.GetData(vm.route+'_report_farmer_balance_list_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);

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
      var params = {"url":"enquiry/farmer_balance_list/filter_page.html", "controller":"farmerBalanceListFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 'groups':vm.groups,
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

    if(angular.isDefined(fromDetail))
    {
      if(angular.isUndefined(fromDetail.filterParameters))
      {
          //vm.doFilter();
      }
    }
}]);


app.controller('farmerBalanceListFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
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

  vm.groups = formParams.groups;
  
  vm.doReset = function(){
    vm.postData = {};
    vm.postData.date_from = new Date();
    vm.postData.date_to = new Date();

  }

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

  vm.doSearch = function(){
    if(vm.formValidation())
    {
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
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;

    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from); else vm.postData.date_from = new Date();
    if(vm.postData.date_to) vm.postData.date_to        = new Date(vm.postData.date_to); else vm.postData.date_to = new Date();
  }


  vm.init();  
}]);