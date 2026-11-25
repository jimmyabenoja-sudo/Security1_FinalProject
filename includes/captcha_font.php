<?php
/**
 * Tiny bitmap font used to draw the distorted CAPTCHA as SVG rectangles.
 *
 * The SVG contains only rectangles, lines and circles; the letters are never
 * written as text nodes in the image source.
 */

function captcha_font_map()
{
    static $font = null;

    if ($font !== null) {
        return $font;
    }

    $font = [
        'A' => ['01110', '10001', '10001', '11111', '10001', '10001', '10001'],
        'B' => ['11110', '10001', '10001', '11110', '10001', '10001', '11110'],
        'C' => ['01111', '10000', '10000', '10000', '10000', '10000', '01111'],
        'D' => ['11110', '10001', '10001', '10001', '10001', '10001', '11110'],
        'E' => ['11111', '10000', '10000', '11110', '10000', '10000', '11111'],
        'F' => ['11111', '10000', '10000', '11110', '10000', '10000', '10000'],
        'G' => ['01111', '10000', '10000', '10111', '10001', '10001', '01111'],
        'H' => ['10001', '10001', '10001', '11111', '10001', '10001', '10001'],
        'I' => ['11111', '00100', '00100', '00100', '00100', '00100', '11111'],
        'J' => ['00111', '00010', '00010', '00010', '00010', '10010', '01100'],
        'K' => ['10001', '10010', '10100', '11000', '10100', '10010', '10001'],
        'L' => ['10000', '10000', '10000', '10000', '10000', '10000', '11111'],
        'M' => ['10001', '11011', '10101', '10101', '10001', '10001', '10001'],
        'N' => ['10001', '11001', '11001', '10101', '10011', '10011', '10001'],
        'O' => ['01110', '10001', '10001', '10001', '10001', '10001', '01110'],
        'P' => ['11110', '10001', '10001', '11110', '10000', '10000', '10000'],
        'Q' => ['01110', '10001', '10001', '10001', '10101', '10010', '01101'],
        'R' => ['11110', '10001', '10001', '11110', '10100', '10010', '10001'],
        'S' => ['01111', '10000', '10000', '01110', '00001', '00001', '11110'],
        'T' => ['11111', '00100', '00100', '00100', '00100', '00100', '00100'],
        'U' => ['10001', '10001', '10001', '10001', '10001', '10001', '01110'],
        'V' => ['10001', '10001', '10001', '10001', '10001', '01010', '00100'],
        'W' => ['10001', '10001', '10001', '10101', '10101', '11011', '10001'],
        'X' => ['10001', '10001', '01010', '00100', '01010', '10001', '10001'],
        'Y' => ['10001', '10001', '01010', '00100', '00100', '00100', '00100'],
        'Z' => ['11111', '00001', '00010', '00100', '01000', '10000', '11111'],
    ];

    return $font;
}

function captcha_render_svg($code)
{
    $font = captcha_font_map();
    $code = strtoupper((string) $code);
    $letters = str_split($code);

    $width = 260;
    $height = 90;
    $scale = 5.0;
    $letterWidth = 5 * $scale;
    $gap = 14;
    $totalWidth = (count($letters) * $letterWidth) + ((count($letters) - 1) * $gap);
    $startX = max(10, ($width - $totalWidth) / 2);
    $startY = ($height - (7 * $scale)) / 2;
    $seed = random_int(1, 999999);

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height
        . '" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="CAPTCHA challenge">';

    $svg .= '<defs>'
        . '<filter id="captcha-distort" x="-25%" y="-25%" width="150%" height="150%">'
        . '<feTurbulence type="fractalNoise" baseFrequency="0.014 0.09" numOctaves="2" seed="' . $seed . '" result="noise"/>'
        . '<feDisplacementMap in="SourceGraphic" in2="noise" scale="3.2" xChannelSelector="R" yChannelSelector="G"/>'
        . '</filter>'
        . '<linearGradient id="captcha-bg" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="#f8fafc"/>'
        . '<stop offset="100%" stop-color="#dbeafe"/>'
        . '</linearGradient>'
        . '</defs>';

    $svg .= '<rect width="' . $width . '" height="' . $height . '" fill="url(#captcha-bg)"/>';

    // Background noise lines.
    for ($i = 0; $i < 6; $i++) {
        $svg .= '<line x1="' . random_int(0, $width) . '" y1="' . random_int(0, $height)
            . '" x2="' . random_int(0, $width) . '" y2="' . random_int(0, $height)
            . '" stroke="#64748b" stroke-width="' . random_int(1, 2)
            . '" opacity="' . (random_int(12, 28) / 100) . '"/>';
    }

    // Background speckles.
    for ($i = 0; $i < 38; $i++) {
        $svg .= '<circle cx="' . random_int(0, $width) . '" cy="' . random_int(0, $height)
            . '" r="' . random_int(1, 2) . '" fill="#1e3a8a" opacity="' . (random_int(8, 24) / 100) . '"/>';
    }

    $palette = ['#0f172a', '#1e3a8a', '#1d4ed8', '#0f2a6b'];
    $svg .= '<g filter="url(#captcha-distort)">';

    foreach ($letters as $index => $letter) {
        if (!isset($font[$letter])) {
            continue;
        }

        $x = $startX + ($index * ($letterWidth + $gap));
        $y = $startY + random_int(-4, 4);
        $rotate = random_int(-13, 13);
        $skew = random_int(-10, 10);
        $color = $palette[random_int(0, count($palette) - 1)];

        $svg .= '<g transform="translate(' . round($x, 2) . ' ' . round($y, 2)
            . ') rotate(' . $rotate . ') skewX(' . $skew . ')">';

        foreach ($font[$letter] as $rowIndex => $row) {
            $length = strlen($row);

            for ($column = 0; $column < $length; $column++) {
                if ($row[$column] !== '1') {
                    continue;
                }

                $px = ($column * $scale) + (random_int(-10, 10) / 40);
                $py = ($rowIndex * $scale) + (random_int(-10, 10) / 40);
                $size = $scale - 0.7;

                $svg .= '<rect x="' . round($px, 2) . '" y="' . round($py, 2)
                    . '" width="' . $size . '" height="' . $size
                    . '" rx="0.7" fill="' . $color . '"/>';
            }
        }

        $svg .= '</g>';
    }

    $svg .= '</g>';

    // Foreground scratches.
    for ($i = 0; $i < 4; $i++) {
        $svg .= '<line x1="' . random_int(0, $width) . '" y1="' . random_int(0, $height)
            . '" x2="' . random_int(0, $width) . '" y2="' . random_int(0, $height)
            . '" stroke="#334155" stroke-width="' . random_int(1, 2)
            . '" opacity="' . (random_int(10, 22) / 100) . '"/>';
    }

    $svg .= '</svg>';

    return $svg;
}
