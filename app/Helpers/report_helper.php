<?php

/**
 * Shared presentation rules for the printable reports.
 *
 * The Revenue Report, the Violations Summary Report and the Violator Reports
 * all print as official office copies. Keeping the period wording, document
 * reference, filter summary and paper size in one place means a monthly report
 * says the same thing on every screen, and a yearly report is printed on the
 * same paper whichever family of report it belongs to.
 *
 * This helper only formats text and chooses a paper size; the date windows
 * themselves are resolved by App\Libraries\ReportPeriod.
 */

if (! function_exists('report_period_descriptor')) {
    /**
     * Human-readable period wording for a report header.
     *
     * @param string $periodType daily|weekly|monthly|yearly|custom
     * @param string $startDate  Y-m-d
     * @param string $endDate    Y-m-d
     *
     * @return array{
     *     kind: string,
     *     kind_short: string,
     *     range: string,
     *     range_short: string,
     *     reference: string,
     *     days: int,
     *     start: string,
     *     end: string
     * }
     */
    function report_period_descriptor(string $periodType, string $startDate, string $endDate): array
    {
        $startTs = strtotime($startDate) ?: time();
        $endTs   = strtotime($endDate) ?: $startTs;

        if ($endTs < $startTs) {
            [$startTs, $endTs] = [$endTs, $startTs];
        }

        // These labels are the exact wording of the Report Type dropdown, so
        // the printed sheet reads the same as the filter that produced it.
        $kind = match ($periodType) {
            'daily'   => 'Daily',
            'weekly'  => 'Weekly',
            'monthly' => 'Monthly',
            'yearly'  => 'Full Year',
            default   => 'Custom Range',
        };

        $kindShort = match ($periodType) {
            'daily'   => 'Daily',
            'weekly'  => 'Weekly',
            'monthly' => 'Monthly',
            'yearly'  => 'Full Year',
            default   => 'Custom',
        };

        $days = (int) floor(($endTs - $startTs) / 86400) + 1;

        if ($periodType === 'daily') {
            $range      = date('l, F j, Y', $startTs);
            $rangeShort = date('M j, Y', $startTs);
            $reference  = date('Y-m-d', $startTs);
        } elseif ($periodType === 'weekly') {
            $range      = report_date_span($startTs, $endTs) . ' (Monday–Sunday)';
            $rangeShort = report_date_span($startTs, $endTs, true);
            $reference  = date('o-\WW', $startTs);
        } elseif ($periodType === 'yearly') {
            // The filter shows the calendar year; the sheet states it the same
            // way, followed by the exact dates it covers.
            $range      = 'CY ' . date('Y', $startTs) . ' · ' . report_date_span($startTs, $endTs);
            $rangeShort = 'CY ' . date('Y', $startTs);
            $reference  = date('Y', $startTs);
        } elseif ($periodType === 'monthly') {
            $range      = report_date_span($startTs, $endTs);
            $rangeShort = date('F Y', $startTs);
            $reference  = date('Y-m', $startTs);
        } else {
            $range      = report_date_span($startTs, $endTs);
            $rangeShort = report_date_span($startTs, $endTs, true);
            $reference  = date('Ymd', $startTs) . '-' . date('Ymd', $endTs);
        }

        if ($periodType === 'custom' && $days > 1) {
            $range .= ' (' . number_format($days) . ' days)';
        }

        return [
            'kind'        => $kind,
            'kind_short'  => $kindShort,
            'range'       => $range,
            'range_short' => $rangeShort,
            'reference'   => $reference,
            'days'        => $days,
            'start'       => date('Y-m-d', $startTs),
            'end'         => date('Y-m-d', $endTs),
        ];
    }
}

if (! function_exists('report_date_span')) {
    /**
     * One readable date span: "November 23–29, 2026",
     * "November 30 – December 6, 2026", or "December 29, 2025 – January 4, 2026".
     */
    function report_date_span(int $startTs, int $endTs, bool $short = false): string
    {
        $sameYear  = date('Y', $startTs) === date('Y', $endTs);
        $sameMonth = $sameYear && date('n', $startTs) === date('n', $endTs);
        $sameDay   = $sameMonth && date('j', $startTs) === date('j', $endTs);

        if ($sameDay) {
            return date($short ? 'M j, Y' : 'F j, Y', $startTs);
        }

        if ($sameMonth) {
            return date($short ? 'M j' : 'F j', $startTs)
                . '–' . date('j, Y', $endTs);
        }

        if ($sameYear) {
            return date($short ? 'M j' : 'F j', $startTs)
                . ' – ' . date($short ? 'M j, Y' : 'F j, Y', $endTs);
        }

        return date($short ? 'M j, Y' : 'F j, Y', $startTs)
            . ' – ' . date($short ? 'M j, Y' : 'F j, Y', $endTs);
    }
}

if (! function_exists('report_family_meta')) {
    /**
     * The official title and reference prefix for one report family.
     *
     * @return array{title: string, prefix: string}
     */
    function report_family_meta(string $family): array
    {
        return match ($family) {
            'violations'      => ['title' => 'TRAFFIC VIOLATIONS SUMMARY REPORT', 'prefix' => 'VSR'],
            'violator'        => ['title' => 'VIOLATOR APPREHENSION & SANCTION REPORT', 'prefix' => 'VAR'],
            'violator_period' => ['title' => 'APPREHENSION & SANCTION REPORT', 'prefix' => 'VPR'],
            'violator_year'   => ['title' => 'ANNUAL APPREHENSION & SANCTION REPORT', 'prefix' => 'VYR'],
            default           => ['title' => 'TRAFFIC CITATION & REVENUE REPORT', 'prefix' => 'TCR'],
        };
    }
}

if (! function_exists('report_reference')) {
    /**
     * A stable, period-based document control number. It is not a database
     * serial: the same period always prints the same number, which is what an
     * office copy needs when it is filed or cited in a reply.
     *
     * @param array{reference?: string} $descriptor
     */
    function report_reference(string $family, array $descriptor, string $suffix = ''): string
    {
        $prefix = report_family_meta($family)['prefix'];
        $period = (string) ($descriptor['reference'] ?? date('Ymd'));

        if ($suffix !== '') {
            $period .= '-' . preg_replace('/[^A-Za-z0-9]+/', '', $suffix);
        }

        return 'CTRAMO-' . $prefix . '-' . $period;
    }
}

if (! function_exists('report_filter_summary')) {
    /**
     * The filter line printed under the letterhead, so a reader can see what
     * the figures do and do not include.
     *
     * @param array<int, array<string, mixed>> $types
     */
    function report_filter_summary($status, $typeId, array $types = [], string $search = ''): string
    {
        $status = trim((string) ($status ?? ''));
        $typeId = trim((string) ($typeId ?? ''));
        $search = trim($search);

        $parts = [];
        $parts[] = 'Citation Status: ' . ($status !== '' ? $status : 'All Statuses');

        $typeName = '';
        if ($typeId !== '') {
            foreach ($types as $type) {
                if ((string) ($type['id'] ?? '') === $typeId) {
                    $typeName = (string) ($type['violation_name'] ?? '');
                    break;
                }
            }

            $typeName = $typeName !== '' ? $typeName : 'Selected offense';
        }

        $parts[] = 'Violation Offense: ' . ($typeName !== '' ? $typeName : 'All Offenses');

        if ($search !== '') {
            $parts[] = 'Search: “' . $search . '”';
        }

        return implode(' · ', $parts);
    }
}

if (! function_exists('report_generated_by')) {
    /**
     * The person the system records as having generated the document.
     */
    function report_generated_by(): string
    {
        $name = trim((string) (session()->get('full_name') ?? ''));

        if ($name === '') {
            $name = trim((string) (session()->get('username') ?? ''));
        }

        return $name !== '' ? $name : 'System Administrator';
    }
}

if (! function_exists('report_document_context')) {
    /**
     * Everything a report view needs to print its official letterhead, control
     * band and sign-off. Building it here keeps the five report screens from
     * drifting apart: the same period wording, the same reference number and
     * the same paper rule appear on every family.
     *
     * @param array<int, array<string, mixed>> $types
     * @param array<string, string>            $overrides title, reference, suffix
     *
     * @return array<string, mixed>
     */
    function report_document_context(
        string $family,
        string $periodType,
        string $startDate,
        string $endDate,
        $status = null,
        $typeId = null,
        array $types = [],
        string $search = '',
        array $overrides = []
    ): array {
        $descriptor = report_period_descriptor($periodType, $startDate, $endDate);
        $meta       = report_family_meta($family);

        $title = trim((string) ($overrides['title'] ?? ''));
        $title = $title !== '' ? $title : $meta['title'];

        $reference = trim((string) ($overrides['reference'] ?? ''));
        if ($reference === '') {
            $reference = report_reference($family, $descriptor, (string) ($overrides['suffix'] ?? ''));
        }

        $range = trim((string) ($overrides['range'] ?? ''));
        $range = $range !== '' ? $range : $descriptor['range'];

        return [
            'family'       => $family,
            'title'        => $title,
            'descriptor'   => $descriptor,
            'kind'         => $descriptor['kind'],
            'kind_line'    => $descriptor['kind'] . ' Report',
            'range'        => $range,
            'range_short'  => $descriptor['range_short'],
            'reference'    => $reference,
            'paper'        => report_paper($periodType),
            'filters'      => report_filter_summary($status, $typeId, $types, $search),
            'generated_by' => report_generated_by(),
            'generated_at' => date('F j, Y g:i A'),
            'period_type'  => $periodType,
            'start'        => $descriptor['start'],
            'end'          => $descriptor['end'],
        ];
    }
}

if (! function_exists('report_css_content')) {
    /**
     * A plain string made safe for a CSS `content:` declaration. The running
     * footer prints the report reference, so it must not be able to end the
     * CSS string early or open a new rule.
     */
    function report_css_content(string $value): string
    {
        return str_replace(
            ['\\', '"', "\r", "\n"],
            ['\\\\', '\\"', ' ', ' '],
            $value
        );
    }
}

if (! function_exists('report_paper')) {
    /**
     * The office's paper rule: A4 for day/week/month/custom reports, long bond
     * (8.5 × 13 in) for a full year, where the taller sheet keeps more rows on
     * one page. The same rule is used by every report family.
     *
     * @return array{css: string, label: string, short: string}
     */
    function report_paper(string $periodType): array
    {
        if ($periodType === 'yearly') {
            return [
                'css'   => '8.5in 13in',
                'label' => 'Long bond (8.5 × 13 in)',
                'short' => '8.5 × 13 in',
            ];
        }

        return [
            'css'   => 'A4 portrait',
            'label' => 'A4 (210 × 297 mm)',
            'short' => 'A4',
        ];
    }
}
