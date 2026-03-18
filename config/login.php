<?php

use siu\bootstrap;

return [

	/**
	 *  Clasico formulario de usuario y contraseña
	 */
	'form'   => [
		'activo'		=> true,
		'clase'			=> 'modelo\\autenticacion\\auth_form',
		'parametros'	=> []
	],

	/**
	 *  Utiliza un sp de onelogin php para conectarse a un idp externo (no provisto por SIU).
	 *  Para el mapeo de usuarios Se ofrece por defecto buscar id_persona, o nombre de usuario,
	 *  en base al primer componente del atributo 'saml_uid' ($atributos[$saml_uid][0]).
	 *  Es probable que en función de la configuración del idp se deba personalizar la opearcion.
	 */
	'saml'   => [
		'activo'	=>	false,
		'clase'		=> 'modelo\\autenticacion\\auth_saml',
		'parametros' => [
			'settings_file' => bootstrap::get_dir_instalacion() . '/saml/settings_example.php',
			'saml_uid' => 'uid',// 'urn:oid:0.9.2342.19200300.100.1.1', //se matchea con local_uid
			'local_uid' => 'usuario', //puede ser 'persona'
			'accesos' => [
				'enerc' => [
					'settings_file' => bootstrap::get_dir_instalacion() . '/saml/settings_example_des01.php',
					'saml_uid' => 'uid',
					'local_uid' => 'usuario',
				]
			]
		],
	],

	/**
	 * Login con cuentas externas. Se deben crear las mismas en los respectivos proveedores externos y reemplazar las keys.
	 * Se desaconseja utilizar OpenId, que si bien es mas sencillo de utilizar, no garantiza un id unico, lo cual provocrìa
	 * una desasación de las cuentas.
	 */
	'cuenta_ext' => [
		'activo'	=> false,
		'clase'		=> 'modelo\\autenticacion\\auth_cuenta_ext',
		'parametros' => [
			'proveedores' => [
				'google'   => [ //para cada fuente
					'tipo' => 'oauth2',
					'icono'      => 'img/login/google.jpg',
					'app_key'    => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.apps.googleusercontent.com',
					'app_secret' => 'xxxxxxxxxxxxxxxxxxxxxxx',
					'scope'      => 'https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email',

					'auth_url'   => 'https://accounts.google.com/o/oauth2/auth',
					'acc_url'    => 'https://accounts.google.com/o/oauth2/token',
					'id_url'     => 'https://www.googleapis.com/oauth2/v1/userinfo',

					'id_path'    => 'id', //de que campo saca el id
					'email_path' => 'email', //de que campo saca el mail
				],
				'facebook' => [
					'tipo' => 'oauth2',
					'icono'       => 'img/login/facebook.jpg',
					'app_key'    => '999999999999999',
					'app_secret' => '99999999999999999999999999999999',
					'scope'      => 'email',

					'auth_url'   => 'https://www.facebook.com/dialog/oauth',
					'acc_url'    => 'https://graph.facebook.com/oauth/access_token',
					'id_url'     => 'https://graph.facebook.com/me',

					'id_path'    => 'id', //de que campo saca el id
					'email_path' => 'email', //de que campo saca el mail
				],
			]
		],
	],

	/**
	 *  Acceso por JWT desde la app
	 */
	'app_jwt'	=> [
		'activo'		=> true,
		'clase'			=> 'modelo\\autenticacion\\auth_app_jwt',
		'parametros'	=> [
			'keysimetrica' => 'appNotificaciones' //Debe ser igual a la usada en la API que consume la APP, archivo parametros.ini
		]
	]

];
