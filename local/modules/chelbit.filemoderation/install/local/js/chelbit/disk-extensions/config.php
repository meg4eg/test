<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

return [
	'css' => 'dist/disk-extensions.bundle.css',
	'js' => 'dist/disk-extensions.bundle.js',
	'rel' => [
		'main.polyfill.core',
	],
	'skip_core' => true,
];
