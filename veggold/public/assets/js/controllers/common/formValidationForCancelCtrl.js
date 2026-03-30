/**
 * Controller For Form Input Validation while cancel the Page.
 *
 * Archive related all action will be done here.
 * 
 */
app.controller('formValidationForCancelCtrl', ["$scope", "$uibModalInstance", "$filter", function ($scope, $uibModalInstance, $filter) {
    //*** Form Variables & Objects --> START ***
    var vm = this;
    //*** Form Variables & Objects --> END ***

    //*** Form Initializes ==> START ***
    vm.initValues = function(){
        vm.formHeading = $filter('translate')('form.common.CONFIRMATION');
    }
    vm.initValues();
    //*** Form Initializes ==> END ***

    //*** Form Submission ==> START ***
    //Registration Form Submit
    vm.doYes = function(){
        $uibModalInstance.close();
    }

    vm.doNo = function(){
        $uibModalInstance.dismiss();
    }
    //*** Form Submission ==> END ***
}]);