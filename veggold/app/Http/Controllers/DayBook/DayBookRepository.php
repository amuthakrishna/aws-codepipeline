<?php

namespace App\Http\Controllers\DayBook;

use App;
use DB;
use URL;
use Response;
use Config;
use Session;
use Log;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\DayBook;
use App\Models\TenantDetail;


class DayBookRepository
{
    /**
     * Get all of the data for Select2 List Box or List Box.
     *
     * @param  int/string id ex: 1 or (1,2,3)
     * @return JSON response
     */

    public function dayBookDelete($transaction_name, $id)
    {
        $data       =  DayBook::where("transaction_name", $transaction_name)
                                ->where("transaction_id", $id)
                                ->delete();
    }

    public function dayBookAdd($data)
    {
            $rs       =  new DayBook;
            $rs->transaction_id = $data['transaction_id'];
            $rs->transaction_name = $data['transaction_name'];
            $rs->transaction_date = isset($data['date']) ? $data['date'] : null;
            $rs->from_ledger_id = $data['from_ledger_id'];
            $rs->to_ledger_id = $data['to_ledger_id'];
            $rs->ledger_id =  isset($data['ledger_id']) ? $data['ledger_id'] : null;
            $rs->cash_credit = $data['cash_credit'];
            $rs->cash_debit = $data['cash_debit'];
            
            $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;

            $rs->save();
    }

}