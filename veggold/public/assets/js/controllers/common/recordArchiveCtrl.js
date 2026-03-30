/**
 * Controller For common record archive page.
 *
 * delete related related all action will be done here.
 * 
 */
app.controller('recordArchiveCtrl', ["$scope", "$state", "crudService", "modalService", "toaster", "blockUI", "formParams", "$uibModalInstance", "$filter", function ($scope, $state, crudService, modalService, toaster, blockUI, formParams, $uibModalInstance, $filter) {
    //*** Form Variables & Objects --> START ***
    var vm = this;

    //This variable used for URL request from crud service.
    vm.route = formParams.route;

    vm.postData = {};

    //*** Form Variables & Objects --> END ***

    //*** Form Initializes ==> START ***
    vm.initValues = function(){
        //This fields are hidden to store values.
        vm.postData.id          = formParams.id;
        vm.postData.is_archive  = formParams.is_archive;

        vm.formHeading = $filter('translate')(formParams.formHeading);
    }
    vm.initValues();
    //*** Form Initializes ==> END ***

    //*** Form Submission ==> START ***
    //Registration Form Submit
    vm.doYes = function(){
        blockUI.start();

        var post_data = {"id":vm.postData.id, "is_archive":vm.postData.is_archive};
        
        crudService.GetData(vm.route+'_archive', post_data, vm.successCallBack, vm.errorCallBack);
    }

    vm.successCallBack = function () {
        var params = {'text':$filter('translate')('form.common.ARCHIVE')};
        if(vm.postData.is_archive == 1){
            params = {'text':$filter('translate')('form.common.ENABLE_ARCHIVE')};
        }
        modalService.successMessage(params);
        
        $uibModalInstance.close();

        blockUI.stop();
    }

    vm.errorCallBack = function (response) {
        var params = {'text':$filter('translate')('form.common.NOT_ARCHIVE')};
        if(vm.postData.is_archive == 1){
            params = {'text':$filter('translate')('form.common.NOT_ENABLE_ARCHIVE')};
        }
        modalService.successMessage(params);
        
        blockUI.stop();
    }

    vm.doNo = function(){
        $uibModalInstance.dismiss();
    }
    //*** Form Submission ==> END ***
}]);