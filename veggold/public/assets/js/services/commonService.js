'use strict';

app.service('commonService',['$filter', function($filter){
	this.getDaysBetweenTwoDates = function(start, end){
	    var datesArray = [];
	    var startDate = new Date(start);
	    
		var weekday=new Array(7);
		weekday['Monday']		= 1;
		weekday['Tuesday']		= 2;
		weekday['Wednesday']	= 3;
		weekday['Thursday']     = 4;
		weekday['Friday']		= 5;
		weekday['Saturday'] 	= 6;
		weekday['Sunday']		= 7;

	    while (startDate <= end) {
	        //datesArray.push(new Date(startDate));
	        var _date = $filter('date')(new Date(startDate), 'EEEE');
	        //datesArray.push(new Date(startDate));
	        datesArray.push(weekday[_date]);
	        //datesArray.push(_date);
	        startDate.setDate(startDate.getDate() + 1);
	    	
	    	if(datesArray.length >= 7){    
	    		break;
	    	}
	    }

	    return (datesArray);
	}
	this.fixedModalSize = function(divHeight){
		return divHeight;
	}	
}]);