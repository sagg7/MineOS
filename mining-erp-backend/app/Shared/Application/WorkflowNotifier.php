<?php

namespace App\Shared\Application;

use App\Models\User;
use App\Models\WorkflowNotification;
use App\Notifications\WorkflowEmailNotification;
use Illuminate\Support\Collection;

class WorkflowNotifier
{
    /**
     * @param  list<string>  $permissionNames
     * @param  bool  $deduplicate  When true, skip recipients that already have an
     *                             unread notification with the same title + domain.
     *                             Used by recurring reminders so an hourly deadline
     *                             sweep does not spam the same actionable alert.
     */
    public function notifyUsersWithPermissions(
        array $permissionNames,
        string $title,
        string $body,
        string $domain,
        string $severity = 'info',
        ?string $actionUrl = null,
        bool $deduplicate = false,
    ): void {
        $recipients = User::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user): bool => collect($permissionNames)->contains(
                fn (string $permission): bool => $user->hasPermission($permission) || $user->hasPermission('system.admin'),
            ));

        $recipients->each(function (User $user) use ($title, $body, $domain, $severity, $actionUrl, $deduplicate): void {
            if ($deduplicate && $this->hasUnreadNotification($user, $title, $domain)) {
                return;
            }

            WorkflowNotification::query()->create([
                'user_id' => $user->id,
                'title' => $title,
                'body' => $body,
                'domain' => $domain,
                'severity' => $severity,
                'action_url' => $actionUrl,
            ]);

            if ($user->wantsWorkflowEmailForSeverity($severity)) {
                $user->notify(
                    (new WorkflowEmailNotification(
                        title: $title,
                        body: $body,
                        domain: $domain,
                        severity: $severity,
                        actionUrl: $actionUrl,
                    ))->locale($user->preferredLocale()),
                );
            }
        });
    }

    private function hasUnreadNotification(User $user, string $title, string $domain): bool
    {
        return WorkflowNotification::query()
            ->where('user_id', $user->id)
            ->where('title', $title)
            ->where('domain', $domain)
            ->whereNull('read_at')
            ->exists();
    }

    /**
     * @return Collection<int, WorkflowNotification>
     */
    public function unreadFor(User $user): Collection
    {
        $priorityDomains = $this->priorityDomainsFor($user);
        $priorityCase = collect($priorityDomains)
            ->values()
            ->map(fn (string $domain, int $index): string => "WHEN '{$domain}' THEN {$index}")
            ->implode(' ');

        return WorkflowNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->orderByRaw("CASE WHEN severity = 'danger' THEN 0 WHEN severity = 'warning' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE domain {$priorityCase} ELSE 99 END")
            ->latest('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function priorityDomainsFor(User $user): array
    {
        if ($user->hasPermission('system.admin')) {
            return ['compliance', 'purchases', 'warehouse', 'payments', 'operations', 'system'];
        }

        $domains = [];

        if ($user->hasPermission('environment.findings.view') || $user->hasPermission('reporting.compliance.view')) {
            $domains[] = 'compliance';
        }

        if ($user->hasPermission('purchases.requests.view') || $user->hasPermission('purchases.requests.update')) {
            $domains[] = 'purchases';
        }

        if ($user->hasPermission('warehouse.requisitions.view') || $user->hasPermission('warehouse.requisitions.update')) {
            $domains[] = 'warehouse';
        }

        if ($user->hasPermission('payments.operational.view') || $user->hasPermission('reporting.payments.view')) {
            $domains[] = 'payments';
        }

        if ($user->hasPermission('operations.validation.view') || $user->hasPermission('operations.action_center.view')) {
            $domains[] = 'operations';
        }

        return array_values(array_unique(array_merge($domains, ['system'])));
    }
}
