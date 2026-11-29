<?php
/**
 * GUM "here to Serve" name badge generator.
 *
 * Puts a first name, last name and optional nickname on the badge artwork and outputs a PDF:
 * landscape US Letter (11 x 8.5 in), artwork 7.5 x 6 in, centered.
 * The artwork holds two badges side by side; the name goes on both.
 *
 * CLI:  php badge.php "First" "Last" ["Nickname"] [--out=output.pdf] [--font=/path/font.ttf] [--size=53]
 * Web:  badge.php?first=First&last=Last&nick=Nickname   (nick is optional; add &download=1 to force a download)
 */

require __DIR__ . '/vendor/autoload.php';

// ---------------------------------------------------------------------------
// Config. Edit these, or override with environment variables.
// ---------------------------------------------------------------------------
$config = [
    // Badge artwork (blank, no placeholder name). 2250 x 1800 px at 300 dpi.
    'template'   => __DIR__ . '/assets/badge-template.png',

    // Name font. Drop a Gotham Rounded Medium .ttf into fonts/ and it is used
    // automatically. Otherwise the free Varela Round fallback is used.
    'font_file'  => getenv('BADGE_FONT') ?: null,
    // First match wins: any Gotham Rounded Medium .ttf in fonts/, then the free fallback.
    'font_candidates' => array_merge(
        glob(__DIR__ . '/fonts/Gotham*Medium*.ttf') ?: [],
        [__DIR__ . '/fonts/VarelaRound-Regular.ttf']   // free fallback for testing
    ),
    // Used, in order, for any line the main font can't fully draw (e.g. Chinese).
    // Noto Sans TC covers Traditional; Noto Sans SC covers Simplified (and most Traditional).
    'fallback_fonts' => [
        __DIR__ . '/fonts/NotoSansTC-Medium.ttf',
        __DIR__ . '/fonts/NotoSansSC-Medium.ttf',
    ],
    'font_cache' => __DIR__ . '/fonts/cache/',       // TCPDF converted fonts go here (must be writable)
    'font_size'  => 53,                              // points
    'color'      => [255, 255, 255],                 // white

    // Geometry, in inches.
    'page_w'     => 11.0,
    'page_h'     => 8.5,
    'art_w'      => 7.5,
    'art_h'      => 6.0,
    'badges'     => 2,          // badges across the artwork
    // Baselines of the name lines, measured from the top of the artwork
    // (taken from output_sample.pdf).
    'baseline_first' => 3.1667,
    'baseline_last'  => 4.0033,
    'baseline_nick'  => 4.84,   // optional 3rd line, same spacing as first-to-last
    'x_offset'       => -0.07,  // nudge names left/right (in). -0.07 matches output_sample.pdf
    'side_margin'    => 0.2,    // min space left/right of a name inside one badge; long names shrink to fit
];

// ---------------------------------------------------------------------------
// Input
// ---------------------------------------------------------------------------
$isCli = PHP_SAPI === 'cli';
$output = null;

if ($isCli) {
    $pos = [];
    foreach (array_slice($argv, 1) as $arg) {
        if (preg_match('/^--font=(.+)$/', $arg, $m)) {
            $config['font_file'] = $m[1];
        } elseif (preg_match('/^--out=(.+)$/', $arg, $m)) {
            $output = $m[1];
        } elseif (preg_match('/^--size=([\d.]+)$/', $arg, $m)) {
            $config['font_size'] = (float) $m[1];
        } else {
            $pos[] = $arg;
        }
    }
    if (count($pos) < 2) {
        fwrite(STDERR, "Usage: php badge.php \"First\" \"Last\" [\"Nickname\"] [--out=output.pdf] [--font=/path/font.ttf] [--size=53]\n");
        exit(1);
    }
    [$first, $last] = $pos;
    $nick = $pos[2] ?? '';
    // Older usage: a 3rd argument ending in .pdf is the output file.
    if (preg_match('/\.pdf$/i', $nick)) {
        $output = $output ?: $nick;
        $nick = $pos[3] ?? '';
    }
} else {
    $first = (string) ($_GET['first'] ?? '');
    $last  = (string) ($_GET['last'] ?? '');
    $nick  = (string) ($_GET['nick'] ?? $_GET['nickname'] ?? '');
}

$first = trim(preg_replace('/\s+/u', ' ', $first));
$last  = trim(preg_replace('/\s+/u', ' ', $last));
$nick  = trim(preg_replace('/\s+/u', ' ', $nick));
if ($first === '' && $last === '') {
    if (!$isCli) {
        http_response_code(400);
        header('Content-Type: text/plain');
    }
    echo "Missing name. Pass first and last.\n";
    exit(1);
}

// ---------------------------------------------------------------------------
// Build PDF
// ---------------------------------------------------------------------------
$pdf = buildBadgePdf($first, $last, $nick, $config);

$slug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', "$first $last"), '-') ?: 'badge';
if ($isCli) {
    $output = $output ?: getcwd() . "/badge-$slug.pdf";
    if ($output[0] !== '/' && !preg_match('/^[A-Za-z]:\\\\/', $output)) {
        $output = getcwd() . '/' . $output;   // TCPDF needs an absolute path
    }
    $pdf->Output($output, 'F');
    echo "Saved $output\n";
} else {
    $pdf->Output("badge-$slug.pdf", !empty($_GET['download']) ? 'D' : 'I');
}

// ---------------------------------------------------------------------------

function buildBadgePdf(string $first, string $last, string $nick, array $c): TCPDF
{
    $pdf = new TCPDF('L', 'in', [$c['page_w'], $c['page_h']], true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(false, 0);
    $pdf->setCellPaddings(0, 0, 0, 0);
    $pdf->SetCreator('GUM badge generator');
    $pdf->SetTitle(trim("$first $last") . ' name badge');
    $pdf->AddPage('L', [$c['page_w'], $c['page_h']]);

    // Artwork, centered on the page.
    $x0 = ($c['page_w'] - $c['art_w']) / 2;
    $y0 = ($c['page_h'] - $c['art_h']) / 2;
    $pdf->Image($c['template'], $x0, $y0, $c['art_w'], $c['art_h'], 'PNG', '', '', false, 300);

    // Font.
    $family = loadFont($pdf, $c);
    $pdf->SetTextColor(...$c['color']);

    $badgeW = $c['art_w'] / $c['badges'];
    $maxW   = $badgeW - 2 * $c['side_margin'];

    // Lines the main font can't draw (e.g. Chinese) all share one fallback font,
    // the first that has every character they need, so the badge looks consistent.
    $entries = array_filter(
        [[$first, $c['baseline_first']], [$last, $c['baseline_last']], [$nick, $c['baseline_nick']]],
        fn($e) => $e[0] !== ''
    );
    $needFallback = implode('', array_filter(array_column($entries, 0), fn($t) => !fontCovers($pdf, $family, $t)));
    $fallback = $needFallback === '' ? $family : pickFamily($pdf, $needFallback, $family, $c);

    $lines = [];
    foreach ($entries as [$text, $baseline]) {
        $fam = fontCovers($pdf, $family, $text) ? $family : $fallback;
        // Configured size, shrunk only if the line is too wide for the badge.
        $pdf->SetFont($fam, '', $c['font_size']);
        $w = $pdf->GetStringWidth($text);
        $size = $w > $maxW ? floor($c['font_size'] * $maxW / $w * 10) / 10 : $c['font_size'];
        $lines[] = [$text, $baseline, $size, $fam];
    }

    for ($i = 0; $i < $c['badges']; $i++) {
        $bx = $x0 + $i * $badgeW + $c['x_offset'];
        foreach ($lines as [$text, $baseline, $size, $fam]) {
            $pdf->SetFont($fam, '', $size);
            $pdf->SetXY($bx, $y0 + $baseline);
            // calign 'L' = the Y position is the font baseline.
            $pdf->Cell($badgeW, 0, $text, 0, 0, 'C', false, '', 0, false, 'L', 'T');
        }
    }
    return $pdf;
}

function loadFont(TCPDF $pdf, array $c): string
{
    // An explicit font must work. Otherwise try each candidate and skip any that
    // TCPDF can't read (e.g. a CFF-based OpenType font saved with a .ttf name).
    $candidates = $c['font_file'] ? [$c['font_file']] : $c['font_candidates'];
    foreach ($candidates as $file) {
        if ($name = registerFont($pdf, $file, $c['font_cache'])) {
            return $name;
        }
    }
    throw new RuntimeException('No usable font found. Put a TrueType (.ttf) file in fonts/ or pass --font=.');
}

/** True if font family $fam has a glyph for every non-space character in $text. */
function fontCovers(TCPDF $pdf, string $fam, string $text): bool
{
    foreach (array_unique(preg_split('//u', preg_replace('/\s+/u', '', $text), -1, PREG_SPLIT_NO_EMPTY)) as $ch) {
        if (!$pdf->isCharDefined(mb_ord($ch, 'UTF-8'), $fam)) {
            return false;
        }
    }
    return true;
}

/** Returns the main font if it covers $text, else the first fallback font that does. */
function pickFamily(TCPDF $pdf, string $text, string $primary, array $c): string
{
    if (fontCovers($pdf, $primary, $text)) {
        return $primary;
    }
    $last = $primary;
    foreach ($c['fallback_fonts'] as $file) {
        if ($fam = registerFont($pdf, $file, $c['font_cache'])) {
            if (fontCovers($pdf, $fam, $text)) {
                return $fam;
            }
            $last = $fam;
        }
    }
    error_log("No font has every character in \"$text\"; some may be missing.");
    return $last;
}

/** Converts a .ttf for TCPDF (cached after the first time) and registers it. Returns its family name or null. */
function registerFont(TCPDF $pdf, string $file, string $cache): ?string
{
    if (!is_file($file)) {
        return null;
    }
    if (file_get_contents($file, false, null, 0, 4) === 'OTTO') {
        error_log("Skipping $file: it is OpenType/CFF, which TCPDF can't embed. See README to convert it.");
        return null;
    }
    if (!is_dir($cache)) {
        mkdir($cache, 0775, true);
    }
    $name = TCPDF_FONTS::addTTFfont($file, 'TrueTypeUnicode', '', 32, $cache);
    if (!$name) {
        error_log("Skipping $file: TCPDF could not read it.");
        return null;
    }
    $pdf->AddFont($name, '', $cache . $name . '.php');
    return $name;
}
