<?php

// uncomment the following to define a path alias
// Yii::setPathOfAlias('local','path/to/local-folder');

// This is the main Web application configuration. Any writable
// CWebApplication properties can be configured here.
return array(
	'basePath'=>dirname(__FILE__).DIRECTORY_SEPARATOR.'..',
    'name' => 'HR Management API',

    'defaultController' => 'auth',

	// preloading 'log' component
	'preload'=>array('log'),

	// autoloading model and component classes
    'import' => array(
        'application.models.*',
        'application.components.*',   // ← this loads ApiController
        'application.controllers.*',
    ),


	'modules'=>array(
		// uncomment the following to enable the Gii tool
		/*
		'gii'=>array(
			'class'=>'system.gii.GiiModule',
			'password'=>'Enter Your Password Here',
			// If removed, Gii defaults to localhost only. Edit carefully to taste.
			'ipFilters'=>array('127.0.0.1','::1'),
		),
		*/
        'gii'=>array(
            'class'=>'system.gii.GiiModule',
            'password'=>'1234',
            // If removed, Gii defaults to localhost only. Edit carefully to taste.
            'ipFilters'=>array('127.0.0.1','::1'),
        ),
	),

	// application components
	'components'=>array(


        'urlManager' => array(
            'urlFormat'      => 'path',
            'showScriptName' => true,
            'rules'          => array(
                '<controller:\w+>/<action:\w+>'         => '<controller>/<action>',
                '<controller:\w+>/<action:\w+>/<id:\d+>' => '<controller>/<action>',
            ),
        ),

        'request' => array(
            'enableCsrfValidation' => false,
            'enableCookieValidation' => true,
        ),

		// uncomment the following to enable URLs in path-format
		/*
		'urlManager'=>array(
			'urlFormat'=>'path',
			'rules'=>array(
				'<controller:\w+>/<id:\d+>'=>'<controller>/view',
				'<controller:\w+>/<action:\w+>/<id:\d+>'=>'<controller>/<action>',
				'<controller:\w+>/<action:\w+>'=>'<controller>/<action>',
			),
		),
		*/

		// database settings are configured in database.php
		'db'=>require(dirname(__FILE__).'/database.php'),

        'errorHandler' => array(
            'errorAction' => 'site/error',
        ),

		'log'=>array(
			'class'=>'CLogRouter',
			'routes'=>array(
				array(
					'class'=>'CFileLogRoute',
					'levels'=>'error, warning',
				),
				// uncomment the following to show log messages on web pages
				/*
				array(
					'class'=>'CWebLogRoute',
				),
				*/
			),
		),

	),


	// application-level parameters that can be accessed
	// using Yii::app()->params['paramName']
    'params' => array(
        'adminEmail'     => 'admin@example.com',
        'frontendUrl'    => 'http://localhost:3000',
        'internalApiKey' => 'hr_internal_key_2024',
    ),
);
