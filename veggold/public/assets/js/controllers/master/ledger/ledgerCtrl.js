'use strict';
app.controller('ledgerCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService","blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService,blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;

  var vm = this;
  vm.route = "ledger";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();

  //Here we remove 1 rows due to total field.
  vm.NumberOfRows  = vm.NumberOfRows - 1;
  
  //vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'ledgers.name', type:'str', name:'Name'}
  ];  

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;
      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];

      vm.fillEmptyRecords();
  }
    vm.fillEmptyRecords = function()
    {
        if(vm.NumberOfRows > vm.rsList.length){
            var diff = vm.NumberOfRows - vm.rsList.length;
            for(var i=0;i<diff;i++) {
              vm.rsList.push({'id':-1,'setActive':false});
            }            
        }
    }

  vm.initDefaultValues();

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'dataType' : vm.searchList.type,
          'search' : vm.search,
          'is_search' : vm.searchFlag,
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows
      }
      return post_data;
  }

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.getData = function() {
    var post_data = vm.formPostData();
    crudService.GetData(vm.route+'_list', post_data, listSuccessCallBack, listErrorCallBack);
  }
  vm.getData();

  function listSuccessCallBack(response, status)
  {
    vm.rsList         = response.index;
    vm.rsTotal        = response.totalValues;
    vm.totalRecords   = response.totalRows;

    //Set Row First  Record as a default selected
    if(vm.rsList.length>0)
    {
      vm.setSelectedRow(vm.rsList[0]);
    }else{
        vm.idSelectedRow = undefined;
        vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
    }

    if(vm.NumberOfRows > vm.rsList.length){
        var diff = vm.NumberOfRows - vm.rsList.length;
        for(var i=0;i<diff;i++) {
          vm.rsList.push({'id':-1,'setActive':false});
        }            
    }
    blockUI.stop();
  }

  function listErrorCallBack()
  {
    alert("list error call back");
    blockUI.stop();
  }

  vm.pageChanged = function()
  {
      vm.init();
  }


    //*** Search & Refresh Related Code Start Here
    //This method uses for search validation
    vm.searchValidation = function(){
        if(!vm.search){
            var params = {"text":"Please enter your search criteria."};

            //This is toaster error message from modal service.
            modalService.errorMessage(params);

            angular.element('#txtSearch').focus();
            return false
        }

        return true;
    }

    vm.doSearch = function(){
        if(vm.searchValidation())
        {
            blockUI.start();
            
            vm.CurrentPageNumber = 1;
            vm.searchFlag = 1;

            vm.getData();
        }   
    }

    vm.doRefresh = function(){
        vm.initDefaultValues();

        vm.init();
    }

    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record){
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
        vm.is_default = record.is_default;

        if(vm.selectedRecord.is_archive == 0){
            vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
        }else{
            vm.ArchiveName = 'Un-Archive';//$filter('translate')('form_buttons.UN-ARCHIVE');
        }
    }

    //*** Index Form Actions Method Start Here
    vm.resolveParams = function (fromAction){
        var params = {"url":"master/ledger/page.html", "controller":"ledgerAddEditCtrl", "formParams":{"id": (fromAction == 0) ? 0 : vm.idSelectedRow, "button" : vm.button}};

        modalService.windowNormal("lg", params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.doCreate = function(){
        vm.button = true;
        vm.resolveParams(0);
    }

    vm.checkActionCanDo = function(){
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

    vm.doEdit = function(fromAction){
      vm.button = (fromAction === 1) ? true : false;
        if(vm.checkActionCanDo())
        {
          if(vm.selectedRecord.system_generated && vm.button ==true)
          {
              modalService.errorMessage({"text":"You can't modify system generated record."});
              return false;
          }

          vm.resolveParams(1);
        }
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {
        	if(vm.selectedRecord.system_generated)
        	{
	            modalService.errorMessage({"text":"You can't delete system generated record."});
        		return false;
        	}
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.LEDGER'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.doPrint = function()
    { 
      if(angular.isDefined(vm.totalRecords))  
      {      
        if(parseFloat(vm.totalRecords) > 0)  
        { 
          blockUI.start();
          var post_data = {"id": vm.idSelectedRow};
        
          crudService.GetData(vm.route+'_print', post_data, vm.printSuccessCallBack, vm.printErrorCallBack);
        }
      }      
    }

    vm.printSuccessCallBack = function(response)
    { 
       /*var mywindow = window.open(response.path);

        setTimeout(function() {
        mywindow.focus();                                         
        mywindow.print();
    }, 1000);*/
    blockUI.stop();
    var params = "";
        params = {"url":"common/page_show_pdf.html", 
                  "controller":"pdfCtrl",
                  "formParams":{"pdf_path":response.path,
                                "heading":'Print Preview',
                               }
                };
        
        modalService.windowLargeForForms("lg", params, vm.returnFormWindowClose, vm.returnFormWindowClose);
    }

    vm.printErrorCallBack = function(response)
    { 
      blockUI.stop();
      alert("Something went wrong");
    }

    vm.returnFormWindowClose = function(response)
    {
      //close window
    }

    vm.doArchive = function(){
        if(vm.checkActionCanDo())
        {
            var params = "";

            params = {"url":"common/archive.html", 
                      "controller":"recordArchiveCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "is_archive":vm.selectedRecord.is_archive,
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.LEDGER'),
                                   }
                    };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function () {
        vm.init();
    }

    vm.returnSaveError = function () {
        
    }
    //*** Index Form Actions Method End Here
}]);

app.controller('ledgerAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "helperService", "crudService", "modalService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, helperService, crudService, modalService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.route = "ledger";

  vm.postData = {};

  vm.button = (formParams.button == undefined) ? true : formParams.button;

  vm.continuous_add_page = formParams.continuous_add;

  var SplKeys = new Array();
  var kbmode = "roman";
  var pkbmode = "roman";

  SplKeys["ZR"] = 0;
  SplKeys["BS"] = 8;
  SplKeys["CR"] = 13;

  var sPos = 0;

  vm.datepickerOptions = {
    showWeeks : false,
    startingDay : 1
  };

  vm.dateOptions = {
    formatYear : 'yy',
    startingDay : 1
  };

  if(formParams.account_type_id)
  {
    vm.hide_ledger = true;
  }

  vm.formats = ['dd-MMMM-yyyy', 'yyyy/MM/dd', 'dd.MM.yyyy', 'shortDate', 'dd/MM/yyyy'];
  vm.format = vm.formats[4];

  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = (vm.postData.id == 0) ? "Add Ledger" : "Edit Ledger";

      if(vm.button == false)
      {
        vm.formTitle = "View Ledger";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.account_type_id = formParams.account_type_id;

  vm.dataSuccessCallBack = function(response, status){
      vm.account_types   = response.account_types;
      vm.groups    = response.groups;
      vm.bill_groups    = response.bill_groups;
      vm.account_crdrs    = response.account_crdrs;

      vm.general_settings  = response.general_settings; //general setting value 

      if( vm.postData.id > 0 ) {        
        vm.postData = response.data;

        vm.postData.current_date = new Date(response.data.current_date);

        vm.postData.account_type     = $filter('filter')(vm.account_types, {id: response.data.account_type_id}, true)[0];
        vm.postData.group      = $filter('filter')(vm.groups, {id: response.data.group_id}, true)[0];
        vm.postData.bill_group      = $filter('filter')(vm.bill_groups, {id: response.data.bill_group_id}, true)[0];
        vm.postData.account_crdr_cash = $filter('filter')(vm.account_crdrs, {id: response.data.cash_crdr_id}, true)[0];
        
      } else {
        vm.postData.current_date      = new Date();

        vm.postData.account_crdrs     = helperService.getDefaultRecord(vm.account_crdrs);

        vm.postData.account_crdr_cash = $filter('filter')(vm.account_crdrs, {id: vm.postData.account_crdrs.id}, true)[0];

        vm.continuous_add = response.general_settings.continuous_add;

        if(angular.isDefined(vm.account_type_id))
          vm.postData.account_type    = $filter('filter')(vm.account_types, {id: vm.account_type_id}, true)[0];
  
               
        //Below code is populate from other modules.
        /*if(angular.isDefined(formParams.set_value))
        {
          vm.postData = formParams.data;          
          vm.postData.id = 0;

          vm.postData.current_date = new Date();

          vm.postData.account_crdrs     = helperService.getDefaultRecord(vm.account_crdrs);

          vm.postData.account_crdr_cash = $filter('filter')(vm.account_crdrs, {id: vm.postData.account_crdrs.id}, true)[0];
          
          if(angular.isDefined(vm.account_type_id))
          {
            if(vm.account_type_id > 0)
                vm.postData.account_type      = $filter('filter')(vm.account_types, {id: vm.account_type_id}, true)[0];
          }
        }*/
      }

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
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
        //$uibModalInstance.dismiss();
      if(angular.isDefined(vm.isContinuousAdd))
      { 
        vm.isContinuousAdd = undefined;
        $uibModalInstance.close("");
      } else { 
        $uibModalInstance.dismiss();
      } 
    }

    vm.returnCancelNo = function(){
        //Noop dont do any action here.
        //$modalInstance.close();
    }

    //This method uses for form validation
    vm.formValidation = function(){
        //clear the errors object
        vm.postData.errors = {};
             	 
        if(!vm.postData.name) vm.errors.name = 1;
        if(!vm.postData.regional_name) vm.errors.regional_name = 1;
        if(vm.postData.account_type == undefined) vm.postData.errors.account_type = 1;
        if(vm.postData.current_date== undefined) vm.postData.errors.current_date = 1;
      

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


    // Change tamil unicode language
vm.mapLang = function(txt,sP,mod)
{
  sPos;
  if(sP != null)
    sPos = sP;
  var prvlen = txt.length;
  var txtarr = eval(lang.substring(0,2));
  if(mod != null && mod == "tw")
    txtarr = eval(lang.substring(0,2)+"tw")
  var retTxt = "";
  for(var itm in txtarr)
  {
    var rexp = new RegExp(itm,"g");
    txt = txt.replace(rexp, txtarr[itm]);
  }
  sPos += (txt.length -prvlen +1);
  return txt;
}


var lang = "tamil";
var chnbin = "\u0BCD";
var ugar = "\u0BC1";
var uugar = "\u0BC2";

var tatw = new Array();
tatw['\\!'] = "\u0BB8";
tatw['\\$'] = "\u0B9C";
tatw['\\%'] = "\u0BC1";
tatw['\\^'] = "\u0BC2";
tatw['\\&'] = "\u0BB7";
tatw['_'] = "\u0BB8\u0BCD\u0BB0\u0BC0";
tatw['q'] = "\u0BA3\u0BC1";
tatw['w'] = "\u0BB1";
tatw['e'] = "\u0BA8";
tatw['r'] = "\u0B9A";
tatw['t'] = "\u0BB5";
tatw['y'] = "\u0BB2";
tatw['u'] = "\u0BB0";
tatw['i'] = "\u0BC8";
tatw['o'] = "\u0B9F\u0BBF";
tatw['p'] = "\u0BBF";
tatw['\\['] = "\u0BC1";
tatw['\\]'] = "\u0B94";
tatw["\\\\"] = "\u0B95\u0BCD\u0BB7";
tatw['Q'] = "\u0B9E\u0BC1";
tatw['W'] = "\u0BB1\u0BC1";
tatw['E'] = "\u0BA8\u0BC1";
tatw['R'] = "\u0B9A\u0BC1";
tatw['T'] = "\u0B95\u0BC2";
tatw['Y'] = "\u0BB2\u0BC1";
tatw['U'] = "\u0BB0\u0BC1";
tatw['I'] = "\u0B90";
tatw['O'] = "\u0B9F\u0BC0";
tatw['P'] = "\u0BC0";
tatw['\\{'] = "\u0BC2";
tatw['\\}'] = "\u0BC2";

tatw['a'] = "\u0BAF";
tatw['s'] = "\u0BB3";
tatw['d'] = "\u0BA9";
tatw['f'] = "\u0B95";
tatw['g'] = "\u0BAA";
tatw['h'] = "\u0BBE";
tatw['j'] = "\u0BA4";
tatw['k'] = "\u0BAE";
tatw['l'] = "\u0B9F";
tatw['\\;'] = "\u0BCD";
tatw['\\\''] = "\u0B99";
tatw['A'] = "\u0BB1\u0BBE";
tatw['S'] = "\u0BB3\u0BC1";
tatw['D'] = "\u0BA9\u0BC1";
tatw['F'] = "\u0B95\u0BC1";
tatw['G'] = "\u0BB4\u0BC1";
tatw['H'] = "\u0BB4";
tatw['J'] = "\u0BA4\u0BC1";
tatw['K'] = "\u0BAE\u0BC1";
tatw['L'] = "\u0B9F\u0BC1";
tatw['\\:'] = "\u00B0";
tatw['\\"'] = "\u0B9E";

tatw['z'] = "\u0BA3";
tatw['x'] = "\u0B92";
tatw['c'] = "\u0B89";
tatw['v'] = "\u0B8E";
tatw['b'] = "\u0BC6";
tatw['n'] = "\u0BC7";
tatw['m'] = "\u0B85";
tatw[','] = "\u0B87";
tatw['Z'] = "\u0BB9";
tatw['X'] = "\u0B93";
tatw['C'] = "\u0B8A";
tatw['V'] = "\u0B8F";
tatw['B'] = "\u0B83";
tatw['N'] = "\u0B9A\u0BC2";
tatw['M'] = "\u0B86";
tatw['\\<'] = "\u0B88";

tatw['\\|'] = "!";
tatw['\\`'] = "&";
tatw['\\.'] = ",";
tatw['/'] = ".";
tatw['\\#'] = "%";
tatw['\\~'] = ";";
tatw['-'] = "/";
tatw['\\@'] = "\"";
tatw['\\>'] = "-";
tatw['\u0BC1\u0BC2'] = "\u0BC2";

//Phonetic
var ta = new Array();
ta['f'] = "qp";
ta['B'] = "b";
ta['C'] = "c";
ta['D'] = "d";
ta['F'] = "qp";
ta['G'] = "g";
ta['H'] = "h";
ta['J'] = "j";
ta['K'] = "k";
ta['M'] = "m";
ta['P'] = "p";
ta['Q'] = "q";
ta['T'] = "t";
ta['V'] = "v";
ta['W'] = "w";
ta['X'] = "x";
ta['Y'] = "y";
ta['Z'] = "z";

//Cons
ta['\u0BA8\u0BCDg'] = "\u0B99\u0BCD";
ta['\u0BA9\u0BCDg'] = "\u0B99\u0BCD";
ta['\u0BA8\u0BCDj'] = "\u0B9E\u0BCD";
ta['\u0BA9\u0BCDj'] = "\u0B9E\u0BCD";
ta['\u0B9F\u0BCDh'] = "\u0BA4\u0BCD";
ta['\u0B9A\u0BCDh'] = "\u0BB7\u0BCD";
ta['\u0BA9\u0BCD\u0BA4\u0BCD'] = "\u0BA8\u0BCD\u0BA4\u0BCD";
ta['ng'] = "\u0B99\u0BCD";
ta['nj'] = "\u0B9E\u0BCD";
ta['th'] = "\u0BA4\u0BCD";
ta['sh'] = "\u0BB7\u0BCD";
ta['k'] = "\u0B95\u0BCD";
ta['g'] = "\u0B95\u0BCD";
ta['c'] = "\u0B9A\u0BCD";
ta['s'] = "\u0B9A\u0BCD";
ta['t'] = "\u0B9F\u0BCD";
ta['d'] = "\u0B9F\u0BCD";
ta['N'] = "\u0BA3\u0BCD";
ta[' n'] = " \u0BA8\u0BCD";
ta['^n'] = "\u0BA8\u0BCD";
ta['\nn'] = "\n\u0BA8\u0BCD";
ta['w'] = "\u0BA8\u0BCD";
ta['p'] = "\u0BAA\u0BCD";
ta['b'] = "\u0BAA\u0BCD";
ta['m'] = "\u0BAE\u0BCD";
ta['y'] = "\u0BAF\u0BCD";
ta['r'] = "\u0BB0\u0BCD";
ta['l'] = "\u0BB2\u0BCD";
ta['v'] = "\u0BB5\u0BCD";
ta['R'] = "\u0BB1\u0BCD";
ta['L'] = "\u0BB3\u0BCD";
ta['z'] = "\u0BB4\u0BCD";
ta['n'] = "\u0BA9\u0BCD";
ta['S'] = "\u0BB8\u0BCD";
ta['h'] = "\u0BB9\u0BCD";
ta['j'] = "\u0B9C\u0BCD";
ta['x'] = "\u0B95\u0BCD\u0BB7\u0BCD";
//adjVows Small
ta['\u0BCDa'] = "\u200C";
ta['\u0BCDi'] = "\u0BBF";
ta['\u0BCDu'] = "\u0BC1";
ta['\u0BCDe'] = "\u0BC6";
ta['\u0BCDo'] = "\u0BCA";
ta['\u200Ci'] = "\u0BC8";
ta['\u200Cu'] = "\u0BCC";
//adjVows Big
ta['\u200Ca'] = "\u0BBE";
ta['\u0BBFi'] = "\u0BC0";
ta['\u0BC1u'] = "\u0BC2";
ta['\u0BC6e'] = "\u0BC7";
ta['\u0BCAo'] = "\u0BCB";
ta['\u0BCDA'] = "\u0BBE";
ta['\u0BCDI'] = "\u0BC0";
ta['\u0BCDU'] = "\u0BC2";
ta['\u0BCDE'] = "\u0BC7";
ta['\u0BCDO'] = "\u0BCB";
//Vows
ta['-'] = "\u200D";
ta['\u0B85i'] = "\u0B90";
ta['\u0B85u'] = "\u0B94";
ta['ai'] = "\u0B90";
ta['au'] = "\u0B94";
ta['\u0B85a'] = "\u0B86";
ta['\u0B87i'] = "\u0B88";
ta['\u0B89u'] = "\u0B8A";
ta['\u0B8Ee'] = "\u0B8F";
ta['\u0B92o'] = "\u0B93";
ta['a'] = "\u0B85";
ta['A'] = "\u0B86";
ta['i'] = "\u0B87";
ta['I'] = "\u0B88";
ta['u'] = "\u0B89";
ta['U'] = "\u0B8A";
ta['e'] = "\u0B8E";
ta['E'] = "\u0B8F";
ta['o'] = "\u0B92";
ta['O'] = "\u0B93";
ta['q'] = "\u0B83";
//Nums
ta['\u0BF10'] = "\u0BF2";
ta['\u0BF00'] = "\u0BF1";
ta['\u0BE70'] = "\u0BF0";
ta['\u200D1'] = "\u0BE7";
ta['\u200D2'] = "\u0BE8";
ta['\u200D3'] = "\u0BE9";
ta['\u200D4'] = "\u0BEA";
ta['\u200D5'] = "\u0BEB";
ta['\u200D6'] = "\u0BEC";
ta['\u200D7'] = "\u0BED";
ta['\u200D8'] = "\u0BEE";
ta['\u200D9'] = "\u0BEF";
ta['\u200D0'] = "0";
ta['(.+)\u200C(.+)'] = "$1$2";

vm.getCursorPosition = function(textarea)
{
  var txt = textarea.value;
  var len = txt.length;
  var erg = txt.split("\n");
  var pos = -1;
  if(typeof document.selection != "undefined")
  { // FOR MSIE
  range_sel = document.selection.createRange();
  range_obj = textarea.createTextRange();
  range_obj.moveToBookmark(range_sel.getBookmark());
  range_obj.moveEnd('character',textarea.value.length);
  pos = len - range_obj.text.length;
  }
  else if(typeof textarea.selectionStart != "undefined")
  { // FOR MOZILLA
  pos = textarea.selectionStart;
  }
  if(pos != -1)
  {
    for(var ind = 0;ind<erg.length;ind++)
    {
      len = erg[ind].length + 1;
      if(pos < len)
        break;
      pos -= len;
    }
    ind++; pos++;
    return [ind, pos]; // ind = LINE, pos = COLUMN
  }
}
 vm.altflag = false;
  vm.toggleKBMode = function(e,obj)
  {
    var key = e.keyCode;
    if(key==18){
      vm.altflag = true;
    }
    if (vm.altflag == true & key == 49)
    {
      if(kbmode != "english")
      {
        pkbmode = kbmode;
        kbmode = "english";
      }
      else
      {
        kbmode = pkbmode;
        pkbmode = "english";
      }
    } 
  }


    vm.setRegionalLanguage = function($event,numchar){        
      var Key = $event.keyCode;
      var Char = String.fromCharCode(Key);
      var myField = $event.target;
      if(typeof numchar == "undefined")
        numchar = 4;

      if( myField.selectionStart >= 0)
      {
        if(vm.isSplKey(Key) || $event.ctrlKey )
          return true;
        var startPos = myField.selectionStart;
        var endPos = myField.selectionEnd;
        var txtTop = myField.scrollTop;      
        var prevChar;  
        var prevStr;
        if(myField.value.length == 0)
        {
            prevChar = "";
            myField.value = vm.getLang(prevChar,Char, startPos)            
        }
        else
        {            
            prevChar = myField.value.substring(startPos - 1,startPos);
            prevStr =  myField.value.substring(0,startPos - 1);
            if(prevChar == chnbin)
            {
              prevChar = myField.value.substring(startPos - 2,startPos);
              prevStr =  myField.value.substring(0,startPos - 2);
            }
            var cpos = vm.getCursorPosition(myField);
            if(cpos[1] >= numchar)
            {
              prevChar = myField.value.substring(startPos - numchar,startPos);
              prevStr =  myField.value.substring(0,startPos - numchar);
            }
            myField.value = prevStr + vm.getLang(prevChar,Char, myField.selectionStart)
                 + myField.value.substring(endPos, myField.value.length);
        }

        myField.selectionStart = sPos ;
        myField.selectionEnd = sPos;
        if((myField.scrollHeight+4)+"px" != myField.style.height)
          myField.scrollTop = txtTop;        
        $event.stopPropagation();
        $event.preventDefault();  
        vm.postData.regional_name = myField.value;     
      }      
    }


    vm.getLang = function(prv, txt, sP)
    {
      sPos = sP;
      var retTxt;
      if(kbmode == "english")
      {
        retTxt = prv+txt;
        sPos ++;
      }
      else if(kbmode == "typewriter")
      {
        if(prv == ugar && mapLang(txt,sP,"tw") == uugar)
          retTxt = mapLang(prv+txt,sP,"tw");
        else
          retTxt = prv+mapLang(txt,sP,"tw");
      }
      else
      {
        if(pkbmode == "english")
        {
         var retTxt = prv+vm.mapLang(txt);
         pkbmode = "roman";
        }
        else
          retTxt = vm.mapLang(prv+txt);
      }        
      return retTxt;
    }

    vm.isSplKey = function(keynum)
    {
        var retVal = false;
        for(var i in SplKeys)
        {
            if(keynum == SplKeys[i])
            retVal = true;
        }
        return retVal;
    }



    //Registration Form Submit
    vm.doSave = function(){
        if(vm.formValidation())
        {
            vm.doFormat();
            
            blockUI.start();

            var post_data = vm.postData;// vm.formPostData();  //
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
        
        if(vm.postData.id == 0 && vm.continuous_add_page == undefined) // 0 =>  Sale created here so we leave it window after add the record. 
        {
          if(vm.continuous_add == 1)
          {
            vm.isContinuousAdd = true;

            vm.postData.name = "";
            vm.postData.regional_name = ""; 
            vm.postData.account_type = undefined;
            vm.postData.opening_value = ""; 
            vm.postData.group = undefined;
            vm.postData.bill_group = undefined;
            vm.postData.address1 = "";
            vm.postData.address2 = "";
            vm.postData.place = "";
            vm.postData.phone_no = "";
            vm.postData.gst_no = "";
            vm.doFormat();
          }
          else
          {
            $uibModalInstance.close(response);
          }
        }
        else
        {
          $uibModalInstance.close(response);

        }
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

    vm.doFormat = function () {
        var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.opening_value));
        vm.postData.opening_value =  formatValue.toFixed(2);
    }    

}]);

app.controller('ledgerModalListCtrl', ["$rootScope", "$scope", "$state", "$uibModalInstance", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "formParams", "blockUI", function ($rootScope, $scope, $state, $uibModalInstance, $window, $filter, $timeout, crudService, helperService, windowService, modalService, formParams, blockUI) {
  var vm = this;
  vm.route = "ledger";

  vm.formParams = formParams;

  //This function is help to show the total no of records per page
  vm.NumberOfRows = 8;//windowService.rowLimitTo();

  vm.tableHeight = (vm.NumberOfRows*40)+11;

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'ledgers.name', type:'str', name:'Name'},
    {id:2, field:'ledgers.phone_no', type:'str', name:'Phone No'},
  ];  

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;
      vm.searchFlag = 0;

      if(vm.formParams.customer_name != undefined)
      {
        vm.search = vm.formParams.customer_name;
      }
      else
      {
        vm.search = "";  
      }
      
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];

      vm.fillEmptyRecords();
  }
    vm.fillEmptyRecords = function()
    {
        if(vm.NumberOfRows > vm.rsList.length){
            var diff = vm.NumberOfRows - vm.rsList.length;
            for(var i=0;i<diff;i++) {
              vm.rsList.push({'id':-1,'setActive':false});
            }            
        }
    }

  vm.initDefaultValues();

  vm.formPostData = function(){
      var post_data = {  //prepare payload for request
          'searchField' : vm.searchList.field,
          'dataType' : vm.searchList.type,
          'search' : vm.search,
          'is_search' : vm.searchFlag,
          'CurrentPageNumber':vm.CurrentPageNumber,
          'PageSize':vm.NumberOfRows,
          'formParams': vm.formParams,
          'modal_popup': true
      }
      return post_data;
  }

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.getData = function() {
    var post_data = vm.formPostData();
    //alert(JSON.stringify(post_data));
    crudService.GetData(vm.route+'_list', post_data, listSuccessCallBack, listErrorCallBack);
  }
  vm.getData();

  function listSuccessCallBack(response, status)
  {
    vm.rsList         = response.index;  
    vm.rsTotal        = response.totalValues;
    vm.totalRecords   = response.totalRows;

    //Set Row First  Record as a default selected
    if(vm.rsList.length>0)
    {
      vm.setSelectedRow(vm.rsList[0]);
    }else{
        vm.idSelectedRow = undefined;
        vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
    }

    if(vm.NumberOfRows > vm.rsList.length){
        var diff = vm.NumberOfRows - vm.rsList.length;
        for(var i=0;i<diff;i++) {
          vm.rsList.push({'id':-1,'setActive':false});
        }            
    }
    
    if(response.totalRows == 1 && vm.formParams.customer_name != undefined)
    { 
      vm.rsList         = response.index;  
      vm.doOk();
    }
    blockUI.stop();
  }

  function listErrorCallBack()
  {
    blockUI.stop();
    alert("list error call back");
  }

  vm.pageChanged = function()
  {
      vm.init();
  }


    //*** Search & Refresh Related Code Start Here
    //This method uses for search validation
    vm.searchValidation = function(){
        if(!vm.search){
            var params = {"text":"Please enter your search criteria."};

            //This is toaster error message from modal service.
            modalService.errorMessage(params);

            angular.element('#txtSearch').focus();
            return false
        }

        return true;
    }

    vm.doSearch = function(){
        if(vm.searchValidation())
        {
            blockUI.start();
            
            vm.CurrentPageNumber = 1;
            vm.searchFlag = 1;

            vm.getData();
        }   
    }

    vm.doRefresh = function(){
        vm.initDefaultValues();

        vm.init();
    }

    //*** Form Table Related Code Start Here
    vm.setSelectedRow = function(record){
        vm.idSelectedRow = record.id;
        vm.selectedRecord = record;
    }

    vm.checkActionCanDo = function(){
        if(vm.idSelectedRow == undefined || vm.idSelectedRow == -1){
            return false;
        }
        return true;
    }

    vm.doOk = function(){
        if(vm.checkActionCanDo())
        {
          $uibModalInstance.close(vm.selectedRecord);
        }
    }

    vm.doCancel = function(){
      $uibModalInstance.dismiss();
    }

    vm.doDelete = function(){
        if(vm.checkActionCanDo())
        {
            var params = "";

            params = {"url":"common/delete.html", 
                      "controller":"recordDeleteCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.LEDGER'),
                                   }
                     };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.doArchive = function(){
        if(vm.checkActionCanDo())
        {
            var params = "";

            params = {"url":"common/archive.html", 
                      "controller":"recordArchiveCtrl", 
                      "formParams":{"id":vm.idSelectedRow, 
                                    "is_archive":vm.selectedRecord.is_archive,
                                    "route":vm.route,
                                    "formHeading":$filter('translate')('form.module.common.LEDGER'),
                                   }
                    };

            modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
        }
    }

    vm.returnSaveCompleted = function () {
        vm.init();
    }

    vm.returnSaveError = function () {
        
    }
    //*** Index Form Actions Method End Here
}]);
