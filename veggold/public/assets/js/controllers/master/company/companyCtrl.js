'use strict';
app.controller('companyAddEditCtrl', ['$rootScope', '$scope', '$state', "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "blockUI", 
function($rootScope, $scope, $state, crudService, modalService, toaster, $window, $timeout, $filter, blockUI)
{
  var vm = this;
  vm.route = "company";

  vm.postData = {};
  vm.initValues = function(){
      //This fields are hidden to store values.
      vm.postData.id          = 1;//formParams.id;

      vm.formTitle = "Company";//(vm.postData.id == 0) ? "Add Company" : "Edit Company";
  }

  vm.init = function() {
      //blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      if( vm.postData.id > 0 )
      {
        if(response.data == null ) vm.postData = {} ; else vm.postData = response.data;

        /*** Record vice populate ***/
        //vm.postData.short_name           = response.data.short_name;
        //vm.postData.name                 = response.data.name;
      }
      //Check Form is Dirty or Not { Is any changes are done is form}
      //vm.changedFormData = angular.copy(vm.postData);

      //blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      //blockUI.stop();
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
        if(!vm.postData.name) vm.postData.errors.name = 1;
        if(!vm.postData.short_name) vm.postData.errors.short_name = 1;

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
            post_data.id = 1;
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
        
        //$uibModalInstance.close(response);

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
