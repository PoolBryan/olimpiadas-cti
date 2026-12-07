<?php

namespace App\Models\Audit;

use App\Models\Security\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $table = 'audit.audit_logs';
    protected $primaryKey = 'codaudit_log';

    // Auditoría no debería eliminarse, solo consultarse
    public $timestamps = true;

    protected $fillable = [
        'coduser',
        'user_type',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'url',
        'method',
        'description',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata'   => 'array',
        'entity_id'  => 'integer',
    ];

    // ─── Relaciones ────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class, 'coduser', 'coduser');
    }

    // ─── Scopes útiles ─────────────────────────────────────────

    public function scopeForUser($query, $userId)
    {
        return $query->where('coduser', $userId);
    }

    public function scopeForEntity($query, string $entityType, $entityId = null)
    {
        $query->where('entity_type', $entityType);

        if ($entityId) {
            $query->where('entity_id', $entityId);
        }

        return $query;
    }

    public function scopeOfAction($query, string $action)
    {
        return $query->where('action', strtoupper($action));
    }

    // ─── Helpers ───────────────────────────────────────────────

    /**
     * Registra un evento de auditoría fácilmente desde cualquier parte.
     */
    public static function record(string $action, array $data = []): self
    {
        return self::create(array_merge([
            'action'     => strtoupper($action),
            'coduser'    => auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url'        => request()->fullUrl(),
            'method'     => request()->method(),
        ], $data));
    }
}
