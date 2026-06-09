<?php

namespace App\Modules\Environment\Models;

use App\Models\User;
use App\Filament\Resources\EnvironmentalFindings\EnvironmentalFindingResource;
use App\Shared\Application\WorkflowNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class EnvironmentalFinding extends Model
{
    protected $fillable = [
        'front_id',
        'finding_type',
        'severity',
        'status',
        'permit_reference',
        'observed_on',
        'description',
        'corrective_action',
        'evidence_notes',
        'closed_at',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'observed_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $finding): void {
            if ($finding->status === 'closed' && blank($finding->closed_at)) {
                $finding->closed_at = now();
            }

            if ($finding->status !== 'closed') {
                $finding->closed_at = null;
            }
        });

        static::created(function (self $finding): void {
            if ($finding->severity !== 'critical' || ! in_array($finding->status, ['open', 'in_progress'], true)) {
                return;
            }

            app(WorkflowNotifier::class)->notifyUsersWithPermissions(
                permissionNames: ['environment.findings.view', 'reporting.compliance.view'],
                title: __('panel.notifications.templates.critical_finding_title', ['type' => $finding->finding_type]),
                body: __('panel.notifications.templates.critical_finding_body', ['front' => $finding->front_id ?? __('panel.common.na')]),
                domain: 'compliance',
                severity: 'danger',
                actionUrl: EnvironmentalFindingResource::getUrl('edit', ['record' => $finding]),
            );
        });
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function closeFinding(): void
    {
        if (blank($this->evidence_notes) || blank($this->corrective_action)) {
            throw ValidationException::withMessages([
                'evidence_notes' => __('panel.resources.environment.validation.evidence_required_close'),
                'corrective_action' => __('panel.resources.environment.validation.corrective_action_required_close'),
            ]);
        }

        $this->fill([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $this->save();
    }

    public function reopen(): void
    {
        $this->fill([
            'status' => 'in_progress',
            'closed_at' => null,
        ]);

        $this->save();
    }
}
