'use strict';
app.controller('transferCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "transfer";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;
  vm.continuous_add = $rootScope.continuous_add;
  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'transfers.id', type:'int', name:"Transfer No"},
    {id:2, field:'transfers.transfer_date', type:'date', name:"Date"},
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
    vm.from_customers = response.customers;
    vm.to_customers = response.customers;
    vm.items = response.items;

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

    vm.items = response.items;
    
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
        var params = {"url":"transaction/transfer/page.html", "controller":"transferAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode}};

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
        if(vm.checkActionCanDo())
        {
            vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {   
            vm.db_operation = "DEL";
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.TRANSFER'),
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
            vm.transfer_id = response.data.id;
            var params = "";

            params = {"url":"common/continuous_print.html", 
                      "controller":"recordContinuousPrintCtrl", 
                      "formParams":{"id":0, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.TRANSFER'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnPrint, vm.returnPrintError);

          }           
          
        }
        vm.db_operation = undefined;
        vm.init();
    }

    vm.transfer_print = false;

    vm.returnPrint = function(response)
    { 
      vm.idSelectedRow =  vm.transfer_id;
      vm.transfer_print = true;
      vm.doPrint('from');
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

    vm.doPrint = function(toControl)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        {
          vm.print_option = toControl;

          var post_data = {"id": vm.idSelectedRow, "type": vm.print_option};
      
          crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
        }
      }
    }

    vm.doBulkPrint = function(toControl)
    {
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        {
          vm.print_option = toControl;

          var post_data = vm.formPostData();

          post_data.type = {"type": vm.print_option,"print_type": "bulk_print"};
      
          crudService.GetData(vm.route+'_bulk_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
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
      if(vm.transfer_print == true)
        { 
          if(vm.continuous_add == 1)
          {
            vm.doCreate(0);
            vm.transfer_print = false;
          }
        }
    }

    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.report_type = reportType;      
      var params = {"url":"enquiry/transfer/filter_page.html", "controller":"transferFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'from_customers': vm.from_customers,
                    'to_customers':vm.to_customers,
                    'items':vm.items,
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

app.controller('transferAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http)
{
  var vm = this;
  vm.route = "transfer";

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
     
      vm.formTitle = (vm.postData.id == 0) ? "Add Tansfer" : "Edit Transfer";

      if(vm.view_mode == false)
      {
        vm.formTitle = "View Transfer";
      }
    
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){

    if( vm.postData.id > 0 )
      {
        vm.from_ledgers = response.from_ledgers;

        /*vm.doChangeDate();
*/      }
      else
      {
        vm.doChangeDate();
      }    
     
     vm.items    = response.items;

     vm.from_ledgers = response.customers;

     vm.to_ledgers = response.customers;

     vm.rsTransactionDetailList  = response.detail_list;

     vm.rsTransactionDetailListDelete = [];

     vm.general_settings  = response.general_settings; //general setting value 

         
      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;

          //opening value

          vm.postData.opening_balance_from =  response.data.opening_balance_from;

          vm.opening_balance_from = vm.customCrDrNumber(vm.postData.opening_balance_from);

          vm.postData.opening_balance_to =  response.data.opening_balance_to;

          vm.opening_balance_to = vm.customCrDrNumber(vm.postData.opening_balance_to);


          //closing value
          vm.postData.closing_balance_from =  response.data.closing_balance_from;

          vm.closing_balance_from = vm.customCrDrNumber(vm.postData.closing_balance_from);

          vm.postData.closing_balance_to =  response.data.closing_balance_to;

          vm.closing_balance_to = vm.customCrDrNumber(vm.postData.closing_balance_to);


          
          vm.postData.transfer_date        = new Date(response.data.transfer_date);

          vm.postData.from_ledger      = $filter('filter')(vm.from_ledgers, {id: response.data.from_ledger_id}, true)[0];

          vm.postData.to_ledger      = $filter('filter')(vm.to_ledgers, {id: response.data.to_ledger_id}, true)[0];
                              
      }else{
          vm.postData.transfer_date = new Date();

          vm.print_option = response.general_settings.print_option;

          vm.continuous_add = response.general_settings.continuous_add;

          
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
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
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

  //customer bill delete general setting
  
  //This method uses for form validation
  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      
      if(vm.postData.transfer_date == undefined) vm.postData.errors.transfer_date = 1;
      if(!vm.postData.from_ledger) vm.postData.errors.from_ledger = 1;
      if(!vm.postData.to_ledger) vm.postData.errors.to_ledger = 1;
            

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
          if(vm.postData.from_ledger == vm.postData.to_ledger){
            var params = {"text":"From and To Customer Name is Same. Please Change To Customer Name "};
            modalService.errorMessage(params);
            return false;
          }

     // if(vm.doCheckDetailsFilled() == false) return false;

        blockUI.start();

        var post_data = vm.postData;

        post_data.transaction_detail_list = vm.rsTransactionDetailList;
          
        post_data.transaction_detail_list_delete = angular.isDefined(vm.rsTransactionDetailListDelete) ? vm.rsTransactionDetailListDelete : [];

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

          vm.rsTransactionDetailList = [];
          
          vm.postData.from_ledger = undefined;
          vm.postData.to_ledger   = undefined;

          vm.opening_balance_from = "";
          vm.opening_balance_to   = "";
          vm.closing_balance_from = "";
          vm.closing_balance_to   = "";

          vm.postData.add_amount = "";
          vm.postData.less_amount = "";
          vm.postData.add_description = "";
          vm.postData.less_description = "";
          vm.postData.nett_amount = 0.00;

          vm.postData.total_no = "";
          vm.postData.total_qty = "";
          vm.postData.from_total_amount = "";
          vm.postData.total_amount = "";

          vm.postData.closing_balance_to = "";
          vm.postData.closing_balance_from = "";
          vm.doFormatPage();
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

  vm.doChangeDate = function()
  {
    vm.postData.from_ledger = undefined;
    var post_data = {/*from_ledger: vm.postData.from_ledger, */transfer_date : moment(vm.postData.transfer_date).format("YYYY-MM-DD")};
    
    crudService.GetData('change_customer_dropdown_item', post_data, changeSuccessCallBack, changeErrorCallBack);

  }

  function changeSuccessCallBack (response)
  {
      vm.from_ledgers = response.data;   
  }

  function changeErrorCallBack (response)
  {
    alert("Error - From Customer List fetch.");
  }

  vm.setSelectedRow = function(record){
    vm.idSelectedRow = record.id;
    vm.selectedRecord = record;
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
        vm.postData.opening_balance_from = response.index[0]['closing_balance'];

        vm.opening_balance_from = vm.customCrDrNumber(vm.postData.opening_balance_from);
      }
      if(vm.change == 'to')
      {
        vm.postData.opening_balance_to = response.index[0]['closing_balance'];

        vm.opening_balance_to = vm.customCrDrNumber(vm.postData.opening_balance_to);
      }
        vm.doFormatPage();
    }

    vm.errorCallbackBalance = function(response)
    {
      //noop  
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

  vm.doFormatPage = function () {

      /*var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.from_closing_value));
      vm.postData.from_closing_value =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.to_closing_value));
      vm.postData.to_closing_value =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.from_opening_value));
      vm.postData.from_opening_value =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.to_opening_value));
      vm.postData.to_opening_value =  formatValue.toFixed(2);*/

      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.add_amount));
      vm.postData.add_amount =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.less_amount));
      vm.postData.less_amount =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.nett_amount));
      vm.postData.nett_amount =  formatValue.toFixed(2);

      var calcRate = ((parseFloat(vm.postData.total_amount) + parseFloat(vm.postData.add_amount) - parseFloat(vm.postData.less_amount))).toFixed(2);
      vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcRate)).toFixed(2);

      //opening and closing value calc

      var calcAmountFrom = (parseFloat(vm.postData.opening_balance_from) - parseFloat(vm.postData.from_total_amount)).toFixed(2);
      vm.postData.closing_balancefrom = helperService.currencyToNumber($filter('number')(calcAmountFrom)).toFixed(2);

      vm.postData.closing_balance_from =  vm.postData.closing_balancefrom; 

      vm.closing_balance_from = vm.customCrDrNumber(vm.postData.closing_balance_from);


      var calcAmountTo = (parseFloat(vm.postData.opening_balance_to) + parseFloat(vm.postData.total_amount) + parseFloat(vm.postData.add_amount) - parseFloat(vm.postData.less_amount)).toFixed(2);
      vm.postData.closing_balanceto = helperService.currencyToNumber($filter('number')(calcAmountTo)).toFixed(2);

      vm.postData.closing_balance_to =  vm.postData.closing_balanceto; 

      vm.closing_balance_to = vm.customCrDrNumber(vm.postData.closing_balance_to);
  }  


  vm.resolveParams = function (fromAction)
  {
    vm.db_operation = undefined;
    
    vm.current_index = -1;
    if(fromAction == 0)
    {
      vm.db_operation = "ADD";
    } else{
      vm.db_operation = "EDIT";
      vm.current_index = vm.rsTransactionDetailList.indexOf(vm.selectedRecord);
    }
    
    var params = {"url":"transaction/transfer/detail_page.html", "controller":"transferDetailAddEditCtrl", 
                  "formParams":{
                              "id": fromAction, 
                              
                              "from_ledger" : vm.postData.from_ledger,

                              "transfer_date" : vm.postData.transfer_date,
                             
                              "selected_record":vm.selectedRecord,
                              "current_index": vm.current_index,
                              "transaction_detail_list": angular.copy(vm.rsTransactionDetailList),
                  }};

    modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
  }

  vm.doCreate = function(){
      
      vm.resolveParams(0);
  }

  vm.checkActionCanDo = function(){
      //if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
      if(vm.selectedRecord == undefined){
          return false;
      }
      return true;
  }

  vm.doEdit = function(){
    if(vm.checkActionCanDo())
    {
      vm.resolveParams(1);
    }
  }

  vm.doDelete = function(){
    if(vm.checkActionCanDo())
    { 
      vm.current_index = vm.rsTransactionDetailList.indexOf(vm.selectedRecord);
      var r = confirm("Are you sure want to delete the record?");
      if (r == true) {
        vm.rsTransactionDetailListDelete.push(vm.rsTransactionDetailList[vm.current_index]);

        vm.rsTransactionDetailList.splice(vm.current_index, 1);      
        vm.doFormat();      
      }      
    }
  }

  vm.returnSaveCompleted = function (response) {

    //console.log(response.item_id);
    if(vm.current_index == -1)
    {
      vm.rsTransactionDetailList.push(response);

      vm.resolveParams(0);
    } else if(vm.current_index != -1){
     
      vm.rsTransactionDetailList[vm.current_index] = response;
    }

    vm.doFormat();
  }

  vm.returnSaveError = function () {
    vm.db_operation = undefined;
  }

  vm.doFormat = function()
  {
    vm.postData.total_no = parseFloat(0).toFixed(0);
    vm.postData.total_qty = parseFloat(0.00).toFixed(2);
    vm.postData.total_amount = parseFloat(0.00).toFixed(2);
    vm.postData.from_total_amount = parseFloat(0.00).toFixed(2);
    
    if(angular.isDefined(vm.rsTransactionDetailList))
    {
      for(var i = 0, len = vm.rsTransactionDetailList.length; i < len; i++) 
      {
        var record = vm.rsTransactionDetailList[i];

        vm.postData.total_no = parseFloat(helperService.totalSumCalculation(parseFloat(record.no), vm.postData.total_no, 0)).toFixed(0);
        vm.postData.total_qty = parseFloat(helperService.totalSumCalculation(parseFloat(record.qty), vm.postData.total_qty, 2)).toFixed(2);
        vm.postData.total_amount = parseFloat(helperService.totalSumCalculation(parseFloat(record.amount), vm.postData.total_amount, 2)).toFixed(2);
        vm.postData.from_total_amount = parseFloat(helperService.totalSumCalculation(parseFloat(record.from_amount), vm.postData.from_total_amount, 2)).toFixed(2);
      }
    }
    vm.doFormatPage();
  }
    
}]);

app.controller('transferDetailAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.route = "transfer";

  vm.postData = {};

  vm.rsTransactionDetailList = formParams.transaction_detail_list;  

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id; 

      vm.formTitle = (vm.postData.id == 0) ? "Add Item Detail" : "Edit Item Detail";

  }

   vm.init = function() {
    
      vm.initValues();

      var post_data = {"from_ledger":formParams.from_ledger, "transfer_date":moment(formParams.transfer_date).format("YYYY-MM-DD")};

      crudService.GetData('item_list_by_customer_bill', post_data, vm.itemSuccessCallBack, vm.itemErrorCallBack);
  }

  vm.itemSuccessCallBack = function(response){

     vm.items    = response.items;
     vm.rates     = response.rates;
     vm.from_rates  = response.rates;

         
      if( vm.postData.id > 0 )
      {
          vm.rsTransactionDetailList.splice(formParams.current_index, 1);

          vm.postData = formParams.selected_record;


          vm.postData.item_id = vm.postData.item_id;

          
          vm.postData.item           = $filter('filter')(vm.items, {item_id: vm.postData.item_id}, true)[0];

          vm.postData.rate           = $filter('filter')(vm.rates, {rate: vm.postData.rate_value}, true)[0];

          vm.postData.from_rate      = $filter('filter')(vm.from_rates, {rate: vm.postData.from_rate_value}, true)[0];


          if(vm.postData.rate == undefined && vm.postData.rate_value > 0)
          {
             
            vm.rates.push({'rate':vm.postData.rate_value});

            vm.postData.rate = $filter('filter')(vm.rates, {rate: vm.postData.rate_value}, true)[0];

            vm.postData.rate_value = vm.postData.rate.rate;

          }

          if(vm.postData.from_rate == undefined && vm.postData.from_rate_value > 0)
          {
             
            vm.from_rates.push({'rate':vm.postData.from_rate_value});

            vm.postData.from_rate = $filter('filter')(vm.from_rates, {rate: vm.postData.from_rate_value}, true)[0];

            vm.postData.from_rate_value = vm.postData.from_rate.rate;

          }


      }else{

               
      }

      $scope.$broadcast('autoFocus');
      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.itemErrorCallBack = function(response){
      blockUI.stop();
  }

  vm.init();

  vm.isFormDirty = function()
  { 
      if (!angular.equals(vm.changedFormData, vm.postData)) 
      {
          return true;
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
      if(!vm.postData.no) vm.postData.errors.no = 1;
      if(!vm.postData.qty) vm.postData.errors.qty = 1;
    
      if(!vm.postData.item) vm.postData.errors.item = 1;
      if(!vm.postData.rate) vm.postData.errors.rate = 1;
         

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

   vm.doRateChange = function()
  {
    if(angular.isDefined(vm.postData.rate))
    {
      vm.postData.rate_value = vm.postData.rate.rate;

    }   

    if(angular.isDefined(vm.postData.from_rate))
    {
      vm.postData.from_rate_value = vm.postData.from_rate.rate;

    } 

    vm.doFormat();
  }

  vm.doFormat = function() {

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.no));
    vm.postData.no =  formatValue.toFixed(0);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.qty));
    vm.postData.qty =  formatValue.toFixed(2);

    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate_value));
    vm.postData.rate_value =  formatValue.toFixed(2);

    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.from_rate_value));
    vm.postData.from_rate_value =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(parseFloat(vm.postData.qty) * parseFloat(vm.postData.rate_value)));
    vm.postData.amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(parseFloat(vm.postData.qty) * parseFloat(vm.postData.from_rate_value)));
    vm.postData.from_amount =  formatValue.toFixed(2);

  }

  vm.doItemChange = function()
  {
    var item = $filter('filter')(vm.items, {item_id: vm.postData.item.item_id}, true)[0];

    vm.postData.no = item.no;

    vm.postData.unit = item.unit;
    vm.postData.qty = item.qty;


    vm.postData.rate         = $filter('filter')(vm.rates, {item_id: vm.postData.item.item_id}, true);

    vm.postData.from_rate         = $filter('filter')(vm.from_rates, {item_id: vm.postData.item.item_id}, true);
   
    vm.postData.rate = "";

    vm.postData.rate_value = "";

    vm.postData.amount = "";

    vm.postData.from_rate = "";

    vm.postData.from_rate_value = "";

    vm.postData.from_amount = "";

  }

  vm.pushRecord = function()
  {
    vm.postData.item_id = vm.postData.item.item_id;
    vm.postData.item_name = vm.postData.item.name;

    vm.postData.rate_value = vm.postData.rate_value;
    vm.postData.unit = vm.postData.unit;
    vm.postData.no = vm.postData.no;

    vm.postData.qty = vm.postData.qty;
    vm.postData.amount = vm.postData.amount;

    vm.postData.from_rate_value = vm.postData.from_rate_value;
    vm.postData.from_amount = vm.postData.from_amount;
  }

    

  vm.doSave = function(){
    if(vm.formValidation())
    {
      vm.pushRecord();

      $uibModalInstance.close(vm.postData);
    }
  }  

  vm.doRate = function(fromAction)
  {  
        var params = {};
        params = {"url":"transaction/transfer/rate_page.html", "controller":"rateAddEditCtrl"};
        modalService.windowNormal("md", params, vm.successCallbackAddModule1, vm.errorCallbackAddModule1);
    
  }

 vm.successCallbackAddModule1 = function(response)
  {
    //alert(JSON.stringify(vm.rates));

    //vm.rates = response.rate;

    /*console.log(vm.rates);*/

    //vm.rates = [];

    vm.rates.push({'rate':response.rate});

    vm.postData.rate = $filter('filter')(vm.rates, {rate: response.rate}, true)[0];

    vm.postData.rate_value = vm.postData.rate.rate;

    /*vm.postData.amount = parseFloat(vm.postData.qty) * parseFloat(vm.postData.rate_value).toFixed(2);*/

    var formatValue = helperService.currencyToNumber($filter('number')(parseFloat(vm.postData.qty) * parseFloat(vm.postData.rate_value)));
    vm.postData.amount =  formatValue.toFixed(2);
    
  }

  vm.errorCallbackAddModule1 = function(response)
  {
    //noop      
  }  
}]);


app.controller('rateAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  
  var vm = this;
  vm.route = "transfer";

  

 vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Rate";

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
  }

  vm.initValues();
  
  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  //Registration Form Submit

  vm.pushRecord = function()
  {
    vm.postData.rate = vm.postData.rate;
  }

    

  vm.doSave = function(){
  
      vm.pushRecord();
      $uibModalInstance.close(vm.postData);
    
  }  

  vm.doFormat = function () 
  {
      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate));
      vm.postData.rate =  formatValue.toFixed(2);
  }

}]);