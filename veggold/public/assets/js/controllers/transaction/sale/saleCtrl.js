'use strict';
app.controller('saleCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "sale";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'sales.id', type:'int', name:"Weighment No"},
    {id:2, field:'sales.transaction_date', type:'date', name:"Date"},
    {id:3, field:'farmer_ledgers.name', type:'str', name:"Farmer Name"},
    {id:4, field:'customer_ledgers.name', type:'str', name:"Customer Name"}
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
  }

 // vm.initialPageLoad();

  vm.getData = function() {
    var post_data = vm.formPostData();
    crudService.GetData(vm.route+'_list', post_data, listSuccessCallBack, listErrorCallBack);
  }
  vm.getData();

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
        var params = {"url":"transaction/sale/page.html?v1", "controller":"saleAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode}};

        modalService.windowNormal("lg", params, vm.returnSaveCompleted, vm.returnSaveError);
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

        if(vm.checkActionCanDo())
          { 
            if(vm.view_mode == true)
            {
                if(vm.selectedRecord.status > 0)
                {
                  modalService.errorMessage({"text":"You can't modify record. The record already used in Farmer Bill"});
                  return false;
                }
            }
          vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {
          if(vm.selectedRecord.status > 0)
          {
              modalService.errorMessage({"text":"You can't delete record. The record already used in Farmer Bill"});
              return false;
          }
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.SALE'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function () {
        vm.init();
    }

    vm.returnSaveError = function () {
        
    }

    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/sale/filter_page.html", "controller":"saleFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'farmers': vm.ledgers,
                    'customers':vm.customers,
                    'cash_credit_types':vm.cash_credit_types,
                    'items':vm.items,
                    'bill_groups':vm.bill_groups,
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

    /*vm.doPrintOption = function (){
        var params = {"url":"transaction/sale/print_page.html", "controller":"salePrintCtrl", "formParams":{"id": vm.idSelectedRow}};

        modalService.windowNormal("sm", params, vm.returnCompleted, vm.returnError);
    }

    vm.returnCompleted = function () {
        //vm.init();
    }

    vm.returnError = function () {
        
    }*/
    //*** Index Form Actions Method End Here
}]);

app.controller('saleAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI","$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,$http)
{
  var vm = this;
  vm.route = "sale";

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

  vm.view_mode = formParams.view_mode;

  vm.farmer_detail_list = formParams.farmer_detail_list;

  vm.farmer_bill_details = formParams.farmer_bill_details;

  vm.customer_detail_list = formParams.customer_detail_list;

  vm.fromAction = formParams.fromAction;

  console.log(vm.fromAction);

  vm.billgroup = formParams.billgroup;

  vm.farmer = formParams.farmer;

  vm.current_index = formParams.current_index;

  vm.bill_type = formParams.bill_type;

  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];


  vm.bill_type  = formParams.bill_type

  if(vm.bill_type ==1)
  {
    vm.consignment_type =true;
    vm.direct_bill = false;
    vm.enable_qty_rate = false;
  }
  else if($rootScope.enable_vilasam_for_direct_bills == 1 && vm.bill_type ==2)
  {
    vm.consignment_type =true;
    vm.direct_bill = true;
    vm.enable_qty_rate = true;
  }
  else
  {
    vm.consignment_type =false;
    vm.direct_bill = true;
    vm.enable_qty_rate = true;
  }
 
  vm.initValues = function(){
      vm.default = 0;
      //console.log("a"+formParams.id);
      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Weighment" : "Edit Weighment";
      
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Weighment";
      }
         
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();
      if(vm.from == "farmerbill" && vm.fromAction > 0)
        var post_data = {"id":vm.postData.id, "from":vm.from,"farmer_detail_list":vm.farmer_detail_list };
      else if(vm.from == "customerbill" && vm.fromAction > 0)
        var post_data = {"id":vm.postData.id, "from":vm.from,"customer_detail_list":vm.customer_detail_list };
      else
        var post_data = {"id":vm.postData.id};
         
      
      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
    
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.bill_groups    = response.bill_groups;
      vm.items    = response.items;
      vm.ledgers = response.ledgers;

      vm.customers = response.customers;

      vm.rsSaleDetailList          = response.sale_detail_list;

      vm.general_settings  = response.general_settings; //general setting value 

      //alert(JSON.stringify(response));
      var txtItem = $window.document.getElementById('txtItem');
      if(txtItem != null) txtItem.focus();

      if( vm.postData.id > 0 )
      {
 
          vm.postData = response.data;

          //vm.status_value = response.data.status;

          //alert(JSON.stringify(vm.test_value));
          
          vm.postData.transaction_date = new Date(response.data.transaction_date);
          vm.postData.bill_group       = $filter('filter')(vm.bill_groups, {id: response.data.bill_group_id}, true)[0];
          vm.postData.item             = $filter('filter')(vm.items, {id: response.data.item_id}, true)[0];

          //vm.postData.farmer_ledger = vm.postData.farmer_name;
          //vm.postData.customer_ledger = vm.postData.customer_name;

          vm.postData.customer_ledger  = $filter('filter')(vm.customers, {id: response.data.customer_ledger_id}, true)[0];
          vm.postData.farmer_ledger    = $filter('filter')(vm.ledgers, {id: response.data.farmer_ledger_id}, true)[0];

      }
      else{ 
 
        if(vm.from == "farmerbill" && vm.fromAction > 0)
        {
          vm.postData.id = vm.farmer_detail_list.id;

          vm.postData.unit = vm.farmer_detail_list['item'].unit_name;

          vm.postData.unit_id = vm.farmer_detail_list.unit_id;

          vm.postData.item      = $filter('filter')(vm.items, {id: vm.farmer_detail_list['item'].id}, true)[0];

          //vm.postData.customer_ledger      = $filter('filter')(vm.customers, {id: vm.farmer_detail_list['customer_ledger_id']}, true)[0];

         // vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: vm.billgroup.bill_group_id}, true)[0];

          //if(vm.farmer != undefined) vm.postData.farmer_ledger      = $filter('filter')(vm.ledgers, {id: vm.farmer.farmer_ledger_id}, true)[0];

          vm.postData.no = vm.farmer_detail_list.no;

          vm.postData.weight = vm.farmer_detail_list.weight;

          vm.postData.rate = vm.farmer_detail_list.rate;

          vm.postData.total = vm.farmer_detail_list.total;

          vm.postData.qty = vm.farmer_detail_list.qty;

          vm.postData.vilasam = vm.farmer_detail_list.vilasam;

          vm.farmer_bill_details.splice(vm.current_index, 1);

          vm.rsSaleDetailList = vm.farmer_detail_list['sales_details'];
          // var txtCustomerLedger = $window.document.getElementById('txtCustomerLedger');
          // txtCustomerLedger.focus();
          //console.log(vm.farmer_detail_list);
        }
        else if(vm.from == "customerbill" && vm.fromAction > 0)
        {
          vm.postData.id = vm.customer_detail_list.id;

          vm.postData.unit = vm.customer_detail_list['item'].unit_name;

          vm.postData.unit_id = vm.customer_detail_list.unit_id;

          vm.postData.item      = $filter('filter')(vm.items, {id: vm.customer_detail_list['item'].id}, true)[0];

          //vm.postData.customer_ledger      = $filter('filter')(vm.customers, {id: vm.customer_detail_list['customer_ledger_id']}, true)[0];

         // vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: vm.billgroup.bill_group_id}, true)[0];

          if(vm.farmer != undefined) vm.postData.farmer_ledger      = $filter('filter')(vm.ledgers, {id: vm.farmer.farmer_ledger_id}, true)[0];

          vm.postData.no = vm.customer_detail_list.no;

          vm.postData.rate = vm.customer_detail_list.rate;

          vm.postData.total = vm.customer_detail_list.total;

          vm.postData.qty = vm.customer_detail_list.qty;

          vm.rsSaleDetailList = vm.customer_detail_list['sales_details'];
          //var txtCustomerLedger = $window.document.getElementById('txtCustomerLedger');
          //txtCustomerLedger.focus();
          //console.log(vm.farmer_detail_list);
        }
        else {
          vm.postData.transaction_date = new Date();  
            
          vm.continuous_add = response.general_settings.continuous_add;          

          if((vm.from == "farmerbill" || vm.from == "customerbill") && vm.fromAction == 0)
          {
            //var txtCustomerLedger = $window.document.getElementById('txtCustomerLedger');
           // txtCustomerLedger.focus();
          //vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: vm.billgroup.bill_group_id}, true)[0];

          //vm.postData.farmer_ledger      = $filter('filter')(vm.ledgers, {id: vm.farmer.farmer_ledger_id}, true)[0];

          }
        }
      }

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }



  // vm.modelOptions = {
  //   debounce: {
  //     default: 500,
  //     blur: 250
  //   },
  //   getterSetter: true
  // };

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
      
      /*if(!vm.postData.customer_ledger) vm.postData.errors.customer_ledger = 1;
      else{
        if(angular.isUndefined(vm.postData.customer_ledger.id)) vm.postData.errors.customer_ledger = 1;      
      }*/
      //if(!vm.postData.customer_ledger_id) vm.postData.errors.customer_ledger_id = 1;
      //if(!vm.postData.bill_group) vm.postData.errors.bill_group = 1;
      if(!vm.postData.item) vm.postData.errors.item = 1;
      if(!vm.postData.no) vm.postData.errors.no = 1;
      if(!vm.postData.weight) vm.postData.errors.weight = 1;
      if(vm.enable_qty_rate ==true)
        if(!vm.postData.qty) vm.postData.errors.qty = 1;

      if(vm.bill_type ==1)
        if(!vm.postData.vilasam) vm.postData.errors.vilasam = 1;

      //if(!vm.postData.rate || vm.postData.rate <=0 || vm.postData.rate =='')vm.postData.errors.rate = 1;

      if(vm.from == undefined){
        if(vm.postData.transaction_date == undefined) vm.postData.errors.transaction_date = 1;
        if(!vm.postData.farmer_ledger) vm.postData.errors.farmer_ledger = 1;
        //if(!vm.postData.farmer_ledger_id) vm.postData.errors.farmer_ledger_id = 1;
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
    if(vm.from =='customerbill')
    {
      if(vm.rsSaleDetailList.length == vm.postData.no)
      {
        return true;
      }
      else
      {
          if(vm.postData.unit == "Nos"){
          return true;
          }
          else{
            var params = {"text":"Split Up No's and the Qty Weight Specified should be equal"};
            modalService.errorMessage(params); 
            return false;
          }
      }
    }
    else
    {
      return true;
    }
  }

  //Registration Form Submit
  vm.doSave = function(){

      var post_data = vm.postData;

      post_data.sales_details = vm.rsSaleDetailList;

      if(vm.formValidation() && vm.check() && (vm.from != "farmerbill" && vm.from != "customerbill"))
      {
        vm.doFormat();
        blockUI.start();

        var post_data = vm.postData;

        crudService.GetData(vm.route+'_store', post_data, vm.storeSuccessCallBack, vm.storeErrorCallBack);
      }
      else if(vm.formValidation() && vm.check() && (vm.from == "farmerbill"))
      { 

        if(vm.bill_type ==1 && vm.fromAction ==0)
        {
           var post_data = {"vilasam":vm.postData.vilasam};

           crudService.GetData('vilasam_duplicate_check', post_data, vm.vilasamSuccessCallBack, vm.vilasamErrorCallBack);
        }
        else if(vm.bill_type ==2 && $rootScope.enable_vilasam_for_direct_bills ==1 && angular.isDefined(vm.postData.vilasam) && vm.fromAction ==0)
        {
             var post_data = {"vilasam":vm.postData.vilasam};

             crudService.GetData('vilasam_duplicate_check', post_data, vm.vilasamSuccessCallBack, vm.vilasamErrorCallBack);
          
        }
        else
        {
          $uibModalInstance.close(post_data);
        }
        
      }
      else if(vm.formValidation() && vm.check() && (vm.from == "customerbill"))
      {
        $uibModalInstance.close(post_data);
      }
  }
  vm.doCheckDuplication = function()
  {

    var rs =  $filter('filter')(vm.farmer_bill_details, {vilasam: vm.postData.vilasam}, true)[0];
    if(angular.isDefined(rs))
    {
      modalService.errorMessage({"text":"Vilasam already exist."});
      return false;
    }
    else
      return true;
  }

  vm.vilasamSuccessCallBack = function (response) {

    if(response ==0 && vm.bill_type ==1)
    {
      var post_data = vm.postData;
      $uibModalInstance.close(post_data);
    }
    else if(vm.bill_type ==2 && response ==0)
    {
      if(vm.doCheckDuplication()==true)
      {
         var post_data = vm.postData;
         $uibModalInstance.close(post_data);
      }
    }
    else
    {
        var params = {"text":"vilasam already taken"};
        modalService.errorMessage(params);

        return false; 
    }
  
  }

  vm.vilasamErrorCallBack = function (response) {
  
  }


  vm.storeSuccessCallBack = function (response) {
      
      var actionName = "ADD";
      if(vm.postData.id >0 )
      {
          actionName = "UPDATE";
      }
      modalService.successMessage({'text':$filter('translate')('form.common.'+actionName)});

      if(vm.postData.id == 0) // 0 =>  Sale created here so we leave it window after add the record. 
      {
        if(vm.continuous_add == 1)
        {
          vm.isContinuousAdd = true;

          vm.postData.item = undefined;
          vm.postData.no = "";
          vm.postData.unit = "";
          vm.postData.qty = "";
          vm.postData.rate = "";
          vm.postData.total = "";
          vm.rsSaleDetailList = [];
          $scope.$broadcast('autoFocus');
          // var txtItem = $window.document.getElementById('txtItem');
          // if(txtItem != null) txtItem.focus();
        }
        else
        {
          $uibModalInstance.close(response);
        }
      }
      else
      {
        $uibModalInstance.close(response);

      }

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

  // vm.complete = function(farmer)
  // {
  //   if(angular.isUndefined(vm.ledgers)){
     
  //     }
    
  // }
  vm.index =0;
  vm.dataSuccess = function(response)
  {
    vm.ledgers = response;
    vm.total_ledgers = response;
    if(vm.ledgers.length == 0)
    {
      vm.postData.farmer_ledger    = '';
      vm.postData.farmer_ledger_id = '';
      vm.ledgers = undefined;
      vm.total_ledgers = undefined;
      vm.index =0;
    }

    if(vm.ledgers.length>0)
    {
      vm.idSelectedRow = vm.ledgers[0].id;       
    }else{
      vm.idSelectedRow = undefined;
    }

  }

  vm.dataError = function(response)
  {
    console.log(response);
  }

  vm.fillTextbox=function(data){
    vm.postData.farmer_ledger    = data.name;
    vm.postData.farmer_ledger_id = data.id;
    vm.ledgers = undefined;
    vm.total_ledgers = undefined;
    vm.index =0;
  }

  vm.setNavigateRow = function(event){       
    switch(event.which) 
     {
              
         case 13:
             if(angular.isUndefined(vm.ledgers) && vm.postData.farmer_ledger){
                var post_data = {"farmer_name":vm.postData.farmer_ledger};
                crudService.GetData(vm.route+'_farmer', post_data, vm.dataSuccess, vm.dataError);  
                break;
              }              
             if(vm.ledgers.length > 0){
                vm.fillTextbox(vm.ledgers[vm.index]);
             }
             break;
         case 38: 
             if(vm.index >0){ 
              vm.index = vm.index-1;
              vm.idSelectedRow = vm.ledgers[vm.index].id; 
              return;   
             }             
             break;
         case 40:  
            if(vm.index<vm.ledgers.length-1){ 
              vm.index = vm.index+1;
              vm.idSelectedRow = vm.ledgers[vm.index].id; 
              return;                           
            }
         case 8:
         case 46:               
              if(!vm.postData.farmer_ledger)     {
                  vm.ledgers = undefined;
                  vm.total_ledgers = undefined;
                  vm.index = 0;
                  break;
              }
          default:              
              if(vm.postData.farmer_ledger.length != 0 && angular.isDefined(vm.total_ledgers)){                
               vm.ledgers1=[];
               for(var i=0; i < vm.total_ledgers.length; i++){                                        
                   if(vm.total_ledgers[i].name.substring(0,vm.postData.farmer_ledger.length).toLowerCase() === vm.postData.farmer_ledger.toLowerCase()){                                                
                       vm.ledgers1.push(vm.total_ledgers[i]);
                   }
               }
              vm.ledgers = vm.ledgers1;
              if(vm.ledgers.length>0)
              {
                vm.index =0;
                vm.idSelectedRow = vm.ledgers[0].id;       
              }else{
                vm.idSelectedRow = undefined;
              }
            }
            break;

     }          
  }

    //   vm.showCustomerList = function(event)
    //   {
    //      // var post_data = {"customer_name":vm.postData.customer_ledger}
    //      // crudService.GetData(vm.route+'_customer', post_data, vm.customerDataSuccess, vm.customerDataError);      
    //     switch(event.which) 
    //      {              
    //          case 13:
    //              if(angular.isUndefined(vm.customer_ledgers) && vm.postData.customer_ledger){
    //                 var post_data = {"customer_name":vm.postData.customer_ledger};
    //                 crudService.GetData(vm.route+'_customer', post_data, vm.customerDataSuccess, vm.customerDataError); 

    //                  //break;
    //              }              
    //              // if(vm.ledgers.length > 0){
    //              //    vm.fillTextbox(vm.ledgers[vm.index]);
    //              // }
    //              //break;
    //       }
    //   }

    // vm.customerDataSuccess = function(response)
    //   {    
    //     vm.customer_ledgers = response;      
    //     // vm.total_ledgers = response;
    //     // if(vm.ledgers.length == 0)
    //     // {
    //     //   vm.postData.farmer_ledger    = '';
    //     //   vm.postData.farmer_ledger_id = '';
    //     //   vm.ledgers = undefined;
    //     //   vm.total_ledgers = undefined;
    //     //   vm.index =0;
    //     // }

    //     // if(vm.ledgers.length>0)
    //     // {
    //     //   vm.idSelectedRow = vm.ledgers[0].id;       
    //     // }else{
    //     //   vm.idSelectedRow = undefined;
    //     // }

    //   }

      // vm.customerDataError = function(response)
      // {
      //   console.log(response);
      // }

      //  $scope.stateComparator = function (state, viewValue) {      
      //       return viewValue === secretEmptyKey || (''+state).toLowerCase().indexOf((''+viewValue).toLowerCase()) > -1;
      //   };

      //     $scope.startsWith = function (state, viewValue) {         
      //      return state.substring(0, viewValue.length).toLowerCase() == viewValue.toLowerCase();
      //    };

      // $scope.onFocus = function (e) {               
      //       $timeout(function () {
      //         $(e.target).trigger('input');
      //         $(e.target).trigger('change'); // for IE
      //       });
      //     };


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


  vm.doShowLedgerList = function(customer)
  {
    /*if(customer.length >= 3)
    {*/
      var params = {"account_type_id":3, "customer_name": customer};
      
      modalService.doShowLedgerList(params, vm.ledgerSuccessCallBack, vm.generalErrorCallBack);
    /*}*/
  }

  vm.ledgerSuccessCallBack = function (response) 
  {
    vm.postData.customer_ledger_id   = response.id;
    vm.postData.customer_ledger      = response.name;    
  }

  vm.generalErrorCallBack = function (response) {
    vm.postData.customer_ledger_id   = "";
    vm.postData.customer_ledger      = ""; 
  }
  
  vm.doChangeItem = function()
  {
    vm.postData.rate = vm.postData.item.rate;
    vm.postData.unit = vm.postData.item.unit_name;
    vm.postData.unit_id = vm.postData.item.unit_id;

    vm.postData.no = "";
    vm.postData.qty = "";

    vm.rsSaleDetailList = [];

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

    // if($rootScope.calculate_qty_from_consignment_bill ==1 && vm.bill_type ==1)
    // {
    //    var calcValue = (parseFloat(vm.postData.no) * parseFloat(vm.postData.weight)).toFixed(3);
    //    vm.postData.qty = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(3);
    // }

    if(vm.bill_type ==2)
    {
       var calcValue = parseFloat(vm.postData.weight).toFixed(3);
       vm.postData.qty = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(3);
    }

      // if(vm.postData.unit == "Nos")
      // {
      //   vm.postData.qty = vm.postData.no;
      // }

    var calcValue = (parseFloat(vm.postData.qty) * parseFloat(vm.postData.rate)).toFixed(2);
    vm.postData.total = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

    // if(vm.postData.unit == "Nos")
    // {
    //   var calcValue = (parseFloat(vm.postData.no) * parseFloat(vm.postData.rate)).toFixed(2);
    //   vm.postData.total = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);
    // }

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
  {   if(vm.postData.unit == "Kgs" && vm.postData.no != 0)
      {
        var params = {};
        params = {"url":"transaction/sale/weight_page.html", "controller":"weightAddEditCtrl", "formParams":{"no": vm.postData.no, "qty": vm.postData.qty, "recordList" : vm.rsSaleDetailList}};
     

        modalService.windowNormal("md", params, vm.successCallbackAddModule1, vm.errorCallbackAddModule1);
     }
  }

 vm.successCallbackAddModule1 = function(response)
  {
    var txtRate = $window.document.getElementById('txtRate');

    vm.rsSaleDetailList          = response.weightlist;
    vm.postData.sales_details = vm.rsSaleDetailList;
    vm.postData.qty = response.qty;
    
    vm.doFormat();

    //txtRate.focus();
    txtRate.select();
    
  }

  vm.errorCallbackAddModule1 = function(response)
  {
    //noop      
  }      
 //  $(document).keydown(function (e) {
    
 //    switch(e.which) 
 //    {
 //        case 38:
 //            console.log('up');
 //            //$('#goto_prev').trigger('click');
 //            break;
 //        case 40:
 //            console.log('down');
 //            //$('#goto_next').trigger('click');
 //            break;
 //    }

 // });
}]);

app.controller('weightAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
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


  //https://stackoverflow.com/questions/11581209/pagination-on-a-list-using-ng-repeat   ------>reference url
app.filter('startFrom', function() {
      return function(input, start) {
          start = +start; //parse to int
          return input.slice(start);
      }

});


  /*app.controller('salePrintCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
  function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
  {
    

    var vm = this;
    vm.route = "sale";

    vm.postData = {};

    vm.select_row = formParams.id;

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


    vm.initValues = function(){
        vm.default = 0;

        vm.formTitle = "Print";     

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
    
    vm.doSearch = function()
      {
         //alert(vm.postData.search_date);
          var post_data = {search_date : moment(vm.postData.search_date).format("YYYY-MM-DD")};
      
          crudService.GetData(vm.route+'_search', post_data, vm.searchSuccessCallBack, vm.searchErrorCallBack);

          $uibModalInstance.close(post_data); 
      }

      vm.searchSuccessCallBack = function(response)
      {
         
      }

      vm.searchErrorCallBack = function(response)
      {
        alert("Something went wrong");
      }

  }]);
  */