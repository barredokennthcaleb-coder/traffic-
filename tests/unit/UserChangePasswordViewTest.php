<?php

namespace Tests\Unit;

use CodeIgniter\Pager\Pager;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The admin-set password action is offered from two places: the desktop
 * three-dots menu and the mobile card. Both must carry the user id that the
 * modal turns into the POST target.
 *
 * @internal
 */
final class UserChangePasswordViewTest extends CIUnitTestCase
{
    public function testRowMenuAndMobileCardOfferChangePassword(): void
    {
        $users = [[
            'id'             => 7,
            'username'       => 'janrey',
            'email'          => 'janrey@gmail.com',
            'role'           => 'enforcer',
            'status'         => 'active',
            'age'            => 21,
            'firstname'      => 'Janrey',
            'lastname'       => 'Calamba',
            'middle_initial' => null,
            'name_suffix'    => null,
            'duty_status'    => 'Active Patrol',
        ]];

        $pager = new Pager(config('Pager'), service('renderer'));

        $html = view('admin/users/_results', [
            'users'     => $users,
            'pager'     => $pager,
            'usersPath' => '/users',
        ]);

        $this->assertStringContainsString('btn-change-password', $html);
        $this->assertStringContainsString('data-id="7"', $html);
        $this->assertStringContainsString('Change password', $html);
        $this->assertStringContainsString('>Password<', $html);
    }
}
