<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkflowEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $title,
        private readonly string $body,
        private readonly string $domain,
        private readonly string $severity,
        private readonly ?string $actionUrl = null,
    ) {
        $this->onQueue('default');
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return filled($notifiable->email)
            ? ['mail']
            : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('panel.notifications.email.subject', ['title' => $this->title]))
            ->view('mail.workflow-alert', [
                'subject' => __('panel.notifications.email.subject', ['title' => $this->title]),
                'title' => $this->title,
                'greeting' => __('panel.notifications.email.greeting', ['name' => $notifiable->name]),
                'meta' => __('panel.notifications.email.meta', [
                    'domain' => $this->domain,
                    'severity' => $this->severity,
                ]),
                'body' => $this->body,
                'actionUrl' => $this->actionUrl,
                'actionLabel' => __('panel.notifications.actions.open'),
                'footer' => __('panel.notifications.email.footer'),
            ]);
    }
}
