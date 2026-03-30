'use strict';
app.controller('userCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "user";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();
  vm.tableHeight = (vm.NumberOfRows * 40) + 11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'users.short_name', type:'str', name:'Short Name'},
    {id:2, field:'users.name', type:'str', name:'Name'},
    {id:2, field:'users.user_name', type:'str', name:'User Name'},
  ];  

  angular.element(document.querySelector( '.main-content' ) ).on('click', function () {
    var myEl = angular.element( document.querySelector( '#sidebarMenu' ) );
    myEl.css('transform','translateX(-250px)');

    });

    angular.element(document.querySelector( '#openSidebarMenu' ) ).on('click', function () {
    var myEl = angular.element( document.querySelector( '#sidebarMenu' ) );
    myEl.css('transform','translateX(0px)');

    });

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;
      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[1];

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
        var params = {"url":"master/user/page.html", "controller":"userAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "button" : vm.button}};

        modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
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
            if (vm.selectedRecord.super_admin == 0)
            {
	            var params = "";

	            params = {"url":"common/delete.html", 
	                      "controller":"recordDeleteCtrl", 
	                      "formParams":{"id":vm.idSelectedRow, 
	                                    "route":vm.route,
	                                    "formHeading":$filter('translate')('form.module.common.USER'),
	                                   }
	                     };

	            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
            }else{
                modalService.infoMessage({"text": "You can't delete this record. This record is generated by system."});                
            }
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
                                    "formHeading":$filter('translate')('form.module.common.USER'),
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

app.controller('userAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.route = "user";

  vm.postData = {};
  vm.button = (formParams.button == undefined) ? true : formParams.button;

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add User" : "Edit User";

      if(vm.button == false)
      {
        vm.formTitle = "View User";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.user_permissions   = response.user_permissions;

      if( vm.postData.id > 0 )
      {
          /*** Record vice populate ***/
          vm.postData.short_name           = response.data.short_name;
          vm.postData.name                 = response.data.name;

          vm.postData.user_name           = response.data.user_name;
          vm.postData.password                 = response.data.password;

          if(vm.postData.id != 1)
          {
            vm.postData.user_permission     = $filter('filter')(vm.user_permissions, {id: parseInt(response.data.user_permission_id)}, true)[0];
          } else {
            vm.postData.user_permission     = undefined;
          }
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
        if(!vm.postData.short_name) vm.postData.errors.short_name = 1;
        if(!vm.postData.name) vm.postData.errors.name = 1;
        if(!vm.postData.user_name) vm.postData.errors.user_name = 1;
        if(!vm.postData.password) vm.postData.errors.password = 1;

        if(vm.postData.id != 1)
        {
          if(vm.postData.user_permission == undefined) vm.postData.errors.user_permission = 1;          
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
            blockUI.start();

            var post_data = vm.postData;// vm.formPostData();  //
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
