<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * The account e-signature is registered once and reused by the report
 * sign-off. These checks keep the data-URL guard and the shared views honest.
 *
 * @internal
 */
final class UserSignatureTest extends CIUnitTestCase
{
    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public function testOnlyImageDataUrlsAreAccepted(): void
    {
        $this->assertTrue(app_is_signature_data_url(self::SIGNATURE));
        $this->assertFalse(app_is_signature_data_url(''));
        $this->assertFalse(app_is_signature_data_url('javascript:alert(1)'));
        $this->assertFalse(app_is_signature_data_url('data:text/html;base64,PHNjcmlwdD4='));
        $this->assertFalse(app_is_signature_data_url('data:image/png;base64,' . str_repeat('A', 5000000)));
    }

    public function testNoAccountSignatureOutsideASession(): void
    {
        $this->assertSame('', app_user_signature());
    }

    public function testReportSignoffUsesTheRegisteredSignatureByDefault(): void
    {
        $html = view('admin/reports/_esignature');

        $this->assertStringContainsString('registeredSignature', $html);
        $this->assertStringContainsString("applySignatureToRole('prepared', registeredSignature, false)", $html);
        $this->assertStringContainsString("applySignatureToRole('approved', registeredSignature, false)", $html);
    }

    public function testAdminAccountEditCanApplyAndRemoveTheSignature(): void
    {
        $html = view('admin/users/edit', [
            'title' => 'Edit User',
            'user'  => $this->adminEditUser(['signature_image' => self::SIGNATURE]),
        ]);

        $this->assertStringContainsString('4. E-Signature', $html);
        $this->assertStringContainsString('userSignatureModal', $html);
        $this->assertStringContainsString('userSignatureInput', $html);
        $this->assertStringContainsString('remove_signature', $html);
        $this->assertStringContainsString(self::SIGNATURE, $html);
        $this->assertStringContainsString('Change E-Signature', $html);
    }

    public function testAdminAccountEditStartsEmptyWithoutASignature(): void
    {
        $html = view('admin/users/edit', [
            'title' => 'Edit User',
            'user'  => $this->adminEditUser(['signature_image' => null]),
        ]);

        $this->assertStringContainsString('Apply E-Signature', $html);
        $this->assertStringContainsString('No e-signature registered yet.', $html);
    }

    public function testNewUserModalCanRegisterASignature(): void
    {
        $view       = (string) file_get_contents(APPPATH . 'Views/admin/users/index.php');
        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/UserController.php');

        $this->assertStringContainsString('name="signature_image"', $view);
        $this->assertStringContainsString('addUserSignatureModal', $view);
        $this->assertStringContainsString('app_is_signature_data_url($signature)', $controller);
        $this->assertStringContainsString("'signature_image'      => \$signature !== '' ? \$signature : null", $controller);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function adminEditUser(array $overrides = []): array
    {
        return array_merge([
            'id'               => 3,
            'username'         => 'officer3',
            'firstname'        => 'Juan',
            'lastname'         => 'Dela Cruz',
            'middle_initial'   => '',
            'name_suffix'      => '',
            'email'            => 'juan@gmail.com',
            'role'             => 'enforcer',
            'status'           => 'active',
            'age'              => 30,
            'birthdate'        => '1996-01-01',
            'address'          => 'Cebu City',
            'contact_number'   => '',
            'license_number'   => '',
            'assigned_station' => '',
            'assigned_area'    => '',
            'profile_image'    => null,
            'signature_image'  => null,
        ], $overrides);
    }
}
