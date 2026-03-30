'use strict';
app.controller('farmerBillCtrl', ["$rootScope", "$scope", "$state", "$stateParams", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService","blockUI", function ($rootScope, $scope, $state, $stateParams, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService,blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "farmer_bill";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  vm.print_option = $rootScope.print_option;
  vm.continuous_add = $rootScope.continuous_add;
  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'farmer_bills.id', type:'int', name:"Bill No"},
    {id:2, field:'farmer_bills.farmer_date', type:'date', name:"Date"},
    {id:3, field:'farmer_ledgers.name', type:'str', name:"Farmer Name"},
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
      vm.print_pending_bill_val = 0;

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
    vm.cash_credit_types = response.cash_credit_types;
    vm.items = response.items;
    vm.bill_groups = response.bill_groups;
    vm.vilasam_lists = response.vilasam_lists;

    // vm.ledgers = response.ledgers;
    // vm.customers = response.customers;
    // vm.cash_credit_types = response.cash_credit_types;
    // vm.items = response.items;
    // vm.bill_groups = response.bill_groups;

    // vm.parameters  = response.parameters; //general setting value 

    // vm.print_option = response.parameters.print_option;
    // vm.continuous_add = response.parameters.continuous_add;
  }

  //vm.initialPageLoad();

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
   

    vm.cash_credit_types = response.cash_credit_types;
    vm.items = response.items;
    vm.bill_groups = response.bill_groups;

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
            vm.rsList[j]['selected_farmer'] = 1;
            vm.selectall =1;
          }
          else
          {
            if(vm.data_list[i]['id'] == vm.rsList[j]['id'] && vm.data_list[i]['selected_farmer'] == 1)
            {
              vm.rsList[j]['selected_farmer'] = 1;
              sval++
            }
            else
            {
              //vm.rsList[j]['selected_farmer'] = 0;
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
    vm.selectRecord();
    blockUI.stop();
  }

  function listErrorCallBack()
  {
    alert("list error call back");
    blockUI.stop();
  }

  vm.selectAll = function(data)
  {
    vm.select_all = data;
    
      for(var j=0; j < vm.rsList.length; j++)
      {
        
        if(vm.select_all == 1)
          {
            vm.rsList[j]['selected_farmer'] = 1;
            vm.select_all == 1;
          }
          else
          {
            vm.rsList[j]['selected_farmer'] = 0;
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
            //vm.rsList[j]['selected_farmer'] = 1;
            vm.select_overall == 1;
            //vm.selectall = 1;
            vm.init();
          }
          else
          {
            vm.rsList[j]['selected_farmer'] = 0;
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
            //vm.rsList[j]['selected_farmer'] = 1;
            vm.select_overall == 1;
            //vm.selectall = 1;
            vm.init();
          }
          else
          {
            vm.rsList[j]['selected_farmer'] = 0;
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
      vm.selectall=0; 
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
            vm.farmer_bulk_print=0;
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
        vm.sale_id = record;
    }

    vm.setMultiSelectedRow = function(record){
        vm.idMultiSelectedRow = [];
        
        vm.idMultiSelectedRow = record.id;
        vm.selectedMultiRecord = record;        
        vm.Multisale_id = record;
    }

    //*** Index Form Actions Method Start Here
    vm.resolveParams = function (fromAction){
        vm.db_operation = undefined;
        vm.record_status = angular.isDefined(vm.selectedRecord) ? vm.selectedRecord.status : undefined;
        if(fromAction == 0)
        {
          vm.record_status=0;
          vm.db_operation = "ADD";   
          vm.direct_sales = 0;       
        }
        else
        {
          vm.direct_sales = angular.isDefined(vm.selectedRecord.direct_sales) ?  vm.selectedRecord.direct_sales : 0;
        }
        var params = {"url":"transaction/farmer_bill/page.html", "controller":"farmerBillAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "view_mode" : vm.view_mode, "continuous_add_date" : vm.continuous_add_date,  'direct_sales':vm.direct_sales, "record_status" : vm.record_status}};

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
        if(vm.selectedRecord.consignment_invoice == 1  && vm.view_mode == true){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
        }

        if(vm.selectedRecord.direct_sales == 1  && vm.view_mode == true){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
        }
        
        if(vm.selectedRecord.max_id != vm.selectedRecord.id && vm.view_mode == true){
              var params = {"text":"If you want edit this Farmer Bill Please delete previous ledger Farmer Bill"};
              modalService.errorMessage(params);
              return false;
        }
        
        if(vm.checkActionCanDo())
        {  
            if(vm.view_mode == true)
              {
                  // if(vm.selectedRecord.status > 0)
                  // {
                  //   modalService.errorMessage({"text":"You can't modify record. The record already used in Customer Bill"});
                    
                  //   return false;
                  // }
              }   
             if(helperService.editDeleteValidationDays(vm,"edit"))
              vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {

          if(vm.selectedRecord.consignment_invoice == 1){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
          }

          if(vm.selectedRecord.direct_sales == 1){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
          }
        
        

          if(vm.selectedRecord.max_id != vm.selectedRecord.id){
                var params = {"text":"If you want delete this Farmer Bill Please delete previous ledger Farmer Bill"};
                modalService.errorMessage(params);
                return false;
          }
        
          if(vm.selectedRecord.status > 0)
          {
              modalService.errorMessage({"text":"You can't delete record. The record already used in Customer Bill"});
              return false;
          }

          if(helperService.editDeleteValidationDays(vm,"delete") == false) return false;

            vm.db_operation = "DEL";
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.FARMER_BILL'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function (response) {

        if(vm.continuous_add == 1 && vm.db_operation == 'ADD')
        {
          vm.continuous_add_date = response.data.farmer_date;
        }
        if(angular.isDefined(vm.db_operation))
        {
          if(vm.db_operation == 'ADD' && vm.print_option == 1)
          { //console.log(vm.print_option);   
            vm.famer_bill_id = response.data.id;

            if(response.data.length>1)
            {
              vm.data_list = response.data;
            }

            var params = "";

            params = {"url":"common/continuous_print.html", 
                      "controller":"recordContinuousPrintCtrl", 
                      "formParams":{"id":0, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.FARMER_BILL'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnPrint, vm.returnPrintError);            
          }
        }
        vm.db_operation = undefined;
        vm.init();
    }

    vm.farmer_bill_print = false;

    vm.returnPrint = function(response)
    { 
      vm.idSelectedRow =  vm.famer_bill_id;
      vm.farmer_bill_print = true;
      
       if(vm.data_list.length>1)
       {
        vm.doPrint(2);
       }
       else
       {
        vm.doPrint(1);
       }
      
    }


    vm.returnPrintError = function(response)
    { 
      vm.data_list =[];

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
       
       if(record['selected_farmer']) {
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
        if(record['selected_farmer'] == 0)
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
        return value.selected_farmer == 1;      
      });

    vm.rsListCopy = angular.copy(vm.recordList);
  }

    vm.doPrint = function(val)
    {
      if(vm.selectedRecord.bill_type ==2)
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
          //console.log(vm.totalRecords);
          //console.log(vm.data_list);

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

      vm.data_list = [];
      vm.select_overall = 0; vm.select_all = 0;
      vm.data_removelist = [];
      vm.filter_select = false;
      vm.getData();

      for(var j=0; j < vm.rsList.length; j++)
      {
        vm.rsList[j]['selected_farmer'] = 0;
      }

      if(vm.farmer_bill_print == true)
        { 
          if(vm.continuous_add == 1)
          {
            vm.doCreate(0);
            vm.farmer_bill_print = false;
          }
        }
    }

     
    vm.doFilter = function(reportType)
    {
      //1 => normal, 2=>summary
      vm.search = "";      
      vm.searchList = vm.rsSearchByField[0];
      vm.report_type = reportType;      
      var params = {"url":"enquiry/farmer_bill/filter_page.html", "controller":"farmerBillFilterPageCtrl", 
                    "formParams":{"filterParameters": angular.isDefined(vm.filterParameters) ? vm.filterParameters : {}, 
                    'farmers': vm.ledgers,
                    'customers':vm.customers,
                    'cash_credit_types':vm.cash_credit_types,
                    'items':vm.items,
                    'bill_groups':vm.bill_groups,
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

app.controller('farmerBillAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI, $http)
{
  var vm = this;
  vm.route = "farmer_bill";

  vm.postData = {};

  vm.postData.colly_value = 0.00;
  vm.postData.cess_value = 0.00;
  vm.continuous_add_date = formParams.continuous_add_date;
  vm.record_status       = formParams.record_status;
  vm.datepickerOptions = {
    showWeeks : false,
    startingDay : 1
  };

  vm.postData.cash_credit_type = $rootScope.payment_type;

  vm.direct_sales = formParams.direct_sales;

  vm.dateOptions = {
    formatYear : 'yy',
    startingDay : 1
  };

  vm.view_mode = formParams.view_mode;

  
  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.initValues = function(){
      vm.default = 0;
      vm.print_pending_bill_val = 0;
      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Purchase / Farmer Bill" : "Edit Purchase / Farmer Bill";
         
      if(vm.view_mode == false)
      {
        vm.formTitle = "View Purchase /  Farmer Bill";
      }   
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){

      vm.bill_groups    = response.bill_groups;
      vm.ledgers = response.ledgers;
      vm.customers = response.customers;
      vm.expenses = response.expenses;
      vm.items    = response.items;

      vm.parameters  = response.parameters; //general setting value 

      vm.cooly_min  = response.parameters.rate_cooly_min; //general setting value -->cooly
      vm.cooly_max  = response.parameters.rate_cooly_max;//general setting value -->cooly
      vm.cooly_no  = response.parameters.rate_cooly_no;//general setting value -->cooly
      vm.to_cooly_min = response.parameters.to_cooly_min;//general setting value -->cooly
      vm.from_cooly_max = response.parameters.from_cooly_max;//general setting value -->cooly

      vm.cess_min  = response.parameters.rate_cess_min; //general setting value -->cess
      vm.cess_max  = response.parameters.rate_cess_max;//general setting value  -->cess
      vm.cess_no  = response.parameters.rate_cess_no;//general setting value  -->cess
      vm.to_cess_min = response.parameters.to_cess_min;//general setting value -->cess
      vm.from_cess_max = response.parameters.from_cess_max;//general setting value -->cess

      vm.units = response.units;

      vm.cash_ac_ledgers = response.cash_ac_ledgers;

      vm.cash_credit_types = response.cash_credit_types;

      vm.user_edit_details = response.user_edit_details;

      vm.rsFarmerBillDetailList = response.farmer_detail_list; 

      vm.rsFullFarmerBillDetailList = response.farmer_detail_list; 

      vm.rsExpensesDetailList = response.expense_detail_list;


      vm.rsFarmerWeightList = response.farmer_weight_list;
      vm.rsFarmerBillDetailListDelete = [];
      vm.rsExpensesDetailListDelete = [];

      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;

          vm.status_value = response.farmer_detail_list[0].status;

          //alert(JSON.stringify(vm.test));

          vm.postData.previous_balance =  response.data.previous_balance;

          vm.previous_balance = vm.customCrDrNumber(vm.postData.previous_balance);


          vm.postData.closing_balance =  response.data.closing_balance;

          vm.closing_balance = vm.customCrDrNumber(vm.postData.closing_balance);
          
          vm.postData.farmer_date      = new Date(response.data.farmer_date);
          vm.postData.invoice_date     = new Date(response.data.invoice_date);
          vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: response.data.bill_group_id}, true)[0];
         
          vm.postData.farmer_ledger      = $filter('filter')(vm.ledgers, {id: response.data.farmer_ledger_id}, true)[0];
          //vm.postData.farmer_ledger = vm.postData.farmer_name;

          vm.postData.customer_ledger      = $filter('filter')(vm.customers, {id: response.data.customer_ledger_id}, true)[0];
          vm.postData.item      = $filter('filter')(vm.items, {id: response.data.item_id}, true)[0];

          vm.postData.unit      = $filter('filter')(vm.units, {id: response.data.unit_id}, true)[0];

          // vm.postData.cash_credit_type     = $filter('filter')(vm.cash_credit_types, {id: response.data.cash_credit_type_id}, true)[0];

          // vm.postData.user_edit_type     = $filter('filter')(vm.user_edit_details, {id: response.data.user_edit_type_id}, true)[0];

          vm.postData.petty_cash      = $filter('filter')(vm.cash_ac_ledgers, {id: response.data.cash_ledger_id}, true)[0];

          vm.postData.petty_cash_old      = $filter('filter')(vm.cash_ac_ledgers, {id: response.data.cash_ledger_old_id}, true)[0];

                    
      }else{
          if(angular.isUndefined(vm.continuous_add_date))
            vm.postData.farmer_date = new Date();
          else
            vm.postData.farmer_date  =  new Date(vm.continuous_add_date);

          //vm.postData.cash_credit_types              = helperService.getDefaultRecord(vm.cash_credit_types);

          //vm.postData.cash_credit_type     = $filter('filter')(vm.cash_credit_types, {id: vm.postData.cash_credit_types.id}, true)[0];

          //vm.postData.cash_credit_type     = $filter('filter')(vm.cash_credit_types, {id: vm.postData.cash_credit_type}, true)[0];

          vm.postData.bill_type =2;

          vm.postData.user_edit_details              = helperService.getDefaultRecord(vm.user_edit_details);

          vm.postData.user_edit_type     = $filter('filter')(vm.user_edit_details, {id: vm.postData.user_edit_details.id}, true)[0];

          vm.postData.petty_cash = vm.cash_ac_ledgers[0];

          vm.postData.petty_cash_old = vm.cash_ac_ledgers[0];

          vm.postData.commission = response.parameters.commission_percent;

          vm.print_option = $rootScope.print_option;

          vm.continuous_add = $rootScope.continuous_add;

    
         if($rootScope.super_admin == 0 && $rootScope.menu_pages.top_menu.top_menu_edit_days >0)
          { 

            var d = new Date();

            d.setDate(d.getDate() - parseInt($rootScope.menu_pages.top_menu.top_menu_edit_days));

            d= moment(d).format("YYYY-MM-DD")
 
            vm.datepickerOptions = {
              minDate: d
            };

          }


          if(vm.postData.bill_type ==2)
            vm.postData.commission = parseFloat($rootScope.direct_purchase_commission).toFixed(2);
          else
            vm.postData.commission = parseFloat($rootScope.consignment_purchase_commission).toFixed(2);


      }

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
      // var txtFarmerLedger = $window.document.getElementById('txtFarmerLedger');
      // txtFarmerLedger.focus();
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

  vm.pendingBillRecord = function(data)
  {
    vm.print_pending_bill_val = data;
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

  vm.doShowLedgerList = function(toControl)
  {
    var params = {"account_type_id":toControl};
      
    modalService.doShowLedgerList(params, vm.ledgerSuccessCallBack, vm.generalErrorCallBack);
  }

  vm.ledgerSuccessCallBack = function (response) 
  {
    vm.postData.farmer_ledger_id   = response.id;
    vm.postData.farmer_ledger      = response.name;    
  }

  vm.generalErrorCallBack = function (response) {
  }

  //This method uses for form validation
  vm.formValidation = function(){
      //clear the errors object
      vm.postData.errors = {};
      
      if(vm.postData.farmer_date == undefined) vm.postData.errors.farmer_date = 1;
      if(vm.postData.invoice_date == undefined) vm.postData.errors.invoice_date = 1;
      if(vm.postData.farmer_date == undefined) vm.postData.errors.farmer_date = 1;
      if((!vm.postData.invoice_no)) vm.postData.errors.invoice_no = 1; 
      if((!vm.postData.farmer_ledger)) vm.postData.errors.farmer_ledger = 1;      
      else{
        if(angular.isUndefined(vm.postData.farmer_ledger.id)) vm.postData.errors.farmer_ledger = 1;      
      }
      //if(!vm.postData.farmer_ledger_id) vm.postData.errors.farmer_ledger_id = 1;
            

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

        post_data.farmer_detail_list = vm.rsFarmerBillDetailList;

        post_data.farmer_detail_list_delete = angular.isDefined(vm.rsFarmerBillDetailListDelete) ? vm.rsFarmerBillDetailListDelete : [];

        post_data.expense_detail_list = vm.rsExpensesDetailList;

        post_data.expense_detail_list_delete = angular.isDefined(vm.rsExpensesDetailListDelete) ? vm.rsExpensesDetailListDelete : [];

        
        crudService.GetData(vm.route+'_store', post_data, vm.storeSuccessCallBack, vm.storeErrorCallBack);
     } 
  }

  vm.storeSuccessCallBack = function (response) {
      
      if(vm.print_pending_bill!=undefined && vm.print_pending_bill_val ==1)
      {
        var newdata = response.data;
        response.data = vm.print_pending_bill;      
        var data =  response.data;
        data.push(newdata);
        response.data = data;
      }
      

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

          vm.rsFarmerBillDetailList = [];
          vm.rsFarmerBillDetailListDelete = [];
          vm.postData.farmer_ledger  = undefined;
          vm.postData.bill_group     = undefined;
          vm.postData.place          = "";
          vm.postData.freight_value  = "";
          vm.postData.advance_amount = "";  
          vm.postData.nett_amount    = "";
          vm.postData.bal_amount     = "";
          vm.postData.commission     = 0.00;
          vm.postData.farmer_total_no = "";
          vm.postData.farmer_total_qty = "";
          vm.postData.farmer_total_weight = "";
          vm.postData.farmer_total_less_qty = "";
          vm.postData.farmer_total_act_qty = "";
          vm.postData.farmer_total_amount = "";
          vm.postData.cess_value = 0;
          vm.postData.colly_value = 0;

          vm.postData.petty_cash = vm.cash_ac_ledgers[0];

          vm.postData.petty_cash_old = vm.cash_ac_ledgers[0];

          vm.postData.cash_credit_types    = helperService.getDefaultRecord(vm.cash_credit_types);

          vm.postData.cash_credit_type     = $filter('filter')(vm.cash_credit_types, {id: vm.postData.cash_credit_types.id}, true)[0];

          vm.postData.user_edit_details    = helperService.getDefaultRecord(vm.user_edit_details);

          vm.postData.user_edit_type       = $filter('filter')(vm.user_edit_details, {id: vm.postData.user_edit_details.id}, true)[0];
          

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


  

  vm.doChangeItem = function(index)
  {
    vm.idSelectedRow = index;

    vm.rsFarmerBillDetailList[vm.idSelectedRow].rate = vm.rsFarmerBillDetailList[index].item.rate;
    vm.rsFarmerBillDetailList[vm.idSelectedRow].unit = vm.rsFarmerBillDetailList[index].item.unit_name;
    vm.rsFarmerBillDetailList[vm.idSelectedRow].unit_id = vm.rsFarmerBillDetailList[index].item.unit_id;

    vm.rsFarmerBillDetailList[vm.idSelectedRow].no = "";
    vm.rsFarmerBillDetailList[vm.idSelectedRow].weight = "";
    vm.rsFarmerBillDetailList[vm.idSelectedRow].qty = "";
    vm.rsFarmerBillDetailList[vm.idSelectedRow].less_qty = "";
    vm.rsFarmerBillDetailList[vm.idSelectedRow].act_qty = "";
  }

  var currentDay = moment(new Date()).format("YYYY-MM-DD");

  vm.doChangeFarmer = function() //get farmer based data
  {
   //  if(vm.postData.user_type == 2)
   //  {
   //  var post_data = {farmer_ledger: vm.postData.farmer_ledger, farmer_date : moment(vm.postData.farmer_date).format("YYYY-MM-DD")};
    
   //  crudService.GetData('farmer_list_by_item', post_data, farmerSuccessCallBack, farmerErrorCallBack);
   // }
   // else
   // {
     vm.postData.place = vm.postData.farmer_ledger.place;
  // }

   var post_data = {ledger: vm.postData.farmer_ledger.id, current_date : currentDay};
   crudService.GetData('ledger_list_by_closing_balance', post_data, vm.successCallbackBalance, vm.errorCallbackBalance);

  }

  function farmerSuccessCallBack (response)
  {

    var bill_group_value = 0;    
    var bill_group_array = [];

    var weight = 0;
    var qty = 0;
    var weight = 0;
    var unit= 0;
    var cooly = 0;
    var cess = 0;

    vm.postData.bill_group = undefined;

     if(response.farmers.length > 0)
      {

        for(var i=0; i < response.farmers.length; i++)
        { 
              /*if(response.farmers[i].sales_details.length != 0)
              {

                  for(var j=0; j < response.farmers[i].sales_details.length; j++)
                  {

                      if(response.farmers[i].sales_details[j].weight != undefined)
                      {
                        
                      var weight = response.farmers[i].sales_details[j].weight;
                      }

                      var weight = response.farmers[i].sales_details[j].weight;
                      unit = response.farmers[i].unit_id;

                  
                      qty = response.farmers[i].qty;


                    if(weight <= vm.to_cooly_min && unit == 1)
                    {
                      cooly += +vm.cooly_min;
                      
                    }
                    else if(weight >= vm.from_cooly_max && unit == 1)
                    {
                      cooly += +vm.cooly_max;
                      
                    }
                 }
              }
              else{

                  cooly += +vm.cooly_no;        
            }

            vm.postData.colly_value = cooly;*/
           
           
              if(bill_group_value != response.farmers[i].bill_group_id)
              {
                bill_group_value = response.farmers[i].bill_group_id;
                if(bill_group_value == null)
                {
                  response.farmers[i].bill_group_name = "No Bill Group";
                }
                //console.log(response.farmers[i].bill_group_name);
                bill_group_array.push(response.farmers[i]);


                //vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: record}, true)[0];
              }

        } 

       /* console.log(bill_group_array);*/
        if(bill_group_array.length >1){
          
          var params = {};
          params = {"url":"transaction/farmer_bill/bill_group_page.html", "controller":"billGroupSelectCtrl", "formParams":{"bill_group_value" : bill_group_array}};
          modalService.windowNormal("md", params, vm.successCallbackAddBillGroup, vm.errorCallbackAddBillGroup);
        }
        else
          vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: bill_group_value}, true)[0];
      }

    

    vm.postData.cess_value = cess;
 
    vm.rsFarmerBillDetailList = response.farmers;


    //vm.postData.place = response.farmers[0].place;

    vm.postData.place = vm.postData.farmer_ledger.place;

    vm.rsFullFarmerBillDetailList = response.farmers;

    //console.log(response.farmers[0].bill_group_id);
    vm.postData.freight_value = response.farmer_freight.freight;

    vm.postData.freight_id = response.farmer_freight.freight_id;

   

    //vm.postData.freight = vm.postData.farmer_freights.freight;

    vm.coolyCalculation();
    vm.cessCalculation();
    vm.doFormat();

  }

  function farmerErrorCallBack (response)
  {
    alert("Error - Farmer Detail List fetch.");
  }

  /*vm.doChangeDate = function()
  {
    vm.doChangeFarmer
  }*/


  vm.successCallbackBalance = function(response)
    {
      vm.print_pending_bill = response.print_pending_bill;

      vm.postData.previous_balance =  response.index[0]['closing_balance']; //response[0]['closing_balance'];

      vm.previous_balance = vm.customCrDrNumber(vm.postData.previous_balance);

      vm.doFormat();

    }

    vm.errorCallbackBalance = function(response)
    {
      //noop  
    } 

// vm.ExpensesresolveParams = function (fromAction)
//   {
//     console.log('Expense form');
//     /*if(vm.formValidation())
//     {*/
//       vm.db_operation_expenses = undefined;
      
//       vm.current_index_expenses = -1;
//       if(fromAction == 0)
//       {
//         vm.db_operation_expenses = "ADD";
//       } else{
//         vm.db_operation_expenses = "EDIT";
//         vm.current_index_expenses = vm.rsExpensesDetailList.indexOf(vm.selectedExpensesRecord);
//       }
      
//       var params = {"url":"transaction/farmer_bill/expense_page.html", "controller":"expensesAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedExpensesRow, "button":vm.button, "selected_record": angular.copy(vm.selectedExpensesRecord),"current_index": vm.current_index_expenses,"supplier_id":vm.postData.vendor_id,"rate_value":vm.rate_value, "transaction_detail_list": angular.copy(vm.rsExpensesDetailList),'expenses':vm.expenses,'consignment_type':vm.consignment_type}};
 
//       modalService.windowNormal("",params, vm.returnSaveExpensesCompleted, vm.returnSaveExpensesError);
//     /*}*/   
//   }

//   vm.doCreateExpenses = function(){
//       vm.ExpensesresolveParams(0);
//   }
// vm.doEditExpenses = function(){
//     if(vm.checkActionCanDoExpenses())
//     {

//       vm.ExpensesresolveParams(1);
//     }
//   }

//   vm.doDeleteExpenses = function(){
//     if(vm.checkActionCanDoExpenses())
//     {
//       vm.current_index_expenses = vm.rsExpensesDetailList.indexOf(vm.selectedExpensesRecord);
//       var r = confirm("Are you sure want to delete the record?");
//       if (r == true) {
//         vm.rsExpensesDetailListDelete.push(vm.rsExpensesDetailList[vm.current_index_expenses]);

//         vm.rsExpensesDetailList.splice(vm.current_index_expenses, 1);    
//         vm.expenseTotalUpdate();  
//         vm.doFormat();      
//       }      
//     }
//   }
  
//   vm.returnSaveExpensesCompleted = function (response) {
//     if(vm.current_index_expenses == -1)
//     {   
//          //vm.files.push(response.file);
//          vm.rsExpensesDetailList.push(response);
//     } else if(vm.current_index_expenses != -1){

//         vm.rsExpensesDetailList[vm.current_index_expenses] = response;
//         //vm.files[vm.current_index_expenses] = response.file;
//     }
//     vm.expenseTotalUpdate();
//     vm.doFormat();

//   }

//   vm.returnSaveExpensesError = function () {
//     vm.db_operation_expenses = undefined;
//   }

//   vm.checkActionCanDoExpenses = function(){
//       //if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
//       if(vm.selectedExpensesRecord == undefined){
//           return false;
//       }
//       return true;
//   }

    vm.PrintPendingBill = function (){
        var params = {"url":"transaction/farmer_bill/print_pending_bill_page.html", "controller":"PrintPendingBillCtrl", "formParams":{"recordList": vm.print_pending_bill, "print_pending_bill_val": vm.print_pending_bill_val}};
        modalService.windowNormal("md", params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.returnSaveCompleted = function(response)
    {
      if(response.length==0)
      {
        vm.print_pending_bill_val=0;
        vm.print_pending_bill = [];
      }
      else
      {
        vm.print_pending_bill = response;
      }
    }

    vm.returnSaveError = function(response)
    {
      console.log(response);
    } 

    vm.customCrDrNumber = function(value)
    {
        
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


  vm.doChangeBillGroup = function() //change a bill group
  {
    if(vm.postData.user_type == 2)
    {
      //alert(JSON.stringify(vm.postData.bill_group));
      vm.postData.bill_group = vm.postData.bill_group;

      vm.rsFarmerBillDetailList =  $filter('filter')(vm.rsFullFarmerBillDetailList, {bill_group_id: vm.postData.bill_group.id}, true);

      vm.farmerTotalUpdate();  
      vm.doFormat();
    }

  }

  vm.clearBillGroup = function()
  {
    if(vm.postData.user_type == 2)
    {
      vm.postData.bill_group = undefined;

      vm.rsFarmerBillDetailList =  $filter('filter')(vm.rsFullFarmerBillDetailList, {bill_group_id: null}, true);

      vm.farmerTotalUpdate();  
      vm.doFormat();
    }
    else
    {
      vm.postData.bill_group = undefined;
    }
  }

  if(vm.show_button == undefined){
     vm.show_button = true;
  } 

  vm.doChangeUser = function()
  {
    if(vm.postData.user_type == 2) {
      var post_data = {farmer_ledger: vm.postData.farmer_ledger, farmer_date : moment(vm.postData.farmer_date).format("YYYY-MM-DD"), user_type : vm.postData.user_type};
    
      crudService.GetData('change_user_dropdown_item', post_data, changeSuccessCallBack, changeErrorCallBack);
    }    
    //alert("a");
    if(vm.postData.user_type == 1 && vm.postData.id == 0)
    {     
      vm.postData.farmer_ledger = undefined;

      vm.postData.bill_group = undefined;

      vm.postData.place = "";

      vm.rsFarmerBillDetailList = [];
      VM.rsFarmerBillDetailListDelete=[];
      vm.postData.farmer_total_no = "";
      vm.postData.farmer_total_weight = "";
      vm.postData.farmer_total_qty = "";
      vm.postData.farmer_total_less_qty = "";
      vm.postData.farmer_total_act_qty = "";
      vm.postData.farmer_total_amount = "";

      ///vm.postData.commission = "";
      vm.postData.commission_amount = "";
      //vm.postData.cess_value = "";
      //vm.postData.colly_value = "";
      //vm.postData.petty_cash_old = undefined;
      vm.postData.freight_value = "";
      //vm.postData.petty_cash = undefined;
      vm.postData.nett_amount = "";
      vm.postData.advance_amount = "";
      vm.postData.bal_amount = "";
    }
    else if(vm.postData.user_type == 2)
    {
      vm.postData.farmer_ledger = undefined;

      vm.postData.bill_group = undefined;

      vm.postData.place = "";

      vm.rsFarmerBillDetailList = [];
      VM.rsFarmerBillDetailListDelete = [];
      vm.postData.farmer_total_no = "";
      vm.postData.farmer_total_weight = "";
      vm.postData.farmer_total_qty = "";
      vm.postData.farmer_total_less_qty = "";
      vm.postData.farmer_total_act_qty = "";
      vm.postData.farmer_total_amount = "";

      //vm.postData.commission = "";
      vm.postData.commission_amount = "";
      //vm.postData.cess_value = "";
      //vm.postData.colly_value = "";
      //vm.postData.petty_cash_old = undefined;
      vm.postData.freight_value = "";
      //vm.postData.petty_cash = undefined;
      vm.postData.nett_amount = "";
      vm.postData.advance_amount = "";
      vm.postData.bal_amount = "";
    } 

  }

  function changeSuccessCallBack (response)
  {
     if(response.data)
     {
      vm.ledgers = response.data;
     }
     else
     {
      vm.ledgers = response.list;
      
     }
     
  }

  function changeErrorCallBack (response)
  {
    alert("Error - Farmer List fetch.");
  }


  vm.clearFarmer = function()
  {
    vm.doChangeUser();
  }

  vm.successCallbackAddBillGroup = function(response)
  {
    //console.log(vm.rsFarmerBillDetailList);
    vm.postData.bill_group_value = response.bill_group_value;

    if(response.bill_group_value != null)    
        vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: vm.postData.bill_group_value}, true)[0];

    vm.rsFarmerBillDetailList =  $filter('filter')(vm.rsFullFarmerBillDetailList, {bill_group_id: vm.postData.bill_group_value}, true);

    vm.farmerTotalUpdate();  
    vm.doFormat();
  }

  vm.errorCallbackAddBillGroup = function(response)
  {
    //noop      
  }  


  vm.doCheckDetailsFilled = function(isDef)
    {
      if(vm.rsFarmerBillDetailList.length == 0)
      {
        var params = {"text":"Farmer Bill Details are empty."};
        modalService.errorMessage(params);        
        return false;
      }

      if(vm.rsFarmerBillDetailList.length > 0)
      {
        var bflag = false;
        for(var i = 0, len = vm.rsFarmerBillDetailList.length; i < len; i++) 
        {
          var record = vm.rsFarmerBillDetailList[i];
          if(parseFloat(record.no) == 0)
          {
            var params = {"text":"Please enter valid no."};
            modalService.errorMessage(params);        
            return false;
          }
        }

        /*if(!bflag)
        {
          var params = {"text":"Please enter collection details and try again."};
          modalService.errorMessage(params);        
          return false;
        }*/
      }

      return true;
    }


  vm.getJson = function(index, toControl)    //dropdown value display
    {
      if(toControl == 'customer_ledger')
      {
        if(angular.isDefined(vm.rsFarmerBillDetailList[index].customer_ledger_id))
        {
            var tmpRecord = $filter('filter')(vm.customers, {id: vm.rsFarmerBillDetailList[index].customer_ledger_id}, true)[0];
            return tmpRecord;   
        }else{
            return {};
        }
      } else if(toControl == 'item')
      {
        if(angular.isDefined(vm.rsFarmerBillDetailList[index].item_id))
        {
            var tmpRecord = $filter('filter')(vm.items, {id: vm.rsFarmerBillDetailList[index].item_id}, true)[0];
            return tmpRecord;   
        }else{
            return {};
        }
      }  
      else if(toControl == 'unit')
      {
        if(angular.isDefined(vm.rsFarmerBillDetailList[index].unit_id))
        {
            var tmpRecord = $filter('filter')(vm.units, {id: vm.rsFarmerBillDetailList[index].unit_id}, true)[0];
            return tmpRecord;   
        }else{
            return {};
        }
      }
    }

    vm.doAddFarmerBillDetails = function(index)
    {
      if(vm.postData.user_type == 1)
    {
	      //vm.rsFarmerBillDetailList = [];

        //var tmpRecord = $filter('filter')(vm.units, {id: 1}, true)[0];
     
      var newRow = {  customer_ledger: undefined,
                      item: undefined,
                      no: 0.000,
                      unit: undefined,
                      qty: 0.00,
                      weight: 0.00,
                      less_qty: 0.00,
                      act_qty: 0.00,
                      rate: 0.00,
                      total: 0.00,
                      sales_details: [],
                  };
        
      vm.rsFarmerBillDetailList.push(newRow);
    }
    }

    vm.doRemoveFarmerItem = function(index){

    if(parseFloat(vm.rsFarmerBillDetailList[index]["status"]) > 0)
    {
      var params = {"text":"You can't modify. This record is referenced in other modules."};
      modalService.errorMessage(params);
      return false;
    }
    vm.rsFarmerBillDetailListDelete.push(vm.rsFarmerBillDetailList[index]);
    //vm.postData.colly_value = parseFloat(vm.postData.colly_value) - parseFloat(vm.rsFarmerBillDetailList[index].cooly);
    vm.rsFarmerBillDetailList.splice(index, 1);
    
    vm.coolyCalculation();
    vm.cessCalculation();
    vm.farmerTotalUpdate();  
    vm.doFormat();  
  }

   
    vm.farmerTotalUpdate = function(isDef)
    {
      vm.postData.farmer_total_no = parseFloat(0).toFixed(0);
      vm.postData.farmer_total_qty = parseFloat(0.00).toFixed(2);
      vm.postData.farmer_total_weight = parseFloat(0.00).toFixed(3);
      vm.postData.farmer_total_less_qty = parseFloat(0.00).toFixed(2);
      vm.postData.farmer_total_act_qty = parseFloat(0.00).toFixed(2);
      vm.postData.farmer_total_amount = parseFloat(0.00).toFixed(2);

      for(var i = 0, len = vm.rsFarmerBillDetailList.length; i < len; i++) 
      {
        var record = vm.rsFarmerBillDetailList[i];

        

        var formatValue = helperService.currencyToNumber($filter('number')(record.no));
        record.no =  formatValue.toFixed(0);
        vm.postData.farmer_total_no = (parseFloat(vm.postData.farmer_total_no)+parseFloat(record.no)).toFixed(0);

        formatValue = helperService.currencyToNumber($filter('number')(record.weight));
        record.weight =  formatValue.toFixed(3);
        vm.postData.farmer_total_weight = (parseFloat(vm.postData.farmer_total_weight)+parseFloat(record.weight)).toFixed(3);

        formatValue = helperService.currencyToNumber($filter('number')(record.qty));
        record.qty =  formatValue.toFixed(2);
        vm.postData.farmer_total_qty = (parseFloat(vm.postData.farmer_total_qty)+parseFloat(record.qty)).toFixed(2);


        formatValue = helperService.currencyToNumber($filter('number')(record.less_qty));
        record.less_qty =  formatValue.toFixed(2);
        vm.postData.farmer_total_less_qty = (parseFloat(vm.postData.farmer_total_less_qty)+parseFloat(record.less_qty)).toFixed(2);
        
        var row_total_value = parseFloat(record.qty)-parseFloat(record.less_qty);
        vm.rsFarmerBillDetailList[i].act_qty = parseFloat(row_total_value).toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(record.act_qty));
        record.act_qty =  formatValue.toFixed(2);
        vm.postData.farmer_total_act_qty = (parseFloat(vm.postData.farmer_total_act_qty)+parseFloat(record.act_qty)).toFixed(2);

        formatValue = helperService.currencyToNumber($filter('number')(record.rate));
        record.rate =  formatValue.toFixed(2);

        var total_value = parseFloat(record.act_qty)*parseFloat(record.rate);
        vm.rsFarmerBillDetailList[i].total = parseFloat(total_value).toFixed(2);
        vm.postData.farmer_total_amount = (parseFloat(vm.postData.farmer_total_amount)+parseFloat(total_value)).toFixed(2);
        
      } 
      vm.doFormat();       
    }

    vm.expenseTotalUpdate = function(isDef)
    {
       vm.postData.total_expenses_amount = parseFloat(0.00).toFixed(2);
       vm.postData.total_no_of_bags      = 0;
 

      for(var i = 0, len = vm.rsExpensesDetailList.length; i < len; i++) 
      {
        var record = vm.rsExpensesDetailList[i];
        var formatValue = helperService.currencyToNumber($filter('number')(record.amount));
        record.amount =  formatValue.toFixed(2);
   

        vm.postData.total_expenses_amount = (parseFloat(vm.postData.total_expenses_amount)+parseFloat(record.amount)).toFixed(2);

         vm.postData.total_no_of_bags = (parseFloat(vm.postData.total_no_of_bags)+parseFloat(record.no_of_bags)).toFixed(0);

      } 

      vm.doFormat();       
    }

   vm.doFormat = function() 
   {
    var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.commission));
    vm.postData.commission =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.commission_amount));
    vm.postData.commission_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.cess_value));
    vm.postData.cess_value =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.colly_value));
    vm.postData.colly_value =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_expenses_amount));
    vm.postData.total_expenses_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_net_expenses_amount));
    vm.postData.total_net_expenses_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.total_no_of_bags));
    vm.postData.total_no_of_bags =  formatValue.toFixed(0);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.farmer_total_amount));
    vm.postData.farmer_total_amount =  formatValue.toFixed(2);


    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.expenses_per_bag));
    vm.postData.expenses_per_bag =  formatValue.toFixed(2);

    if(parseFloat(vm.postData.expenses_per_bag) > 0 && vm.postData.farmer_total_no >0)
    { 
       formatValue =  parseFloat(vm.postData.expenses_per_bag) * parseFloat(vm.postData.farmer_total_no);
       vm.postData.expenses_per_bag_value =  formatValue.toFixed(2);
  
      formatValue = parseFloat(vm.postData.expenses_per_bag) * parseFloat(vm.postData.farmer_total_no);
      vm.postData.total_net_expenses_amount =  formatValue.toFixed(2);
    }
    else
    {
        formatValue =0;
        vm.postData.expenses_per_bag_value =  formatValue.toFixed(2);

        vm.postData.total_net_expenses_amount =  parseFloat(vm.postData.total_expenses_amount).toFixed(2);
    }
    
    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.unloading_charges));
    vm.postData.unloading_charges =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.freight_value));
    vm.postData.freight_value =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.advance_amount));
    vm.postData.advance_amount =  formatValue.toFixed(2);

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.bal_amount));
    vm.postData.bal_amount =  formatValue.toFixed(2);
    
    var calcValue = (parseFloat(vm.postData.farmer_total_amount) *  parseFloat(vm.postData.commission) / 100).toFixed(2);
    vm.postData.commission_amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

    // calcValue = (parseFloat(vm.postData.farmer_total_amount)) - (parseFloat(vm.postData.commission_amount) + parseFloat(vm.postData.cess_value) + parseFloat(vm.postData.colly_value) + parseFloat(vm.postData.freight_value)).toFixed(2);
    // vm.postData.nett_amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

    formatValue = parseFloat(vm.postData.farmer_total_amount) -  parseFloat(vm.postData.commission_amount) -  parseFloat(vm.postData.unloading_charges) -  parseFloat(vm.postData.freight_value) -  parseFloat(vm.postData.total_net_expenses_amount);
    vm.postData.nett_amount =  formatValue.toFixed(2);

    calcValue = (parseFloat(vm.postData.nett_amount) - parseFloat(vm.postData.advance_amount) - parseFloat(vm.postData.cash_payment_amount)).toFixed(2);
    vm.postData.bal_amount = helperService.currencyToNumber($filter('number')(calcValue)).toFixed(2);

    if(vm.postData.bill_type ==1)
    {
          vm.postData.nett_amount =  parseFloat(0).toFixed(2);

          console.log(vm.postData.nett_amount);
    }

    formatValue = helperService.currencyToNumber($filter('number')(vm.postData.cash_payment_amount));
    vm.postData.cash_payment_amount =  formatValue.toFixed(2);

    //Cr Dr Display
    var calcRate = ((parseFloat(vm.postData.previous_balance) - parseFloat(vm.postData.bal_amount))).toFixed(2);
    vm.postData.closing_total_amount = helperService.currencyToNumber($filter('number')(calcRate)).toFixed(2);


    vm.postData.closing_balance =  parseFloat(vm.postData.closing_total_amount); 

    vm.closing_balance = vm.customCrDrNumber(vm.postData.closing_balance);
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
      vm.current_index = vm.rsFarmerBillDetailList.indexOf(vm.selectedRecord);
    }
    var params = {};
 
    params = {"url":"transaction/sale/page.html", "controller":"saleAddEditCtrl", "formParams":{"id":0,"fromAction": fromAction, "billgroup": vm.postData.bill_group, "farmer": vm.postData.farmer_ledger, "from": vm.from, "farmer_detail_list": vm.rsFarmerBillDetailList[vm.current_index], "selected_record":vm.selectedRecord,
                              "current_index": vm.current_index, "view_mode": vm.view_mode,"bill_type":vm.postData.bill_type,"farmer_bill_details": angular.copy(vm.rsFarmerBillDetailList) }};

 
    modalService.windowNormal("lg", params, vm.successCallbackAddModule, vm.errorCallbackAddModule);
  }

  vm.successCallbackAddModule = function(response)
  {
    /*response.customer_name = response.customer_ledger.name;*/
    response.item_name = response.item.name;

    /*response.customer_ledger_id = response.customer_ledger.id;*/
    response.item_id = response.item.id;

    if(vm.fromAction == 0)
       vm.rsFarmerBillDetailList.push(response);
    else
      vm.rsFarmerBillDetailList.splice(vm.current_index, 1, response);

      
      vm.coolyCalculation();
      vm.cessCalculation();

      vm.farmerTotalUpdate();  
      vm.doFormat();
  }

  vm.coolyCalculation = function(){

      vm.cooly = 0.00;

      
      vm.weight_list = $filter('filter')(vm.rsFarmerBillDetailList, function(value){  
        return value.unit_id == 1;      
      });

      vm.cooly = vm.cooly + vm.total(vm.weight_list, 'kg',vm.cooly_min,vm.cooly_max,vm.from_cooly_max,vm.to_cooly_min);
     

      vm.nos_list = $filter('filter')(vm.rsFarmerBillDetailList, function(value){  
       return value.unit_id == 2;      
      });
    
      vm.cooly = vm.cooly + (vm.total(vm.nos_list, 'no') * vm.cooly_no);
      

      vm.postData.colly_value = vm.cooly;


  }

  vm.cessCalculation = function(){

      vm.cess = 0.00;

      
      vm.weight_list = $filter('filter')(vm.rsFarmerBillDetailList, function(value){  
        return value.unit_id == 1;      
      });

      vm.cess = vm.cess + vm.total(vm.weight_list, 'kg',vm.cess_min,vm.cess_max,vm.from_cess_max,vm.to_cess_min);
     

      vm.nos_list = $filter('filter')(vm.rsFarmerBillDetailList, function(value){  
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
    vm.from = "farmerbill";

    if(vm.postData.bill_type ==1 && vm.rsFarmerBillDetailList.length >=1)
    {
        modalService.errorMessage({"text":"Consignment Bill  should be contain only one details"});

        return false;
    }
    vm.addModuleSale(0);
  }


  vm.checkActionCanDo = function(){
      if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
          return false;
      }
      return true;
  }


  vm.doEdit = function() //sale details edit row
  {  
      //vm.postData.colly_value = parseFloat(vm.postData.colly_value) - parseFloat(vm.selectedRecord.cooly); 
      if(vm.checkActionCanDo())
      {     
        if(parseFloat(vm.selectedRecord.status) > 0)
        {
           var params = {"text":"Last bill of this farmer only can edit. So, can't edit this bill."};
           modalService.errorMessage(params);

          return false;
        }
        if(vm.selectedRecord.direct_sales == 1  && vm.view_mode == true){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
        }
        
        vm.from = "farmerbill";
        vm.addModuleSale(1);
      }
  }

  vm.doDelete = function(){
    if(parseFloat(vm.selectedRecord.status) > 0)
      {
         var params = {"text":"Last bill of this farmer only can delete. So, can't delete this bill."};
         modalService.errorMessage(params);

        return false;
      }

      if(vm.selectedRecord.direct_sales == 1){
              var params = {"text":"This Farmer Bill Should be Invoiced  "};
              modalService.errorMessage(params);
              return false;
      }
    vm.doRemoveFarmerItem(vm.rsFarmerBillDetailList.indexOf(vm.selectedRecord));
  }


  vm.doCal = function(index)
  {   
    if(vm.rsFarmerBillDetailList[index].unit == "Kgs")
    {
          vm.idSelectedRow = index;
          vm.row_id    = vm.rsFarmerBillDetailList[index].id;

          vm.from = "farmerbill";

        
          var params = {};
        
          params = {"url":"transaction/sale/weight_page.html", "controller":"weightAddEditCtrl", "formParams":{"id": formParams.id, "recordList" : vm.rsFarmerBillDetailList[index]['sales_details'], "no": vm.rsFarmerBillDetailList[index].no, "qty": vm.rsFarmerBillDetailList[index].qty, "sales_details": vm.rsFarmerBillDetailList.sales_details ,"bill_type":vm.postData.bill_type,"from": vm.from}};
          modalService.windowNormal("md", params, vm.successCallbackAddModule1, vm.errorCallbackAddModule1);
      }
    }

 vm.successCallbackAddModule1 = function(response,index)
  {

    //console.log(response);
    vm.rsFarmerBillDetailList[vm.idSelectedRow].sales_details = response.weightlist;

    //alert(JSON.stringify());
    vm.rsFarmerBillDetailList[vm.idSelectedRow].qty = response.qty;

    vm.postData.recordLength = response.recordLength;

    vm.farmerTotalUpdate();

    vm.doFormat();
  }

  vm.errorCallbackAddModule1 = function(response)
  {
    //noop      
  }  

  vm.AddNewModule = function(toControl)
  {
    vm.addModule = toControl;
    var params = {};
    var screen_size = "lg";
    
    if(vm.addModule == 'farmer')
    {
      params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"fromModule": 'sale', "id": 0, "set_value":1, "continuous_add": 1, "data":angular.copy(vm.postData),  "account_type_id": 5}};
      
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
      if(vm.addModule == 'farmer')
      {
        //vm.ledgers.push({'id':response.rs.id, 'name':response.rs.name});

        vm.postData.farmer_ledger = response.rs; //$filter('filter')(vm.ledgers, {id: response.rs.id}, true)[0];
        //vm.postData.farmer_ledger_id = response.rs.id;
        //vm.postData.farmer_ledger    = response.rs.name;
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


   vm.doAddCashPayment = function(){     
    if(!vm.postData.farmer_ledger)
    {
      alert("Please choose farmer  and try again.");
      return false;
    } 
    if(vm.postData.bal_amount <= 0 && (vm.postData.payment_id <= 0 || vm.postData.payment_id == undefined))
    {
      alert("Balance should be greater than zero.");
      return false;
    } 

    var payment_id = 0;
    if(vm.postData.payment_id > 0)
      payment_id = vm.postData.payment_id;
    
    var params = {"url":"transaction/payment/page.html", "controller":"paymentAddEditCtrl", "formParams":{"id": payment_id,  "ledger_name": vm.postData.farmer_ledger.name, "ledger_id": vm.postData.farmer_ledger.id, "previous_balance":vm.postData.previous_balance ,"balance_amount": vm.postData.bal_amount, "balance": vm.closing_balance, "view_mode": vm.view_mode, "from_module":"farmerBill"}};

    modalService.windowNormal("",params, vm.returnPaymentSaveCompleted, vm.returnPaymentSaveError);
  }


  vm.returnPaymentSaveCompleted = function (response) {
    vm.postData.payment_id = response.data.id;
    vm.postData.cash_payment_amount = response.data.nett_amount; 
    vm.doFormat();    
  }

  vm.returnPaymentSaveError = function () {
        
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
      
      var params = {"url":"transaction/farmer_bill/expense_page.html", "controller":"farmerExpensesAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedExpensesRow, "button":vm.button, "selected_record": angular.copy(vm.selectedExpensesRecord),"current_index": vm.current_index_expenses,"supplier_id":vm.postData.vendor_id,"rate_value":vm.rate_value, "transaction_detail_list": angular.copy(vm.rsExpensesDetailList),'consignment_type':vm.consignment_type,'expenses':vm.expenses}};

      modalService.windowNormal("",params, vm.returnSaveExpensesCompleted, vm.returnSaveExpensesError);
    /*}*/   
  }

  vm.doCreateExpenses = function(){
    if(parseFloat(vm.postData.expenses_per_bag) ==0)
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
      if(parseFloat(vm.postData.expenses_per_bag) ==0)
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
 
 vm.doClearExpenseDetails  = function () {

   vm.rsExpensesDetailList =[];
   vm.postData.total_expenses_amount = parseFloat(0).toFixed(2);
 }
  vm.doBillTypeChange  = function () {

   vm.rsExpensesDetailList   = [];
   vm.rsFarmerBillDetailList = [];
   vm.postData.freight_value = parseFloat(0).toFixed(2);
   vm.postData.unloading_charges = parseFloat(0).toFixed(2);

  if(vm.postData.bill_type ==1)
    vm.postData.commission = $rootScope.consignment_purchase_commission;
  else
    vm.postData.commission = $rootScope.direct_purchase_commission;


   vm.farmerTotalUpdate();  
   vm.doFormat();
 }

}]);

app.controller('farmerExpensesAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", "$http",
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI,$http)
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

app.controller('billGroupSelectCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  

  var vm = this;
  vm.route = "farmer_bill";

  vm.postData = {};

  vm.id = formParams.id;

  vm.recordList = formParams.bill_group_value; 

  //console.log(vm.recordList);  
  vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Bill Group";

      if(vm.recordList.length>0)
      {
        vm.setSelectedRow(vm.recordList[0]);
      }else{
        vm.idSelectedRow = undefined;
      }

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
  }

  vm.setSelectedRow = function(record){
        vm.idSelectedRow = record.bill_group_id;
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

  //Registration Form Submit
  vm.doSave = function()
  {

      vm.postData.bill_group_value = vm.idSelectedRow;

      /*console.log(vm.postData.bill_group_value);*/

      $uibModalInstance.close(vm.postData); 
  }

}]);


app.controller('PrintPendingBillCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  
  $scope.open = false;

  var vm = this;
  vm.route = "sale";

  vm.NumberOfRows = 5;
  //vm.currentPage = 0;
  vm.pageSize = 10;

  vm.postData = {};

  vm.recordList = angular.copy(formParams.recordList);
  vm.print_pending_bill_val = formParams.print_pending_bill_val;
  vm.selectall = 0;
  // vm.postData.total_amount = vm.qty;
  vm.data_list = [];
  vm.data_removelist = [];
  vm.initDefaultValues = function(){
    vm.viewby = 5;
    vm.totalRecords = vm.recordList.length;
    vm.CurrentPageNumber = 0;
    vm.NumberOfRows = vm.viewby;
  }

  vm.initDefaultValues();

  vm.setPage = function (pageNo) {
    vm.CurrentPageNumber = pageNo;
  };

  //window.alert(JSON.stringify(vm.totalRecords));

  vm.pageChanged = function() {    
    vm.currentPage=vm.CurrentPageNumber-1;
  };

  vm.selectAll = function(data)
  {
    vm.select_all = data;
    
      for(var j=0; j < vm.recordList.length; j++)
      {
        
        if(vm.select_all == 1)
          {
            vm.recordList[j]['selected_farmer'] = 1;
            vm.select_all == 1;
            vm.selectall == 1;
          }
          else
          {
            vm.recordList[j]['selected_farmer'] = 0;
            vm.selectall == 0;
          }
          vm.data_list.push(vm.recordList[j]);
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

  
    
  vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Print Pending Bill";
      vm.postData.amount="";

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      if(vm.print_pending_bill_val == 1)
      {
        vm.selectAll(1);
        vm.selectall=1;
      }
  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  vm.initValues();

  vm.selectRecord = function(record,id)
  { 
    if(record != undefined)
    { 
      var index = vm.data_list.indexOf(record);
       
      if(record['selected_farmer']) {
        if(index === -1) {
            vm.data_list.push(record);
        }
      } else {
        for(var i = 0; i < vm.data_list.length; i++) {        
            if(vm.data_list[i].id == id) {
                vm.data_list.splice(i, 1);
                break;
            }
        }
      }

      if(vm.print_pending_bill_val ==1)
      { 
        if(record['selected_farmer'] == 0)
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
      
    }
    
    //console.log(vm.data_list);
    // vm.recordList = $filter('filter')(vm.data_list, function(value){  
    //     return value.selected_farmer == 1;      
    //   });

    // vm.rsListCopy = angular.copy(vm.recordList);
  }

  vm.doSave = function () {      
  //console.log(vm.data_list)           
    $uibModalInstance.close(vm.data_list);
    blockUI.stop();
  }
  
}]);





/*app.controller('weightAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  

  var vm = this;
  vm.route = "farmer_bill";

  vm.currentPage = 0;
  vm.pageSize = 5;
  vm.data = [];
  vm.q = '';

  vm.postData = {};

  vm.id = formParams.id;

  vm.recordList = formParams.recordList; 
  
  vm.no = formParams.no_value;

  vm.postData.total_amount = formParams.qty;

  
  vm.initValues = function(){
      vm.default = 0;

      vm.formTitle = "Weight";

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);
  }

  vm.initValues();

  vm.doRemoveDetailList = function(index)
  {
    vm.recordList.splice(index, 1);

    vm.doCalculateWeight();
  }

  vm.doCalculateWeight = function(index)
  {
    vm.postData.total_amount = helperService.valueFormat(0, 2);
    vm.postData.total_amount =0;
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
    
    if(vm.recordList.length < vm.no)
    {

      var val = vm.postData.amount;
      var newRow = {  weight: val
                    };
          
      vm.recordList.push(newRow);


      vm.postData.amount = "";
      
      vm.doCalculateWeight();

    }
    else{
      var params = {"text":"Split Up No's and the No's Specified should be equal"};
      modalService.errorMessage(params);        
      return false;
    }

  }

  vm.doCancel = function(){
    $uibModalInstance.dismiss();
  }

  //Registration Form Submit
  vm.doSave = function()
  {
   
    if(vm.recordList.length == vm.no)
    {

      vm.postData.qty = vm.postData.total_amount;
      vm.postData.weightlist = vm.recordList;

      vm.postData.recordLength = vm.recordList.length;

      $uibModalInstance.close(vm.postData);
    }
    else {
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

app.filter('startFrom', function() {
    return function(input, start) {
        start = +start; //parse to int
        return input.slice(start);
    }
});*/