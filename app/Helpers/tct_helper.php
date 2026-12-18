<?php

if (! function_exists('normalize_tct_number')) {
    /**
     * Normalize user input to official TCT format: YYYY-XXXXXXX (7-digit serial).
     */
    function normalize_tct_number(?string $value, ?int $defaultYear = null): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{1,7})$/', $value, $matches)) {
            return sprintf('%s-%07d', $matches[1], (int) $matches[2]);
        }

        if (preg_match('/^\d{1,7}$/', $value)) {
            $year = $defaultYear ?? (int) date('Y');

            return sprintf('%d-%07d', $year, (int) $value);
        }

        return null;
    }
}

if (! function_exists('tct_base_ticket_id')) {
    /**
     * The official TCT number behind a stored ticket id.
     *
     * A cancelled ticket keeps its history under a "-V<row id>" suffix so the
     * same number can safely be issued to a later violation. Every display and
     * lookup that means the printed number should use the base value.
     */
    function tct_base_ticket_id(?string $ticketId): string
    {
        $ticketId = trim((string) $ticketId);

        if (preg_match('/^(\d{4}-\d{1,7})-V\d+$/i', $ticketId, $matches)) {
            return $matches[1];
        }

        return $ticketId;
    }
}

if (! function_exists('tct_void_ticket_id')) {
    /**
     * Build the internal id that keeps a cancelled ticket in history without
     * continuing to own the printed number.
     */
    function tct_void_ticket_id(?string $ticketId, int $rowId): string
    {
        $base = tct_base_ticket_id($ticketId);

        return $base === '' ? '' : $base . '-V' . max(0, $rowId);
    }
}

if (! function_exists('tct_is_voided_ticket')) {
    /**
     * Whether the stored id is the internal history id of a cancelled ticket.
     */
    function tct_is_voided_ticket(?string $ticketId): bool
    {
        return (bool) preg_match('/^\d{4}-\d{1,7}-V\d+$/i', trim((string) $ticketId));
    }
}

if (! function_exists('tct_display_ticket_id')) {
    /**
     * The TCT number to show to a person. Cancelled history rows carry an
     * internal suffix that must never appear on screen or in an export.
     */
    function tct_display_ticket_id(?string $ticketId, string $fallback = 'N/A'): string
    {
        $base = tct_base_ticket_id($ticketId);

        return $base !== '' ? $base : $fallback;
    }
}

if (! function_exists('parse_tct_number')) {
    /**
     * Parse a stored ticket id into prefix (YYYY-) and serial (XXXXXXX) for display.
     */
    function parse_tct_number(?string $ticketId, ?int $violationId = null, ?string $violationDate = null): array
    {
        $ticketId = trim((string) $ticketId);

        if ($ticketId !== '' && preg_match('/^(\d{4})-(\d{1,7})(?:-V\d+)?$/i', $ticketId, $matches)) {
            return [
                'prefix' => $matches[1] . '-',
                'serial' => str_pad($matches[2], 7, '0', STR_PAD_LEFT),
                'full'   => sprintf('%s-%07d', $matches[1], (int) $matches[2]),
            ];
        }

        $year = $violationDate ? (int) date('Y', strtotime($violationDate)) : (int) date('Y');
        $serial = str_pad((string) max(0, (int) $violationId), 7, '0', STR_PAD_LEFT);

        return [
            'prefix' => $year . '-',
            'serial' => $serial,
            'full'   => $year . '-' . $serial,
        ];
    }
}

if (! function_exists('format_tct_number_display')) {
    /**
     * Render TCT number with year prefix and red serial, matching the official ticket.
     */
    function format_tct_number_display(?string $ticketId, ?int $violationId = null, ?string $violationDate = null): string
    {
        $parsed = parse_tct_number($ticketId, $violationId, $violationDate);

        return esc($parsed['prefix']) . '<span class="tct-red-no">' . esc($parsed['serial']) . '</span>';
    }
}

if (! function_exists('tct_split_name')) {
    /**
     * Split a citation name into First / Middle / Last so the printed ticket
     * can line each part up above its own (First) / (Middle) / (Last) label.
     *
     * The stored parts win whenever one of them exists; a legacy full name is
     * parsed only when they are all missing — first word = first name,
     * last word = last name, anything in between = middle name.
     *
     * @return array{first: string, middle: string, last: string}
     */
    function tct_split_name(?string $first = null, ?string $middle = null, ?string $last = null, ?string $full = null): array
    {
        $first  = trim((string) $first);
        $middle = trim((string) $middle);
        $last   = trim((string) $last);

        if ($first !== '' || $last !== '') {
            $midWords = array_values(array_filter(preg_split('/\s+/', $middle) ?: [], static fn($w) => $w !== ''));
            if (count($midWords) >= 2 && mb_strlen(trim((string) end($midWords), " .")) === 1) {
                $lastMid = (string) array_pop($midWords);
                $first = trim($first . ' ' . implode(' ', $midWords));
                $middle = $lastMid;
            }
            return ['first' => $first, 'middle' => $middle, 'last' => $last];
        }

        $parts = preg_split('/\s+/', trim((string) $full)) ?: [];
        $parts = array_values(array_filter($parts, static fn ($part) => $part !== ''));

        if ($parts === []) {
            return ['first' => '', 'middle' => '', 'last' => ''];
        }

        if (count($parts) === 1) {
            return ['first' => $parts[0], 'middle' => '', 'last' => ''];
        }

        if (count($parts) === 2) {
            return ['first' => $parts[0], 'middle' => '', 'last' => $parts[1]];
        }

        $lastWord = $parts[count($parts) - 1];
        $penultimate = $parts[count($parts) - 2];
        // If penultimate is a single-letter initial (e.g. ['kenneth', 'caleb', 't.', 'barredo'])
        if (count($parts) >= 4 && mb_strlen(trim((string) $penultimate, " .")) === 1) {
            return [
                'first'  => implode(' ', array_slice($parts, 0, -2)),
                'middle' => $penultimate,
                'last'   => $lastWord,
            ];
        }

        return [
            'first'  => $parts[0],
            'middle' => implode(' ', array_slice($parts, 1, -1)),
            'last'   => $parts[count($parts) - 1],
        ];
    }
}

if (! function_exists('kabankalan_areas')) {
    /**
     * Coverage areas (barangays) served by the CTRAMO Kabankalan stations.
     * Reference list only; the citation Place field and the officer's
     * assigned-area picker use tct_location_options() instead.
     */
    function kabankalan_areas(): array
    {
        return [
            'Barangay 1 (Poblacion)', 'Barangay 2 (Poblacion)', 'Barangay 3 (Poblacion)', 'Barangay 4 (Poblacion)',
            'Barangay 5 (Poblacion)', 'Barangay 6 (Poblacion)', 'Barangay 7 (Poblacion)', 'Barangay 8 (Poblacion)',
            'Barangay 9 (Poblacion)', 'Bantayan', 'Binicuil', 'Camansi', 'Camingawan', 'Camugao', 'Carol-an',
            'Daan Banua', 'Hilamonan', 'Inapoy', 'Linao', 'Locotan', 'Magballo', 'Oringao', 'Orong',
            'Pinaguinpinan', 'Salong', 'Tabugon', 'Tagoc', 'Tagukon', 'Talubangi', 'Tampalon', 'Tan-Awan', 'Tapi',
        ];
    }
}

if (! function_exists('tct_location_options')) {
    /**
     * Place suggestions printed on the citation form.
     *
     * These are the DETAIL entries on the CTRAMO Kabankalan assigned-area
     * duty postings (Mon–Fri, Sat, Sun and the 24/7 detail), kept verbatim so
     * a ticket's Place matches the officer's assigned-area sheet. The Place
     * field stays free-text for anything else.
     *
     * @return list<string>
     */
    function tct_location_options(): array
    {
        return [
            // Monday to Friday detail
            'City Mall / G-Mall & Fenez Avenue',
            'Ceres / Col. Health / City Mall',
            'Shell, Cor. Nolod',
            'ICC Gimenez Blanco Pharmacy',
            'LGU-Guimbangon (Main)',
            'Gasoline / Lights',
            'Bingkingan',
            'Broadway / M&S',
            'Bread Box (Main)',
            'Groceries / Meat Sec.',
            'Unloading',
            'Tagula',
            'G-Mall / Crock Stock Farm',
            'Rivision / Nolod',
            'By-Pass / Shell Station',
            'B-Ri / Kab.',
            'District Hospital',
            'Patrol / 24/7',
            'City Hall',
            'Public Plaza / Cathedral Church, Brgy. 6, Cross Street',
            // Saturday / Sunday detail
            'E-Bus',
            'Ceres Terminal',
            'Cagayan Central College',
            'Tire Bums',
            'Traffic Lights',
            'Bread Box',
            'Loading / Unloading',
            'G-Mall / Stockfarm',
            'Rounding',
            'Radio Operator',
            // 24/7 post detail
            'Ceres',
            'Bus',
        ];
    }
}

if (! function_exists('sanction_label')) {
    /**
     * Name how many sanctions a violator carries, one per apprehension.
     *
     * "Offense" belongs to a violation type on a ticket, so a person's history
     * reads as a sanction record ("2nd Sanction") rather than an offense count.
     */
    function sanction_label(int $count): string
    {
        if ($count <= 0) {
            return 'No Sanction Record';
        }

        $lastTwo = $count % 100;

        $suffix = ($lastTwo >= 11 && $lastTwo <= 13)
            ? 'th'
            : match ($count % 10) {
                1       => 'st',
                2       => 'nd',
                3       => 'rd',
                default => 'th',
            };

        return $count . $suffix . ' Sanction';
    }
}

if (! function_exists('tct_standard_violations')) {
    /**
     * The offences printed on the official CTRAMO citation ticket (TCT).
     *
     * This is the single source of truth for the printed checklist: the
     * enforcer view, the print/roll layouts, the admin copy and the driver
     * copy all render this list, so they can never drift apart. It mirrors
     * the pre-printed C.O. # 2023-006 form, tricycle offences only.
     *
     * @return list<string>
     */
    function tct_standard_violations(): array
    {
        return [
            'Unlicensed driver',
            'Unregistered MV',
            'Colorum/Unfranchised Operation',
            'Invalid or Suspended/revoked/expired CR',
            'Out of Route',
            'Discourteous driver/conduct',
            'CR/OR not carried',
            'Unauthorized improvised plates',
            'No required MV parts/acc.',
            'No body (plate) number, for hire MV',
            'Allowing passenger on top of MV',
            'Reckless driving',
            'Obstruction',
            'Other Violations',
        ];
    }
}

if (! function_exists('tct_offence_matches')) {
    /**
     * Does a recorded offence name refer to the same offence as a printed
     * checklist line? Names are compared case-insensitively, and either side
     * may be the shorter form ("CR/OR Not Carried" vs "CR/OR not carried").
     */
    function tct_offence_matches(string $offence, string $standard): bool
    {
        $offence  = strtolower(trim($offence));
        $standard = strtolower(trim($standard));

        if ($offence === '' || $standard === '') {
            return false;
        }

        return $offence === $standard
            || strpos($offence, $standard) !== false
            || strpos($standard, $offence) !== false;
    }
}

if (! function_exists('tct_checklist_violation_types')) {
    /**
     * Narrow active violation-type rows to the offences printed on the TCT,
     * in the printed order, so the record/edit checklist matches the paper
     * ticket even when the catalog holds other ordinance offences.
     *
     * @param list<array<string, mixed>> $types Active violation-type rows.
     *
     * @return list<array<string, mixed>>
     */
    function tct_checklist_violation_types(array $types): array
    {
        $checklist = [];

        foreach (tct_standard_violations() as $standard) {
            foreach ($types as $type) {
                if (tct_offence_matches((string) ($type['violation_name'] ?? ''), $standard)) {
                    $checklist[] = $type;
                    break;
                }
            }
        }

        return $checklist;
    }
}

if (! function_exists('tct_has_unlisted_violation')) {
    /**
     * True when a ticket carries an offence that has no line of its own on the
     * printed form, so it has to be reported under "Other Violations".
     *
     * @param list<string> $activeNames Offence names recorded on the ticket.
     */
    function tct_has_unlisted_violation(array $activeNames): bool
    {
        foreach ($activeNames as $offence) {
            $matchesAStandardLine = false;

            foreach (tct_standard_violations() as $standard) {
                if ($standard === 'Other Violations') {
                    continue;
                }

                if (tct_offence_matches((string) $offence, $standard)) {
                    $matchesAStandardLine = true;
                    break;
                }
            }

            if (! $matchesAStandardLine) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('tct_is_checked')) {
    /**
     * Whether one printed checklist line is ticked for this ticket.
     *
     * An offence outside the form is reported as "Other Violations", so that
     * line is ticked whenever the ticket carries anything unlisted — otherwise
     * a citation for an unlisted offence would print with no box ticked at all.
     *
     * @param list<string> $activeNames Offence names recorded on the ticket.
     */
    function tct_is_checked(string $standard, array $activeNames): bool
    {
        foreach ($activeNames as $offence) {
            if (tct_offence_matches((string) $offence, $standard)) {
                return true;
            }
        }

        return $standard === 'Other Violations' && tct_has_unlisted_violation($activeNames);
    }
}

if (! function_exists('tct_known_suffixes')) {
    /**
     * The name suffixes the ticket recognises after a last name.
     */
    function tct_known_suffixes(): array
    {
        return ['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'];
    }
}

if (! function_exists('tct_split_name_suffix')) {
    /**
     * Pull a trailing suffix off a last name.
     *
     * "Dimagiba Jr." becomes ['last' => 'Dimagiba', 'suffix' => 'Jr.'], and
     * "Dimagiba" stays as it is with an empty suffix. The ticket form shows
     * the two parts in separate boxes, so the stored full name has to be
     * split again whenever it is loaded back into the form.
     *
     * @return array{last: string, suffix: string}
     */
    function tct_split_name_suffix(?string $lastName): array
    {
        $lastName = trim(preg_replace('/\s+/', ' ', (string) $lastName));

        foreach (tct_known_suffixes() as $suffix) {
            $bare    = rtrim($suffix, '.');
            $pattern = '/^(.*?)[\s,]+' . preg_quote($bare, '/') . '\.?$/i';

            if (preg_match($pattern, $lastName, $matches) === 1 && trim($matches[1]) !== '') {
                return ['last' => trim($matches[1]), 'suffix' => $suffix];
            }
        }

        return ['last' => $lastName, 'suffix' => ''];
    }
}

if (! function_exists('tct_join_name_suffix')) {
    /**
     * Join a last name and its suffix without ever writing the suffix twice.
     *
     * "Dimagiba" + "Jr" -> "Dimagiba Jr." while "Dimagiba Jr." + "" keeps the
     * suffix it already carries, so saving an older ticket does not drop it.
     */
    function tct_join_name_suffix(?string $lastName, ?string $suffix): string
    {
        $parts = tct_split_name_suffix($lastName);
        $suffix = trim((string) $suffix);

        if ($suffix === '') {
            $suffix = $parts['suffix'];
        } else {
            $bare = strtoupper(trim(rtrim($suffix, '.')));
            foreach (tct_known_suffixes() as $known) {
                if (strtoupper(rtrim($known, '.')) === $bare) {
                    $suffix = $known;
                    break;
                }
            }
        }

        return trim($parts['last'] . ' ' . $suffix);
    }
}

if (! function_exists('user_name_suffix')) {
    /**
     * Normalize a user account's name suffix for display and storage.
     *
     * Known suffixes take their conventional form regardless of how they were
     * typed ("jr" -> "Jr.", "iii" -> "III"); anything else is kept as entered,
     * with whitespace collapsed. An empty value stays empty.
     */
    function user_name_suffix(?string $suffix): string
    {
        $suffix = trim((string) preg_replace('/\s+/', ' ', (string) $suffix));

        if ($suffix === '') {
            return '';
        }

        $bare = rtrim($suffix, '.');

        foreach (tct_known_suffixes() as $known) {
            if (strcasecmp(rtrim($known, '.'), $bare) === 0) {
                return $known;
            }
        }

        return $suffix;
    }
}

if (! function_exists('user_middle_initial')) {
    /**
     * Format a middle initial for display with exactly one trailing period.
     */
    function user_middle_initial(?string $initial): string
    {
        $initial = trim((string) preg_replace('/\s+/', ' ', (string) $initial));
        $bare    = rtrim($initial, '.');

        return $bare === '' ? '' : $bare . '.';
    }
}

if (! function_exists('user_full_name')) {
    /**
     * Compose a user account's display name from its stored name parts.
     *
     * The suffix follows the last name ("Dimagiba Jr."). The middle initial
     * is opt-in because most directory views show first + last only.
     */
    function user_full_name(array $user, bool $includeMiddle = false): string
    {
        $parts = array_filter([
            trim((string) ($user['firstname'] ?? '')),
            $includeMiddle ? user_middle_initial((string) ($user['middle_initial'] ?? '')) : '',
            trim((string) ($user['lastname'] ?? '')),
            trim((string) ($user['name_suffix'] ?? '')),
        ], static fn (string $part): bool => $part !== '');

        return trim((string) preg_replace('/\s+/', ' ', implode(' ', $parts)));
    }
}

if (! function_exists('session_user_full_name')) {
    /**
     * The signed-in user's display name, preferring the stored name parts so a
     * stale session full_name cannot drop the middle-initial period.
     */
    function session_user_full_name(): string
    {
        $session = session();
        $name    = user_full_name([
            'firstname'      => (string) ($session->get('firstname') ?? ''),
            'middle_initial' => (string) ($session->get('middle_initial') ?? ''),
            'lastname'       => (string) ($session->get('lastname') ?? ''),
            'name_suffix'    => (string) ($session->get('name_suffix') ?? ''),
        ], true);

        if ($name !== '') {
            return $name;
        }

        $name = trim((string) ($session->get('full_name') ?? ''));

        return $name !== '' ? $name : trim((string) ($session->get('username') ?? ''));
    }
}

if (! function_exists('tricycle_icon')) {
    /**
     * Inline tricycle icon for plate pills, plate badges and hero plates.
     *
     * Bootstrap Icons has no tricycle glyph, so this is the system's own
     * sidecar-tricycle SVG (motorcycle front with a steering column and a
     * windowed sidecar cabin under a canopy). It draws in currentColor, so
     * it inherits the pill's text color exactly like the icon font it
     * replaced, and it sizes to 1em so existing font-size rules keep working.
     *
     * @param string $extraClass Optional spacing classes, e.g. "me-1".
     */
    function tricycle_icon(string $extraClass = ''): string
    {
        return '<svg class="tricycle-icon' . ($extraClass !== '' ? ' ' . esc($extraClass, 'attr') : '') . '"'
            . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" width="1em" height="1em"'
            . ' fill="currentColor" style="vertical-align:-.125em" aria-hidden="true" focusable="false">'
            . '<circle cx="3.9" cy="12.5" r="2.05" fill="none" stroke="currentColor" stroke-width="1.4"/>'
            . '<circle cx="11.9" cy="12.5" r="2.05" fill="none" stroke="currentColor" stroke-width="1.4"/>'
            . '<path d="M3.9 10.4 5.5 6.3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
            . '<path d="M4.6 6.3h1.7" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
            . '<path fill-rule="evenodd" d="M7.6 5.9h5.6c.6 0 1 .4 1 1v3.2c0 .6-.4 1-1 1H7.6c-.6 0-1-.4-1-1V6.9c0-.6.4-1 1-1Zm1.1 1.2v2h2.5v-2H8.7Z"/>'
            . '<rect x="6.3" y="4.3" width="7.7" height="1.6" rx=".8"/>'
            . '</svg>';
    }
}

if (! function_exists('or_format_number')) {
    /**
     * Format an OR number the way it is printed: optional letter, hyphen,
     * zero-padded serial (e.g. A-234581).
     */
    function or_format_number(?string $letter, int $number, int $width = 6): string
    {
        $digits = str_pad((string) max(0, $number), max(1, min(18, $width)), '0', STR_PAD_LEFT);
        $letter = strtoupper(trim((string) $letter));

        return $letter !== '' ? $letter . '-' . $digits : $digits;
    }
}

if (! function_exists('or_next_series_range')) {
    /**
     * The booklet after the given one: same letter and page count, serials
     * continuing where the finished series stopped. Null when the printed OR
     * would outgrow the 18-character limit.
     *
     * @param array<string, mixed> $series
     *
     * @return array{letter: string, start_number: int, end_number: int, number_width: int}|null
     */
    function or_next_series_range(array $series): ?array
    {
        $start  = max(1, (int) ($series['start_number'] ?? 1));
        $end    = max($start, (int) ($series['end_number'] ?? $start));
        $letter = strtoupper(trim((string) ($series['letter'] ?? '')));
        $width  = max(1, (int) ($series['number_width'] ?? 6));

        $nextStart = $end + 1;
        if (! is_int($nextStart)) {
            return null;
        }

        $nextEnd = $nextStart + ($end - $start);
        if (! is_int($nextEnd) || strlen(or_format_number($letter, $nextEnd, $width)) > 18) {
            return null;
        }

        return [
            'letter'       => $letter,
            'start_number' => $nextStart,
            'end_number'   => $nextEnd,
            'number_width' => $width,
        ];
    }
}

if (! function_exists('or_number_parts')) {
    /**
     * Parse a printed OR number into its letter and numeric parts.
     *
     * @return array{letter: string, number: int, digits: string}|null
     */
    function or_number_parts(?string $value): ?array
    {
        $value = strtoupper(trim((string) $value));
        if ($value === '' || preg_match('/^([A-Z]{0,6})[\s-]*([0-9]{1,18})$/', $value, $matches) !== 1) {
            return null;
        }

        $number = (int) $matches[2];
        if ($number < 1) {
            return null;
        }

        return [
            'letter' => $matches[1],
            'number' => $number,
            'digits' => $matches[2],
        ];
    }
}
