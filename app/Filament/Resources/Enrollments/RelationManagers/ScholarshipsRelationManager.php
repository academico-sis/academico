<?php

namespace App\Filament\Resources\Enrollments\RelationManagers;

use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Models\Enrollment;
use App\Models\Scholarship;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The scholarships of an enrollment. A scholarship can be given beyond its places, with a warning: the school
 * decides.
 */
class ScholarshipsRelationManager extends RelationManager
{
    protected static string $relationship = 'scholarships';

    /**
     * Attaching and detaching scholarships changes the enrollment.
     */
    public function isReadOnly(): bool
    {
        return ! EnrollmentResource::canEdit($this->getOwnerRecord());
    }

    public static function getTitle(mixed $ownerRecord, string $pageClass): string
    {
        return __('Scholarships');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Scholarship'))
            ->pluralModelLabel(__('Scholarships'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name')),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->after(fn (array $data) => $this->warnWhenOverbooked(Scholarship::find($data['recordId']))),
            ])
            ->recordActions([
                DetachAction::make(),
            ]);
    }

    private function warnWhenOverbooked(?Scholarship $scholarship): void
    {
        /** @var Enrollment $enrollment */
        $enrollment = $this->getOwnerRecord();
        $periodId = (int) $enrollment->course?->period_id;

        if ($scholarship && $scholarship->isOverbookedInPeriod($periodId)) {
            Notification::make()
                ->warning()
                ->title(__('All the places of this scholarship are taken'))
                ->body(__(':count enrollments have the scholarship :name in this period, for :places places.', [
                    'count' => $scholarship->enrollmentsInPeriod($periodId),
                    'name' => $scholarship->name,
                    'places' => $scholarship->places,
                ]))
                ->persistent()
                ->send();
        }
    }
}
