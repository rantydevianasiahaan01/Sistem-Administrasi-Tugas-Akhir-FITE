<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Groups;

enum GroupRole: string
{
    case Member = 'member';
    case PrimarySupervisor = 'primary_supervisor';
    case SecondarySupervisor = 'secondary_supervisor';
    case Examiner1 = 'examiner_1';
    case Examiner2 = 'examiner_2';
    case Coordinator = 'coordinator';
    case Baaf = 'baaf';
}
