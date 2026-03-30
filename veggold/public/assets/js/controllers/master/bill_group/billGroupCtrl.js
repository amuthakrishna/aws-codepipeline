'use strict';
app.controller('billGroupCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;
  
  var vm = this;
  vm.route = "bill_group";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'bill_groups.name', type:'str', name:'Name'},
  ];  

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;
      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];

      vm.rsList = helperService.fillEmptyRecords(vm.NumberOfRows, vm.rsList);
  }
    
  vm.initDefaultValues();

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.getData = function() {
    var post_data = helperService.formPostData(vm);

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
        vm.ArchiveName = 'Archive';
    }

    vm.rsList = helperService.fillEmptyRecords(vm.NumberOfRows, vm.rsList);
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

    vm.doSearch = function(){
        if(helperService.searchValidation(vm))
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

      if(vm.selectedRecord.is_archive == 0){
          vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
      }else{
          vm.ArchiveName = 'Un-Archive';//$filter('translate')('form_buttons.UN-ARCHIVE');
      }
    }

    //*** Index Form Actions Method Start Here
    vm.resolveParams = function (id){
        var params = {"url":"master/bill_group/page.html", "controller":"billGroupAddEditCtrl", "formParams":{"id": id, "button" : vm.button}};

        modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.doCreate = function(){
        vm.button = true;
        vm.resolveParams(0);
    }

    vm.doEdit = function(fromAction){
      vm.button = (fromAction === 1) ? true : false;
      if(helperService.checkActionCanDo(vm))
      {
          vm.resolveParams(vm.idSelectedRow);
      }
    }

    vm.doDelete = function()
    {
      if(helperService.checkActionCanDo(vm))
      {
          var params = helperService.deleteParams(vm, vm.route);
          //modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
      }
    }

    vm.doArchive = function(){
      if(helperService.checkActionCanDo(vm))
      {
          var params = helperService.archiveParams(vm, vm.route);
          ///modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
      }
    }

    vm.returnSaveCompleted = function () {
      vm.init();
    }

    vm.returnSaveError = function () {
        
    }
    //*** Index Form Actions Method End Here
}]);

app.controller('billGroupAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.route = "bill_group";

  vm.postData = {};
  vm.button = (formParams.button == undefined) ? true : formParams.button;

  vm.continuous_add_page = formParams.continuous_add;

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = ((vm.postData.id == 0) ? "Add " : "Edit") + " Bill Group";

      if(vm.button == false)
      {
        vm.formTitle = "View Bill Group";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.general_settings  = response.general_settings; //general setting value 

      if( vm.postData.id > 0 )
      {
          vm.postData = response.data;
      }
      else{
        vm.continuous_add = response.general_settings.continuous_add;
      }

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }

  vm.init();

  vm.doCancel = function(){
    if(helperService.isFormDirty(vm.changedFormData, vm.postData))
    {
      helperService.cancelValidation(vm);
    }else{
        vm.returnCancelYes();
    }
  }

  vm.returnCancelYes = function(){
      //$uibModalInstance.dismiss();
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

    vm.doSave = function()
    {
        if(vm.formValidation())
        {
            blockUI.start();

            var post_data = vm.postData;
            crudService.GetData(vm.route+'_store', post_data, vm.storeSuccessCallBack, vm.storeErrorCallBack);
        }
    }

    vm.storeSuccessCallBack = function (response) 
    {
      /*helperService.storeSuccessCallBack(vm);
      
      $uibModalInstance.close(response);

      blockUI.stop();*/
      var actionName = "ADD";
      if(vm.postData.id >0 )
      {
          actionName = "UPDATE";
      }
      modalService.successMessage({'text':$filter('translate')('form.common.'+actionName)});

      if(vm.postData.id == 0 && vm.continuous_add_page == undefined) // 0 =>  Sale created here so we leave it window after add the record. 
      { 
        if(vm.continuous_add == 1)
        {
          vm.isContinuousAdd = true;

          vm.postData.name = "";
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

    vm.storeErrorCallBack = function (response) 
    {
      helperService.errorSuccessCallBack(vm);

      helperService.showErrorMessages(response);
      
      blockUI.stop();
    }
    //*** Form Submission ==> END ***
}]);
