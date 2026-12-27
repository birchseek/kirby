<?php

namespace BirchSeek\Kirby\Webhook;

use Kirby\Cms\App;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;

/**
 * The last deliveries: to answer a repeated one with the same result, and to show the last one in the settings.
 */
final class DeliveryLog
{
	private const KEEP = 100;

	public function __construct(private readonly string $folder) {}

	public static function for(App $kirby): self
	{
		return new self($kirby->root('logs') . '/birchseek');
	}

	/**
	 * Runs one delivery at a time: BirchSeek can send a delivery again while the first request still copies images.
	 *
	 * @template T
	 *
	 * @param  callable(): T  $callback
	 * @return T
	 */
	public function locked(callable $callback): mixed
	{
		Dir::make($this->folder);
		$lock = fopen($this->folder . '/lock', 'c') ?: throw new \RuntimeException('The folder site/logs is not writable.');
		flock($lock, LOCK_EX);

		try {
			return $callback();
		} finally {
			fclose($lock);
		}
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function findResult(string $deliveryId): ?array
	{
		foreach ($deliveryId === '' ? [] : $this->all() as $delivery) {
			if ($delivery['id'] === $deliveryId && $delivery['accepted']) {
				return $delivery['result'];
			}
		}

		return null;
	}

	/**
	 * @param  array<string, mixed>  $result
	 */
	public function addSuccess(string $deliveryId, string $title, array $result): void
	{
		$this->add($deliveryId, $title, true, $result);
	}

	public function addFailure(string $deliveryId, string $title, string $error): void
	{
		$this->add($deliveryId, $title, false, ['error' => mb_substr($error, 0, 1000)]);
	}

	/**
	 * @return array{id: string, received: int, title: string, accepted: bool, result: array<string, mixed>}|null
	 */
	public function latest(): ?array
	{
		return $this->all()[0] ?? null;
	}

	/**
	 * @param  array<string, mixed>  $result
	 */
	private function add(string $deliveryId, string $title, bool $accepted, array $result): void
	{
		$deliveries = [
			['id' => $deliveryId, 'received' => time(), 'title' => $title, 'accepted' => $accepted, 'result' => $result],
			...$this->all(),
		];
		$json = json_encode(array_slice($deliveries, 0, self::KEEP), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
		F::write($this->file(), $json);
	}

	/**
	 * @return list<array{id: string, received: int, title: string, accepted: bool, result: array<string, mixed>}> The newest first
	 */
	private function all(): array
	{
		return json_decode(F::read($this->file()) ?: '[]', true) ?? [];
	}

	private function file(): string
	{
		return $this->folder . '/deliveries.json';
	}
}
