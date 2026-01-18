<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'user_id',
        'subject_type',
        'subject_id',
        'action',
        'properties',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ActivityLog $log) {
            $log->created_at = $log->created_at ?? now();
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function log(
        Model $subject,
        string $action,
        ?array $properties = null,
        ?int $userId = null
    ): static {
        $organizationId = static::resolveOrganizationId($subject);

        return static::create([
            'organization_id' => $organizationId,
            'user_id' => $userId ?? auth()->id(),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'action' => $action,
            'properties' => $properties,
        ]);
    }

    protected static function resolveOrganizationId(Model $subject): ?int
    {
        // Direct organization_id property
        if (isset($subject->organization_id)) {
            return $subject->organization_id;
        }

        // If it's an Organization itself
        if ($subject instanceof Organization) {
            return $subject->id;
        }

        // For Payment, get from invoice
        if ($subject instanceof Payment && $subject->invoice) {
            return $subject->invoice->organization_id;
        }

        return null;
    }

    public function getDescriptionAttribute(): string
    {
        $userName = $this->user?->name ?? 'System';
        $subjectType = class_basename($this->subject_type);
        $subjectName = $this->getSubjectName();

        return match ($this->action) {
            'created' => "{$userName} created {$subjectType}" . ($subjectName ? " \"{$subjectName}\"" : ''),
            'updated' => "{$userName} updated {$subjectType}" . ($subjectName ? " \"{$subjectName}\"" : ''),
            'deleted' => "{$userName} deleted {$subjectType}" . ($subjectName ? " \"{$subjectName}\"" : ''),
            'restored' => "{$userName} restored {$subjectType}" . ($subjectName ? " \"{$subjectName}\"" : ''),
            'sent' => "{$userName} sent invoice" . ($subjectName ? " {$subjectName}" : ''),
            'paid' => "Invoice" . ($subjectName ? " {$subjectName}" : '') . " was marked as paid",
            'viewed' => "Invoice" . ($subjectName ? " {$subjectName}" : '') . " was viewed by client",
            'marked_overdue' => "Invoice" . ($subjectName ? " {$subjectName}" : '') . " was marked as overdue",
            'cancelled' => "{$userName} cancelled invoice" . ($subjectName ? " {$subjectName}" : ''),
            default => "{$userName} performed {$this->action} on {$subjectType}",
        };
    }

    protected function getSubjectName(): ?string
    {
        $props = $this->properties ?? [];

        return $props['name']
            ?? $props['invoice_number']
            ?? null;
    }

    public function getIconAttribute(): string
    {
        return match ($this->action) {
            'created' => 'plus-circle',
            'updated' => 'pencil',
            'deleted' => 'trash',
            'restored' => 'arrow-path',
            'sent' => 'paper-airplane',
            'paid' => 'currency-dollar',
            'viewed' => 'eye',
            'marked_overdue' => 'exclamation-circle',
            'cancelled' => 'x-circle',
            default => 'information-circle',
        };
    }

    public function getColorAttribute(): string
    {
        return match ($this->action) {
            'created' => 'green',
            'updated' => 'blue',
            'deleted' => 'red',
            'restored' => 'purple',
            'sent' => 'indigo',
            'paid' => 'green',
            'viewed' => 'gray',
            'marked_overdue' => 'yellow',
            'cancelled' => 'red',
            default => 'gray',
        };
    }
}
