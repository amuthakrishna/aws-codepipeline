'use strict';

app.service('helperService',['$rootScope', '$filter', '$localStorage', '$http', '$q', '$state', "$auth", "$uibModalStack", "modalService", function($rootScope, $filter, $localStorage, $http, $q, $state, $auth, $uibModalStack, modalService){
    //*** HELPER SERVICE CODE START ==> HERE ***//
    var self = this;

    $rootScope.menu_pages = $localStorage.menu_pages;
    $rootScope.menu_pages_list = $localStorage.menu_pages_list;
    $rootScope.super_admin = $localStorage.super_admin;
    $rootScope.user_data = $localStorage.user_data;
    $rootScope.logo_name = $localStorage.logo_name;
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
    $rootScope.account_active = $localStorage.account_active;
    $rootScope.financial_year = $localStorage.financial_year;
    $rootScope.financial_yr = $localStorage.financial_yr;
    $rootScope.calculate_qty_from_consignment_bill = $localStorage.calculate_qty_from_consignment_bill;
    $rootScope.calculate_qty_from_direct_bill = $localStorage.calculate_qty_from_direct_bill;
    $rootScope.disable_weight_validation_in_sales_bill = $localStorage.disable_weight_validation_in_sales_bill;
    $rootScope.enable_vilasam_for_direct_bills = $localStorage.enable_vilasam_for_direct_bills;
    $rootScope.commission_account_id = $localStorage.commission_account_id;
    $rootScope.direct_purchase_commission = $localStorage.direct_purchase_commission;
    $rootScope.consignment_purchase_commission = $localStorage.consignment_purchase_commission;
    $rootScope.allow_edit_vilasam_in_sales_bill = $localStorage.allow_edit_vilasam_in_sales_bill;
    $rootScope.combine_vilasam_direct_sale = $localStorage.combine_vilasam_direct_sale;


    this.initialPageLoad = function()
    {
        if($rootScope.super_admin == 1)
        {
            //return "transaction.invoice";
            return "master.item";
        }

        var menu_active = '';
        console.log($rootScope.menu_pages.top_menu.top_menu_transaction);
        if($rootScope.menu_pages.top_menu.top_menu_transaction)
        {
            menu_active = 'transaction';
        }else if($rootScope.menu_pages.top_menu.top_menu_setting)
        {
            menu_active = 'setting';
        }else if($rootScope.menu_pages.top_menu.top_menu_enquiry)
        {
            menu_active = 'enquiry';
        }

        var rs = $rootScope.menu_pages_list;
        var page_name = '';
        for(var i=0;i<rs.length;i++) {
            if(rs[i].main_module_id == menu_active)
            {
                if(rs[i].visible)
                {
                    page_name = rs[i].page_id;//rs[i].module_id;
                    break;
                }
            }
        }   

        console.log(page_name) ;

        return page_name;
    }

    this.isPageAvailable = function(page_id)
    {
        if(this.isAuthenticated() == false ) 
        {
            $uibModalStack.dismissAll();

            $state.go('login.signin',{}, { reload: true });
            return false;
        }

        if($rootScope.super_admin == 1)
        {
            return true;
        }

        var rs = $rootScope.menu_pages_list;
        var page_name = '';
        for(var i=0;i<rs.length;i++) {
            //if(rs[i].main_module_id == main_module_id && rs[i].module_id == module_id)
            if(rs[i].page_id == page_id)
            {   
                var flag_no_top_menu = false;
                if(rs[i].main_module_id == 'transaction')
                {
                    if(!$rootScope.menu_pages.top_menu.top_menu_transaction) flag_no_top_menu = true;
                }else  if(rs[i].main_module_id == 'enquiry')
                {
                    if(!$rootScope.menu_pages.top_menu.top_menu_enquiry) flag_no_top_menu = true;
                }else if(rs[i].main_module_id == 'setting')
                {
                    if(!$rootScope.menu_pages.top_menu.top_menu_setting) flag_no_top_menu = true;
                }   

                if(!rs[i].visible || flag_no_top_menu)
                {
                    $uibModalStack.dismissAll();
                    alert("Illegal Access");
                    $state.go('login.signin',{}, { reload: true });
                    break;
                } else {
                    return true;
                }
            }
        }

        return false;    
    }

    this.initialMenuPageLoad = function(menu_active)
    {
        if($rootScope.super_admin == 1)
        {
            if(menu_active == 'transaction')
            {
                return "transaction.farmer_bill";
            }else if(menu_active == 'chit')
            {
                return "chit.chit_collection";
            }else if(menu_active == 'pos')
            {
                return "pos.dc";
            }else if(menu_active == 'enquiry')
            {
                return "enquiry.transaction_details.farmer_bill";
            }else if(menu_active == 'setting')
            {
                return "master.item";
            } 
        }

        var rs = $rootScope.menu_pages_list;
        var page_name = '';
        for(var i=0;i<rs.length;i++) {
            if(rs[i].main_module_id == menu_active)
            {
                if(rs[i].visible)
                {
                    page_name = rs[i].page_id;//rs[i].module_id;
                    break;
                }
            }
        }    

        return page_name;
    }

    this.isAuthenticated = function() {
        return $auth.isAuthenticated();
    };

    this.GetIsAuthenticatedStatus = function()
    {
        if(this.isAuthenticated() == false )
        {
            //alert('Your token is expired. please login again or contact administrator.');//this one commnted by sathish 27/02/2023 for vijay sir asking
            $state.go('login.signin',{}, { reload: true });
            return false;
        }
        return true;
    }

    //This function will give the default record in first otherwise if record exist then select first [0] record to show in dropdown list.
    this.getDefaultRecord = function(records)
    {   
        var record = [];
        if(records != undefined)
        {
            record = $filter('filter')(records, {is_default: 1}, true)[0];

            if(record == undefined || record.length == 0){
                if(records.length > 0)
                {
                    record = records[0];            
                }
            }
        }
        return record;
    }

    function pad(num, size) {
        var s = num+"";
        while (s.length < size) s = "0" + s;
        return s;
    }

    this.getTagNo = function(tagno)
    {
        return pad(tagno, 7);
    }

    this.setPriorityNormal = function(records)
    {   
        var record = [];
        if(records != undefined)
        {
            record = $filter('filter')(records, {id: 1}, true)[0];

            if(record == undefined || record.length == 0){
                if(records.length > 0)
                {
                    record = records[0];            
                }
            }
        }
        return record;
    }

    this.getDefaultRecordByFieldName = function(records, fieldName)
    {
        var rec = []; 
        angular.forEach(records, function(value , key) {
            var record = records[key];
            if(record[fieldName] == 1)
            {
                rec = record;
            }
        });    


           if(rec == undefined || rec.length == 0){
                 if(records.length > 0)
                 {
                     rec = records[0];            
                 }
             }
        
        return rec;
        
        //Vinoth commented the below code on 08-12-2016. for not fetching the correct value search by field name.        
        // var record = [];
        // if(records != undefined)
        // {
        //     record = $filter('filter')(records, {fieldName: 1}, true)[0];

        //     if(record == undefined || record.length == 0){
        //         if(records.length > 0)
        //         {
        //             record = records[0];            
        //         }
        //     }
        // }
        // return record;
    }

    this.getDefaultRecordByFieldNameAndValue = function(records, fieldName, fieldValue)
    {
        var rec = []; 
        angular.forEach(records, function(value , key) {
            var record = records[key];
            if(record[fieldName] == fieldValue)
            {
                rec = record;
            }
        });    


       if(rec == undefined || rec.length == 0){
             if(records.length > 0)
             {
                 rec = records[0];            
             }
         }
        
        return rec;
    }

    this.getSharedDoctor = function(records, strValue){
        var jsonObj=  [];
        if(records != undefined)
        {
            var strSharedDoctor=  strValue.split(",");
            for (var i = 0; i < strSharedDoctor.length; i++) {
                if(strSharedDoctor[i] != "" && strSharedDoctor[i] != undefined)
                {
                    var assignRowValues = $filter('filter')(records, {id: parseInt(strSharedDoctor[i])}, true)[0];
                    jsonObj.push(assignRowValues);
                }
            }
        }
        return jsonObj;
    }

    this.getSharedDoctorOnlyName = function(records, strValue){
        var names=  "";
        if(records != undefined)
        {
            var strSharedDoctor=  strValue.split(",");
            for (var i = 0; i < strSharedDoctor.length; i++) {
                if(strSharedDoctor[i] != "" && strSharedDoctor[i] != undefined)
                {
                    var assignRowValues = $filter('filter')(records, {id: parseInt(strSharedDoctor[i])}, true)[0];
                    names = names+assignRowValues.name+", ";
                }
            }
        }
        return names;
    }

    this.getJsonValueForMultipleSelectDropdown = function(records, strValue, field_name){
        var jsonObj=  [];        
        if(records != undefined)
        {                
            var strSharedDoctor=  strValue.split(",");            
            for (var i = 0; i < strSharedDoctor.length; i++) {
                if(strSharedDoctor[i] != "" && strSharedDoctor[i] != undefined)                {
                                        
                    var assignRowValues = $filter('filter')(records, {field_name: parseInt(strSharedDoctor[i])}, true)[0];                    
                    jsonObj.push(assignRowValues);
                }
            }
        }        
        return jsonObj;
    }

    this.getJsonValueForMultipleSelectDropdownById = function(records, strValue){
        var jsonObj=  [];
        var str="";
        if(records != undefined)
        {
            angular.forEach(strValue, function(value, key){                     
                str= str + value.id + ",";
            });            
            var strSharedDoctor=  str.split(",");
            for (var i = 0; i < strSharedDoctor.length; i++) {
                if(strSharedDoctor[i] != "" && strSharedDoctor[i] != undefined)                {
                                        
                    var assignRowValues = $filter('filter')(records, {id: parseInt(strSharedDoctor[i])}, true)[0];                    
                    jsonObj.push(assignRowValues);
                }
            }
        }        
        return jsonObj;
    }

    this.pushCommon = function(response, recordset){
        var newRow = [{id:response.rs.id, name:response.rs.name, is_default:response.rs.is_default}];
        //Mail favourites add extra field email address
        if(angular.isDefined(response.rs.address))
        {
            newRow[0].address = response.rs.address;
        }
        recordset.push.apply(recordset, newRow);

        return response.rs.id;
    }

    this.utcFormatCalendarDay = function (modelValue)
    {
        //console.log(modelValue);

        //var json = JSON.stringify(modelValue);
        //var dateValue = JSON.parse(json);  
        var dateValue = moment(modelValue);
        var viewValue = new Date(dateValue);
        return viewValue;
        // console.log(viewValue);
        // console.log(moment(viewValue).format())        ;
        // console.log(moment(viewValue))        ;
        // // undo the timezone adjustment we did during the formatting
        // viewValue.setMinutes(viewValue.getMinutes() - viewValue.getTimezoneOffset());

        // // we just want a local date in ISO format
        // //return viewValue.toISOString().substring(0, 10);
        // console.log(viewValue.toISOString());//.substring(0, 10);
        // console.log(viewValue);
        // return viewValue.toISOString();        
    }

    this.calendarEvents = function(response, events){
        
        angular.forEach(response, function(value , key) {
            var date_select = self.utcFormatCalendarDay(value.calendar_date);
            //Below is Old
            //var newRow = [{title:value.name, total:value.total, overall_total:value.overall_total, type:value.scheduleFor, startsAt:new Date(value.calendar_date)}];
            //Below is New. for time zone.

            var name  = value.name;
            if(angular.isDefined(value.procedure_name))
            {
                name  = name + " - " + value.procedure_name + " ";
            }

            //var newRow = [{title:value.name, total:value.total, overall_total:value.overall_total, type:value.scheduleFor, startsAt:date_select}];
            var newRow = [{title:name, total:value.total, overall_total:value.overall_total, type:value.scheduleFor, startsAt:date_select}];
            events.push.apply(events, newRow);
        });

        return events;
    }

    this.calendarDayEvents = function(response, events){
        angular.forEach(response, function(value , key) {
            // var mon =moment(value.start_time).format('HH:mm');
            //alert(value.start_time);
            // alert(mon);

            //var startDateTime = moment(value.calendar_date).format('YYYY-MM-DD')+" "+moment(value.start_time).format('HH:mm');
            //var endDateTime = moment(value.calendar_date).format('YYYY-MM-DD')+" "+moment(value.end_time).format('HH:mm');
            var startDateTime = moment(value.calendar_date).format('MM/DD/YYYY')+" "+moment(value.start_time).format('HH:mm');
            var endDateTime = moment(value.calendar_date).format('MM/DD/YYYY')+" "+moment(value.end_time).format('HH:mm');

            // var startTime = moment(startDateTime).format('YYYY-MM-DD HH:MM');
            // var endTime = moment(endDateTime).format('YYYY-MM-DD HH:MM');

            // // alert(startTime);
            // // alert(endTime);
            var name = "";
            var type = "";
            if(angular.isDefined(value.appointment_description_name))            
            {
                name = value.appointment_description_name+" ["+value.patient_name+" - "+value.patient_id+"]";
                type = "warning";
            }else if(angular.isDefined(value.procedure_name))            
            {
                name = value.procedure_name+" ["+value.patient_name+" - "+value.patient_id+"]";
                type = "info";
            }else if(angular.isDefined(value.appointment_block_name))            
            {
                name = value.appointment_block_name;
                type = "important";
            }

            //type:value.scheduleFor
            var newRow = [{title:name, type:type, total:value.total, overall_total:value.overall_total, startsAt:new Date(startDateTime), endsAt:new Date(endDateTime)}];
            //var newRow = [{title:name, type:type, total:value.total, overall_total:value.overall_total, startsAt:new Date(moment(startDateTime).utc().format("YYYY-MM-DDTHH:mm:ss.SSS[Z]")), endsAt:new Date(moment(endDateTime).utc().format("YYYY-MM-DDTHH:mm:ss.SSS[Z]"))}];
            events.push.apply(events, newRow);
        });
        return events;
    }

    this.utcFormat = function (viewValue)
    {
        var json = JSON.stringify(viewValue);
        var dateValue = JSON.parse(json);  
        var viewValue = new Date(dateValue);
        // undo the timezone adjustment we did during the formatting
        viewValue.setMinutes(viewValue.getMinutes() - viewValue.getTimezoneOffset());

        // we just want a local date in ISO format
        //return viewValue.toISOString().substring(0, 10);
        return viewValue;
    }

    this.calendarTagEvents = function(response, events){
        angular.forEach(response, function(value , key) {

            var start = new Date(value.from_date);
            var end = new Date(value.to_date);
            while(start <= end){
                
				var day_no = start.getDay();
				
				var weekdays = eval(value.weekdays);
				
				
				if(day_no == 0) day_no = 7;
				
				var chkDay = $filter('filter')(weekdays, day_no, true)[0];
				
				if(chkDay)
				{
					var newRow = [{title:value.name, total:'', overall_total:'', type:value.scheduleFor, startsAt:new Date(start)}];
					events.push.apply(events, newRow);
				}
				
				var newDate = start.setDate(start.getDate() + 1);
				start = new Date(newDate);
            }            
        });
        return events;
    }

    this.currencyToNumber = function(currencyValue) {
        var currency = currencyValue+"";
        var number = Number(currency.replace(/[^0-9\.-]+/g,""));
        return number;
    }

    this.formatAddressSingleLine = function(addressDetails) {
        var address = "";
        if(addressDetails.address1)
        {
            address = address + addressDetails.address1 + ",";
        }
        if(addressDetails.address2)
        {
            address = address + addressDetails.address2 + ",";
        }
        if(addressDetails.address3)
        {
            address = address + addressDetails.address3 + ",";
        }
        if(addressDetails.address4)
        {
            address = address + addressDetails.address4 + ",";
        }
        
        address = address.replace(/,,/g, ',');
        address = address.replace(/,$/, '');
        return address;
    }    

    this.validateEmail = function(email) {
        //http://stackoverflow.com/questions/46155/validate-email-address-in-javascript/46181#46181
        var email_address = /^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return email_address.test(email);
    }

   this.validateURL = function(url) {
        //http://stackoverflow.com/questions/4314741/url-regex-validation
        //http://blog.roymj.co.in/url-validation-using-regular-expression-javascript/
        var url_address = /^(http[s]?:\/\/){0,1}(www\.){0,1}[a-zA-Z0-9\.\-]+\.[a-zA-Z]{2,5}[\.]{0,1}/;
        return url_address.test(url);
    }

    this.mailExplodeAddress = function(response){
        var explodeAddress = "";
        angular.forEach(response, function(value , key) {
            explodeAddress = explodeAddress + value.address + ';';
            // var newRow = [{title:value.name, total:value.total, overall_total:value.overall_total, type:value.scheduleFor, startsAt:new Date(value.calendar_date)}];
            // events.push.apply(events, newRow);
        });

        return explodeAddress;
    }

    this.getRouteForPatient = function()
    {   
        //general_setting_load_preform_data
        var data = {
            id: 0,
            enc_id: 0
        };

        $http.post("/general_setting_load_preform_data", data).success(function (response, status, headers, config) {
            
            if(angular.isDefined(response.data.patient_list_by_search))
            {
                if(response.data.patient_list_by_search == 1)
                {
                    $state.go(response.data.patient_list_search_view_name);
                }else{
                        $state.go("patient.index");
                }
            }else{
                $state.go("patient.index");
            }
        }).error(function (response, status) {
            //defer.reject(data);
            alert("Errror to load patient Index page.");
        });
    }

    this.doGoPatient = function(record)
    {   
        if(record.patient_id > 0 )
        {
            var doctor_id = 0;
            if(angular.isDefined(record.doctor_id))
            {
                doctor_id = record.doctor_id;
            }else if(angular.isDefined(record.doctorId))
            {
                doctor_id = record.doctorId;
            }

            var patient_name = "";
            if(angular.isDefined(record.display_name))
            {
                patient_name = record.display_name;
            }else if(angular.isDefined(record.patient_name))
            {
                patient_name = record.patient_name;
            }

            //$state.go('patient_details.patient_view', {patient_id: record.patient_id, patient_enc_id: record.patient_enc_id, patient_name: record.display_name, doctor_id: doctor_id});
            $state.go('patient_details.patient_view', {patient_id: record.patient_id, patient_enc_id: record.patient_enc_id, patient_name: patient_name, doctor_id: doctor_id});
        }
    }
    // this.pushAppointmentDescription = function(response, recordset){
    //     var newRow = [{id:response.rs.id, name:response.rs.name, is_default:response.rs.is_default}];
    //     recordset.push.apply(recordset, newRow);
    //     return response.rs.id;
    // }

    this.getUserModulesPermissions = function(data)
    {
        var jsonObj=  [];
        var strValue=  data.split(",");

        for (var i = 0; i < strValue.length; i++) {
            var getValues = $filter('filter')($rootScope.user_actions, {id: parseInt(strValue[i])}, true)[0];
            if(angular.isDefined(getValues))
            {
                var strKey = getValues['key'];
                jsonObj[strKey] = 1;        
            }
        }

        return jsonObj;
    }
    //*** HELPER SERVICE CODE END   ==> HERE ***// 
	
	this.calculateAge = function(date)
    {
        var a = new Date();//moment(Date());
        var b = moment(date);
        var age = moment(a).diff(moment(b), 'years');       // 1;//moment(vm.postData.dob).diff('years'); // It will find the year difference.
		return age;
    }

    this.formatNumberValue = function(formatValue, formatDecimal)
    {
        formatDecimal = angular.isUndefined(formatDecimal) ? 0 : formatDecimal;
        var fValue = this.currencyToNumber($filter('number')(formatValue));
        return parseFloat(formatValue).toFixed(formatDecimal);

        record.piece =  parseFloat(formatValue);
        vm.postData.diamond_total_pieces = parseFloat(vm.postData.diamond_total_pieces)+parseFloat(record.piece);

        var a = new Date();//moment(Date());
        var b = moment(date);
        var age = moment(a).diff(moment(b), 'years');       // 1;//moment(vm.postData.dob).diff('years'); // It will find the year difference.
        return age;
    }

    this.valueFormat = function(fValue, formatDecimal)
    {
        formatDecimal = angular.isUndefined(formatDecimal) ? 0 : formatDecimal;
        fValue = this.currencyToNumber($filter('number')(fValue));

        return parseFloat(fValue).toFixed(formatDecimal);
    }
	
    this.totalSumCalculation = function(firstValue, secondValue, formatDecimal)
    {
        formatDecimal = angular.isUndefined(formatDecimal) ? 0 : formatDecimal;
        var fValue = this.currencyToNumber($filter('number')(firstValue));
        var sValue = this.currencyToNumber($filter('number')(secondValue));
        
        return (parseFloat(fValue) + parseFloat(sValue)).toFixed(formatDecimal);
    }

    this.isFormDirty = function(json1, json2)
    {
        if (!angular.equals(json1, json2)) 
        {
            return true;
        }
        return false;
    }

  this.formPostData = function(vm){
      var searchValue = vm.search;
      if(vm.searchList.type == 'date'){
          searchValue = moment(vm.search, "DD-MM-YYYY");
          searchValue = this.utcFormat(searchValue);
      }
      
      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'dataType' : vm.searchList.type,
          'search' : searchValue,
          'is_search' : vm.searchFlag,
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows
      }
      return post_data;
  }    

    this.fillEmptyRecords = function(noOfRows, rsList)
    {
        if(noOfRows > rsList.length){
            var diff = noOfRows - rsList.length;
            for(var i=0;i<diff;i++) {
              rsList.push({'id':-1,'setActive':false});
            }            
        }

        return rsList;
    }

    this.searchValidation = function(vm){
        if(!vm.search){
            var params = {"text":"Please enter your search criteria."};

            //This is toaster error message from modal service.
            modalService.errorMessage(params);

            angular.element('#txtSearch').focus();
            return false
        }

        return true;
    }

    this.checkActionCanDo = function(vm){
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

  this.cancelValidation = function(vm)
  {
    var params = "";

    params = {"url":"common/confirm_cancel.html", "controller":"formValidationForCancelCtrl"};

    modalService.windowNormal("", params, vm.returnCancelYes, vm.returnCancelNo);
  }    

  this.deleteParams = function(vm, moduleName)
  {
    var params = {"url":"common/delete.html", 
              "controller":"recordDeleteCtrl", 
              "formParams":{"id":vm.idSelectedRow, 
                            "route":vm.route,
                            "formHeading":$filter('translate')('form.module.common.'+$filter('uppercase')(moduleName)),
                           }
             };    

    //return params;
    modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
  }    

  this.archiveParams = function(vm, moduleName)
  {
    var params = {"url":"common/archive.html", 
              "controller":"recordArchiveCtrl", 
              "formParams":{"id":vm.idSelectedRow, 
                            "is_archive":vm.selectedRecord.is_archive,
                            "route":vm.route,
                            "formHeading":$filter('translate')('form.module.common.'+$filter('uppercase')(moduleName)),
                           }
            };   

    //return params;
    modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
  }    

    this.showErrorMessages = function(mess){
       angular.forEach(mess, function(filterObj , filterIndex) {
            angular.forEach(filterObj, function(value , key) {
                modalService.serverErrorMessage({'text':value});
            })
        })        
    }    

    this.storeSuccessCallBack = function(vm)
    {
      var actionName = "ADD";
      if(vm.postData.id >0 )
      {
          actionName = "UPDATE";
      }
      modalService.successMessage({'text':$filter('translate')('form.common.'+actionName)});
    }    

    this.errorSuccessCallBack = function(vm)
    {
      var actionName = "NOT_ADD";
      if(vm.postData.id >0 )
      {
          actionName = "NOT_UPDATE";
      }
      modalService.errorMessage({'text':$filter('translate')('form.common.'+actionName)});
    }    


    this.findAndSetDateValue = function(dtValue)
    {
        var dt_date = moment(dtValue).format('DD');
        var dt_month = moment(dtValue).format('MM');
        var dt_year = moment(dtValue).format('YYYY');
        
        return dt_year+"-"+dt_month+"-"+dt_date;
    }
    
    this.editDeleteValidationDays = function(vm,label){
        if($rootScope.super_admin == 0)
        {
            if($rootScope.menu_pages.top_menu.top_menu_edit_days > 0 && vm.view_mode)
            {
              //vm.user_permission_edit = true;
              var days = moment().diff(moment(vm.selectedRecord.transaction_date), 'days')
              
              if(days > $rootScope.menu_pages.top_menu.top_menu_edit_days) {
                 var params = {"text":"You can't " + label + ". This record is exceeds edit / delete day(s)."};
                 modalService.errorMessage(params);
                 return false;
              }
            }            
        }
        return true;
    }


}]);