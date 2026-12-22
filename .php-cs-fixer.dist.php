<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$files = Finder::create()
    ->in([__DIR__.'/src', __DIR__.'/bin', __DIR__.'/tests', __DIR__.'/public'])
    ->append([__FILE__, __DIR__.'/config.php', __DIR__.'/config.example.php']);

return (new Config())
    ->setRules(['@PSR12' => true, 'array_indentation' => true])
    ->setIndent('    ')
    ->setFinder($files);
