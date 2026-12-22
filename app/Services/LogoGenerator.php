<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Deterministic local procedural SVG generator.
 *
 * Given a brief (company, mood, palette preference, symbol style) and a seed,
 * it always produces the same concept set. It draws original geometric marks
 * with safe elements only; the output passes through SvgSanitizer before use.
 * No external AI provider is called; a provider adapter slot exists in the
 * settings area but stays disabled until an owner configures consented access.
 */
class LogoGenerator
{
    public const CONCEPT_COUNT = 6;

    public const STYLES = [
        'monogram'  => 'Monogram mark',
        'abstract'  => 'Abstract shapes',
        'wordmark'  => 'Typographic wordmark',
        'geometric' => 'Geometric grid',
        'badge'     => 'Classic badge',
        'emblem'   => 'Hexagon emblem',
    ];

    public const FONTS = [
        'sans'   => "Helvetica, Arial, sans-serif",
        'serif'  => "Georgia, 'Times New Roman', serif",
        'mono'   => "'Courier New', ui-monospace, monospace",
        'display' => "Georgia, 'Palatino Linotype', serif",
    ];

    public const LOCKUPS = ['horizontal' => 'Horizontal', 'vertical' => 'Vertical', 'badge' => 'Badge'];

    public static function fontList(): array
    {
        return self::FONTS;
    }

    public static function styleList(): array
    {
        return self::STYLES;
    }

    /**
     * Generate concept payloads (not persisted here; controller persists rows).
     * Each concept: title, style_key, seed, lockup, layers[], summary[].
     */
    public static function generate(int $seedBase, array $brief, array $palette): array
    {
        $styles = array_keys(self::STYLES);
        $concepts = [];
        for ($seq = 1; $seq <= self::CONCEPT_COUNT; $seq++) {
            $seed = ($seedBase << 8) + ($seq * 2654435761 % 100000);
            $style = $styles[($seq - 1) % count($styles)];
            $lockup = $seq <= 2 ? 'horizontal' : ($seq <= 4 ? 'vertical' : ($style === 'badge' ? 'badge' : 'vertical'));
            $lockup = in_array($style, ['badge', 'emblem'], true) ? 'badge' : $lockup;
            [$layers, $meta] = self::layersFor($seed, $brief, $palette, $lockup, []);
            $concepts[] = [
                'title'    => ucfirst($style) . ' ' . self::roman($seq),
                'style_key' => $style,
                'seed'     => $seed,
                'lockup'   => $lockup,
                'layers'   => $layers,
                'summary'  => $meta,
            ];
        }
        return $concepts;
    }

    /** Rebuild layers for a concept under editor overrides (colors, font, lockup, text). */
    public static function layersFor(int $seed, array $brief, array $palette, string $lockup, array $overrides): array
    {
        mt_srand($seed);
        $slots = self::slots($palette);
        if (!empty($overrides['palette_colors']) && is_array($overrides['palette_colors'])) {
            foreach ($overrides['palette_colors'] as $i => $hex) {
                if (isset($slots[$i]) && preg_match('/^#[0-9a-fA-F]{3,6}$/', (string)$hex)) {
                    $slots[$i] = strtolower($hex);
                }
            }
        }
        $font = $overrides['font'] ?? (mt_rand(0, 1) ? 'sans' : 'serif');
        if (!isset(self::FONTS[$font])) {
            $font = 'sans';
        }
        $name = mb_substr(trim((string)($overrides['name'] ?? $brief['company_name'] ?? 'Brand')), 0, 28);
        $tagline = mb_substr(trim((string)($overrides['tagline'] ?? $brief['tagline'] ?? '')), 0, 60);
        $showTagline = $overrides['show_tagline'] ?? ($tagline !== '');
        $style = $overrides['style_key'] ?? 'abstract';

        $mark = self::mark($style, $slots, $lockup);
        $text = self::textLayers($style, $lockup, $name, $tagline, $font, $slots, (bool)$showTagline);
        $layers = array_merge($mark, $text);
        $hidden = $overrides['hidden_layers'] ?? [];
        foreach ($layers as $i => $layer) {
            $layers[$i]['visible'] = empty($hidden[$i]) ? 1 : 0;
        }
        $meta = [
            'slots'      => $slots,
            'font'       => $font,
            'style_key'  => $style,
            'lockup'     => $lockup,
            'company'    => $name,
            'mood'       => $brief['mood'] ?? [],
            'industry'  => $brief['industry'] ?? '',
        ];
        return [$layers, $meta];
    }

    public static function slots(array $palette): array
    {
        $colors = $palette['colors'] ?? [];
        if (is_string($colors)) {
            $colors = json_decode($colors, true) ?: [];
        }
        $fallback = ['#4f46e5', '#7c3aed', '#0ea5e9', '#0f172a', '#f8fafc'];
        $slots = [];
        for ($i = 0; $i < 5; $i++) {
            $slots[$i] = $colors[$i] ?? $fallback[$i];
        }
        return $slots;
    }

    private static function mark(string $style, array $c, string $lockup): array
    {
        [$cx, $cy, $unit] = self::markAnchor($lockup);
        $layers = [];
        switch ($style) {
            case 'monogram':
                $filled = mt_rand(0, 1) === 1;
                $layers[] = [
                    'kind' => 'shape', 'shape' => 'circle',
                    'attrs' => ['cx' => $cx, 'cy' => $cy, 'r' => $unit, 'fill' => $filled ? $c[0] : 'none', 'stroke' => $filled ? 'none' : $c[0], 'stroke-width' => 10],
                    'z' => 1,
                ];
                if (mt_rand(0, 1)) {
                    $layers[] = [
                        'kind' => 'shape', 'shape' => 'circle',
                        'attrs' => ['cx' => $cx, 'cy' => $cy, 'r' => $unit + 18, 'fill' => 'none', 'stroke' => $c[2], 'stroke-width' => 4, 'opacity' => 0.7],
                        'z' => 0,
                    ];
                }
                break;

            case 'abstract':
                $layers[] = ['kind' => 'shape', 'shape' => 'circle',
                    'attrs' => ['cx' => $cx - 34, 'cy' => $cy - 26, 'r' => $unit * 0.72, 'fill' => $c[0], 'opacity' => 0.92], 'z' => 1];
                $layers[] = ['kind' => 'shape', 'shape' => 'circle',
                    'attrs' => ['cx' => $cx + 30, 'cy' => $cy - 12, 'r' => $unit * 0.55, 'fill' => $c[1], 'opacity' => 0.85], 'z' => 2];
                $ax1 = $cx - 48; $ay1 = $cy + 42; $ax2 = $cx; $ay2 = $cy - 34; $ax3 = $cx + 52; $ay3 = $cy + 40;
                $layers[] = ['kind' => 'shape', 'shape' => 'path',
                    'attrs' => ['d' => "M {$ax1} {$ay1} Q {$ax2} {$ay2} {$ax3} {$ay3}", 'fill' => 'none', 'stroke' => $c[2], 'stroke-width' => 9, 'stroke-linecap' => 'round'], 'z' => 3];
                break;

            case 'wordmark':
                $layers[] = ['kind' => 'shape', 'shape' => 'rect',
                    'attrs' => ['x' => $cx - $unit, 'y' => $cy + $unit * 0.55, 'width' => $unit * 2, 'height' => 10, 'rx' => 5, 'fill' => $c[0]], 'z' => 1];
                break;

            case 'geometric':
                for ($i = 0; $i < 6; $i++) {
                    $gx = $cx - 52 + ($i % 3) * 52;
                    $gy = $cy - 34 + intdiv($i, 3) * 52;
                    $layers[] = ['kind' => 'shape', 'shape' => mt_rand(0, 1) ? 'rect' : 'circle',
                        'attrs' => mt_rand(0, 1)
                            ? ['x' => $gx - 15, 'y' => $gy - 15, 'width' => 30, 'height' => 30, 'rx' => 6, 'fill' => $c[$i % 3], 'opacity' => $i === 4 ? 1 : 0.75]
                            : ['cx' => $gx, 'cy' => $gy, 'r' => 15, 'fill' => $c[$i % 3], 'opacity' => $i === 4 ? 1 : 0.75],
                        'z' => 1];
                }
                break;

            case 'badge':
                $layers[] = ['kind' => 'shape', 'shape' => 'circle',
                    'attrs' => ['cx' => $cx, 'cy' => $cy, 'r' => $unit + 26, 'fill' => 'none', 'stroke' => $c[0], 'stroke-width' => 8], 'z' => 0];
                $layers[] = ['kind' => 'shape', 'shape' => 'circle',
                    'attrs' => ['cx' => $cx, 'cy' => $cy, 'r' => $unit + 10, 'fill' => 'none', 'stroke' => $c[2], 'stroke-width' => 2, 'opacity' => 0.8], 'z' => 0];
                for ($i = 0; $i < 8; $i++) {
                    $a = deg2rad($i * 45);
                    $dx = $cx + cos($a) * ($unit + 38);
                    $dy = $cy + sin($a) * ($unit + 38);
                    $layers[] = ['kind' => 'shape', 'shape' => 'circle',
                        'attrs' => ['cx' => round($dx, 1), 'cy' => round($dy, 1), 'r' => 4, 'fill' => $c[1]], 'z' => 0];
                }
                break;

            case 'emblem':
            default:
                $layers[] = ['kind' => 'shape', 'shape' => 'polygon',
                    'attrs' => ['points' => self::hexPoints($cx, $cy, $unit + 14), 'fill' => 'none', 'stroke' => $c[0], 'stroke-width' => 7, 'stroke-linejoin' => 'round'], 'z' => 0];
                $layers[] = ['kind' => 'shape', 'shape' => 'circle',
                    'attrs' => ['cx' => $cx, 'cy' => $cy, 'r' => $unit * 0.55, 'fill' => $c[1], 'opacity' => 0.9], 'z' => 1];
                break;
        }
        return $layers;
    }

    private static function textLayers(string $style, string $lockup, string $name, string $tagline, string $fontKey, array $c, bool $showTagline): array
    {
        $font = self::FONTS[$fontKey];
        $layers = [];
        if ($lockup === 'horizontal') {
            $anchor = 'start';
            $x = 318;
            $layers[] = ['kind' => 'text', 'content' => $name,
                'attrs' => ['x' => $x, 'y' => 156, 'font-family' => $font, 'font-size' => 52, 'font-weight' => '700', 'text-anchor' => $anchor, 'fill' => $c[3], 'letter-spacing' => 1], 'z' => 5];
            if ($showTagline && $tagline !== '') {
                $layers[] = ['kind' => 'text', 'content' => $tagline,
                    'attrs' => ['x' => $x, 'y' => 198, 'font-family' => $font, 'font-size' => 22, 'font-weight' => '400', 'text-anchor' => $anchor, 'fill' => $c[1], 'letter-spacing' => 0.5], 'z' => 5];
            }
            return $layers;
        }
        if ($style === 'badge') {
            $layers[] = ['kind' => 'text', 'content' => mb_strtoupper($name),
                'attrs' => ['x' => 256, 'y' => 248, 'font-family' => $font, 'font-size' => 34, 'font-weight' => '700', 'text-anchor' => 'middle', 'fill' => $c[3], 'letter-spacing' => 2], 'z' => 5];
            if ($showTagline && $tagline !== '') {
                $layers[] = ['kind' => 'text', 'content' => $tagline,
                    'attrs' => ['x' => 256, 'y' => 288, 'font-family' => $font, 'font-size' => 18, 'text-anchor' => 'middle', 'fill' => $c[1]], 'z' => 5];
            }
            return $layers;
        }
        $layers[] = ['kind' => 'text', 'content' => $name,
            'attrs' => ['x' => 256, 'y' => 392, 'font-family' => $font, 'font-size' => 44, 'font-weight' => '700', 'text-anchor' => 'middle', 'fill' => $c[3], 'letter-spacing' => 1], 'z' => 5];
        if ($showTagline && $tagline !== '') {
            $layers[] = ['kind' => 'text', 'content' => $tagline,
                'attrs' => ['x' => 256, 'y' => 428, 'font-family' => $font, 'font-size' => 20, 'text-anchor' => 'middle', 'fill' => $c[1]], 'z' => 5];
        }
        return $layers;
    }

    private static function markAnchor(string $lockup): array
    {
        if ($lockup === 'horizontal') {
            return [168, 160, 82];
        }
        if ($lockup === 'badge') {
            return [256, 218, 78];
        }
        return [256, 188, 78];
    }

    private static function hexPoints(int $cx, int $cy, int $r): string
    {
        $points = [];
        for ($i = 0; $i < 6; $i++) {
            $a = deg2rad(60 * $i - 90);
            $points[] = round($cx + $r * cos($a), 1) . ',' . round($cy + $r * sin($a), 1);
        }
        return implode(' ', $points);
    }

    public static function viewBox(string $lockup): array
    {
        if ($lockup === 'horizontal') {
            return [640, 320, '0 0 640 320'];
        }
        return [512, 512, '0 0 512 512'];
    }

    /** Render layers to safe SVG markup. `backdrop` is preview-only and never exported. */
    public static function buildSvg(array $layers, array $opts = []): string
    {
        $lockup = $opts['lockup'] ?? 'horizontal';
        [$w, $h, $vb] = self::viewBox($lockup);
        $aria = trim((string)($opts['aria'] ?? 'Logo concept'));
        $out = [];
        $out[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $vb . '" width="' . $w . '" height="' . $h . '" role="img" aria-label="' . e($aria) . '">';
        if (!empty($opts['backdrop'])) {
            $dark = !empty($opts['dark']);
            $out[] = '<rect width="' . $w . '" height="' . $h . '" fill="' . ($dark ? '#0f172a' : '#ffffff') . '"/>';
        }
        usort($layers, fn($a, $b) => ($a['z'] ?? 0) <=> ($b['z'] ?? 0));
        foreach ($layers as $layer) {
            if (empty($layer['visible'])) {
                continue;
            }
            $out[] = self::renderNode($layer);
        }
        $out[] = '</svg>';
        return implode("\n", $out);
    }

    private static function renderNode(array $layer): string
    {
        if (($layer['kind'] ?? '') === 'text') {
            $attrs = self::attrs($layer['attrs'] ?? []);
            $content = e((string)($layer['content'] ?? ''));
            return '<text ' . $attrs . '>' . $content . '</text>';
        }
        $shape = $layer['shape'] ?? 'circle';
        $allowed = ['circle', 'rect', 'ellipse', 'line', 'polygon', 'path', 'polyline'];
        if (!in_array($shape, $allowed, true)) {
            $shape = 'circle';
        }
        return '<' . $shape . ' ' . self::attrs($layer['attrs'] ?? []) . '/>';
    }

    private static function attrs(array $attrs): string
    {
        $allowed = ['cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'd', 'points', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'opacity', 'font-family', 'font-size', 'font-weight', 'text-anchor', 'letter-spacing'];
        $pairs = [];
        foreach ($attrs as $name => $value) {
            if (!in_array($name, $allowed, true)) {
                continue;
            }
            $pairs[] = $name . '="' . htmlspecialchars((string)$value, ENT_QUOTES) . '"';
        }
        return implode(' ', $pairs);
    }

    private static function roman(int $num): string
    {
        $map = [10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];
        $out = '';
        foreach ($map as $value => $symbol) {
            while ($num >= $value) {
                $out .= $symbol;
                $num -= $value;
            }
        }
        return $out ?: 'I';
    }
}
