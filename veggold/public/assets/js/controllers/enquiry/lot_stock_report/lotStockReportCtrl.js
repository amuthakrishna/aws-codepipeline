'use strict';
app.controller('lotStockReportCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "lot";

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
    vm.items = response.items;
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

    crudService.GetData(vm.route+'_stock_report', post_data, listSuccessCallBack, listErrorCallBack);
  }
  //vm.getData();

  function listSuccessCallBack(response, status)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;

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


    vm.doPrint = function(reportType)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        {

          var post_data = {"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, "exclude_pagination":true};

          crudService.GetData(vm.route +'_stock_report_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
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
      var params = {"url":"enquiry/lot_stock_report/filter_page.html", "controller":"lotStockFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {},
                    'items' : vm.items,
                    'vilasam_lists' : vm.vilasam_lists,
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

app.controller('lotStockFilterPageCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", 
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

   vm.getItemname = function(val){
    if(val.length>=2){
      vm.noitems = false;
      return $http.post('../api/get_item', {          
          item_name: val,        
      }).then(function(response){          
        if(response.data.length <= 0){
          vm.noitems = true;
        }
        return response.data.map(function(item){                
          return item;
        });
      });
    }
    else{
      vm.noitems = false;
    }
  }


  vm.doSearch = function(){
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

      var item_ids = "";
      var item_names = "";

      if(angular.isDefined(vm.postData.item))
      {


          for(var i = 0; i < vm.postData.item.length; i++) {
            var obj = vm.postData.item[i];
            item_ids = item_ids+obj.id+",";
            item_names   = item_names+obj.name+",";
          }

          vm.postData.item_ids = item_ids;
      }

        vm.postData.item_names = item_names;
 
      if(vm.postData.item_names !="")  
      {
           
          if(search_string != "") search_string = search_string + " / ";
          search_string +=  'Item:  ' +vm.postData.item_names+ '  '; 
      } 

      if(vm.postData.vilasam)  
      {
           
          if(search_string != "") search_string = search_string + " / ";
          search_string +=  'Vilasam:  ' +vm.postData.vilasam.vilasam+ '  '; 
      } 

 
    vm.postData.search_string = search_string;

    $uibModalInstance.close(vm.postData);
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.init = function() {
    vm.postData = formParams.filterParameters;
    vm.items = formParams.items;
    vm.vilasam_lists = formParams.vilasam_lists;

    if(vm.postData.date_from) vm.postData.date_from        = new Date(vm.postData.date_from); else vm.postData.date_from = new Date();
    if(vm.postData.date_to) vm.postData.date_to        = new Date(vm.postData.date_to); else vm.postData.date_to = new Date();
  }
  vm.init();  

 
}]);