<?php

namespace BirchSeek\Kirby\Settings;

enum Status: string
{
	case Draft = 'draft';
	case Unlisted = 'unlisted';
	case Listed = 'listed';
}
