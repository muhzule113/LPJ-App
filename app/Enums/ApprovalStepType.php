<?php

namespace App\Enums;

enum ApprovalStepType: string
{
    case Verification = 'verification';
    case Approval = 'approval';
}
