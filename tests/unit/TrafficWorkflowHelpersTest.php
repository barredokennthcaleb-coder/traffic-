<?php

use App\Database\ViolationTypeCatalog;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class TrafficWorkflowHelpersTest extends CIUnitTestCase
{
    public function testNormalizesSerialOnlyTicketNumbersUsingTheSelectedYear(): void
    {
        $this->assertSame('2026-0000123', normalize_tct_number('123', 2026));
    }

    public function testNormalizesTicketNumbersWithAYearPrefix(): void
    {
        $this->assertSame('2024-0030268', normalize_tct_number('2024-30268'));
    }

    public function testRejectsMalformedTicketNumbers(): void
    {
        $this->assertNull(normalize_tct_number('2024/30268'));
        $this->assertNull(normalize_tct_number('12345678', 2026));
        $this->assertNull(normalize_tct_number('', 2026));
    }

    public function testCancelledHistoryIdsKeepTheirBaseTctNumberForDisplay(): void
    {
        $this->assertTrue(tct_is_voided_ticket('2026-0000035-V123'));
        $this->assertFalse(tct_is_voided_ticket('2026-0000035'));
        $this->assertSame('2026-0000035', tct_base_ticket_id('2026-0000035-V123'));
        $this->assertSame('2026-0000035', tct_display_ticket_id('2026-0000035-V123'));
        $this->assertSame('2026-0000035-V123', tct_void_ticket_id('2026-0000035', 123));
        $this->assertSame('LEGACY-1', tct_display_ticket_id('LEGACY-1'));
    }

    public function testParsesCancelledHistoryIdsAsTheirPrintedNumber(): void
    {
        $parsed = parse_tct_number('2026-0000035-V123');

        $this->assertSame('2026-', $parsed['prefix']);
        $this->assertSame('0000035', $parsed['serial']);
        $this->assertSame('2026-0000035', $parsed['full']);
    }

    public function testUsesCorrectSanctionOrdinalForTeenCounts(): void
    {
        $this->assertSame('11th Sanction', sanction_label(11));
        $this->assertSame('12th Sanction', sanction_label(12));
        $this->assertSame('13th Sanction', sanction_label(13));
    }

    public function testUsesCorrectSanctionOrdinalForOtherCounts(): void
    {
        $this->assertSame('1st Sanction', sanction_label(1));
        $this->assertSame('2nd Sanction', sanction_label(2));
        $this->assertSame('3rd Sanction', sanction_label(3));
        $this->assertSame('21st Sanction', sanction_label(21));
        $this->assertSame('No Sanction Record', sanction_label(0));
    }

    public function testTricycleIconRendersInlineSvgThatInheritsTextColor(): void
    {
        $icon = tricycle_icon();

        $this->assertStringContainsString('<svg', $icon);
        $this->assertStringContainsString('viewBox="0 0 16 16"', $icon);
        $this->assertStringContainsString('fill="currentColor"', $icon);
        $this->assertStringContainsString('class="tricycle-icon"', $icon);
        $this->assertStringContainsString('aria-hidden="true"', $icon);
    }

    public function testTricycleIconCarriesEscapedSpacingClasses(): void
    {
        $this->assertStringContainsString('class="tricycle-icon me-1"', tricycle_icon('me-1'));

        // The optional class is escaped, so a crafted value can never break
        // out of the attribute even if a future caller feeds it user input.
        $this->assertStringNotContainsString('"><script', tricycle_icon('"><script'));
        $this->assertStringContainsString('&quot;&gt;&lt;script', tricycle_icon('"><script'));
    }

    public function testNormalizesKnownUserSuffixesAndKeepsUnknownOnes(): void
    {
        $this->assertSame('Jr.', user_name_suffix('jr'));
        $this->assertSame('Sr.', user_name_suffix('SR.'));
        $this->assertSame('III', user_name_suffix('iii'));
        $this->assertSame('Esq.', user_name_suffix('  Esq.  '));
        $this->assertSame('', user_name_suffix(''));
    }

    public function testUserFullNamePlacesTheSuffixAfterTheLastName(): void
    {
        $user = [
            'firstname'      => 'Juan',
            'middle_initial' => 'D',
            'lastname'       => 'Dela Cruz',
            'name_suffix'    => 'Jr.',
        ];

        $this->assertSame('Juan Dela Cruz Jr.', user_full_name($user));
        $this->assertSame('Juan D. Dela Cruz Jr.', user_full_name($user, true));
        $this->assertSame('D.', user_middle_initial('D'));
        $this->assertSame('D.', user_middle_initial(' D. '));
        $this->assertSame('', user_middle_initial(''));
        $this->assertSame('', user_middle_initial('.'));

        session()->set([
            'firstname'      => 'Kenneth Caleb',
            'middle_initial' => 'T',
            'lastname'       => 'Barredo',
            'name_suffix'    => '',
            'full_name'      => 'Kenneth Caleb T Barredo',
        ]);
        $this->assertSame('Kenneth Caleb T. Barredo', session_user_full_name());
        session()->remove(['firstname', 'middle_initial', 'lastname', 'name_suffix', 'full_name']);
    }

    public function testUserFullNameOmitsBlankNameParts(): void
    {
        $this->assertSame('', user_full_name(['firstname' => '', 'lastname' => '', 'name_suffix' => '']));
        $this->assertSame('Dela Cruz III', user_full_name([
            'firstname'   => '',
            'lastname'    => 'Dela Cruz',
            'name_suffix' => 'III',
        ]));
    }

    public function testChecklistKeepsOnlyTheOffencesPrintedOnTheTicket(): void
    {
        $types = tct_checklist_violation_types(ViolationTypeCatalog::all());

        $this->assertSame(
            array_map('strtolower', tct_standard_violations()),
            array_map(static fn (array $type): string => strtolower((string) $type['violation_name']), $types)
        );
    }
}
