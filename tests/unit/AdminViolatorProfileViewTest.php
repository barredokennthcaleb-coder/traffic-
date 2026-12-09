<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Renders the administrator's violator dossier with the shared citation-edit
 * modal. The edit action must sit beside payment without removing it, and the
 * modal must not leak onto the enforcer-shaped fallback render.
 *
 * @internal
 */
final class AdminViolatorProfileViewTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session()->set(['role' => 'admin', 'id' => 3, 'username' => 'admin3']);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function render(array $overrides = []): string
    {
        $ticket = [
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
        ];

        return service('renderer')->setData(array_merge([
            'title'      => 'Violator Profile - Jake T. Cuenca',
            'violator'   => [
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
                'profile_image'  => '',
            ],
            'summary' => [
                'overall_status'         => 'Pending',
                'attempt_count'          => 2,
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
            'tickets'        => [$ticket],
            'vehicles'       => [['plate' => 'ABC123', 'count' => 1, 'last_seen' => '2026-11-10 08:00:00']],
            'backUrl'        => 'http://example.com/violators',
            'backLabel'      => 'Violators',
            'ticketViewBase' => 'http://example.com/penalties/view/',
            'recordUrl'      => 'http://example.com/officer/violations?violator_id=33',
            'ticketFrom'     => 'violators',
            'isAdmin'        => true,
            'cancelBase'     => 'http://example.com/penalties/cancel/',
            'violationTypes'    => [],
            'editTicket'        => $ticket,
            'ticketInfractions' => ['T-9001' => [[
                'id'                => 1,
                'ticket_id'         => 'T-9001',
                'violation_type_id' => 1,
                'violation_type'    => 'Obstruction',
                'penalty_amount'    => 1050.0,
                'status'            => 'Pending',
            ]]],
            'returnFrom'     => 'admin-violator-profile',
            'returnViolator' => 33,
        ], $overrides))->render('violators/profile');
    }

    public function testAdminSeesEditAndPaymentActionsAndTheEditModal(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('vp-action--edit', $html);
        $this->assertStringContainsString('edit_ticket=501', $html);
        $this->assertStringContainsString('vp-action--pay', $html);
        $this->assertStringContainsString('id="editViolationModal"', $html);
        $this->assertStringContainsString('name="from" value="admin-violator-profile"', $html);
    }

    public function testNonAdminRenderKeepsEditModalOut(): void
    {
        $html = $this->render(['isAdmin' => false]);

        $this->assertStringNotContainsString('edit_ticket=501', $html);
        $this->assertStringNotContainsString('id="editViolationModal"', $html);
    }
}
