<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SupportContactSettingsViewTest extends CIUnitTestCase
{
    public function testSavedSettingsRenderAsReadOnlySummaryWithPreferredChannel(): void
    {
        $html = view('admin/settings/support_contact', [
            'title'     => 'Support Contact - Admin',
            'contact'   => [
                'name'             => 'Helpdesk Admin',
                'email'            => 'helpdesk@gmail.com',
                'phone'            => '+63 917 000 0000',
                'facebook'         => 'https://www.facebook.com/traffichelp',
                'messenger'        => 'https://m.me/traffichelp',
                'contactPage'      => 'https://example.com/contact',
                'preferred'        => 'facebook',
                'source'           => 'database',
                'has_saved'        => true,
                'updated_at'       => '2026-12-06 10:00:00',
                'updated_by_name'  => 'Helpdesk Admin',
                'load_error'       => '',
            ],
            'channels'  => [
                'contact_page' => 'Contact page',
                'facebook'     => 'Facebook',
                'messenger'    => 'Messenger',
                'email'        => 'Email via Gmail',
                'phone'        => 'Call or text',
            ],
            'hasSaved'  => true,
            'isEditing' => false,
            'loadError' => '',
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Support Contact', $decoded);
        $this->assertStringContainsString('Live on sign-in', $decoded);
        $this->assertStringContainsString('Public display name', $decoded);
        $this->assertStringContainsString('Helpdesk Admin', $decoded);
        $this->assertStringContainsString('helpdesk@gmail.com', $decoded);
        $this->assertStringContainsString('https://www.facebook.com/traffichelp', $decoded);
        $this->assertStringContainsString('Email via Gmail', $decoded);
        $this->assertStringContainsString('Call or text', $decoded);
        $this->assertStringContainsString('Preferred', $decoded);
        $this->assertStringContainsString('Contact admin opens Facebook directly.', $decoded);
        $this->assertStringContainsString('settings/support-contact?edit=1', $decoded);
        $this->assertStringContainsString('Edit', $decoded);
        $this->assertStringContainsString('Preview only', $decoded);
        $this->assertStringContainsString('Open Password Recovery Email', $decoded);
        $this->assertStringContainsString('Compose', $decoded);
        $this->assertStringContainsString('mail.google.com', $decoded);
        $this->assertStringContainsString('Last published', $decoded);

        // The summary is read-only by default; the form fields only appear
        // after the explicit Edit action.
        $this->assertStringNotContainsString('name="facebook_url"', $html);
        $this->assertStringNotContainsString('name="preferred_channel"', $html);
    }

    public function testSetupFormShowsFallbackValuesAndContactFields(): void
    {
        $html = view('admin/settings/support_contact', [
            'title'     => 'Support Contact - Admin',
            'contact'   => [
                'name'             => 'Fallback Admin',
                'email'            => 'fallback@gmail.com',
                'phone'            => '+63 917 111 1111',
                'facebook'         => '',
                'messenger'        => '',
                'contactPage'      => '',
                'preferred'        => '',
                'source'           => 'fallback',
                'has_saved'        => false,
                'updated_at'       => null,
                'updated_by_name'  => '',
                'load_error'       => '',
            ],
            'channels'  => [
                'contact_page' => 'Contact page',
                'facebook'     => 'Facebook',
                'messenger'    => 'Messenger',
                'email'        => 'Email via Gmail',
                'phone'        => 'Call or text',
            ],
            'hasSaved'  => false,
            'isEditing' => true,
            'loadError' => '',
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Fallback details', $decoded);
        $this->assertStringContainsString('You are setting up the shared public contact details.', $decoded);
        $this->assertStringContainsString('name="display_name"', $html);
        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringContainsString('name="phone"', $html);
        $this->assertStringContainsString('name="facebook_url"', $html);
        $this->assertStringContainsString('name="messenger_url"', $html);
        $this->assertStringContainsString('name="contact_page_url"', $html);
        $this->assertStringContainsString('name="preferred_channel"', $html);
        $this->assertStringContainsString('fallback@gmail.com', $html);
        $this->assertStringContainsString('+63 917 111 1111', $html);
        $this->assertStringContainsString('Publish changes', $html);
        $this->assertStringContainsString('scDirtyBadge', $html);
        $this->assertStringContainsString('scDuplicateSummary', $html);
        $this->assertStringContainsString('settings/support-contact', $html);
        $this->assertStringContainsString('http://', $html);
        $this->assertStringContainsString('https://', $html);
    }

    public function testDuplicateDestinationsAndFacebookShareLinksRenderHonestWarnings(): void
    {
        $html = view('admin/settings/support_contact', [
            'title'     => 'Support Contact - Admin',
            'contact'   => [
                'name'             => 'Helpdesk Admin',
                'email'            => '',
                'phone'            => '',
                'facebook'         => 'https://www.facebook.com/share/abc123',
                'messenger'        => '',
                'contactPage'      => 'https://www.facebook.com/share/abc123/',
                'preferred'        => '',
                'source'           => 'database',
                'has_saved'        => true,
                'updated_at'       => '2026-12-06 10:00:00',
                'updated_by_name'  => 'Helpdesk Admin',
                'load_error'       => '',
            ],
            'channels'  => [
                'contact_page' => 'Contact page',
                'facebook'     => 'Facebook',
                'messenger'    => 'Messenger',
                'email'        => 'Email via Gmail',
                'phone'        => 'Call or text',
            ],
            'hasSaved'  => true,
            'isEditing' => false,
            'loadError' => '',
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Contact page and Facebook point to the same destination.', $decoded);
        $this->assertStringContainsString('Same destination as Contact page.', $decoded);
        $this->assertStringContainsString('Facebook share link', $decoded);
        $this->assertStringContainsString('canonical URL', $decoded);
    }

    public function testMissingSettingsTableShowsMigrationGuidance(): void
    {
        $html = view('admin/settings/support_contact', [
            'title'     => 'Support Contact - Admin',
            'contact'   => [
                'name'        => '',
                'email'       => '',
                'phone'       => '',
                'facebook'    => '',
                'messenger'   => '',
                'contactPage' => '',
                'preferred'   => '',
                'source'      => 'fallback',
                'has_saved'   => false,
                'updated_at'  => null,
                'updated_by_name' => '',
                'load_error'  => 'The support contact settings table could not be read. Run "php spark migrate" and try again.',
            ],
            'channels'  => [
                'contact_page' => 'Contact page',
                'facebook'     => 'Facebook',
                'messenger'    => 'Messenger',
                'email'        => 'Email via Gmail',
                'phone'        => 'Call or text',
            ],
            'hasSaved'  => false,
            'isEditing' => true,
            'loadError' => 'The support contact settings table could not be read. Run "php spark migrate" and try again.',
        ]);

        $this->assertStringContainsString('The support contact settings are not available.', $html);
        $this->assertStringContainsString('php spark migrate', $html);
    }
}
