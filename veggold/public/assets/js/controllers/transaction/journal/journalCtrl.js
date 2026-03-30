'use strict';
app.controller('journalCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "journal";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'journals.id', type:'int', name:"Journal No"},
    {id:2, field:'journals.journal_date', type:'date', name:"Date"},
    {id:3, field:'from_ledgers.name', type:'str', name:"From Ledger"},
    {id:4, field:'to_ledgers.name', type:'str', name:"To Ledger"}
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
    vm.from_ledgers          = response.ledgers; 
    vm.to_ledgers            = response.ledgers;

    vm.general_settings  = response.general_settings;

    vm.print_option = response.general_settings.print_option;
    vm.continuous_add = response.general_settings.continuous_add;
  }

  //vm.initialPageLoad();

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
        vm.db_operation = undefined;
        if(fromAction == 0)
        {
          vm.db_operation = "ADD";
        }
        var params = {"url":"transaction/journal/page.html", "controller":"journalAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode}};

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
        if(vm.selectedRecord.max_id != vm.selectedRecord.id){
              var params = {"text":"If you want edit this journal Please delete previous ledger journal"};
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
        if(vm.selectedRecord.max_id != vm.selectedRecord.id){
              var params = {"text":"If you want delete this journal Please delete previous ledger journal"};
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
                                    "formHeading":$filter('translate')('form.module.common.JOURNAL'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function (response) {
      
       if(angular.isDefined(vm.db_operation))
        {
          if(vm.db_operation == 'ADD' && vm.print_option == 1)
          {
            vm.journal_id = response.data.id;
            var params = "";

            params = {"url":"common/continuous_print.html", 
                      "controller":"recordContinuousPrintCtrl", 
                      "formParams":{"id":0, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.JOURNAL'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnPrint, vm.returnPrintError);

          }           
          
        }
        vm.db_operation = undefined;
        vm.init();
    }

    vm.journal_print = false;

    vm.returnPrint = function(response)
    { 
      vm.idSelectedRow =  vm.journal_id;
      vm.journal_print = true;
      vm.doPrint(1);
    }


    vm.returnPrintError = function(response)
    {
      if(vm.continuous_add == 1)
      {
        vm.doCreate(0);
      }
    }

    vm.returnSaveError = function () {
        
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
      if(vm.journal_print == true)
        { 
          if(vm.continuous_add == 1)
          {
            vm.doCreate(0);
            vm.journal_print = false;
          }
        }
    }

    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/journal/filter_page.html", "controller":"journalFilterPageCtrl", 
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

app.controller('journalAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http)
{
  var vm = this;
  vm.route = "journal";

  vm.postData = {};

  vm.view_mode = formParams.view_mode;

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

      vm.formTitle = (vm.postData.id == 0) ? "Add Journal" : "Edit Journal";
      
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Journal";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.from_ledgers          = response.ledgers; //Store Original Record
      vm.to_ledgers            = response.ledgers;

      vm.general_settings  = response.general_settings; //general setting value 

      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;
          
          vm.postData.journal_date        = new Date(response.data.journal_date);

          vm.postData.from_ledger      = $filter('filter')(vm.from_ledgers, {id: response.data.from_ledger_id}, true)[0];

          vm.postData.to_ledger      = $filter('filter')(vm.to_ledgers, {id: response.data.to_ledger_id}, true)[0];

          vm.postData.closing_balance_from = response.data.from;

          vm.postData.closing_balance_to = response.data.to;

      }else{
          vm.postData.journal_date = new Date();

          vm.print_option = response.general_settings.print_option;

          vm.continuous_add = response.general_settings.continuous_add;


          if($rootScope.super_admin == 0 && $rootScope.menu_pages.top_menu.top_menu_edit_days >0)
          { 

            var d = new Date();

            d.setDate(d.getDate() - parseInt($rootScope.menu_pages.top_menu.top_menu_edit_days));

            d = moment(d).format("YYYY-MM-DD")
 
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
      if(!vm.postData.to_ledger) vm.postData.errors.to_ledger = 1;

      if(vm.postData.journal_date == undefined) vm.postData.errors.journal_date = 1;
      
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
        if(leder_type == 5)vm.noFrom = false;
        if(leder_type == 3)vm.noTo = false;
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
          vm.postData.remarks     = "";
          vm.postData.closing_balance_from = "";
          vm.postData.closing_balance_to = "";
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
      
          params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'journal', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData)}};
          
          modalService.windowNormal("lg", params, vm.successCallbackAddNewModule, vm.errorCallbackAddNewModule);
    }

    vm.successCallbackAddNewModule = function(response)
    {
      if(vm.addModule == 'farmer')
      {
        vm.from_ledgers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.from_ledger = $filter('filter')(vm.from_ledgers, {id: response.rs.id}, true)[0];
      }

      if(vm.addModule == 'cash_ac')
      {
        vm.to_ledgers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.to_ledger = $filter('filter')(vm.to_ledgers, {id: response.rs.id}, true)[0];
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
        vm.postData.closing_balance_from = response.index[0]['closing_balance'];
      }
      if(vm.change == 'to')
      {
        vm.postData.closing_balance_to = response.index[0]['closing_balance'];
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
  }    
}]);