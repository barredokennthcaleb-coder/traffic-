<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\EmailDeliveryService;
use Config\Services;

/**
 * Admin-only sender configuration for password recovery email.
 *
 * The page accepts a dedicated Gmail address and its 16-character App
 * Password. The password is encrypted before it is stored and is never
 * rendered back to the browser. Test messages are restricted to the signed-in
 * administrator; the page never accepts an arbitrary test recipient.
 */
class EmailDeliveryController extends BaseController
{
    public function index()
    {
        $service = new EmailDeliveryService();

        return view('admin/email_delivery/index', [
            'title'              => 'Password Recovery Email - Admin',
            'status'             => $service->status(),
            'settings'           => $service->settingsForDisplay(),
            'old'                => session()->getFlashdata('email_delivery_old') ?: [],
            'testResult'         => session()->getFlashdata('email_test_result'),
            'suggestedTestEmail' => $this->adminEmail(),
        ]);
    }

    public function save()
    {
        $service = new EmailDeliveryService();

        $input = [
            'from_email'  => (string) $this->request->getPost('from_email'),
            'from_name'   => (string) $this->request->getPost('from_name'),
            'smtp_host'   => (string) $this->request->getPost('smtp_host'),
            'smtp_port'   => (string) $this->request->getPost('smtp_port'),
            'smtp_crypto' => (string) $this->request->getPost('smtp_crypto'),
            'smtp_user'   => (string) $this->request->getPost('smtp_user'),
            'smtp_pass'   => (string) $this->request->getPost('smtp_pass'),
        ];

        $result = $service->save($input);

        if (! $result['ok']) {
            // Keep the non-secret fields so the administrator does not have to
            // retype them. The App Password is deliberately not flashed.
            $old = $input;
            unset($old['smtp_pass']);

            session()->setFlashdata('email_delivery_old', $old);

            return redirect()->to(base_url('email-delivery'))->with('error', $result['message']);
        }

        if ((string) $this->request->getPost('send_test') === '1') {
            // Keep test delivery on the signed-in administrator. If that
            // address is unavailable, the service falls back to the sender.
            $test = $service->test($this->adminEmail());

            session()->setFlashdata('email_test_result', $test);

            if (! $test['ok']) {
                return redirect()->to(base_url('email-delivery'))
                    ->with('error', 'Sender saved, but the test email failed. ' . $test['message']);
            }
        }

        return redirect()->to(base_url('email-delivery'))->with('success', $result['message']);
    }

    public function test()
    {
        $adminId = (int) (session()->get('id') ?? 0);

        $throttler = Services::throttler();
        $throttleKey = 'email-delivery-test-' . $adminId;

        if (! $throttler->check($throttleKey, 3, MINUTE * 5)) {
            $message = 'Too many test emails. Please wait a few minutes before trying again.';

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(429)->setJSON([
                    'ok'      => false,
                    'message' => $message,
                    'detail'  => '',
                ]);
            }

            return redirect()->to(base_url('email-delivery'))->with('error', $message);
        }

        $service = new EmailDeliveryService();
        // The endpoint deliberately ignores any posted recipient. An
        // administrator can only test to their own account address (or the
        // saved sender when the account has no email).
        $result  = $service->test($this->adminEmail());

        if ($this->request->isAJAX()) {
            return $this->response
                ->setStatusCode($result['ok'] ? 200 : 422)
                ->setJSON([
                    'ok'      => (bool) $result['ok'],
                    'message' => (string) $result['message'],
                    'detail'  => (string) ($result['detail'] ?? ''),
                ]);
        }

        session()->setFlashdata('email_test_result', $result);

        return redirect()->to(base_url('email-delivery'))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function clear()
    {
        $result = (new EmailDeliveryService())->clear();

        return redirect()->to(base_url('email-delivery'))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private function adminEmail(): string
    {
        $email = strtolower(trim((string) (session()->get('email') ?? '')));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }
}
