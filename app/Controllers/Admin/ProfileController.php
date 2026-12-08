<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;

/**
 * The signed-in admin's own profile. Its only editable field is the photo,
 * which is why it is a separate, deliberately small screen rather than part
 * of User Management.
 */
class ProfileController extends BaseController
{
    private const UPLOAD_DIR = 'uploads/profile/';

    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $user = $this->userModel->find((int) session()->get('id'));

        if (! $user) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Admin profile not found.');
        }

        return view('admin/profile', [
            'title' => 'My Profile',
            'user'  => $user,
        ]);
    }

    public function updatePhoto()
    {
        $userId = (int) session()->get('id');
        $user   = $this->userModel->find($userId);

        if (! $user) {
            return redirect()->to(base_url('profile'))->with('error', 'Admin profile not found.');
        }

        if (! $this->validate([
            'profile_photo' => 'uploaded[profile_photo]|is_image[profile_photo]|mime_in[profile_photo,image/jpg,image/jpeg,image/png,image/webp]|max_size[profile_photo,10240]',
        ])) {
            $errors = $this->validator->getErrors();

            return redirect()->to(base_url('profile'))
                ->with('error', $errors['profile_photo'] ?? 'Invalid image upload. Please choose a valid JPG, PNG, or WEBP under 10MB.');
        }

        $file = $this->request->getFile('profile_photo');
        if (! $file || ! $file->isValid()) {
            return redirect()->to(base_url('profile'))->with('error', 'Failed to upload profile photo.');
        }

        $uploadPath = FCPATH . self::UPLOAD_DIR;
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            return redirect()->to(base_url('profile'))->with('error', 'Cannot create upload directory.');
        }

        // Only ever write whitelisted extensions, even though the image was
        // already validated above.
        $extension = strtolower($file->getExtension() ?: 'jpg');
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = 'jpg';
        }

        $newName = 'admin_' . $userId . '_' . time() . '.' . $extension;

        if (! $file->move($uploadPath, $newName, true)) {
            return redirect()->to(base_url('profile'))->with('error', 'Unable to save uploaded photo.');
        }

        $oldImage = trim((string) ($user['profile_image'] ?? ''));

        if (! $this->userModel->update($userId, ['profile_image' => $newName])) {
            if (is_file($uploadPath . $newName)) {
                @unlink($uploadPath . $newName);
            }

            return redirect()->to(base_url('profile'))->with('error', 'Failed to save the profile photo.');
        }

        // Remove the old file only after the new name is safely in the
        // database; a failed save must never cost the admin their photo.
        if ($oldImage !== '' && is_file($uploadPath . $oldImage)) {
            @unlink($uploadPath . $oldImage);
        }

        session()->set('profile_image', $newName);

        return redirect()->to(base_url('profile'))->with('success', 'Profile photo updated successfully.');
    }

    public function removePhoto()
    {
        $userId = (int) session()->get('id');
        $user   = $this->userModel->find($userId);

        if (! $user) {
            return redirect()->to(base_url('profile'))->with('error', 'Admin profile not found.');
        }

        if (! $this->userModel->update($userId, ['profile_image' => null])) {
            return redirect()->to(base_url('profile'))->with('error', 'Failed to remove the profile photo.');
        }

        // Remove the file only after the database no longer points at it.
        $oldImage = trim((string) ($user['profile_image'] ?? ''));
        if ($oldImage !== '' && is_file(FCPATH . self::UPLOAD_DIR . $oldImage)) {
            @unlink(FCPATH . self::UPLOAD_DIR . $oldImage);
        }

        session()->remove('profile_image');

        return redirect()->to(base_url('profile'))->with('success', 'Profile photo removed.');
    }
}
