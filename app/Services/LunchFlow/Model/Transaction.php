<?php

/*
 * Transaction.php
 * Copyright (c) 2025 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace App\Services\LunchFlow\Model;

use Carbon\Carbon;

/**
 * Class Transaction
 */
final class Transaction
{
    public string $id;
    public int $account;
    public string $amount;
    public string $currency;
    public Carbon $date;
    public string $description;
    public string $merchant;
    public string $notes = '';

    /**
     * Creates a transaction from a downloaded array.
     *
     * @param mixed $array
     */
    public static function fromArray($array): self
    {
        $object              = new self();
        // mandatory fields:
        $object->id          = $array['id'];
        $object->account     = $array['accountId'];
        $object->amount      = (string) $array['amount'];
        $object->currency    = $array['currency'];
        $object->date        = Carbon::parse($array['date'], config('app.timezone'));
        $object->description = trim($array['description'] ?? '');
        $object->merchant    = trim($array['merchant'] ?? '');
        $object->notes       = self::buildNotes($array);

        return $object;
    }

    /**
     * Builds a notes string from the optional `raw.gocardless` block that Lunch Flow adds when
     * `include_raw=true` is sent. Parts (only those present, joined by " | "):
     *   message: <remittanceInformationStructured>   (only if non-empty and different from the description)
     *   bank-balance: <balanceAfterTransaction> <currency>
     *   bank-id: <transactionId>
     * Never throws: missing, odd or non-string raw data simply yields fewer parts (or ''). Strings
     * and numbers are accepted; arrays, booleans and null are ignored.
     */
    public static function buildNotes(mixed $array): string
    {
        if (!is_array($array)) {
            return '';
        }
        $raw = $array['raw'] ?? null;
        if (!is_array($raw) || !is_array($raw['gocardless'] ?? null)) {
            return '';
        }
        $gc          = $raw['gocardless'];
        $description = self::scalarToString($array['description'] ?? null) ?? '';
        $currency    = self::scalarToString($array['currency'] ?? null) ?? '';
        $parts       = [];

        $message     = self::scalarToString($gc['remittanceInformationStructured'] ?? null);
        if (null !== $message && $message !== $description) {
            $parts[] = sprintf('message: %s', $message);
        }
        $balance     = self::scalarToString($gc['balanceAfterTransaction'] ?? null);
        if (null !== $balance) {
            $parts[] = trim(sprintf('bank-balance: %s %s', $balance, $currency));
        }
        $bankId      = self::scalarToString($gc['transactionId'] ?? null);
        if (null !== $bankId) {
            $parts[] = sprintf('bank-id: %s', $bankId);
        }

        return implode(' | ', $parts);
    }

    private static function scalarToString(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return '' === $value ? null : $value;
    }

    /**
     * @return static
     */
    public static function fromLocalArray(array $array): self
    {
        $object              = new self();

        // mandatory fields:
        $object->id          = $array['id'];
        $object->account     = $array['account'];
        $object->amount      = $array['amount'];
        $object->currency    = $array['currency'];
        $object->date        = $array['date'];
        $object->description = $array['description'];
        $object->merchant    = $array['merchant'];
        $object->notes       = (string) ($array['notes'] ?? '');

        return $object;
    }

    public function getDate(): Carbon
    {
        return $this->date;
    }

    /**
     * Return transaction description, which depends on the values in the object:
     */
    public function getDescription(): string
    {
        if ('' === $this->description) {
            return '(empty description)';
        }

        return $this->description;
    }

    public function getTransactionId(): string
    {
        return $this->id;
    }

    /**
     * Return name of the destination account
     */
    public function getDestinationName(): ?string
    {
        if ('' === $this->merchant) {
            return '(empty destination)';
        }

        return $this->merchant;
    }

    /**
     * Return name of the source account.
     * This is ALSO the merchant field. Yes I know.
     */
    public function getSourceName(): ?string
    {
        if ('' === $this->merchant) {
            return '(empty source)';
        }

        return $this->merchant;
    }

    /**
     * Call this "toLocalArray" because we want to confusion with "fromArray", which is really based
     * on Lunch Flow information. Likewise, there is also "fromLocalArray".
     */
    public function toLocalArray(): array
    {
        return [
            'id'          => $this->id,
            'account'     => $this->account,
            'amount'      => $this->amount,
            'currency'    => $this->currency,
            'date'        => $this->date,
            'description' => $this->description,
            'merchant'    => $this->merchant,
            'notes'       => $this->notes,
        ];
    }
}
