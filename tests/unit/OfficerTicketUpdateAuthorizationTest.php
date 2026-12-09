<?php

use App\Controllers\Officer\OfficerController;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Guards the ownership rule on the shared citation update: an enforcer may
 * only edit tickets they issued, while an administrator may correct any
 * pending ticket from the admin dossier.
 *
 * @internal
 */
final class OfficerTicketUpdateAuthorizationTest extends CIUnitTestCase
{
    /**
     * @param array<string, mixed> $violation
     */
    private function controllerFor(array $violation): OfficerController
    {
        $controller = new OfficerController();
        $controller->initController(service('request'), service('response'), service('logger'));

        $record = new class ($violation) {
            /** @param array<string, mixed> $violation */
            public function __construct(private array $violation)
            {
            }

            /** @return array<string, mixed>|null */
            public function find($id)
            {
                return $this->violation;
            }
        };

        $this->setPrivateProperty($controller, 'violationRecord', $record);

        return $controller;
    }

    public function testEnforcerCannotEditAnotherOfficersTicket(): void
    {
        session()->set(['role' => 'enforcer', 'id' => 7]);

        $response = $this->controllerFor([
            'id'         => 501,
            'officer_id' => 9,
            'status'     => 'Pending',
        ])->update(501);

        $this->assertSame(base_url('officer/violations'), $response->getHeaderLine('Location'));
        $this->assertSame('Violation record not found.', session()->getFlashdata('error'));
    }

    public function testAdminPassesTheOwnershipCheck(): void
    {
        session()->set(['role' => 'admin', 'id' => 3]);

        // Reaching the validation message proves the admin got past the
        // ownership gate; the fake record has no posted violation types.
        $response = $this->controllerFor([
            'id'         => 501,
            'officer_id' => 9,
            'status'     => 'Pending',
        ])->update(501);

        $this->assertNotSame(base_url('officer/violations'), $response->getHeaderLine('Location'));
        $this->assertSame('Please select at least one violation type.', session()->getFlashdata('error'));
    }
}
