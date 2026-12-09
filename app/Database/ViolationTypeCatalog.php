<?php

namespace App\Database;

/**
 * Kabankalan City Ordinance No. 2023-006, Section 26 violation catalog.
 *
 * Existing system types keep their current names and descriptions; the
 * ordinance rows that duplicate them are represented by those rows instead
 * of being added twice. Types outside the ordinance are kept at the end of
 * the section they belong to.
 */
final class ViolationTypeCatalog
{
    /**
     * @return array<string, string> section key => display label
     */
    public static function categories(): array
    {
        return [
            'A' => 'A. Violation related to Motor Vehicle Registration, Franchise and Permit',
            'B' => 'B. Violation related to Licenses',
            'C' => 'C. Violation related to Plate and Stickers',
            'D' => 'D. Violation related to Motor Vehicle Parts, Accessories, and Marking',
            'E' => 'E. Violation Related to For Hire/Private Motor Vehicles Parts',
            'F' => 'F. Fraud and Falsities',
            'G' => 'G. Parking Violation',
            'H' => 'H. Other Violations',
        ];
    }

    /**
     * @return list<array{violation_name: string, description: string, fine_amount: float, points: int, status: string, category: string, sort_order: int}>
     */
    public static function all(): array
    {
        $categories = self::categories();
        $rows       = [];

        foreach (self::items() as $section => $items) {
            foreach (array_values($items) as $index => $item) {
                $rows[] = $item + [
                    'status'     => 'active',
                    'category'   => $categories[$section],
                    'sort_order' => $index + 1,
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, list<array{violation_name: string, description: string, fine_amount: float, points: int}>>
     */
    private static function items(): array
    {
        return [
            'A' => [
                [
                    'violation_name' => 'Colorum/Unfranchised Operation',
                    'description'    => 'Operating a public utility vehicle without a valid franchise or authority',
                    'fine_amount'    => 5000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Unauthorized transfer of franchise',
                    'description'    => 'Transferring a franchise to another person without authority from the City Government',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Permitting drivers to operate without the necessary accreditation or with an expired accreditation',
                    'description'    => 'Allowing a driver to operate without valid accreditation or with an expired accreditation',
                    'fine_amount'    => 5000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Unregistered MV',
                    'description'    => 'Operating an unregistered motor vehicle',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Operating tricycle with unregistered replacement parts, engine block, chassis, changing of body configuration without registration in addition to impounding the vehicles until each part are properly registered',
                    'description'    => 'Using unregistered replacement parts or changing the engine, chassis, or body configuration without registration; the vehicle is impounded until properly registered',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'CR/OR Not Carried',
                    'description'    => 'Failure to carry Certificate of Registration and Official Receipt while operating',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Invalid or Suspended/Revoked/Expired CR',
                    'description'    => 'Operating with an invalid, suspended, revoked, or expired Certificate of Registration',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => "Driving without an authorized tricycle driver's ID",
                    'description'    => "Driving a tricycle without an authorized tricycle driver's ID",
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Out of Route',
                    'description'    => 'Operating a public utility vehicle outside its authorized route',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
            ],
            'B' => [
                [
                    'violation_name' => 'Unlicensed Driver',
                    'description'    => "Operating a motor vehicle without a valid driver's license",
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => "Driving with a delinquent, invalid, suspended, ineffective, improper, or revoked driver's license",
                    'description'    => "Driving with a delinquent, invalid, suspended, ineffective, improper, or revoked driver's license",
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => "Failure to show or carry a driver's license",
                    'description'    => "Failure to show or carry a driver's license when required",
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Driving under the influence of alcohol or prohibited drugs, or with the mere smell of alcohol on the breath',
                    'description'    => 'Driving under the influence of alcohol or prohibited drugs, including the mere smell of alcohol on the breath',
                    'fine_amount'    => 2000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Allowing an unlicensed or improperly licensed person to drive the tricycle incurs a penalty for the operator',
                    'description'    => 'Allowing an unlicensed or improperly licensed person to drive the tricycle; the operator is penalized',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => "Allowing another person to use his/her driver's license",
                    'description'    => "Allowing another person to use one's driver's license",
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
            ],
            'C' => [
                [
                    'violation_name' => 'Operating a tricycle with plate that are not firmly attached and visible',
                    'description'    => 'Operating a tricycle with plates that are not firmly attached and visible',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Operating a tricycle with dirty or uncared for plates',
                    'description'    => 'Operating a tricycle with dirty or uncared-for plates',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Displaying plates in an inconspicuous manner',
                    'description'    => 'Displaying plates in an inconspicuous manner',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Operating a tricycle with a sticker issued by the City Government',
                    'description'    => 'Operating a tricycle with a sticker issued by the City Government',
                    'fine_amount'    => 5000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Unauthorized Improvised Plates',
                    'description'    => 'Using unauthorized, improvised, or tampered license plates',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Illegal transfer of LTO plates, or stickers',
                    'description'    => 'Illegally transferring LTO plates or stickers',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'No Body (Plate) Number, For Hire MV',
                    'description'    => 'For-hire motor vehicle operating without a visible body or plate number',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
            ],
            'D' => [
                [
                    'violation_name' => 'Operating a tricycle with defective brakes',
                    'description'    => 'Operating a tricycle with defective brakes',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Using an improper horn or signaling device',
                    'description'    => 'Using an improper horn or signaling device',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'No Required MV Parts/Acc.',
                    'description'    => 'Operating without required motor vehicle parts or accessories',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
            ],
            'E' => [
                [
                    'violation_name' => 'Operating a tricycle without a working speedometer',
                    'description'    => 'Operating a tricycle without a working speedometer',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Operating a tricycle with a defective or broken windshield',
                    'description'    => 'Operating a tricycle with a defective or broken windshield',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
            ],
            'F' => [
                [
                    'violation_name' => 'Use of fake license, identification card, or permit',
                    'description'    => 'Using a fake license, identification card, or permit',
                    'fine_amount'    => 2000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Use of fake CR, OR, plates, tags, stickers, or other spurious documents',
                    'description'    => 'Using fake CR, OR, plates, tags, stickers, or other spurious documents. Driver: PHP 1,000.00; Operator: PHP 2,000.00',
                    'fine_amount'    => 3000.00,
                    'points'         => 0,
                ],
            ],
            'G' => [
                [
                    'violation_name' => 'Parking within an intersection',
                    'description'    => 'Parking within an intersection',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Parking on a crosswalk (Pedestrian Lane)',
                    'description'    => 'Parking on a crosswalk or pedestrian lane',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Obstruction',
                    'description'    => 'Causing obstruction on public roads or highways',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
            ],
            'H' => [
                [
                    'violation_name' => 'Performing an illegal turn',
                    'description'    => 'Performing an illegal turn',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Driving against the flow of traffic',
                    'description'    => 'Driving against the flow of traffic',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Illegal overtaking',
                    'description'    => 'Illegal overtaking',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Refusal to render service to the public',
                    'description'    => 'Refusing to render service to the public',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Overcharging',
                    'description'    => 'Overcharging passengers or the public',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => "Operating a tricycle that's belching smoke",
                    'description'    => 'Operating a tricycle that is belching smoke',
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Evading apprehension',
                    'description'    => 'Evading apprehension by a traffic enforcer',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Allowing Passenger on Top of MV',
                    'description'    => 'Permitting passengers to ride on the roof or top of a motor vehicle',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Reckless Driving',
                    'description'    => 'Driving in a manner that endangers the safety of persons or property',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Overloading',
                    'description'    => 'Vehicle exceeding passenger/load limit',
                    'fine_amount'    => 300.00,
                    'points'         => 4,
                ],
                [
                    'violation_name' => 'Discourteous Driver/Conduct',
                    'description'    => 'Rude, disrespectful, or improper behavior towards passengers or other motorists',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
                [
                    'violation_name' => 'Other Violations',
                    'description'    => 'Any other traffic violations not specifically listed above',
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                ],
            ],
        ];
    }
}
