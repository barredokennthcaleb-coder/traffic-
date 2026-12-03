<?php

use App\Libraries\GoogleAccountAuthorizer;
use App\Libraries\GoogleAuthRejected;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * The authorization half of Google Sign-In: a verified Google email may only
 * sign in when it matches an existing, active users row from User Management.
 * These tests use the in-memory SQLite test connection and never touch the
 * application database.
 *
 * @internal
 */
final class GoogleAccountAuthorizerTest extends CIUnitTestCase
{
    private UserModel $users;

    protected function setUp(): void
    {
        parent::setUp();

        $db    = Database::connect('tests');
        $table = $db->prefixTable('users');

        $db->query('DROP TABLE IF EXISTS ' . $table);
        $db->query(
            'CREATE TABLE ' . $table . ' (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL,
                email TEXT NOT NULL,
                password TEXT NOT NULL,
                firstname TEXT NULL,
                middle_initial TEXT NULL,
                lastname TEXT NULL,
                profile_image TEXT NULL,
                license_number TEXT NULL,
                role TEXT NOT NULL,
                status TEXT NOT NULL,
                duty_status TEXT NULL,
                break_started_at TEXT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL
            )'
        );

        $this->users = new UserModel();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable('users'));

        parent::tearDown();
    }

    public function testGoogleLoginSignsInTheAccountWithTheMatchingEmail(): void
    {
        $user = $this->createUser();

        $row = $this->authorize($this->claims());

        $this->assertSame((int) $user['id'], (int) $row['id']);
        $this->assertSame('driver', $row['role']);
        $this->assertSame('active', $row['status']);
    }

    public function testEveryGoogleLoginMatchesTheCurrentUserManagementEmail(): void
    {
        $this->createUser();

        $first  = $this->authorize($this->claims(['sub' => 'google-sub-1']));
        $second = $this->authorize($this->claims(['sub' => 'google-sub-2']));

        $this->assertSame((int) $first['id'], (int) $second['id']);
    }

    public function testUnknownGoogleEmailIsRejected(): void
    {
        $this->createUser();

        $event = $this->rejectionEvent(fn () => $this->authorize($this->claims([
            'sub'   => 'google-sub-2',
            'email' => 'maria@gmail.com',
        ])));

        $this->assertSame('GOOGLE_LOGIN_REJECTED_UNKNOWN_USER', $event);
    }

    public function testDisabledAccountIsRejected(): void
    {
        $this->createUser(['status' => 'suspended']);

        $event = $this->rejectionEvent(fn () => $this->authorize($this->claims()));

        $this->assertSame('GOOGLE_LOGIN_REJECTED_DISABLED_ACCOUNT', $event);
    }

    public function testInactiveAccountIsRejected(): void
    {
        $this->createUser(['status' => 'inactive']);

        $event = $this->rejectionEvent(fn () => $this->authorize($this->claims()));

        $this->assertSame('GOOGLE_LOGIN_REJECTED_DISABLED_ACCOUNT', $event);
    }

    public function testUnverifiedEmailIsRejected(): void
    {
        $this->createUser();

        $event = $this->rejectionEvent(fn () => $this->authorize($this->claims([
            'email_verified' => false,
        ])));

        $this->assertSame('GOOGLE_LOGIN_FAILED', $event);
    }

    public function testAmbiguousGmailAliasesAreRejectedRatherThanGuessed(): void
    {
        $this->createUser(['username' => 'juan1', 'email' => 'juandelacruz@gmail.com']);
        $this->createUser(['username' => 'juan2', 'email' => 'juan.delacruz@gmail.com']);

        $event = $this->rejectionEvent(fn () => $this->authorize($this->claims([
            'sub'   => 'google-sub-3',
            'email' => 'juan.delacruz+tag@gmail.com',
        ])));

        $this->assertSame('GOOGLE_LOGIN_REJECTED_UNKNOWN_USER', $event);
    }

    public function testGooglemailAliasMatchesTheStoredGmailAddress(): void
    {
        $user = $this->createUser();

        $row = $this->authorize($this->claims([
            'sub'   => 'google-sub-5',
            'email' => 'juan@googlemail.com',
        ]));

        $this->assertSame((int) $user['id'], (int) $row['id']);
    }

    public function testNonGmailAccountCannotUseGoogleSignIn(): void
    {
        $this->createUser(['email' => 'juan@yahoo.com']);

        $event = $this->rejectionEvent(fn () => $this->authorize($this->claims([
            'sub'   => 'google-sub-6',
            'email' => 'juan@yahoo.com',
        ])));

        $this->assertSame('GOOGLE_LOGIN_REJECTED_UNKNOWN_USER', $event);
    }

    private function createUser(array $overrides = []): array
    {
        $data = array_merge([
            'username' => 'juan',
            'email'    => 'juan@gmail.com',
            'password' => 'secret123',
            'role'     => 'driver',
            'status'   => 'active',
        ], $overrides);

        $id = $this->users->insert($data);
        $this->assertNotFalse($id);

        $user = $this->users->find($id);
        $this->assertIsArray($user);

        return $user;
    }

    private function claims(array $overrides = []): array
    {
        return array_merge([
            'sub'            => 'google-sub-1',
            'email'          => 'juan@gmail.com',
            'email_verified' => true,
        ], $overrides);
    }

    private function authorize(array $claims): array
    {
        return (new GoogleAccountAuthorizer($this->users))->authorize($claims);
    }

    private function rejectionEvent(callable $callback): string
    {
        try {
            $callback();
        } catch (GoogleAuthRejected $e) {
            return $e->event;
        }

        $this->fail('Expected the Google identity to be rejected.');
    }
}
