<?php

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__)
    ->exclude(['vendor', 'node_modules', 'cache', 'build'])
    ->name('*.php')
    ->notName('*.blade.php')
    ->notName('_ide_helper.php');

return (new PhpCsFixer\Config())
    ->setFinder($finder)
    ->setLineEnding(PHP_EOL)
    ->setUsingCache(false)
    ->setRules([
        '@Symfony'               => true,
        'binary_operator_spaces' => [
            'default'   => 'single_space',
            'operators' => ['=>' => 'align_single_space_minimal'],
        ],
        'blank_line_before_statement' => ['statements' => ['return', 'throw', 'try']],
        'echo_tag_syntax'             => false,
        'increment_style'             => ['style' => 'post'],
        'no_superfluous_phpdoc_tags'  => false,
        'ordered_imports'             => ['sort_algorithm' => 'alpha'],
        'yoda_style'                  => false,
    ]);
