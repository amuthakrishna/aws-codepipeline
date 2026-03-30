'use strict';

app.service('modalService',['$uibModal', 'toaster', function($uibModal, toaster){
	this.windowNormal = function(screenSize, params, successFunction, errorFunction){
	    var modalInstance = $uibModal.open({
	      templateUrl: "/assets/views/"+params.url,
	      size:screenSize,
	      controller: params.controller+" as vm",
	      keyboard: false,
	      backdrop: 'static',
			resolve: {
				formParams: function () {
					return params.formParams;
				}
			}
		});

		modalInstance.result.then(function (response) {
			successFunction(response);
		}, function (response) {
			errorFunction(response);
		});
	}

	this.windowLarge = function(params, successFunction, errorFunction){
	    var modalInstance = $uibModal.open({
			templateUrl: "/assets/views/"+params.url,
			//size:screenSize,
			controller: params.controller+" as vm",
			keyboard: false,
			backdrop: 'static',
			windowClass: 'custom-large-dialog',
			resolve: {
				formParams: function () {
					return params.formParams;
				}
			}
		});

		modalInstance.result.then(function (response) {
			successFunction(response);
		}, function (response) {
			errorFunction(response);
		});
	}

	this.windowNormal1 = function(screenSize, params, successFunction, errorFunction){
		var modalInstancePopup1 = $uibModal.open({
			templateUrl: "/assets/views/imeddoc/"+params.url,
			controller: params.controller+" as frmCtrl",
			backdrop: 'static', //This is used for close modal while click on backdrop grey space.
			keyboard: false, //This is used for don't close modal while esc key click.
			size:screenSize,
			resolve: {
				formParams: function () {
					return params.formParams;
				}
			}
		});

		modalInstancePopup.result.then(function (response) {
			successFunction(response);
		}, function (response) {
			errorFunction(response);
		});
	}

	this.windowLargeForForms = function(screenSize,params, successFunction, errorFunction){
		var modalInstancePopup = $uibModal.open({
			templateUrl: "/assets/views/"+params.url,
			size:screenSize,
			controller: params.controller+" as frmCtrl",
			backdrop: 'static', //This is used for close modal while click on backdrop grey space.
			keyboard: false, //This is used for don't close modal while esc key click.
			windowClass: 'im-dialog',
			resolve: {
				formParams: function () {
					return params.formParams;
				}
			}
		});
		modalInstancePopup.formParams = params.formParams;

		modalInstancePopup.result.then(function (response) {
			successFunction(response);
		}, function (response) {
			
			errorFunction(response);
		});
	}

	this.windowLarge11 = function(params, successFunction, errorFunction){
		var modalInstancePopup = $uibModal.open({
			templateUrl: "/assets/views/imeddoc/"+params.url,
			controller: params.controller+" as frmCtrl",
			backdrop: 'static', //This is used for close modal while click on backdrop grey space.
			keyboard: false, //This is used for don't close modal while esc key click.
			windowClass: 'im-dialog',
			resolve: {
				formParams: function () {
					return params.formParams;
				}
			}
		});

		modalInstancePopup.result.then(function (response) {
			successFunction(response);
		}, function () {
			errorFunction();
		});
	}
 
	this.recordSaveSuccessfully = function(id)
	{
		var msgFor ="added";
		if(id != 0){
			msgFor ="updated";
		}
		toaster.pop("success", "", "Record "+ msgFor +" successfully.", 2000);
	}

	this.recordNotSaveSuccessfully = function(id)
	{
		var msgFor ="added";
		if(id != 0){
			msgFor ="updated";
		}
		toaster.pop("error", "", "Record not "+ msgFor +" successfully.", 2000);
	}

	this.successMessage = function(params)
	{
		toaster.pop("success", "", params.text, 2000);	
	}

	this.infoMessage = function(params)
	{
		toaster.pop("info", "", params.text, 2000);	
	}

	this.errorMessage = function(params)
	{
		toaster.pop("error", "", params.text, 2000);	
	}

	this.serverErrorMessage = function(params)
	{
		toaster.pop("error", "", params.text);	
	}

	this.doShowLedgerList = function(fParams, successFunction, errorFunction){
        var params = "";
        
        params = {"url":"master/ledger/modal_list.html", "controller":"ledgerModalListCtrl", "formParams":fParams};
        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.doShowCustomerList = function(fParams, successFunction, errorFunction){
        var params = "";
        
        params = {"url":"master/customer/modal_list.html", "controller":"customerModalListCtrl", "formParams":fParams};
        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.doShowChitCustomerList = function(fParams, successFunction, errorFunction){
        var params = "";
        
        params = {"url":"master/chit_customer/modal_list.html", "controller":"chitCustomerModalListCtrl", "formParams":fParams};
        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.doShowItemList = function(fParams, successFunction, errorFunction){
        var params = "";
        
        params = {"url":"master/item/modal_list.html", "controller":"itemModalListCtrl", "formParams":fParams};
        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.showScanDocumentModalList = function(post_data, successFunction, errorFunction){
        var params = "";        
        params = {"url":"patient_details/scan_document/scan_document_modal_list.html", "controller":"scanDocumentModalListCtrl", "formParams":post_data};
        
        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.showContactModalList = function(successFunction, errorFunction, contact_type_id){
        var params = "";
        
        params = {"url":"master/contact/contact_modal_list.html", "controller":"contactModalListCtrl", "formParams":{"contact_type_id":contact_type_id, "dialog_view":1}};

        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.showProcedureModalList = function(successFunction, errorFunction){
        var params = "";
        // if(angular.isUndefined(insurance_company_id))
        // {
        // 	insurance_company_id = 0;
        // }

        //params = {"url":"master/procedure/procedure_modal_list.html", "controller":"procedureModalListCtrl", "formParams":{"insurance_company_id":insurance_company_id}};
        params = {"url":"master/procedure/procedure_modal_list.html", "controller":"procedureModalListCtrl",  "formParams":{"dialog_view":1}};

        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.showICD10DiagnosisModalList = function(successFunction, errorFunction){
        var params = "";
        
        params = {"url":"patient_details/common/icd10_diagnosis_modal_list.html", "controller":"icd10DiagnosisModalListCtrl"};

        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.showDrugModalList = function(successFunction, errorFunction){
        var params = "";
        
        params = {"url":"patient_details/common/drug_modal_list.html", "controller":"drugModalListCtrl"};

        this.windowNormal("lg", params, successFunction, errorFunction);
	}

	this.showInstructionModalList = function(successFunction, errorFunction){
        var params = "";
        
        params = {"url":"patient_details/common/instruction_modal_list.html", "controller":"instructionModalListCtrl"};

        this.windowNormal("lg", params, successFunction, errorFunction);
	}
	
	//praga
	this.showLetterModalList = function(post_data, successFunction, errorFunction){
        var params = "";        
        params = {"url":"master/workflow_step/letter_modal_list.html", "controller":"letterModalListCtrl", "formParams":post_data};
        
        this.windowNormal("lg", params, successFunction, errorFunction);
	}
	
	//praga on 31 jan 17
	this.showFormModalList = function(post_data, successFunction, errorFunction){
        var params = "";        
        params = {"url":"patient_details/form/form_modal_list.html", "controller":"formModalListCtrl", "formParams":post_data};
        
        this.windowNormal("lg", params, successFunction, errorFunction);
	}
	
	this.showPrescriptionModalList = function(post_data, successFunction, errorFunction){
        var params = "";        
        params = {"url":"patient_details/prescription/prescription_modal_list.html", "controller":"prescriptionModalListCtrl", "formParams":post_data};
        
        this.windowNormal("lg", params, successFunction, errorFunction);
	}
	
	this.showInvoiceModalList = function(post_data, successFunction, errorFunction){
        var params = "";        
        params = {"url":"patient_details/patient_account/invoice_modal_list.html", "controller":"invoiceModalListCtrl", "formParams":post_data};
        
        this.windowNormal("lg", params, successFunction, errorFunction);
	}
	
	this.showReceiptModalList = function(post_data, successFunction, errorFunction){
        var params = "";        
        params = {"url":"patient_details/patient_account/receipt_modal_list.html", "controller":"receiptModalListCtrl", "formParams":post_data};
        
        this.windowNormal("lg", params, successFunction, errorFunction);
	}


	this.addAppointmentDescription = function(successFunction, errorFunction){
		this.openAddMasterModal("master/appointment_description/page.html", "appointmentDescriptionCtrl", "lg", successFunction, errorFunction);
	}
	
	this.addDoctor = function(successFunction, errorFunction){
		this.openAddMasterModal("master/doctor/page.html", "doctorCtrl", "lg", successFunction, errorFunction);
	}
	
	this.addPatient = function(successFunction, errorFunction){
		this.openAddMasterModal("patient/patient/quick_add.html", "patientQuickAddCtrl", "lg", successFunction, errorFunction);
	}

	this.addHospital = function(successFunction, errorFunction){
		this.openAddMasterModal("master/hospital/page.html", "hospitalCtrl", "lg", successFunction, errorFunction);
	}

	this.addProcedure = function(successFunction, errorFunction){
		this.openAddMasterModal("master/procedure/page.html", "procedureCtrl", "lg", successFunction, errorFunction);
	}

	this.addScanCategory = function(successFunction, errorFunction){
		this.openAddMasterModal("master/scan_category/page.html", "scanCategoryCtrl", "", successFunction, errorFunction);
	}

	this.addDicomCategory = function(successFunction, errorFunction){
		this.openAddMasterModal("master/dicom_category/page.html", "dicomCategoryCtrl", "", successFunction, errorFunction);
	}

	this.addLetterCategory = function(successFunction, errorFunction){
		this.openAddMasterModal("master/letter_category/page.html", "letterCategoryCtrl", "", successFunction, errorFunction);
	}

	this.openAddMasterModal = function (url, controller, size, successFunction, errorFunction ){
        var params = "";
        
        params = {"url": url, "controller":controller, "formParams":{"id": 0, "enc_id": 0}};

		this.windowNormal(size, params, successFunction, errorFunction);
	}

	this.addEpisode = function(patient_id, patient_enc_id, successFunction, errorFunction){
        var params = "";
        params = {"url":"patient_details/episode/page.html", "controller":"episodeCtrl", "formParams":{"id": 0, "enc_id": 0, "is_general": 0, 'patient_id':patient_id, 'patient_enc_id':patient_enc_id}};
        this.windowNormal("", params, successFunction, errorFunction);
    }

    this.addInsuranceCompany = function(successFunction, errorFunction){
		this.openAddMasterModal("master/insurance_company/page.html", "insuranceCompanyCtrl", "lg", successFunction, errorFunction);
	}

    this.addContact = function(contact_type_id, successFunction, errorFunction){
        var params = "";
        params = {"url":"master/contact/page.html", "controller":"contactCtrl", "formParams":{"contact_type_id":contact_type_id, "from":"CONTACT_ADD", "id":0, "enc_id":0}};
        this.windowNormal("lg", params, successFunction, errorFunction);

		//this.openAddMasterModal("master/contact/page.html", "contactCtrl", "lg", successFunction, errorFunction);
	}

    this.addInsurancePlan = function(insurance_id, successFunction, errorFunction){
        var params = "";
        params = {"url":"master/insurance_plan/page.html", "controller":"insurancePlanCtrl", "formParams":{"insurance_id":insurance_id, "disabled": 1, "id":0, "enc_id":0}};
        this.windowNormal("", params, successFunction, errorFunction);
		//this.openAddMasterModal("master/insurance_plan/page.html", "insurancePlanCtrl", "", successFunction, errorFunction);
	}

	this.addHospital = function(successFunction, errorFunction){
		this.openAddMasterModal("master/hospital/page.html", "hospitalCtrl", "lg", successFunction, errorFunction);
	}

	this.addPatientType = function(successFunction, errorFunction){
		this.openAddMasterModal("master/patient_type/page.html", "patientTypeCtrl", "lg", successFunction, errorFunction);
	}

	this.addMailFavourite = function(successFunction, errorFunction){
		this.openAddMasterModal("master/mail_favourite/page.html", "mailFavouriteCtrl", "lg", successFunction, errorFunction);
	}
}]);