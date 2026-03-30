  app.directive('fileModel', ['$parse', function ($parse) {
    return {
      restrict: 'A',
      link: function(scope, element, attrs) {
        var model = $parse(attrs.fileModel);
        var modelSetter = model.assign;
        
        element.bind('change', function(){
          scope.$apply(function(){
            modelSetter(scope, element[0].files[0]);
          });
        });
      }
    };

  }]); 
  
app.directive('autoFocus', function($timeout) {
    return {
        restrict: 'AC',
        link: function(_scope, _element) {
            $timeout(function(){
                _element[0].focus();
            }, 0);
        }
    };
});


app.directive('focus1',
	function($timeout) {
		return {
			scope : {
				trigger : '@focus'
			},
			link : function(scope, element) {
				scope.$watch('trigger', function(value) {
					if (value === "true") {
						$timeout(function() {
							element[0].focus();
						});
					}
				});
			}
		};
	}
); 

app.directive('focus', function($timeout, $parse) {
    return {
      restrict: 'A',
      link: function(scope, element, attrs) {
          scope.$watch(attrs.focus, function(newValue, oldValue) {
              if (newValue) { element[0].focus(); }
          });
          element.bind("blur", function(e) {
              $timeout(function() {
                  scope.$apply(attrs.focus + "=false"); 
              }, 0);
          });
          element.bind("focus", function(e) {
              $timeout(function() {
                  scope.$apply(attrs.focus + "=true");
              }, 0);
          })
      }
    }
  });

// Code goes here

 app.directive('findHeightDirective', function($timeout) {
    return {
        restrict: 'A',
        link: function(scope, element) {
            scope.height = element.prop('offsetHeight');
            scope.width = element.prop('offsetWidth');
        }
    };
  });

app.directive('selectOnClick', ['$window', function ($window) {
    return {
        restrict: 'A',
        link: function (scope, element, attrs) {
            element.on('click', function () {
                if (!$window.getSelection().toString()) {
                    // Required for mobile Safari
                    this.setSelectionRange(0, this.value.length)
                }
            });
        }
    };
}]);

app.directive('validNumberDecimal0', function() {
      return {
        require: '?ngModel',
        link: function(scope, element, attrs, ngModelCtrl) {
          if(!ngModelCtrl) {
            return; 
          }

          ngModelCtrl.$parsers.push(function(val) {
            if (angular.isUndefined(val)) {
                var val = '';
            }
            var clean = val.replace(/[^0-9\.]/g, '');
            var decimalCheck = clean.split('.');

            if(!angular.isUndefined(decimalCheck[1])) {
                decimalCheck[1] = decimalCheck[1].slice(0,2);
                clean =decimalCheck[0];// + '.' + decimalCheck[1];
            }

            if (val !== clean) {
              ngModelCtrl.$setViewValue(clean);
              ngModelCtrl.$render();
            }
            return clean;
          });

          element.bind('keypress', function(event) {
            if(event.keyCode === 32) {
              event.preventDefault();
            }
          });
        }
      };
    });

 app.directive('validNumberDecimal2', function() {
      return {
        require: '?ngModel',
        link: function(scope, element, attrs, ngModelCtrl) {
          if(!ngModelCtrl) {
            return; 
          }

          ngModelCtrl.$parsers.push(function(val) {
            if (angular.isUndefined(val)) {
                var val = '';
            }
            var clean = val.replace(/[^0-9\.]/g, '');
            var decimalCheck = clean.split('.');

            if(!angular.isUndefined(decimalCheck[1])) {
                decimalCheck[1] = decimalCheck[1].slice(0,2);
                clean =decimalCheck[0] + '.' + decimalCheck[1];
            }

            if (val !== clean) {
              ngModelCtrl.$setViewValue(clean);
              ngModelCtrl.$render();
            }
            return clean;
          });

          element.bind('keypress', function(event) {
            if(event.keyCode === 32) {
              event.preventDefault();
            }
          });
        }
      };
    });

 app.directive('validNumberDecimal1', function() {
      return {
        require: '?ngModel',
        link: function(scope, element, attrs, ngModelCtrl) {
          if(!ngModelCtrl) {
            return; 
          }

          ngModelCtrl.$parsers.push(function(val) {
            if (angular.isUndefined(val)) {
                var val = '';
            }
            var clean = val.replace(/[^0-9\.]/g, '');
            var decimalCheck = clean.split('.');

            if(!angular.isUndefined(decimalCheck[1])) {
                decimalCheck[1] = decimalCheck[1].slice(0,1);
                clean =decimalCheck[0] + '.' + decimalCheck[1];
            }

            if (val !== clean) {
              ngModelCtrl.$setViewValue(clean);
              ngModelCtrl.$render();
            }
            return clean;
          });

          element.bind('keypress', function(event) {
            if(event.keyCode === 32) {
              event.preventDefault();
            }
          });
        }
      };
    });

 app.directive('validNumberDecimal3', function() {
      return {
        require: '?ngModel',
        link: function(scope, element, attrs, ngModelCtrl) {
          if(!ngModelCtrl) {
            return; 
          }

          ngModelCtrl.$parsers.push(function(val) {
            if (angular.isUndefined(val)) {
                var val = '';
            }
            var clean = val.replace(/[^0-9\.]/g, '');
            var decimalCheck = clean.split('.');

            if(!angular.isUndefined(decimalCheck[1])) {
                decimalCheck[1] = decimalCheck[1].slice(0,3);
                clean =decimalCheck[0] + '.' + decimalCheck[1];
            }

            if (val !== clean) {
              ngModelCtrl.$setViewValue(clean);
              ngModelCtrl.$render();
            }
            return clean;
          });

          element.bind('keypress', function(event) {
            if(event.keyCode === 32) {
              event.preventDefault();
            }
          });
        }
      };
    });

  app.directive('fileModel', ['$parse', function ($parse) {
    return {
      restrict: 'A',
      link: function(scope, element, attrs) {
        var model = $parse(attrs.fileModel);
        var modelSetter = model.assign;
        
        element.bind('change', function(){
          scope.$apply(function(){
            modelSetter(scope, element[0].files[0]);
          });
        });
      }
    };

  }]); 

app.directive('scrollToTop', function(){
    return {
        restrict: 'A',
        scope: {
            trigger: '=scrollToTop'
        },
        link: function postLink(scope, elem) {
            scope.$watch('trigger', function() {
                elem[0].scrollTop = 0;
            });
        }
    };
});

  //I copied from the below src
  //http://stackoverflow.com/questions/32199846/using-tooltipster-jquery-plugin-in-angular-js
  app.directive('kmmToolTip', [function() {
        return {
            restrict: 'A',
            link: function(scope, element, attrs) {
                var position = attrs.tooltipPosition ? attrs.tooltipPosition : 'top';
                var maxWidth = attrs.tooltipMaxWidth ? attrs.tooltipMaxWidth : null;

                element.tooltipster({
                    multiple: false,
                    theme:'tooltipster-noir',
                    content: angular.element('<div>' + attrs.tooltipContent + '</div>'),
                });
            }
        }
    }]);  
	

 /* app.directive('title', ["$timeout", function ($timeout) {
    function isStr(s, bDisallowNullString) {
        return (
            (typeof s == 'string' || s instanceof String) &&
            (!bDisallowNullString || s !== '')
        ) ? true : false;
    }

    function isFn(f) {
        return (Object.prototype.toString.call(f) === '[object Function]') ? true : false;
    }

    function makeObj(o) {
        return (o && o === Object(o) && !isFn(o) ? o : {});
    }

    return {
        restrict: 'A',
        link: function ($scope, $element, $attrs) {
            var oOptions = makeObj($scope.$eval($attrs.titleOptions)),
                bTitleIsSelector = (oOptions.selector === true),
                b$evalTitle = true
            ;

            //# Configure the .tooltipster for the $element
            $element.tooltipster(jQuery.extend({
                //# Hook the .functionBefore to reset the .content based on the latest data from Angular
                functionBefore: function(origin, continueTooltip) {
                    var sContent = $attrs.title;

                    //# If a .selector was passed (either in the .title or in .selector), set the sContent to its .html 
                    if (bTitleIsSelector || isStr(oOptions.selector, true)) {
                        sContent = jQuery(bTitleIsSelector ? sContent : oOptions.selector).html();
                    }
                    //# Else if we can b$evalTitle
                    else if (b$evalTitle) {
                        try {
                            sContent = $scope.$eval(sContent);
                        } catch (e) {
                            b$evalTitle = false;
                            //console.log("$eval Error: ", $element, sContent, e);
                        }
                    }

                    //# Clear the [title] so the browser doesn't pop up the element
                    $timeout(function() {
                        $element.attr("title", "");
                    });

                    //# Update the sContent, .continueTooltip'ing if there is sContent to display
                    origin.tooltipster('content', (oOptions.contentAsHTML ? jQuery(sContent) : sContent));
                    sContent && continueTooltip();
                }
            }, oOptions));
        }
    };
}]);
*/
	app.directive('kmToolTip', [function() {
        return {
            restrict: 'A',
            link: function(scope, element, attrs) {
                var position = attrs.tooltipPosition ? attrs.tooltipPosition : 'top';
                var maxWidth = attrs.tooltipMaxWidth ? attrs.tooltipMaxWidth : null;

                element.tooltipster({
                    multiple: true,
                    //theme:'tooltipster-noir',
                    content: angular.element('<div>' + attrs.tooltipContent + '</div>'),
                });
            }
        }
    }]);  
  	
      app.directive('datepickerLocaldate', ['$parse', function ($parse) {
        var directive = {
            restrict: 'A',
            require: ['ngModel'],
            link: link
        };
        return directive;

        function link(scope, element, attr, ctrls) {
            var ngModelController = ctrls[0];

            // called with a JavaScript Date object when picked from the datepicker
            ngModelController.$parsers.push(function (viewValue) {
              // var json = JSON.stringify(viewValue);
              // console.log(json);  // "2014-01-01T23:28:56.782Z" 
              // var dateValue = JSON.parse(json);  
              // var viewValue = new Date(dateValue);

                // undo the timezone adjustment we did during the formatting
                //Vinoth added 27-07-2016. for check when the value is empty.
                if(viewValue == null)
                {
                  return undefined;
                }
                viewValue.setMinutes(viewValue.getMinutes() - viewValue.getTimezoneOffset());
              // we just want a local date in ISO format
              //return viewValue.toISOString().substring(0, 10);
              return viewValue;
            });

            // called with a 'yyyy-mm-dd' string to format
            ngModelController.$formatters.push(function (modelValue) {
                if (!modelValue) {
                    return undefined;
                }
                //Vinoth below code comment and add below code.
                var json = JSON.stringify(modelValue);
                var dateValue = JSON.parse(json);  
                var viewValue = new Date(dateValue);
                // undo the timezone adjustment we did during the formatting
                viewValue.setMinutes(viewValue.getMinutes() + viewValue.getTimezoneOffset());

                // we just want a local date in ISO format
                //return viewValue.toISOString().substring(0, 10);
                return viewValue;

                // // date constructor will apply timezone deviations from UTC (i.e. if locale is behind UTC 'dt' will be one day behind)
                // var dt = new Date(modelValue);
                // // 'undo' the timezone offset again (so we end up on the original date again)
                // dt.setMinutes(dt.getMinutes() + dt.getTimezoneOffset());
                // return dt;
            });
        }
    }]);


app.directive('enter',function(){
 
    return function(scope,element,attrs){
      element.bind("keydown keypress",function(event){
        if(event.which===39){
          event.preventDefault();
          var fields=$(this).parents('form:eq(0),body').find('input[type=text]');
  
          var index=fields.index(this);
          if(index> -1&&(index+1)<fields.length)
            fields.eq(index+1).focus();
        }
      });
    };
  });

  //<a href="#" sb-apa-tooltip tooltip-content="hello<br>my friend" tooltip-position="left" tooltip-max-width="400">
  //<a href="#" sb-apa-tooltip tooltip-content="Items Browser">

 // angular
 //        .module('apa-tooltip-directive', [])
 //        .directive('sbApaTooltip', [function() {
 //        return {
 //            restrict: 'A',
 //            link: function(scope, element, attrs) {
 //                var position = attrs.tooltipPosition ? attrs.tooltipPosition : 'top';
 //                var maxWidth = attrs.tooltipMaxWidth ? attrs.tooltipMaxWidth : null;

 //                element.tooltipster({
 //                    position: position,
 //                    content: angular.element('<div>' + attrs.tooltipContent + '</div>'),
 //                    maxWidth: maxWidth
 //                });
 //            }
 //        }
 //    }]);  