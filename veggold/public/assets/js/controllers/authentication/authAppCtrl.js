'use strict';
app.controller('authAppCtrl', ["$rootScope", "$cookies", "$scope", "$state", "$localStorage", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "$auth", "dataService", "$location", function ($rootScope, $cookies, $scope, $state, $localStorage, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, $auth, dataService, $location) {
    var vm = this;
    vm.route = "user";

    $auth.logout();

    vm.initValues = function()
    {
        // Retrieving a cookie
        vm.corporate_name = angular.isDefined($cookies.get('corporate_name')) ? $cookies.get('corporate_name') : '';        
        vm.user_name = angular.isDefined($cookies.get('user_name')) ? $cookies.get('user_name') : '';
    }
    vm.initValues();

    vm.formValidation = function(){
        //clear the errors object
        vm.errors = {};
        //if(!vm.practice_name) vm.errors.practice_name = "true";
        if(!vm.corporate_name) vm.errors.corporate_name = "true";
        if(!vm.user_name) vm.errors.user_name = "true";
        if(!vm.password) vm.errors.password = "true";

        var isErrorFound = Object.keys(vm.errors).length;
        if (isErrorFound >0){
            var params = {"text":"Please fill the required field(s)"};
            //var params = {"text":$filter('translate')('modules.common.error_message.FILL_REQUIRED_FIELDS')};

            //This is toaster error message from modal service.
            modalService.errorMessage(params);

            return false
        }
        var host = $location.host();
        if(host == 'rrvg.adwayit.com'){
            if((vm.corporate_name).toLowerCase() != "rr"){
                var params = {"text":"Invalid corporate name."};
                modalService.errorMessage(params);
                return false;
            }
        }
        else if(host == 'vg.adwayit.com'){
            if((vm.corporate_name).toLowerCase() == "rr"){
                var params = {"text":"Invalid corporate name."};
                modalService.errorMessage(params);
                return false;
            }
        }
        return true;
    }

    vm.doSignIn = function() {
        /*vm.corporate_name = 'admin';
        vm.user_name = 'admin';
        vm.password = 'a';*/

        if(vm.formValidation())
        {
            var post_data = {  
                //'practice_name':vm.practice_name,
                'corporate_name':vm.corporate_name,
                'user_name':vm.user_name,
                'password':vm.password,
            }

            //crudService.GetData(vm.route+'_signin', post_data, loginSuccessCallBack, loginErrorCallBack);
            crudService.GetSignIn(vm.route+'_signin', post_data, loginSuccessCallBack, loginErrorCallBack);
        }
    }

    function loginSuccessCallBack(response, status)
    {
        var params = {"text":"You are logged in successfully."};
        modalService.infoMessage(params);
        
        $localStorage.super_admin = response.data.super_admin;
        $localStorage.menu_pages = response.data.module_permission;
        $localStorage.menu_pages_list = response.data.module_permission_list;
        $localStorage.user_data = response.data.user;
        $localStorage.logo_name = response.data.logo_name;

        /*$localStorage.print_option = response.data.general_setting.print_option;
        $localStorage.continuous_add = response.data.general_setting.continuous_add;
        $localStorage.customer_bill_include_bag_weight = response.data.general_setting.customer_bill_include_bag_weight;

        $localStorage.hide_discount = response.data.general_setting.hide_discount;
        $localStorage.payment_type = response.data.general_setting.payment_type;
        $localStorage.skip_commission = response.data.general_setting.skip_commission;

        $localStorage.skip_cess = response.data.general_setting.skip_cess;
        $localStorage.skip_cooly = response.data.general_setting.skip_cooly;
        $localStorage.skip_payment_type = response.data.general_setting.skip_payment_type;
        $localStorage.skip_description = response.data.general_setting.skip_description;
        $localStorage.skip_place = response.data.general_setting.skip_place;*/

        $rootScope.menu_pages = $localStorage.menu_pages;//response.data.module_permission;
        $rootScope.menu_pages_list = $localStorage.menu_pages_list;//response.data.module_permission;
        $rootScope.super_admin = $localStorage.super_admin;
        $rootScope.user_data = $localStorage.user_data;
        $rootScope.logo_name = $localStorage.logo_name;
        /*$rootScope.print_option = $localStorage.print_option;
        $rootScope.continuous_add = $localStorage.continuous_add;
        $rootScope.customer_bill_include_bag_weight = $localStorage.customer_bill_include_bag_weight;

        $rootScope.hide_discount = $localStorage.hide_discount;
        $rootScope.payment_type = $localStorage.payment_type;
        $rootScope.skip_commission = $localStorage.skip_commission;

        $rootScope.skip_cess = $localStorage.skip_cess;
        $rootScope.skip_cooly = $localStorage.skip_cooly;
        $rootScope.skip_payment_type = $localStorage.skip_payment_type;
        $rootScope.skip_description = $localStorage.skip_description;
        $rootScope.skip_place = $localStorage.skip_place;*/

        if(response.data.account_manager.length ==0){
            $localStorage.account_active = 1;
            $localStorage.print_option = response.data.general_setting.print_option;
            $localStorage.continuous_add = response.data.general_setting.continuous_add;
            $localStorage.customer_bill_include_bag_weight = response.data.general_setting.customer_bill_include_bag_weight;

            $localStorage.hide_discount = response.data.general_setting.hide_discount;
            $localStorage.payment_type = response.data.general_setting.payment_type;
            $localStorage.skip_commission = response.data.general_setting.skip_commission;

            $localStorage.skip_cess = response.data.general_setting.skip_cess;
            $localStorage.skip_cooly = response.data.general_setting.skip_cooly;
            $localStorage.skip_payment_type = response.data.general_setting.skip_payment_type;
            $localStorage.skip_description = response.data.general_setting.skip_description;
            $localStorage.skip_place = response.data.general_setting.skip_place;
            $localStorage.calculate_qty_from_consignment_bill = response.data.general_setting.calculate_qty_from_consignment_bill;
            $localStorage.calculate_qty_from_direct_bill = response.data.general_setting.calculate_qty_from_direct_bill;
            $localStorage.disable_weight_validation_in_sales_bill = response.data.general_setting.disable_weight_validation_in_sales_bill;
            $localStorage.enable_vilasam_for_direct_bills = response.data.general_setting.enable_vilasam_for_direct_bills;
            $localStorage.commission_account_id = response.data.general_setting.commission_account_id;
            $localStorage.direct_purchase_commission = response.data.general_setting.direct_purchase_commission;
            $localStorage.consignment_purchase_commission = response.data.general_setting.consignment_purchase_commission;
            $localStorage.allow_edit_vilasam_in_sales_bill = response.data.general_setting.allow_edit_vilasam_in_sales_bill;
            $localStorage.combine_vilasam_direct_sale = response.data.general_setting.combine_vilasam_direct_sale;


            $rootScope.print_option = $localStorage.print_option;
            $rootScope.continuous_add = $localStorage.continuous_add;
            $rootScope.customer_bill_include_bag_weight = $localStorage.customer_bill_include_bag_weight;

            $rootScope.hide_discount = $localStorage.hide_discount;
            $rootScope.payment_type = $localStorage.payment_type;
            $rootScope.skip_commission = $localStorage.skip_commission;

            $rootScope.skip_cess = $localStorage.skip_cess;
            $rootScope.skip_cooly = $localStorage.skip_cooly;
            $rootScope.skip_payment_type = $localStorage.skip_payment_type;
            $rootScope.skip_description = $localStorage.skip_description;
            $rootScope.skip_place = $localStorage.skip_place;
            $rootScope.calculate_qty_from_consignment_bill = $localStorage.calculate_qty_from_consignment_bill;
            $rootScope.calculate_qty_from_direct_bill = $localStorage.calculate_qty_from_direct_bill;
            $rootScope.disable_weight_validation_in_sales_bill = $localStorage.disable_weight_validation_in_sales_bill;
            $rootScope.enable_vilasam_for_direct_bills = $localStorage.enable_vilasam_for_direct_bills;
            $rootScope.commission_account_id = $localStorage.commission_account_id;
            $rootScope.direct_purchase_commission = $localStorage.direct_purchase_commission;
            $rootScope.consignment_purchase_commission = $localStorage.consignment_purchase_commission;
            $rootScope.allow_edit_vilasam_in_sales_bill = $localStorage.allow_edit_vilasam_in_sales_bill;
            $rootScope.combine_vilasam_direct_sale = $localStorage.combine_vilasam_direct_sale;
            
        }

        $localStorage.financial_year = 0;
        $rootScope.financial_year = 0;
        if(response.data.account_manager.length > 1){
            $localStorage.financial_year = 1;
            $rootScope.financial_year = 1;
            var formParams ={account_manager:response.data.account_manager};
            dataService.setFormParams(formParams); 
            $state.go("financial.year",{account_manager:response.data.account_manager});
        }
        else{
            //console.log($rootScope.menu_pages.other_setting.user_permission_id);
            var page_name = helperService.initialPageLoad();
            console.log(page_name);
            $state.go(page_name);                
            //$state.go('transaction.tag');   
        }

        // Setting a cookie
        var now = new Date(); // this will set the expiration to 12 months
        var exp = new Date(now.getFullYear()+1, now.getMonth(), now.getDate());

        $cookies.put('corporate_name', vm.corporate_name, { expires: exp});
        $cookies.put('user_name', vm.user_name, { expires: exp});
    }

    function loginErrorCallBack(response, status)
    {
        var params = {"text":response.message};
        modalService.errorMessage(params);
    }

    vm.doLogOut = function() {
        var post_data = {id:0};
        crudService.GetData(vm.route+'_logout', post_data, logoutSuccessCallBack, logoutErrorCallBack);
    }

    function logoutSuccessCallBack(response, status)
    {
        var params = {"text":"You are logged out successfully."};
        modalService.infoMessage(params);
        
        $auth.logout();        
        $state.go('login.signin');                
    }

    function logoutErrorCallBack(response, status)
    {
        var params = {"text":"something went wrong."};
        modalService.errorMessage(params);

        $auth.logout();
        $state.go('login.signin');
    }

}]);

app.controller('systemAppCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "$cookies", "$localStorage", "crudService", "helperService", "windowService", "modalService", "$auth", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, $cookies, $localStorage, crudService, helperService, windowService, modalService, $auth, blockUI) {
    var vm = this;
    vm.route = "user";

    vm.doMenuPageLoad = function(menu_active)
    {
        var page_name = helperService.initialMenuPageLoad(menu_active);
        $state.go(page_name);
    }
    vm.doActiveMenu = function(id)
    {
        
    }

    vm.doLogOut = function() {
        var post_data = {id:0};
        crudService.GetData(vm.route+'_logout', post_data, logoutSuccessCallBack, logoutErrorCallBack);
    }

    function logoutSuccessCallBack(response, status)
    {
        var params = {"text":"You are logged out successfully."};
        modalService.infoMessage(params);
        
        $auth.logout();
        $state.go('login.signin');                
    }

    function logoutErrorCallBack(response, status)
    {
        var params = {"text":"something went wrong."};
        modalService.errorMessage(params);

        $auth.logout();
        $state.go('login.signin');
    }

}]);

// app.controller('signInCtrl1', ["$rootScope", "$scope", "$filter", "$state", "$translate", "helperService", "registrationService", "ModalService", "toaster", "$window", "blockUI", "$timeout", "$cookies", function ($rootScope, $scope, $filter, $state, $translate, helperService, registrationService, ModalService, toaster, $window, blockUI, $timeout, $cookies) {
//   	//*** Form Variables & Objects --> START ***
//     alert("a");
//   	var vm = this;
	
// 	vm.language = {
// 		// Handles language dropdown
// 		listIsOpen : false,
// 		// list of available languages
// 		available : {
// 			'en' : 'English',
// 			'fr' : 'French',
// 			'ar' : 'Arabic',
// 			'es' : 'Spanish',
// 		},
// 		// display always the current ui language
// 		init : function() {
// 			var proposedLanguage = $translate.proposedLanguage() || $translate.use();
// 			var preferredLanguage = $translate.preferredLanguage();
// 			// we know we have set a preferred one in app.config
// 			vm.language_selected = vm.language.available[(proposedLanguage || preferredLanguage)];
// 		},
// 		set : function(localeId) {
// 			$translate.use(localeId);
// 			vm.language_selected = vm.language.available[localeId];
// 			vm.language.listIsOpen = !vm.language.listIsOpen;
// 		}
// 	};

// 	vm.rsLanguageList = [{'name': 'en', "link_to":'English', 'url': 'assets/images/united-states.png'}, {'name': 'fr', "link_to":'French', 'url': 'assets/images/france.png'}, {'name': 'ar', "link_to":'Arabic', 'url': 'assets/images/saudi_arabia.png'}, {'name': 'es', "link_to":'Spanish', 'url': 'assets/images/flag_spain.png'}];
//   	//*** Form Variables & Objects --> END ***

//   	//*** Form Initializes ==> START ***
//   	vm.initValues = function()
// 	{
// 		var proposedLanguage = $translate.proposedLanguage() || $translate.use();
// 		var preferredLanguage = $translate.preferredLanguage();
// 		// we know we have set a preferred one in app.config
// 		var lang = vm.language.available[(proposedLanguage || preferredLanguage)];
// 		var jsonValue = $filter('filter')(vm.rsLanguageList, {link_to: lang}, true)[0];
// 		vm.language_selected = jsonValue;//vm.rsLanguageList[0];

// 		// Retrieving a cookie
//         vm.practice_name = angular.isDefined($cookies.get('practice_name')) ? $cookies.get('practice_name') : '';        
//         vm.user_name = angular.isDefined($cookies.get('user_name')) ? $cookies.get('user_name') : '';
//   	}
//   	vm.initValues();
// 	//*** Form Initializes ==> END ***

// 	//*** Form Submission ==> START ***

// 	//This method uses for form validation
// 	vm.formValidation = function(){
// 		//clear the errors object
// 		vm.errors = {};
// 		if(!vm.practice_name) vm.errors.practice_name = "true";
// 		if(!vm.user_name) vm.errors.user_name = "true";
// 		if(!vm.password) vm.errors.password = "true";

// 		var isErrorFound = Object.keys(vm.errors).length;
// 		if (isErrorFound >0){
// //			var params = {"text":"Please fill the required field(s)"};
//             var params = {"text":$filter('translate')('modules.common.error_message.FILL_REQUIRED_FIELDS')};

// 			//This is toaster error message from modal service.
// 			ModalService.errorMessage(params);

// 			return false
// 		}

// 		return true;
// 	}

// 	vm.formPostData = function(){
//         var post_data = {  //prepare payload for request
//             'practice_name':vm.practice_name,
//             'user_name':vm.user_name,
//             'password':vm.password,
//         }
// 		return post_data;
// 	}

//     //Registration Form Submit
// 	vm.signin = function(){
// 		if(vm.formValidation())
// 		{
// 			vm.dataLoading = true;
// 			blockUI.start();

// 	        var post_data = vm.formPostData();  //prepare payload for request
//         	registrationService.imeddoc_signin(post_data, vm.saveCompleted, vm.saveError);
// 		}
// 	}
	
	
// 	vm.returnTerminateCompleted = function(response)
// 	{
// 		var params = {"text":"You are logged in successfully."};
// 		//This is toaster error message from modal service.
// 		//var patient_V1 ='patient';
// 		ModalService.infoMessage(params);
		
// 		$rootScope.project_modules = JSON.parse(response.data.project_modules);	
// 		$rootScope.user_roles = response.data.user_roles;

//         $rootScope.super_admin = response.data.super_admin;
//         $rootScope.user_actions = response.data.user_actions;
		
//         $rootScope.cal_min_time = response.data.cal_min_time;
//         $rootScope.cal_max_time = response.data.cal_max_time;

//         $rootScope.reply_fax_mail = response.data.reply_fax_mail;

// 		$timeout(function () {
//             blockUI.stop();
//             //$state.go('master.doctor_details.doctor');
//             //$state.go('patient.index',{version:patient_V1});
//             $translate.use(response.data.language);
//             //$state.go('patient.index');
//             //helperService.getRouteForPatient();angular.isDefined()
//             if ($rootScope.user_roles!=""){
//             	if(JSON.parse(($filter('filter')($rootScope.user_roles, {module: 'PATIENT'}, true)[0]).module_action_value)!="")
//             		$state.go($rootScope.project_modules.modules.patient);
//             	else if (JSON.parse(($filter('filter')($rootScope.user_roles, {module: 'CALENDAR'}, true)[0]).module_action_value)!="")
//             		$state.go('calendar.month_view_index');
//             	else if(JSON.parse($filter('filter')($rootScope.user_roles, {module: 'INVOICE'}, true)[0].module_action_value)!='')
//                 	$state.go('accounts.invoice');
//             	else if(JSON.parse($filter('filter')($rootScope.user_roles, {module: 'RECEIPT'}, true)[0].module_action_value)!='')
//                 	$state.go('accounts.receipt');
//                 else
//                     $state.go('patient.index2');                
//             }
//             else{
//             	$state.go($rootScope.project_modules.modules.patient);
//             }
//             //var dd = helperService.getGeneralSettings();
//             //console.log(dd);

//             // Setting a cookie

//             var now = new Date(),
//             // this will set the expiration to 12 months
//             exp = new Date(now.getFullYear()+1, now.getMonth(), now.getDate());

//   			$cookies.put('practice_name', vm.practice_name, { expires: exp});
//   			$cookies.put('user_name', vm.user_name, { expires: exp});

//             $cookies.put('day_view_date', '');            
//         }, 0);
//         vm.dataLoading = false;
// 	}
	
//     vm.returnTerminateError = function()
// 	{
		
// 	}
    
// 	vm.saveCompleted = function (response) {
		
// 		var user_already_logged = response.user_already_logged;
// 		if(user_already_logged == 1)
// 		{
			
//             var params = "";

//             params = {"url":"common/user_login_termination.html", 
//                       "controller":"userActivityTerminateCtrl", 
//                       "formParams":{"data":response,
//                                     "formHeading":$filter('translate')('form_titles.SIGNOUT_TERMINATION'),
//                                    }
//                      };

//             ModalService.windowNormal("", params, vm.returnTerminateCompleted, vm.returnTerminateError);
			
// 		}
// 		else
// 		{
		
//     		var params = {"text":"You are logged in successfully."};
//     		//This is toaster error message from modal service.
//     		//var patient_V1 ='patient';
//     		ModalService.infoMessage(params);
    		
//     		$rootScope.project_modules = JSON.parse(response.data.project_modules);	
//     		$rootScope.user_roles = response.data.user_roles;

//             $rootScope.super_admin = response.data.super_admin;
//             $rootScope.user_actions = response.data.user_actions;
    		
//             $rootScope.cal_min_time = response.data.cal_min_time;
//             $rootScope.cal_max_time = response.data.cal_max_time;
            
//             $rootScope.reply_fax_mail = response.data.reply_fax_mail;

//     		$timeout(function () {
//                 blockUI.stop();
//                 //$state.go('master.doctor_details.doctor');
//                 //$state.go('patient.index',{version:patient_V1});
//                 $translate.use(response.data.language);
//                 //$state.go('patient.index');
//                 //helperService.getRouteForPatient();angular.isDefined()
//                 if ($rootScope.user_roles!=""){
//                 	if(JSON.parse(($filter('filter')($rootScope.user_roles, {module: 'PATIENT'}, true)[0]).module_action_value)!="")
//                 		$state.go($rootScope.project_modules.modules.patient);
//                 	else if (JSON.parse(($filter('filter')($rootScope.user_roles, {module: 'CALENDAR'}, true)[0]).module_action_value)!="")
//                 		$state.go('calendar.month_view_index');
//                 	else if(JSON.parse($filter('filter')($rootScope.user_roles, {module: 'INVOICE'}, true)[0].module_action_value)!='')
//                     	$state.go('accounts.invoice');
//                 	else if(JSON.parse($filter('filter')($rootScope.user_roles, {module: 'RECEIPT'}, true)[0].module_action_value)!='')
//                     	$state.go('accounts.receipt');
//                     else
//                         $state.go('patient.index2');                
//                 }
//                 else{
//                 	$state.go($rootScope.project_modules.modules.patient);
//                 }
//                 //var dd = helperService.getGeneralSettings();
//                 //console.log(dd);

//                 // Setting a cookie
//                 var now = new Date(),
//                 // this will set the expiration to 12 months
//                 exp = new Date(now.getFullYear()+1, now.getMonth(), now.getDate());

//                 $cookies.put('practice_name', vm.practice_name, { expires: exp });
//                 $cookies.put('user_name', vm.user_name, { expires: exp });

//                 $cookies.put('day_view_date', '');            
//             }, 0);
//             vm.dataLoading = false;
// 		}
// 	}

// 	vm.saveError = function (response) {
// 		// var params = {"text":"Please check your credentials."};
// 		// //This is toaster error message from modal service.
// 		// ModalService.errorMessage(params);

// 		$timeout(function () {
//             blockUI.stop();
//         }, 0);
//         vm.dataLoading = false;
// 	}

// 	vm.doChangeLanguage = function()
// 	{
// 		vm.language.set(vm.language_selected.name)
// 	}
// 	//*** Form Submission ==> END ***
// }]);

// /**
//  * Controller For common record delete page.
//  *
//  * delete related related all action will be done here.
//  * 
//  */
// app.controller('userActivityTerminateCtrl', ["$scope", "$state", "crudService", "ModalService", "toaster", "blockUI", "formParams", "$uibModalInstance", "$filter", function ($scope, $state, crudService, ModalService, toaster, blockUI, formParams, $uibModalInstance, $filter) {
//     //*** Form Variables & Objects --> START ***
//     var vm = this;

//     //This variable used for URL request from crud service.
//     vm.route = formParams.route;
	
	

//     vm.postData = {};
	
// 	vm.name = formParams.formHeading;

//     //*** Form Variables & Objects --> END ***

//     //*** Form Initializes ==> START ***
//     vm.initValues = function(){
//         //This fields are hidden to store values.
//        vm.postData.user = formParams.data.logged_user;
// 	   vm.postData.practice_id = formParams.data.practice_id;
// 	   vm.postData.practice_name = formParams.data.practice_name;
// 	   vm.postData.user_name = formParams.data.name;

//        vm.formHeading = $filter('translate')(formParams.formHeading);
//     }
//     vm.initValues();
//     //*** Form Initializes ==> END ***

//     //*** Form Submission ==> START ***
//     //Registration Form Submit
//     vm.doTerminate = function(){
//         blockUI.start();

//         var post_data = {"user":vm.postData.user, "practice_id":vm.postData.practice_id, "practice_name":vm.postData.practice_name, "user_name":vm.postData.user_name};
        
//         crudService.postCommon("user", "login_termination", post_data, vm.returnCompleted, vm.returnError);
		
//     }

//     vm.returnCompleted = function (response) {
//         var params = {'text':$filter('translate')('static_msg.LOGIN_TERMINATE')};
//         ModalService.successMessage(params);
        
//         $uibModalInstance.close(response);

//         blockUI.stop();
//     }

//     vm.returnError = function (response) {
//         var params = {'text':$filter('translate')('static_msg.NOT_TERMINATE')};
//         ModalService.errorMessage(params);

//         if(angular.isDefined(response.errorMessages)){
//             vm.showErrorMessages(response.errorMessages);
//         } 

//         blockUI.stop();
//     }

//     vm.showErrorMessages = function(mess){
//         angular.forEach(mess, function(value , key) {
//             //console.log(value+"--"+key)
//             ModalService.serverErrorMessage({'text':value});
//         });
//     }

//     vm.doCancel = function(){
//         $uibModalInstance.dismiss();
//     }
//     //*** Form Submission ==> END ***
// }]);