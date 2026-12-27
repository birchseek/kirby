<?php

use BirchSeek\Kirby\Page\ArticlePage;
use BirchSeek\Kirby\Settings\SettingsDrawer;
use BirchSeek\Kirby\Webhook\Endpoint;
use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Data\Data;

// A ZIP install has no Composer autoloader.
spl_autoload_register(static function (string $class): void {
	$prefix = 'BirchSeek\\Kirby\\';
	$file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

	if (str_starts_with($class, $prefix) && is_file($file)) {
		require $file;
	}
});

// Kirby binds these closures to its own objects, so they cannot be static.
App::plugin('birchseek/birchseek', [
	'routes' => [
		[
			'pattern' => Endpoint::PATH,
			'method'  => 'ALL',
			'action'  => fn () => Endpoint::handle(App::instance()),
		],
	],
	'hooks' => [
		'page.render:after' => fn (string $contentType, string $html, Page $page) => ArticlePage::addTags($contentType, $html, $page),
	],
	'areas' => [
		'birchseek' => fn (App $kirby) => SettingsDrawer::area($kirby),
	],
	'translations' => [
		'en' => Data::read(__DIR__ . '/translations/en.json'),
		'de' => Data::read(__DIR__ . '/translations/de.json'),
	],
]);
