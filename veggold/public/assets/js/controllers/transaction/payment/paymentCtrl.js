'use strict';
app.controller('paymentCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "payment";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;
  vm.continuous_add = $rootScope.continuous_add;
  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'payments.id', type:'int', name:"Payment No"},
    {id:2, field:'payments.payment_date', type:'date', name:"Date"},
    {id:3, field:'from_ledgers.name', type:'str', name:"From Ledger"},
    {id:4, field:'to_ledgers.name', type:'str', name:"To Ledger"}
  ];  

  vm.hide_discount = $rootScope.hide_discount;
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
    vm.from_ledgers          = response.from_ledgers; 
    vm.to_ledgers            = response.to_ledgers; 
    vm.general_settings  = response.general_settings;

    vm.print_option = $rootScope.print_option;
    vm.continuous_add = $rootScope.continuous_add;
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
    
    vm.from_ledgers          = response.from_ledgers;
    vm.to_ledgers            = response.to_ledgers;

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
        vm.db_operation = undefined;
        if(fromAction == 0)
        {
          vm.db_operation = "ADD";
        }
        else
          vm.db_operation = "EDIT";

        var params = {"url":"transaction/payment/page.html", "controller":"paymentAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode, "continuous_add_date" : vm.continuous_add_date,'max_id':(fromAction == 0) ? 0 : vm.selectedRecord.max_id}};

        modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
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
        if(vm.selectedRecord.farmer_bill_id > 0){
              var params = {"text":"This Payment generated from Farmer bill module. So can't edit"};
              modalService.errorMessage(params);
              return false;
        }
        if(vm.selectedRecord.max_id != vm.selectedRecord.id){
              var params = {"text":"If you want edit this record Please delete previous ledger payment"};
              modalService.errorMessage(params);
              return false;
        }
        if(vm.checkActionCanDo())
        {
            if(helperService.editDeleteValidationDays(vm,"edit"))
              vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.selectedRecord.farmer_bill_id > 0){
                var params = {"text":"This Payment generated from Farmer bill module. So can't delete"};
                modalService.errorMessage(params);
                return false;
        }
        if(vm.selectedRecord.max_id != vm.selectedRecord.id){
                var params = {"text":"If you want delete this record Please delete previous ledger payment"};
                modalService.errorMessage(params);
                return false;
        }
        
        if(helperService.editDeleteValidationDays(vm,"delete") == false) return false;

        if(vm.checkActionCanDo())
        {
            vm.db_operation = "DEL";
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.PAYMENT'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function (response) {
        if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
        {
          vm.continuous_add_date = response.data.payment_date;
        }
        if(angular.isDefined(vm.db_operation))
        {
          if(vm.db_operation == 'ADD' && vm.print_option == 1)
          {
            vm.payment_id = response.data.id;
            var params = "";

            params = {"url":"common/continuous_print.html", 
                      "controller":"recordContinuousPrintCtrl", 
                      "formParams":{"id":0, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.PAYMENT'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnPrint, vm.returnPrintError);

          }           
          
        }
        vm.db_operation = undefined;
        if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
        {
          vm.doCreate(0);
        }        
        vm.init();
    }

    vm.payment_print = false;

    vm.returnPrint = function(response)
    { 
      vm.idSelectedRow =  vm.payment_id;
      vm.payment_print = true;
      vm.doPrint(1);
    }


    vm.returnPrintError = function(response)
    {
      if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
      {
        vm.doCreate(0);
      }
    }

    vm.returnSaveError = function (response) {
        //error
      if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
      {
        vm.continuous_add_date = undefined;
      }
    }
 
    vm.doPrint = function(val)
    {
      if(val == 1)
      {
        if(angular.isDefined(vm.totalRecords))  
        {      
          if(parseFloat(vm.totalRecords) > 0)  
          {
            var post_data = {"id": vm.idSelectedRow,"print_type": "print"};
            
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
            post_data.type = {"print_type": "bulk_print"};        
            
            crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
          }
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
        if(vm.payment_print == true)
        { 
          if(vm.continuous_add == 1)
          {
            vm.doCreate(0);
            vm.payment_print = false;
          }
        }
    }

    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/payment/filter_page.html", "controller":"paymentFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'from_ledgers': vm.from_ledgers,
                    'to_ledgers':vm.to_ledgers,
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

app.controller('paymentAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http)
{
  var vm = this;
  vm.route = "payment";

  vm.postData = {};

  vm.hide_discount = $rootScope.hide_discount;
  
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


  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Payment" : "Edit Payment";

      if(vm.view_mode == false)
      {
        vm.formTitle = "View Payment";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.from_ledgers          = response.from_ledgers; //Store Original Record
      vm.to_ledgers            = response.to_ledgers;

      vm.general_settings  = response.general_settings; //general setting value 

      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;
          
          vm.postData.payment_date        = new Date(response.data.payment_date);

          vm.postData.from_ledger      = $filter('filter')(vm.from_ledgers, {id: response.data.from_ledger_id}, true)[0];

          vm.postData.to_ledger      = $filter('filter')(vm.to_ledgers, {id: response.data.to_ledger_id}, true)[0];

          if(vm.postData.amount > 0 && vm.postData.nett_amount > 0)
          {
            vm.amount_value = false;
            vm.nett_value = true;
          }

          if(vm.postData.discount == 0 && vm.postData.discount_amount != 0)
          {
            vm.discount_value = true;
            vm.discount_amount_value = false;
          }

          if(vm.postData.discount != 0 && vm.postData.discount_amount != 0)
          {
            vm.discount_amount_value = true;
            vm.discount_value = false;
          }

          vm.closing_balance_from = response.data.from;

          vm.closing_balance_to = response.data.to;

      }else{


          if(angular.isDefined(formParams.from_module)){
              if(formParams.from_module == "farmerBill"){                
                vm.postData.to_id   = formParams.ledger_id;
                vm.postData.to_ledger_id = formParams.ledger_id;
                vm.postData.to_ledger = formParams.ledger_name;
                vm.postData.amount = formParams.balance_amount;   
                vm.postData.closing_from_balance    =   formParams.balance; 
                vm.postData.nett_amount   = formParams.balance_amount; 
                vm.postData.previous_balance   = formParams.previous_balance;       
              }
          }

          if(angular.isUndefined(vm.continuous_add_date))
            vm.postData.payment_date = new Date();
          else
            vm.postData.payment_date  =  new Date(vm.continuous_add_date);

          vm.postData.discount = response.general_settings.discount_percent;
          vm.print_option = $rootScope.print_option;
          vm.postData.from_ledger      = $filter('filter')(vm.from_ledgers, {id: vm.general_settings.payment_cash_account_id}, true)[0];
          vm.continuous_add = $rootScope.continuous_add;

          if(response.general_settings.discount_percent > 0)
          {
            vm.discount_amount_value = true;
          }

          
          if($rootScope.super_admin == 0 && $rootScope.menu_pages.top_menu.top_menu_edit_days >0)
          { 

            var d = new Date();

            d.setDate(d.getDate() - parseInt($rootScope.menu_pages.top_menu.top_menu_edit_days));

            d= moment(d).format("YYYY-MM-DD")
 
            vm.datepickerOptions = {
              minDate: d
            };

          }
    

          vm.doFormat();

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

  //This method uses for form validation
  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      
      if(!vm.postData.from_ledger) vm.postData.errors.from_ledger = 1;
      // else{
      //   if(angular.isUndefined(vm.postData.from_ledger.id)) vm.postData.errors.from_ledger = 1;      
      // }
      if(!vm.postData.to_ledger) vm.postData.errors.to_ledger = 1;
      // else{
      //   if(angular.isUndefined(vm.postData.to_ledger.id)) vm.postData.errors.to_ledger = 1;      
      // }

      if(vm.postData.payment_date == undefined) vm.postData.errors.payment_date = 1;
      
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

  //Registration Form Submit
  vm.doSave = function(){
      if(vm.formValidation())
      { 
        vm.doFormat();
        blockUI.start();

        var post_data = vm.postData;
        vm.postData.transaction_time = "1970-01-01T"+moment(vm.postData.transaction_time).format("HH:mm");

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
      
      if(vm.postData.id == 0) // 0 =>  Sale created here so we leave it window after add the record. 
      {
        if(vm.print_option == 1)
        {
          $uibModalInstance.close(response);
        }

        if(vm.continuous_add == 1)
        {
          vm.isContinuousAdd = true;

          vm.postData.from_ledger = undefined;
          vm.postData.to_ledger   = undefined;  
          vm.postData.amount      = 0.00;
          vm.postData.nett_amount = 0.00;
          vm.postData.discount_amount  = 0.00;
          vm.postData.remarks     = "";
          vm.closing_balance_from = "";
          vm.closing_balance_to = "";
          vm.doFormat();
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
  //*** Form Submission ==> END ***


    vm.AddNewModule = function(toControl)
    {
      vm.addModule = toControl;
      var params = {};



      if(vm.addModule == 'cash_ac')
      {
          params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'payment', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 2}};
          
      }

      if(vm.addModule == 'farmer')
      {
          params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'payment', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 5}};
         
      }
          modalService.windowNormal("lg", params, vm.successCallbackAddNewModule, vm.errorCallbackAddNewModule);
    }

    vm.successCallbackAddNewModule = function(response)
    {
      if(vm.addModule == 'cash_ac')
      {
        vm.from_ledgers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.from_ledger = $filter('filter')(vm.from_ledgers, {id: response.rs.id}, true)[0];
      }

      if(vm.addModule == 'farmer')
      {
        //vm.to_ledgers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.to_ledger = response.rs; //$filter('filter')(vm.to_ledgers, {id: response.rs.id}, true)[0];
      }
    }

    vm.errorCallbackAddNewModule = function(response)
    {
      //noop  
    }    


    var currentDay = moment(new Date()).format("YYYY-MM-DD");

    vm.doChangeClosingBalance = function(toControl)
    {
      vm.change = toControl;
      var post_data = {};

      if(vm.change == 'from')
      {
          var post_data = {ledger: vm.postData.from_ledger.id, current_date : currentDay};
          
      }
      if(vm.change == 'to')
      {
          var post_data = {ledger: vm.postData.to_ledger.id, current_date : currentDay};
         
      }
          crudService.GetData('ledger_list_by_closing_balance', post_data, vm.successCallbackBalance, vm.errorCallbackBalance);
    }

    vm.successCallbackBalance = function(response)
    {
      if(vm.change == 'from')
      {
        vm.closing_balance_from = response.index[0]['closing_balance'];
      }
      if(vm.change == 'to')
      {
        vm.closing_balance_to = response.index[0]['closing_balance'];

        vm.postData.previous_balance = response.index[0]['closing_balance'];
      }

    }

    vm.errorCallbackBalance = function(response)
    {
      //noop  
    } 

  vm.doFormat = function () {


      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.amount));
      vm.postData.amount =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.nett_amount));
      vm.postData.nett_amount =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.discount));
      vm.postData.discount =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.discount_amount));
      vm.postData.discount_amount =  formatValue.toFixed(2);

      vm.postData.closing_balance = (parseFloat(vm.postData.previous_balance) + parseFloat(vm.postData.nett_amount)).toFixed(2);


  } 


  vm.amount = 0;
  vm.netamount = 0;
  vm.nett_calc = false;

  vm.amount_gotfocus = function()
  {
    if(vm.postData.amount == "") 
      vm.postData.amount ="0.00";
      vm.amount = vm.postData.amount;
  }

  vm.amount_lostfocus = function()
  {   
   if(vm.postData.amount == "" || angular.isUndefined(vm.postData.amount)) 
      vm.postData.amount ="0.00"; 
    if(vm.amount != vm.postData.amount){
      vm.nett_calc = false;
      vm.doCalculation();
    }

    if(vm.postData.amount > 0)
    {
      vm.nett_value = true;
    }
    else
    {
      vm.nett_value = false;
    }
  } 

  vm.netamount_gotfocus = function()
  {
    if(vm.postData.nett_amount == "") 
      vm.postData.nett_amount ="0.00";
    vm.netamount = vm.postData.nett_amount;
  }

  vm.netamount_lostfocus = function()
  {    
    if(vm.postData.nett_amount == "" || angular.isUndefined(vm.postData.nett_amount)) 
      vm.postData.nett_amount ="0.00";
    if(vm.netamount != vm.postData.nett_amount){
      vm.nett_calc = true;
      vm.doCalculation();
    }
    if(vm.postData.nett_amount > 0)
    {
      vm.amount_value = true;
    }
    else
    {
      vm.amount_value = false;
    }   
  } 

  vm.discount_lostfocus = function()
  {    
    if(vm.postData.discount == "" || angular.isUndefined(vm.postData.discount)) 
      vm.postData.discount ="0.00";

    if(vm.postData.discount > 0)
    {
      vm.discount_amount_value = true;
       vm.discount_value = false;
    }
    else
    {
      vm.discount_amount_value = false;
      vm.postData.discount_amount = 0.00;
      vm.discount_value = true;
    }
  
      vm.doCalculation();
  } 

  vm.discountamount_lostfocus = function()
  {    
    if(vm.postData.discount_amount == "" || angular.isUndefined(vm.postData.discount_amount)) 
      vm.postData.discount_amount ="0.00";

    if(vm.postData.discount_amount > 0)
    {
      vm.discount_value = true;
    }
    else
    {
      vm.discount_value = false;
    }
  
      vm.doCalculation();
  } 

  vm.doCalculation = function()
  {
        // if(vm.nett_calc == true){
        //   if(vm.postData.discount != 0){
              
        //       var calcValue = ((parseFloat(vm.postData.nett_amount) * parseFloat(vm.postData.discount)) / 100).toFixed(2);
        //       vm.postData.discount_amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

        //       var calcAmount = ((parseFloat(vm.postData.nett_amount) - parseFloat(vm.postData.discount_amount))).toFixed(2);
        //       vm.postData.amount = helperService.currencyToNumber($filter('number')(calcAmount)).toFixed(2);
        //   }
        //   else{
        //       var calcTest = ((parseFloat(vm.postData.nett_amount) - parseFloat(vm.postData.discount_amount))).toFixed(2);
        //       vm.postData.amount = helperService.currencyToNumber($filter('number')(calcTest)).toFixed(2);
        //   }
        // }
        // else{
        //   if(vm.postData.discount != 0 && angular.isDefined(vm.postData.discount)){
              
              // var calcValue = ((100 * parseFloat(vm.postData.amount)) / (100 - parseFloat(vm.postData.discount))).toFixed(2);
              // vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

              // var calcAmount = ((parseFloat(vm.postData.nett_amount) - parseFloat(vm.postData.amount))).toFixed(2);
              // vm.postData.discount_amount = helperService.currencyToNumber($filter('number')(calcAmount)).toFixed(2);
        //   }
        //   else{
              
        //       var calcRate = ((parseFloat(vm.postData.amount) + parseFloat(vm.postData.discount_amount))).toFixed(2);

        //       vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcRate)).toFixed(2);
        //   }
        // }

    console.log( vm.discount_value);

     if(angular.isDefined(vm.postData.discount) && vm.discount_value == false){

              var calcValue = (( parseFloat(vm.postData.discount) * parseFloat(vm.postData.amount)) / 100).toFixed(2);
              vm.postData.discount_amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);



              var calcRate = ((parseFloat(vm.postData.amount) + parseFloat(vm.postData.discount_amount))).toFixed(2);
              vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcRate)).toFixed(2);
     }
     else
     {

              var calcValue = (( parseFloat(vm.postData.discount_amount) / parseFloat(vm.postData.amount)) * 100).toFixed(2);
              vm.postData.discount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

              var calcRate = ((parseFloat(vm.postData.amount) + parseFloat(vm.postData.discount_amount))).toFixed(2);
              vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcRate)).toFixed(2);
     }
        vm.doFormat();
  } 

}]);