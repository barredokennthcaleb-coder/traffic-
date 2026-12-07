<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\SupportContactService;
use App\Models\SupportContactSettingModel;
use Throwable;

/**
 * Administrator-managed public support-contact details.
 *
 * The page is deliberately reached only from Settings in the sidebar. It
 * publishes normal public links and phone/email details; it never stores API
 * keys, passwords, or other integration secrets.
 */
class SupportContactController extends BaseController
{
    public function index()
    {
        $service  = new SupportContactService();
        $hasSaved = $service->hasSavedSettings();

        return view('admin/settings/support_contact', [
            'title'      => 'Support Contact - Admin',
            'contact'    => $service->settingsForDisplay(),
            'channels'   => SupportContactService::CHANNELS,
            'hasSaved'   => $hasSaved,
            'isEditing'  => ! $hasSaved || (string) $this->request->getGet('edit') === '1',
            'loadError'  => $service->loadError(),
        ]);
    }

    public function save()
    {
        $input = [
            'display_name'     => trim((string) $this->request->getPost('display_name')),
            'email'            => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'            => trim((string) $this->request->getPost('phone')),
            'facebook_url'     => trim((string) $this->request->getPost('facebook_url')),
            'messenger_url'    => trim((string) $this->request->getPost('messenger_url')),
            'contact_page_url' => trim((string) $this->request->getPost('contact_page_url')),
            'preferred_channel' => trim((string) $this->request->getPost('preferred_channel')),
        ];

        $rules = [
            'display_name' => [
                'label' => 'Display name',
                'rules' => 'permit_empty|max_length[120]',
            ],
            'email' => [
                'label' => 'Email address',
                'rules' => 'permit_empty|valid_email|max_length[191]',
            ],
            'phone' => [
                'label' => 'Phone number',
                'rules' => 'permit_empty|max_length[40]',
            ],
            'contact_page_url' => [
                'label' => 'Contact page URL',
                'rules' => 'permit_empty|max_length[500]',
            ],
            'facebook_url' => [
                'label' => 'Facebook URL',
                'rules' => 'permit_empty|max_length[500]',
            ],
            'messenger_url' => [
                'label' => 'Messenger URL',
                'rules' => 'permit_empty|max_length[500]',
            ],
            'preferred_channel' => [
                'label' => 'Preferred channel',
                'rules' => 'permit_empty|max_length[30]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(base_url('settings/support-contact?edit=1'))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $errors = [];

        foreach ([
            'contact_page_url' => 'Contact page',
            'facebook_url'     => 'Facebook',
            'messenger_url'    => 'Messenger',
        ] as $field => $label) {
            if ($input[$field] !== '' && ! SupportContactService::isHttpUrl($input[$field])) {
                $errors[$field] = $label . ' must be a full link beginning with http:// or https://.';
            }
        }

        if ($input['phone'] !== '' && (
            preg_match('/^[0-9+().\-\s]+$/', $input['phone']) !== 1
            || preg_match('/\d/', $input['phone']) !== 1
        )) {
            $errors['phone'] = 'Use a phone number containing digits and only the usual +, -, ( ), or space characters.';
        }

        $preferred = $input['preferred_channel'];

        if ($preferred !== '' && ! array_key_exists($preferred, SupportContactService::CHANNELS)) {
            $errors['preferred_channel'] = 'Choose a valid preferred contact channel.';
        }

        $channelValues = [
            'contact_page' => $input['contact_page_url'],
            'facebook'     => $input['facebook_url'],
            'messenger'    => $input['messenger_url'],
            'email'        => $input['email'],
            'phone'        => $input['phone'],
        ];

        if ($preferred !== '' && ($channelValues[$preferred] ?? '') === '') {
            $preferredLabel = SupportContactService::CHANNELS[$preferred] ?? 'selected channel';
            $errors['preferred_channel'] = 'Add a value for the preferred channel (' . $preferredLabel . ') before selecting it.';
        }

        if (count(array_filter($channelValues, static fn (string $value): bool => $value !== '')) === 0) {
            $errors['channels'] = 'Add at least one contact method so the public Contact admin link has a destination.';
        }

        if ($errors !== []) {
            return redirect()->to(base_url('settings/support-contact?edit=1'))
                ->withInput()
                ->with('errors', $errors);
        }

        $data = [
            'display_name'     => $input['display_name'] !== '' ? $input['display_name'] : null,
            'email'            => $input['email'] !== '' ? $input['email'] : null,
            'phone'            => $input['phone'] !== '' ? $input['phone'] : null,
            'facebook_url'     => $input['facebook_url'] !== '' ? $input['facebook_url'] : null,
            'messenger_url'    => $input['messenger_url'] !== '' ? $input['messenger_url'] : null,
            'contact_page_url' => $input['contact_page_url'] !== '' ? $input['contact_page_url'] : null,
            'preferred_channel' => $preferred !== '' ? $preferred : null,
            'updated_by'       => (int) (session()->get('id') ?? 0) ?: null,
            'updated_by_name'  => $this->adminName(),
        ];

        try {
            $model    = new SupportContactSettingModel();
            $existing = $model->current();

            if ($existing !== null) {
                $model->update((int) $existing['id'], $data);
            } else {
                $model->insert($data);
            }
        } catch (Throwable $e) {
            log_message('error', 'Support contact settings could not be saved: {class}', [
                'class'   => $e::class,
                'message' => $e->getMessage(),
            ]);

            return redirect()->to(base_url('settings/support-contact?edit=1'))
                ->withInput()
                ->with('error', 'The support contact settings could not be saved. Run "php spark migrate" and try again.');
        }

        log_message('info', 'Support contact settings updated by administrator {id}.', [
            'id' => (int) (session()->get('id') ?? 0),
        ]);

        return redirect()->to(base_url('settings/support-contact'))
            ->with('success', 'Support contact details saved. The sign-in and recovery pages now use these settings.');
    }

    public function reset()
    {
        $result = (new SupportContactService())->reset();

        if ($result['ok']) {
            log_message('info', 'Support contact settings reset by administrator {id}.', [
                'id' => (int) (session()->get('id') ?? 0),
            ]);
        }

        return redirect()->to(base_url('settings/support-contact'))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private function adminName(): string
    {
        $name = trim((string) (session()->get('full_name') ?? ''));

        if ($name === '') {
            $name = trim((string) (session()->get('username') ?? ''));
        }

        return $name !== '' ? $name : 'Administrator';
    }
}
