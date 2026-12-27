<?php

namespace BirchSeek\Kirby\Webhook;

use BirchSeek\Kirby\Article\ArticleWriter;
use BirchSeek\Kirby\Media\ImageLibrary;
use BirchSeek\Kirby\Settings\Settings;
use Kirby\Cms\App;
use Kirby\Http\Response;

/**
 * The public address that BirchSeek posts to: https://example.com/birchseek/deliver
 */
final class Endpoint
{
	public const PATH = 'birchseek/deliver';

	private const MAX_BODY_BYTES = 10 * 1024 * 1024;

	public static function url(App $kirby): string
	{
		// BirchSeek posts over https only.
		return (string)preg_replace('~^http:~', 'https:', $kirby->url() . '/' . self::PATH);
	}

	public static function handle(App $kirby): Response
	{
		$request = $kirby->request();

		if ($request->method() !== 'POST') {
			return self::respond(Answer::error(405, 'Use POST.'), ['Allow' => 'POST']);
		}

		$settings = Settings::load($kirby);
		$receiver = new Receiver(
			$settings,
			new ArticleWriter($kirby, $settings, new ImageLibrary()),
			DeliveryLog::for($kirby)
		);

		return self::respond($receiver->handle(
			(string)$request->header('X-BirchSeek-Signature'),
			(string)$request->header('X-BirchSeek-Delivery-Id'),
			// A longer body is cut, and then its signature is wrong.
			(string)file_get_contents('php://input', length: self::MAX_BODY_BYTES)
		));
	}

	/**
	 * @param array<string, string> $headers
	 */
	private static function respond(Answer $answer, array $headers = []): Response
	{
		return new Response(
			json_encode($answer->body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
			'application/json',
			$answer->status,
			$headers + ['Cache-Control' => 'no-store']
		);
	}
}
