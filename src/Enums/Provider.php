<?php

declare(strict_types=1);

namespace ToSVG\Enums;

enum Provider: string
{
    case Rembg = 'rembg';
    case WithoutBg = 'withoutbg';
}
