<?php

namespace App\Filament\Pages;

use App\Filament\Actions\DownloadCourseResultsAction;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Result;
use App\Models\ResultType;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

class GradeEdit extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->can('evaluation.edit') || $user?->isTeacher();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    protected string $view = 'filament.pages.grade-edit';

    #[Locked]
    public int $courseId;

    public string $courseName = '';

    #[Locked]
    public ?int $selectedEnrollmentId = null;

    #[Locked]
    public bool $isReadOnly = false;

    /** @var array<int, array<string, mixed>> */
    public array $gradeTypes = [];

    /** @var array<int, array<string, mixed>> */
    public array $enrollments = [];

    /** @var array<int, array<string, mixed>> */
    public array $resultTypes = [];

    /** @var array<int, string> */
    public array $comments = [];

    public function mount(): void
    {
        $courseId = request()->integer('courseId') ?: null;
        $course = $courseId ? Course::find($courseId) : null;

        abort_unless($course, 404);
        abort_unless(Gate::allows('view-course-grades', $course), 403);

        $this->courseId = $course->id;
        $this->courseName = $course->name;

        $this->isReadOnly = Gate::denies('edit-course-grades', $course);

        $this->loadGradeData();
    }

    protected function getHeaderActions(): array
    {
        return [
            DownloadCourseResultsAction::make()
                ->record(fn (): ?Course => Course::find($this->courseId)),
        ];
    }

    protected function loadGradeData(): void
    {
        $course = Course::with('evaluationType.gradeTypes.category')->find($this->courseId);

        if (! $course || ! $course->evaluationType) {
            $this->gradeTypes = [];
            $this->enrollments = [];

            return;
        }

        $this->gradeTypes = $course->evaluationType->gradeTypes
            ->map(fn ($gt) => [
                'id' => $gt->id,
                'name' => $gt->name,
                'categoryName' => $gt->category?->name,
                'total' => $gt->total ?? 100,
            ])
            ->toArray();

        $this->resultTypes = ResultType::all()
            ->map(fn ($rt) => [
                'id' => $rt->id,
                'name' => $rt->name,
                'color' => $rt->color,
            ])
            ->toArray();

        $gradeTypeIds = collect($this->gradeTypes)->pluck('id')->toArray();

        $enrollments = Enrollment::with(['student', 'grades', 'result.result_name', 'result.comments'])
            ->where('course_id', $this->courseId)
            ->whereDoesntHave('childrenEnrollments')
            ->get();

        $this->comments = [];

        $this->enrollments = $enrollments->map(function ($enrollment) use ($gradeTypeIds) {
            $grades = [];
            foreach ($gradeTypeIds as $gtId) {
                $grade = $enrollment->grades->where('grade_type_id', $gtId)->first();
                $grades[$gtId] = $grade?->grade ?? '';
            }

            $total = $enrollment->grades->whereIn('grade_type_id', $gradeTypeIds)->sum('grade');

            $resultComment = $enrollment->result?->comments?->first();
            $this->comments[$enrollment->id] = $resultComment?->body ?? '';

            return [
                'enrollmentId' => $enrollment->id,
                'studentName' => $enrollment->student?->name ?? '',
                'studentId' => $enrollment->student_id,
                'grades' => $grades,
                'total' => $total,
                'resultTypeId' => $enrollment->result?->result_type_id,
                'resultTypeName' => $enrollment->result?->result_name?->name,
                'resultTypeColor' => $enrollment->result?->result_name?->color,
            ];
        })
            ->sortBy('studentName')
            ->values()
            ->toArray();
    }

    public function selectStudent(int $enrollmentId): void
    {
        $this->selectedEnrollmentId = $enrollmentId;
    }

    public function backToOverview(): void
    {
        $this->selectedEnrollmentId = null;
        $this->loadGradeData();
    }

    public function nextStudent(): void
    {
        $index = $this->getCurrentStudentIndex();
        if ($index !== null && $index < count($this->enrollments) - 1) {
            $this->selectStudent($this->enrollments[$index + 1]['enrollmentId']);
        }
    }

    public function previousStudent(): void
    {
        $index = $this->getCurrentStudentIndex();
        if ($index !== null && $index > 0) {
            $this->selectStudent($this->enrollments[$index - 1]['enrollmentId']);
        }
    }

    public function getCurrentStudentIndex(): ?int
    {
        if (! $this->selectedEnrollmentId) {
            return null;
        }

        foreach ($this->enrollments as $i => $enrollment) {
            if ($enrollment['enrollmentId'] === $this->selectedEnrollmentId) {
                return $i;
            }
        }

        return null;
    }

    /**
     * The enrollment id comes from the client: check that it belongs to the course
     * and that the user may edit the grades of this course.
     */
    protected function authorizeEnrollmentEdit(int $enrollmentId): void
    {
        $course = Course::find($this->courseId);

        abort_unless($course && Gate::allows('edit-course-grades', $course), 403);
        abort_unless(Enrollment::whereKey($enrollmentId)->where('course_id', $course->id)->exists(), 403);
    }

    public function saveGrade(int $enrollmentId, int $gradeTypeId, string $value): void
    {
        if ($this->isReadOnly) {
            return;
        }

        $this->authorizeEnrollmentEdit($enrollmentId);

        $numericValue = $value !== '' ? (float) $value : null;

        if ($numericValue === null) {
            Grade::where('enrollment_id', $enrollmentId)
                ->where('grade_type_id', $gradeTypeId)
                ->delete();
        } else {
            Grade::updateOrCreate(
                [
                    'enrollment_id' => $enrollmentId,
                    'grade_type_id' => $gradeTypeId,
                ],
                [
                    'grade' => $numericValue,
                ],
            );
        }

        foreach ($this->enrollments as $index => $enrollment) {
            if ($enrollment['enrollmentId'] === $enrollmentId) {
                $this->enrollments[$index]['grades'][$gradeTypeId] = $value;
                $this->enrollments[$index]['total'] = collect($this->enrollments[$index]['grades'])
                    ->filter(fn ($v) => $v !== '')
                    ->sum(fn ($v) => (float) $v);

                break;
            }
        }

        Notification::make()
            ->success()
            ->title(__('Grade saved'))
            ->duration(1500)
            ->send();
    }

    public function saveResult(int $enrollmentId, string $resultTypeId): void
    {
        if ($this->isReadOnly) {
            return;
        }

        $this->authorizeEnrollmentEdit($enrollmentId);

        if ($resultTypeId === '') {
            $this->deleteResult($enrollmentId);
        } else {
            Result::updateOrCreate(
                ['enrollment_id' => $enrollmentId],
                ['result_type_id' => (int) $resultTypeId],
            );
        }

        foreach ($this->enrollments as $index => $enrollment) {
            if ($enrollment['enrollmentId'] === $enrollmentId) {
                $resultType = $resultTypeId !== '' ? ResultType::find((int) $resultTypeId) : null;
                $this->enrollments[$index]['resultTypeId'] = $resultType?->id;
                $this->enrollments[$index]['resultTypeName'] = $resultType?->name;
                $this->enrollments[$index]['resultTypeColor'] = $resultType?->color;

                break;
            }
        }

        Notification::make()
            ->success()
            ->title(__('Result saved'))
            ->duration(1500)
            ->send();
    }

    /** The comment belongs to the result: it goes with it, so that it does not come back with a later result */
    protected function deleteResult(int $enrollmentId): void
    {
        foreach (Result::where('enrollment_id', $enrollmentId)->get() as $result) {
            $result->comments()->delete();
            $result->delete();
        }

        $this->comments[$enrollmentId] = '';
    }

    public function saveComment(int $enrollmentId, string $body): void
    {
        if ($this->isReadOnly) {
            return;
        }

        $this->authorizeEnrollmentEdit($enrollmentId);

        // A comment goes with a result: writing one must not give the student a result they were not given
        $result = Result::where('enrollment_id', $enrollmentId)->first();

        if (! $result) {
            Notification::make()
                ->warning()
                ->title(__('Choose a result before writing a comment'))
                ->send();

            return;
        }

        $existingComment = $result->comments()->first();

        if ($body === '') {
            $existingComment?->delete();
        } elseif ($existingComment) {
            $existingComment->update(['body' => $body]);
        } else {
            $result->comments()->create(['body' => $body]);
        }

        $this->comments[$enrollmentId] = $body;

        Notification::make()
            ->success()
            ->title(__('Comment saved'))
            ->duration(1500)
            ->send();
    }

    public static function getNavigationGroup(): ?string
    {
        return 'A revoir / WIP';
    }

    public static function getNavigationLabel(): string
    {
        return __('Grades');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Grade Editing');
    }
}
