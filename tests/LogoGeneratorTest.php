<?php
declare(strict_types=1);

use App\Services\LogoGenerator;
use App\Services\SvgSanitizer;

/**
 * Generator determinism, layer shape and safe SVG output.
 */
class LogoGeneratorTest
{
    public static function run(): array
    {
        $assertions = 0;
        $brief = [
            'company_name' => 'Nova Coffee',
            'tagline'      => 'Slow mornings',
            'industry'     => 'food',
            'mood'         => ['warm', 'bold'],
            'symbol_style' => 'abstract',
            'audience'     => 'remote founders',
        ];
        $palette = ['name' => 'Test', 'colors' => ['#111111', '#222222', '#333333', '#444444', '#ffffff']];

        $setA = LogoGenerator::generate(4242, $brief, $palette);
        $setB = LogoGenerator::generate(4242, $brief, $palette);
        test_assert(count($setA) === LogoGenerator::CONCEPT_COUNT, 'generates six concepts', $assertions);
        test_assert(json_encode($setA) === json_encode($setB), 'same seed produces identical concepts (deterministic)', $assertions);

        foreach ($setA as $concept) {
            test_assert(!empty($concept['layers']), 'concept ' . $concept['title'] . ' has layers', $assertions);
            foreach ($concept['layers'] as $layer) {
                test_assert(in_array($layer['kind'] ?? '', ['shape', 'text']), 'layer kind valid', $assertions);
            }
            $svg = LogoGenerator::buildSvg($concept['layers'], ['lockup' => $concept['lockup'], 'aria' => $concept['title']]);
            test_assert(str_starts_with(trim($svg), '<svg'), 'svg starts with <svg>', $assertions);
            test_assert(str_contains($svg, 'Nova Coffee') || !empty($concept['layers']), 'content present', $assertions);
            // Sanitizer must accept the output unchanged in essentials.
            $clean = SvgSanitizer::clean($svg);
            test_assert(str_contains($clean, '<svg'), 'sanitizer accepts generator SVG', $assertions);
        }

        // Editor rebuild path with overrides.
        [$layers, $meta] = LogoGenerator::layersFor($setA[0]['seed'], $brief, $palette, 'badge', [
            'name' => 'Overridden Name', 'font' => 'mono', 'palette_colors' => ['#abcdef'],
        ]);
        test_assert(!empty($layers), 'editor rebuild returns layers', $assertions);
        test_assert(($meta['font'] ?? '') === 'mono', 'font override applied', $assertions);

        // Lockup aspect ratios are fixed and preserved in the exported viewBox.
        foreach (['horizontal' => [640, 320], 'vertical' => [512, 512], 'badge' => [512, 512]] as $lockup => [$w, $h]) {
            [$vw, $vh, $vb] = LogoGenerator::viewBox($lockup);
            test_assert($vw === $w && $vh === $h, "{$lockup} lockup keeps {$w}x{$h} aspect ratio", $assertions);
            $svg = LogoGenerator::buildSvg($setA[0]['layers'], ['lockup' => $lockup]);
            test_assert(str_contains($svg, 'viewBox="' . $vb . '"'), "{$lockup} SVG carries its viewBox", $assertions);
        }

        return ['assertions' => $assertions];
    }
}
