@props(['tag' => 'p'])
{{--
    Text style tokens used below:
    - --nm-text-size and --nm-text-leading are the site's default body size and line height.
      Their defaults are declared in css/studio/text-styles.css; the component supplies a
      fallback so it remains readable when that stylesheet is unavailable.
    - --nm-text-lead-size and --nm-text-lead-leading let the site tune lead copy independently.
      They intentionally have component fallbacks because no global value is required.
    - --nm-text-small-size, --nm-text-small-leading, and --nm-text-label-size control compact
      supporting text and labels; their site defaults also live in css/studio/text-styles.css.
    - --nm-title and --nm-body are the site's title and body font stacks, defined in
      css/studio/base.css. --nm-body resolves through --nm-font-stack, which selects sensible
      language-specific font fallbacks there.
    - --text-primary, --text-secondary, and --text-accent are theme-level semantic colors.
      Theme styles define them (for example css/nm-studio.css); local fallbacks keep text usable
      when no theme token is available. --primary-600 is the theme's primary color fallback.
    Keep these values as CSS variables so themes and accessibility preferences can adjust them
    without changing this component's semantic tag registry.
--}}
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
    // Suffix variants inherit their parent style; nested suffixes compose in order.
    $tags = [
        'p' => ['element' => 'p', 'style' => $paragraphStyle,
            '-muted' => ['style' => ['color' => 'var(--text-secondary, #64748b)']],
            '-active' => ['style' => ['color' => 'var(--text-primary, #111)']],
            '-small' => ['style' => ['margin' => '0', 'font-size' => 'var(--nm-text-small-size, .8rem)', 'line-height' => 'var(--nm-text-small-leading, 1.45)']],
        ],
        'lead' => ['element' => 'p', 'style' => $leadStyle,
            '-muted' => ['style' => ['color' => 'var(--text-secondary, #64748b)']],
        ],
        'eyebrow' => ['element' => 'p', 'style' => [
            'color' => 'var(--text-secondary, #64748b)',
            'font-family' => 'var(--nm-body, inherit)',
            'font-size' => 'var(--nm-text-label-size, .75rem)',
            'font-weight' => '600',
            'line-height' => '1.4',
            'letter-spacing' => '.14em',
            'text-transform' => 'uppercase',
        ]],
        'h1' => ['element' => 'h1', 'style' => $headingStyle,
            '-silky' => ['style' => $heroHeadingStyle],
            '-hero' => ['style' => $heroHeadingStyle],
            '-contact' => ['style' => [
                'margin' => '0', 'font-family' => 'inherit', 'font-size' => '20px',
                'font-weight' => '650', 'letter-spacing' => '-.035em', 'line-height' => '1.25',
                'text-transform' => 'none',
            ]],
        ],
        'h2' => ['element' => 'h2', 'style' => $headingStyle,
            '-hero' => ['style' => $heroHeadingStyle, '-silky' => ['style' => ['font-family' => 'Romie, Georgia, serif']]],
            '-label' => ['style' => [
            'display' => 'block', 'margin' => '0 0 1.25rem',
            'color' => 'var(--text-secondary, #64748b)', 'font-size' => 'var(--nm-text-label-size, .75rem)',
            'font-weight' => '600', 'line-height' => '1.4', 'letter-spacing' => '.14em',
            'text-transform' => 'uppercase',
            ]],
        ],
        'h3' => ['element' => 'h3', 'style' => $headingStyle],
        'h4' => ['element' => 'h4', 'style' => $headingStyle],
        'h5' => ['element' => 'h5', 'style' => $headingStyle],
        'h6' => ['element' => 'h6', 'style' => $headingStyle],
        'span' => ['element' => 'span', 'style' => [], '-muted' => ['style' => ['color' => 'var(--text-secondary, #64748b)']], '-active' => ['style' => ['color' => 'var(--text-primary, #111)']]],
        'a' => ['element' => 'a', 'style' => [], '-primary' => ['style' => [
            'display' => 'inline',
            'color' => 'var(--text-accent, var(--primary-600, #2563eb))',
            'font-weight' => '600',
            'text-decoration' => 'underline',
            'text-underline-offset' => '.18em',
        ]]],
    ];

    if (! is_string($tag)) {
        throw new \InvalidArgumentException('Unknown text style registry key.');
    }

    $textDefinition = null;
    foreach ($tags as $baseTag => $baseDefinition) {
        if ($tag !== $baseTag && ! str_starts_with($tag, $baseTag.'-')) {
            continue;
        }
        $textDefinition = ['element' => $baseDefinition['element'], 'style' => $baseDefinition['style']];
        $remaining = substr($tag, strlen($baseTag));
        while ($remaining !== '') {
            $matchedVariant = null;
            foreach ($baseDefinition as $variant => $variantDefinition) {
                if (str_starts_with($variant, '-') && str_starts_with($remaining, $variant)) {
                    $matchedVariant = $variant;
                    break;
                }
            }
            if ($matchedVariant === null) {
                $textDefinition = null;
                break;
            }
            $remaining = substr($remaining, strlen($matchedVariant));
            $baseDefinition = $baseDefinition[$matchedVariant];
            $textDefinition['style'] = array_replace($textDefinition['style'], $baseDefinition['style'] ?? []);
        }
        if ($textDefinition !== null) {
            break;
        }
    }
    if ($textDefinition === null) {
        throw new \InvalidArgumentException('Unknown text style registry key.');
    }
    $textTag = $textDefinition['element'];
    $textStyles = array_map(
        static fn ($property, $value) => $property.': '.$value,
        array_keys($textDefinition['style']),
        array_values($textDefinition['style']),
    );
    $textAttributes = $textDefinition['style'] === []
        ? $attributes
        : $attributes->style($textStyles);
@endphp

{!! '<'.$textTag.' '.$textAttributes.'>' !!}{{ $slot }}{!! '</'.$textTag.'>' !!}
