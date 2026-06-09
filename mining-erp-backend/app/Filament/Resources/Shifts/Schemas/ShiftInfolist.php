<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShiftInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('panel.resources.shifts.sections.overview'))
                    ->columns(4)
                    ->schema([
                        TextEntry::make('shift_code')->label(__('panel.resources.shifts.fields.shift_code')),
                        TextEntry::make('front_id')->label(__('panel.resources.shifts.fields.front_id')),
                        TextEntry::make('crew_name')->label(__('panel.resources.shifts.fields.crew_name')),
                        TextEntry::make('supervisor_name')->label(__('panel.resources.shifts.fields.supervisor_name')),
                        TextEntry::make('status')
                            ->label(__('panel.resources.shifts.fields.status'))
                            ->formatStateUsing(fn (string $state): string => __('panel.common.' . $state))
                            ->badge()
                            ->color(fn (string $state): string => $state === 'closed' ? 'success' : 'warning'),
                        TextEntry::make('closed_at')
                            ->label(__('panel.resources.shifts.fields.closed_at'))
                            ->dateTime()
                            ->placeholder(__('panel.resources.shifts.placeholders.still_open')),
                        TextEntry::make('validation.decision')
                            ->label(__('panel.resources.shifts.fields.review'))
                            ->formatStateUsing(fn (?string $state): string => $state ? __('panel.validation.decisions.' . $state) : __('panel.resources.shifts.placeholders.pending'))
                            ->badge()
                            ->placeholder(__('panel.resources.shifts.placeholders.pending')),
                        TextEntry::make('validation.reviewer.name')
                            ->label(__('panel.resources.shifts.fields.reviewed_by'))
                            ->placeholder(__('panel.resources.shifts.placeholders.pending')),
                        TextEntry::make('validation.notes')
                            ->label(__('panel.resources.shifts.fields.review_notes'))
                            ->columnSpanFull()
                            ->placeholder(__('panel.resources.shifts.placeholders.no_review_notes')),
                        TextEntry::make('notes')
                            ->label(__('panel.resources.shifts.fields.notes'))
                            ->columnSpanFull()
                            ->placeholder(__('panel.resources.shifts.placeholders.no_notes')),
                    ]),
                Section::make(__('panel.resources.shifts.sections.production'))
                    ->schema([
                        RepeatableEntry::make('productions')
                            ->contained(false)
                            ->schema([
                                TextEntry::make('metric_type')->label(__('panel.resources.shifts.fields.metric_type')),
                                TextEntry::make('quantity')->label(__('panel.resources.shifts.fields.quantity')),
                                TextEntry::make('unit')->label(__('panel.resources.shifts.fields.unit')),
                                TextEntry::make('notes')->label(__('panel.resources.shifts.fields.notes'))->placeholder(__('panel.resources.shifts.placeholders.no_notes')),
                            ])
                            ->columns(4),
                    ]),
                Section::make(__('panel.resources.shifts.sections.incidents'))
                    ->schema([
                        RepeatableEntry::make('incidents')
                            ->contained(false)
                            ->schema([
                                TextEntry::make('category')->label(__('panel.resources.shifts.fields.category')),
                                TextEntry::make('description')->label(__('panel.resources.shifts.fields.description')),
                                TextEntry::make('is_sensitive')
                                    ->label(__('panel.resources.shifts.fields.is_sensitive'))
                                    ->formatStateUsing(fn (bool $state): string => $state ? __('panel.common.yes') : __('panel.common.no')),
                            ])
                            ->columns(3),
                    ]),
                Section::make(__('panel.resources.shifts.sections.evidence'))
                    ->schema([
                        RepeatableEntry::make('evidences')
                            ->contained(false)
                            ->schema([
                                TextEntry::make('file_name')->label(__('panel.resources.shifts.fields.file_name')),
                                TextEntry::make('mime_type')->label(__('panel.resources.shifts.fields.mime_type')),
                                TextEntry::make('size_bytes')->label(__('panel.resources.shifts.fields.size_bytes')),
                                TextEntry::make('incident.category')->label(__('panel.resources.shifts.fields.incident')),
                            ])
                            ->columns(4),
                    ]),
            ]);
    }
}
