<?php

namespace App\Enums;

enum ToolKind: string
{
    case Read = 'read';
    case Write = 'write';
}
