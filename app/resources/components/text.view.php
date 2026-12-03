{{--
    &lt;x-text> typography registry (single file by design)

    USAGE
      &lt; x-text tag="h1-hero">Title &lt;/x-text&gt;
      &lt; x-text tag="h2-silky-muted" as="h1">Looks like an h2, is an h1 &lt;/x-text&gt;
      &lt; x-text tag="p-small-muted" class="my-override">Copy &lt;/x-text&gt;

    The `tag` prop is  <base>[-modifier]...  where
      - base      picks the semantic HTML element and its base voice (p, lead, h1..h6, ...).
      - modifier  is a reusable presentation overlay. Order inside the string does NOT matter;
                  precedence is the declaration order in $modifiers below (later wins).
      - `as`      (optional) swaps the rendered element without changing the look. Use it when
                  the document outline needs a different level than the visual role.
    Names are lowercase letters and digits only (no hyphens inside a name), so a tag always
    parses with a single explode('-').

    WHY THIS FILE WORKS THE WAY IT DOES
    1. Classes, not inline styles. The previous version wrote every declaration into style="".
       Inline styles beat every class, so page classes (.bigger, .nm-fit__heading, .nm-project-
       detail-meta, ...) and the language rules in base.css (:lang(ar) h1 ...) could never win.
       Now one stylesheet is emitted once per request and each element gets classes:
           nm-t  nm-t-<base>  nm-t--<modifier> ...
       Specificity is a single class (0,1,0): it beats bare element rules such as `p {}`, and
       ties with other single-class rules, where ORDER decides. Anything with two classes, a
       `.nm-page` prefix or an inline style still overrides this component, as it should.
    2. Built once, resolved once. The registry, the validated CSS and a per-tag cache live in
       the container (`nm.text`) for the request. After the first &lt;x-text>, each instance is one
       cache lookup instead of rebuilding arrays and re-parsing the tag.
    3. Safe by default. Unknown base, unknown modifier, malformed tag or invalid `as`:
         - APP_DEBUG on  -> InvalidArgumentException that lists what is allowed.
         - APP_DEBUG off -> logs a warning once and renders the closest valid result,
                            so a typo never takes a page down.
       Every CSS property/value is checked when the registry is built (no ; { } < > @ ! url()
       expression()). A typo in the registry fails loudly in dev and is skipped in production.
    4. Data, not logic. To extend the system you edit arrays only (see HOW TO EXTEND).

    TAGS (base voices)
      p, lead            body copy and introductory copy (17px / 1rem by default).
      eyebrow            compact uppercase label in the body face, muted by default.
      meta               tiny uppercase metadata line (e.g. "Category . Status").
      caption            figcaption-sized muted text (element: figcaption).
      quote              editorial pull quote in the display face (element: blockquote).
      h1 .. h6           headings in the site voice: Timeless Sans, medium, sentence case.
      span, a            inline text; modifiers add colour or link treatment.

    MODIFIERS (grouped in precedence order; later groups win)
      FACES (the typographic voice)
        silky     display serif (Romie), sentence case, tight tracking. Keeps the level's size.
        italic    silky in Romie italic, for emphasis headings.
        ui        body face, sentence case, 650 weight: interface headings inside cards/flows.
        label     small uppercase section label (block, bottom margin). h2-label = old h2-label.
        contact   h1 only: the compact interface heading used by the contact flow.
      SIZES (independent of face; one coherent ladder)
        hero      clamp(2rem, 4vw, 3.6rem)       -- page statement; keeps the default sans face.
        display   clamp(1.5rem, 2.8vw, 2.4rem)   -- major section statement.
        section   clamp(1.125rem, 1.8vw, 1.5rem) -- sub-section title.
        (level)   h1..h6 default sizes, descending, unchanged from the old registry.
        compact   one step below the level default; per-level token, defined for h1..h6.
        small     p/span compact size, margin 0.
      COLOUR     muted, active, accent, inverse (text on photos; --text-inverse, default #fffcf3).
      LAYOUT     center, measure (max-width: --nm-text-measure, 38rem), spaced (bottom margin),
                 strong (weight 600).
      LINKS      primary (accent + underline), quiet (inherits colour, underline on hover).

    Examples: h1-hero . h2-hero-silky . h2-display-silky . h3-section-silky . h2-label .
              h1-silky-inverse-hero . p-muted . lead-muted . span-active . a-primary

    FONT ROLES (tokens come from css/studio/base.css and the theme)
      --nm-text-font  Timeless Sans site typeface used by default headings and copy.
      --nm-title      Brown, retained as a legacy theme token; x-text defaults use --nm-text-font.
      --font-display  Romie, optional editorial voice (silky/italic variants and quote).
      --nm-body       legacy prose token. x-text defaults use --nm-text-font; language-specific
                      stacks remain available from base.css for non-Latin page content.
      Script guard: tracked or negative letter-spacing breaks joined and non-cased scripts, so
      Arabic, Persian, Urdu, Hebrew, Japanese, Chinese, Korean and Thai always get 0 spacing.

    SCALE TOKENS (all optional; fallbacks in this file keep the component usable alone)
      --nm-text-size, --nm-text-leading                 body copy (17px / 1.5 by default)
      --nm-text-lead-size, --nm-text-lead-leading       lead
      --nm-text-small-size, --nm-text-small-leading     small
      --nm-text-label-size                              eyebrow / label
      --nm-heading-h1-size .. --nm-heading-h6-size      heading sizes (Laravel site scale)
      --nm-heading-h1-compact-size .. h6                -compact per level
      --nm-heading-leading                              shared heading line height
      --nm-display-hero-size / -display-size / -display-section-size   display ladder
      --nm-text-measure, --nm-text-gap                  measure and spacing helpers
    COLOUR TOKENS: --text-primary, --text-secondary, --text-accent (falls back to
      --primary-600, then #2563eb), --text-inverse. Prefer tokens over literal colours.

    DESIGN RULES
      1. The tag states semantics; modifiers only change presentation. Use `as` when the
         visual role and the outline level differ.
      2. One base declaration per tag. Differences live in modifiers, written once and reused.
      3. Face, size, colour and layout are separate axes. A new style should be a combination
         of existing modifiers before it becomes a new one.
      4. Sizes form one descending ladder, level defaults < section < display < hero, all
         fluid (clamp) and token-overridable, so pages tune by token, never by CSS overrides.
      5. Use title face for the studio voice, display face for editorial headings, body face
         for prose and labels.
      6. Tokens first; literal fallbacks only keep output readable when a theme token is absent.
      7. Never use !important here. Pages must always be able to override with a class.
      8. Small text must stay legible: nothing below .6875rem (11px), and muted text darkens
         under prefers-contrast: more.

    GENERATED CATALOGUE
    On the first component render only when absent, this file writes text.view.php.md beside
    the source. The catalogue is derived from the same $tags and $modifiers arrays used below,
    so it lists every base tag, allowed modifier, semantic element, valid combination grammar,
    implication, CSS token/rule, and the `as` element choices. Remove that .md file to rebuild
    it after changing this registry. Existing requests only perform a file-existence check; no
    catalogue content is rebuilt when the file already exists.

    HOW TO EXTEND
      New modifier : add an entry to $modifiers (position = precedence), then add its name to
                     the `modifiers` list of each tag that should accept it.
      New tag      : add an entry to $tags with `element`, `style` and `modifiers`.
      New level-specific value for a modifier: use its `on` map ('h3' => [...]).
      One tag can imply a modifier: `implies` => ['hero' => 'silky'] (applied only when no face
                      modifier was given explicitly). Current headings do not imply an alternate font face.
      Raw CSS (focus states, media queries): append a string to $rawCss.
      Run with APP_DEBUG=true after editing: mistakes throw with a precise message.
--}}
@props(['tag' => 'p', 'as' => null])
@php
    if (! app()->bound('nm.text')) {
        $debug = (bool) config('app.debug', false);

        // ---- helpers ------------------------------------------
        $tok = static fn (string $name, string $fallback): string => 'var(--'.$name.', '.$fallback.')';
        $clean = static function (array $style, string $where) use ($debug): array {
            $out = [];
            foreach ($style as $property => $value) {
                $valid = is_string($property)
                    && preg_match('/^(?:--[a-z0-9-]+|[a-z][a-z0-9-]*)$/D', $property) === 1
                    && is_string($value) && $value !== ''
                    && preg_match('/[;{}<>\\\\@!]|url\s*\(|expression\s*\(/i', $value) !== 1;
                if (! $valid) {
                    if ($debug) {
                        throw new \InvalidArgumentException('Text component registry: invalid CSS declaration in '.$where.': '.json_encode([$property => $value]));
                    }
                    continue;
                }
                $out[$property] = $value;
            }

            return $out;
        };

        // ---- colour and font roles ------------------------------
        $ink = $tok('text-primary', '#111');
        $muted = $tok('text-secondary', '#64748b');
        $accent = $tok('text-accent', 'var(--primary-600, #2563eb)');
        $inverse = $tok('text-inverse', '#fffcf3');
        $siteFont = $tok('nm-text-font', '"Timeless Sans", ui-sans-serif, system-ui, sans-serif');
        $displayFont = $tok('font-display', 'Romie, Georgia, serif');
        $bodyFont = $siteFont;
        $labelSize = $tok('nm-text-label-size', '.75rem');

        // ---- base voices ----------------------------------------
        $paragraph = [
            'font-family' => $siteFont,
            'font-size' => $tok('nm-text-size', '17px'),
            'line-height' => $tok('nm-text-leading', '1.5'),
            'font-weight' => '400',
            'letter-spacing' => '-.01em',
            'white-space' => 'normal',
            'text-wrap' => 'pretty',
        ];
        $heading = [
            'margin' => '0',
            'font-family' => $siteFont,
            'font-weight' => '500',
            'letter-spacing' => '-.02em',
            'line-height' => $tok('nm-heading-leading', '1.3'),
            'text-transform' => 'none',
            'text-wrap' => 'balance',
            'overflow-wrap' => 'break-word',
        ];
        $silky = [
            'font-family' => $displayFont,
            'font-weight' => '400',
            'letter-spacing' => '-.025em',
            'line-height' => '1.12',
            'text-transform' => 'none',
        ];
        $ui = [
            'font-family' => $bodyFont,
            'font-weight' => '650',
            'letter-spacing' => '-.035em',
            'line-height' => '1.25',
            'text-transform' => 'none',
        ];
        $label = [
            'display' => 'block',
            'margin' => '0 0 1.25rem',
            'color' => $muted,
            'font-size' => $labelSize,
            'font-weight' => '600',
            'line-height' => '1.4',
            'letter-spacing' => '.14em',
            'text-transform' => 'uppercase',
        ];

        // ---- heading levels: [default size, compact size] --------------------------------------
        $levels = [
            'h1' => ['clamp(1.75rem, calc(1rem + 3.125vw), 2.25rem)', 'clamp(1.5rem, 2.4vw, 2rem)'],
            'h2' => ['clamp(1.25rem, calc(1.125rem + .4vw), 1.5rem)', '1.25rem'],
            'h3' => ['1.125rem', '1.125rem'],
            'h4' => ['1rem', '1rem'],
            'h5' => ['.9375rem', '.9375rem'],
            'h6' => ['.875rem', '.875rem'],
        ];
        $levelStyles = [
            'h1' => ['line-height' => '1.2', 'letter-spacing' => '-.03em'],
            'h2' => ['line-height' => '1.3'],
            'h3' => ['line-height' => '1.4'],
            'h4' => ['line-height' => '1.4'],
            'h5' => ['line-height' => '1.4'],
            'h6' => ['line-height' => '1.4'],
        ];

        // ---- modifiers (ORDER = PRECEDENCE: faces, sizes, colour, layout, links) -----------------
        $compactOn = [];
        foreach ($levels as $level => [, $compactSize]) {
            $compactOn[$level] = ['font-size' => $tok('nm-heading-'.$level.'-compact-size', $compactSize)];
        }
        $modifiers = [
            // faces
            'silky' => ['group' => 'face', 'style' => $silky],
            'italic' => ['group' => 'face', 'style' => [...$silky, 'font-style' => 'italic']],
            'ui' => ['group' => 'face', 'style' => $ui],
            'label' => ['group' => 'face', 'style' => $label],
            'contact' => ['group' => 'face', 'style' => [...$ui, 'font-size' => '1.25rem']],
            // sizes
            'hero' => ['group' => 'size', 'style' => ['font-size' => $tok('nm-display-hero-size', 'clamp(2rem, 4vw, 3.6rem)'), 'line-height' => '1.12']],
            'display' => ['group' => 'size', 'style' => ['font-size' => $tok('nm-display-size', 'clamp(1.5rem, 2.8vw, 2.4rem)'), 'line-height' => '1.15']],
            'section' => ['group' => 'size', 'style' => ['font-size' => $tok('nm-display-section-size', 'clamp(1.125rem, 1.8vw, 1.5rem)'), 'line-height' => '1.25']],
            'compact' => ['group' => 'size', 'style' => [], 'on' => $compactOn],
            'small' => ['group' => 'size', 'style' => [
                'margin' => '0',
                'font-size' => $tok('nm-text-small-size', '.8rem'),
                'line-height' => $tok('nm-text-small-leading', '1.45'),
            ]],
            // colour
            'muted' => ['group' => 'color', 'style' => ['color' => $muted]],
            'active' => ['group' => 'color', 'style' => ['color' => $ink]],
            'accent' => ['group' => 'color', 'style' => ['color' => $accent]],
            'inverse' => ['group' => 'color', 'style' => ['color' => $inverse]],
            // layout
            'center' => ['group' => 'layout', 'style' => ['text-align' => 'center']],
            'measure' => ['group' => 'layout', 'style' => ['max-width' => $tok('nm-text-measure', '38rem')]],
            'spaced' => ['group' => 'layout', 'style' => ['margin-block-end' => $tok('nm-text-gap', '1em')]],
            'strong' => ['group' => 'weight', 'style' => ['font-weight' => '600']],
            // links
            'primary' => ['group' => 'link', 'style' => [
                'display' => 'inline',
                'color' => $accent,
                'font-weight' => '600',
                'text-decoration' => 'underline',
                'text-underline-offset' => '.18em',
            ]],
            'quiet' => ['group' => 'link', 'style' => ['color' => 'inherit', 'text-decoration' => 'none']],
        ];
        $faces = ['silky', 'italic', 'ui', 'label', 'contact'];

        // ---- tags (base voices) ---------------------------------
        $textMods = ['muted', 'active', 'accent', 'inverse', 'center', 'measure', 'spaced'];
        $headingMods = ['silky', 'italic', 'ui', 'label', 'hero', 'display', 'section', 'compact', ...$textMods];
        $tags = [
            'p' => ['element' => 'p', 'style' => $paragraph, 'modifiers' => ['small', 'strong', ...$textMods]],
            'lead' => ['element' => 'p', 'style' => [
                ...$paragraph,
                'font-size' => $tok('nm-text-lead-size', '17px'),
                'line-height' => $tok('nm-text-lead-leading', '1.55'),
            ], 'modifiers' => ['strong', ...$textMods]],
            'eyebrow' => ['element' => 'p', 'style' => [
                'color' => $muted,
                'font-family' => $bodyFont,
                'font-size' => $labelSize,
                'font-weight' => '600',
                'line-height' => '1.4',
                'letter-spacing' => '.14em',
                'text-transform' => 'uppercase',
            ], 'modifiers' => ['active', 'accent', 'inverse', 'center', 'spaced']],
            'meta' => ['element' => 'p', 'style' => [
                'margin' => '0',
                'color' => $muted,
                'font-family' => $bodyFont,
                'font-size' => $tok('nm-text-meta-size', '.6875rem'),
                'font-weight' => '400',
                'line-height' => '1.5',
                'letter-spacing' => '.12em',
                'text-transform' => 'uppercase',
            ], 'modifiers' => ['active', 'inverse', 'center', 'spaced']],
            'caption' => ['element' => 'figcaption', 'style' => [
                'color' => $muted,
                'font-size' => $tok('nm-text-small-size', '.8rem'),
                'line-height' => '1.4',
            ], 'modifiers' => ['active', 'inverse', 'center', 'spaced']],
            'quote' => ['element' => 'blockquote', 'style' => [
                ...$silky,
                'margin' => '0',
                'font-size' => $tok('nm-display-section-size', 'clamp(1.125rem, 1.8vw, 1.5rem)'),
                'line-height' => '1.3',
                'text-wrap' => 'pretty',
            ], 'modifiers' => ['italic', 'muted', 'active', 'inverse', 'center', 'measure', 'spaced']],
            'span' => ['element' => 'span', 'style' => [], 'modifiers' => ['small', 'strong', 'muted', 'active', 'accent', 'inverse']],
            'a' => ['element' => 'a', 'style' => [], 'modifiers' => ['primary', 'quiet', 'muted', 'active', 'accent', 'inverse']],
        ];
        foreach ($levels as $level => [$size]) {
            $tags[$level] = [
                'element' => $level,
                'style' => [...$heading, ...$levelStyles[$level], 'font-size' => $tok('nm-heading-'.$level.'-size', $size)],
                'modifiers' => $headingMods,
            ];
        }
        $tags['h1']['modifiers'][] = 'contact';

        // ---- raw CSS: states, media, script safety -------------------------------------------
        $rawCss = [
            '.nm-t-a:focus-visible{outline:2px solid currentColor;outline-offset:.18em;border-radius:2px}',
            '.nm-t--quiet:hover{text-decoration:underline}',
            '.nm-t:is(:lang(ar),:lang(fa),:lang(ur),:lang(he),:lang(ja),:lang(zh),:lang(ko),:lang(th)){letter-spacing:0}',
            '@media (prefers-contrast:more){.nm-t--muted,.nm-t-eyebrow,.nm-t-meta,.nm-t-caption{color:var(--text-primary,#111)}}',
        ];

        // ---- validate, then compile to one stylesheet ----------------------------------------
        $rule = static fn (string $selector, array $style): string => $style === [] ? '' : $selector.'{'
            .implode(';', array_map(static fn ($property, $value) => $property.':'.$value, array_keys($style), $style)).'}';
        $css = '';
        foreach ($tags as $name => $definition) {
            $tags[$name]['style'] = $clean($definition['style'], 'tag `'.$name.'`');
            $tags[$name]['allow'] = array_flip($definition['modifiers']);
            foreach ($definition['modifiers'] as $modifier) {
                if ($debug && ! isset($modifiers[$modifier])) {
                    throw new \InvalidArgumentException('Text component registry: tag `'.$name.'` lists unknown modifier `'.$modifier.'`.');
                }
            }
            $css .= $rule('.nm-t-'.$name, $tags[$name]['style']);
        }
        foreach ($modifiers as $name => $definition) {
            $css .= $rule('.nm-t--'.$name, $clean($definition['style'] ?? [], 'modifier `'.$name.'`'));
            foreach ($definition['on'] ?? [] as $onTag => $style) {
                $css .= $rule(':where(.nm-t-'.$onTag.').nm-t--'.$name, $clean($style, 'modifier `'.$name.'` on `'.$onTag.'`'));
            }
        }
        $css .= implode('', $rawCss);
        $allowedElements = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'div', 'a', 'small', 'strong', 'em', 'label', 'legend', 'figcaption', 'blockquote', 'li', 'dt', 'dd', 'summary'];

        // Write a human-readable catalogue once, only when the generated sidecar is missing.
        if (function_exists('base_path')) {
            $manifestPath = base_path('app/resources/components/text.view.php').'.md';
            if (! file_exists($manifestPath)) {
                $styleText = static fn (array $style): string => implode('; ', array_map(
                    static fn ($property, $value): string => $property.': '.$value,
                    array_keys($style),
                    array_values($style),
                ));
                $renderVariantRow = static function (string $tagName, ?string $modifier = null) use ($tags, $modifiers, $faces, $clean, $styleText): string {
                    $definition = $tags[$tagName];
                    $applied = $modifier === null ? [] : [$modifier];
                    foreach ($definition['implies'] ?? [] as $trigger => $implied) {
                        if ($modifier === $trigger && array_intersect($faces, $applied) === []) {
                            $applied[] = $implied;
                        }
                    }
                    $applied = array_values(array_filter(array_keys($modifiers), static fn (string $candidate): bool => in_array($candidate, $applied, true)));
                    $style = $definition['style'];
                    foreach ($applied as $appliedModifier) {
                        $style = array_replace($style, $clean($modifiers[$appliedModifier]['style'] ?? [], 'modifier `'.$appliedModifier.'`'));
                        if (isset($modifiers[$appliedModifier]['on'][$tagName])) {
                            $style = array_replace($style, $clean($modifiers[$appliedModifier]['on'][$tagName], 'modifier `'.$appliedModifier.'` on `'.$tagName.'`'));
                        }
                    }
                    $tag = $modifier === null ? $tagName : $tagName.'-'.$modifier;
                    $classes = 'nm-t nm-t-'.$tagName.($applied === [] ? '' : ' nm-t--'.implode(' nm-t--', $applied));

                    return '| `'.$tag.'` | `'.$definition['element'].'` | `'.$classes.'` | `'.$styleText($style).'` |';
                };
                $families = [
                    'Headings' => array_values(array_filter(array_keys($tags), static fn (string $name): bool => preg_match('/^h[1-6]$/D', $name) === 1)),
                    'Copy' => array_values(array_filter(array_keys($tags), static fn (string $name): bool => in_array($name, ['p', 'lead', 'eyebrow', 'meta', 'caption', 'quote'], true))),
                    'Inline' => array_values(array_filter(array_keys($tags), static fn (string $name): bool => in_array($name, ['span', 'a'], true))),
                ];
                $sections = [];
                foreach ($families as $family => $names) {
                    $rows = ['## '.$family, '', '| Tag | HTML | Classes | Resolved style |', '|---|---|---|---|'];
                    foreach ($names as $name) {
                        $rows[] = $renderVariantRow($name);
                        foreach ($tags[$name]['modifiers'] as $modifier) {
                            $rows[] = $renderVariantRow($name, $modifier);
                        }
                    }
                    $sections[] = implode(PHP_EOL, $rows);
                }
                $catalogue = '# Text component styles'.PHP_EOL.PHP_EOL
                    .'One row per base tag and allowed single modifier. Suffixes can be combined.'
                    .PHP_EOL.PHP_EOL.PHP_EOL
                    .implode(PHP_EOL.PHP_EOL.PHP_EOL, $sections)
                    .PHP_EOL.PHP_EOL.PHP_EOL
                    .'## `as` elements'.PHP_EOL
                    .implode(', ', $allowedElements).PHP_EOL;
                @file_put_contents($manifestPath, $catalogue, LOCK_EX);
            }
        }

        app()->instance('nm.text', (object) [
            'tags' => $tags,
            'faces' => $faces,
            'css' => $css,
            'debug' => $debug,
            'cache' => new \ArrayObject(),
            'elements' => array_flip($allowedElements),
        ]);
    }

    // ---- resolve this instance (cached per tag|as for the request) ----------------------------
    $nm = app('nm.text');
    $nmKey = (is_string($tag) ? $tag : '#').'|'.(is_string($as) ? $as : '');
    $nmResolved = $nm->cache[$nmKey] ?? null;

    if ($nmResolved === null) {
        $issues = [];
        $raw = is_string($tag) ? strtolower(trim($tag)) : '';
        if ($raw === '' || strlen($raw) > 48 || preg_match('/^[a-z][a-z0-9]*(?:-[a-z][a-z0-9]*)*$/D', $raw) !== 1) {
            $issues[] = 'malformed tag (expected e.g. "h2-hero-silky")';
            $raw = 'p';
        }
        $parts = explode('-', $raw);
        $base = array_shift($parts);
        if (! isset($nm->tags[$base])) {
            $issues[] = 'unknown base `'.$base.'` (available: '.implode(', ', array_keys($nm->tags)).')';
            $base = 'p';
            $parts = [];
        }
        $definition = $nm->tags[$base];
        $applied = [];
        foreach (array_unique($parts) as $part) {
            if (isset($definition['allow'][$part])) {
                $applied[] = $part;
            } else {
                $issues[] = '`'.$part.'` is not a modifier of `'.$base.'` (allowed: '.implode(', ', $definition['modifiers']).')';
            }
        }
        foreach ($definition['implies'] ?? [] as $trigger => $implied) {
            if (in_array($trigger, $applied, true) && array_intersect($nm->faces, $applied) === []) {
                $applied[] = $implied;
            }
        }
        $element = $definition['element'];
        if ($as !== null && $as !== '') {
            if (is_string($as) && isset($nm->elements[strtolower($as)])) {
                $element = strtolower($as);
            } else {
                $issues[] = '`as` must be one of: '.implode(', ', array_keys($nm->elements));
            }
        }
        if ($issues !== []) {
            $message = 'Text component tag ['.(is_string($tag) ? $tag : gettype($tag)).']: '.implode('; ', $issues).'.';
            if ($nm->debug) {
                throw new \InvalidArgumentException($message);
            }
            logger()->warning($message);
        }
        $nmResolved = [
            'element' => $element,
            'class' => 'nm-t nm-t-'.$base.($applied === [] ? '' : ' nm-t--'.implode(' nm-t--', $applied)),
        ];
        $nm->cache[$nmKey] = $nmResolved;
    }

    $nmElement = $nmResolved['element'];
    $nmAttributes = $attributes->class($nmResolved['class']);
@endphp
@once
<style data-nm-text>{!! $nm->css !!}</style>
@endonce
<{{ $nmElement }} {{ $nmAttributes }}>{{ $slot }}</{{ $nmElement }}>
