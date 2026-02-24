<?php

namespace App\Enums;

enum TransactionType: string
{
    case InitialFunding = 'initial_funding';
    case LoadFunding = 'load_funding';
    case DriverPayout = 'driver_payout';
    case TaxAllocation = 'tax_allocation';
}
