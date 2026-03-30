<?php

namespace App\Http\Controllers\DefaultList;

use Illuminate\Http\Request;

use File;
use DB;
use URL;
use Session;
use Config;
use Validator;
use Response;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\DefaultList\DefaultListRepository;

class DefaultListController extends Controller
{
    protected $repository;
    public function __construct(DefaultListRepository $repository)
    {
        $this->repository       = $repository;
    }

    public function doInitialPage()
    {        
        return File::get(public_path() . '/index.html');
    }

    public function getTenantDetails()
    {
        return Session::get("db_name");
    }

    public function getNoop()
    {
        return response()->json(['status' => 1], 200);
    }    
}