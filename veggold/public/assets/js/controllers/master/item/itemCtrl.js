'use strict';
app.controller('itemCtrl', ["$rootScope", "$scope", "$state", "$uibModal", "$window", "$filter", "$timeout", "crudService", "helperService", "windowService", "modalService", "blockUI", function ($rootScope, $scope, $state, $uibModal, $window, $filter, $timeout, crudService, helperService, windowService, modalService, blockUI) {
  if(!helperService.GetIsAuthenticatedStatus()) return false;
  if(!helperService.isPageAvailable($state.current.name)) return false;
  
  var vm = this;
  vm.route = "item";

  //This function is help to show the total no of records per page
  vm.NumberOfRows = windowService.rowLimitTo();

  //This will keep the searchFlag 0/1 . 0 => reset or  page load. 1 => through search button click.
  vm.searchFlag = 0;
  vm.rsSearchByField = [
    {id:1, field:'items.name', type:'str', name:'Name'},
  ];  

  vm.initDefaultValues = function(){
      vm.rsList = [];

      vm.CurrentPageNumber = 1;
      vm.searchFlag = 0;

      vm.search = "";
      //Here we assign the default field value
      vm.searchList = vm.rsSearchByField[0];

      vm.rsList = helperService.fillEmptyRecords(vm.NumberOfRows, vm.rsList);
  }
    
  vm.initDefaultValues();

  vm.init = function() {
      blockUI.start();
      vm.getData();
  }

  vm.getData = function() {
    var post_data = helperService.formPostData(vm);

    crudService.GetData(vm.route+'_list', post_data, listSuccessCallBack, listErrorCallBack);
  }

  vm.getData();

  function listSuccessCallBack(response, status)
  {
    vm.rsList       = response.index;
    vm.totalRecords = response.totalRows;

    //Set Row First  Record as a default selected
    if(vm.rsList.length>0)
    {
      vm.setSelectedRow(vm.rsList[0]);
    }else{
        vm.idSelectedRow = undefined;
        vm.ArchiveName = 'Archive';
    }

    vm.rsList = helperService.fillEmptyRecords(vm.NumberOfRows, vm.rsList);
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

    vm.doSearch = function(){
        if(helperService.searchValidation(vm))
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

      if(vm.selectedRecord.is_archive == 0){
          vm.ArchiveName = 'Archive';//$filter('translate')('form_buttons.ARCHIVE');
      }else{
          vm.ArchiveName = 'Un-Archive';//$filter('translate')('form_buttons.UN-ARCHIVE');
      }
    }

    //*** Index Form Actions Method Start Here
    vm.resolveParams = function (id){
        var params = {"url":"master/item/page.html", "controller":"itemAddEditCtrl", "formParams":{"id": id, "button" : vm.button}};

        modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
    }

    vm.doCreate = function(){
        vm.button = true;
        vm.resolveParams(0);
    }

    vm.doEdit = function(fromAction){
      vm.button = (fromAction === 1) ? true : false;
      if(helperService.checkActionCanDo(vm))
      {
          vm.resolveParams(vm.idSelectedRow);
      }
    }

    vm.doDelete = function()
    {
      if(helperService.checkActionCanDo(vm))
      {
          var params = helperService.deleteParams(vm, vm.route);
          //modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
      }
    }

    vm.doArchive = function(){
      if(helperService.checkActionCanDo(vm))
      {
          var params = helperService.archiveParams(vm, vm.route);
          ///modalService.windowNormal("", params, vm.returnSaveCompleted, vm.returnSaveError);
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

    vm.returnSaveCompleted = function () {
      vm.init();
    }

    vm.returnSaveError = function () {
        
    }
    //*** Index Form Actions Method End Here
}]);

app.controller('itemAddEditCtrl', ['$rootScope', '$scope', '$state', '$uibModal', '$uibModalInstance', "crudService", "modalService", "helperService", "toaster", "$window", "$timeout", "$filter", "formParams", "blockUI", 
function($rootScope, $scope, $state, $uibModal, $uibModalInstance, crudService, modalService, helperService, toaster, $window, $timeout, $filter, formParams, blockUI)
{
  var vm = this;
  vm.route = "item";

  vm.postData = {};

  vm.button = (formParams.button == undefined) ? true : formParams.button;

  /*vm.units =  [ {id: 1, name: 'Kgs'}, 
                {id: 2, name: 'Nos'}  
              ];*/

  vm.continuous_add_page = formParams.continuous_add;

  var SplKeys = new Array();
  var kbmode = "roman";
  var pkbmode = "roman";

  SplKeys["ZR"] = 0;
  SplKeys["BS"] = 8;
  SplKeys["CR"] = 13;

  var sPos = 0;
              
  vm.initValues = function(){
      vm.default = 0;

      //This fields are hidden to store values.
      vm.postData.id          = formParams.id;

      vm.formTitle = ((vm.postData.id == 0) ? "Add " : "Edit") + " Item";

      if(vm.button == false)
      {
        vm.formTitle = "View Item";
      }
  }

  vm.init = function() {
      blockUI.start();

      vm.initValues();

      var post_data = {"id":vm.postData.id};

      crudService.GetData(vm.route+'_data', post_data, vm.dataSuccessCallBack, vm.dataErrorCallBack);
  }

  vm.dataSuccessCallBack = function(response, status){
      vm.item_groups = response.item_groups;
      vm.units = response.units;

      vm.general_settings  = response.general_settings; //general setting value 

      if( vm.postData.id > 0 )
      {
        vm.postData = response.data;

        //vm.postData.unit      = $filter('filter')(vm.units, {id: response.data.unit}, true)[0];
        vm.postData.unit     = $filter('filter')(vm.units, {id: response.data.unit_id}, true)[0];
      } else{

        vm.postData.units              = helperService.getDefaultRecord(vm.units);

        vm.postData.unit     = $filter('filter')(vm.units, {id: vm.postData.units.id}, true)[0];

        vm.postData.standard_weight = 1;

        vm.continuous_add = response.general_settings.continuous_add;
      }

      //Check Form is Dirty or Not { Is any changes are done is form}
      vm.changedFormData = angular.copy(vm.postData);

      blockUI.stop();
  }

  vm.dataErrorCallBack = function(response, status){
      blockUI.stop();
  }

  vm.init();

  vm.doCancel = function(){
    if(helperService.isFormDirty(vm.changedFormData, vm.postData))
    {
      helperService.cancelValidation(vm);
    }else{
        vm.returnCancelYes();
    }
  }

  vm.returnCancelYes = function(){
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
        vm.errors = {};
      
        if(!vm.postData.regional_name) vm.errors.regional_name = 1;
        if(!vm.postData.name) vm.errors.name = 1;
        //if(vm.postData.unit == undefined) vm.errors.unit = 1;

        if(vm.postData.standard_weight ==1)
          if(!vm.postData.weight) vm.errors.weight = 1;

        var isErrorFound = Object.keys(vm.errors).length;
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
    vm.doSave = function()
    {
        if(vm.formValidation())
        {
            if(vm.postData.standard_weight ==1)
            {
              if(parseFloat(vm.postData.weight) == 0)
              {
                var params = {"text":"Weight should not be zero"};
                modalService.errorMessage(params);
                return false;
              }
            }

            blockUI.start();

            var post_data = vm.postData;
            crudService.GetData(vm.route+'_store', post_data, vm.storeSuccessCallBack, vm.storeErrorCallBack);
        }
    }

    vm.storeSuccessCallBack = function (response) 
    {
      /*helperService.storeSuccessCallBack(vm);
      
      $uibModalInstance.close(response);

      blockUI.stop();*/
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
          vm.postData.rate = "";
          vm.postData.check_half_or_full = 0;
          vm.postData.opening_qty = "";
          vm.postData.weight = 0.000;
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

    vm.storeErrorCallBack = function (response) 
    {
      helperService.errorSuccessCallBack(vm);

      helperService.showErrorMessages(response);
      
      blockUI.stop();
    }

   vm.doFormat = function () 
   {
      var formatValue = helperService.currencyToNumber($filter('number')(vm.postData.rate));
      vm.postData.rate =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.opening_qty));
      vm.postData.opening_qty =  formatValue.toFixed(2);

      formatValue = helperService.currencyToNumber($filter('number')(vm.postData.weight));
      vm.postData.weight =  formatValue.toFixed(3);
    }
    //*** Form Submission ==> END ***
}]);

