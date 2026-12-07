<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * The shared public support-contact record.
 *
 * The table normally contains one row. The contact values are intentionally
 * separate from the users table so a single helpdesk identity can be published
 * without depending on which administrator signed in first.
 */
class SupportContactSettingModel extends Model
{
    protected $table            = 'support_contact_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'display_name',
        'email',
        'phone',
        'facebook_url',
        'messenger_url',
        'contact_page_url',
        'preferred_channel',
        'updated_by',
        'updated_by_name',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function current(): ?array
    {
        $row = $this->orderBy('id', 'ASC')->first();

        return is_array($row) ? $row : null;
    }
}
