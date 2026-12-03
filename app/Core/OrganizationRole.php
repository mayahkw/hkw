<?php

namespace App\Core;

enum OrganizationRole: string
{
    case Viewer = 'viewer';
    case Manager = 'manager';
}
