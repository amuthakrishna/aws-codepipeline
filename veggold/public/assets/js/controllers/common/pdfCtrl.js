/**
 * Controller For common record delete page.
 *
 * delete related related all action will be done here.
 * 
 */
app.controller('pdfCtrl', ["$rootScope", "$scope", "$state", "crudService", "windowService", "modalService", "toaster", "$window", "blockUI", "$timeout", "$filter", "formParams", "$uibModalInstance", "$sce", function ($rootScope, $scope, $state, crudService, windowService, modalService, toaster, $window, blockUI, $timeout, $filter, formParams, $uibModalInstance, $sce) {
    //*** Form Variables & Objects --> START ***
    var vm = this;

    //This variable used for URL request from crud service.
    vm.route = "form";

    //*** Form Initializes ==> START ***


    vm.initValues = function(){
        vm.pdf_path    = $sce.trustAsResourceUrl(formParams.pdf_path);//+"?"+Math.random());
        var url = location.hostname;
        vm.formHeading = formParams.heading;
       	if(url == 'vladwatemmac.adwayit.com'){
   			setTimeout(function() {    		
			  	//window.frames["pdf"].focus();	
			  	vm.doClose();
		  	}, 1000); 
       	}
        vm.modalHeight = windowService.pdfFormSize();
        vm.screenHeight = vm.modalHeight+'px';
        vm.onloadFun();
    }

    vm.onloadFun = function()
    {	
    	setTimeout(function() {    		
		  	//window.frames["pdf"].focus();	
		  	window.frames["pdf"].print();
	  	}, 1000);   

	  	setTimeout(function() {  
    		$window.document.getElementById('autofocus').focus();
    	}, 50); 	
    }

    vm.initValues();
    //vm.onloadFun();

    vm.doClose = function(){
        $uibModalInstance.dismiss();
    }   


    vm.doStudyTreatment = function()
    {
	 $uibModalInstance.close('StudyTreatment');
    } 

	vm.mailpath = '';
	vm.mailpath_filename = '';
	
	vm.checkTest = function(path, filename)
	{
		
        var file_ext = filename.substring(filename.lastIndexOf(".")+1);
        file_ext = file_ext.toLowerCase();
        if(file_ext!='pdf' && file_ext!='jpg' && file_ext!='jpeg' && file_ext!='png')
        {
            //var params = {"text":"Only PDF files will be import!"};
            //ModalService.errorMessage(params);
            alert('Only jpg, jpeg, png and pdf files will be import!');
            return false;
        }

		vm.mailpath = path;
		vm.mailpath_filename = filename;
		
		 var post_data = {'patient_id':vm.patient_id, 'patient_enc_id':vm.patient_enc_id, 'episode_id':'', 'scanned_list':vm.selectedScanATtachList};        
        modalService.showPatientModalList(vm.returnFromPatientModalList, vm.returnFromModalList);
		
	}
	
	vm.returnFromPatientModalList = function (response) {
        vm.patient_id      = response.id;
        vm.patient_name    = response.display_name;
		blockUI.start();
		var data = {patient_id:vm.patient_id, mailpath:vm.mailpath, mailpath_filename:vm.mailpath_filename};
		var post_data = {data:data};
		crudService.postCommon('rcube', 'importattachment', post_data, vm.returnSuccessimportMailAttachment, vm.returnFromModalList);
       }
	
	vm.returnSuccessimportMailAttachment = function(response)
	{
		if(response.status == 'succ')
		{
			//var params = {"text":"File imported successfully."};
			//ModalService.successMessage(params);
			alert("File imported successfully.");
		}
		else 
		{
			//ModalService.errorMessage(params);	
			
			//alert(response.e_msg);
		}
		
		
		blockUI.stop();	
	}
	
	vm.returnFromModalList = function () {
        //alert('test');
		blockUI.stop();	
    }
	
    //vm.printDocument();
    //*** Form Submission ==> END ***
}]);