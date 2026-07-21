<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PayrollRun extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'status',
        'project_code',
        'filters_hash',
        'approved_for_direction_at',
        'approved_for_direction_by',
        'authorized_at',
        'authorized_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'approved_for_direction_at' => 'datetime',
            'authorized_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function directionApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_for_direction_by');
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollRunLine::class);
    }

    public function generateLinesFromOperationalPayments(): void
    {
        $payments = OperationalPayment::query()
            ->when($this->project_code, fn ($query) => $query->where('front_id', $this->project_code))
            ->when($this->period, function ($query): void {
                $query->whereBetween('calculated_on', [
                    $this->period->starts_on?->toDateString(),
                    $this->period->ends_on?->toDateString(),
                ]);
            })
            ->latest('id')
            ->get();

        $this->lines()->delete();

        foreach ($payments as $payment) {
            $this->lines()->create([
                'operational_payment_id' => $payment->id,
                'shift_id' => $payment->shift_id,
                'employee_id' => null,
                'employee_name' => $payment->employee_name,
                'base_amount' => $payment->base_amount,
                'bonus_amount' => 0,
                'adjustment_amount' => $payment->adjustment_amount,
                'final_amount' => $payment->final_amount,
                'calculation_context' => $payment->source_reference,
            ]);
        }

        $this->filters_hash = sha1(json_encode([
            'project_code' => $this->project_code,
            'period' => $this->period?->id,
            'line_count' => $payments->count(),
        ]));
        $this->save();
    }

    public function ensureAcknowledgements(): void
    {
        $this->loadMissing('lines.acknowledgement', 'lines.employee.employeeProfile');

        foreach ($this->lines as $line) {
            if ($line->acknowledgement) {
                continue;
            }

            $phone = $line->employee?->employeeProfile?->phone;
            $email = $line->employee?->email;

            $deliveryChannel = filled($phone) ? 'whatsapp_link' : 'internal_link';
            $deliveryTarget = $phone ?: $email ?: $line->employee_name;

            $line->acknowledgement()->create([
                'status' => 'pending',
                'delivery_channel' => $deliveryChannel,
                'delivery_target' => $deliveryTarget,
                'signature_token' => (string) Str::uuid(),
                'delivered_at' => now(),
            ]);
        }
    }

    public function approveForDirection(?int $userId = null): void
    {
        $this->fill([
            'status' => 'pending_direction',
            'approved_for_direction_by' => $userId,
            'approved_for_direction_at' => now(),
        ])->save();

        $this->ensureAcknowledgements();
    }

    public function authorize(?int $userId = null): void
    {
        $this->load('lines.acknowledgement');

        $pendingCount = $this->lines
            ->filter(fn (PayrollRunLine $line): bool => $line->acknowledgement?->status !== 'signed')
            ->count();

        if ($pendingCount > 0) {
            throw ValidationException::withMessages([
                'status' => __('panel.resources.payroll_runs.validation.pending_signatures', ['count' => $pendingCount]),
            ]);
        }

        $this->fill([
            'status' => 'authorized',
            'authorized_by' => $userId,
            'authorized_at' => now(),
        ])->save();
    }
}
