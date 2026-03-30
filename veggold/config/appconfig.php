<?php

return [
    'constants' => array(
        'MASTER_DB' => 'veggold_master',
        'DB_CONN_DEFAULT' => 'mysql',
        'DB_CONN_TENANT' => 'tenant_db',
        'PRACTICE_FOLDER_NAME' => 'Practice_',
        'PREFIX_DB_NAME' => 'veggold_',
        'PREFIX_FOLDER_NAME' => 'veggold_',

        'TABLE_FOREIGN_KEY_ERROR_CODE' => '23000',
        'TABLE_FOREIGN_KEY_CONSTRAINT_MSG' => 'This record is referenced in other modules.',
    ),

    'session_time_to_logout' => 3600,
    
    'storage' => array(
    	's3' => array(
            'key'       		=> 'AKIAIPLOJBYI7F74TK3A',
            'secret'    		=> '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',
            'bucket'    		=> 'test2beta',
            'key-pair-id' 		=> 'APKAI3EDMUEV6234VIUQ',
            'private-key'		=> 'pk-APKAI3EDMUEV6234VIUQ.pem', //This file is stored in root directory
            'timeout' 			=> 2222, //2222=>37.50 min.
            'cloudfront-url' 	=> 'https://d32sgueyfdzijl.cloudfront.net'
    	)
    ),

    'conversion_server_local'       => 'http://192.168.1.220:81/',
    'conversion_server_production'  => 'https://api2.testddoc.net/',

	'rcube_mail_server' => array(
        'production' => "",
        'local' => "http://192.168.1.214:90/v3_rc_11/"
	),

    'CURRENCY' => array(
        'IN' => 128,
    ),
];