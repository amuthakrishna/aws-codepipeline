'use strict';
app.controller('consignmentInvoiceCtrl', ["$rootScope", "$scope", "$state", "$stateParams", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $stateParams, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "consignment_invoice";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'consignment_invoices.id', type:'int', name:"Bill No"},
    {id:2, field:'consignment_invoices.customer_date', type:'date', name:"Date"},
    {id:3, field:'consignment_invoices.name', type:'str', name:"Customer Name"},
  ];  

  vm.farmer_bulk_print = $stateParams.farmer_bulk_print;

  if(vm.farmer_bulk_print==1)
  {
    vm.farmer_bulk_print =1;
  }
  else
  {
    vm.farmer_bulk_print =0;
  }

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;
      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];

      vm.filter_select = false;
      vm.val = 0;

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
      var searchValue = vm.search;
      if(vm.searchList.type == 'date'){
          searchValue = moment(vm.search, "DD-MM-YYYY");
          searchValue = helperService.utcFormat(searchValue);
      }

      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'dataType' : vm.searchList.type,
          'search' : searchValue,
          'is_search' : vm.searchFlag,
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
      // var post_data = vm.formPostData();
      // post_data.report = true;
    var post_data = vm.formPostData();
    crudService.GetData(vm.route+'_list', post_data, initialPageLoadCallBack, listErrorCallBack);    
  }


  function initialPageLoadCallBack(response, status)
  {
      //vm.customers = response.customers;     
      vm.items    = response.items;
  }

 // vm.initialPageLoad();

  vm.getData = function() {
    var post_data = vm.formPostData();
    crudService.GetData(vm.route+'_list', post_data, listSuccessCallBack, listErrorCallBack);
  }
  if(vm.farmer_bulk_print==0)
  {
    vm.getData();
  }
  else{
    vm.initialPageLoad();
  }

  function listSuccessCallBack(response, status)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;
    vm.items    = response.items;
    vm.print_option = response.parameters.print_option;
    vm.continuous_add = response.parameters.continuous_add;

    var filter_val = vm.filterParameters;

    if(angular.isDefined(filter_val))
    {
      if(filter_val.print == 1 && vm.filter_select == false)
      {
        vm.selectoverAll(1);
        vm.selectoverall = 1;
        vm.filter_select = true;
      }
      else if((filter_val.print == 2 || filter_val.print == 3) && vm.filter_select == true)
      {
        vm.selectoverAllOther(0);
        vm.selectoverall = 0;
        vm.selectall = 0;
      }
    }

    var sval=0;
    //selected check box values 
    if(vm.data_list != '')
    {
      for(var i=0; i < vm.data_list.length; i++)
      {
        for(var j=0; j < vm.rsList.length; j++)
        {
          
          if(vm.select_overall == 1)
          {
            vm.rsList[j]['selected_customer'] = 1;
            vm.selectall =1;
          }
          else
          {
            if(vm.data_list[i]['id'] == vm.rsList[j]['id'] && vm.data_list[i]['selected_customer'] == 1)
            {
              vm.rsList[j]['selected_customer'] = 1;
              sval++
            }
            else
            {
              //vm.rsList[j]['selected_customer'] = 0;
            }
          }
            
            if(sval ==11)
            {
              vm.selectall =1;
            }
          
        }
      }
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
  { blockUI.stop();
    alert("list error call back");
  }

  vm.selectAll = function(data)
  {
    vm.select_all = data;
    
      for(var j=0; j < vm.rsList.length; j++)
      {
        
        if(vm.select_all == 1)
          {
            vm.rsList[j]['selected_customer'] = 1;
            vm.select_all == 1;
          }
          else
          {
            vm.rsList[j]['selected_customer'] = 0;
          }
          vm.data_list.push(vm.rsList[j]);
      }

      if(vm.select_all == 0)
      {
        vm.data_list = [];
      }

      for(var i = 0; i < vm.data_list.length; i++) {        
          if(vm.data_list[i].id == -1) {
              vm.data_list.splice(i);
              break;
          }
      }
  }

  vm.selectoverAll = function(data)
  {
    vm.select_overall = data;
    vm.data_list=[];
      for(var j=0; j < vm.rsList.length; j++)
      {
        
        if(vm.select_overall == 1)
          {
            //vm.rsList[j]['selected_customer'] = 1;
            vm.select_overall == 1;
            //vm.selectall = 1;
            vm.init();
          }
          else
          {
            vm.rsList[j]['selected_customer'] = 0;
            vm.select_overall == 0;
            vm.selectall = 0;
          }
          vm.data_list.push(vm.rsList[j]);
      }

      if(vm.select_overall == 0)
      {
        vm.data_list=[];
        vm.data_removelist=[];
      }

      for(var i = 0; i < vm.data_list.length; i++) {        
          if(vm.data_list[i].id == -1) {
              vm.data_list.splice(i);
              break;
          }
      }

  }

  vm.selectoverAllOther = function(data)
  {
    vm.select_overall = data;
    vm.data_list=[];
      for(var j=0; j < vm.rsList.length; j++)
      {
        
        if(vm.select_overall == 1)
          {
            //vm.rsList[j]['selected_customer'] = 1;
            vm.select_overall == 1;
            //vm.selectall = 1;
            vm.init();
          }
          else
          {
            vm.rsList[j]['selected_customer'] = 0;
            vm.select_overall == 0;
            vm.selectall = 0;
          }
          vm.data_list.push(vm.rsList[j]);
      }

      if(vm.select_overall == 0)
      {
        vm.data_list=[];
        vm.data_removelist=[];
      }

      for(var i = 0; i < vm.data_list.length; i++) {        
          if(vm.data_list[i].id == -1) {
              vm.data_list.splice(i);
              break;
          }
      }

      vm.filter_select = false;

  }

  vm.pageChanged = function()
  {
      vm.init();
  }
    //*** Search & Refresh Related Code Start Here
    //This method uses for search validation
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
        vm.filterParameters = {};
        vm.initDefaultValues();

        vm.init();
    }

    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record){
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
    }

    //*** Index Form Actions Method Start Here
    vm.resolveParams = function (fromAction){
        vm.db_operation = undefined;
        if(fromAction == 0)
        {
          vm.db_operation = "ADD";
        }
        var params = {"url":"transaction/consignment_invoice/page.html", "controller":"consignmentInvoicesAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode, "continuous_add_date" : vm.continuous_add_date}};
        modalService.windowLarge(params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.doCreate = function(){
       vm.view_mode = true;
       vm.resolveParams(0);
    }

    vm.checkActionCanDo = function(){
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

    vm.doEdit = function(fromAction){
        vm.view_mode = (fromAction === 1) ? true : false;
        // if(vm.selectedRecord.max_id != vm.selectedRecord.id && vm.view_mode ==true ){
        //         var params = {"text":"Last bill of this farmer only can edit. So, can't edit this bill."};
        //       modalService.errorMessage(params);
        //       return false;
        // }
        vm.db_operation == 'Edit'
        if(vm.checkActionCanDo())
        {
           if(helperService.editDeleteValidationDays(vm,"edit"))
            vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {

          // if(vm.selectedRecord.max_id != vm.selectedRecord.id){
          //     var params = {"text":"Last bill of this farmer only can delete. So, can't delete this bill."};
          //     modalService.errorMessage(params);
          //     return false;
          // }

            if(helperService.editDeleteValidationDays(vm,"delete") == false) return false;

            var params = "";
            vm.db_operation = "DEL";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.CONSIGNMENT_INVOICE'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function (response) {        
        if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
        {
          vm.continuous_add_date = response.data.customer_date;
        }
        if(angular.isDefined(vm.db_operation))
        {
          if(vm.db_operation == 'ADD' && vm.print_option == 1)
          {
            vm.customer_bill_id = response.data.id;
            var params = "";

            params = {"url":"common/continuous_print.html", 
                      "controller":"recordContinuousPrintCtrl", 
                      "formParams":{"id":0, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.CUSTOMER_BILL'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnPrint, vm.returnPrintError);

          }
        }        
        vm.init();
    }


    vm.returnPrint = function(response)
    {       
      vm.idSelectedRow =  vm.customer_bill_id;
      vm.farmer_bill_print = true;
      vm.doPrintOption($rootScope.customer_bill_include_bag_weight);
    }


    vm.returnPrintError = function(response)
    {      
      if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
      {
        vm.doCreate(0);
      }
    }

    vm.returnSaveError = function () {
      if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
      {
        vm.continuous_add_date = undefined;
      }
    }


    //empty array list
  vm.data_list = [];
  vm.data_removelist = [];
  vm.selectRecord = function(record,id)
  { 
    if(record != undefined)
    { 
       
      //vm.data_list.push(record);
       var index = vm.data_list.indexOf(record);
       
       if(record['selected_customer']) {
          if(index === -1) {
              vm.data_list.push(record);
          }
       } else {
        
          //vm.data_list.splice(index, 1);
          //https://stackoverflow.com/questions/21659888/javascript-find-and-remove-object-in-array-based-on-key-value
          for(var i = 0; i < vm.data_list.length; i++) {        
              if(vm.data_list[i].id == id) {
                  vm.data_list.splice(i, 1);
                  break;
              }
          }
       }


      if(vm.select_overall ==1)
      { 
        if(record['selected_customer'] == 0)
        {
          vm.data_removelist.push(record); 
          vm.selectall=0;
        }
        else
        {
          for(var i=0; i < vm.data_list.length; i++)
          {
            for(var j=0; j < vm.data_removelist.length; j++)
            {
              if(vm.data_list[i].id == vm.data_removelist[j].id) {                  
                  vm.data_removelist.splice(j, 1);
                  break;
              }
            }
          }
        }         
      }
      //console.log(vm.data_removelist);
    }
    
    //console.log(vm.data_list);
    vm.recordList = $filter('filter')(vm.data_list, function(value){  
        return value.selected_customer == 1;      
      });

    vm.rsListCopy = angular.copy(vm.recordList);
  }

 
    vm.doPrintOption = function (val, bulk_print=0){
      vm.print_value = val;
      if(vm.print_value == 1 && bulk_print == 0)
      {
        if(angular.isDefined(vm.totalRecords))  
        {      
          if(parseFloat(vm.totalRecords) > 0)  
          {          
            var params = {"url":"transaction/customer_bill/print_page.html", "controller":"customerBillPrintCtrl", "formParams":{"id": vm.idSelectedRow, "print_data": vm.print_value}};
            modalService.windowNormal("sm", params, vm.returnCompleted, vm.returnError);
          }
        }
      }
      else if(vm.print_value == 0 && bulk_print == 0)
      {
        if(angular.isDefined(vm.totalRecords))  
        {      
          if(parseFloat(vm.totalRecords) > 0)  
          {      
            var post_data = {"id": vm.idSelectedRow, "print_option": 0,"print_type": "print"};    
            crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
          }
        }
      }
      else
      {
        if(angular.isDefined(vm.totalRecords))  
        {      
          if(parseFloat(vm.totalRecords) > 0)  
          {          
            var post_data = vm.formPostData();
            if(vm.select_overall == 1)
            {       
              post_data.select_overall = vm.select_overall;  
              post_data.data_removelist = angular.isDefined(vm.data_removelist) ? vm.data_removelist : {};
            }
            else
            {
              post_data.data_list = vm.data_list;
            }

            if(vm.print_value == 1){
              
              if(vm.data_list.length>0 || vm.select_overall==1)
              {
                var params = {"url":"transaction/customer_bill/print_page.html", "controller":"customerBillPrintCtrl", "formParams":{"post_value": post_data, "print_data": vm.print_value}};

                modalService.windowNormal("sm", params, vm.returnBulkPrintCompleted, vm.returnBulkPrintError);
              }
            }
            else{
              if(vm.data_list.length>0 || vm.select_overall==1)
              {
              //var post_data = vm.post_value;
                post_data.type = {"print_type": "bulk_print","print_option": 0};                
                crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
              }    
            }
          }
        }
      }      
    }

    vm.printSuccessCallBack = function(response){
      var params = "";
        params = {"url":"common/page_show_pdf.html", 
                  "controller":"pdfCtrl",
                  "formParams":{"pdf_path":response.path,
                                "heading":'Print Preview',
                               }
                };
        
        modalService.windowLargeForForms("lg", params, vm.returnCompleted, vm.returnCompleted);
    }

    vm.printErrorCallBack = function(){

    }
    vm.returnCompleted = function (res) {        
        
        vm.data_list = [];
        vm.select_overall = 0; vm.select_all = 0;
        vm.data_removelist = [];
        vm.filter_select = false;
        vm.getData();

        for(var j=0; j < vm.rsList.length; j++)
        {
          vm.rsList[j]['selected_customer'] = 0;
        }

        if(vm.db_operation == 'ADD' && vm.continuous_add == 1)
        {
            vm.doCreate(0);            
        }     
        //vm.init();
    }

    vm.returnError = function () {
        
    }

    vm.returnBulkPrintCompleted = function () {
                  
    }

    vm.returnBulkPrintError = function () {
        
    }


    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.search = "";      
      vm.searchList = vm.rsSearchByField[0];
      
      vm.report_type = reportType;      
      var params = {"url":"enquiry/consignment_invoice/filter_page.html", "controller":"consignmentInvoiceFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'customers':vm.customers,
                    'items':vm.items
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
    //*** Index Form Actions Method End Here
}]);

app.controller('consignmentInvoicesAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,  $http)
{
  var vm = this;
  vm.route = "consignment_invoice";

  vm.postData = {};

  vm.view_mode = formParams.view_mode;
  vm.continuous_add_date = formParams.continuous_add_date;
  vm.datepickerOptions = {
    showWeeks : false,
    startingDay : 1
  };

  vm.dateOptions = {
    formatYear : 'yy',
    startingDay : 1
  };

  vm.customer_bill_enquiry = formParams.from_customer;

  if(formParams.id > 0){
    vm.customer_bill_enquiry = true;
  }

  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Consignment Invoice" : "Edit Consignment Invoice";
      
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Consignment Invoice";
      }
 
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      if(formParams.from_customer){

        var post_data = {"id":formParams.selected_record};

        vm.postData.id = formParams.selected_record; 
      }
      else{
        var post_data = {"id":vm.postData.id};
      }

      //var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){

      vm.items    = response.items;

      vm.expenses = response.expenses;

      vm.delete_parameters  = response.delete_parameters;

      vm.rsConsignmentInvoiceDetailList = response.consignment_invoice_detail_list; 

      vm.rsExpensesDetailList = response.expense_detail_list;

      vm.consignment_invoices = response.consignment_invoices;

      vm.rsConsignmentInvoiceDetailListDelete = [];
      vm.rsExpensesDetailListDelete = [];
      vm.addConsignmentDetail =[];

      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;
          
                              
      }else{        
 
          vm.postData.consignment_date = new Date();


          if($rootScope.super_admin == 0 && $rootScope.menu_pages.top_menu.top_menu_edit_days >0)
          { 

            var d = new Date();

            d.setDate(d.getDate() - parseInt($rootScope.menu_pages.top_menu.top_menu_edit_days));

            d= moment(d).format("YYYY-MM-DD")
 
            vm.datepickerOptions = {
              minDate: d
            };

          }

      }
      $scope.$broadcast('autoFocus');
      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }

  vm.init();

  vm.isFormDirty = function()
  { 
    if(formParams.view_mode != false)
    {
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
      }
    }
      return false;
  }

  vm.doCancel = function(){
      if(vm.isFormDirty())
      {
          var params = "";

          params = {"url":"common/confirm_cancel.html", "controller":"formValidationForCancelCtrl"};

          modalService.windowNormal("", params, vm.returnCancelYes, vm.returnCancelNo);
      }else{
          vm.returnCancelYes();
      }
  }

  vm.returnCancelYes = function(){
      if(angular.isDefined(vm.isContinuousAdd))
      { 
        vm.isContinuousAdd = undefined;
        vm.continuous_add_date = undefined;
        $uibModalInstance.close("");
      } else { 
        $uibModalInstance.dismiss();
      }
  }

  vm.returnCancelNo = function(){
      //Noop dont do any action here.
      //$modalInstance.close();
  }

  //customer bill delete general setting
  
  //This method uses for form validation
  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      
      if(vm.postData.consignment_date == undefined) vm.postData.errors.consignment_date = 1;
      if(!vm.postData.bill_no) vm.postData.errors.bill_no = 1;
      if(!vm.postData.farmer_ledger) vm.postData.errors.farmer_ledger = 1;
                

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

  //Registration Form Submit
  vm.doSave = function(){
     if(vm.formValidation())
     {       

      if(vm.doCheckDetailsFilled() == false) return false;

        blockUI.start();

        var post_data = vm.postData;

        post_data.consignment_invoice_detail_list = vm.rsConsignmentInvoiceDetailList;
        post_data.consignment_invoice_detail_list_delete = angular.isDefined(vm.rsConsignmentInvoiceDetailListDelete) ? vm.rsConsignmentInvoiceDetailListDelete : [];

        post_data.expense_detail_list = vm.rsExpensesDetailList;

        post_data.expense_detail_list_delete = angular.isDefined(vm.rsExpensesDetailListDelete) ? vm.rsExpensesDetailListDelete : [];

        crudService.GetData(vm.route+'_store', post_data, vm.storeSuccessCallBack, vm.storeErrorCallBack);
     } 
  }

  vm.storeSuccessCallBack = function (response) {      
      var actionName = "ADD";
      if(vm.postData.id >0 )
      {
          actionName = "UPDATE";
      }
      modalService.successMessage({'text':$filter('translate')('form.common.'+actionName)});
           
      $uibModalInstance.close(response);

      blockUI.stop();
  }

  vm.storeErrorCallBack = function (response) {
      var actionName = "NOT_ADD";
      if(vm.postData.id >0 )
      {
          actionName = "NOT_UPDATE";
      }
 
        vm.showErrorMessages(response);
       
      modalService.errorMessage({'text':$filter('translate')('form.common.'+actionName)});
      
      blockUI.stop();
  }

  vm.showErrorMessages = function(mess){
     angular.forEach(mess, function(filterObj , filterIndex) {
          angular.forEach(filterObj, function(value , key) {
              modalService.serverErrorMessage({'text':value});
          })
      })        
  }
 
 
 
  vm.doCheckDetailsFilled = function(isDef)
    {
      if(vm.rsConsignmentInvoiceDetailList.length == 0)
      {
        var params = {"text":"Consignment Invoice  Details are empty."};
        modalService.errorMessage(params);        
        return false;
      }
      return true;
    }


    vm.getJson = function(index, toControl)    //dropdown value display
    {
      if(toControl == 'item')
      {
        if(angular.isDefined(vm.rsCustomerBillDetailList[index].item_id))
        {
            var tmpRecord = $filter('filter')(vm.items, {id: vm.rsCustomerBillDetailList[index].item_id}, true)[0];
            return tmpRecord;   
        }else{
            return {};
        }
      }  
    }

    vm.doRemoveConsignmentItem = function(index) // remove a particular row and cal a value
    {
        vm.rsConsignmentInvoiceDetailListDelete.push(vm.rsConsignmentInvoiceDetailList[index]);
        vm.rsConsignmentInvoiceDetailList.splice(index, 1); 

        if(vm.rsConsignmentInvoiceDetailList.length ==0)
        { 
          vm.do_edit_bill_no = vm.postData.bill_no;
          vm.do_edit_vilassam = vm.postData.vilasam;

          vm.postData.bill_no = null;
          vm.postData.vilasam = null;
          vm.postData.farmer_ledger_id = null;
          vm.postData.farmer_ledger = null;
          vm.postData.place = null;

        }       
        vm.consignmentInvoiceTotalUpdate();  
        vm.doFormat();          
    }

   
    vm.consignmentInvoiceTotalUpdate = function(isDef) // Cal the row value
    {
      vm.postData.total_no = parseFloat(0).toFixed(0);
      vm.postData.total_invoice_nos = parseFloat(0).toFixed(0);
      vm.postData.total_qty = parseFloat(0.00).toFixed(2);
      vm.postData.total_amount = parseFloat(0.00).toFixed(2);
      vm.postData.total_act_qty = parseFloat(0.00).toFixed(2);
      vm.postData.total_act_amount = parseFloat(0.00).toFixed(2);
      vm.postData.total_weight = parseFloat(0.000).toFixed(3);

      for(var i = 0, len = vm.rsConsignmentInvoiceDetailList.length; i < len; i++) 
      {
        var record = vm.rsConsignmentInvoiceDetailList[i];

        var formatValue = helperService.currencyToNumber($filter('number')(record.no));
        record.no =  formatValue.toFixed(0);
        vm.postData.total_no = (parseFloat(vm.postData.total_no)+parseFloat(record.no)).toFixed(0);
 
        formatValue = helperService.currencyToNumber($filter('number')(record.weight));
        record.weight =  formatValue.toFixed(3);
        vm.postData.total_weight = (parseFloat(vm.postData.total_weight)+parseFloat(record.weight)).toFixed(3);

        record.qty =parseFloat(record.qty).toFixed(2);
        vm.postData.total_qty = (parseFloat(vm.postData.total_qty)+parseFloat(record.qty)).toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(record.invoice_nos));
        record.invoice_nos =  formatValue.toFixed(0);
        vm.postData.total_invoice_nos = (parseFloat(vm.postData.total_invoice_nos)+parseFloat(record.invoice_nos)).toFixed(0);
      
        vm.postData.total_act_qty = (parseFloat(vm.postData.total_act_qty)+parseFloat(record.act_qty)).toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(record.rate));
        record.rate =  formatValue.toFixed(2);


        
        if(record.standard_weight ==0)
        { 
          var total_value = parseFloat(record.qty)*parseFloat(record.rate);
          vm.rsConsignmentInvoiceDetailList[i].total = parseFloat(total_value).toFixed(2);
        }
        else
        {
          var rate = (parseFloat(record.rate)/parseFloat(record.item_standard_weight)).toFixed(2);
          var total_value = parseFloat(record.qty)*parseFloat(rate);
          vm.rsConsignmentInvoiceDetailList[i].total = parseFloat(total_value).toFixed(2);
        }
          vm.postData.total_amount = (parseFloat(vm.postData.total_amount)+parseFloat(total_value)).toFixed(2);

      

       
        vm.postData.total_act_amount = (parseFloat(vm.postData.total_act_amount)+parseFloat(record.act_total)).toFixed(2);

      } 
      vm.expenseTotalUpdate();
      vm.doFormat();       
    }

    vm.expenseTotalUpdate = function(isDef)
    {
      vm.postData.total_expenses_amount = parseFloat(0.00).toFixed(2);

      for(var i = 0, len = vm.rsExpensesDetailList.length; i < len; i++) 
      {
        var record = vm.rsExpensesDetailList[i];

        if(angular.isDefined(record.commission) && record.farmer_bill_generated ==1 && record.ledger_id == $rootScope.commission_account_id)
        {
            var calcValue = (parseFloat(vm.postData.total_amount) *  parseFloat(record.commission) / 100).toFixed(2);
            record.amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);
        }
        var formatValue = helperService.currencyToNumber($filter('number')(record.amount));
        record.amount =  formatValue.toFixed(2);

        vm.postData.total_expenses_amount = (parseFloat(vm.postData.total_expenses_amount)+parseFloat(record.amount)).toFixed(2);

      } 
       
       
      vm.doFormat();       
    }

   vm.doFormat = function ()  // format value
   {
 

    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_expenses_amount));
    vm.postData.total_expenses_amount =  formatValue.toFixed(2);

 
    var calcAmount = ((parseFloat(vm.postData.total_amount)  - parseFloat(vm.postData.total_expenses_amount))).toFixed(2);
    vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcAmount)).toFixed(2);    

  } 

  vm.setSelectedRow = function(record){
    vm.idSelectedRow = record.id;
    vm.selectedRecord = record;
  } 

  vm.AddNewModule = function(toControl)
  {
    vm.addModule = toControl;
    var params = {};

    if(vm.addModule == 'customer')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'customer', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 3}};
      
    }

    modalService.windowNormal("lg", params, vm.successCallbackAddNewModule, vm.errorCallbackAddNewModule);

  }

  
  vm.successCallbackAddNewModule = function(response)
  {
      if(vm.addModule == 'customer')
      {
        vm.customers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.customer_ledger = $filter('filter')(vm.customers, {id: response.rs.id}, true)[0];
      }
          
  }

  vm.errorCallbackAddNewModule = function(response)
  {
    //noop      
  }

  vm.setSelectedRow = function(record,index){
    vm.idSelectedRow = record.id;
    vm.selectedRecord = record;
    vm.allow_edit_delete = (record.sale_id >0)?false:true;
  }

  vm.addModuleSale = function(fromAction)
  {
    
    vm.fromAction = fromAction;
    vm.current_index = -1;
    if(fromAction == 0)    {
      
    } else{      
      vm.current_index = vm.rsCustomerBillDetailList.indexOf(vm.selectedRecord);
    }
    var params = {};
   
 
    params = {"url":"transaction/customer_bill/detail_page.html", "controller":"CustomerBillDetailAddEditCtrl", "formParams":{"id":0,"fromAction": fromAction, "customer": vm.postData.farmer_ledger, "from": vm.from, "customer_detail_list": vm.rsCustomerBillDetailList[vm.current_index], "selected_record":vm.selectedRecord,
                              "current_index": vm.current_index, "view_mode": vm.view_mode, "bill_type" : vm.postData.bill_type, }};

    modalService.windowNormal("lg", params, vm.successCallbackAddModule, vm.errorCallbackAddModule);
  }

  vm.successCallbackAddModule = function(response)
  {
    /*response.customer_name = response.customer_ledger.name;*/
    response.item_name = response.item.name;

    /*response.customer_ledger_id = response.customer_ledger.id;*/
    response.item_id = response.item.id;

    if(vm.fromAction == 0)
       vm.rsCustomerBillDetailList.push(response);
    else
      vm.rsCustomerBillDetailList.splice(vm.current_index, 1, response);

 
      vm.customerTotalUpdate();  
      vm.doFormat();
  }

  //*** Expenss Form Actions Method Start Here
  vm.setExpensesSelectedRow = function(record){
    vm.idSelectedExpensesRow = record.id;
    vm.selectedExpensesRecord = record;
  }

  vm.ExpensesresolveParams = function (fromAction)
  {
    /*if(vm.formValidation())
    {*/
      vm.db_operation_expenses = undefined;
      
      vm.current_index_expenses = -1;
      if(fromAction == 0)
      {
        vm.db_operation_expenses = "ADD";
      } else{
        vm.db_operation_expenses = "EDIT";
        vm.current_index_expenses = vm.rsExpensesDetailList.indexOf(vm.selectedExpensesRecord);
      }
      
      var params = {"url":"transaction/consignment_invoice/expense_page.html", "controller":"consignmentInvoiceExpensesAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedExpensesRow, "button":vm.button, "selected_record": angular.copy(vm.selectedExpensesRecord),"current_index": vm.current_index_expenses,"supplier_id":vm.postData.vendor_id,"rate_value":vm.rate_value, "transaction_detail_list": angular.copy(vm.rsExpensesDetailList),'consignment_type':vm.consignment_type,'expenses':vm.expenses}};

      modalService.windowNormal("",params, vm.returnSaveExpensesCompleted, vm.returnSaveExpensesError);
    /*}*/   
  }

  vm.doCreateExpenses = function(){
      vm.ExpensesresolveParams(0);
  }

  vm.checkActionCanDoExpenses = function(){
      //if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
      if(vm.selectedExpensesRecord == undefined){
          return false;
      }
      if(vm.selectedExpensesRecord.farmer_bill_generated ==1)
      {
        var params = {"text":"Farmer Bill Generated Expenses Cannot be Edit."};
        modalService.errorMessage(params);        
        return false;
      }
      return true;
  }

  vm.doEditExpenses = function(){
    if(vm.checkActionCanDoExpenses())
    {

      vm.ExpensesresolveParams(1);
    }
  }

  vm.doDeleteExpenses = function(){
    if(vm.checkActionCanDoExpenses())
    {
      if(vm.selectedExpensesRecord.farmer_bill_generated ==1)
      {
        var params = {"text":"Farmer Bill Generated Expenses Cannot be Delete."};
        modalService.errorMessage(params);        
        return false;
      }

      vm.current_index_expenses = vm.rsExpensesDetailList.indexOf(vm.selectedExpensesRecord);
      var r = confirm("Are you sure want to delete the record?");
      if (r == true) {
        vm.rsExpensesDetailListDelete.push(vm.rsExpensesDetailList[vm.current_index_expenses]);

        vm.rsExpensesDetailList.splice(vm.current_index_expenses, 1);    
        vm.expenseTotalUpdate();  
        vm.doFormat();      
      }      
    }
  }
  
  vm.returnSaveExpensesCompleted = function (response) {
    if(vm.current_index_expenses == -1)
    {   
         //vm.files.push(response.file);
         vm.rsExpensesDetailList.push(response);
    } else if(vm.current_index_expenses != -1){

        vm.rsExpensesDetailList[vm.current_index_expenses] = response;
        //vm.files[vm.current_index_expenses] = response.file;
    }

    if(vm.db_operation_expenses == 'ADD' && $rootScope.continuous_add  ==1)
    {
        vm.doCreateExpenses(0);
    }


    vm.expenseTotalUpdate();
    vm.doFormat();

  }

  vm.returnSaveExpensesError = function () {
    vm.db_operation_expenses = undefined;
  }

  vm.doGetConsignmentDetails = function () {

     if(vm.rsConsignmentInvoiceDetailList.length ==0)
     {
       var params = {"url":"transaction/consignment_invoice/consignment_detail.html", "controller":"consignmentDetailAddEditCtrl", "formParams":{'consignment_invoices':vm.consignment_invoices, 'edit_vilasam':angular.isDefined( vm.do_edit_vilassam) ?  vm.do_edit_vilassam : null, 'edit_bill_no' :angular.isDefined( vm.do_edit_bill_no) ?  vm.do_edit_bill_no : null}};
 

       modalService.windowNormal("lg",params, vm.returnConsignmentSaveCompleted, vm.returnConsignmentError);
     }
     else
     {
       modalService.errorMessage({"text":"Consignment invoice  should be for only one Consignment bill"});
       return false;
     }
  }

  vm.returnConsignmentSaveCompleted = function (response) {

      var data = response;

      var params = {"url":"transaction/consignment_invoice/detail_page.html", "controller":"consignmentInvoiceDetailAddEditCtrl", "formParams":{data}};

      modalService.windowNormal("lg",params, vm.returnConsignmentInvoiceSaveCompleted, vm.returnConsignmentInvoiceError);
  }

  vm.returnConsignmentError = function () {
    vm.db_operation_expenses = undefined;
  }
 
  vm.returnConsignmentInvoiceSaveCompleted = function (response) {

    for(var i=0;i<response.rsConsignmentInvoiceDetailList.length;i++)
    {
      response.rsConsignmentInvoiceDetailList[i].act_no    = response.total_farmer_no;
      response.rsConsignmentInvoiceDetailList[i].act_weight = response.total_farmer_weight;
      response.rsConsignmentInvoiceDetailList[i].farmer_bill_id = response.id;

      vm.rsConsignmentInvoiceDetailList.push(response.rsConsignmentInvoiceDetailList[i]);
    }
     vm.rsExpensesDetailList = response.consignment_expense_details;
     vm.postData.farmer_ledger = response.farmer_ledger;
     vm.postData.farmer_ledger_id = response.farmer_ledger_id;
     vm.postData.place = response.place;
     vm.postData.bill_no = response.id;
     vm.postData.vilasam = response.vilasam;
     vm.postData.farmer_bill_date =response.farmer_bill_date;
     vm.postData.total_farmer_no = response.total_farmer_no;
     vm.postData.total_farmer_weight = response.total_farmer_weight;
     vm.postData.total_farmer_qty = response.total_farmer_qty;
     vm.postData.total_closing_bags = response.total_closing_bags;

     vm.consignmentInvoiceTotalUpdate();
     vm.expenseTotalUpdate();
     vm.doFormat();
  }

  vm.returnConsignmentInvoiceError = function (response) {
  }


}]);
app.controller('consignmentDetailAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", "windowService", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http, windowService)
{
  var vm = this;

  vm.postData = {};

  vm.datepickerOptions = {
    showWeeks : false,
    startingDay : 1
  };

  vm.dateOptions = {
    formatYear : 'yy',
    startingDay : 1
  };

  vm.from = formParams.from;

  vm.route ='farmer_bill';
 
  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.NumberOfRows = 10;
  vm.tableHeight = (vm.NumberOfRows*40)+10;

  vm.edit_bill_no         = formParams.edit_bill_no;
  vm.edit_vilasam         = formParams.edit_vilasam;


  vm.initValues = function(){
      vm.default = 0;
 
      vm.postData.id          = formParams.id;
      vm.consignment_invoices = formParams.consignment_invoices;
 
      vm.rsConsignmentDetailList  = [];
      vm.CurrentPageNumber = 0;
      vm.formTitle ="Consignment Details";
      
      vm.fillEmptyRecords();  
  }

  vm.fillEmptyRecords = function()
  {
      if(vm.NumberOfRows > vm.rsConsignmentDetailList.length){
          var diff = vm.NumberOfRows - vm.rsConsignmentDetailList.length;
          for(var i=0;i<diff;i++) {
            vm.rsConsignmentDetailList.push({'id':-1,'setActive':false});
          }            
      }
  }

  vm.formPostData = function()
  {
      var post_data = {  //prepare payload for request
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,
          'lot_no':angular.isDefined(vm.search) ? vm.search : undefined,
      }
      return post_data;
  }

  vm.doRefresh = function(){
    vm.search = undefined;
    vm.init();
  }

  vm.searchValidation = function(){
      if(!vm.search){
          var params = {"text":"Please enter The Lot No"};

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
           vm.init();
        }   
    }

  vm.pageChanged = function() {    
     vm.currentPage=vm.CurrentPageNumber-1;
     vm.init();
  };


  vm.init = function() {
      blockUI.start();
 
      var post_data = vm.formPostData();
          post_data.id = 0;
          post_data.edit_bill_no = vm.edit_bill_no;
          post_data.edit_vilasam = vm.edit_vilasam;
         
      crudService.GetData(vm.route+'_get_purchase_detail_list', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
    
  }

  vm.doBillNoChange =  function() {

        var post_data = vm.formPostData();

            post_data.id = vm.postData.bill_no.id;
         
      crudService.GetData(vm.route+'_get_purchase_detail_list', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
 
      vm.rsConsignmentDetailList      = response.index;
      vm.totalRecords = response.totalRows;
    
      vm.changedFormData = angular.copy(vm.postData);


    //Set Row First  Record as a default selected
    if(vm.rsConsignmentDetailList.length>0)
    {
      vm.setSelectedRow(vm.rsConsignmentDetailList[0]);
    }else{
        vm.idSelectedRow = undefined;
    }

    if(vm.NumberOfRows > vm.rsConsignmentDetailList.length){
        var diff = vm.NumberOfRows - vm.rsConsignmentDetailList.length;
        for(var i=0;i<diff;i++) {
          vm.rsConsignmentDetailList.push({'id':-1,'setActive':false});
        }            
    }
    
    blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }

   vm.initValues();
   vm.init();

  vm.isFormDirty = function()
  { 
    if(formParams.view_mode != false)
    {
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
      }
    }
      return false;
  }

  vm.doCancel = function(){
      if(vm.isFormDirty())
      {
          var params = "";

          params = {"url":"common/confirm_cancel.html", "controller":"formValidationForCancelCtrl"};

          modalService.windowNormal("", params, vm.returnCancelYes, vm.returnCancelNo);
      }else{
          vm.returnCancelYes();
      }
  }

  vm.returnCancelYes = function(){
    if(angular.isDefined(vm.isContinuousAdd))
    { 
      vm.isContinuousAdd = undefined;
      $uibModalInstance.close("");
    } else { 
      $uibModalInstance.dismiss();
    }    
  }

  vm.returnCancelNo = function(){
 
  }

  //*** Form Table Related Code Start Here
  vm.setSelectedRow = function(record){
      vm.idSelectedRow = record.id;
      vm.selectedRecord = record;
  }
  vm.checkActionCanDo = function(){
      if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
          return false;
      }
      return true;
  }
  //Registration Form Submit
  vm.doAddConsignmentDetailL = function(){

      var post_data = {};
          post_data.id = vm.selectedRecord.id;

      // post_data.consignment_invoice_details = vm.selectedRecord;
      // post_data.farmer_ledger = vm.selectedRecord.farmer_name;
      // post_data.farmer_ledger_id = vm.selectedRecord.farmer_ledger_id;
      // post_data.bill_no          = vm.selectedRecord.id;
      // post_data.place = vm.selectedRecord.place;

      // if(vm.checkActionCanDo())
      // {     
      //     $uibModalInstance.close(post_data);
      // }

      blockUI.start();

     crudService.GetData(vm.route+'_get_expense_detail_list', post_data, vm.expenseDataSuccessCallBack, vm.expenseDataErrorCallBack);
  }

  vm.expenseDataSuccessCallBack = function(response, status){

      var post_data = {};

      post_data.consignment_invoice_details = vm.selectedRecord;
      post_data.consignment_expense_details = response;
      post_data.farmer_ledger = vm.selectedRecord.farmer_name;
      post_data.farmer_ledger_id = vm.selectedRecord.farmer_ledger_id;
      post_data.bill_no          = vm.selectedRecord.id;
      post_data.place = vm.selectedRecord.place;
      post_data.id = vm.selectedRecord.id;
      post_data.vilasam = vm.selectedRecord.vilasam;
      post_data.farmer_bill_date  = vm.selectedRecord.farmer_date;
      post_data.no = vm.selectedRecord.no;
      post_data.weight = vm.selectedRecord.weight;

      if(vm.checkActionCanDo())
      {     
          $uibModalInstance.close(post_data);
      }
    
    blockUI.stop();
  }

  vm.expenseDataErrorCallBack = function(response, status){
      blockUI.stop();
  }

 
}]);
app.controller('consignmentInvoiceDetailAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", "windowService", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http, windowService)
{
  var vm = this;

  vm.postData = {};

  vm.datepickerOptions = {
    showWeeks : false,
    startingDay : 1
  };

  vm.dateOptions = {
    formatYear : 'yy',
    startingDay : 1
  };

  vm.from = formParams.from;

  vm.route ='farmer_bill';
 
  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.NumberOfRows = 10;
  vm.tableHeight = (vm.NumberOfRows*40)+10;

  vm.initValues = function(){
      vm.default = 0;
 
      vm.postData.id                  = formParams.data.id;
      vm.postData.vilasam             = formParams.data.vilasam;
      vm.postData.farmer_ledger       = formParams.data.farmer_ledger;
      vm.postData.farmer_ledger_id    = formParams.data.farmer_ledger_id;
      vm.postData.place               = formParams.data.place;
      vm.postData.vilasam             = formParams.data.vilasam;
      vm.postData.farmer_bill_date    = formParams.data.farmer_bill_date;
      vm.postData.total_farmer_no     = formParams.data.no;
      vm.postData.total_farmer_weight = formParams.data.weight;
      vm.postData.total_farmer_qty    =  parseFloat(formParams.data.weight).toFixed(2);
      vm.rsConsignmentInvoiceDetailList  = [];
      vm.rsExpenseDetailList  = formParams.data.consignment_expense_details;
      vm.formTitle ="Consignment Details";

    vm.init();
 
  }

  vm.init = function() {
      blockUI.start();
 
      var post_data = {};
          post_data.vilasam =  vm.postData.vilasam;
         
      crudService.GetData(vm.route+'_get_sales_detail_list', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
    
  }
 
  vm.dataSuccessCallBack = function(response, status){
 
      vm.rsConsignmentInvoiceDetailList    = response.index;

      for(var i=0;i<vm.rsConsignmentInvoiceDetailList.length;i++)
      {
        var record = vm.rsConsignmentInvoiceDetailList[i];

        record.act_qty = record.qty;
        record.act_rate = record.rate;

        if(record.standard_weight ==0)
             record.act_total = parseFloat(record.rate * record.qty).toFixed(2);
        else
        {
           var rate = (parseFloat(record.rate)/parseFloat(record.item_standard_weight)).toFixed(2);

           record.act_total = parseFloat(rate * record.qty).toFixed(2);
        }
      }

      vm.postData.total_sales_no    = response.totalValues.total_sales_no;
      vm.postData.total_sales_qty   = response.totalValues.total_sales_qty;
      vm.postData.total_sales_amount   = response.totalValues.total_sales_amount;

      vm.postData.total_closing_bags = vm.postData.total_farmer_no - vm.postData.total_sales_no;
     
      vm.changedFormData = angular.copy(vm.postData);    
      
      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }

   vm.initValues();
 

  vm.isFormDirty = function()
  { 
    if(formParams.view_mode != false)
    {
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
      }
    }
      return false;
  }

  vm.doCancel = function(){
      if(vm.isFormDirty())
      {
          var params = "";

          params = {"url":"common/confirm_cancel.html", "controller":"formValidationForCancelCtrl"};

          modalService.windowNormal("", params, vm.returnCancelYes, vm.returnCancelNo);
      }else{
          vm.returnCancelYes();
      }
  }

  vm.returnCancelYes = function(){
    if(angular.isDefined(vm.isContinuousAdd))
    { 
      vm.isContinuousAdd = undefined;
      $uibModalInstance.close("");
    } else { 
      $uibModalInstance.dismiss();
    }    
  }

  vm.returnCancelNo = function(){
 
  }

  //Registration Form Submit
  vm.doAddConsignmentDetailL = function(){
 
      var post_data = vm.postData;
          post_data.rsConsignmentInvoiceDetailList = vm.rsConsignmentInvoiceDetailList;
          post_data.consignment_expense_details = vm.rsExpenseDetailList;
 
          $uibModalInstance.close(post_data);
  }
 
}]);
app.controller('consignmentInvoiceExpensesAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI",  "$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,  $http)
{
  var vm = this;
 

  vm.postData = {};

  // vm.item_group = $rootScope.item;

  // vm.item = $rootScope.item_group;

 // vm.allowedExtension = ".pdf";

  vm.transaction_detail_list = formParams.transaction_detail_list;

//  vm.consignment_type =formParams.consignment_type;


  // vm.payment_in_type = formParams.payment_in_type

  // vm.products       = formParams.products;
  // vm.item_groups = formParams.item_groups;
  // vm.lots        = formParams.lots;
  // vm.designs     = formParams.designs;
  // vm.makes       = formParams.makes;
  // vm.taxes       = formParams.taxes;

  if(vm.payment_in_type == 1)
  {
    vm.rate_value = 0.00;
  } else {
    vm.rate_value = formParams.rate_value;
  }
 
 

  vm.setRecord = function()
  {
    if(formParams.current_index != -1)
    {
      // vm.postData.item_group_id   = vm.postData.item_group_id;
      // vm.postData.item_group      = $filter('filter')(vm.item_groups, {id: vm.postData.item_group_id}, true)[0];
      
      // if(vm.postData.item_group_id){
      //   vm.doItemGroupChange();  
      // }
      
      // vm.postData.product_id = vm.postData.product_id;
      // vm.postData.product = $filter('filter')(vm.products, {id: vm.postData.item_id}, true)[0];
      
      //vm.doItemChange();
      // vm.postData.design_id = vm.postData.design_id;
      // vm.postData.design = $filter('filter')(vm.designs, {id: vm.postData.design_id}, true)[0];

      // vm.postData.make_id = vm.postData.make_id;
      // vm.postData.make = $filter('filter')(vm.makes, {id: vm.postData.make_id}, true)[0];

      // vm.postData.lot_id = vm.postData.lot_id;
      // //vm.postData.lot = vm.postData.lot_name;
      // vm.postData.lot = $filter('filter')(vm.lots, {id: vm.postData.lot_id}, true)[0];

      // vm.postData.tax_id = vm.postData.tax_id;
      // vm.postData.tax = $filter('filter')(vm.taxes, {id: vm.postData.tax_id}, true)[0];

    }
  }

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id  = formParams.id;
      vm.button       = formParams.button;
      vm.expenses     = formParams.expenses;
      if(formParams.current_index == -1)
      {
        //vm.postData.rate = vm.rate_value;

        // vm.postData.tax = $filter('filter')(vm.taxes, {is_default: 1}, true)[0];

        // if(vm.postData.tax == undefined)
        // {
        //   vm.postData.tax = $filter('filter')(vm.taxes, {id: 1}, true)[0];
        // }
        // vm.postData.tax_perc = vm.postData.tax.perc;
      } 
      else if(formParams.current_index != -1)
      {
        vm.transaction_detail_list.splice(formParams.current_index, 1);

        vm.postData = formParams.selected_record;
 

        vm.postData.ledger = $filter('filter')(vm.expenses, {id:  vm.postData.ledger_id}, true)[0];


        vm.setRecord();
      }

      vm.formTitle = (formParams.current_index == -1) ? "Add Expenses Detail" : "Edit Expenses Detail";

     // if(formParams.selected_record !=undefined){

     //  vm.visible_file = formParams.selected_record.file_path ;

     //  var sampleString = vm.visible_file;
     //  sampleString = sampleString.substring(sampleString.lastIndexOf("/") + 1); 
      
     //  vm.file_name =  sampleString;
 
     // }   
     // else
     //  vm.visible_file = "";

      

      if(vm.button == false)
      {
        vm.formTitle = " View Expenses Detail";
      }
      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
  }

  vm.initValues();

  vm.getLedger = function(val,leder_type) {        
      if(val.length>=2){
        if(leder_type == 4)vm.noExpense = false;
        if(leder_type == 3)vm.noCustomers = false;
        return $http.post('../api/ledger_get', {          
            ledger_name: val,
            leder_type_id:leder_type,          
        }).then(function(response){          
          if(response.data.length <= 0){
            if(leder_type == 4)vm.noExpense = true;
            if(leder_type == 3)vm.noCustomers = true;
          }
          return response.data.map(function(item){                
            return item;
          });
        });
      }
      else{
        if(leder_type == 4)vm.noExpense = false;
        if(leder_type == 3)vm.noCustomers = false;
      }
  };

  vm.doChangeExpenses = function() //get farmer based data
  {
     vm.postData.ledger_name = vm.postData.ledger.name;
     vm.postData.ledger_id   = vm.postData.ledger.id;
  }
 
  vm.files = [];
 
   $scope.fileSelected = function (e){ 

    $scope.$apply(function () {
         vm.files = e.files[0];     
  
    });
  }; 

  vm.isFormDirty = function()
  { 
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
      }
      return false;
  }

  vm.doCancel = function(){
      /*if(vm.isFormDirty())
      {
          var params = "";

          params = {"url":"common/confirm_cancel.html", "controller":"formValidationForCancelCtrl"};

          modalService.windowNormal("", params, vm.returnCancelYes, vm.returnCancelNo);
      }else{*/
          vm.returnCancelYes();
      /*}*/
  }

  vm.returnCancelYes = function(){
      $uibModalInstance.dismiss();
  }

  vm.returnCancelNo = function(){
      //Noop dont do any action here.
      //$modalInstance.close();
  }

  //This method uses for form validation
  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      //Text Boxes Validation
      if(vm.postData.ledger_name == undefined) vm.postData.errors.ledger_name = 1;
      if(vm.postData.amount == undefined) vm.postData.errors.amount = 1;
 
      var isErrorFound = Object.keys(vm.postData.errors).length;
      if (isErrorFound >0){
          var params = {"text":"Please fill the required field(s)"};
          //var params = {"text":$filter('translate')('modules.common.error_message.FILL_REQUIRED_FIELDS')};

          //This is toaster error message from modal service.
          modalService.errorMessage(params);

          return false;
      }
      return true;
  }

  vm.doCheckDetailsFilled = function()
  {
    if(parseFloat(vm.postData.amount) <= 0)
    {
      var params = {"text":"Amount should be greater than zero"};
      modalService.errorMessage(params);        
      return false;
    }

    // if(parseFloat(vm.postData.touch) <= 0)
    // {
    //   var params = {"text":"Please enter the touch and try again."};
    //   modalService.errorMessage(params);        
    //   return false;
    // }    
    return true;
  }

  vm.doCheckDuplication = function()
  {    
    var rs =  $filter('filter')(vm.transaction_detail_list, {ledger_id: parseInt(vm.postData.ledger_id)}, true)[0];
    if(angular.isDefined(rs))
    {
      modalService.errorMessage({"text":"Record already exist."});
      return true;
    }
    return false;
  }

  vm.pushRecord = function()
  {
    vm.postData.ledger_id = vm.postData.ledger_id;
    vm.postData.ledger_name = vm.postData.ledger_name;
    vm.postData.amount      = vm.postData.amount;
    vm.postData.exp_bags    = vm.postData.exp_bags;
    vm.postData.no_of_bags  = vm.postData.no_of_bags;
    vm.postData.add_or_less = vm.postData.add_or_less;
    //vm.postData.file  =  vm.files;
  }

  vm.doSave = function(){

    // if(vm.checkPercentage(vm.postData)){
    
      if(vm.formValidation())
      {
        if(vm.doCheckDetailsFilled() == false) return false;

        //if(vm.doCheckDuplication()) return false;
        vm.pushRecord();

        $uibModalInstance.close(vm.postData);
      }
    // }

    
  }

  vm.doShowLedgerList = function(toControl){
      vm.toControl = toControl;

      var params = {"account_type_id":4};
      
      modalService.doShowLedgerList(params, vm.ledgerSuccessCallBack, vm.generalErrorCallBack);
  }

  vm.ledgerSuccessCallBack = function (response) {
    vm.postData.ledger_id   = response.id;
    vm.postData.ledger_name = response.name;
  }

  vm.generalErrorCallBack = function (response) {
  }

  vm.doFormat = function () 
  {

      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.amount));
      vm.postData.amount =  formatValue.toFixed(2);

  }   

  vm.doAddModules = function(toControl)
  {
    vm.addModule = toControl;
    var params = {};
    if(vm.addModule == 'ledger')
    {

      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'tag', "id": 0, "set_value":1, "data":angular.copy(vm.postData), "ledger_type_id":15 }};
      modalService.windowNormal("lg", params, vm.successCallbackAddModule, vm.errorCallbackAddModule);
    }

  }

  vm.successCallbackAddModule = function(response)
  { 
    if(vm.addModule == 'ledger')
    {
      vm.postData.ledger_id = response.rs.id;
      vm.postData.ledger_name = response.rs.name;
    }
  }

  vm.errorCallbackAddModule = function(response)
  {
    //noop      
  }  

}]);

app.controller('ConsignmentBillPrintCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  
  var vm = this;
  vm.route = "customer_bill";

  vm.postData = {};

  vm.select_row = formParams.id;

  vm.print_type = formParams.print_data;

  vm.post_value = formParams.post_value;


  vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Print Options";     

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
  }

  vm.setSelectedRow = function(record){
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
    }

  vm.initValues();

  vm.selectBillGroup = function(id)
  {
    vm.idSelectedRow = id;
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }
  vm.postData.print_option = 0;

  vm.doPrint = function()
    {
       if(vm.print_type == 1)
       {
          var post_data = {"id": vm.select_row, "print_option": vm.postData.print_option,"print_type": "print"};
    
          crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);          
       }
       else
       {
          var post_data = vm.post_value;

          post_data.type = {"print_type": "bulk_print","print_option": vm.postData.print_option,};  
          
          crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);          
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
      $uibModalInstance.close(vm.postData); 
    }

}]);

