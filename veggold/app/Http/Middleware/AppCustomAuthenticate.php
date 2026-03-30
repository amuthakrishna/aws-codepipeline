<?php

namespace App\Http\Middleware;

use DB;
use JWT;
use Config;
use Session;

use Closure;
use Illuminate\Support\Facades\Auth;

class AppCustomAuthenticate
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = null)
    {

        if ($request->header('Authorization'))
        {
            $token = explode(' ', $request->header('Authorization'))[1];
            $payload = (array) JWT::decode($token, Config::get('app.jwt_secret'), array('HS256'));
            //$is_login = $this->checkUserLoginActivation();

            //Session out time we default add at login screen. 
            if ($payload['exp'] < time() || Session::get('session_out_time') < time())
            {
                //$this->userLoginProcessClose();
                 Session::flush();
                return response()->json(['message' => 'Token has expired'], 401);
            } else {
                if(Session::has('session_out_time'))
                {
                    //Session::put('session_out_time', (time() + 3600));
                    Session::put('session_out_time', (time() + Config::get('appconfig.session_time_to_logout')));
                } else {
                    Session::flush();
                    return response()->json(['message' => 'Token has expired'], 401);    
                }
            }

            // if (Session::get('session_out_time') < time())
            // {
            //     //$this->userLoginProcessClose();
            //     //return response()->json(['message' => 'Token has expired']);
            //     return response()->json(['message' => 'Please make sure your request has an Authorization header'], 401);
            // } else{ 
            //     Session::put('session_out_time', (time() + 60));
            // }

            //It's checked the DB connection is Master DB OR Tenant DB.
            //If the connection is MASTER DB then change the DB to tenant connection.
            if(DB::connection()->getDatabaseName() == Config::get('appconfig.constants.MASTER_DB'))
            {
                //I command it on 17-09-2016 morning. The Reason is I dont use below variable is below.
                //I already commented the variable used line.
                //$header_details = (json_encode(Request::header()));
                if(!Session::get('db_name')){//} || !Session::get('timezone')){
                    //$this->userLoginProcessClose();
                    return response()->json(['message' => "Token has expired"], 401);           
                    //return response()->json(['message' => "Token has expired". $header_details], 401);           
                }
                
                $db_name = Session::get('db_name');

                Config::set('database.connections.'.Config::get('appconfig.constants.DB_CONN_TENANT').'.database',$db_name);

                //Change Default Master DB to enant Based Process
                DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_TENANT'));
            }


            $request['user'] = $payload;

            return $next($request);
        }
        else
        {
            Session::flush();
            return response()->json(['message' => 'Please make sure your request has an Authorization header'], 401);
        }

        // if (Auth::guard($guard)->guest()) {
        //     if ($request->ajax() || $request->wantsJson()) {
        //         return response('Unauthorized.', 401);
        //     } else {
        //         return redirect()->guest('login');
        //     }
        // }

        // return $next($request);
    }
}
