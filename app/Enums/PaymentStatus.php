<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    /** The provider has the money but has not released it yet. */
    case Review = 'review';
    case Paid = 'paid';
    case Refunded = 'refunded';
}
