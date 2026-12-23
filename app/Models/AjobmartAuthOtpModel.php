<?php

namespace App\Models;

use CodeIgniter\Model;

class AjobmartAuthOtpModel extends Model
{
    protected $table = 'ajobmart_auth_otps';
    protected $primaryKey = 'id';
    protected $returnType = 'object';
    protected $useAutoIncrement = true;

    protected $protectFields = true;

    protected $allowedFields = [
        'identifier',
        'identifier_type',
        'otp_hash',
        'purpose',
        'expires_at',
        'verified_at',
        'attempts',
        'created_at',
    ];

    protected $useTimestamps = false;

    public function invalidatePreviousOtps(
        string $identifier,
        string $purpose
    ): bool {
        return $this->builder()
            ->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->where('verified_at', null)
            ->set('verified_at', date('Y-m-d H:i:s'))
            ->update();
    }

    public function findLatestPending(
        string $identifier,
        string $purpose
    ) {
        return $this->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->where('verified_at', null)
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function markVerified(int $id): bool
    {
        return $this->update($id, [
            'verified_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function incrementAttempts(int $id): bool
    {
        return $this->builder()
            ->where('id', $id)
            ->set('attempts', 'attempts + 1', false)
            ->update();
    }
}
