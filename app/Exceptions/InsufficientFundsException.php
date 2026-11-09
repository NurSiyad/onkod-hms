<?php

namespace App\Exceptions;

class InsufficientFundsException extends \RuntimeException
{
    public int $accountId;
    public string $accountName;
    public float $availableBalance;
    public float $requiredAmount;

    public function __construct(
        string $message,
        int $accountId = 0,
        string $accountName = '',
        float $availableBalance = 0.0,
        float $requiredAmount = 0.0,
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->accountId = $accountId;
        $this->accountName = $accountName;
        $this->availableBalance = $availableBalance;
        $this->requiredAmount = $requiredAmount;
    }
}
