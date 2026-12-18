<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * OR numbers are printed with an optional booklet letter but stored as one
 * string, so the formatter and parser must round-trip exactly.
 *
 * @internal
 */
final class OrNumberHelperTest extends CIUnitTestCase
{
    public function testFormattingAddsLetterAndPadsSerial(): void
    {
        $this->assertSame('A-234581', or_format_number('a', 234581));
        $this->assertSame('000036', or_format_number('', 36));
        $this->assertSame('004', or_format_number('', 4, 3));
        $this->assertSame('1234567', or_format_number(null, 1234567));
    }

    public function testParsingAcceptsThePrintedForms(): void
    {
        $this->assertSame(
            ['letter' => 'A', 'number' => 234581, 'digits' => '234581'],
            or_number_parts(' a-234581 ')
        );
        $this->assertSame(
            ['letter' => 'A', 'number' => 234581, 'digits' => '234581'],
            or_number_parts('A234581')
        );
        $this->assertSame(
            ['letter' => '', 'number' => 234581, 'digits' => '234581'],
            or_number_parts('234581')
        );
    }

    public function testParsingRejectsBlankAndZeroNumbers(): void
    {
        $this->assertNull(or_number_parts(''));
        $this->assertNull(or_number_parts('A-'));
        $this->assertNull(or_number_parts('A-0'));
        $this->assertNull(or_number_parts('1234567890123456789'));
    }

    public function testNextSeriesContinuesAfterTheFinishedBooklet(): void
    {
        $next = or_next_series_range([
            'letter'       => 'a',
            'start_number' => 1,
            'end_number'   => 100,
            'number_width' => 6,
        ]);

        $this->assertSame([
            'letter'       => 'A',
            'start_number' => 101,
            'end_number'   => 200,
            'number_width' => 6,
        ], $next);

        $asPrinted = or_next_series_range([
            'letter'       => '',
            'start_number' => 234570,
            'end_number'   => 234999,
        ]);
        $this->assertSame(235000, $asPrinted['start_number']);
        $this->assertSame(235429, $asPrinted['end_number']);

        // A three-digit booklet stays three digits for the next booklet too.
        $threeDigit = or_next_series_range([
            'letter'       => '',
            'start_number' => 1,
            'end_number'   => 100,
            'number_width' => 3,
        ]);
        $this->assertSame(3, $threeDigit['number_width']);
        $this->assertSame(101, $threeDigit['start_number']);

        // A further serial would not fit on an 18-character printed OR.
        $this->assertNull(or_next_series_range([
            'start_number' => 1,
            'end_number'   => 999999999999999999,
        ]));
    }
}
