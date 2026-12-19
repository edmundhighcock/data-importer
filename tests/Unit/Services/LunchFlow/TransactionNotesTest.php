<?php

declare(strict_types=1);

namespace Tests\Unit\Services\LunchFlow;

use App\Services\LunchFlow\Model\Transaction;
use App\Services\LunchFlow\Request\GetTransactionsRequest;
use Tests\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class TransactionNotesTest extends TestCase
{
    private function row(array $gocardless, ?array $raw = null, string $description = 'Swish betalning MARTIN HALLDOR REENS'): array
    {
        $row = [
            'id'          => 'abc',
            'accountId'   => 1,
            'amount'      => -50,
            'currency'    => 'SEK',
            'date'        => '2026-12-18',
            'merchant'    => 'Martin',
            'description' => $description,
        ];
        $raw ??= ['gocardless' => $gocardless];
        $row['raw'] = $raw;

        return $row;
    }

    public function testFullRaw(): void
    {
        $t = Transaction::fromArray($this->row([
            'remittanceInformationStructured'   => 'Bodley Food',
            'remittanceInformationUnstructured' => 'Swish betalning MARTIN HALLDOR REENS',
            'balanceAfterTransaction'           => '78880.80',
            'transactionId'                     => 'T123',
            'additionalInformation'             => 'Swish',
        ]));
        $this->assertSame('message: Bodley Food | bank-balance: 78880.80 SEK | bank-id: T123', $t->notes);
        $this->assertSame('Swish betalning MARTIN HALLDOR REENS', $t->description);
        $this->assertSame('-50', $t->amount);
    }

    public function testRawAbsent(): void
    {
        $row = $this->row([]);
        unset($row['raw']);
        $this->assertSame('', Transaction::fromArray($row)->notes);
        $this->assertSame('', Transaction::fromArray($this->row([], ['other' => 1]))->notes);
        $this->assertSame('', Transaction::fromArray($this->row([], ['gocardless' => 'oops']))->notes);
        $this->assertSame('', Transaction::fromArray($this->row([], ['gocardless' => null]))->notes);
        $this->assertSame('', Transaction::fromArray($this->row([], ['gocardless' => []]))->notes);
    }

    public function testMessageEqualToDescriptionIsOmitted(): void
    {
        $t = Transaction::fromArray($this->row([
            'remittanceInformationStructured' => 'Swish betalning MARTIN HALLDOR REENS',
            'balanceAfterTransaction'         => '10.00',
        ]));
        $this->assertSame('bank-balance: 10.00 SEK', $t->notes);
    }

    public function testMissingBalance(): void
    {
        $t = Transaction::fromArray($this->row([
            'remittanceInformationStructured' => 'Bodley Food',
            'transactionId'                   => 'T9',
        ]));
        $this->assertSame('message: Bodley Food | bank-id: T9', $t->notes);
    }

    public function testNonStringValues(): void
    {
        $t = Transaction::fromArray($this->row([
            'remittanceInformationStructured' => ['a' => 1],
            'balanceAfterTransaction'         => 12.5,
            'transactionId'                   => ['x'],
        ]));
        $this->assertSame('bank-balance: 12.5 SEK', $t->notes);

        $t = Transaction::fromArray($this->row([
            'remittanceInformationStructured' => true,
            'balanceAfterTransaction'         => null,
            'transactionId'                   => 42,
        ]));
        $this->assertSame('bank-id: 42', $t->notes);

        $t = Transaction::fromArray($this->row([
            'remittanceInformationStructured' => '   ',
            'balanceAfterTransaction'         => false,
        ]));
        $this->assertSame('', $t->notes);
    }

    public function testLocalArrayRoundTrip(): void
    {
        $t = Transaction::fromArray($this->row(['remittanceInformationStructured' => 'Hi']));
        $this->assertSame('message: Hi', Transaction::fromLocalArray($t->toLocalArray())->notes);
    }

    public function testRequestUrlHonoursConfig(): void
    {
        config(['importer.lunchflow_include_raw' => true]);
        $this->assertSame('accounts/7/transactions?include_raw=true', (new GetTransactionsRequest('k', 7))->getUrl());
        config(['importer.lunchflow_include_raw' => false]);
        $this->assertSame('accounts/7/transactions', (new GetTransactionsRequest('k', 7))->getUrl());
    }
}
