'use strict';
app.controller('updatePriceCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "dataService", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, dataService) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "ledger";

  vm.postData = {};

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;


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

  vm.postData.date = new Date();

  if($rootScope.super_admin == 0 && $rootScope.menu_pages.top_menu.top_menu_edit_days >0)
  { 

    var d = new Date();

    d.setDate(d.getDate() - parseInt($rootScope.menu_pages.top_menu.top_menu_edit_days));

    d = moment(d).format("YYYY-MM-DD")

    vm.datepickerOptions = {
      minDate: d
    };

  }

  vm.initDefaultValues = function(){    

      vm.rsList = [];

      vm.itemList = [];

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

      if(vm.NumberOfRows > vm.itemList.length){
          var diff = vm.NumberOfRows - vm.itemList.length;
          for(var i=0;i<diff;i++) {
            vm.itemList.push({'id':-1,'setActive':false});
          }            
      }
  }

  vm.initDefaultValues();

  vm.formPostData = function(){

      var current_date = moment(vm.postData.date).format("YYYY-MM-DD");
      vm.filterParameters = {'date':current_date};
      var post_data = {  //prepare payload for request
          'filterParameters': vm.filterParameters
      }
      return post_data;    
  }

  vm.doSearch = function() {
    
    
    var post_data = vm.formPostData();

    crudService.GetData(vm.route+'_update_price_list', post_data, listSuccessCallBack, listErrorCallBack);
  }

  function listSuccessCallBack(response, status)
  {

    vm.rsList       = response.index;

    vm.itemList       = response.item_list;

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

    if(vm.itemList.length>0)
    {
      vm.setSelectedRow(vm.itemList[0]);
    }else{
        vm.idSelectedRow = undefined;
    }

    if(vm.NumberOfRows > vm.itemList.length){
        var diff = vm.NumberOfRows - vm.itemList.length;
        for(var i=0;i<diff;i++) {
          vm.itemList.push({'id':-1,'setActive':false});
        }            
    }

  }

  vm.doFormat = function(index)
  {   
    for(var i = 0, len = vm.itemList.length; i < len; i++) 
    {
      var record = vm.itemList[i];

      var formatValue = helperService.currencyToNumber($filter('number')(record.rate));
      record.rate =  formatValue.toFixed(2);  
    } 

  }

    //*** Form Table Related Code Start Here
  vm.setSelectedRow = function(record)
  {      
      vm.idSelectedRow = record.farmer_bill_details_id;
      vm.selectedRecord = record;
  }

  vm.doUpdate = function()
  {
      vm.item_price_list = $filter('filter')(vm.itemList, function(value){  
        return value.id > 0;      
      });

      var post_data = {'item_price_list' : vm.item_price_list};

      crudService.GetData(vm.route+'_update_rate', post_data, UpdateSuccessCallBack, listErrorCallBack);
  }

  function UpdateSuccessCallBack(response)
  {

      modalService.successMessage({'text':response});
      
      vm.doSearch();
  }

  function listErrorCallBack()
  {
    alert("list error call back");
  }

}]);


