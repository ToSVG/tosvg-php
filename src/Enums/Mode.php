<?php

declare(strict_types=1);

namespace ToSVG\Enums;

enum Mode: string
{
    case Polygon = 'polygon';
    case Spline = 'spline';
}
