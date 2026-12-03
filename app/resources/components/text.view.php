{{--
    <x-text> typography and registry guide

    TAGS AND VARIANTS
    The `tag` prop selects both the semantic HTML element and its visual role. A base tag owns
    its element and base style; each `-suffix` is a style overlay, and nested suffixes compose
    in order. For example, `h2-hero-silky` resolves as h2 -> hero -> silky. Keep variants in
    this registry instead of inventing one-off heading classes. To add a style, add one root
    entry with `element` and `style`, then add `'-name' => ['style' => [...]]` for its variant.
    A variant can contain more `-suffix` entries. Styles are CSS property/value maps; an overlay
    replaces only the properties it names. Keep registry data here so its API and intent stay
    reviewable together.

    - p: body copy. p-muted and p-active change only its semantic text color; p-small uses the
      compact size and removes paragraph margin. lead is larger introductory copy; lead-muted
      also uses the secondary text color. eyebrow is a compact uppercase section label.
    - h1 and h2: semantic headings in the Brown title face, tracked and uppercase by default.
      `-silky` changes the face to the display serif, removes uppercase, and tightens tracking;
      it retains that semantic level's design-system size. `-hero` adds responsive display sizing
      (clamp(2rem, 4vw, 3.6rem)); h1-hero combines this scale with silky typography. On h2, hero
      sizing and silky typography are separate composable variants, so h2-hero-silky states both.
      `h1-contact` is the compact heading inside the contact flow; `h2-label` is a small uppercase
      section label.
    - h3 through h6: semantic heading levels using the standard title face. Each level accepts
      `-silky` for the display face; h1 and h2 also accept `-compact` for a smaller heading.
    - span, span-muted, span-active: inline text with optional semantic color.
    - a-primary: inline primary action link; it does not change the semantic anchor element.

    FONT SYSTEM (defaults in css/studio/base.css and css/nm-studio.css)
    - --nm-title is the BrownLLMain title stack, with Arial/sans-serif fallback. Standard
      headings and eyebrows use it. BrownLLMain is the site's branded uppercase/label face; its
      @font-face is loaded by components-site/website/website.view.php.
    - --font-display is the theme's display stack (Romie, Georgia, serif fallback). Silky and
      hero headings use it for editorial display typography. Romie is loaded by
      css/numerimondes-silky.css. Keep it tokenized so the theme can change the display face
      without editing this view.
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
    - --nm-heading-h1-size through --nm-heading-h6-size are the optional heading-level tokens
      introduced by this registry. Their fallbacks form a descending semantic scale; a theme can
      set any of them without changing markup. --nm-heading-leading is the shared heading rhythm.
      --nm-heading-compact-size is an optional override for the `-compact` variant.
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

    DESIGN RULES
    1. The tag always states semantic HTML; suffixes only change presentation.
    2. Keep one base declaration per semantic tag and put differences in inherited suffixes.
    3. Use the title face for the tracked uppercase studio voice, the display face for silky
       editorial headings, and the body stack for readable prose and labels.
    4. Use semantic theme colors and overridable CSS variables; hard-coded fallbacks are only
       there to preserve a readable result when a theme token is absent.
    5. Keep heading rhythm responsive, ordered by semantic level, and independent of global
       element selectors. This lets pages tune the design system by token without CSS overrides.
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
        'margin' => '0',
        'font-family' => 'var(--nm-title, BrownLLMain, Arial, sans-serif)',
        'font-weight' => '400',
        'letter-spacing' => '.19em',
        'line-height' => 'var(--nm-heading-leading, 1.2)',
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
    $heroSizeStyle = [
        'margin' => '0', 'color' => 'inherit',
        'font-size' => 'clamp(2rem, 4vw, 3.6rem)',
        'line-height' => '1.12',
    ];
    $heroHeadingStyle = [...$silkyHeadingStyle, 'font-size' => 'clamp(2rem, 4vw, 3.6rem)'];
    // One descending, overridable scale keeps native heading levels visually related.
    $headingSizes = [
        'h1' => 'var(--nm-heading-h1-size, clamp(1.75rem, 3vw, 2.5rem))',
        'h2' => 'var(--nm-heading-h2-size, clamp(.75rem, 1.3vw, 1rem))',
        'h3' => 'var(--nm-heading-h3-size, var(--nm-text-heading-size, .9rem))',
        'h4' => 'var(--nm-heading-h4-size, .85rem)',
        'h5' => 'var(--nm-heading-h5-size, .8rem)',
        'h6' => 'var(--nm-heading-h6-size, .75rem)',
    ];
    $headingLevelStyle = static fn (string $level): array => [...$headingStyle, 'font-size' => $headingSizes[$level]];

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
        'h1' => ['element' => 'h1', 'style' => $headingLevelStyle('h1'),
            '-silky' => ['style' => $silkyHeadingStyle],
            '-hero' => ['style' => $heroHeadingStyle],
            '-compact' => ['style' => ['font-size' => 'var(--nm-heading-compact-size, clamp(1.5rem, 2.4vw, 2rem))']],
            '-contact' => ['style' => [
                'margin' => '0', 'font-family' => 'inherit', 'font-size' => '20px',
                'font-weight' => '650', 'letter-spacing' => '-.035em', 'line-height' => '1.25',
                'text-transform' => 'none',
            ]],
        ],
        'h2' => ['element' => 'h2', 'style' => $headingLevelStyle('h2'),
            '-hero' => ['style' => $heroSizeStyle, '-silky' => ['style' => $silkyHeadingStyle]],
            '-silky' => ['style' => $silkyHeadingStyle],
            '-compact' => ['style' => ['font-size' => 'var(--nm-heading-compact-size, .875rem)']],
            '-label' => ['style' => [
            'display' => 'block', 'margin' => '0 0 1.25rem',
            'color' => 'var(--text-secondary, #64748b)', 'font-size' => 'var(--nm-text-label-size, .75rem)',
            'font-weight' => '600', 'line-height' => '1.4', 'letter-spacing' => '.14em',
            'text-transform' => 'uppercase',
            ]],
        ],
        'h3' => ['element' => 'h3', 'style' => $headingLevelStyle('h3'), '-silky' => ['style' => $silkyHeadingStyle]],
        'h4' => ['element' => 'h4', 'style' => $headingLevelStyle('h4'), '-silky' => ['style' => $silkyHeadingStyle]],
        'h5' => ['element' => 'h5', 'style' => $headingLevelStyle('h5'), '-silky' => ['style' => $silkyHeadingStyle]],
        'h6' => ['element' => 'h6', 'style' => $headingLevelStyle('h6'), '-silky' => ['style' => $silkyHeadingStyle]],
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

    $separator = strpos($tag, '-');
    $baseTag = $separator === false ? $tag : substr($tag, 0, $separator);
    $baseDefinition = $tags[$baseTag] ?? null;
    $textDefinition = null;
    if (is_array($baseDefinition)) {
        $textDefinition = ['element' => $baseDefinition['element'], 'style' => $baseDefinition['style']];
        $remaining = $separator === false ? '' : substr($tag, $separator);
        while ($remaining !== '') {
            $matchedVariant = null;
            foreach ($baseDefinition as $variant => $variantDefinition) {
                if (is_string($variant) && str_starts_with($variant, '-') && str_starts_with($remaining, $variant)) {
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
