<?php
declare(strict_types=1);

use App\Services\SvgSanitizer;

/**
 * Unsafe markup rejection: scripts, handlers, external/javascript hrefs,
 * comments and forbidden elements must not survive cleaning.
 */
class SvgSanitizerTest
{
    public static function run(): array
    {
        $assertions = 0;

        $unsafe = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
            <!-- evil comment -->
            <script>alert(1)</script>
            <circle cx="10" cy="10" r="5" onclick="alert(1)" fill="#111"/>
            <use href="javascript:alert(1)"/>
            <foreignObject><div>x</div></foreignObject>
            <rect x="0" y="0" width="10" height="10" style="background:url(javascript:alert(1))"/>
        </svg>';

        $cleaned = SvgSanitizer::clean($unsafe);
        test_assert(!str_contains($cleaned, '<script'), 'script removed', $assertions);
        test_assert(!str_contains($cleaned, 'onclick'), 'event handler removed', $assertions);
        test_assert(!str_contains($cleaned, 'javascript:'), 'javascript URL removed', $assertions);
        test_assert(!str_contains($cleaned, 'foreignObject'), 'foreignObject removed', $assertions);
        test_assert(!str_contains($cleaned, '<!--'), 'comment removed', $assertions);
        test_assert(!str_contains($cleaned, 'style='), 'style attribute removed', $assertions);
        test_assert(str_contains($cleaned, '<circle'), 'safe element kept', $assertions);

        $valid = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><circle cx="256" cy="256" r="80" fill="#4f46e5"/><text x="256" y="380" text-anchor="middle" font-family="Georgia" font-size="40" fill="#0f172a">Nova</text></svg>';
        $cleanValid = SvgSanitizer::clean($valid);
        test_assert(str_contains($cleanValid, 'Nova'), 'valid text preserved', $assertions);

        $invalid = '<html><body><p>not svg</p></body></html>';
        $rejected = false;
        try { SvgSanitizer::clean($invalid); } catch (\Throwable $e) { $rejected = true; }
        test_assert($rejected, 'non-SVG markup rejected', $assertions);

        return ['assertions' => $assertions];
    }
}
