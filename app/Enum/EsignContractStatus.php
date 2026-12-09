<?php

namespace App\Enum;


enum EsignContractStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Viewed = 'viewed';
    case Signed = 'signed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
}
