<?php

namespace BirchSeek\Kirby\Tests;

use BirchSeek\Kirby\Webhook\DeliveryLog;
use Kirby\Filesystem\Dir;
use PHPUnit\Framework\TestCase;

final class DeliveryLogTest extends TestCase
{
	private string $folder;

	protected function setUp(): void
	{
		$this->folder = sys_get_temp_dir() . '/birchseek-' . bin2hex(random_bytes(6));
	}

	protected function tearDown(): void
	{
		Dir::remove($this->folder);
	}

	public function testGivesTheResultOfAnAcceptedDelivery(): void
	{
		$log = new DeliveryLog($this->folder);
		$log->addFailure('one', 'Title', 'Broken');
		self::assertNull($log->findResult('one'));

		$log->addSuccess('one', 'Title', ['id' => '1']);
		self::assertSame(['id' => '1'], $log->findResult('one'));
		self::assertNull($log->findResult(''));
		self::assertTrue($log->latest()['accepted'] ?? false);
	}

	public function testKeepsTheLastHundred(): void
	{
		$log = new DeliveryLog($this->folder);
		foreach (range(1, 101) as $number) {
			$log->addSuccess("d$number", 'Title', ['id' => (string)$number]);
		}

		self::assertNull($log->findResult('d1'));
		self::assertSame(['id' => '2'], $log->findResult('d2'));
	}
}
