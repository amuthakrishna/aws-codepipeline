'use strict';
app.controller('userPermissionCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "user_permission";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'user_permissions.name', type:'str', name:'Name'}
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
      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'dataType' : vm.searchList.type,
          'search' : vm.search,
          'is_search' : vm.searchFlag,
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows
      }
      return post_data;
  }

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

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
        vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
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
        vm.initDefaultValues();

        vm.init();
    }

    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record){
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
        vm.is_default = record.is_default;

        if(vm.selectedRecord.is_archive == 0){
            vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
        }else{
            vm.ArchiveName = 'Un-Archive';//$filter('translate')('form_buttons.UN-ARCHIVE');
        }
    }

    //*** Index Form Actions Method Start Here
    vm.resolveParams = function (fromAction){
        var params = {"url":"master/user_permission/page.html", "controller":"userPermissionAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "button" : vm.button}};

        //modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        modalService.windowLarge(params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.doCreate = function(){
        vm.button = true;
        vm.resolveParams(0);
    }

    vm.checkActionCanDo = function(){
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

    vm.doEdit = function(fromAction){
        vm.button = (fromAction === 1) ? true : false;
        if(vm.checkActionCanDo())
        {
            vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.USER_PERMISSION'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.doArchive = function(){
        if(vm.checkActionCanDo())
        {
            var params = "";

            params = {"url":"common/archive.html", 
                      "controller":"recordArchiveCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "is_archive":vm.selectedRecord.is_archive,
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.USER_PERMISSION'),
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
    //*** Index Form Actions Method End Here
}]);

app.controller('userPermissionAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.route = "user_permission";

  vm.postData = {};

  vm.button = (formParams.button == undefined) ? true : formParams.button;

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add User Premission" : "Edit User Premission";

      if(vm.button == false)
      {
        vm.formTitle = "View User Premission";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
    vm.user_permission_module_lists = angular.copy(response.user_permission_module_lists);
    vm.rsTransactionList = $filter('filter')(response.user_permission_module_lists, {main_module_id: 'transaction'}, true);
    vm.rsReportList = $filter('filter')(response.user_permission_module_lists, {main_module_id: 'enquiry'}, true);
    vm.rsSettingList = $filter('filter')(response.user_permission_module_lists, {main_module_id: 'setting'}, true);
    
    vm.rsOtherSettingList = $filter('filter')(response.user_permission_module_lists, {main_module_id: 'other_setting'}, true);
    vm.rsTopMenuList = $filter('filter')(response.user_permission_module_lists, {main_module_id: 'top_menu'}, true);

    if( vm.postData.id > 0 )
    {
        /*** Record vice populate ***/
        vm.postData.name                 = response.data.name;

         vm.transaction_insert = $filter('filter')(vm.rsTransactionList, {insert_allowed: 'N'}, true);
        if(vm.transaction_insert.length > 0){
            vm.transaction_insert = 'N'; }
        else{
          vm.transaction_insert = 'Y';   }

        //transaction update
        vm.transaction_update = $filter('filter')(vm.rsTransactionList, {update_allowed: 'N'}, true);
        if(vm.transaction_update.length > 0){
            vm.transaction_update = 'N'; }
        else{
          vm.transaction_update = 'Y';   }

        //transaction delete
        vm.transaction_delete = $filter('filter')(vm.rsTransactionList, {delete_allowed: 'N'}, true);
        if(vm.transaction_delete.length > 0){
            vm.transaction_delete = 'N'; }
        else{
          vm.transaction_delete = 'Y';   }

        //transaction view
        vm.transaction_find = $filter('filter')(vm.rsTransactionList, {find_allowed: 'N'}, true);
        if(vm.transaction_find.length > 0){
            vm.transaction_find = 'N'; }
        else{
          vm.transaction_find = 'Y';   }

        //transaction print
        vm.transaction_print = $filter('filter')(vm.rsTransactionList, {print_allowed: 'N'}, true);
        if(vm.transaction_print.length > 0){
            vm.transaction_print = 'N'; }
        else{
          vm.transaction_print = 'Y';   }

        vm.transaction_bulk_print = $filter('filter')(vm.rsTransactionList, {bulk_print_allowed: 'N'}, true);
        if(vm.transaction_bulk_print.length > 0){
            vm.transaction_bulk_print = 'N'; }
        else{
          vm.transaction_bulk_print = 'Y';   }

        //report excel
        vm.report_excel = $filter('filter')(vm.rsReportList, {excel_allowed: 'N'}, true);
        if(vm.report_excel.length > 0){
            vm.report_excel = 'N'; }
        else{
          vm.report_excel = 'Y';   }

         //report print
        vm.report_print = $filter('filter')(vm.rsReportList, {print_allowed: 'N'}, true);
        if(vm.report_print.length > 0){
            vm.report_print = 'N'; }
        else{
          vm.report_print = 'Y';   }

        //report view
        vm.report_view = $filter('filter')(vm.rsReportList, {update_allowed: 'N'}, true);
        if(vm.report_view.length > 0){
            vm.report_view = 'N'; }
        else{
          vm.report_view = 'Y';   }

        //setting insert
        vm.setting_insert = $filter('filter')(vm.rsSettingList, {insert_allowed: 'N'}, true);
        if(vm.setting_insert.length > 0){
            vm.setting_insert = 'N'; }
        else{
          vm.setting_insert = 'Y';   }

        //setting update
        vm.setting_update = $filter('filter')(vm.rsSettingList, {update_allowed: 'N'}, true);
        if(vm.setting_update.length > 0){
            vm.setting_update = 'N'; }
        else{
          vm.setting_update = 'Y';   }

        //setting delete
        vm.setting_delete = $filter('filter')(vm.rsSettingList, {delete_allowed: 'N'}, true);
        if(vm.setting_delete.length > 0){
            vm.setting_delete = 'N'; }
        else{
          vm.setting_delete = 'Y';   }

        //setting archive
        vm.setting_archive = $filter('filter')(vm.rsSettingList, {archive_allowed: 'N'}, true);
        if(vm.setting_archive.length > 0){
            vm.setting_archive = 'N'; }
        else{
          vm.setting_archive = 'Y';   }
    }
    else{
      vm.rsTopMenuList[0].top_menu_edit_days = 0;
    }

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

    vm.doSetMenuVisible = function(forModule)
    {
      if(forModule == 1) //Transaction
      {
        if(vm.rsTopMenuList[0].top_menu_transaction == 'Y')
        {
          vm.rsTransactionList = [];
          vm.rsTransactionList = $filter('filter')(angular.copy(vm.user_permission_module_lists), {main_module_id: 'transaction'}, true);
        }
      } else if(forModule == 2) //Report
      {
        if(vm.rsTopMenuList[0].top_menu_enquiry == 'Y')
        {
          vm.rsReportList = [];
          vm.rsReportList = $filter('filter')(angular.copy(vm.user_permission_module_lists), {main_module_id: 'enquiry'}, true);
        }
      } else if(forModule == 3) //Setting
      {
        if(vm.rsTopMenuList[0].top_menu_setting == 'Y')
        {
          vm.rsSettingList = [];
          vm.rsOtherSettingList = [];

          vm.rsSettingList = $filter('filter')(angular.copy(vm.user_permission_module_lists), {main_module_id: 'setting'}, true);
          vm.rsOtherSettingList = $filter('filter')(angular.copy(vm.user_permission_module_lists), {main_module_id: 'other_setting'}, true);
        }
      }
    }

    //This method uses for form validation
    vm.formValidation = function(){
        //clear the errors object
        vm.postData.errors = {};
        if(!vm.postData.name) vm.postData.errors.name = 1;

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

    vm.doCheckPermissionValidation = function ()
    {
      if(vm.rsTopMenuList[0].top_menu_transaction == 'N' && vm.rsTopMenuList[0].top_menu_enquiry == 'N' && vm.rsTopMenuList[0].top_menu_setting == 'N')
      {
        var params = {"text":"Please select any menu for user permission."};
        modalService.errorMessage(params);        
        return false;
      } else{
        var flag_Transaction = false;
        var flag_Report = false;
        var flag_Setting = false;

        if(vm.rsTopMenuList[0].top_menu_transaction == 'Y')
        {
          for(var i=0;i<vm.rsTransactionList.length;i++) {
            var record = vm.rsTransactionList[i];
            if(record.visible == 'Y')
            {
              flag_Transaction = true;
            }
          }            
        }

        if(vm.rsTopMenuList[0].top_menu_enquiry == 'Y')
        {
          for(var i=0;i<vm.rsReportList.length;i++) {
            var record = vm.rsReportList[i];
            if(record.visible == 'Y')
            {
              flag_Report = true;
            }
          }            
        }

        if(vm.rsTopMenuList[0].top_menu_setting == 'Y')
        {
          for(var i=0;i<vm.rsSettingList.length;i++) {
            var record = vm.rsSettingList[i];
            if(record.visible == 'Y')
            {
              flag_Setting = true;
            }
          }            
        }

        if(flag_Transaction == false && flag_Report == false && flag_Setting == false)
        {
          var params = {"text":"You are not select any module to set visible."};
          modalService.errorMessage(params);        
          return false;
        }
      }

      return true;
    }

    //transaction
    vm.doSetAllTransaction = function(selected_row,id,rs)
    {   
        for(var $i= 0;$i<vm.rsTransactionList.length;$i++) 
        {
          if(selected_row == 'Y')
          {
            if(vm.rsTransactionList[$i]['id'] == id)
            {
              vm.rsTransactionList[$i]['insert_allowed'] = 'Y';
              vm.rsTransactionList[$i]['update_allowed'] = 'Y';
              vm.rsTransactionList[$i]['delete_allowed'] = 'Y';
              vm.rsTransactionList[$i]['find_allowed']   = 'Y';
              vm.rsTransactionList[$i]['print_allowed']  = 'Y';
              vm.rsTransactionList[$i]['bulk_print_allowed']  = 'Y';

              vm.insert = $filter('filter')(vm.rsTransactionList, {insert_allowed: 'Y'}, true);
              vm.update = $filter('filter')(vm.rsTransactionList, {update_allowed: 'Y'}, true);
              vm.delete = $filter('filter')(vm.rsTransactionList, {delete_allowed: 'Y'}, true);
              vm.find   = $filter('filter')(vm.rsTransactionList, {find_allowed: 'Y'}, true);
              vm.print  = $filter('filter')(vm.rsTransactionList, {print_allowed: 'Y'}, true);
              vm.bulk_print  = $filter('filter')(vm.rsTransactionList, {bulk_print_allowed: 'Y'}, true);
              
              var count = vm.rsTransactionList.length;
              
              if(count == vm.insert.length)
              {
                vm.transaction_insert = 'Y';
              }
              else
              {
                vm.transaction_insert = 'N';
              }

              if(count == vm.update.length)
              {
                vm.transaction_update = 'Y';
              }
              else
              {
                vm.transaction_update = 'N';
              }
              
              if(count == vm.delete.length)
              {
                vm.transaction_delete = 'Y';
              }
              else
              {
                vm.transaction_delete = 'N';
              }

              if(count == vm.find.length)
              {
                vm.transaction_find = 'Y';
              }
              else
              {
                vm.transaction_find = 'N';
              }

              if(count == vm.print.length)
              {
                vm.transaction_print = 'Y';
              }
              else
              {
                vm.transaction_print = 'N';
              }
              if(count == vm.print.length)
              {
                vm.transaction_bulk_print = 'Y';
              }
              else
              {
                vm.transaction_bulk_print = 'N';
              }

              return false;
            }     
          }
          else if(selected_row == 'N')
          {
            if(vm.rsTransactionList[$i]['id'] == id)
            {
              vm.rsTransactionList[$i]['insert_allowed'] = 'N';
              vm.rsTransactionList[$i]['update_allowed'] = 'N';
              vm.rsTransactionList[$i]['delete_allowed'] = 'N';
              vm.rsTransactionList[$i]['find_allowed']   = 'N';
              vm.rsTransactionList[$i]['print_allowed']  = 'N';
              vm.rsTransactionList[$i]['bulk_print_allowed']  = 'N';
              vm.transaction_insert = 'N';
              vm.transaction_update = 'N';
              vm.transaction_delete = 'N';
              vm.transaction_find   = 'N';
              vm.transaction_print  = 'N';
              vm.transaction_bulk_print  = 'N';
              return false;
            } 
          } 
        } 
    }

    vm.doUnSetAllTransaction = function(selected_row,id)
    {
      for(var $i= 0;$i<vm.rsTransactionList.length;$i++) 
      {
        if(vm.rsTransactionList[$i]['id'] == id)
        {
          if(vm.rsTransactionList[$i]['insert_allowed'] == 'Y' && vm.rsTransactionList[$i]['update_allowed'] == 'Y' && vm.rsTransactionList[$i]['delete_allowed'] == 'Y' && vm.rsTransactionList[$i]['find_allowed']   == 'Y' && vm.rsTransactionList[$i]['print_allowed']   == 'Y'  && vm.rsTransactionList[$i]['bulk_print_allowed']   == 'Y')
          {
            vm.rsTransactionList[$i]['all']  = 'Y';  
          }
          else
          {
            vm.rsTransactionList[$i]['all']  = 'N';
          }
        }  
      }
    }

    //report
    vm.doSetAllReport = function(selected_row,id,rs)
    { 
        for(var $i= 0;$i<vm.rsReportList.length;$i++) 
        {
          if(selected_row == 'Y')
          {
            if(vm.rsReportList[$i]['id'] == id)
            {
              vm.rsReportList[$i]['update_allowed']        = 'Y';
              vm.rsReportList[$i]['print_allowed']         = 'Y';
              vm.rsReportList[$i]['excel_allowed']         = 'Y';

              vm.view  = $filter('filter')(vm.rsReportList, {update_allowed: 'Y'}, true);
              vm.print = $filter('filter')(vm.rsReportList, {print_allowed: 'Y'}, true);
              vm.excel = $filter('filter')(vm.rsReportList, {excel_allowed: 'Y'}, true);
              
              var count = vm.rsReportList.length;
              
              if(count == vm.view.length)
              {
                vm.report_view = 'Y';
              }
              else
              {
                vm.report_view = 'N';
              }

              if(count == vm.print.length)
              {
                vm.report_print = 'Y';
              }
              else
              {
                vm.report_print = 'N';
              }
              
              if(count == vm.excel.length)
              {
                vm.report_excel = 'Y';
              }
              else
              {
                vm.report_excel = 'N';
              }

              return false;
            }                 
          }
          else if(selected_row == 'N')
          {
            if(vm.rsReportList[$i]['id'] == id)
            {
              vm.rsReportList[$i]['update_allowed']         = 'N';
              vm.rsReportList[$i]['print_allowed']        = 'N';
              vm.rsReportList[$i]['excel_allowed'] = 'N';
              vm.report_view  = 'N';
              vm.report_print = 'N';
              vm.report_excel = 'N';
              return false;
            }
          }  
        }
    }

    vm.doUnSetAllReport = function(selected_row,id)
    {
      for(var $i= 0;$i<vm.rsReportList.length;$i++) 
      {
          if(vm.rsReportList[$i]['id'] == id)
          {
            if(vm.rsReportList[$i]['update_allowed'] == 'Y' && vm.rsReportList[$i]['print_allowed'] == 'Y' && vm.rsReportList[$i]['excel_allowed'] == 'Y')
            {
              vm.rsReportList[$i]['all']  = 'Y';  
            }
            else
            {
              vm.rsReportList[$i]['all']  = 'N';
            }
          }  
      }
    }

    //setting
    vm.doSetAllSetting = function(selected_row,id,rs)
    { 
          for(var $i= 0;$i<vm.rsSettingList.length;$i++) 
          {
             if(selected_row == 'Y')
             {
                if(vm.rsSettingList[$i]['id'] == id)
                {
                  vm.rsSettingList[$i]['insert_allowed']   = 'Y';
                  vm.rsSettingList[$i]['update_allowed']   = 'Y';
                  vm.rsSettingList[$i]['delete_allowed']   = 'Y';
                  vm.rsSettingList[$i]['archive_allowed']  = 'Y';

                  vm.insert  = $filter('filter')(vm.rsSettingList, {insert_allowed: 'Y'}, true);
                  vm.update  = $filter('filter')(vm.rsSettingList, {update_allowed: 'Y'}, true);
                  vm.delete  = $filter('filter')(vm.rsSettingList, {delete_allowed: 'Y'}, true);
                  vm.archive = $filter('filter')(vm.rsSettingList, {archive_allowed: 'Y'}, true);
                  
                  var count = vm.rsSettingList.length;
                  
                  if(count == vm.insert.length)
                  {
                    vm.setting_insert = 'Y';
                  }
                  else
                  {
                    vm.setting_insert = 'N';
                  }

                  if(count == vm.update.length)
                  {
                    vm.setting_update = 'Y';
                  }
                  else
                  {
                    vm.setting_update = 'N';
                  }
                  
                  if(count == vm.delete.length)
                  {
                    vm.setting_delete = 'Y';
                  }
                  else
                  {
                    vm.setting_delete = 'N';
                  }

                  if(count == vm.archive.length)
                  {
                    vm.setting_archive = 'Y';
                  }
                  else
                  {
                    vm.setting_archive = 'N';
                  }
                  return false;
                 }                 
             }
             else if(selected_row == 'N')
             {
                if(vm.rsSettingList[$i]['id'] == id)
                {
                  vm.rsSettingList[$i]['insert_allowed']  = 'N';
                  vm.rsSettingList[$i]['update_allowed']  = 'N';
                  vm.rsSettingList[$i]['delete_allowed']  = 'N';
                  vm.rsSettingList[$i]['archive_allowed'] = 'N';
                  vm.setting_insert  = 'N';
                  vm.setting_update  = 'N';
                  vm.setting_delete  = 'N';
                  vm.setting_archive = 'N';
                  return false;
                 }
             } 
          }  
    }

    vm.doUnSetAllSetting = function(selected_row,id)
    {
      
      for(var $i= 0;$i<vm.rsSettingList.length;$i++) 
      {
          if(vm.rsSettingList[$i]['id'] == id)
          {
            if(vm.rsSettingList[$i]['insert_allowed'] == 'Y' && vm.rsSettingList[$i]['update_allowed'] == 'Y' && vm.rsSettingList[$i]['delete_allowed'] == 'Y' && vm.rsSettingList[$i]['archive_allowed'] == 'Y')
            {
              vm.rsSettingList[$i]['all']  = 'Y';  
            }
            else
            {
              vm.rsSettingList[$i]['all']  = 'N';
            }
          }  
      }
    }
    
    //transaction insert ng-repeat
    vm.transactionCheckInsert = function(transaction_insert){
      
      vm.transaction_insert = $filter('filter')(transaction_insert, {insert_allowed: 'N'}, true);
    
      if(vm.transaction_insert.length > 0)
        vm.transaction_insert = 'N';
      else
        vm.transaction_insert = 'Y';
      
    }
    
    //transaction insert header checkbox
    vm.doTransactionInsert = function(transaction_insert)
    {      
      if(transaction_insert == 'Y')
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].insert_allowed = 'Y';   
          vm.rsTransactionList[i].all = 'Y';   
        }   
      }
      else
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].insert_allowed = 'N';            
          vm.rsTransactionList[i].all = 'N';   
        }  
      }
    }

    //transaction update ng-repeat
    vm.transactionCheckUpdate = function(transaction_update){
      
      vm.transaction_update = $filter('filter')(transaction_update, {update_allowed: 'N'}, true);

      if(vm.transaction_update.length > 0)
        vm.transaction_update = 'N';
      else
        vm.transaction_update = 'Y';
      
    }
    
    //transaction update header checkbox
    vm.doTransactionUpdate = function(transaction_update)
    {      
      if(transaction_update == 'Y')
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].update_allowed = 'Y';   
          vm.rsTransactionList[i].all = 'Y';         
        }   
      }
      else
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) { 
          vm.rsTransactionList[i].update_allowed = 'N'; 
          vm.rsTransactionList[i].all = 'N';           
        }  
      }
    }

    //transaction delete ng-repeat
    vm.transactionCheckDelete = function(transaction_delete){
      
      vm.transaction_delete = $filter('filter')(transaction_delete, {delete_allowed: 'N'}, true);

      if(vm.transaction_delete.length > 0)
        vm.transaction_delete = 'N';
      else
        vm.transaction_delete = 'Y';
      
    }
    
    //transaction delete header checkbox
    vm.doTransactionDelete = function(transaction_delete)
    {      
      if(transaction_delete == 'Y')
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].delete_allowed = 'Y';  
          vm.rsTransactionList[i].all = 'Y';          
        }   
      }
      else
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].delete_allowed = 'N'; 
          vm.rsTransactionList[i].all = 'N';           
        }  
      }
    }

    //transaction view ng-repeat
    vm.transactionCheckFind = function(transaction_find){
      
      vm.transaction_find = $filter('filter')(transaction_find, {find_allowed: 'N'}, true);

      if(vm.transaction_find.length > 0)
        vm.transaction_find = 'N';
      else
        vm.transaction_find = 'Y';
      
    }
    
    //transaction view header checkbox
    vm.doTransactionFind = function(transaction_find)
    {      
      if(transaction_find == 'Y')
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].find_allowed = 'Y';     
          vm.rsTransactionList[i].all = 'Y';       
        }   
      }
      else
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].find_allowed = 'N';    
          vm.rsTransactionList[i].all = 'N';        
        }  
      }
    }

    //transaction print ng-repeat
    vm.transactionCheckPrint = function(transaction_print){
      
      vm.transaction_print = $filter('filter')(transaction_print, {print_allowed: 'N'}, true);

      if(vm.transaction_print.length > 0)
        vm.transaction_print = 'N';
      else
        vm.transaction_print = 'Y';
      
    }
    
    //transaction print header checkbox
    vm.doTransactionPrint = function(transaction_print)
    {      
      if(transaction_print == 'Y')
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].print_allowed = 'Y';   
          vm.rsTransactionList[i].all = 'Y';         
        }   
      }
      else
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].print_allowed = 'N';   
          vm.rsTransactionList[i].all = 'N';         
        }  
      }
    }


    //transaction bulk print ng-repeat
    vm.transactionCheckBulkPrint = function(transaction_bulk_print){
      
      vm.transaction_bulk_print = $filter('filter')(transaction_bulk_print, {bulk_print_allowed: 'N'}, true);

      if(vm.transaction_bulk_print.length > 0)
        vm.transaction_bulk_print = 'N';
      else
        vm.transaction_bulk_print = 'Y';
      
    }
    
    //transaction bulk print header checkbox
    vm.doTransactionBulkPrint = function(transaction_bulk_print)
    {      
      if(transaction_bulk_print == 'Y')
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].bulk_print_allowed = 'Y';   
          vm.rsTransactionList[i].all = 'Y';         
        }   
      }
      else
      {
        for(var i=0;i<vm.rsTransactionList.length;i++) {
          vm.rsTransactionList[i].bulk_print_allowed = 'N';   
          vm.rsTransactionList[i].all = 'N';         
        }  
      }
    }


    //report view ng-repeat
    vm.reportCheckView = function(report_view){
      
      vm.report_view = $filter('filter')(report_view, {update_allowed: 'N'}, true);

      if(vm.report_view.length > 0)
        vm.report_view = 'N';
      else
        vm.report_view = 'Y';
      
    }
    
    //report view header checkbox
    vm.doReportView = function(report_view)
    {      
      if(report_view == 'Y')
      {
        for(var i=0;i<vm.rsReportList.length;i++) {
          vm.rsReportList[i].update_allowed = 'Y';     
          vm.rsReportList[i].all = 'Y';       
        }   
      }
      else
      {
        for(var i=0;i<vm.rsReportList.length;i++) {
          vm.rsReportList[i].update_allowed = 'N';            
          vm.rsReportList[i].all = 'N'; 
        }  
      }
    }

    //report print ng-repeat
    vm.reportCheckPrint = function(report_print){
      
      vm.report_print = $filter('filter')(report_print, {print_allowed: 'N'}, true);

      if(vm.report_print.length > 0)
        vm.report_print = 'N';
      else
        vm.report_print = 'Y';
      
    }
    
    //report print header checkbox
    vm.doReportPrint = function(report_print)
    {      
      if(report_print == 'Y')
      {
        for(var i=0;i<vm.rsReportList.length;i++) {
          vm.rsReportList[i].print_allowed = 'Y';  
          vm.rsReportList[i].all = 'Y';           
        }   
      }
      else
      {
        for(var i=0;i<vm.rsReportList.length;i++) {
          vm.rsReportList[i].print_allowed = 'N';     
          vm.rsReportList[i].all = 'N';        
        }  
      }
    }

    //report excel ng-repeat
    vm.reportCheckExcel = function(report_excel){
      
      vm.report_excel = $filter('filter')(report_excel, {excel_allowed: 'N'}, true);

      if(vm.report_excel.length > 0)
        vm.report_excel = 'N';
      else
        vm.report_excel = 'Y';
      
    }
    
    //report excel header checkbox
    vm.doReportExcel = function(report_excel)
    {      
      if(report_excel == 'Y')
      {
        for(var i=0;i<vm.rsReportList.length;i++) {
          vm.rsReportList[i].excel_allowed = 'Y'; 
          vm.rsReportList[i].all = 'Y';            
        }   
      }
      else
      {
        for(var i=0;i<vm.rsReportList.length;i++) {
          vm.rsReportList[i].excel_allowed = 'N';   
          vm.rsReportList[i].all = 'N';          
        }  
      }
    }

    //setting insert ng-repeat
    vm.settingCheckInsert = function(setting_insert){
      
      vm.setting_insert = $filter('filter')(setting_insert, {insert_allowed: 'N'}, true);

      if(vm.setting_insert.length > 0)
        vm.setting_insert = 'N';
      else
        vm.setting_insert = 'Y';
      
    }
    
    //setting insert header checkbox
    vm.doSettingInsert = function(setting_insert)
    {      
      if(setting_insert == 'Y')
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].insert_allowed = 'Y';      
          vm.rsSettingList[i].all = 'Y';       
        }   
      }
      else
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].insert_allowed = 'N';            
          vm.rsSettingList[i].all = 'N';
        }  
      }
    }

    //setting update ng-repeat
    vm.settingCheckUpdate = function(setting_update){
      
      vm.setting_update = $filter('filter')(setting_update, {update_allowed: 'N'}, true);

      if(vm.setting_update.length > 0)
        vm.setting_update = 'N';
      else
        vm.setting_update = 'Y';
      
    }
    
    //setting update header checkbox
    vm.doSettingUpdate = function(setting_update)
    {      
      if(setting_update == 'Y')
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].update_allowed = 'Y'; 
          vm.rsSettingList[i].all = 'Y';           
        }   
      }
      else
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].update_allowed = 'N';      
          vm.rsSettingList[i].all = 'N';      
        }  
      }
    }

    //setting delete ng-repeat
    vm.settingCheckDelete = function(setting_delete){
      
      vm.setting_delete = $filter('filter')(setting_delete, {delete_allowed: 'N'}, true);

      if(vm.setting_delete.length > 0)
        vm.setting_delete = 'N';
      else
        vm.setting_delete = 'Y';
      
    }
    
    //setting delete header checkbox
    vm.doSettingDelete = function(setting_delete)
    {      
      if(setting_delete == 'Y')
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].delete_allowed = 'Y';  
          vm.rsSettingList[i].all = 'Y';          
        }   
      }
      else
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].delete_allowed = 'N';    
          vm.rsSettingList[i].all = 'N';        
        }  
      }
    }

 

    //setting archive ng-repeat
    vm.settingCheckArchive = function(setting_archive){
      
      vm.setting_archive = $filter('filter')(setting_archive, {archive_allowed: 'N'}, true);

      if(vm.setting_archive.length > 0)
        vm.setting_archive = 'N';
      else
        vm.setting_archive = 'Y';
      
    }
    
    //setting archive header checkbox
    vm.doSettingArchive = function(setting_archive)
    {      
      if(setting_archive == 'Y')
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].archive_allowed = 'Y';    
          vm.rsSettingList[i].all = 'Y';        
        }   
      }
      else
      {
        for(var i=0;i<vm.rsSettingList.length;i++) {
          vm.rsSettingList[i].archive_allowed = 'N';     
          vm.rsSettingList[i].all = 'N';       
        }  
      }
    }


    //Registration Form Submit
    vm.doSave = function(){
        if(vm.formValidation())
        {
          if(vm.doCheckPermissionValidation() == false) return false;

          blockUI.start();

          var post_data = vm.postData;// vm.formPostData();  //
          post_data.transaction_list =  vm.rsTransactionList;
          post_data.report_list =  vm.rsReportList;
          post_data.setting_list =  vm.rsSettingList;

          post_data.other_setting_list =  vm.rsOtherSettingList;
          post_data.top_menu_list =  vm.rsTopMenuList;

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
    //*** Form Submission ==> END ***
}]);
