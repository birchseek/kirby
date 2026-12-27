<?php

return (new PhpCsFixer\Config())
	->setRules([
		'@PER-CS2.0' => true,
		'cast_spaces' => ['space' => 'none'],
		'function_declaration' => ['closure_fn_spacing' => 'one'],
		'no_unused_imports' => true,
		'ordered_imports' => true,
		'trailing_comma_in_multiline' => ['elements' => ['arrays']],
	])
	->setIndent("\t")
	->setFinder((new PhpCsFixer\Finder())->in(__DIR__)->exclude('vendor'));
