<?php

namespace App\Models;

use Database\Factories\SshHostTrustFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id', 'remote_host', 'remote_port', 'detected_key_type', 'detected_fingerprint',
    'last_context', 'last_seen_at', 'detected_key_ref',
])]
class SshHostTrust extends Model
{
    /** @use HasFactory<SshHostTrustFactory> */
    use HasFactory;
    
    protected $table = 'fg_ssh_host_trusts';

    protected $attributes = ['status' => 'pending'];

    protected static function booted(): void
    {
        static::saving(function (self $trust): void {
            if ($trust->exists && $trust->isDirty(['project_id', 'remote_host', 'remote_port'])) {
                throw new DomainException('Record a new SSH trust entry when the project or endpoint changes.');
            }

            if ($trust->exists && $trust->status === 'rejected' && $trust->isDirty(['detected_key_type', 'detected_fingerprint'])) {
                $trust->status = 'pending';
                $trust->rejected_at = null;
            }

            if ($trust->exists && $trust->isDirty(['detected_key_type', 'detected_fingerprint'])
                && $trust->status === 'approved'
                && ($trust->approved_key_type !== $trust->detected_key_type
                    || $trust->approved_fingerprint !== $trust->detected_fingerprint)) {
                $trust->previous_fingerprint = $trust->approved_fingerprint;
                $trust->status = 'pending';
            }
        });
    }
    
    protected function casts(): array {
        return [
            'project_id'=> 'integer',
            'remote_host'=> 'string',
            'remote_port'=> 'integer',
            'approved_key_type'=> 'string',
            'approved_fingerprint'=> 'string',
            'detected_key_type'=> 'string',
            'detected_fingerprint'=> 'string',
            'previous_fingerprint'=> 'string',
            'status'=> 'string',
            'last_context'=> 'string',
            'last_seen_at'=> 'datetime',
            'approved_at'=> 'datetime',
            'rejected_at'=> 'datetime',
            'approved_key_ref'=> 'integer',
            'detected_key_ref'=> 'integer',
            'approved_by'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime'
        ];
    }
    
    public function approvedKeyReference(): BelongsTo {
        return $this->belongsTo(SecretReference::class, 'approved_key_ref');
    }
    
    public function detectedKeyReference(): BelongsTo {
        return $this->belongsTo(SecretReference::class, 'detected_key_ref');
    }
    
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function trustsFingerprint(string $fingerprint): bool
    {
        return $this->status === 'approved'
            && $this->approved_at !== null
            && $this->approved_fingerprint !== null
            && $this->detected_fingerprint !== null
            && $this->approved_key_type === $this->detected_key_type
            && hash_equals($this->approved_fingerprint, $this->detected_fingerprint)
            && hash_equals($this->approved_fingerprint, $fingerprint);
    }

    public function approveDetectedFingerprint(User $approver, string $keyType, string $fingerprint): void
    {
        $this->getConnection()->transaction(function () use ($approver, $keyType, $fingerprint): void {
            $trust = $this->lockPendingDetection($keyType, $fingerprint);

            $trust->forceFill([
                'status' => 'approved',
                'approved_key_type' => $keyType,
                'approved_fingerprint' => $fingerprint,
                'approved_key_ref' => $trust->detected_key_ref,
                'approved_by' => $approver->getKey(),
                'approved_at' => now(),
                'rejected_at' => null,
            ])->save();
        });

        $this->refresh();
    }

    public function rejectDetectedFingerprint(string $keyType, string $fingerprint): void
    {
        $this->getConnection()->transaction(function () use ($keyType, $fingerprint): void {
            $trust = $this->lockPendingDetection($keyType, $fingerprint);
            $trust->forceFill(['status' => 'rejected', 'rejected_at' => now()])->save();
        });

        $this->refresh();
    }

    private function lockPendingDetection(string $keyType, string $fingerprint): self
    {
        $trust = $this->newModelQuery()->lockForUpdate()->findOrFail($this->getKey());
        if ($trust->status !== 'pending' || $trust->detected_key_type !== $keyType
            || $trust->detected_fingerprint === null || !hash_equals($trust->detected_fingerprint, $fingerprint)) {
            throw new DomainException('The SSH detection changed or is no longer pending.');
        }

        return $trust;
    }

    public function approver(): BelongsTo {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
