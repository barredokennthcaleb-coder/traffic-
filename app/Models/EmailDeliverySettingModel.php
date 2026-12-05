<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * The system's saved outbound-email sender.
 *
 * There is normally one row. The SMTP password is stored as ciphertext by
 * App\Libraries\EmailDeliveryService; this model never decrypts or returns it
 * to a view.
 */
class EmailDeliverySettingModel extends Model
{
    protected $table            = 'email_delivery_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'provider',
        'from_email',
        'from_name',
        'smtp_host',
        'smtp_port',
        'smtp_crypto',
        'smtp_user',
        'smtp_pass_encrypted',
        'last_tested_at',
        'last_test_ok',
        'last_test_error',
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
