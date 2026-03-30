'use strict';
app.controller('vilasamSalesRateWiseEnquiryReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "vilasam";

  vm.postData = {};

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

  vm.initialPageLoad = function() {
    var post_data = {};
 
    crudService.GetData('farmer_bill_data', post_data, initialPageLoadCallBack, listErrorCallBack);
  }

  function initialPageLoadCallBack(response, status)
  {
    vm.vilasam_lists = response.vilasam_lists;

    //vm.doFilter();
  }
  
  vm.initialPageLoad();

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,
          'filterParameters': vm.filterParameters
      }
      return post_data;    
  }

  vm.init = function() {
      //blockUI.start();
      vm.getData();
  }



  vm.getData = function() {
    var post_data = vm.formPostData();

    crudService.GetData(vm.route+'_sales_rate_wise_enquiry_report', post_data, listSuccessCallBack, listErrorCallBack);
  }
  //vm.getData();

  function listSuccessCallBack(response, status)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.rsTotal      = response.totalValues;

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
      vm.init();
  }
  //*** Form Table Related Code Start Here
  vm.setSelectedRow = function(record){
      vm.idSelectedRow = record.id;
      vm.selectedRecord = record;
  }

    
    //*** Index Form Actions Method End Here
     vm.doExport =function(reportType)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        { 
          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};
          
          crudService.GetData(vm.route+'_sales_rate_wise_enquiry_report_excel', post_data, vm.excelSuccessCallBack, vm.excelErrorCallBack);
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

          crudService.GetData(vm.route +'_sales_rate_wise_enquiry_report_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
        }
      }
    }

    vm.printSuccessCallBack = function(response)
    {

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
      var params = {"url":"enquiry/vilasam_sales_rate_wise_enquiry/filter_page.html", "controller":"vilasamSalesRateWiseEnquiryFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {},
                    'vilasam_lists':vm.vilasam_lists,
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

app.controller('vilasamSalesRateWiseEnquiryFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", 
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
      vm.postData.errors = {};
      
      if(!vm.postData.vilasam) vm.postData.errors.vilasam = 1;

       var isErrorFound = Object.keys(vm.postData.errors).length;
      if (isErrorFound >0){
          var params = {"text":"Please fill the required field(s)"};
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
      var search_string = "";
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

        if((vm.postData.date_from ) && (vm.postData.date_to))
        {
             
             search_string =  'From Date:  ' +moment(vm.postData.date_from).format("DD-MM-YYYY")+  ' to '  +moment(vm.postData.date_to).format("DD-MM-YYYY")+ '  '; 
        } 
   
        if(vm.postData.vilasam !=null)  
        {
             
            if(search_string != "") search_string = search_string + " / ";
            search_string +=  'Vilasam:  ' +vm.postData.vilasam.vilasam+ '  '; 
        } 

        if(vm.postData.cumulate_rate_wise ==1)  
        {
             
            if(search_string != "") search_string = search_string + " / ";
            search_string +=  'Cumulate Rate Wise'; 
        }

        if(angular.isDefined(vm.postData.cumulate_rate_wise))
        {
          vm.postData.cumulate_rate_wise = vm.postData.cumulate_rate_wise;
        }
        else
        {
          vm.postData.cumulate_rate_wise =0;
        }

   
      vm.postData.search_string = search_string;

      $uibModalInstance.close(vm.postData);
    }
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    vm.vilasam_lists = formParams.vilasam_lists;

    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from);  
    if(vm.postData.date_to) vm.postData.date_to        = new Date(vm.postData.date_to);  
  }
  vm.init();  

 
}]);