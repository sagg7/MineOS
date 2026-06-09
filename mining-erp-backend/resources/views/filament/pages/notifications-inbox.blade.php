@php($notifications = $this->getNotifications())
@php($unreadCount = $this->getUnreadCount())
@php($criticalUnreadCount = $this->getCriticalUnreadCount())

<x-filament-panels::page>
    <div
        class="mineos-page-shell"
        wire:poll.15s="refreshNotifications"
        x-data="{
            soundEnabled: localStorage.getItem('mineos-critical-sound') === '1',
            syncSound() { localStorage.setItem('mineos-critical-sound', this.soundEnabled ? '1' : '0') },
            playBeep() {
                const context = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = context.createOscillator();
                const gain = context.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.value = 880;
                gain.gain.value = 0.03;
                oscillator.connect(gain);
                gain.connect(context.destination);
                oscillator.start();
                setTimeout(() => {
                    oscillator.stop();
                    context.close();
                }, 180);
            }
        }"
        x-on:mineos-critical-notification.window="if (soundEnabled) playBeep()"
    >
        <section class="mineos-hero">
            <div>
                <p class="mineos-kicker">{{ __('panel.notifications.kicker') }}</p>
                <h1 class="mineos-hero-title">{{ __('panel.notifications.title') }}</h1>
                <p class="mineos-hero-copy">{{ __('panel.notifications.description') }}</p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip">
                    <span>{{ __('panel.notifications.metrics.unread') }}</span>
                    <strong>{{ $unreadCount }}</strong>
                </div>
                <div class="mineos-meta-chip">
                    <span>{{ __('panel.notifications.metrics.total') }}</span>
                    <strong>{{ $notifications->count() }}</strong>
                </div>
                <div class="mineos-meta-chip mineos-meta-chip-danger">
                    <span>{{ __('panel.notifications.metrics.critical') }}</span>
                    <strong>{{ $criticalUnreadCount }}</strong>
                </div>
            </div>
        </section>

        @if ($criticalUnreadCount > 0)
            <section class="mineos-alert-banner mineos-alert-banner-danger">
                <strong>{{ __('panel.notifications.banner.title', ['count' => $criticalUnreadCount]) }}</strong>
                <span>{{ __('panel.notifications.banner.copy') }}</span>
            </section>
        @endif

        <section class="mineos-panel-card">
            <div class="mineos-toolbar">
                <div class="mineos-pill-row">
                    @foreach ($this->getFilterOptions() as $value => $label)
                        <button
                            type="button"
                            wire:click="setSeverityFilter('{{ $value }}')"
                            class="mineos-filter-pill {{ $this->severityFilter === $value ? 'is-active' : '' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="mineos-toolbar-actions">
                    <label class="mineos-sound-toggle">
                        <input type="checkbox" x-model="soundEnabled" x-on:change="syncSound()">
                        <span>{{ __('panel.notifications.actions.sound') }}</span>
                    </label>

                    @if ($unreadCount > 0)
                        <x-filament::button size="sm" color="gray" wire:click="markAllAsRead">
                            {{ __('panel.notifications.actions.mark_all_read') }}
                        </x-filament::button>
                    @endif
                </div>
            </div>

            <div class="mineos-stack">
                @forelse ($notifications as $notification)
                    <article class="mineos-notification-card">
                        <div class="mineos-notification-meta">
                            <span class="{{ $this->badgeClassForSeverity($notification->severity) }}">{{ $notification->severity }}</span>
                            <span>{{ $notification->created_at?->format('Y-m-d H:i') }}</span>
                            <span>{{ $notification->domain }}</span>
                        </div>
                        <h2>{{ $notification->title }}</h2>
                        <p>{{ $notification->body }}</p>
                        <div class="mineos-notification-actions">
                            @if ($notification->action_url)
                                <a href="{{ $notification->action_url }}" class="mineos-link-button">
                                    {{ __('panel.notifications.actions.open') }}
                                </a>
                            @endif

                            @if (! $notification->read_at)
                                <x-filament::button size="sm" wire:click="markAsRead({{ $notification->id }})">
                                    {{ __('panel.notifications.actions.mark_read') }}
                                </x-filament::button>
                            @else
                                <span class="mineos-muted">{{ __('panel.notifications.messages.read_at', ['time' => $notification->read_at->format('Y-m-d H:i')]) }}</span>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="mineos-empty-state">{{ __('panel.notifications.empty') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
