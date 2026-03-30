'use strict';
app.factory('crudService', ['$timeout', '$filter', '$q', '$http', "$auth", "$state", "$uibModalStack",
function($timeout, $filter, $q, $http, $auth, $state, $uibModalStack){
    var service = {};

        var service = {};

        service.GetSignIn = GetSignIn;
        service.GetData = GetData;
        service.GetDataWithFile = GetDataWithFile;
        service.GetAll = GetAll;
        service.GetById = GetById;
        service.GetByUsername = GetByUsername;
        service.Create = Create;
        service.Update = Update;
        service.Delete = Delete;

        return service;

        function GetSignIn(route, data, successFunction, errorFunction)
        {
            var deferred = $q.defer();

            // simulate api call with $timeout
            $timeout(function () {
                $auth.login(data).then(function  (response, status, headers, config) {
                    deferred.resolve(successFunction(response, status));
                })
                .catch(function(response) {
                    deferred.reject(errorFunction(response, status));
                });
            }, 0);

            return deferred.promise;
        }

        function GetData(route, data, successFunction, errorFunction)
        {
            if(!isAuthenticated())
            {
                //alert('Your token is expired. please login again or contact administrator.');
                $state.go('login.signin');
            }
            var deferred = $q.defer();

            // simulate api call with $timeout
            $timeout(function () {
                $http.post('api/'+route, data).then(function onSuccess(response) {
                    deferred.resolve(successFunction(response.data, response.status));
                }).catch(function onError(response) {
                    console.log(response);
                    if(response.status == 401)
                    {
                        //alert('Your token is expired. please login again or contact administrator.');
                        $uibModalStack.dismissAll();
                        $state.go('login.signin',{}, { reload: true });
                        deferred.resolve(successFunction(response.data, response.status));
                    } else {
                        deferred.resolve(errorFunction(response.data, response.status));
                        //deferred.reject(errorFunction(response.data));
                    }                    
                });
            }, 0);

            return deferred.promise;
        }

        function GetDataWithFile(route, file, data, successFunction, errorFunction)
        {
            if(!isAuthenticated())
            {
               // alert('Your token is expired. please login again or contact administrator.');
                $uibModalStack.dismissAll();
                $state.go('login.signin');
            }

            var deferred = $q.defer();

            var fd = new FormData();

            for (var i in file) {
                fd.append('file_'+i, file[i]);
            }

            fd.append('file_count', file.length);

            fd.append('postData', JSON.stringify(data));
            
            // simulate api call with $timeout
            $timeout(function () {
                $http.post('api/'+route, fd, {
                transformRequest: angular.identity,
                headers: {'Content-Type': undefined}
            }).then(function onSuccess(response) {
                    deferred.resolve(successFunction(response, status));
                }).catch(function onError(response) {
                    if(status == 401)
                    {
                        //alert('Your token is expired. please login again or contact administrator.');
                        $uibModalStack.dismissAll();
                        $state.go('login.signin',{}, { reload: true });
                        deferred.resolve(successFunction(response, status));
                    } else {
                        //if (response.IsAuthenicated == false) { window.location = "/index.html"; }
                        //showHttpStatusMessage (status, response, errorFunction);
                        deferred.reject(errorFunction(response, status));
                    }
                });
            }, 0);

            return deferred.promise;
        }

        function GetAll() {
            return $http.get('/api/users').then(handleSuccess, handleError('Error getting all users'));
        }
 
        function GetById(id) {
            return $http.get('/api/users/' + id).then(handleSuccess, handleError('Error getting user by id'));
        }
 
        function GetByUsername(username) {
            return $http.get('/api/users/' + username).then(handleSuccess, handleError('Error getting user by username'));
        }
 
        function Create(user) {
            return $http.post('/api/users', user).then(handleSuccess, handleError('Error creating user'));
        }
 
        function Update(user) {
            return $http.put('/api/users/' + user.id, user).then(handleSuccess, handleError('Error updating user'));
        }
 
        function Delete(id) {
            return $http.delete('/api/users/' + id).then(handleSuccess, handleError('Error deleting user'));
        }
    
        function isAuthenticated() {
            return $auth.isAuthenticated();
        };
        // private functions
 
        function handleSuccess(res) {
            return res.data;
        }
 
        function handleError(error) {
            return function () {
                return { success: false, message: error };
            };
        }
        
        // function GetAll() {
        //     var deferred = $q.defer();
        //     deferred.resolve(getUsers());
        //     return deferred.promise;
        // }

        // function GetById(id) {
        //     var deferred = $q.defer();
        //     var filtered = $filter('filter')(getUsers(), { id: id });
        //     var user = filtered.length ? filtered[0] : null;
        //     deferred.resolve(user);
        //     return deferred.promise;
        // }

        // function GetByUsername(username) {
        //     var deferred = $q.defer();
        //     var filtered = $filter('filter')(getUsers(), { username: username });
        //     var user = filtered.length ? filtered[0] : null;
        //     deferred.resolve(user);
        //     return deferred.promise;
        // }

        // function Create(user) {
        //     var deferred = $q.defer();

        //     // simulate api call with $timeout
        //     $timeout(function () {
        //         GetByUsername(user.username)
        //             .then(function (duplicateUser) {
        //                 if (duplicateUser !== null) {
        //                     deferred.resolve({ success: false, message: 'Username "' + user.username + '" is already taken' });
        //                 } else {
        //                     var users = getUsers();

        //                     // assign id
        //                     var lastUser = users[users.length - 1] || { id: 0 };
        //                     user.id = lastUser.id + 1;

        //                     // save to local storage
        //                     users.push(user);
        //                     setUsers(users);

        //                     deferred.resolve({ success: true });
        //                 }
        //             });
        //     }, 1000);

        //     return deferred.promise;
        // }

        // function Update(user) {
        //     var deferred = $q.defer();

        //     var users = getUsers();
        //     for (var i = 0; i < users.length; i++) {
        //         if (users[i].id === user.id) {
        //             users[i] = user;
        //             break;
        //         }
        //     }
        //     setUsers(users);
        //     deferred.resolve();

        //     return deferred.promise;
        // }

        // function Delete(id) {
        //     var deferred = $q.defer();

        //     var users = getUsers();
        //     for (var i = 0; i < users.length; i++) {
        //         var user = users[i];
        //         if (user.id === id) {
        //             users.splice(i, 1);
        //             break;
        //         }
        //     }
        //     setUsers(users);
        //     deferred.resolve();

        //     return deferred.promise;
        // }

        // // private functions

        // function getUsers() {
        //     if(!localStorage.users){
        //         localStorage.users = JSON.stringify([]);
        //     }

        //     return JSON.parse(localStorage.users);
        // }

        // function setUsers(users) {
        //     localStorage.users = JSON.stringify(users);
        // }

}]);


