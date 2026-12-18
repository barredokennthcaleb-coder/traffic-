<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Renders the cashier processing and list screens with the data contracts the
 * controller passes. Catches template typos without a database.
 *
 * @internal
 */
final class CashierViewsTest extends CIUnitTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function pendingTicket(): array
    {
        return [
            'id'             => 11,
            'ticket_id'      => '2026-0000011',
            'status'         => 'Pending',
            'violator_id'    => 3,
            'driver_name'    => 'Maria Santos',
            'penalty_amount' => 1500.0,
            'license_plate'  => 'ABC 123',
            'license_number' => 'N01-23-456789',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function infractions(): array
    {
        return [
            ['violation_type' => 'Obstruction', 'penalty_amount' => 1000.0],
            ['violation_type' => 'No Helmet', 'penalty_amount' => 500.0],
        ];
    }

    public function testProcessScreenShowsTicketsAndComputedSelection(): void
    {
        $html = view('admin/penalties/cashier_process', [
            'title'               => 'Process Payment - Cashier',
            'violation'           => $this->pendingTicket(),
            'violator'            => ['driver_name' => 'Maria Santos', 'license_plate' => 'ABC 123'],
            'infractions'         => $this->infractions(),
            'other_tickets'       => [
                [
                    'ticket_id'     => '2026-0000012',
                    'total_amount'  => 500.0,
                    'infractions'   => [['violation_type' => 'Speeding', 'penalty_amount' => 500.0]],
                ],
            ],
            'next_orcr_number'    => '000036',
            'collector_signature' => '',
        ]);

        $this->assertStringContainsString('Process payment', $html);
        $this->assertStringContainsString('Pending tickets', $html);
        $this->assertStringContainsString('Payor', $html);
        $this->assertStringContainsString('Maria Santos', $html);
        $this->assertStringContainsString('text-bg-danger ms-1">Pending', $html);
        $this->assertStringNotContainsString('>Current<', $html);
        $this->assertStringContainsString('2026-0000011', $html);
        $this->assertStringContainsString('2026-0000012', $html);
        $this->assertStringContainsString('cashierTotalDisplay', $html);
        $this->assertStringContainsString('cashierCashReceived', $html);
        $this->assertStringContainsString('name="cash_received"', $html);
        $this->assertStringContainsString('cashierChangeDisplay', $html);
        $this->assertStringContainsString('name="ticket_ids[]"', $html);
        $this->assertStringContainsString('name="payment_method"', $html);
        $this->assertStringContainsString('name="receipt_number"', $html);
        $this->assertMatchesRegularExpression('/id="cashierOrInput"[^>]*value="000036"/s', $html);
        $this->assertStringContainsString('Prefilled with the next OR number', $html);
        $this->assertMatchesRegularExpression('/id="cashierOrInput"[^>]*required/', $html);
        $this->assertStringNotContainsString('Auto-assign', $html);
        $this->assertStringContainsString('penalties/store', $html);
        $this->assertStringContainsString('name="collecting_officer_signature"', $html);
        $this->assertStringContainsString('collectingSignatureModal', $html);
        $this->assertStringContainsString('Add E-Signature', $html);
        $this->assertStringContainsString('sign the printed OR by hand', $html);
        $this->assertStringNotContainsString('collectingRegisteredSigBox', $html);
    }

    public function testProcessScreenPrefillsRegisteredSignatureAsSystemSign(): void
    {
        $signature = 'data:image/png;base64,abc123';

        $html = view('admin/penalties/cashier_process', [
            'title'               => 'Process Payment - Cashier',
            'violation'           => $this->pendingTicket(),
            'violator'            => ['driver_name' => 'Maria Santos', 'license_plate' => 'ABC 123'],
            'infractions'         => $this->infractions(),
            'other_tickets'       => [],
            'next_orcr_number'    => '000036',
            'collector_signature' => $signature,
        ]);

        $this->assertStringContainsString($signature, $html);
        $this->assertStringContainsString('Change Signature', $html);
        $this->assertStringContainsString('Registered signature on file', $html);
        $this->assertStringContainsString('id="collectingRegisteredSigBox"', $html);
        $this->assertStringContainsString('Registered signature in your account', $html);
        $this->assertStringContainsString('Click Apply Signature to use this registered signature', $html);
        $this->assertStringContainsString('id="collectingRegisteredSigName"', $html);
        $this->assertStringContainsString('id="collectingSigName"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="collectingSigName"[^>]*name="collecting_officer_name"/s', $html);
        $this->assertLessThan(
            strpos($html, 'id="collectingSigName"'),
            strpos($html, 'id="collectingSigPreview"'),
            'The signature preview should appear above the printed collector name.'
        );
        $this->assertStringNotContainsString('id="clearCollectingSigBtn" style="display:none;"', $html);
    }

    public function testPendingListRendersInsideCashierTabs(): void
    {
        $pager = new class {
            public function getCurrentPage(string $group = 'default'): int
            {
                return 1;
            }

            public function links(string $group = 'default', string $template = 'default'): string
            {
                return '';
            }
        };

        $html = view('admin/penalties/index', [
            'title'   => 'Pending Payments',
            'keyword' => '',
            'pager'   => $pager,
            'pending_violations' => [
                [
                    'id'                      => 11,
                    'ticket_id'               => '2026-0000011',
                    'status'                  => 'Pending',
                    'first_name'              => 'Maria',
                    'last_name'               => 'Santos',
                    'driver_name'             => 'Maria Santos',
                    'license_plate'           => 'ABC 123',
                    'license_number'          => 'N01-23-456789',
                    'penalty_amount'          => 1500.0,
                    'total_penalty_sum'       => 1500.0,
                    'concatenated_violations' => 'Obstruction::1000||No Helmet::500',
                    'violation_type'          => 'Obstruction',
                    'violation_date'          => '2026-12-14 10:00:00',
                ],
            ],
        ]);

        $this->assertStringContainsString('cashier-tabs', $html);
        $this->assertStringContainsString('Pending Payments', $html);
        $this->assertStringContainsString('cashier/pending', $html);
        $this->assertStringNotContainsString('cashier/process/', $html);
        $this->assertStringContainsString('penalties/view/11?from=cashier', $html);
        $this->assertStringContainsString('cashier/pending/delete', $html);

        // The rendered app shell no longer lists Pending Payments under the
        // Payments group; the Cashier section owns it now.
        $this->assertStringNotContainsString('aria-label="Pending payments"', $html);
    }

    public function testCounterListsPendingViolatorsWithProcessLinks(): void
    {
        $data = [
            'title'           => 'Cashier - Admin',
            'keyword'         => '',
            'ticket_number'   => '',
            'violation'       => null,
            'violator'        => null,
            'pending_tickets' => [],
            'pending_total'   => 0.0,
            'notice'          => '',
            'notice_type'     => 'warning',
            'pending_queue'   => [
                [
                    'process_id'        => 11,
                    'ticket_id'         => '2026-0000011',
                    'driver_name'       => 'Maria Santos',
                    'first_name'        => 'Maria',
                    'last_name'         => 'Santos',
                    'license_plate'     => 'ABC 123',
                    'violation_date'    => '2026-12-14 10:00:00',
                    'total_amount'      => 1500.0,
                    'infraction_count'  => 2,
                    'violation_summary' => 'Obstruction, No Helmet',
                ],
            ],
        ];

        $html = view('admin/penalties/cashier', $data);

        $this->assertStringContainsString('<h5 class="mb-0">Pending violators</h5>', $html);
        $this->assertStringContainsString('View all pending', $html);
        $this->assertStringContainsString('2026-0000011', $html);
        $this->assertStringContainsString('Maria Santos', $html);
        $this->assertStringContainsString('Obstruction, No Helmet', $html);
        $this->assertStringContainsString('1,500.00', $html);
        $this->assertStringContainsString('cashier/process/11', $html);
        $this->assertStringContainsString('cashier/pending', $html);

        $data['pending_queue'] = [];
        $empty = view('admin/penalties/cashier', $data);
        $this->assertStringContainsString('No pending violators', $empty);
    }

    public function testOfficialReceiptFormIsBlankAccountableFormWithNextOr(): void
    {
        $html = view('admin/penalties/official_or', [
            'title'            => 'Official Receipt',
            'next_orcr_number' => 'A-234581',
            'active_series'    => [
                'id'           => 12,
                'letter'       => 'A',
                'start_number' => 234570,
                'end_number'   => 234999,
            ],
        ]);

        $this->assertStringContainsString('OFFICIAL RECEIPT', $html);
        $this->assertStringContainsString('Accountable Form No. 51', $html);
        $this->assertStringContainsString('ORIGINAL', $html);
        $this->assertStringContainsString('A-234581', $html);
        $this->assertStringContainsString('Print Blank OR', $html);

        // A pre-numbered blank is traceable so a copy cannot be reused.
        $this->assertStringContainsString('Series A #12', $html);
        $this->assertStringContainsString('valid only for OR A-234581', $html);
    }

    public function testOrSeriesScreenShowsRangeFormAndLockedUsedBooklet(): void
    {
        $html = view('admin/penalties/or_series', [
            'title'   => 'OR - Cashier',
            'ready'   => true,
            'editing' => null,
            'active_series' => [
                'id'           => 12,
                'letter'       => 'B',
                'start_number' => 100000,
                'end_number'   => 100500,
                'last_number'  => 99999,
                'number_width' => 6,
                'status'       => 'Active',
                'used_count'   => 0,
                'next_or'      => 'B-100000',
            ],
            'series'  => [
                [
                    'id'           => 11,
                    'letter'       => 'A',
                    'start_number' => 234570,
                    'end_number'   => 234999,
                    'last_number'  => 234580,
                    'number_width' => 6,
                    'status'       => 'Closed',
                    'remarks'      => 'First booklet',
                    'used_count'   => 11,
                    'next_or'      => '',
                ],
                [
                    'id'           => 12,
                    'letter'       => 'B',
                    'start_number' => 100000,
                    'end_number'   => 100500,
                    'last_number'  => 99999,
                    'number_width' => 6,
                    'status'       => 'Active',
                    'remarks'      => null,
                    'used_count'   => 0,
                    'next_or'      => 'B-100000',
                    'next_number'  => 100000,
                ],
                [
                    'id'           => 13,
                    'letter'       => 'C',
                    'start_number' => 200000,
                    'end_number'   => 200100,
                    'last_number'  => 199999,
                    'number_width' => 6,
                    'status'       => 'Closed',
                    'remarks'      => null,
                    'used_count'   => 0,
                    'next_or'      => '',
                ],
            ],
        ]);

        $this->assertStringContainsString('OR series', $html);
        $this->assertStringContainsString('Add OR series', $html);
        $this->assertStringContainsString('cashier/official-or', $html);
        $this->assertStringContainsString('Official Receipt', $html);
        $this->assertStringContainsString('name="letter"', $html);
        $this->assertStringContainsString('name="start_number"', $html);
        $this->assertStringContainsString('name="end_number"', $html);
        $this->assertStringContainsString('name="status"', $html);
        $this->assertStringContainsString('>Inactive<', $html);
        $this->assertStringNotContainsString('>Closed<', $html);
        $this->assertStringContainsString('cashier/series?edit=11', $html);
        $this->assertStringContainsString('cashier/series/toggle/11', $html);
        $this->assertStringContainsString('Activate', $html);
        $this->assertStringContainsString('cashier/series/toggle/12', $html);
        $this->assertStringContainsString('Deactivate', $html);

        // The Active booklet cannot be deleted (it supplies the next OR); an
        // Inactive booklet offers Delete.
        $this->assertStringContainsString('cashier/series/delete/11', $html);
        $this->assertStringNotContainsString('cashier/series/delete/12', $html);
        $this->assertStringContainsString('cashier/series/delete/13', $html);

        // Claimed ORs are openable per booklet.
        $this->assertStringContainsString('cashier/series/12/issued', $html);

        // The Start column tracks the live counter: the next OR while Active,
        // otherwise the last number reached, with the printed start beneath.
        $this->assertStringContainsString('data-label="Starting number">100000', $html);
        $this->assertStringContainsString('from 234570', $html);

        // The letter is its own column, so each booklet is identifiable.
        $this->assertStringContainsString('>Letter<', $html);
        $this->assertStringContainsString('data-label="Letter">A<', $html);
        $this->assertStringContainsString('data-label="Letter">B<', $html);
    }

    public function testOrSeriesScreenPadsTheRangeToTheBookletWidth(): void
    {
        $html = view('admin/penalties/or_series', [
            'title'         => 'OR - Cashier',
            'ready'         => true,
            'editing'       => null,
            'active_series' => null,
            'series'        => [[
                'id'           => 5,
                'letter'       => '',
                'start_number' => 1,
                'end_number'   => 100,
                'last_number'  => 0,
                'number_width' => 3,
                'status'       => 'Active',
                'remarks'      => null,
                'used_count'   => 0,
                'next_or'      => '001',
            ]],
        ]);

        // Typing 001 in the form keeps the printed range three digits wide.
        $this->assertStringContainsString('data-label="Starting number">001', $html);
        $this->assertStringContainsString('data-label="End number">100<', $html);
    }

    public function testOrSeriesIssuedRegisterSeparatesIssuedAndSpoiledNumbers(): void
    {
        $html = view('admin/penalties/or_series_issued', [
            'title'  => 'Issued ORs - Series #12',
            'series' => [
                'id'           => 12,
                'letter'       => 'B',
                'start_number' => 100000,
                'end_number'   => 100500,
                'status'       => 'Active',
                'remarks'      => 'Second booklet',
            ],
            'rows' => [
                [
                    'receipt_no'     => 100002,
                    'receipt_number' => 'B-100002',
                    'ticket_id'      => '2026-0000011',
                    'payor_name'     => 'Maria Santos',
                    'payment_method' => 'Cash',
                    'total_amount'   => 1500.0,
                    'paid_at'        => '2026-12-15 10:00:00',
                    'created_at'     => '2026-12-15 10:00:00',
                    'remarks'        => null,
                ],
                [
                    'receipt_no'     => 100001,
                    'receipt_number' => 'B-100001',
                    'ticket_id'      => 'SPOILED',
                    'payor_name'     => null,
                    'payment_method' => null,
                    'total_amount'   => null,
                    'paid_at'        => null,
                    'created_at'     => '2026-12-15 09:00:00',
                    'remarks'        => 'Spoiled: damaged page',
                ],
            ],
        ]);

        $this->assertStringContainsString('B-100002', $html);
        $this->assertStringContainsString('B-100001', $html);
        $this->assertStringContainsString('Maria Santos', $html);
        $this->assertStringContainsString('2026-0000011', $html);
        $this->assertStringContainsString('Issued', $html);
        $this->assertStringContainsString('Spoiled', $html);
        $this->assertStringContainsString('Spoiled: damaged page', $html);
        $this->assertStringContainsString('1 spoiled', $html);
        $this->assertStringContainsString('cashier/series', $html);
    }
}
