<?php

namespace App\Filament\Auth;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class EditProfile extends \Filament\Auth\Pages\EditProfile
{
    public static function getLabel(): string
    {
        return __('panel.profile.navigation');
    }

    public function getTitle(): string | Htmlable
    {
        return __('panel.profile.title');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);
        $user = $this->getUser();

        $data['preferred_locale'] = $user->preferredLocale();
        $data['preferred_theme'] = $user->preferredTheme();
        $data['workflow_email_enabled'] = $user->workflowEmailEnabled();
        $data['workflow_email_critical_only'] = $user->workflowEmailCriticalOnly();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        $data['preferred_locale'] ??= $this->getUser()->preferredLocale();
        $data['preferred_theme'] ??= $this->getUser()->preferredTheme();
        $data['workflow_email_enabled'] ??= $this->getUser()->workflowEmailEnabled();
        $data['workflow_email_critical_only'] ??= $this->getUser()->workflowEmailCriticalOnly();

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('panel.profile.sections.identity'))
                    ->description(__('panel.profile.identity_description'))
                    ->schema([
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                    ])
                    ->columns(2),
                Section::make(__('panel.profile.sections.preferences'))
                    ->description(__('panel.profile.preferences_description'))
                    ->schema([
                        Select::make('preferred_locale')
                            ->label(__('panel.profile.fields.preferred_locale'))
                            ->options([
                                'es' => __('panel.profile.locales.es'),
                                'en' => __('panel.profile.locales.en'),
                            ])
                            ->required()
                            ->native(false),
                        Select::make('preferred_theme')
                            ->label(__('panel.profile.fields.preferred_theme'))
                            ->options([
                                'light' => __('panel.profile.themes.light'),
                                'dark' => __('panel.profile.themes.dark'),
                                'system' => __('panel.profile.themes.system'),
                            ])
                            ->required()
                            ->native(false),
                        Checkbox::make('workflow_email_enabled')
                            ->label(__('panel.profile.fields.workflow_email_enabled'))
                            ->helperText(__('panel.profile.fields.workflow_email_enabled_help'))
                            ->live(),
                        Checkbox::make('workflow_email_critical_only')
                            ->label(__('panel.profile.fields.workflow_email_critical_only'))
                            ->helperText(__('panel.profile.fields.workflow_email_critical_only_help'))
                            ->visible(fn (callable $get): bool => (bool) $get('workflow_email_enabled'))
                            ->live(),
                    ])
                    ->columns(2),
                Section::make(__('panel.profile.sections.security'))
                    ->description(__('panel.profile.security_description'))
                    ->schema([
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent(),
                    ])
                    ->columns(2),
            ]);
    }

    protected function afterSave(): void
    {
        if (request()->hasSession()) {
            request()->session()->put('locale', $this->data['preferred_locale'] ?? $this->getUser()->preferredLocale());
        }

        $this->dispatch(
            'mineos-profile-preferences-updated',
            theme: $this->data['preferred_theme'] ?? $this->getUser()->preferredTheme(),
            locale: $this->data['preferred_locale'] ?? $this->getUser()->preferredLocale(),
        );
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->label(__('panel.profile.fields.email'));
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('panel.profile.notifications.saved'));
    }
}
