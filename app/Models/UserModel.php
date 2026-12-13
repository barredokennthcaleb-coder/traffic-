<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['username', 'firstname', 'lastname', 'middle_initial', 'name_suffix', 'age', 'birthdate', 'address', 'contact_number', 'license_number', 'assigned_station', 'assigned_area', 'duty_status', 'break_started_at', 'profile_image', 'email', 'password', 'backup_password_hash', 'backup_password_set_at', 'role', 'status', 'auth_version', 'recovery_code_hash', 'recovery_code_set_at', 'recovery_code_expires_at', 'signature_image'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules      = [
        'id'       => 'permit_empty',
        'username' => 'required|alpha_numeric_space|min_length[3]|is_unique[users.username,id,{id}]',
        'firstname'=> 'permit_empty|min_length[2]|max_length[100]',
        'lastname' => 'permit_empty|min_length[2]|max_length[100]',
        'middle_initial' => 'permit_empty|max_length[10]',
        'name_suffix' => 'permit_empty|max_length[20]',
        'age'      => 'permit_empty|integer|greater_than_equal_to[1]|less_than_equal_to[120]',
        'birthdate'=> 'permit_empty|valid_date',
        'address'  => 'permit_empty|max_length[255]',
        'contact_number' => 'permit_empty|max_length[20]',
        'profile_image' => 'permit_empty|max_length[255]',
        'email'    => 'required|valid_email|is_unique[users.email,id,{id}]',
        // Dev convenience: allow short default passwords (e.g. 00000). Increase for production.
        'password' => 'permit_empty|min_length[5]',
        'role'     => 'required|in_list[admin,driver,enforcer]',
        'status'   => 'permit_empty|in_list[active,inactive,suspended]',
    ];
    
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['hashPassword'];
    protected $beforeUpdate   = ['hashPassword'];

    protected function hashPassword(array $data)
    {
        if (!isset($data['data']['password'])) {
            return $data;
        }

        $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);

        return $data;
    }
}
