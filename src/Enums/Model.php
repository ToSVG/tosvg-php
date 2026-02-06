<?php

declare(strict_types=1);

namespace ToSVG\Enums;

enum Model: string
{
    case U2Net = 'u2net';
    case Silueta = 'silueta';
    case U2NetHumanSeg = 'u2net_human_seg';
    case IsnetGeneralUse = 'isnet-general-use';
}
