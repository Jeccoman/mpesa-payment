<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

/**
 * Common result codes delivered in Daraja callbacks.
 */
enum ResultCode: int
{
    case Success = 0;
    case InsufficientBalance = 1;
    case AmountTooSmall = 2;
    case AmountTooLarge = 3;
    case WouldExceedDailyLimit = 4;
    case WouldExceedMaxBalance = 8;
    case UnresolvedPrimaryParty = 17;
    case UnableToLockSubscriber = 1001;
    case RequestTimedOut = 1019;
    case CancelledByUser = 1032;
    case UserUnreachable = 1036;
    case DsTimeout = 1037;
    case InvalidInitiator = 2001;
    case TransactionInProgress = 4999;

    public function isSuccessful(): bool
    {
        return $this === self::Success;
    }

    public function describe(): string
    {
        return match ($this) {
            self::Success => 'The transaction was processed successfully.',
            self::InsufficientBalance => 'Insufficient balance to complete the transaction.',
            self::AmountTooSmall => 'The amount is below the minimum allowed.',
            self::AmountTooLarge => 'The amount is above the maximum allowed.',
            self::WouldExceedDailyLimit => 'The transaction would exceed the daily transfer limit.',
            self::WouldExceedMaxBalance => 'The transaction would exceed the maximum account balance.',
            self::UnresolvedPrimaryParty => 'The primary party could not be resolved.',
            self::UnableToLockSubscriber => 'Another transaction is already in progress for this subscriber.',
            self::RequestTimedOut => 'The transaction expired before it was completed.',
            self::CancelledByUser => 'The request was cancelled by the customer.',
            self::UserUnreachable => 'The customer could not be reached.',
            self::DsTimeout => 'The customer phone could not be reached in time.',
            self::InvalidInitiator => 'The initiator credentials are invalid.',
            self::TransactionInProgress => 'The transaction is still being processed.',
        };
    }
}
