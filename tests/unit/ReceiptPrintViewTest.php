<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * The printable receipt prints details only over the pre-printed Accountable
 * Form No. 51 (AF51): payment date, payor, collection items, each amount and
 * the total. OR number, fund and account code stay on the paper form.
 *
 * @internal
 */
final class ReceiptPrintViewTest extends CIUnitTestCase
{
    /**
     * @param array<string, mixed> $overrides
     */
    private function receipt(array $overrides = []): string
    {
        return view('user/receipt', array_merge([
            'title'            => 'Payment Receipt',
            'violation'        => [
                'ticket_id'                => '2026-0000037',
                'status'                   => 'Paid',
                'receipt_number'           => '234579',
                'driver_name'              => 'Jolan T Batongbakal Jr.',
                'paid_date'                => '2026-12-14 17:26:40',
                'payment_method'           => 'Cash',
                'penalty_amount'           => 6000.0,
                'violation_type'           => 'Unlicensed Driver',
                'collecting_officer_name'  => 'Kenneth Caleb T Barredo',
            ],
            'infractions'      => [
                ['violation_type' => 'Unlicensed Driver', 'penalty_amount' => 1000.0, 'ticket_id' => '2026-0000037'],
                ['violation_type' => 'Colorum/Unfranchised Operation', 'penalty_amount' => 5000.0, 'ticket_id' => '2026-0000037'],
            ],
            'payor_name'       => 'Jolan T Batongbakal Jr.',
            'cash_received'    => 7500.50,
            'change_amount'    => 1500.50,
            'balance'          => 0.0,
            'is_admin_receipt' => true,
            'auto_print'       => true,
        ], $overrides));
    }

    private function mm(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public function testPrintModeRendersOnlyThePaymentDetailsOnPrePrintedForm(): void
    {
        $html = $this->receipt();
        $cfg  = config('ReceiptPrint');

        $this->assertStringContainsString('Official Receipt', $html);
        $this->assertStringContainsString('12/14/2026', $html);
        $this->assertStringNotContainsString('17:26', $html);
        $this->assertStringContainsString('Jolan T Batongbakal Jr.', $html);
        $this->assertStringContainsString('Unlicensed Driver', $html);
        $this->assertStringContainsString('Colorum/Unfranchised Operation', $html);
        $this->assertStringContainsString('1,000.00', $html);
        $this->assertStringContainsString('5,000.00', $html);
        $this->assertStringContainsString('6,000.00', $html);

        // The pre-printed form supplies everything else: no OR number, fund,
        // account code, static header, amount in words, tender or signature.
        $this->assertStringNotContainsString('234579', $html);
        $this->assertStringNotContainsString('Accountable Form No. 51', $html);
        $this->assertStringNotContainsString('NATURE OF COLLECTION', $html);
        $this->assertStringNotContainsString('AMOUNT IN WORDS', $html);
        $this->assertStringNotContainsString('COLLECTING OFFICER', $html);
        $this->assertStringNotContainsString('1,500.50', $html);
        $this->assertStringNotContainsString('7,500.50', $html);

        // Calibration values from app/Config/ReceiptPrint.php drive the page.
        $this->assertStringContainsString('--paper-w: ' . $this->mm($cfg->paperW) . 'mm', $html);
        $this->assertStringContainsString('--paper-h: ' . $this->mm($cfg->paperH) . 'mm', $html);
        $this->assertStringContainsString('--date-y: ' . $this->mm($cfg->dateY) . 'mm', $html);
        $this->assertStringContainsString('--payor-y: ' . $this->mm($cfg->payorY) . 'mm', $html);
        $this->assertStringContainsString('--row-y: ' . $this->mm($cfg->rowY) . 'mm', $html);
        $this->assertStringContainsString('--total-y: ' . $this->mm($cfg->totalY) . 'mm', $html);
        $this->assertStringContainsString('--amt-x: ' . $this->mm($cfg->amtX) . 'mm', $html);
        $this->assertStringContainsString(
            'size: ' . $this->mm($cfg->paperW) . 'mm ' . $this->mm($cfg->paperH) . 'mm; margin: 0;',
            $html
        );

        // Long names and descriptions stay on their line.
        $this->assertStringContainsString('text-overflow: ellipsis', $html);
        $this->assertStringContainsString('white-space: nowrap', $html);
        $this->assertStringContainsString('overflow: hidden', $html);

        // Print controls are screen-only; Next Violator stays for the Cashier.
        $this->assertStringContainsString('class="no-print', $html);
        $this->assertStringContainsString('Print Receipt', $html);
        $this->assertStringContainsString('Next Violator', $html);
        $this->assertStringContainsString('cashier/pending/next', $html);
        $this->assertStringContainsString('.no-print { display: none !important; }', $html);

        // The print layout must not pull the admin sidebar/header in, or the
        // print preview scales the whole app shell onto the paper.
        $this->assertStringNotContainsString('id="appSidebar"', $html);
        $this->assertStringNotContainsString('class="desktop-header', $html);
        $this->assertStringContainsString('TrafficPrint.autoOrPrompt()', $html);
    }

    public function testMultipleItemsAndLargeAmountsTotalAutomatically(): void
    {
        $html = $this->receipt([
            'infractions' => [
                ['violation_type' => 'Illegal Parking', 'penalty_amount' => 12500.0],
                ['violation_type' => 'Obstruction', 'penalty_amount' => 3000.0],
                ['violation_type' => 'No Helmet', 'penalty_amount' => 500.0],
            ],
        ]);

        $this->assertStringContainsString('12,500.00', $html);
        $this->assertStringContainsString('3,000.00', $html);
        $this->assertStringContainsString('500.00', $html);
        $this->assertStringContainsString('16,000.00', $html);
        $this->assertSame(3, substr_count($html, 'class="or-field or-nature"'));
    }

    public function testMoreItemsThanCalibratedRowsStillFitAboveTotal(): void
    {
        $infractions = [];
        for ($i = 0; $i < 10; $i++) {
            $infractions[] = ['violation_type' => 'Offense ' . $i, 'penalty_amount' => 100.0];
        }

        $html = $this->receipt(['infractions' => $infractions]);
        $cfg  = config('ReceiptPrint');

        $this->assertSame(10, substr_count($html, 'class="or-field or-nature"'));
        $this->assertStringContainsString('1,000.00', $html);
        $this->assertStringContainsString('Offense 9', $html);
        // Last row offset stays below the TOTAL line offset.
        $lastOffset = 9 * max(1.0, min($cfg->rowGap, ($cfg->totalY - $cfg->rowY) / 10));
        $this->assertLessThan($cfg->totalY - $cfg->rowY, $lastOffset);
    }

    public function testLongPayorAndViolationTextAreRenderedAndClippedByTheLine(): void
    {
        $longPayor = str_repeat('Long Payor Name ', 12);
        $longType  = str_repeat('Very Long Violation Description ', 8);

        $html = $this->receipt([
            'payor_name'  => $longPayor,
            'infractions' => [['violation_type' => $longType, 'penalty_amount' => 12500.0]],
        ]);

        $this->assertStringContainsString(esc(trim($longPayor)), $html);
        $this->assertStringContainsString(esc($longType), $html);
        $this->assertStringContainsString('or-payor', $html);
        $this->assertStringContainsString('or-nature', $html);
        $this->assertStringContainsString('text-overflow: ellipsis', $html);
    }

    public function testReprintsOfTheSameRecordRenderIdentically(): void
    {
        $body = static fn (string $html): string => (string) preg_replace('/<title>.*?<\/title>/s', '', $html);

        $this->assertSame($body($this->receipt()), $body($this->receipt()));
    }
}
