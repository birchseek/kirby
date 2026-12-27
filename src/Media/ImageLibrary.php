<?php

namespace BirchSeek\Kirby\Media;

use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Filesystem\F;

/**
 * Copies images from BirchSeek into the page of the article.
 */
final class ImageLibrary
{
	private const HOST = 'api.birchseek.com';

	private const EXTENSIONS = [
		'image/webp' => 'webp',
		'image/png' => 'png',
		'image/jpeg' => 'jpg',
		'image/gif' => 'gif',
		'image/avif' => 'avif',
	];

	private const MAX_BYTES = 10 * 1024 * 1024;

	private const TIMEOUT_SECONDS = 10;

	// BirchSeek waits 30 seconds for the answer.
	private const TOTAL_SECONDS = 20;

	private readonly float $deadline;

	public function __construct()
	{
		$this->deadline = microtime(true) + self::TOTAL_SECONDS;
	}

	/**
	 * @param string $sha256 The hash of the file when it is known, or an empty string
	 * @return ?File Null when the URL is not a BirchSeek image or the copy failed
	 */
	public function copy(Page $page, string $url, string $sha256, string $alt, ?string $template): ?File
	{
		if (!self::isAllowed($url)) {
			return null;
		}

		try {
			return $this->find($page, $sha256) ?? $this->store($page, $this->download($url), $alt, $template);
		} catch (\Throwable $e) {
			error_log("BirchSeek could not copy the image $url: {$e->getMessage()}");

			return null;
		}
	}

	public static function isAllowed(string $url): bool
	{
		$parts = parse_url($url);

		return is_array($parts)
			&& ($parts['scheme'] ?? '') === 'https'
			&& ($parts['host'] ?? '') === self::HOST
			&& !isset($parts['port'])
			&& !isset($parts['user']);
	}

	private function find(Page $page, string $sha256): ?File
	{
		foreach ($sha256 === '' ? [] : self::EXTENSIONS as $extension) {
			if ($file = $page->file("$sha256.$extension")) {
				return $file;
			}
		}

		return null;
	}

	private function download(string $url): string
	{
		if (microtime(true) > $this->deadline) {
			throw new \RuntimeException('There is no time left for this delivery.');
		}

		$bytes = '';
		$request = curl_init($url);
		curl_setopt_array($request, [
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
			CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
			CURLOPT_HTTPHEADER => ['Accept: ' . implode(', ', array_keys(self::EXTENSIONS))],
			// curl stops when the length that comes back is not the length of the part.
			CURLOPT_WRITEFUNCTION => static function (\CurlHandle $request, string $part) use (&$bytes): int {
				$bytes .= $part;

				return strlen($bytes) > self::MAX_BYTES ? 0 : strlen($part);
			},
		]);

		if (!curl_exec($request)) {
			throw new \RuntimeException(curl_error($request));
		}

		if (($status = curl_getinfo($request, CURLINFO_RESPONSE_CODE)) !== 200) {
			throw new \RuntimeException("HTTP status $status");
		}

		return $bytes;
	}

	private function store(Page $page, string $bytes, string $alt, ?string $template): File
	{
		$type = getimagesizefromstring($bytes)['mime'] ?? '';
		$extension = self::EXTENSIONS[$type] ?? throw new \RuntimeException('The file is not an allowed image type.');
		$sha256 = hash('sha256', $bytes);

		if ($file = $this->find($page, $sha256)) {
			return $file;
		}

		$path = sys_get_temp_dir() . "/birchseek-$sha256.$extension";
		F::write($path, $bytes);

		try {
			return $page->createFile([
				'source' => $path,
				'filename' => "$sha256.$extension",
				'template' => $template,
				'content' => ['alt' => $alt],
			]);
		} finally {
			F::remove($path);
		}
	}
}
