<?php

namespace App\Filament\Resources\Courses;

use App\Filament\Concerns\AuthorizesWritesWithPermissions;
use App\Filament\Exports\CourseExporter;
use App\Filament\Pages\GradeEdit;
use App\Filament\Pages\SkillEvaluationPage;
use App\Filament\Resources\Courses\Pages\CourseBlockView;
use App\Filament\Resources\Courses\Pages\CourseEnrollments;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\Course;
use App\Models\Period;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CourseResource extends Resource
{
    use AuthorizesWritesWithPermissions {
        getAuthorizationResponse as getWriteAuthorizationResponse;
    }

    protected static string $editPermission = 'courses.edit';

    protected static string $deletePermission = 'courses.delete';

    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 100;


    public static function getNavigationGroup(): ?string
    {
        return __('Courses');
    }
    
    public static function canAccess(): bool
    {
        return auth()->user()?->can('courses.view') ?? false;
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $response = static::getWriteAuthorizationResponse($action, $record);

        if ($response->allowed() && $action === 'delete' && $record instanceof Course && $record->hasEnrollments()) {
            return Response::deny(__('This course cannot be deleted because it has enrollments.'));
        }

        return $response;
    }

    public static function getModelLabel(): string
    {
        return __('Course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Courses');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make(__('Course'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('Course info'))
                            ->schema([
                                Select::make('rhythm_id')
                                    ->label(__('Rhythm'))
                                    ->relationship('rhythm', 'name')
                                    ->required()
                                    ->preload()
                                    ->searchable(),
                                Select::make('level_id')
                                    ->label(__('Level'))
                                    ->relationship('level', 'name')
                                    ->preload()
                                    ->searchable()
                                    ->nullable(),
                                TextInput::make('name')
                                    ->label(__('Name'))
                                    ->required()
                                    ->minLength(1)
                                    ->maxLength(100),
                                TextInput::make('price')
                                    ->label(__('Price'))
                                    ->required()
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                                    ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null),
                                TextInput::make('price_b')
                                    ->label(__('Price B'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                                    ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null)
                                    ->visible(fn (): bool => (bool) config('invoicing.price_categories_enabled')),
                                TextInput::make('price_c')
                                    ->label(__('Price C'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                                    ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null)
                                    ->visible(fn (): bool => (bool) config('invoicing.price_categories_enabled')),
                                TextInput::make('volume')
                                    ->label(__('Volume'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('h')
                                    ->nullable(),
                                TextInput::make('remote_volume')
                                    ->label(__('Remote volume'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('h')
                                    ->nullable(),
                                TextInput::make('spots')
                                    ->label(__('Spots'))
                                    ->required()
                                    ->integer()
                                    ->minValue(0),
                                Checkbox::make('exempt_attendance')
                                    ->label(__('Exempt from attendance')),
                                ColorPicker::make('color')
                                    ->label(__('Color'))
                                    ->nullable(),
                            ]),

                        Tab::make(__('Resources'))
                            ->schema([
                                Select::make('teacher_id')
                                    ->label(__('Teacher'))
                                    ->relationship('teacher', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                                Select::make('room_id')
                                    ->label(__('Room'))
                                    ->relationship('room', 'name')
                                    ->preload()
                                    ->nullable(),
                            ]),

                        Tab::make(__('Pedagogy'))
                            ->schema([
                                Select::make('books')
                                    ->label(__('Books'))
                                    ->relationship('books', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable(),
                                Select::make('evaluation_type_id')
                                    ->label(__('Evaluation Type'))
                                    ->relationship('evaluationType', 'name')
                                    ->preload()
                                    ->nullable(),
                                Checkbox::make('marked')
                                    ->label(__('Evaluation ready'))
                                    ->visibleOn('edit'),
                            ]),

                        Tab::make(__('Submodules'))
                            ->schema([
                                Repeater::make('children')
                                    ->relationship()
                                    ->label(__('Submodules'))
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('Name'))
                                            ->required()
                                            ->maxLength(100),
                                        Select::make('level_id')
                                            ->label(__('Level'))
                                            ->relationship('level', 'name')
                                            ->preload()
                                            ->searchable()
                                            ->nullable(),
                                        TextInput::make('volume')
                                            ->label(__('Volume'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->suffix('h')
                                            ->nullable(),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->reorderable(false)
                                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data, $livewire): array {
                                        $parent = $livewire->getRecord();
                                        $data['period_id'] = $parent->period_id;
                                        $data['teacher_id'] = $parent->teacher_id;
                                        $data['room_id'] = $parent->room_id;
                                        $data['start_date'] = $parent->start_date;
                                        $data['end_date'] = $parent->end_date;
                                        $data['price'] = $parent->price;
                                        $data['rhythm_id'] = $parent->rhythm_id;
                                        $data['spots'] = $parent->spots;

                                        return $data;
                                    }),
                            ])
                            ->visibleOn('edit'),

                        Tab::make(__('Schedule'))
                            ->schema([
                                Select::make('period_id')
                                    ->label(__('Period'))
                                    ->relationship('period', 'name')
                                    ->default(fn (): ?int => Period::get_default_period()?->id)
                                    ->required()
                                    ->preload()
                                    ->searchable(),
                                DatePicker::make('start_date')
                                    ->label(__('Start Date'))
                                    ->required(),
                                DatePicker::make('end_date')
                                    ->label(__('End Date'))
                                    ->afterOrEqual('start_date')
                                    ->required(),
                                Repeater::make('courseTimes')
                                    ->relationship('times')
                                    ->label(__('Recurring schedule'))
                                    ->schema([
                                        Select::make('day')
                                            ->label(__('Day'))
                                            ->options([
                                                0 => __('Sunday'),
                                                1 => __('Monday'),
                                                2 => __('Tuesday'),
                                                3 => __('Wednesday'),
                                                4 => __('Thursday'),
                                                5 => __('Friday'),
                                                6 => __('Saturday'),
                                            ])
                                            ->required(),
                                        TimePicker::make('start')
                                            ->label(__('Start'))
                                            ->required()
                                            ->seconds(false),
                                        TimePicker::make('end')
                                            ->label(__('End'))
                                            ->after('start')
                                            ->required()
                                            ->seconds(false),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->reorderable(false),
                            ]),
                    ]),
                // not saved with the course: tells which sessions the changes of dates, schedule, teacher and room apply to
                DatePicker::make('apply_changes_from')
                    ->label(__('Apply changes to the sessions from'))
                    ->helperText(__('Earlier sessions keep their date, time, teacher and room. Choose an earlier date to correct past sessions. Sessions with recorded attendance are never deleted.'))
                    ->required()
                    ->dehydrated(false)
                    ->visibleOn('edit'),
            ]);
    }

    public static function table(Table $table): Table
    {
        $defaultPeriod = Period::get_default_period();

        return $table
            ->columns([
                // Mobile: stacked course info (name + rhythm · level)
                TextColumn::make('mobile_name')
                    ->label(__('Course'))
                    ->state(fn ($record) => $record->name)
                    ->description(fn ($record) => collect([$record->rhythm?->name, $record->level?->name])->filter()->implode(' · '))
                    ->searchable(query: fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
                    ->sortable(query: fn ($query, $direction) => $query->orderBy('name', $direction))
                    ->wrap()
                    ->hiddenFrom('md'),
                // Mobile: stacked details (teacher, room, schedule)
                TextColumn::make('mobile_details')
                    ->label(__('Details'))
                    ->state(fn ($record) => $record->teacher?->name)
                    ->description(fn ($record) => collect([$record->room?->name, $record->course_times])->filter()->implode(' · '))
                    ->wrap()
                    ->hiddenFrom('md'),
                // Mobile: stacked dates (start → end)
                TextColumn::make('mobile_dates')
                    ->label(__('Dates'))
                    ->state(fn ($record) => $record->start_date?->isoFormat('ll'))
                    ->description(fn ($record) => $record->end_date?->isoFormat('ll'))
                    ->sortable(query: fn ($query, $direction) => $query->orderBy('start_date', $direction))
                    ->hiddenFrom('md'),
                // Desktop columns
                TextColumn::make('rhythm.name')
                    ->label(__('Rhythm'))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('level.name')
                    ->label(__('Level'))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->width('200px')
                    ->visibleFrom('md'),
                TextColumn::make('volume')
                    ->label(__('Volume'))
                    ->suffix('h')
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('remote_volume')
                    ->label(__('Remote volume'))
                    ->suffix('h')
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('lg'),
                TextColumn::make('teacher.name')
                    ->label(__('Teacher'))
                    ->sortable()
                    ->toggleable()
                    ->wrap()
                    ->width('200px')
                    ->visibleFrom('md'),
                TextColumn::make('room.name')
                    ->label(__('Room'))
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('lg'),
                TextColumn::make('course_times')
                    ->label(__('Schedule'))
                    ->toggleable()
                    ->wrap()
                    ->width('200px')
                    ->visibleFrom('lg'),
                TextColumn::make('course_enrollments_count')
                    ->label(__('Enrollments'))
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('start_date')
                    ->label(__('Start Date'))
                    ->date()
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('end_date')
                    ->label(__('End Date'))
                    ->date()
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('lg'),
                IconColumn::make('parent_course_id')
                    ->label('')
                    ->icon(fn ($state) => $state ? 'heroicon-o-arrow-uturn-left' : null)
                    ->tooltip(__('Submodule'))
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('marked')
                    ->boolean()
                    ->label(__('Evaluation complete'))
                    ->toggleable()
                    ->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('period_id')
                    ->relationship('period', 'name')
                    ->label(__('Period'))
                    ->default($defaultPeriod?->id)
                    ->preload(),
                SelectFilter::make('rhythm_id')
                    ->relationship('rhythm', 'name')
                    ->label(__('Rhythm'))
                    ->preload(),
                SelectFilter::make('teacher_id')
                    ->relationship('teacher', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                    ->label(__('Teacher'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('level_id')
                    ->relationship('level', 'name')
                    ->label(__('Level'))
                    ->preload(),
                TernaryFilter::make('hide_children')
                    ->label(__('Hide Submodules'))
                    ->queries(
                        true: fn ($query) => $query->whereNull('parent_course_id'),
                        false: fn ($query) => $query->whereNotNull('parent_course_id'),
                    ),
            ])
            ->defaultSort('start_date', 'desc')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('view_enrollments')
                        ->label(__('View Enrollments'))
                        ->icon('heroicon-o-academic-cap')
                        ->url(fn ($record) => static::getUrl('enrollments', ['record' => $record])),
                    Action::make('evaluate_skills')
                        ->label(__('Evaluate Skills'))
                        ->icon('heroicon-o-star')
                        ->url(fn ($record) => SkillEvaluationPage::getUrl(['courseId' => $record->id]))
                        ->visible(fn ($record) => $record->evaluationType?->skills()?->count() > 0 && $record->enrollments()->count() > 0),
                    Action::make('manage_grades')
                        ->label(__('Manage Grades'))
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn ($record) => GradeEdit::getUrl(['courseId' => $record->id]))
                        ->visible(fn ($record) => $record->evaluationType?->gradeTypes()?->count() > 0 && $record->enrollments()->count() > 0),
                    DeleteAction::make()
                        ->authorizationTooltip(),
                ]),
            ])
            ->headerActions([
                ExportAction::make()
                    ->exporter(CourseExporter::class),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(CourseExporter::class),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'block-view' => CourseBlockView::route('/block-view'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
            'enrollments' => CourseEnrollments::route('/{record}/enrollments'),
        ];
    }
}
