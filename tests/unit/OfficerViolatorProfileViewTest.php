<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Renders the enforcer violator dossier with the profile summary the controller
 * now passes, and with the older history shape the friendly record route still
 * hands it. Catches undefined view variables and lost permission gating.
 *
 * @internal
 */
final class OfficerViolatorProfileViewTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session()->set(['role' => 'enforcer', 'id' => 7, 'username' => 'officer7']);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function render(array $overrides = []): string
    {
        return service('renderer')->setData(array_merge([
            'title'          => 'Violator Record - Jake T. Cuenca',
            'violatorId'     => 33,
            'violator'       => [
                'id'             => 33,
                'driver_name'    => 'Jake T. Cuenca',
                'first_name'     => 'Jake',
                'middle_name'    => 'T.',
                'last_name'      => 'Cuenca',
                'license_number' => 'DL-123',
                'license_plate'  => 'ABC123',
                'vehicle_type'   => 'Tricycle',
                'mtop_number'    => 'M-123',
                'address'        => 'Bocana, Kabankalan City',
                'owner_name'     => 'Maria Cuenca',
            ],
            'summary' => [
                'attempt_count'          => 1,
                'active_ticket_count'    => 1,
                'cancelled_ticket_count' => 0,
                'pending_ticket_count'   => 1,
                'paid_ticket_count'      => 0,
                'infraction_count'       => 1,
                'total_fines'            => 1050.0,
                'total_paid'             => 0.0,
                'balance'                => 1050.0,
                'last_violation_at'      => '2026-11-10 08:00:00',
            ],
            'tickets' => [
                [
                    'id'             => 501,
                    'ticket_id'      => 'T-9001',
                    'status'         => 'Pending',
                    'violation_date' => '2026-11-10 08:00:00',
                    'location'       => 'Ceres Terminal',
                    'officer_name'   => 'Officer Seven',
                    'officer_id'     => 7,
                    'receipt_number' => '',
                    'paid_date'      => '',
                    'notes'          => '',
                    'violations'     => [
                        ['id' => 1, 'type' => 'Obstruction', 'amount' => 1050.0, 'status' => 'Pending'],
                    ],
                    'total_amount' => 1050.0,
                    'paid_amount'  => 0.0,
                    'balance'      => 1050.0,
                ],
            ],
            'vehicles'          => [['plate' => 'ABC123', 'count' => 1, 'last_seen' => '2026-11-10 08:00:00']],
            'violationTypes'    => [],
            'editTicket'        => null,
            'ticketInfractions' => [],
            'returnFrom'        => 'violator-profile',
            'returnViolator'    => 33,
        ], $overrides))->render('officer/violator_profile');
    }

    public function testProfileSummaryRendersDossierAndOwnerActions(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('Ticket History', $html);
        $this->assertStringContainsString('T-9001', $html);
        $this->assertStringContainsString('Associated Vehicles', $html);
        $this->assertStringContainsString('ABC123', $html);
        $this->assertStringContainsString('Identity Details', $html);
        $this->assertStringContainsString('Maria Cuenca', $html);
        $this->assertStringContainsString('Jake T. Cuenca', $html);
        $this->assertStringContainsString('vp-hero-name', $html);
        $this->assertStringNotContainsString('vp-settlement-strip', $html);
        $this->assertStringNotContainsString('Assessed', $html);
        $this->assertStringNotContainsString('Outstanding', $html);
        $this->assertStringContainsString('edit_ticket=501', $html);
        $this->assertStringContainsString('btn-cancel-ticket"', $html);
        $this->assertStringContainsString('btn-delete-ticket"', $html);
    }

    public function testOffenseTiersMatchTheAdminDossier(): void
    {
        $summary = static fn (int $attempts): array => [
            'attempt_count'          => $attempts,
            'active_ticket_count'    => 1,
            'cancelled_ticket_count' => 0,
            'pending_ticket_count'   => 1,
            'paid_ticket_count'      => 0,
            'infraction_count'       => 1,
            'total_fines'            => 1050.0,
            'total_paid'             => 0.0,
            'balance'                => 1050.0,
            'last_violation_at'      => '2026-11-10 08:00:00',
        ];

        $first = $this->render(['summary' => $summary(1)]);
        $this->assertStringContainsString('1st Offense', $first);
        $this->assertStringContainsString('sanction-level--first', $first);
        $this->assertStringNotContainsString('Last warning', $first);
        $this->assertStringNotContainsString('vp-hero premium-reveal is-third-sanction', $first);

        $second = $this->render(['summary' => $summary(2)]);
        $this->assertStringContainsString('2nd Offense', $second);
        $this->assertStringContainsString('sanction-level--second', $second);
        $this->assertStringContainsString('Last warning', $second);

        $third = $this->render(['summary' => $summary(3)]);
        $this->assertStringContainsString('3rd Offense', $third);
        $this->assertStringContainsString('sanction-level--third', $third);
        $this->assertStringContainsString('License at risk', $third);
        $this->assertStringContainsString('vp-hero premium-reveal is-third-sanction', $third);
    }

    public function testAnotherOfficersTicketHasNoMutationActions(): void
    {
        // Re-render with the ticket reassigned to a different officer.
        $html = $this->render(['tickets' => [
            [
                'id'             => 501,
                'ticket_id'      => 'T-9001',
                'status'         => 'Pending',
                'violation_date' => '2026-11-10 08:00:00',
                'location'       => 'Ceres Terminal',
                'officer_name'   => 'Officer Nine',
                'officer_id'     => 9,
                'receipt_number' => '',
                'paid_date'      => '',
                'notes'          => '',
                'violations'     => [
                    ['id' => 1, 'type' => 'Obstruction', 'amount' => 1050.0, 'status' => 'Pending'],
                ],
                'total_amount' => 1050.0,
                'paid_amount'  => 0.0,
                'balance'      => 1050.0,
            ],
        ]]);

        $this->assertStringNotContainsString('edit_ticket=501', $html);
        $this->assertStringNotContainsString('btn-cancel-ticket"', $html);
        $this->assertStringNotContainsString('btn-delete-ticket"', $html);
        $this->assertStringContainsString('officer/view/501', $html);
    }

    public function testLegacyHistoryShapeStillRenders(): void
    {
        $html = $this->render([
            'violatorId'     => null,
            'violator'       => [
                'id'                  => 0,
                'name'                => 'Jake T. Cuenca',
                'first_name'          => 'Jake',
                'middle_name'         => 'T.',
                'last_name'           => 'Cuenca',
                'license_number'      => 'DL-123',
                'license_plate'       => 'ABC123',
                'vehicle_type'        => 'Tricycle',
                'mtop_number'         => 'M-123',
                'address'             => 'Bocana, Kabankalan City',
                'owner_name'          => 'Maria Cuenca',
                'attempts'            => 1,
                'sanction_record'     => '1st Sanction',
                'total_tickets'       => 1,
                'total_infractions'   => 1,
                'total_fines'         => 500.0,
                'pending_fines'       => 500.0,
                'paid_fines'          => 0.0,
                'pending_tickets'     => 1,
                'paid_tickets'        => 0,
            ],
            'summary' => null,
            'vehicles' => null,
            'editTicket' => null,
            'ticketInfractions' => null,
            'violationTypes' => null,
            'returnFrom' => null,
            'returnViolator' => null,
            'tickets' => [
                [
                    'id'             => 501,
                    'ticket_id'      => 'T-9001',
                    'status'         => 'Pending',
                    'violation_date' => '2026-11-10 08:00:00',
                    'location'       => 'Ceres Terminal',
                    'officer_name'   => 'Officer Seven',
                    'officer_id'     => 7,
                    'license_plate'  => 'ABC123',
                    'license_number' => 'DL-123',
                    'receipt_number' => null,
                    'paid_date'      => null,
                    'violations'     => [
                        ['type' => 'Obstruction', 'amount' => 500.0],
                    ],
                    'total_amount' => 500.0,
                ],
            ],
        ]);

        $this->assertStringContainsString('Ticket History', $html);
        $this->assertStringContainsString('T-9001', $html);
        $this->assertStringContainsString('₱500.00', $html);
    }
}
