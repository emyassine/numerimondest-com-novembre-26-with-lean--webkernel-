{{--
    <x-text> typography and registry guide

    TAGS AND VARIANTS
    The `tag` prop selects both the semantic HTML element and its visual role. A base tag owns
    its element and base style; each `-suffix` is a style overlay, and nested suffixes compose
    in order. For example, `h2-hero-silky` resolves as h2 -> hero -> silky. Keep variants in
    this registry instead of inventing one-off heading classes.

    - p: body copy. p-muted and p-active change only its semantic text color; p-small uses the
      compact size and removes paragraph margin. lead is larger introductory copy; lead-muted
      also uses the secondary text color. eyebrow is a compact uppercase section label.
    - h1 and h2: semantic headings in the Brown title face, tracked and uppercase by default.
      `-silky` changes the face to the display serif, removes uppercase, and tightens tracking;
      it retains the browser's semantic heading size. `-hero` adds responsive display sizing
      (clamp(2rem, 4vw, 3.6rem)) and includes the silky display treatment on h1. Use h1-hero for
      the page's main display heading. h2-hero-silky composes the h2 level, hero scale, and silky
      face explicitly. `h1-contact` is the compact heading inside the contact flow; `h2-label`
      is a small uppercase section label.
    - h3 through h6: semantic heading levels using the standard title face.
    - span, span-muted, span-active: inline text with optional semantic color.
    - a-primary: inline primary action link; it does not change the semantic anchor element.

    FONT SYSTEM (defaults in css/studio/base.css and css/nm-studio.css)
    - --nm-title is the BrownLLMain title stack, with Arial/sans-serif fallback. Standard
      headings and eyebrows use it. BrownLLMain is the site's branded uppercase/label face.
    - --font-display is the theme's display stack (Romie, Georgia, serif fallback). Silky and
      hero headings use it for editorial display typography. Keep it tokenized so the theme can
      change the display face without editing this view.
    - --nm-body resolves to --nm-font-stack. Its Latin order is Estedad, BrownLLMain, Arial;
      Arabic uses IBM Plex Sans Arabic, Estedad, Rubik, Noto Naskh Arabic; Hebrew uses Noto Sans
      Hebrew and David Libre; CJK uses Noto Sans JP/SC/KR plus Hiragino/PingFang; Urdu uses Noto
      Nastaliq Urdu then Arabic faces. `:lang(...)` rules in base.css reorder these stacks per
      language. The eyebrow uses this body stack.

    TYPE SCALE (defaults in css/studio/text-styles.css)
    - --nm-text-size (14px) and --nm-text-leading (1.55) are body-copy size and line height.
    - --nm-text-lead-size (1rem fallback) and --nm-text-lead-leading (1.55 fallback) tune leads.
    - --nm-text-small-size (.8rem) and --nm-text-small-leading (1.45) tune compact copy.
    - --nm-text-label-size (.75rem) tunes eyebrows and section labels.
    Defaults live in the stylesheet; fallbacks here keep the component usable if it is omitted.

    COLOR TOKENS
    --text-primary and --text-secondary are semantic theme colors defined by nm-studio as #111
    and translucent #111. --text-accent is used when supplied by the active theme; otherwise
    a-primary falls through to --primary-600, then #2563eb. The primary palette scale is mapped
    by dependable-ui.themes.css. Prefer semantic tokens over literal colors.

    RELATED SITE ROOT TOKENS (defined in css/studio/base.css)
    --nm-ink (#111), --nm-muted (translucent ink), and --nm-line (translucent ink border) are
    the site's foundational ink, muted ink, and divider colors. This component uses semantic
    theme text colors instead, so those roles can respond to theme changes consistently.

    Keep typography, color, and scale tokenized so themes, language rules, and accessibility
    settings can adapt the site without changing its semantic tag registry.
--}}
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
    $silkyHeadingStyle = [
        'margin' => '0',
        'color' => 'inherit',
        'font-family' => 'var(--font-display, Romie, Georgia, serif)',
        'font-weight' => '400',
        'letter-spacing' => '-.025em',
        'line-height' => '1.12',
        'text-transform' => 'none',
    ];
    $heroHeadingStyle = [...$silkyHeadingStyle, 'font-size' => 'clamp(2rem, 4vw, 3.6rem)'];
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
            '-silky' => ['style' => $silkyHeadingStyle],
            '-hero' => ['style' => $heroHeadingStyle],
            '-contact' => ['style' => [
                'margin' => '0', 'font-family' => 'inherit', 'font-size' => '20px',
                'font-weight' => '650', 'letter-spacing' => '-.035em', 'line-height' => '1.25',
                'text-transform' => 'none',
            ]],
        ],
        'h2' => ['element' => 'h2', 'style' => $headingStyle,
            '-hero' => ['style' => $heroHeadingStyle, '-silky' => ['style' => $silkyHeadingStyle]],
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
