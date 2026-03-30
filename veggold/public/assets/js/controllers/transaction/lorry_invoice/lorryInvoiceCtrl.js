'use strict';
app.controller('lorryInvoiceCtrl', ["$rootScope", "$scope", "$state", "$stateParams", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $stateParams, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "lorry_invoice";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'lorry_invoices.id', type:'int', name:"Bill No"},
    {id:2, field:'lorry_invoices.invoice_date', type:'date', name:"Date"},
    {id:3, field:'lorry_invoices.name', type:'str', name:"Driver Name"},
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
        var params = {"url":"transaction/lorry_invoice/page.html", "controller":"lorryInvoicesAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode, "continuous_add_date" : vm.continuous_add_date}};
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
      if(vm.continuous_add == 1)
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

  vm.doPrint = function(){
   
    if(vm.selectedRecord)
    {
      var params = {"url":"transaction/lorry_invoice/print_page.html", "controller":"lorryInvoicePrintCtrl", "formParams":{"id": vm.idSelectedRow, "selectedRecord":vm.selectedRecord, "print_data": vm.print_value}};
      modalService.windowNormal("sm", params, vm.returnCompleted, vm.returnError);
    }
  }


 
    vm.doPrintOption = function (val, bulk_print=0){
      vm.print_value = val;
      if(vm.print_value == 1 && bulk_print == 0)
      {
        if(angular.isDefined(vm.totalRecords))  
        {      
          if(parseFloat(vm.totalRecords) > 0)  
          {          
            var params = {"url":"transaction/lorry_invoice/print_page.html", "controller":"lorryInvoicePrintCtrl", "formParams":{"id": vm.idSelectedRow, "print_data": vm.print_value}};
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
                var params = {"url":"transaction/lorry_invoice/print_page.html", "controller":"lorryInvoicePrintCtrl", "formParams":{"post_value": post_data, "print_data": vm.print_value}};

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
      var params = {"url":"enquiry/lorry_invoice/filter_page.html", "controller":"lorryInvoiceFilterPageCtrl", 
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

app.controller('lorryInvoicesAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,  $http)
{
  var vm = this;
  vm.route = "lorry_invoice";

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

  vm.getLedger = function(val,leder_type) {        
      if(val.length>=2){
        if(leder_type == 10)vm.noAgents = false;
        if(leder_type == 11)vm.noLorryNo = false;
        if(leder_type == 12)vm.noDrivers = false;
        return $http.post('../api/ledger_get', {          
            ledger_name: val,
            leder_type_id:leder_type,          
        }).then(function(response){          
          if(response.data.length <= 0){
            if(leder_type == 10)vm.noAgents = true;
            if(leder_type == 11)vm.noLorryNo = true;
            if(leder_type == 12)vm.noDrivers = true;
          }
          return response.data.map(function(item){                
            return item;
          });
        });
      }
      else{
        if(leder_type == 10)vm.noAgents = false;
        if(leder_type == 11)vm.noLorryNo = false;
        if(leder_type == 12)vm.noDrivers = false;
      }
  };

  vm.doClearAgent = function()
  {
    vm.postData.agent = undefined;

  }
  vm.doClearLorryNo = function()
  {
    vm.postData.lorry = undefined;

  }
  vm.doClearDriver = function()
  {
    vm.postData.driver = undefined;

  }

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Lorry Invoice" : "Edit Lorry Invoice";
      
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Lorry Invoice";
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
      vm.agents   = response.agents;
      vm.drivers  = response.drivers;
      vm.lorryNumbers = response.lorryNumbers;
      vm.suppliers  = response.suppliers;

      vm.expenses = response.expenses;

      vm.delete_parameters  = response.delete_parameters;

      vm.rsCustomerLorryInvoiceDetailList = response.customer_lorry_invoice_details; 
      vm.rsSupplierLorryInvoiceDetailList = response.supplier_lorry_invoice_details; 
 
      vm.rsCustomerLorryInvoiceDetailListDelete = [];
      vm.rsSupplierLorryInvoiceDetailListDelete = [];
 

      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;

          vm.postData.agent      = $filter('filter')(vm.agents, {id: response.data.agent_id}, true)[0];
          vm.postData.driver      = $filter('filter')(vm.drivers, {id: response.data.driver_id}, true)[0];
          vm.postData.lorry      = $filter('filter')(vm.lorryNumbers, {id: response.data.lorry_id}, true)[0];
          
        vm.customerInvoiceTotalUpdate();
        vm.supplierInvoiceTotalUpdate();
                       
      }else{        
 
          vm.postData.invoice_date = new Date();

          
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
      vm.invoice_date = vm.postData.invoice_date;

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
      
      if(vm.postData.invoice_date == undefined) vm.postData.errors.invoice_date = 1;
      if(!vm.postData.agent) vm.postData.errors.agent = 1;
      if(!vm.postData.lorry) vm.postData.errors.lorry = 1;
      if(!vm.postData.driver) vm.postData.errors.driver = 1;
                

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

        post_data.customer_lorry_invoice_detail_list = vm.rsCustomerLorryInvoiceDetailList;
        post_data.customer_lorry_invoice_detail_list_delete = angular.isDefined(vm.rsCustomerLorryInvoiceDetailListDelete) ? vm.rsCustomerLorryInvoiceDetailListDelete : [];

        post_data.supplier_lorry_invoice_detail_list = vm.rsSupplierLorryInvoiceDetailList;
        post_data.supplier_lorry_invoice_detail_list_delete = angular.isDefined(vm.rsSupplierLorryInvoiceDetailListDelete) ? vm.rsSupplierLorryInvoiceDetailListDelete : [];
 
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
      if(vm.rsCustomerLorryInvoiceDetailList.length == 0 && vm.rsSupplierLorryInvoiceDetailList.length == 0)
      {
        var params = {"text":"Lorry Invoice  Details are empty."};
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

   
    vm.customerInvoiceTotalUpdate = function(isDef) // Cal the row value
    {
      vm.postData.customer_total_lemon = 0;
      vm.postData.customer_total_thar  = 0;
      vm.postData.customer_total_box   = 0;
      vm.postData.customer_total_bo    = 0;
      vm.postData.customer_total_full  = 0;
      vm.postData.customer_total_half  = 0;
      vm.postData.customer_total_amount  = parseFloat(0).toFixed(2);

      for(var i = 0, len = vm.rsCustomerLorryInvoiceDetailList.length; i < len; i++) 
      {
        var record = vm.rsCustomerLorryInvoiceDetailList[i];

        var formatValue = helperService.currencyToNumber($filter('number')(record.lemon));
        record.lemon =  formatValue.toFixed(0);
        vm.postData.customer_total_lemon = (parseFloat(vm.postData.customer_total_lemon)+parseFloat(record.lemon)).toFixed(0);
 
        formatValue = helperService.currencyToNumber($filter('number')(record.thar));
        record.thar =  formatValue.toFixed(0);
        vm.postData.customer_total_thar = (parseFloat(vm.postData.customer_total_thar)+parseFloat(record.thar)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.box));
        record.box =  formatValue.toFixed(0);
        vm.postData.customer_total_box = (parseFloat(vm.postData.customer_total_box)+parseFloat(record.box)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.bo));
        record.bo =  formatValue.toFixed(0);
        vm.postData.customer_total_bo = (parseFloat(vm.postData.customer_total_bo)+parseFloat(record.bo)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.full));
        record.full =  formatValue.toFixed(0);
        vm.postData.customer_total_full = (parseFloat(vm.postData.customer_total_full)+parseFloat(record.full)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.half));
        record.half =  formatValue.toFixed(0);
        vm.postData.customer_total_half = (parseFloat(vm.postData.customer_total_half)+parseFloat(record.half)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.total_amount));
        record.total_amount =  formatValue.toFixed(2);
        vm.postData.customer_total_amount = (parseFloat(vm.postData.customer_total_amount)+parseFloat(record.total_amount)).toFixed(2);
 
      } 
      vm.doFormat();       
    }

    vm.supplierInvoiceTotalUpdate = function(isDef) // Cal the row value
    {
      vm.postData.supplier_total_lemon = 0;
      vm.postData.supplier_total_thar  = 0;
      vm.postData.supplier_total_box   = 0;
      vm.postData.supplier_total_bo    = 0;
      vm.postData.supplier_total_full  = 0;
      vm.postData.supplier_total_half  = 0;
      vm.postData.supplier_total_amount  = parseFloat(0).toFixed(2);

      for(var i = 0, len = vm.rsSupplierLorryInvoiceDetailList.length; i < len; i++) 
      {
        var record = vm.rsSupplierLorryInvoiceDetailList[i];

        var formatValue = helperService.currencyToNumber($filter('number')(record.lemon));
        record.lemon =  formatValue.toFixed(0);
        vm.postData.supplier_total_lemon = (parseFloat(vm.postData.supplier_total_lemon)+parseFloat(record.lemon)).toFixed(0);
 
        formatValue = helperService.currencyToNumber($filter('number')(record.thar));
        record.thar =  formatValue.toFixed(0);
        vm.postData.supplier_total_thar = (parseFloat(vm.postData.supplier_total_thar)+parseFloat(record.thar)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.box));
        record.box =  formatValue.toFixed(0);
        vm.postData.supplier_total_box = (parseFloat(vm.postData.supplier_total_box)+parseFloat(record.box)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.bo));
        record.bo =  formatValue.toFixed(0);
        vm.postData.supplier_total_bo = (parseFloat(vm.postData.supplier_total_bo)+parseFloat(record.bo)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.full));
        record.full =  formatValue.toFixed(0);
        vm.postData.supplier_total_full = (parseFloat(vm.postData.supplier_total_full)+parseFloat(record.full)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.half));
        record.half =  formatValue.toFixed(0);
        vm.postData.supplier_total_half = (parseFloat(vm.postData.supplier_total_half)+parseFloat(record.half)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.total_amount));
        record.total_amount =  formatValue.toFixed(2);
        vm.postData.supplier_total_amount = (parseFloat(vm.postData.supplier_total_amount)+parseFloat(record.total_amount)).toFixed(2);
 
      } 
      vm.doFormat();       
    }

 
   vm.doFormat = function ()  // format value
   {
 

    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.supplier_total_amount));
    vm.postData.supplier_total_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.customer_total_amount));
    vm.postData.customer_total_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.cooly));
    vm.postData.cooly =  formatValue.toFixed(2);
 
    var calcAmount = ((parseFloat(vm.postData.supplier_total_amount) + parseFloat(vm.postData.customer_total_amount) + parseFloat(vm.postData.cooly))).toFixed(2);
    vm.postData.total_nett_amount = helperService.currencyToNumber($filter('number')(calcAmount)).toFixed(2);    

  } 

  vm.setCustomerSelectedRow = function(record){
    vm.idCustomerSelectedRow  = record.id;
    vm.customerSelectedRecord = record;
  } 

  vm.setSupplierSelectedRow = function(record){
    vm.idSupplierSelectedRow  = record.id;
    vm.supplierSelectedRecord = record;
  } 

  vm.AddNewModule = function(toControl)
  {
    vm.addModule = toControl;
    var params = {};

    if(vm.addModule == 'agent')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'agent', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 10}};
      
    }
    if(vm.addModule == 'driver')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'driver', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 12}};
      
    }
    if(vm.addModule == 'lorry_no')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'lorry_no', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 11}};
      
    }

    modalService.windowNormal("lg", params, vm.successCallbackAddNewModule, vm.errorCallbackAddNewModule);

  }

  
  vm.successCallbackAddNewModule = function(response)
  {
      if(vm.addModule == 'agent')
      {
        vm.agents.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.agent = $filter('filter')(vm.agents, {id: response.rs.id}, true)[0];
      }
      if(vm.addModule == 'driver')
      {
        vm.drivers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.driver = $filter('filter')(vm.drivers, {id: response.rs.id}, true)[0];
      }
      
      if(vm.addModule == 'lorry_no')
      {
        vm.lorryNumbers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.lorry = $filter('filter')(vm.lorryNumbers, {id: response.rs.id}, true)[0];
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

  vm.doAddCustomerInvoiceDetails = function()
  {
    
    var params = {};
 
    params = {"url":"transaction/lorry_invoice/detail_page.html", "controller":"customerLorryInvoiceDetailAddEditCtrl", "formParams":{"id":0, "date": vm.postData.invoice_date, "customer_lorry_invoice_details": vm.rsCustomerLorryInvoiceDetailList }};

    modalService.windowNormal("lg", params, vm.successCallbackAddModule, vm.errorCallbackAddModule);
  }

  vm.successCallbackAddModule = function(response)
  {
    vm.rsCustomerLorryInvoiceDetailList.push(response);
  
    vm.customerInvoiceTotalUpdate();  
    vm.doFormat();
  }
  vm.errorCallbackAddModule = function(response)
  {
  }
  vm.doChangeInvoiceDetails = function()
  {
    if(vm.invoice_date != vm.postData.invoice_date)
    {
      vm.rsCustomerLorryInvoiceDetailList =[];
      vm.rsSupplierLorryInvoiceDetailList =[];
      vm.rsCustomerLorryInvoiceDetailListDelete =[];
      vm.rsSupplierLorryInvoiceDetailListDelete =[];
    }

    vm.customerInvoiceTotalUpdate();
    vm.supplierInvoiceTotalUpdate();

  }

  vm.doCheckExistingValidForSupplierInvoice = function ()
  {
      for(var i = 0, len = vm.rsSupplierLorryInvoiceDetailList.length; i < len; i++) 
      {
          var record = vm.rsSupplierLorryInvoiceDetailList[i];

          if (record.supplier == []  || record.supplier == undefined || record.supplier == "") 
          {
            var params = {"text":"Please Enter Supplier Name."};
            modalService.errorMessage(params);
            return false;
          }
      }       

      return true;
  }

  vm.doAddSupplierLorryInvoice = function()
  {
    if(!vm.doCheckExistingValidForSupplierInvoice()) return false;

    var tmpRecord =[];
    
    var newRow = {  supplier:tmpRecord,
                    supplier_id:0,
                    lemon: 0,
                    thar: 0,
                    box: 0,
                    bo: 0,
                    full: 0,
                    half: 0,
                    total_amount: parseFloat(0).toFixed(2),
                   
                  };
        
    vm.rsSupplierLorryInvoiceDetailList.push(newRow);
  }
  vm.doRemoveCustomerLorryInvoice = function(index)
  {

    vm.rsCustomerLorryInvoiceDetailListDelete.push(vm.rsCustomerLorryInvoiceDetailList[index]);
    vm.rsCustomerLorryInvoiceDetailList.splice(index, 1);

    vm.customerInvoiceTotalUpdate();  
    vm.doFormat();
  }

  vm.doRemoveSupplierLorryInvoice = function(index)
  {
    vm.rsSupplierLorryInvoiceDetailListDelete.push(vm.rsSupplierLorryInvoiceDetailList[index]);
    vm.rsSupplierLorryInvoiceDetailList.splice(index, 1);

    vm.supplierInvoiceTotalUpdate();  
    vm.doFormat();
  }


  vm.getJson = function(index)
  {
 
      if(angular.isDefined(vm.rsSupplierLorryInvoiceDetailList[index].supplier_id))
      {
        var tmpRecord = $filter('filter')(vm.suppliers, {id: vm.rsSupplierLorryInvoiceDetailList[index].supplier_id}, true)[0];

        vm.rsSupplierLorryInvoiceDetailList[index].supplier = $filter('filter')(vm.suppliers, {id: vm.rsSupplierLorryInvoiceDetailList[index].supplier_id}, true)[0];
         
      }
      else{
            return {};
        }
 
 console.log( vm.rsSupplierLorryInvoiceDetailList);
  }
  // vm.updateJson = function(index)
  // {
 
  //     vm.rsTransactionDetailList[index].supplier_id = vm.rsTransactionDetailList[index].supplier.id;
  // }

  console.log('hi');


}]);
app.controller('customerLorryInvoiceDetailAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", "windowService", 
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

  vm.route ='lorry_invoice';
 
  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.date = moment(new Date(formParams.date)).format("YYYY-MM-DD");
 
   vm.initValues = function(){
      vm.default = 0;
 
      vm.postData.id          = formParams.id;
      vm.ExistingList = formParams.customer_lorry_invoice_details;
 
      vm.rsCustomerCoverNoteDetailList  = [];
      vm.CurrentPageNumber = 0;
      vm.formTitle ="Customer Lorry Invoice Details";
      
  }

  

  vm.init = function() {
      blockUI.start();
 
      var post_data = {};
          post_data.date = vm.date;
 
      crudService.GetData('customer_cover_note_detail_list', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
    
  }
 
  vm.dataSuccessCallBack = function(response, status){
 
      vm.rsCustomerCoverNoteDetailList      = response;

      if(vm.ExistingList.length >0)
      {
        for(var i=0;i<vm.ExistingList.length;i++)
        {
          var rec =  $filter('filter')(vm.rsCustomerCoverNoteDetailList, {customer_id: vm.ExistingList[i].customer_id}, true)[0];

          var idx = vm.rsCustomerCoverNoteDetailList.indexOf(rec);
          if(idx != -1)
          {
            vm.rsCustomerCoverNoteDetailList.splice(idx, 1);
          }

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
  vm.doAddCustomerLorryInvoiceDetailL = function(){
      if(vm.checkActionCanDo())
      {     
          $uibModalInstance.close(vm.selectedRecord);
      } 
  }

   

 
}]);
 app.controller('lorryInvoicePrintCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  
  var vm = this;
  vm.route = "lorry_invoice";

  vm.postData = {};

  vm.select_row = formParams.id;

  vm.print_type = formParams.print_data;

  vm.post_value = formParams.post_value;

  vm.selectedRecord = formParams.selectedRecord;

  vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Print Options";  

      vm.postData.print_type = 1;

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


    vm.doPrint = function()
    {
    
          var post_data = {"id": vm.select_row, 'invoice_date': vm.selectedRecord.invoice_date, 'lorry_id': vm.selectedRecord.lorry_id, "print_type":  vm.postData.print_type,"previous_balance":  angular.isDefined(vm.postData.previous_balance) ? vm.postData.previous_balance : 0,"include_bag_weight": angular.isDefined(vm.postData.include_bag_weight) ? vm.postData.include_bag_weight : 0,"print_expenses": angular.isDefined(vm.postData.print_expenses) ? vm.postData.print_expenses : 0 };
    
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
      $uibModalInstance.close(vm.postData); 
    }

}]);

