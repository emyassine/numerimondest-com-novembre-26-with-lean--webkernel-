@props(['tag' => 'p'])

@php
    $textRegistry = [
        'p' => ['element' => 'p', 'classes' => []],
        'p-muted' => ['element' => 'p', 'classes' => ['secondary-text']],
        'p-active' => ['element' => 'p', 'classes' => ['primary-text']],
        'p-small' => ['element' => 'p', 'classes' => ['small-text']],
        'h1' => ['element' => 'h1', 'classes' => []],
        'h1-silk' => ['element' => 'h1', 'classes' => ['h1-silky', 'silky-m']],
        'h2' => ['element' => 'h2', 'classes' => []],
        'h3' => ['element' => 'h3', 'classes' => []],
        'h4' => ['element' => 'h4', 'classes' => []],
        'h5' => ['element' => 'h5', 'classes' => []],
        'h6' => ['element' => 'h6', 'classes' => []],
        'span' => ['element' => 'span', 'classes' => []],
        'span-muted' => ['element' => 'span', 'classes' => ['secondary-text']],
        'span-active' => ['element' => 'span', 'classes' => ['primary-text']],
    ];
    if (! is_string($tag) || ! isset($textRegistry[$tag])) {
        throw new \InvalidArgumentException('Unknown text style registry key.');
    }
    $textDefinition = $textRegistry[$tag];
    $textTag = $textDefinition['element'];
    $textAttributes = $textDefinition['classes'] === []
        ? $attributes
        : $attributes->class($textDefinition['classes']);
@endphp

{!! '<'.$textTag.' '.$textAttributes.'>' !!}{{ $slot }}{!! '</'.$textTag.'>' !!}
