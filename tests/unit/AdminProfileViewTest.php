<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * The admin profile page is the only place an admin can change their own
 * photo, and the upload/remove forms must always be present.
 *
 * @internal
 */
final class AdminProfileViewTest extends CIUnitTestCase
{
    public function testPhotoUploadAndRemoveFormsRenderForAnAdmin(): void
    {
        $html = view('admin/profile', [
            'title' => 'My Profile',
            'user'  => [
                'id'             => 1,
                'username'       => 'admin',
                'firstname'      => 'Maria',
                'lastname'       => 'Santos',
                'middle_initial' => null,
                'name_suffix'    => null,
                'email'          => 'admin@gmail.com',
                'role'           => 'admin',
                'status'         => 'active',
                'profile_image'  => 'admin_1_1700000000.png',
                'created_at'     => '2026-01-02 03:04:05',
            ],
        ]);

        $this->assertStringContainsString('name="profile_photo"', $html);
        $this->assertStringContainsString('action="' . base_url('profile/photo') . '"', $html);
        $this->assertStringContainsString('action="' . base_url('profile/photo/remove') . '"', $html);
        $this->assertStringContainsString('Maria Santos', $html);
    }
}
