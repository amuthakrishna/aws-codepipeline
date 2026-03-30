'use strict';

app.service('windowService',['$window', function($window){
	this.rowLimitTo = function(){
		var win = angular.element($window);
		
		var main_height= win.height()-65-61-10-41;//-48;

		var numberOfRows =Math.floor(main_height / 40);
		
		//var balance_height= (main_height - (numberOfRows*40));

		//$scope.content_height = (numberOfRows*40) + "px";

		var NumberOfRows = (numberOfRows-1);
		//vinoth comment below line 12-04-2016
		//if(10 > numberOfRows ){
		//	NumberOfRows = 12;
		//}

		return  NumberOfRows;
	}

	this.rowLimitToPatient = function(){
		var win = angular.element($window);
		
		var main_height= win.height()-65-61-10-41-48-70; //70 is header.

		var numberOfRows =Math.floor(main_height / 40);
		
		//var balance_height= (main_height - (numberOfRows*40));

		//$scope.content_height = (numberOfRows*40) + "px";

		var NumberOfRows = numberOfRows;
		//alert(NumberOfRows);
		// if(10 > numberOfRows ){
		// 	alert("AAA");
		// 	NumberOfRows = 12;
		// }

		return  NumberOfRows;
	}

	this.rowReportTableHeight = function(){
		var win = angular.element($window);
		
		var main_height= win.height()-65-61;//-10-41-48;
		return main_height;
	}

	this.rowReport = function(){
		var win = angular.element($window);
		
		var main_height= win.height()-65-61-120;//-10-41-48;
		var numberOfRows =Math.floor(main_height / 40);
		//var balance_height= (main_height - (numberOfRows*40));

		//$scope.content_height = (numberOfRows*40) + "px";

		var NumberOfRows = numberOfRows;

		// if(10 > numberOfRows ){
		// 	NumberOfRows = 12;
		// }

		return  NumberOfRows;
	}

	this.modalSize = function(divHeight){
		var win = angular.element($window);
		//67 is modal header, 55 is modal footer, 60 modal top and bottom padding
		var dHeight = divHeight+67+55+60;
		if(win.height() > dHeight)
		{
			return divHeight;
		}else{
			//175 is modal top and bottom margin 30, modal header 67, modal footer 45
			dHeight = win.height()-185;
			return  (dHeight);
			// alert('win'+win.height());
			// alert('div'+divHeight);

			// var originalSizeEleminate = win.height()-divHeight;		
			// alert('ori'+originalSizeEleminate);

			// var main_height= win.height()-originalSizeEleminate;//70;
			// alert('norm'+(main_height-160));

			// return  (main_height-160);
		}
	}

	this.appointmentModalSize = function(divHeight){
		return 470;
		var win = angular.element($window);
		//67 is modal header, 55 is modal footer, 60 modal top and bottom padding
		var dHeight = divHeight+67+55+60;
		if(win.height() > dHeight)
		{
			return divHeight;
		}else{
			//175 is modal top and bottom margin 30, modal header 67, modal footer 45
			dHeight = win.height()-185;
			return  (dHeight);
			// alert('win'+win.height());
			// alert('div'+divHeight);

			// var originalSizeEleminate = win.height()-divHeight;		
			// alert('ori'+originalSizeEleminate);

			// var main_height= win.height()-originalSizeEleminate;//70;
			// alert('norm'+(main_height-160));

			// return  (main_height-160);
		}
	}

	this.surgeryModalSize = function(divHeight){
		return 480;
		var win = angular.element($window);
		//67 is modal header, 55 is modal footer, 60 modal top and bottom padding
		var dHeight = divHeight+67+55+60;
		if(win.height() > dHeight)
		{
			return divHeight;
		}else{
			//175 is modal top and bottom margin 30, modal header 67, modal footer 45
			dHeight = win.height()-185;
			return  (dHeight);
			// alert('win'+win.height());
			// alert('div'+divHeight);

			// var originalSizeEleminate = win.height()-divHeight;		
			// alert('ori'+originalSizeEleminate);

			// var main_height= win.height()-originalSizeEleminate;//70;
			// alert('norm'+(main_height-160));

			// return  (main_height-160);
		}
	}

	this.CalendarDayViewSize = function(divHeight){
		var win = angular.element($window);
		var dHeight = win.height()-280;
		return dHeight;
	}

	this.wizardModalSize = function(divHeight){
		var win = angular.element($window);

		var dHeight = divHeight+67+45+85;

		if(win.height() > dHeight)
		{
			return divHeight;
		}else{
			//175 is modal top and bottom margin 30, modal header 67, modal footer 45, 85 wizard header
			dHeight = win.height()-175-110;
			return  (dHeight);
		}
	}

	this.fixedModalSize = function(divHeight){
		return divHeight;
	}	

	this.templateEditorPlaceHolderSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-240-130;
		return dHeight;
	}

	this.patientDetailsSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		//var dHeight = win.height()-260;
		var dHeight = win.height()-188;
		return dHeight;
	}

	this.patientPersonalMedicalHistorySize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-265;
		return dHeight;
	}

	this.patientAccountsWindowSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-370;
		return dHeight;
	}

	this.stickyNoteSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-300;
		return dHeight;
	}

	this.generalSettingSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-220;
		return dHeight;
	}

	//This function for admission, request, insruance form
	this.formSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-180;
		return dHeight;
	}	

	this.pdfFormSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-180;
		return dHeight;
	}	
	
	//This function for admission, request, insruance form
	this.examinationSize = function(){
		var win = angular.element($window);
		//top & bottom padding. 30+30, 
		var dHeight = win.height()-270;//370;
		return dHeight;
	}	
	
	this.mailContainerSize = function(divHeight){
		var win = angular.element($window);
		var dHeight = win.height()-140;
		return dHeight;
	}
	
	this.mailrowLimitTo = function(){
		var win = angular.element($window);
		
		var main_height= win.height()-65-60-40;

		var numberOfRows =Math.floor(main_height / 60);
		
		//var balance_height= (main_height - (numberOfRows*40));

		//$scope.content_height = (numberOfRows*40) + "px";

		var NumberOfRows = numberOfRows;
		//vinoth comment below line 12-04-2016
		//if(10 > numberOfRows ){
		//	NumberOfRows = 12;
		//}

		return  NumberOfRows;
	}
	
	this.mailPreviewSize = function(divHeight){
		var win = angular.element($window);
		var dHeight = win.height()-100;
		return dHeight;
	}

}]);