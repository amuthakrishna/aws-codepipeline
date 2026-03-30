<?php

namespace App\Http\Controllers\DayBook;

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
use App\Http\Controllers\DayBook\DayBookRepository;

class DayBookController extends Controller
{
    protected $repository;
    public function __construct(DayBookRepository $repository)
    {
        $this->repository       = $repository;
    }

    
    public function getTenantDetails()
    {
        return Session::get("db_name");
    }

     
}