<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Models\WorkflowNotification;
use App\Notifications\WorkflowEmailNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class PayrollAcknowledgement extends Model
{
    protected $fillable = [
        'payroll_run_line_id',
        'status',
        'delivery_channel',
        'delivery_target',
        'signature_token',
        'delivered_at',
        'signed_at',
        'last_reminded_at',
        'reminder_count',
        'signed_ip',
        'signed_user_agent',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
            'signed_at' => 'datetime',
            'last_reminded_at' => 'datetime',
            'reminder_count' => 'integer',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(PayrollRunLine::class, 'payroll_run_line_id');
    }

    public function sign(?string $ip = null, ?string $userAgent = null): void
    {
        $this->fill([
            'status' => 'signed',
            'signed_at' => now(),
            'signed_ip' => $ip,
            'signed_user_agent' => $userAgent,
        ])->save();
    }

    public function publicUrl(): string
    {
        return URL::route('payroll.acknowledgements.show', ['token' => $this->signature_token]);
    }

    public function remind(?User $recipient = null): void
    {
        if ($this->status === 'signed') {
            return;
        }

        $this->forceFill([
            'last_reminded_at' => now(),
            'reminder_count' => (int) $this->reminder_count + 1,
        ])->save();

        $recipient ??= $this->line?->employee;

        if (! $recipient) {
            return;
        }

        WorkflowNotification::query()->create([
            'user_id' => $recipient->id,
            'title' => 'Firma pendiente de pre-nomina',
            'body' => "Aun falta tu firma para {$this->line?->employee_name}.",
            'domain' => 'payments',
            'severity' => 'warning',
            'action_url' => $this->publicUrl(),
        ]);

        if ($recipient->wantsWorkflowEmailForSeverity('warning')) {
            $recipient->notify(new WorkflowEmailNotification(
                title: 'Firma pendiente de pre-nomina',
                body: "Aun falta tu firma para {$this->line?->employee_name}.",
                domain: 'payments',
                severity: 'warning',
                actionUrl: $this->publicUrl(),
            ));
        }
    }
}
