'use strict';
app.factory('dataService', ['$timeout', '$filter', "$state",
function($timeout, $filter,  $state){
    var service = {};

    service.setFormParams = setFormParams;
    service.getFormParams = getFormParams;

    return service;

    function setFormParams(formParams)
    {
        service = formParams;
    }

    function getFormParams()
    {
        return service;
    }
}]);