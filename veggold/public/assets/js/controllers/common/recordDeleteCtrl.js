/**
 * Controller For common record delete page.
 *
 * delete related related all action will be done here.
 * 
 */
app.controller('recordDeleteCtrl', ["$scope", "$state", "crudService", "modalService", "toaster", "blockUI", "formParams", "$uibModalInstance", "$filter", function ($scope, $state, crudService, modalService, toaster, blockUI, formParams, $uibModalInstance, $filter) {
    //*** Form Variables & Objects --> START ***
    var vm = this;

    //This variable used for URL request from crud service.
    vm.route = formParams.route;

    vm.postData = {};
	
	vm.name = formParams.formHeading;

    //*** Form Variables & Objects --> END ***

    //*** Form Initializes ==> START ***
    vm.initValues = function(){
        //This fields are hidden to store values.
        vm.postData.id          = formParams.id;

        vm.formHeading = $filter('translate')(formParams.formHeading);
    }
    vm.initValues();
    //*** Form Initializes ==> END ***

    //*** Form Submission ==> START ***
    //Registration Form Submit
    vm.doDelete = function(){
        blockUI.start();

        var post_data = {"id":vm.postData.id};
        
        crudService.GetData(vm.route+'_delete', post_data, vm.successCallBack, vm.errorCallBack);
    }

    vm.successCallBack = function () {
        var params = {'text':$filter('translate')('form.common.DELETE')};
        modalService.successMessage(params);
        
        $uibModalInstance.close();

        blockUI.stop();
    }

    vm.errorCallBack = function (response) {
        var params = {'text':$filter('translate')('form.common.NOT_DELETE')};
        modalService.errorMessage(params);

        if(angular.isDefined(response.errorMessages)){
            vm.showErrorMessages(response.errorMessages);
        } 

        blockUI.stop();
    }

    vm.showErrorMessages = function(mess){
        angular.forEach(mess, function(value , key) {
            //console.log(value+"--"+key)
            modalService.serverErrorMessage({'text':value});
        });
    }

    vm.doCancel = function(){
        $uibModalInstance.dismiss();
    }
    //*** Form Submission ==> END ***
}]);