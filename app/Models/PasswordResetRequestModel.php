<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * One row per password-reset request.
 *
 * The request is the authorization record: a code may only be issued after an
 * administrator has verified the requester and approved it. See
 * App\Libraries\RecoveryCodeService for the workflow and state changes.
 */
class PasswordResetRequestModel extends Model
{
    protected $table            = 'password_reset_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'email',
        'source',
        'status',
        'active_key',
        'requested_at',
        'expires_at',
        'verified_by',
        'verified_at',
        'approved_at',
        'completed_at',
        'code_expires_at',
        'code_sent_at',
        'delivery_status',
        'requested_ip',
        'user_agent',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
