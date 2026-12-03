@props(['tag' => 'p'])

@php
    $paragraphStyle = [
        'font-size' => 'var(--nm-text-size, 14px)',
        'line-height' => 'var(--nm-text-leading, 1.55)',
        'font-weight' => '400',
        'white-space' => 'normal',
    ];
    $leadStyle = [...$paragraphStyle, 'font-size' => 'var(--nm-text-lead-size, 1rem)', 'line-height' => 'var(--nm-text-lead-leading, 1.55)'];
    $headingStyle = [
        'font-family' => 'var(--nm-title, BrownLLMain, Arial, sans-serif)',
        'font-weight' => '400',
        'letter-spacing' => '.19em',
        'text-transform' => 'uppercase',
    ];
    $heroHeadingStyle = [
        'margin' => '0',
        'color' => 'inherit',
        'font-family' => 'Romie, Georgia, serif',
        'font-size' => 'clamp(2rem, 4vw, 3.6rem)',
        'font-weight' => '400',
        'letter-spacing' => '-.025em',
        'line-height' => '1.12',
        'text-transform' => 'none',
    ];
    $textRegistry = [
        'p' => ['element' => 'p', 'styles' => $paragraphStyle],
        'p-muted' => ['element' => 'p', 'styles' => [...$paragraphStyle, 'color' => 'var(--text-secondary, #64748b)']],
        'p-active' => ['element' => 'p', 'styles' => [...$paragraphStyle, 'color' => 'var(--text-primary, #111)']],
        'p-small' => ['element' => 'p', 'styles' => ['margin' => '0', 'font-size' => 'var(--nm-text-small-size, .8rem)', 'line-height' => 'var(--nm-text-small-leading, 1.45)', 'font-weight' => '400']],
        'lead' => ['element' => 'p', 'styles' => $leadStyle],
        'lead-muted' => ['element' => 'p', 'styles' => [...$leadStyle, 'color' => 'var(--text-secondary, #64748b)']],
        'eyebrow' => ['element' => 'p', 'styles' => [
            'color' => 'var(--text-secondary, #64748b)',
            'font-family' => 'var(--nm-body, inherit)',
            'font-size' => 'var(--nm-text-label-size, .75rem)',
            'font-weight' => '600',
            'line-height' => '1.4',
            'letter-spacing' => '.14em',
            'text-transform' => 'uppercase',
        ]],
        'h1' => ['element' => 'h1', 'styles' => $headingStyle],
        'h1-hero' => ['element' => 'h1', 'styles' => $heroHeadingStyle],
        'h1-silk' => ['element' => 'h1', 'styles' => $heroHeadingStyle],
        'h1-contact' => ['element' => 'h1', 'styles' => [
            'margin' => '0', 'font-family' => 'inherit', 'font-size' => '20px',
            'font-weight' => '650', 'letter-spacing' => '-.035em', 'line-height' => '1.25',
            'text-transform' => 'none',
        ]],
        'h2' => ['element' => 'h2', 'styles' => $headingStyle],
        'h2-hero' => ['element' => 'h2', 'styles' => $heroHeadingStyle],
        'h2-label' => ['element' => 'h2', 'styles' => [
            'display' => 'block', 'margin' => '0 0 1.25rem',
            'color' => 'var(--text-secondary, #64748b)', 'font-size' => 'var(--nm-text-label-size, .75rem)',
            'font-weight' => '600', 'line-height' => '1.4', 'letter-spacing' => '.14em',
            'text-transform' => 'uppercase',
        ]],
        'h3' => ['element' => 'h3', 'styles' => $headingStyle],
        'h4' => ['element' => 'h4', 'styles' => $headingStyle],
        'h5' => ['element' => 'h5', 'styles' => $headingStyle],
        'h6' => ['element' => 'h6', 'styles' => $headingStyle],
        'span' => ['element' => 'span', 'styles' => []],
        'span-muted' => ['element' => 'span', 'styles' => ['color' => 'var(--text-secondary, #64748b)']],
        'span-active' => ['element' => 'span', 'styles' => ['color' => 'var(--text-primary, #111)']],
        'a-primary' => ['element' => 'a', 'styles' => [
            'display' => 'inline',
            'color' => 'var(--text-accent, var(--primary-600, #2563eb))',
            'font-weight' => '600',
            'text-decoration' => 'underline',
            'text-underline-offset' => '.18em',
        ]],
    ];
    if (! is_string($tag) || ! isset($textRegistry[$tag])) {
        throw new \InvalidArgumentException('Unknown text style registry key.');
    }
    $textDefinition = $textRegistry[$tag];
    $textTag = $textDefinition['element'];
    $textStyles = array_map(
        static fn ($property, $value) => $property.': '.$value,
        array_keys($textDefinition['styles']),
        array_values($textDefinition['styles']),
    );
    $textAttributes = $textDefinition['styles'] === []
        ? $attributes
        : $attributes->style($textStyles);
@endphp

{!! '<'.$textTag.' '.$textAttributes.'>' !!}{{ $slot }}{!! '</'.$textTag.'>' !!}
