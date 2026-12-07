<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Guards the enforcer profile's assigned-area picker.
 *
 * A brand-new enforcer has no citations and possibly no confirmed area yet.
 * The picker must still expose the same place areas as the citation form
 * instead of only a generic map fallback, and a confirmed area must stay
 * selected.
 *
 * @internal
 */
final class OfficerProfileAssignedAreaTest extends CIUnitTestCase
{
    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function profileData(array $overrides = []): array
    {
        return array_merge([
            'title'               => 'Enforcer Profile',
            'officer'             => [
                'id'             => 99,
                'username'       => 'newenforcer',
                'firstname'      => '',
                'lastname'       => '',
                'middle_initial' => '',
                'name_suffix'    => '',
                'email'          => 'newenforcer@gmail.com',
                'status'         => 'active',
                'duty_status'    => 'Active Patrol',
                'profile_image'  => null,
                'age'            => null,
                'address'        => '',
                'assigned_station' => null,
                'assigned_area'    => null,
            ],
            'records'             => [],
            'totalTickets'        => 0,
            'pendingCount'        => 0,
            'paidCount'           => 0,
            'cancelledCount'      => 0,
            'collectionPct'       => 0,
            'totalAmount'         => 0.0,
            'todayCount'          => 0,
            'thisMonthCount'      => 0,
            'enforcementPeriod'   => 'month',
            'enforcementDateNote' => 'December 2026',
            'enforcementStart'    => '2026-12-01',
            'enforcementEnd'      => '2026-12-31',
            'topOffense'          => 'None recorded',
            'topLocation'         => 'Kabankalan Proper',
            'badgeNumber'         => 'CTRAMO-ENF-099',
            'assignedStation'     => null,
            'assignedArea'        => null,
            'areas'               => [],
            'dutyStatus'          => 'Active Patrol',
            'dutyStatuses'        => ['Active Patrol', 'On Break', 'Off Duty'],
            'breakStartedAt'      => null,
            'offenseBreakdown'    => [],
            'offenseTotal'        => 0,
        ], $overrides);
    }

    public function testCitationFormStillUsesTheSharedPlaceList(): void
    {
        $html = view('officer/partials/tct_field_options');

        $this->assertStringContainsString('<datalist id="locationOptions">', $html);
        $this->assertStringContainsString('Ceres Terminal', $html);
        $this->assertStringContainsString('City Mall / G-Mall &amp; Fenez Avenue', $html);
    }

    public function testNewEnforcerSeesCitationPlaceAreasWithoutCitations(): void
    {
        $html    = view('officer/profile', $this->profileData());
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('same place options used when recording a new violation', $decoded);
        $this->assertStringContainsString('Ceres Terminal', $decoded);
        $this->assertStringContainsString('City Mall / G-Mall & Fenez Avenue', $decoded);
        $this->assertStringContainsString('UNCONFIRMED', $decoded);
        $this->assertStringContainsString('Choose your assigned area', $decoded);
        $this->assertStringContainsString('Not assigned yet', $decoded);

        // The picker must not fall back to the full barangay coverage list.
        $this->assertStringNotContainsString('Barangay 5 (Poblacion)', $decoded);

        // The generic map fallback must not masquerade as a real work area.
        $this->assertStringNotContainsString('>Kabankalan Proper</option>', $html);
    }

    public function testConfirmedAreaStaysSelectedAndWorkDetailsRender(): void
    {
        $html = view('officer/profile', $this->profileData([
            'assignedStation' => 'Ceres Terminal',
            'assignedArea'    => 'Bantayan, Kabankalan City',
        ]));
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Ceres Terminal', $decoded);
        $this->assertStringContainsString('Assigned Duty Station', $decoded);
        $this->assertStringContainsString('Assigned Place / Area', $decoded);
        $this->assertStringContainsString('CONFIRMED', $decoded);
        $this->assertStringContainsString('value="Bantayan, Kabankalan City"', $html);
        $this->assertStringContainsString('<option value="Bantayan, Kabankalan City"></option>', $html);
    }
}
