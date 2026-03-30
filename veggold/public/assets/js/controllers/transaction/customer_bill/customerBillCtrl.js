'use strict';
app.controller('customerBillCtrl', ["$rootScope", "$scope", "$state", "$stateParams", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $stateParams, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "customer_bill";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'customer_bills.id', type:'int', name:"Bill No"},
    {id:2, field:'customer_bills.customer_date', type:'date', name:"Date"},
    {id:3, field:'customer_ledgers.name', type:'str', name:"Customer Name"},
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
    vm.vilasam_lists = response.vilasam_lists;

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
        var params = {"url":"transaction/customer_bill/page.html", "controller":"customerBillAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode, "continuous_add_date" : vm.continuous_add_date}};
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
        vm.edit = false;
        if($rootScope.allow_edit_vilasam_in_sales_bill ==1 &&(vm.selectedRecord.max_id != vm.selectedRecord.id) && vm.view_mode ==true && vm.selectedRecord.consignment_invoice == 0 && $rootScope.allow_edit_vilasam_in_sales_bill ==1)
        {
            vm.edit = true;

          var params = {"url":"transaction/customer_bill/alert_page.html", "controller":"customerBillAlertCtrl", "formParams":{}};

            modalService.windowNormal("", params, vm.returnAlertSuccess, vm.returnAlertError);

          // confirm("Previous bill of this customer there are you sure wan't to edit")
              // if(vm.checkActionCanDo())
              // {
              //     vm.resolveParams(1);
              // }

        }
        else if(vm.selectedRecord.max_id != vm.selectedRecord.id && vm.view_mode ==true && vm.edit ==false && $rootScope.allow_edit_vilasam_in_sales_bill ==0){
                var params = {"text":"Last bill of this customer only can edit. So, can't edit this bill."};
              modalService.errorMessage(params);
              return false;
        }
        else if(vm.selectedRecord.consignment_invoice == 1  && vm.view_mode == true){
              var params = {"text":"This Customer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
        }
        else
        {

        vm.db_operation == 'Edit'
          if(vm.checkActionCanDo())
          {
              if(helperService.editDeleteValidationDays(vm,"edit"))
              vm.resolveParams(1);
          }
        }

    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {

           if(vm.selectedRecord.consignment_invoice == 1){
              var params = {"text":"This Customer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
            }


          if(vm.selectedRecord.max_id != vm.selectedRecord.id){
              var params = {"text":"Last bill of this customer only can delete. So, can't delete this bill."};
              modalService.errorMessage(params);
              return false;
          }

          if(helperService.editDeleteValidationDays(vm,"delete") == false) return false;

            var params = "";
            vm.db_operation = "DEL";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.CUSTOMER_BILL'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnAlertSuccess = function (response) {  

      if(vm.checkActionCanDo())
      {
          vm.resolveParams(1);
      }
 
    }

    vm.returnAlertError = function (response) {        
 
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
      var params = {"url":"transaction/customer_bill/print_page.html", "controller":"customerBillPrintCtrl", "formParams":{"id": vm.idSelectedRow, "print_data": vm.print_value}};
      modalService.windowNormal("sm", params, vm.returnCompleted, vm.returnError);
    }
  }

 
    vm.doPrintOption = function (val, bulk_print=0){
      
          if(angular.isDefined(vm.totalRecords))  
          {      
            if(parseFloat(vm.totalRecords) > 0)  
            {
              var post_data = vm.formPostData();
              post_data.type = {"print_type": "bulk_print"};

              if(vm.select_overall == 1)
              {       
                post_data.select_overall = vm.select_overall;  
                post_data.data_removelist = angular.isDefined(vm.data_removelist) ? vm.data_removelist : {};
              }
              else
              {
                post_data.data_list = vm.data_list;
              }       
              
              //console.log(post_data);

              if(vm.data_list.length>0 || vm.select_overall==1)
              {
                crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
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
      var params = {"url":"enquiry/customer_bill/filter_page.html", "controller":"customerBillFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'customers':vm.customers,
                    'items':vm.items,
                    'vilasam_lists': vm.vilasam_lists,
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

app.controller('customerBillAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,  $http)
{
  var vm = this;
  vm.route = "customer_bill";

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

      vm.formTitle = (vm.postData.id == 0) ? "Add Sales" : "Edit Sales";
      
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Sales";
      }

      //vm.formTitle = (vm.postData.id == 0) ? "Add Customer Bill" : "Edit Customer Bill";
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

      vm.delete_parameters  = response.delete_parameters;

      vm.delete_button  = vm.delete_parameters.customer_bill_delete;

      vm.rsCustomerBillDetailList = response.customer_detail_list; 

      vm.rsExpensesDetailList = response.expense_detail_list;

      vm.rsCoverNotesList = response.cover_notes;

      vm.rsCustomerBillDetailListDelete = [];
      vm.rsExpensesDetailListDelete = [];

      vm.rsCheckHalfFullDetailList = [];

      vm.expenses = response.expenses;

      if( vm.postData.id > 0 )
      {
          vm.customers = response.customers;
          vm.agents    = response.agents;
          vm.postData = response.data;
          
          //vm.previous_balance = response.data.previous_balance;

          vm.postData.previous_balance =  response.data.previous_balance;

          vm.previous_balance = vm.customCrDrNumber(vm.postData.previous_balance);


          vm.postData.closing_balance =  response.data.closing_balance;

          vm.closing_balance = vm.customCrDrNumber(vm.postData.closing_balance);

          vm.postData.customer_date        = new Date(response.data.customer_date);

          vm.postData.customer_ledger      = $filter('filter')(vm.customers, {id: response.data.customer_ledger_id}, true)[0];

          vm.postData.agent      = $filter('filter')(vm.agents, {id: response.data.agent_id}, true)[0];
          
          vm.postData.item      = $filter('filter')(vm.items, {id: response.data.item_id}, true)[0];

      }else{        
        if(angular.isUndefined(vm.continuous_add_date))
          vm.postData.customer_date = new Date();
        else
          vm.postData.customer_date  =  new Date(vm.continuous_add_date);   


          if($rootScope.super_admin == 0 && $rootScope.menu_pages.top_menu.top_menu_edit_days >0)
          { 

            var d = new Date();

            d.setDate(d.getDate() - parseInt($rootScope.menu_pages.top_menu.top_menu_edit_days));

            d= moment(d).format("YYYY-MM-DD")
 
            vm.datepickerOptions = {
              minDate: d
            };

          }
    

         // vm.postData.bill_type =2;   
        vm.doChangeDate();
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
      
      if(vm.postData.customer_date == undefined) vm.postData.errors.customer_date = 1;
      if(!vm.postData.customer_ledger) vm.postData.errors.customer_ledger = 1;
      else{
        if(angular.isUndefined(vm.postData.customer_ledger.id)) vm.postData.errors.customer_ledger = 1;      
      }
            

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

        post_data.customer_detail_list = vm.rsCustomerBillDetailList;
        post_data.customer_detail_list_delete = angular.isDefined(vm.rsCustomerBillDetailListDelete) ? vm.rsCustomerBillDetailListDelete : [];

        post_data.expense_detail_list = vm.rsExpensesDetailList;

        post_data.cover_notes_list = vm.rsCoverNotesList;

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

      if(response.message == 'date_lessthan')
      {
        modalService.errorMessage({'text':$filter('translate')('form.common.TRANSACTION_LESSTHAN')});
      }
      else if(response.message == 'Some of the item(s) in this list are already billed.')
      {
        modalService.errorMessage({'text':response.message});
        vm.doChangeCustomer();
      }
      else
      {
        vm.showErrorMessages(response);
      }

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

  vm.doChangeDate = function()
  {
     
    var post_data = {customer_ledger: vm.postData.customer_ledger, customer_date : moment(vm.postData.customer_date).format("YYYY-MM-DD")};
    
    crudService.GetData('change_farmer_dropdown_item', post_data, changeSuccessCallBack, changeErrorCallBack);

      vm.postData.customer_ledger = undefined;

      vm.postData.place = "";

      vm.rsCustomerBillDetailList = [];
      vm.rsCustomerBillDetailListDelete = [];
      vm.postData.add_amount = "";

      vm.postData.add_description = "";

      vm.postData.less_description = "";

      vm.postData.less_amount = "";

      vm.postData.closing_balance = "";

      vm.postData.customer_total_no = "";

      vm.postData.customer_total_act_qty = "";

      vm.postData.customer_total_amount = "";

  }

  function changeSuccessCallBack (response)
  {
      vm.customers = response.data;   
  }

  function changeErrorCallBack (response)
  {
    alert("Error - Customer List fetch.");
  }

  vm.getLedger = function(val,leder_type) {  
      if(val.length>=2){
        if(leder_type == 5)vm.noFarmers = false;
        if(leder_type == 3)vm.noCustomers = false;
        if(leder_type == 10)vm.noAgents = false;
        return $http.post('../api/ledger_get', {          
            ledger_name: val,
            leder_type_id:leder_type,          
        }).then(function(response){          
          if(response.data.length <= 0){
            if(leder_type == 5)vm.noFarmers = true;
            if(leder_type == 3)vm.noCustomers = true;
            if(leder_type == 10)vm.noAgents = true;
          }
          return response.data.map(function(item){                
            return item;
          });
        });
      }
      else{
        if(leder_type == 5)vm.noFarmers = false;
        if(leder_type == 3)vm.noCustomers = false;
        if(leder_type == 10)vm.noAgents = false;
      }
  };


  vm.doChangeCustomer = function() //get Customer based data
  {
    var post_data = {customer_ledger: vm.postData.customer_ledger, customer_date : moment(vm.postData.customer_date).format("YYYY-MM-DD")};
    
    crudService.GetData('customer_list_by_item', post_data, customerSuccessCallBack, customerErrorCallBack);

  }

  function customerSuccessCallBack (response)
  {
      //console.log(response);
      
    vm.rsCustomerBillDetailList = response.customers;

    //vm.postData.place = response.customers[0].place;

    vm.postData.place = vm.postData.customer_ledger.place;

    vm.postData.previous_balance =  response.balance_list[0]['cash_closing']; 

    vm.previous_balance = vm.customCrDrNumber(vm.postData.previous_balance);

    vm.customerTotalUpdate();

    vm.doFormat();

  }

  vm.customCrDrNumber = function(value) {
        
      var amount_value = parseFloat(value).toFixed(2);

      if(amount_value == 'NaN' || amount_value == NaN || !amount_value) {
        amount_value = 0.00;
      }

      var cr_dr = " Dr";
      if(amount_value < 0)
      {
      cr_dr = " Cr";

      amount_value = amount_value * -1;
      }

      if(amount_value == 0)
      {
        cr_dr = "";
      }
        return parseFloat(amount_value).toFixed(2) + cr_dr;//parseInt(value, 10) //convert to int
   
  }

  function customerErrorCallBack (response)
  {
    alert("Error - Customer Detail List fetch.");
  }

  vm.clearCustomer = function()
  {
    vm.postData.customer_ledger = undefined;

    vm.postData.place = "";

    vm.rsCustomerBillDetailList = [];
    vm.rsCustomerBillDetailListDelete = [];
    vm.postData.customer_total_no = "";
    vm.postData.customer_total_act_qty = "";
    vm.postData.customer_total_amount = "";

    vm.postData.add_amount = "";
    vm.postData.less_amount = "";
    vm.postData.add_description = "";
    vm.postData.less_description = "";
    vm.postData.closing_balance = "";

  }

  vm.clearAgent = function()
  {
     vm.postData.agent = undefined;
  }
  vm.doCheckDetailsFilled = function(isDef)
    {
      if(vm.rsCustomerBillDetailList.length == 0)
      {
        var params = {"text":"Customer Bill Details are empty."};
        modalService.errorMessage(params);        
        return false;
      }

      if(vm.rsCustomerBillDetailList.length > 0)
      {
        var bflag = false;
        for(var i = 0, len = vm.rsCustomerBillDetailList.length; i < len; i++) 
        {
          var record = vm.rsCustomerBillDetailList[i];
          // if(parseFloat(record.rate) == 0)
          // {
          //   var params = {"text":"Please enter valid rate."};
          //   modalService.errorMessage(params);        
          //   return false;
          // }
        }

        /*if(!bflag)
        {
          var params = {"text":"Please enter collection details and try again."};
          modalService.errorMessage(params);        
          return false;
        }*/
      }

      if(vm.postData.total_cover_notes_bags >0 && (vm.postData.total_cover_notes_bags != vm.postData.check_half_full_total_no))
      {
        var params = {"text":"Total number of bags are not equal"};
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

    vm.doRemoveCustomerItem = function(index) // remove a particular row and cal a value
    {
        vm.rsCustomerBillDetailListDelete.push(vm.rsCustomerBillDetailList[index]);
        vm.rsCustomerBillDetailList.splice(index, 1);        
        vm.customerTotalUpdate();  
        vm.doFormat();          
    }

   
    vm.customerTotalUpdate = function(isDef) // Cal the row value
    {
      vm.postData.customer_total_no = parseFloat(0).toFixed(0);
      vm.postData.customer_total_qty = parseFloat(0.00).toFixed(2);
      vm.postData.customer_total_amount = parseFloat(0.00).toFixed(2);
      vm.postData.customer_total_weight = parseFloat(0.000).toFixed(3);
      vm.postData.check_half_full_total_no     = parseFloat(0).toFixed(0);
      vm.rsCheckHalfFullDetailList = [];

      for(var i = 0, len = vm.rsCustomerBillDetailList.length; i < len; i++) 
      {
        var record = vm.rsCustomerBillDetailList[i];

        var formatValue = helperService.currencyToNumber($filter('number')(record.no));
        record.no =  formatValue.toFixed(0);
        vm.postData.customer_total_no = (parseFloat(vm.postData.customer_total_no)+parseFloat(record.no)).toFixed(0);

        if(record.check_half_or_full ==1)
        {
            vm.postData.check_half_full_total_no = (parseFloat(vm.postData.check_half_full_total_no)+parseFloat(record.no)).toFixed(0);
            vm.rsCheckHalfFullDetailList.push(record);
        }
            

        formatValue = helperService.currencyToNumber($filter('number')(record.qty));
        record.qty =  formatValue.toFixed(2);
        vm.postData.customer_total_qty = (parseFloat(vm.postData.customer_total_qty)+parseFloat(record.qty)).toFixed(2);
 
        formatValue = helperService.currencyToNumber($filter('number')(record.weight));
        record.weight =  formatValue.toFixed(3);
        vm.postData.customer_total_weight = (parseFloat(vm.postData.customer_total_weight)+parseFloat(record.weight)).toFixed(3);

        formatValue = helperService.currencyToNumber($filter('number')(record.rate));
        record.rate =  formatValue.toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(record.total));
        record.total =  formatValue.toFixed(2);
        vm.postData.customer_total_amount = (parseFloat(vm.postData.customer_total_amount)+parseFloat(record.total)).toFixed(2);

       
       
        
      } 
      vm.doFormat();       
    }

    vm.expenseTotalUpdate = function(isDef)
    {
      vm.postData.total_expenses_amount = parseFloat(0.00).toFixed(2);

      for(var i = 0, len = vm.rsExpensesDetailList.length; i < len; i++) 
      {
        var record = vm.rsExpensesDetailList[i];
        var formatValue = helperService.currencyToNumber($filter('number')(record.amount));
        record.amount =  formatValue.toFixed(2);

        vm.postData.total_expenses_amount = (parseFloat(vm.postData.total_expenses_amount)+parseFloat(record.amount)).toFixed(2);

      } 
       
       
      vm.doFormat();       
    }


  vm.coverNotesTotalUpdate = function() // Cal the row value
  {
      vm.postData.total_cover_notes_bags = parseFloat(0).toFixed(0);
      vm.postData.total_cover_notes_value = parseFloat(0.00).toFixed(2);
 
      for(var i = 0, len = vm.rsCoverNotesList.length; i < len; i++) 
      {
        var record = vm.rsCoverNotesList[i];

        var formatValue = helperService.currencyToNumber($filter('number')(record.bags));
        record.bags =  formatValue.toFixed(0);
        vm.postData.total_cover_notes_bags = (parseFloat(vm.postData.total_cover_notes_bags)+parseFloat(record.bags)).toFixed(0);


        formatValue = helperService.currencyToNumber($filter('number')(record.freight));
        record.freight =  formatValue.toFixed(2);
 
        var total_value = parseFloat(record.bags)*parseFloat(record.freight);
        vm.rsCoverNotesList[i].value = parseFloat(total_value).toFixed(2);
        vm.postData.total_cover_notes_value = (parseFloat(vm.postData.total_cover_notes_value)+parseFloat(total_value)).toFixed(2);
        
      }
      vm.doFormat();       
  }

   vm.doFormat = function ()  // format value
   {

    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.add_amount));
    vm.postData.add_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.less_amount));
    vm.postData.less_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.closing_balance));
    vm.postData.closing_balance =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.cash_receipt_amount));
    vm.postData.cash_receipt_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_expenses_amount));
    vm.postData.total_expenses_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_cover_notes_bags));
    vm.postData.total_cover_notes_bags =  formatValue.toFixed(0);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_cover_notes_value));
    vm.postData.total_cover_notes_value =  formatValue.toFixed(2);


    var nett_amount = (parseFloat(vm.postData.customer_total_amount)  + parseFloat(vm.postData.add_amount) - parseFloat(vm.postData.less_amount) + parseFloat(vm.postData.total_expenses_amount) ).toFixed(2);
    vm.postData.total_nett_amount = helperService.currencyToNumber($filter('number')(nett_amount)).toFixed(2);

    var calcRate = ((parseFloat(vm.postData.customer_total_amount) + parseFloat(vm.postData.previous_balance) + parseFloat(vm.postData.add_amount) - parseFloat(vm.postData.less_amount) + parseFloat(vm.postData.total_expenses_amount) )).toFixed(2);
    vm.postData.closing_total_amount = helperService.currencyToNumber($filter('number')(calcRate)).toFixed(2);

    //Cr Dr Display
    vm.postData.closing_balance =  parseFloat(vm.postData.closing_total_amount) - parseFloat(vm.postData.cash_receipt_amount); 
 
    vm.closing_balance = vm.customCrDrNumber(vm.postData.closing_balance);



    var calcAmount = ((parseFloat(vm.postData.customer_total_amount) + parseFloat(vm.postData.add_amount) - parseFloat(vm.postData.less_amount) + parseFloat(vm.postData.total_expenses_amount))).toFixed(2);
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


    if(vm.addModule == 'agent')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'customer', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 10}};
      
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
   
   //alert(JSON.stringify(vm.selectedRecord));
   //console.log(vm.selectedRecord);
    params = {"url":"transaction/customer_bill/detail_page.html", "controller":"CustomerBillDetailAddEditCtrl", "formParams":{"id":(fromAction ==0) ? 0 : vm.selectedRecord.id,"fromAction": fromAction, "customer": vm.postData.farmer_ledger, "from": vm.from, "customer_detail_list": vm.rsCustomerBillDetailList[vm.current_index], "selected_record":vm.selectedRecord, "transaction_detail_list": angular.copy(vm.rsCustomerBillDetailList),
                              "current_index": vm.current_index, "view_mode": vm.view_mode}};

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

      
      vm.coolyCalculation();
      vm.cessCalculation();

      vm.customerTotalUpdate();  
      vm.doFormat();
  }

  vm.coolyCalculation = function(){

      vm.cooly = 0.00;

      
      vm.weight_list = $filter('filter')(vm.rsCustomerBillDetailList, function(value){  
        return value.unit_id == 1;      
      });

      vm.cooly = vm.cooly + vm.total(vm.weight_list, 'kg',vm.cooly_min,vm.cooly_max,vm.from_cooly_max,vm.to_cooly_min);
     

      vm.nos_list = $filter('filter')(vm.rsCustomerBillDetailList, function(value){  
       return value.unit_id == 2;      
      });
    
      vm.cooly = vm.cooly + (vm.total(vm.nos_list, 'no') * vm.cooly_no);
      

      vm.postData.colly_value = vm.cooly;


  }

  vm.cessCalculation = function(){

      vm.cess = 0.00;

      
      vm.weight_list = $filter('filter')(vm.rsCustomerBillDetailList, function(value){  
        return value.unit_id == 1;      
      });

      vm.cess = vm.cess + vm.total(vm.weight_list, 'kg',vm.cess_min,vm.cess_max,vm.from_cess_max,vm.to_cess_min);
     

      vm.nos_list = $filter('filter')(vm.rsCustomerBillDetailList, function(value){  
       return value.unit_id == 2;      
      });
    
      vm.cess = vm.cess + (vm.total(vm.nos_list, 'no') * vm.cooly_no);
      

      vm.postData.cess_value = vm.cess;

  }


  vm.total = function (number_array,unit,min_value=0,max_value=0,fom_weight=0,to_weight=0) {

            var sum = 0;
            for (var i = 0; i < number_array.length; i++)
            {
                if(unit == 'no')                
                  sum += +number_array[i]['no'];
               else if(unit == 'kg'){
                  for(var j = 0; j< number_array[i]["sales_details"].length;j++){
                    if(number_array[i]["sales_details"][j]["weight"] <= to_weight)
                      sum += +min_value;
                    else if(number_array[i]["sales_details"][j]["weight"] >= fom_weight)
                      sum += +max_value;
                  }                  
                }                 
            }
            return sum;

        };

  vm.errorCallbackAddModule = function(response)
  {
    //noop      
  }

  vm.doCreate = function() //sale details add row
  {
    vm.from = "customerbill";
    vm.addModuleSale(0);
  }

  vm.doEdit = function() //sale details edit row
  { 
      //vm.postData.colly_value = parseFloat(vm.postData.colly_value) - parseFloat(vm.selectedRecord.cooly);      
      if(parseFloat(vm.selectedRecord.status) > 0)
      {
        var params = {"text":"You can't modify. This record is referenced in other modules."};
        modalService.errorMessage(params);

        return false;
      }
      vm.from = "customerbill";
      vm.addModuleSale(1);
  }

  vm.doDelete = function(){
    if(parseFloat(vm.selectedRecord.status) > 0)
      {
        var params = {"text":"You can't modify. This record is referenced in other modules."};
        modalService.errorMessage(params);

        return false;
      }
    vm.doRemoveFarmerItem(vm.rsCustomerBillDetailList.indexOf(vm.selectedRecord));
  }


  vm.doCal = function(index)
  {   
    if(vm.rsCustomerBillDetailList[index].unit == "Kgs")
    {
          vm.idSelectedRow = index;
          vm.row_id    = vm.rsCustomerBillDetailList[index].id;

          vm.from = "customerbill";

        
          var params = {};
        
          params = {"url":"transaction/customer_bill/weight_page.html", "controller":"customerBillWeightAddEditCtrl", "formParams":{"id": formParams.id, "recordList" : vm.rsCustomerBillDetailList[index]['sales_details'], "no": vm.rsCustomerBillDetailList[index].no, "qty": vm.rsCustomerBillDetailList[index].qty, "sales_details": vm.rsCustomerBillDetailList.sales_details ,"from": vm.from}};
          modalService.windowNormal("md", params, vm.successCallbackAddModule1, vm.errorCallbackAddModule1);
      }
  }

  vm.successCallbackAddModule1 = function(response,index)
  {

    //console.log(response);
    vm.rsCustomerBillDetailList[vm.idSelectedRow].sales_details = response.weightlist;

    //alert(JSON.stringify());
    vm.rsCustomerBillDetailList[vm.idSelectedRow].qty = response.qty;

    vm.postData.recordLength = response.recordLength;

    vm.customerTotalUpdate();

    vm.doFormat();
  }

  vm.errorCallbackAddModule1 = function(response)
  {
    //noop      
  } 

   vm.doAddCashReceipt = function(){     

    if(!vm.postData.customer_ledger)
    {
      alert("Please choose customer  and try again.");
      return false;
    } 
    if(vm.postData.total_nett_amount <= 0 && (vm.postData.receipt_id <= 0 || vm.postData.receipt_id == undefined))
    {
      alert("Balance should be greater than zero.");
      return false;
    } 

    var receipt_id = 0;
    if(vm.postData.receipt_id > 0)
      receipt_id = vm.postData.receipt_id;
    
    var params = {"url":"transaction/receipt/page.html", "controller":"receiptAddEditCtrl", "formParams":{"id": receipt_id,  "ledger_name": vm.postData.customer_ledger.name, "ledger_id": vm.postData.customer_ledger.id, "balance_amount": vm.postData.closing_balance, "balance": vm.closing_balance, "view_mode": vm.view_mode, "from_module":"customerBill"}};

    modalService.windowNormal("",params, vm.returnReceiptSaveCompleted, vm.returnReceiptSaveError);
  }


  vm.returnReceiptSaveCompleted = function (response) {
    vm.postData.receipt_id = response.data.id;
    vm.postData.cash_receipt_amount = response.data.nett_amount; 
    vm.doFormat();    
  }

  vm.returnReceiptSaveError = function () {
        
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
      
      var params = {"url":"transaction/customer_bill/expense_page.html", "controller":"expensesAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedExpensesRow, "button":vm.button, "selected_record": angular.copy(vm.selectedExpensesRecord),"current_index": vm.current_index_expenses,"supplier_id":vm.postData.vendor_id,"rate_value":vm.rate_value, "transaction_detail_list": angular.copy(vm.rsExpensesDetailList),'consignment_type':vm.consignment_type,'expenses':vm.expenses}};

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

  vm.doOpenCoverNote = function (fromAction)
  {

      vm.customerTotalUpdate();
           
      var params = {"url":"transaction/customer_bill/cover_notes.html", "controller":"coverNotesAddEditCtrl", "formParams":{"cover_notes_list":vm.rsCoverNotesList,"customer_bill_detail_list":vm.rsCheckHalfFullDetailList }};

      modalService.windowNormal("",params, vm.returnSaveCoverNotesCompleted, vm.returnSaveCoverNotesError);
  
  }

  vm.returnSaveCoverNotesCompleted = function (response) {
    
    vm.rsCoverNotesList = response;

     vm.coverNotesTotalUpdate();
    
  }

  vm.returnSaveCoverNotesError = function () {

  }

}]);
app.controller('CustomerBillDetailAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,$http)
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

  vm.route ='sale';

  vm.view_mode = formParams.view_mode;

  vm.customer_detail_list = formParams.customer_detail_list;

  vm.transaction_detail_list = formParams.transaction_detail_list;

  vm.fromAction = formParams.fromAction;

  vm.current_index = formParams.current_index;
  
  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.label_name ='Rate';

  vm.initValues = function(){
      vm.default = 0;
      //console.log("a"+formParams.id);
      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Sales Details" : "Edit Sales Details";
      
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Sales Details";
      }

         
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();
      if(vm.from == "customerbill" && vm.fromAction > 0)
        var post_data = {"id":vm.postData.id, "from":vm.from,"customer_detail_list":vm.customer_detail_list };
      else
        var post_data = {"id":vm.postData.id};
         
      
      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
    
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.bill_groups    = response.bill_groups;
      vm.items    = response.items;

      vm.rsSaleDetailList          = response.sale_detail_list;

      vm.general_settings  = response.general_settings; //general setting value 

        if(vm.fromAction > 0)
        {

          vm.transaction_detail_list.splice(vm.current_index, 1);
          
          vm.postData.id = vm.customer_detail_list.id;

          vm.postData.unit = vm.customer_detail_list['item'].unit_name;

          vm.postData.unit_id = vm.customer_detail_list.unit_id;

          vm.postData.item      = $filter('filter')(vm.items, {id: vm.customer_detail_list['item'].id}, true)[0];

          vm.postData.check_half_or_full = vm.postData.item.check_half_or_full;
 
          vm.postData.no = vm.customer_detail_list.no;

          vm.postData.rate = vm.customer_detail_list.rate;

          vm.postData.vilasam = vm.customer_detail_list.vilasam;

          vm.postData.farmer_bill_detail_id = vm.customer_detail_list.farmer_bill_detail_id;

          vm.postData.farmer_bill_id = vm.customer_detail_list.farmer_bill_id;

          vm.postData.farmer_bill_type = vm.customer_detail_list.farmer_bill_type;

          vm.postData.weight = vm.customer_detail_list.weight;

          vm.postData.half = vm.customer_detail_list.half;

          vm.postData.full = vm.customer_detail_list.full;

          vm.postData.remarks = vm.customer_detail_list.remarks;

          vm.postData.total = vm.customer_detail_list.total;

          vm.postData.qty = vm.customer_detail_list.qty;

          vm.rsSaleDetailList = vm.customer_detail_list['sales_details'];

          if(vm.customer_detail_list.standard_weight ==1)
            vm.label_name ='Rate/Std. Bag';

          if($rootScope.allow_edit_vilasam_in_sales_bill ==1)
              vm.getVilassam();

        }
        else {
          vm.postData.transaction_date = new Date();  
            
          vm.continuous_add = response.general_settings.continuous_add;          
 
        }

        var txtAgentLedger = $window.document.getElementById('txtAgentLedger');
            txtAgentLedger.focus();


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
      $uibModalInstance.close("");
    } else { 
      $uibModalInstance.dismiss();
    }    
  }

  vm.returnCancelNo = function(){
      //Noop dont do any action here.
      //$modalInstance.close();
  }

  //This method uses for form validation
  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
 
      if(!vm.postData.item) vm.postData.errors.item = 1;
      if(!vm.postData.no) vm.postData.errors.no = 1;
      if(!vm.postData.weight) vm.postData.errors.weight = 1;
      if(vm.consignment_type ==false)
        if(!vm.postData.qty) vm.postData.errors.qty = 1;
      if(vm.consignment_type ==true)
        if(!vm.postData.vilasam) vm.postData.errors.vilasam = 1;


      if(vm.from == undefined){
        if(vm.postData.transaction_date == undefined) vm.postData.errors.transaction_date = 1;
        if(!vm.postData.farmer_ledger) vm.postData.errors.farmer_ledger = 1;
 
      }
      
      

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

  vm.check = function(){
 
    if(vm.rsSaleDetailList.length == vm.postData.no)
    {
      return true;
    }
    if(vm.rsSaleDetailList.length != vm.postData.no)
    {
        if(vm.postData.unit == "Nos"){
        return true;
        }
        if( vm.postData.no ==0)
        {
          return true;

        }
        else{
          var params = {"text":"Split Up No's and the Qty Weight Specified should be equal"};
          modalService.errorMessage(params); 
          return false;
        }
    }
 
    return true;
    
  }
  vm.checkDetails = function(){
 
    if(parseInt(vm.postData.no) > 0)
    {
      if((parseInt(vm.postData.full) + parseInt(vm.postData.half))  != parseInt(vm.postData.no))
      {
            var params = {"text":"Split Up No's and the (full + half) should be equal"};
            modalService.errorMessage(params); 
            return false;
      }
    }
   
    return true;
  }

  vm.doValidateVilasam = function()
  {
    var rs =  vm.transaction_detail_list[0].vilasam;
 
    if(rs !== undefined && (vm.postData.vilasam == undefined || vm.postData.vilasam =="" || vm.postData.vilasam == null ))
    {   
        modalService.errorMessage({"text":"Please add with vilasam.Previous record contain Vilasam."});
        return false;
    }
    else if(rs == undefined && vm.postData.vilasam != "" && vm.postData.vilasam != undefined)
    {
        modalService.errorMessage({"text":"Please add with out Vilasam.Previous record does not contain Vilasam."});
        return false;
    }
    else
      return true;
  }
 

  //Registration Form Submit
  vm.doSave = function(){

      if(vm.formValidation())
      {   
        if($rootScope.disable_weight_validation_in_sales_bill ==0)
          if(vm.check() ==false) return false;

          if(vm.checkDetails() ==false) return false;

          if($rootScope.combine_vilasam_direct_sale ==0 && vm.transaction_detail_list.length >0)
            if(vm.doValidateVilasam() ==false) return false;


           var post_data = vm.postData;

           post_data.check_half_or_full = vm.postData.item.check_half_or_full;

           post_data.standard_weight = vm.postData.item.standard_weight;

           post_data.sales_details = vm.rsSaleDetailList;
 
           if(angular.isDefined(vm.postData.vilasam) && vm.postData.id ==0)
           {
             if(vm.postData.vilasam !=null)
             {
                post_data.farmer_bill_detail_id = vm.postData.vilasam.detail_id;
                post_data.farmer_bill_type = vm.postData.vilasam.farmer_bill_type;
                post_data.farmer_bill_id   = vm.postData.vilasam.farmer_bill_id;
                post_data.vilasam = vm.postData.vilasam.vilasam;

              }
           }

          if(angular.isDefined(vm.postData.vilasam) && vm.postData.id >0 && $rootScope.allow_edit_vilasam_in_sales_bill ==1)
           {
             if(vm.postData.vilasam !=null)
             {
                post_data.farmer_bill_detail_id = vm.postData.vilasam.detail_id;
                post_data.farmer_bill_type = vm.postData.vilasam.farmer_bill_type;
                post_data.farmer_bill_id   = vm.postData.vilasam.farmer_bill_id;
                post_data.vilasam = vm.postData.vilasam.vilasam;

              }
           }
 
          $uibModalInstance.close(post_data);
      }

      
  }

  vm.getVilassam  = function()
  {
      var post_data = {"item_id": vm.postData.item.id};  
          
      crudService.GetData('get_vilasam', post_data, vm.getVilasamSuccessCallBack, vm.vilasamErrorCallBack);  

  }

  vm.getVilasamSuccessCallBack = function (response) {
    vm.vilasams   = response;

    vm.postData.vilasam      = $filter('filter')(vm.vilasams, {vilasam: vm.customer_detail_list.vilasam}, true)[0];

  }

 
 
  vm.doChangeItem = function()
  {

   if(vm.postData.item.standard_weight ==1)
      vm.label_name ='Rate/Std. Bag';
   else
       vm.label_name ='Rate';

    vm.postData.rate = vm.postData.item.rate;
    vm.postData.unit = vm.postData.item.unit_name;
    vm.postData.unit_id = vm.postData.item.unit_id;

    vm.postData.no = "";
    vm.postData.weight = "";
    vm.postData.vilasam = "";
    vm.postData.half = "";
    vm.postData.full = "";
    vm.postData.qty = "";
    vm.postData.total = "";

    vm.rsSaleDetailList = [];
     
      var post_data = {"item_id": vm.postData.item.id};  
          
      crudService.GetData('get_vilasam', post_data, vm.vilasamSuccessCallBack, vm.vilasamErrorCallBack);  
 
  }
  vm.vilasamSuccessCallBack = function (response) {
    vm.vilasams   = response;
  }

  vm.generalErrorCallBack = function (response) {
  }

  vm.doAddFull = function()
  {
     vm.postData.full =  vm.postData.no;
  }

  vm.doFormat = function () 
  {
    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate));
    vm.postData.rate =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total));
    vm.postData.total =  formatValue.toFixed(2);


    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.weight));
    vm.postData.weight =  formatValue.toFixed(3);
   
    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.qty));
    vm.postData.qty =  formatValue.toFixed(3);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.full));
    vm.postData.full =  formatValue.toFixed(0);


    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.half));
    vm.postData.half =  formatValue.toFixed(0);

    if(vm.postData.unit == "Nos"){

       var calcValue = (parseFloat(vm.postData.no) * parseFloat(vm.postData.weight)).toFixed(2);
       vm.postData.qty = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);
    }
    else
    {
        var calcValue = vm.postData.weight;
        vm.postData.qty = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);
    }

    if(vm.postData.item.standard_weight ==0)
    {
      var calcValue = (parseFloat(vm.postData.qty) * parseFloat(vm.postData.rate)).toFixed(2);
      vm.postData.total = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);
    }
    else
    {

      var standard_weight = vm.postData.item.weight;

      var rate            = (parseFloat(vm.postData.rate) / parseFloat(standard_weight)).toFixed(2);

       var calcValue = (parseFloat(vm.postData.qty) * parseFloat(rate)).toFixed(2);
       vm.postData.total = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);
    }

 

  } 

  vm.setSelectedRow = function(record){
    vm.idSelectedRow = record.id;
    vm.selectedRecord = record;
  }

  vm.AddNewModule = function(toControl)
  {
    vm.addModule = toControl;
    var params = {};
    var screen_size = "lg";
    vm.account_type_id = (vm.addModule == "farmer") ? 5: 3;

    if(vm.addModule == 'item')
    {
      params = {"url":"master/item/page.html", "controller":"itemAddEditCtrl", "formParams":{"fromModule": 'sale', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData)}};
      screen_size = "";
    }

    if(vm.addModule == 'farmer' || vm.addModule == 'customer')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'sale', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": vm.account_type_id}};
      
    }

    if(vm.addModule == 'bill_group')
    {
      params = {"url":"master/bill_group/page.html", "controller":"billGroupAddEditCtrl", "formParams":{"fromModule": 'sale', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData)}};
      screen_size = "";      
    }  
 
    modalService.windowNormal(screen_size, params, vm.successCallbackAddNewModule, vm.errorCallbackAddNewModule);

  }



  vm.successCallbackAddNewModule = function(response)
  {
      if(vm.addModule == 'item')
      {
        vm.items.push({'id':response.rs.id, 'name':response.rs.name, 'unit_name':response.rs.unit_name, 'unit_id':response.rs.unit_id, 'rate':response.rs.rate});
        
        vm.postData.item = $filter('filter')(vm.items, {id: response.rs.id}, true)[0];
              
        vm.postData.unit =  response.rs.unit_name;
    
        vm.postData.rate = response.rs.rate;
      }

      if(vm.addModule == 'farmer')
      {
        //vm.ledgers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.farmer_ledger = response.rs; //$filter('filter')(vm.ledgers, {id: response.rs.id}, true)[0];
        //vm.postData.farmer_ledger_id = response.rs.id;
        //vm.postData.farmer_ledger    = response.rs.name;
      }

      if(vm.addModule == 'customer')
      {
        //vm.customers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.customer_ledger = response.rs; //$filter('filter')(vm.customers, {id: response.rs.id}, true)[0];
        //vm.postData.customer_ledger_id = response.rs.id;
        //vm.postData.customer_ledger    = response.rs.name;
      }

      if(vm.addModule == 'bill_group')
      {
        vm.bill_groups.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.bill_group = $filter('filter')(vm.bill_groups, {id: response.rs.id}, true)[0];
      }
          
  }

  vm.errorCallbackAddNewModule = function(response)
  {
    //noop      
  }


  vm.doCal = function(fromAction)
  { 
 
     if(vm.postData.no != undefined && vm.postData.no != "" )
     {
       if(vm.postData.unit == "Kgs" && vm.postData.no != 0)
        {
          var params = {};
          params = {"url":"transaction/customer_bill/weight_page.html", "controller":"customerBillWeightAddEditCtrl", "formParams":{"no": vm.postData.no, "qty": vm.postData.weight, "recordList" : vm.rsSaleDetailList}};
   

          modalService.windowNormal("md", params, vm.successCallbackAddModule1, vm.errorCallbackAddModule1);
       }
       if(vm.postData.unit == "Kgs" && vm.postData.no == 0)
       {
          var params = {};
          params = {"url":"transaction/customer_bill/weight_page.html", "controller":"customerBillWeightAddEditCtrl", "formParams":{"no": vm.postData.no, "qty": vm.postData.weight, "recordList" : vm.rsSaleDetailList}};
   

          modalService.windowNormal("md", params, vm.successCallbackAddModule1, vm.errorCallbackAddModule1);
       }
     }
  }

 vm.successCallbackAddModule1 = function(response)
  {
    var txtRate = $window.document.getElementById('txtRate');

    vm.rsSaleDetailList          = response.weightlist;
    vm.postData.sales_details = vm.rsSaleDetailList;
    vm.postData.weight = response.qty;
    
    vm.doFormat();

    //txtRate.focus();
    txtRate.select();
    
  }

  vm.errorCallbackAddModule1 = function(response)
  {
    //noop      
  }      
 
}]);
app.controller('customerBillWeightAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{

  $scope.open = false;

  var vm = this;
  vm.route = "sale";

  vm.NumberOfRows = 5;

  //vm.currentPage = 0;
  vm.pageSize = 5;
  vm.data = [];
  vm.q = '';

  vm.postData = {};

  vm.from = formParams.from;

  vm.qty = formParams.qty;


  vm.recordList = angular.copy(formParams.recordList);

  /*alert(JSON.stringify(formParams.recordList));*/

  vm.postData.total_amount = vm.qty;
  
  vm.no = formParams.no;

  vm.initDefaultValues = function(){
    vm.viewby = 5;
    vm.totalRecords = vm.recordList.length;
    vm.CurrentPageNumber = vm.numberOfPages();
    vm.pageChanged();
    vm.NumberOfRows = vm.viewby;
  }

  vm.numberOfPages=function(){
      return Math.ceil(vm.recordList.length/vm.pageSize);                
  }

  
  vm.pageChanged = function() {    
    vm.currentPage=vm.CurrentPageNumber-1;
  };


  vm.initDefaultValues();

  vm.setPage = function (pageNo) {
    vm.CurrentPageNumber = pageNo;
  };

  //window.alert(JSON.stringify(vm.totalRecords));

  vm.pageChanged = function() {    
    vm.currentPage=vm.CurrentPageNumber-1;
  };
    
  vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Weight";
      vm.postData.amount="";

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
  }

  vm.initValues();

  vm.doRemoveDetailList = function(index)
  {
    vm.recordList.splice(index, 1);

    vm.doCalculateWeight();

    //window.alert(vm.recordList.length);

    if(vm.NumberOfRows >= vm.recordList.length)
    {
      vm.initDefaultValues();
    }


  }

  vm.doCalculateWeight = function(index)
  {
    vm.postData.total_amount = helperService.valueFormat(0, 2);
    vm.postData.total_amount = "0.00";
    if(index != undefined){
      var rs = vm.recordList[index];
      if(rs.weight <=0 || rs.weight =='')
      {
        var params = {"text":"weight should not be zero"};
        modalService.errorMessage(params);    
        return false;
      }    
    }
    for(var i = 0, len = vm.recordList.length; i < len; i++) 
    {      
      var record = vm.recordList[i];
      record.weight = helperService.valueFormat(record.weight, 2);
      //vm.postData.total_amount = "0.00";
      vm.postData.total_amount = parseFloat(helperService.totalSumCalculation(parseFloat(record.weight), vm.postData.total_amount, 2)).toFixed(2);
    }
  }

  vm.doCheckExistingValidForSale = function ()
  {
      for(var i = 0, len = vm.recordList.length; i < len; i++) 
      {
          var record = vm.recordList[i];

          if (angular.isUndefined(record)) 
          {
          
            return false;
          }        
      }    
      return true;
  } 

  vm.doAddWeightDetails = function()
  {
    //if(!vm.doCheckExistingValidForSale()) return false;
    var txtWeight = $window.document.getElementById('txtWeight');
    var btnSave   = $window.document.getElementById('btnSave');
    
    if($rootScope.disable_weight_validation_in_sales_bill ==0)
    {
      if(vm.recordList.length < vm.no)
      {      
        var val = vm.postData.amount;
        var newRow = {  weight: val
                      };
        if(val !=0 && val !='')
        {
          vm.recordList.push(newRow);
          vm.CurrentPageNumber = vm.numberOfPages();
          vm.pageChanged();
        }
        else
        {
          if(txtWeight.value != ''){
             var params = {"text":"weight should not be zero"};
                   modalService.errorMessage(params);    
          }
          txtWeight.focus();    
          return false;
        }   

        vm.postData.amount = "";
        
        vm.doCalculateWeight();

      }
    
      else
      {      
         $timeout(function() {
              var el = document.getElementById('btnSave');
              angular.element(el).triggerHandler('click');
          }, 0);

      }
    }
    else
    {
        var val = vm.postData.amount;
        var newRow = {  weight: val
                      };
        if(val !=0 && val !='')
        {
          vm.recordList.push(newRow);
          vm.CurrentPageNumber = vm.numberOfPages();
          vm.pageChanged();
        }
        else
        {
          if(txtWeight.value != ''){
             var params = {"text":"weight should not be zero"};
                   modalService.errorMessage(params);    
          }
          txtWeight.focus();    
          return false;
        }   

        vm.postData.amount = "";
        
        vm.doCalculateWeight();
    }
   /* else{
      var params = {"text":"No's and no of weight should be equal"};
      modalService.errorMessage(params);   
      btnSave.focus();     
      return false;
    }*/

    if(vm.NumberOfRows < vm.recordList.length)
    {
      vm.initDefaultValues();
    }
    txtWeight.focus();

  }

  /*vm.tes =function()
  {
    if(vm.NumberOfRows < vm.recordList.length)
      {
          vm.rsList   = vm.numberOfPages();
          vm.totalRecords = vm.recordList.length;

          if(vm.NumberOfRows > vm.rsList.length){
            var diff = vm.NumberOfRows - vm.rsList.length;
            for(var i=0;i<diff;i++) {
              vm.rsList.push({'id':-1,'setActive':false});
            }            
          }
      }
  }*/
  
  vm.doCancel = function(){


    // vm.postData.qty = vm.postData.total_amount;

    // vm.postData.weightlist = vm.recordList;

    // $uibModalInstance.close(vm.postData);

    $uibModalInstance.dismiss();
  }

  //Registration Form Submit
  vm.doSave = function()
  {
    if($rootScope.disable_weight_validation_in_sales_bill ==0)
    {
 
      if(vm.recordList.length == vm.no)
      {       
        for(var i = 0, len = vm.recordList.length; i < len; i++) 
        {      
          var record = vm.recordList[i];
          if(record.weight <=0 || record.weight =='')
          {
            var params = {"text":"weight should not be zero"};
            modalService.errorMessage(params);    
            return false;
          }   
        }
        vm.postData.qty = vm.postData.total_amount;

        vm.postData.weightlist = vm.recordList;

        $uibModalInstance.close(vm.postData);
      }
      else{
        var params = {"text":"Split Up No's and the No's Specified should be equal"};
        modalService.errorMessage(params);        
        return false;
      }
    }
    else
    {
        for(var i = 0, len = vm.recordList.length; i < len; i++) 
        {      
          var record = vm.recordList[i];
          if(record.weight <=0 || record.weight =='')
          {
            var params = {"text":"weight should not be zero"};
            modalService.errorMessage(params);    
            return false;
          }   
        }
        vm.postData.qty = vm.postData.total_amount;

        vm.postData.weightlist = vm.recordList;

        $uibModalInstance.close(vm.postData);
    }
   
  }

  vm.doFormat = function () 
  {
      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.amount));
      vm.postData.amount =  formatValue.toFixed(2);
  }


  vm.getData = function () {
      
    return $filter('filter')(vm.recordList, vm.q);

  }    

  vm.numberOfPages=function(){
      return Math.ceil(vm.recordList.length/vm.pageSize);                
  }

}]);

app.controller('expensesAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http)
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
 
  vm.files = [];
 
   $scope.fileSelected = function (e){ 

    $scope.$apply(function () {
         vm.files = e.files[0];     
   
    });
  }; 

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
      if(vm.postData.exp_bags == undefined) vm.postData.errors.exp_bags = 1;
      if(vm.postData.no_of_bags == undefined) vm.postData.errors.no_of_bags = 1;
      //if(vm.postData.add_or_less == undefined) vm.postData.errors.add_or_less = 1;
      // if(vm.postData.make == undefined) vm.postData.errors.make = 1;
      // if(vm.postData.tax == undefined) vm.postData.errors.tax = 1;
      // if(vm.postData.lot == undefined) vm.postData.errors.lot = 1;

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

      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.exp_bags));
      vm.postData.exp_bags =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.no_of_bags));
      vm.postData.no_of_bags =  formatValue.toFixed(0);

      var amount = parseFloat(vm.postData.exp_bags) * parseFloat(vm.postData.no_of_bags) ;

      formatValue = helperService.currencyToNumber($filter('number')(amount));
      vm.postData.amount =  formatValue.toFixed(2);

  }   

  vm.doAddModules = function(toControl)
  {
    vm.addModule = toControl;
    var params = {};
    if(vm.addModule == 'ledger')
    {

      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'sale', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 4}};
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

app.controller('coverNotesAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
 

  vm.postData = {};
 
  vm.rsCoverNotesList = formParams.cover_notes_list;


  vm.rsCheckHalfFullDetailList = formParams.customer_bill_detail_list;
 

  vm.coverNotesTotalUpdate = function() // Cal the row value
  {
      vm.postData.total_cover_notes_bags = parseFloat(0).toFixed(0);
      vm.postData.total_cover_notes_value = parseFloat(0.00).toFixed(2);
 
      for(var i = 0, len = vm.rsCoverNotesList.length; i < len; i++) 
      {
        var record = vm.rsCoverNotesList[i];

        var formatValue = helperService.currencyToNumber($filter('number')(record.bags));
        record.bags =  formatValue.toFixed(0);
        vm.postData.total_cover_notes_bags = (parseFloat(vm.postData.total_cover_notes_bags)+parseFloat(record.bags)).toFixed(0);


        formatValue = helperService.currencyToNumber($filter('number')(record.freight));
        record.freight =  formatValue.toFixed(2);
 
        var total_value = parseFloat(record.bags)*parseFloat(record.freight);
        vm.rsCoverNotesList[i].value = parseFloat(total_value).toFixed(2);
        vm.postData.total_cover_notes_value = (parseFloat(vm.postData.total_cover_notes_value)+parseFloat(total_value)).toFixed(2);
        
      } 



  }
  vm.customerBillTotalUpdate = function() // Cal the row value
  {
      vm.postData.total_checked_bags = parseFloat(0).toFixed(0);
      vm.postData.total_checked_full_bags = parseFloat(0).toFixed(0);
      vm.postData.total_checked_half_bags = parseFloat(0).toFixed(0);

      for(var i = 0, len = vm.rsCheckHalfFullDetailList.length; i < len; i++) 
      {

        var record = vm.rsCheckHalfFullDetailList[i];
   
        var formatValue = helperService.currencyToNumber($filter('number')(record.no));
        record.no =  formatValue.toFixed(0);
        vm.postData.total_checked_bags = (parseFloat(vm.postData.total_checked_bags)+parseFloat(record.no)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.full));
        record.full =  formatValue.toFixed(0);
        vm.postData.total_checked_full_bags = (parseFloat(vm.postData.total_checked_full_bags)+parseFloat(record.full)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.half));
        record.half =  formatValue.toFixed(0);
        vm.postData.total_checked_half_bags = (parseFloat(vm.postData.total_checked_half_bags)+parseFloat(record.half)).toFixed(0);

      }

  }
 
  vm.initValues = function(){
      vm.default = 0;
      vm.coverNotesTotalUpdate();
      vm.customerBillTotalUpdate();
  }
 

  vm.initValues();
 
  

  vm.isFormDirty = function()
  { 
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
      }
      return false;
  }

  vm.doCancel = function(){
 
     vm.returnCancelYes();
      
  }

  vm.returnCancelYes = function(){
      $uibModalInstance.dismiss();
  }

  vm.returnCancelNo = function(){

  }

  vm.doCheckDetails = function(){

      if(vm.postData.total_cover_notes_bags >0 && (vm.postData.total_cover_notes_bags != vm.postData.total_checked_bags))
      {
        var params = {"text":"Total number of bags are not equal"};
        modalService.errorMessage(params);        
        return false;
      }

      return true;
 }

  vm.doSave = function(){
    
    if(vm.doCheckDetails() == false)return false; 
      $uibModalInstance.close(vm.rsCoverNotesList);    
    
  }
 
}]);

app.controller('customerBillPrintCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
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
       // if(vm.print_type == 1)
       // {
          var post_data = {"id": vm.select_row, "print_type": vm.postData.print_type,"previous_balance":  angular.isDefined(vm.postData.previous_balance) ? vm.postData.previous_balance : 0,"include_bag_weight": angular.isDefined(vm.postData.include_bag_weight) ? vm.postData.include_bag_weight : 0,"print_expenses": angular.isDefined(vm.postData.print_expenses) ? vm.postData.print_expenses : 0 };
    
          crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);          
       // }
       // else
       // {
       //    var post_data = vm.post_value;

       //    post_data.type = {"print_type": "bulk_print","print_option": vm.postData.print_option,};  
          
       //    crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);          
       // }
        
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
app.controller('customerBillAlertCtrl', ["$scope", "$state", "crudService", "modalService", "toaster", "blockUI", "formParams", "$uibModalInstance", "$filter", function ($scope, $state, crudService, modalService, toaster, blockUI, formParams, $uibModalInstance, $filter) {
    //*** Form Variables & Objects --> START ***
    var vm = this;
 
    vm.postData = {};
 

    //*** Form Variables & Objects --> END ***

    //*** Form Initializes ==> START ***
    vm.initValues = function(){
        //This fields are hidden to store values.
         vm.postData = {};
 
    }
    vm.initValues();
    //*** Form Initializes ==> END ***

    //*** Form Submission ==> START ***
    //Registration Form Submit
    vm.doYes = function(){
        blockUI.start();
        vm.successCallBack();
    }

    vm.successCallBack = function () {
                
        $uibModalInstance.close();

        blockUI.stop();
    }

    vm.errorCallBack = function (response) {
 

        blockUI.stop();
    }
 

    vm.doCancel = function(){
        $uibModalInstance.dismiss();
    }
    //*** Form Submission ==> END ***
}]);
