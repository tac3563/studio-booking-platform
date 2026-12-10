<?php

namespace App\Exceptions;

use LogicException;

class LedgerEntriesAreFinalException extends LogicException
{
    public function __construct()
    {
        parent::__construct('Credit ledger entries are never changed or deleted. Add a new entry to correct one.');
    }
}
