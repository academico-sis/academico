<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Book;
use App\Models\Campus;
use App\Models\Comment;
use App\Models\Contact;
use App\Models\Course;
use App\Models\CourseTime;
use App\Models\Enrollment;
use App\Models\EvaluationType;
use App\Models\Event;
use App\Models\Fee;
use App\Models\Grade;
use App\Models\GradeType;
use App\Models\GradeTypeCategory;
use App\Models\Leave;
use App\Models\Level;
use App\Models\Partner;
use App\Models\Period;
use App\Models\PhoneNumber;
use App\Models\Result;
use App\Models\Rhythm;
use App\Models\Room;
use App\Models\Scholarship;
use App\Models\Skills\Skill;
use App\Models\Skills\SkillEvaluation;
use App\Models\Skills\SkillType;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Year;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sample data: a language school teaching French, with several school years of history so that the reports have
 * periods and years to compare. Each school year has four terms (Fall, Winter, Spring and a shorter Summer term);
 * the seeded periods go from the first term of the oldest school year to the term after the current one, which is
 * open for enrollment. Dates are relative to today.
 *
 * Students come back term after term and move up the CEFR levels when they pass, new students join every term, and
 * the school grows from one year to the next. Past terms have attendance, grades or skill evaluations and results;
 * the current term has attendance up to today (some of the latest sessions still wait for it) and midterm grades.
 *
 * Randomness comes from Faker with a fixed seed, so the data only depends on the date the seeder runs.
 */
class TestSeeder extends Seeder
{
    /** Shown on the login page of the demo. Not a common password: browsers warn about those found in data breaches */
    private const PASSWORD = 'academico-demo';

    private const PASSWORD_HASH = '$2y$10$LCNs2C1g9ezV0dNn7DkEi.m1QNl.lNRvHJS55wwGpYX9H3ahUjH8G';

    private const RANDOM_SEED = 1789;

    /** Complete school years before the current one */
    private const PAST_SCHOOL_YEARS = 3;

    private const STATUS_PENDING = 1;

    private const STATUS_PAID = 2;

    private const STATUS_CANCELED = 3;

    private const STATUS_REFUNDED = 5;

    private const RESULT_PASS = 1;

    private const RESULT_FAIL = 2;

    private const RESULT_SEE_DIRECTION = 3;

    private const ATTENDANCE_PRESENT = 1;

    private const ATTENDANCE_PARTIAL = 2;

    private const ATTENDANCE_EXCUSED = 3;

    private const ATTENDANCE_ABSENT = 4;

    /**
     * The CEFR levels, split into sub-levels up to B2. The reference (the CEFR level) groups them in the reports.
     *
     * @var array<string, string>
     */
    private const LEVELS = [
        'A1.1' => 'A1', 'A1.2' => 'A1', 'A2.1' => 'A2', 'A2.2' => 'A2', 'B1.1' => 'B1',
        'B1.2' => 'B1', 'B2.1' => 'B2', 'B2.2' => 'B2', 'C1' => 'C1', 'C2' => 'C2',
    ];

    /** Levels (in the order of LEVELS) at which students evaluated by skills study; the others receive grades */
    private const SKILL_EVALUATED_LEVELS = 4;

    /** How new students are spread over the levels (in the order of LEVELS), after their placement test */
    private const NEW_STUDENT_LEVEL_WEIGHTS = [34, 8, 14, 6, 12, 5, 9, 4, 6, 2];

    /**
     * The terms of a school year, which starts in September. Demand is the share of a Fall term's enrollments.
     *
     * @var list<array{name: string, first_month: int, last_month: int, demand: float}>
     */
    private const TERMS = [
        ['name' => 'Fall', 'first_month' => 9, 'last_month' => 12, 'demand' => 1.0],
        ['name' => 'Winter', 'first_month' => 1, 'last_month' => 3, 'demand' => 0.92],
        ['name' => 'Spring', 'first_month' => 4, 'last_month' => 6, 'demand' => 0.8],
        ['name' => 'Summer', 'first_month' => 7, 'last_month' => 8, 'demand' => 0.3],
    ];

    /** Enrollments in the Fall term of the oldest school year */
    private const BASE_DEMAND = 95;

    /**
     * Rhythms: weekly schedule options (lists of [day of week, start, end], 0 is Sunday), remote hours per week on
     * top of the classes, hourly price, and the share of new students who choose it (Remote grows every year).
     *
     * @var array<string, array{code: string, schedules: list<list<array{int, string, string}>>, remote_hours: int, hourly_price: float, weight: int}>
     */
    private const RHYTHMS = [
        'Intensive' => [
            'code' => 'INT',
            'schedules' => [
                [[1, '09:00', '12:00'], [2, '09:00', '12:00'], [3, '09:00', '12:00'], [4, '09:00', '12:00']],
                [[1, '13:00', '16:00'], [2, '13:00', '16:00'], [3, '13:00', '16:00'], [4, '13:00', '16:00']],
            ],
            'remote_hours' => 0,
            'hourly_price' => 4,
            'weight' => 30,
        ],
        'Extensive' => [
            'code' => 'EXT',
            'schedules' => [[[2, '16:30', '18:30'], [4, '16:30', '18:30']], [[1, '16:30', '18:30'], [3, '16:30', '18:30']]],
            'remote_hours' => 0,
            'hourly_price' => 5,
            'weight' => 18,
        ],
        'Evening' => [
            'code' => 'EVE',
            'schedules' => [[[1, '18:45', '20:45'], [3, '18:45', '20:45']], [[2, '18:45', '20:45'], [4, '18:45', '20:45']]],
            'remote_hours' => 0,
            'hourly_price' => 5,
            'weight' => 30,
        ],
        'Weekend' => [
            'code' => 'WKD',
            'schedules' => [[[6, '09:30', '12:30']], [[6, '13:30', '16:30']]],
            'remote_hours' => 0,
            'hourly_price' => 5.5,
            'weight' => 14,
        ],
        'Remote' => [
            'code' => 'REM',
            'schedules' => [[[5, '12:30', '14:00']], [[5, '17:00', '18:30']]],
            'remote_hours' => 2,
            'hourly_price' => 4,
            'weight' => 6,
        ],
    ];

    /** Students in a group before it is split, students needed to open a group, and seats in a course */
    private const GROUP_SIZE = 13;

    private const MINIMUM_GROUP_SIZE = 4;

    private const SPOTS = 14;

    /**
     * Skill descriptors by CEFR level and skill type (listening, reading, speaking, writing).
     *
     * @var array<string, array<string, list<string>>>
     */
    private const SKILLS = [
        'A1' => [
            'CO' => ['Understand familiar words and very basic phrases', 'Follow slow and clearly articulated instructions'],
            'CE' => ['Understand familiar names, words and simple sentences', 'Find basic information in short notices'],
            'PO' => ['Introduce oneself and ask simple questions', 'Describe where one lives and people one knows'],
            'PE' => ['Fill in forms with personal details', 'Write a short, simple postcard'],
        ],
        'A2' => [
            'CO' => ['Understand phrases about areas of immediate relevance', 'Catch the main point of short, clear messages'],
            'CE' => ['Find specific information in everyday material', 'Understand short, simple personal letters'],
            'PO' => ['Handle short social exchanges', 'Describe family, living conditions and education'],
            'PE' => ['Write short, simple notes and messages', 'Write a very simple personal letter'],
        ],
        'B1' => [
            'CO' => ['Understand the main points of clear standard speech', 'Follow the main point of radio or TV programmes'],
            'CE' => ['Understand texts in high-frequency everyday language', 'Understand the description of events and feelings'],
            'PO' => ['Deal with most situations while travelling', 'Narrate a story and describe reactions'],
            'PE' => ['Write simple connected text on familiar topics', 'Write personal letters describing experiences'],
        ],
        'B2' => [
            'CO' => ['Understand extended speech and lectures', 'Understand most TV news and films in standard dialect'],
            'CE' => ['Read articles about contemporary problems', 'Understand contemporary literary prose'],
            'PO' => ['Interact with fluency and spontaneity', 'Explain a viewpoint on a topical issue'],
            'PE' => ['Write clear, detailed text on a wide range of subjects', 'Write an essay giving reasons for or against a point of view'],
        ],
        'C1' => [
            'CO' => ['Understand extended speech even when not clearly structured', 'Understand films without too much effort'],
            'CE' => ['Understand long and complex factual and literary texts', 'Understand specialised articles and technical instructions'],
            'PO' => ['Express oneself fluently and spontaneously', 'Present detailed descriptions of complex subjects'],
            'PE' => ['Express oneself in clear, well-structured text', 'Write about complex subjects in an essay or a report'],
        ],
        'C2' => [
            'CO' => ['Understand any kind of spoken language, live or broadcast', 'Understand native speakers at fast speed'],
            'CE' => ['Read with ease virtually all forms of written language', 'Understand abstract, structurally complex texts'],
            'PO' => ['Take part effortlessly in any conversation', 'Present a clear, smoothly-flowing argument'],
            'PE' => ['Write smoothly-flowing text in an appropriate style', 'Write complex reports or articles presenting a case'],
        ],
    ];

    /** @var array<string, string> calendar color of the courses, by CEFR level */
    private const LEVEL_COLORS = ['A1' => '#3b82f6', 'A2' => '#06b6d4', 'B1' => '#10b981', 'B2' => '#f59e0b', 'C1' => '#ef4444', 'C2' => '#8b5cf6'];

    /**
     * Partners of the external courses, and the school year (counted from the oldest one) they start with.
     *
     * @var array<string, int>
     */
    private const PARTNERS = ['City Business School' => 0, 'Regional Hospital' => 1, 'Harbour Logistics' => 2];

    /** @var list<string> */
    private const ENROLLMENT_COMMENTS = [
        'Placement test: oral interview done, written test to be checked.',
        'Asked to move to an evening group next term because of a new job.',
        'Will miss two weeks of classes (business trip), materials sent by e-mail.',
        'Payment in two instalments agreed with the secretary.',
        'Very motivated, could move up a level faster.',
        'Needs an attendance certificate for the employer at the end of the term.',
        'Paid by the employer: send the invoice to the HR department.',
        'Struggles with written production, suggested extra exercises.',
    ];

    /** @var list<string> */
    private const STUDENT_COMMENTS = [
        'Prefers to be contacted by e-mail.',
        'Preparing the DELF exam next year.',
        'Moved to the city for work, plans to stay two years.',
        'Former student, came back after a break.',
        'Allergic to peanuts (informed during the trip in Spring).',
        'Interested in the conversation workshops.',
    ];

    private User $admin;

    private User $secretary;

    /** @var array<string, Rhythm> */
    private array $rhythms = [];

    /** @var list<Level> */
    private array $levels = [];

    /** @var list<Room> classrooms of the main campus */
    private array $classrooms = [];

    private Room $onlineRoom;

    private Room $partnerRoom;

    /** @var array<string, Book> by CEFR level */
    private array $books = [];

    /** @var list<GradeType> */
    private array $gradeTypes = [];

    /** @var array<int, list<int>> skill ids by level id */
    private array $skillIds = [];

    /** @var array<int, int> evaluation type id by level id */
    private array $evaluationTypeIds = [];

    /** @var list<Partner> */
    private array $partners = [];

    /** @var Collection<int, Teacher> */
    private Collection $teachers;

    /**
     * @var list<array{model: Period, index: int, term: string, school_year: int, state: string, demand: float, course_start: Carbon, course_end: Carbon}>
     */
    private array $periods = [];

    /**
     * The students, before they are saved.
     *
     * @var list<array{level: int, rhythm: string, ability: float, assiduity: float, gender: ?int, birthdate: string, last_period: ?int, passed: bool, enrollments: int, since: ?Carbon}>
     */
    private array $students = [];

    private ?int $demoStudentKey = null;

    private int $firstSchoolYear;

    /**
     * The enrollments, before they are saved.
     *
     * @var list<array{student: int, course: int, period: int, status: int, created_at: Carbon, result: ?int, grades: array<int, float>, skills: array<int, int>}>
     */
    private array $enrollments = [];

    /** @var array<int, array{period: int, teacher_id: int, index: int}> the internal courses, by id */
    private array $courses = [];

    /** @var array<int, array<int, list<array{int, string, string}>>> busy time slots by period index and teacher id */
    private array $teacherSlots = [];

    /** @var array<int, array<int, list<array{int, string, string}>>> busy time slots by period index and room id */
    private array $roomSlots = [];

    public function run(): void
    {
        fake()->seed(self::RANDOM_SEED);

        $today = now();
        $this->firstSchoolYear = ($today->month >= 9 ? $today->year : $today->year - 1) - self::PAST_SCHOOL_YEARS;

        DB::transaction(fn () => activity()->withoutLogging(function (): void {
            $this->call([
                ReferenceDataSeeder::class,
                PermissionsSeeder::class,
            ]);

            $this->seedOrganization();
            $this->seedPeriods();

            foreach ($this->periods as $period) {
                $this->seedCourses($period);
            }

            $studentIds = $this->seedStudents();
            $enrollmentIds = $this->seedEnrollments($studentIds);
            $this->seedEvaluations($enrollmentIds);
            $this->seedAttendance($studentIds);
            $this->seedLeaves();
            $this->seedStudentDetails($studentIds, $enrollmentIds);

            $this->configureInstitution();
            $this->listDemoAccounts($this->teachers->first(), Student::find($studentIds[$this->demoStudentKey]));
        }));
    }

    private function seedOrganization(): void
    {
        // extra campus for the courses given at the partners' premises
        Campus::create([
            'id' => 2,
            // translatable names are saved in the institution language (see ReferenceDataSeeder)
            'name' => ['en' => 'External', 'es' => 'Externo', 'fr' => 'Externe', 'pt' => 'Externo'][app()->getLocale()] ?? 'External',
        ]);

        Fee::factory()->create(['id' => 1, 'name' => 'Matricula', 'price' => 20, 'product_code' => 'MAT']);
        Fee::factory()->create(['name' => 'Late Registration Fee', 'price' => 15, 'product_code' => 'LATE']);

        $this->admin = User::factory()->create([
            'email' => 'admin@academico.test',
            'firstname' => 'Admin',
            'lastname' => 'User',
            'password' => self::PASSWORD_HASH,
            'locale' => 'en',
        ]);
        $this->admin->assignRole('admin');

        $this->secretary = User::factory()->create([
            'firstname' => 'Marie',
            'lastname' => 'Dupont',
            'email' => 'secretary@academico.test',
            'password' => self::PASSWORD_HASH,
            'locale' => 'en',
        ]);
        $this->secretary->assignRole('secretary');

        foreach (self::RHYTHMS as $name => $rhythm) {
            $this->rhythms[$name] = Rhythm::factory()->create([
                'name' => $name,
                'product_code' => $rhythm['code'],
                'default_volume' => collect($rhythm['schedules'][0])->sum(fn (array $slot) => $this->hoursBetween($slot[1], $slot[2])) * 12,
            ]);
        }

        foreach (['Room 1A', 'Room 1B', 'Room 2A', 'Room 2B', 'Room 3', 'Computer lab', 'Library'] as $name) {
            $this->classrooms[] = Room::factory()->create(['name' => $name, 'campus_id' => 1]);
        }
        $this->onlineRoom = Room::factory()->create(['name' => 'Online classroom', 'campus_id' => 1]);
        $this->partnerRoom = Room::factory()->create(['name' => 'Partner premises', 'campus_id' => 2]);

        foreach (self::LEVELS as $name => $reference) {
            $this->levels[] = Level::factory()->create(['name' => $name, 'reference' => $reference]);
        }

        foreach (['A1' => 'Alter Ego+ A1', 'A2' => 'Alter Ego+ A2', 'B1' => 'Alter Ego+ B1', 'B2' => 'Alter Ego+ B2', 'C1' => 'Édito C1', 'C2' => 'Édito C2'] as $reference => $name) {
            $this->books[$reference] = Book::factory()->create(['name' => $name, 'price' => $reference[0] === 'C' ? 42 : 36, 'product_code' => 'BOOK-'.$reference]);
        }

        Scholarship::factory()->create(['name' => 'Merit Scholarship']);
        Scholarship::factory()->create(['name' => 'Staff Discount']);
        Scholarship::factory()->create(['name' => 'Social Grant']);

        foreach (array_keys(self::PARTNERS) as $name) {
            $this->partners[] = Partner::factory()->create(['name' => $name]);
        }

        $this->seedEvaluationCriteria();

        $this->teachers = Teacher::factory()
            ->count(12)
            ->sequence(fn ($sequence) => [
                'max_week_hours' => [30, 26, 35, 20, 28, 32, 18, 25, 30, 24, 26, 22][$sequence->index],
                // the school hires a teacher every year to keep up with its growth
                'hired_at' => Carbon::create($this->firstSchoolYear + max(0, $sequence->index - 8), 8, 25)->subYears($sequence->index < 9 ? 1 + $sequence->index % 4 : 0)->toDateString(),
            ])
            ->create();
    }

    /** Grade types for the courses evaluated with grades, skills by level for the courses evaluated by skills */
    private function seedEvaluationCriteria(): void
    {
        $exams = GradeTypeCategory::factory()->create(['name' => 'Exams']);
        $continuousAssessment = GradeTypeCategory::factory()->create(['name' => 'Continuous assessment']);

        $this->gradeTypes = [
            GradeType::factory()->create(['name' => 'Midterm Exam', 'total' => 20, 'grade_type_category_id' => $exams->id]),
            GradeType::factory()->create(['name' => 'Class Participation', 'total' => 20, 'grade_type_category_id' => $continuousAssessment->id]),
            GradeType::factory()->create(['name' => 'Homework', 'total' => 20, 'grade_type_category_id' => $continuousAssessment->id]),
            GradeType::factory()->create(['name' => 'Final Exam', 'total' => 20, 'grade_type_category_id' => $exams->id]),
        ];

        $grades = EvaluationType::findOrFail(1);
        foreach ($this->gradeTypes as $order => $gradeType) {
            $grades->gradeTypes()->attach($gradeType->id, ['order' => $order + 1]);
        }

        $skillTypes = [
            SkillType::factory()->create(['shortname' => 'CO', 'name' => 'Oral Comprehension']),
            SkillType::factory()->create(['shortname' => 'CE', 'name' => 'Written Comprehension']),
            SkillType::factory()->create(['shortname' => 'PO', 'name' => 'Oral Production']),
            SkillType::factory()->create(['shortname' => 'PE', 'name' => 'Written Production']),
        ];

        $order = 0;
        foreach ($this->levels as $level) {
            $evaluationType = EvaluationType::factory()->create(['name' => 'Skills '.$level->name]);
            $this->evaluationTypeIds[$level->id] = $evaluationType->id;

            foreach ($skillTypes as $skillType) {
                foreach (self::SKILLS[$level->reference][$skillType->shortname] as $name) {
                    $skill = Skill::factory()->create([
                        'name' => $name,
                        'skill_type_id' => $skillType->id,
                        'level_id' => $level->id,
                        'default_weight' => 1,
                        'order' => ++$order,
                    ]);

                    $this->skillIds[$level->id][] = $skill->id;
                    $evaluationType->skills()->attach($skill->id, ['order' => count($this->skillIds[$level->id])]);
                }
            }
        }
    }

    /**
     * The school years from the oldest one, and their terms up to the one after the current term.
     * Periods are created in chronological order: the reports compare a period with the ones of lower id.
     */
    private function seedPeriods(): void
    {
        $today = now()->startOfDay();

        for ($schoolYear = $this->firstSchoolYear; ; $schoolYear++) {
            $year = Year::factory()->create(['name' => $schoolYear.'-'.($schoolYear + 1)]);

            foreach (self::TERMS as $order => $term) {
                $calendarYear = $term['first_month'] >= 9 ? $schoolYear : $schoolYear + 1;
                $start = Carbon::create($calendarYear, $term['first_month'], 1);
                $end = Carbon::create($calendarYear, $term['last_month'], 1)->endOfMonth()->startOfDay();
                $state = $end->lt($today) ? 'past' : ($start->lte($today) ? 'current' : 'upcoming');

                // classes start on a Monday after the first days of the term and end on a Saturday before its last days
                $courseStart = $start->copy()->addDays(4);
                $courseStart = $courseStart->isMonday() ? $courseStart : $courseStart->next(Carbon::MONDAY);
                $courseEnd = $end->copy()->subDays(10);
                $courseEnd = $courseEnd->isSaturday() ? $courseEnd : $courseEnd->previous(Carbon::SATURDAY);

                $index = count($this->periods);
                $this->periods[] = [
                    'model' => Period::factory()->create([
                        'name' => $term['name'].' '.$calendarYear,
                        'start' => $start->toDateString(),
                        'end' => $end->toDateString(),
                        'year_id' => $year->id,
                        'order' => $order + 1,
                    ]),
                    'index' => $index,
                    'term' => $term['name'],
                    'school_year' => $schoolYear - $this->firstSchoolYear,
                    'state' => $state,
                    // the school grows every term, with ups and downs
                    'demand' => $term['demand'] * (1 + 0.045 * $index + fake()->randomFloat(3, -0.05, 0.05)),
                    'course_start' => $courseStart,
                    'course_end' => $courseEnd,
                ];

                if ($state === 'upcoming') {
                    return;
                }
            }
        }
    }

    /**
     * Who enrolls in the period, at which level and rhythm; then the groups (courses) made with them.
     *
     * @param  array{model: Period, index: int, term: string, school_year: int, state: string, demand: float, course_start: Carbon, course_end: Carbon}  $period
     */
    private function seedCourses(array $period): void
    {
        $isSummer = $period['term'] === 'Summer';
        $target = (int) round(self::BASE_DEMAND * $period['demand'] * ($period['state'] === 'upcoming' ? 0.5 : 1));

        $returning = [];
        foreach ($this->students as $key => $student) {
            $hasFinished = $student['passed'] && $student['level'] === count($this->levels) - 1;
            if ($key === $this->demoStudentKey || $student['last_period'] === null || $hasFinished) {
                continue;
            }

            if (fake()->randomFloat(3, 0, 1) < $this->returnProbability($period, $student['last_period'])) {
                $returning[] = $key;
            }
        }
        $returning = array_slice(fake()->shuffleArray($returning), 0, (int) ceil($target * 0.85));

        // the demo student starts with the Fall term of the second school year, at the first level, and attends every term but Summer
        if ($this->demoStudentKey === null && $period['school_year'] === 1) {
            $this->demoStudentKey = $this->newStudent($period, 0, 'Evening', ability: 14, assiduity: 0.96);
        }

        if ($this->demoStudentKey !== null && ! $isSummer) {
            $returning[] = $this->demoStudentKey;
        }

        $participants = [];
        foreach ($returning as $key) {
            $student = &$this->students[$key];
            if ($student['passed']) {
                $student['level']++;
                $student['passed'] = false;
            }

            if ($key !== $this->demoStudentKey && fake()->boolean(12)) {
                $student['rhythm'] = $this->randomRhythm($period);
            }

            $participants[$key] = $isSummer ? 'Intensive' : $student['rhythm'];
            unset($student);
        }

        $newStudentsCount = max($target - count($participants), (int) round($target * 0.15));
        for ($i = 0; $i < $newStudentsCount; $i++) {
            $key = $this->newStudent($period, $this->weightedRandom(self::NEW_STUDENT_LEVEL_WEIGHTS), $this->randomRhythm($period));
            $participants[$key] = $isSummer ? 'Intensive' : $this->students[$key]['rhythm'];
        }

        // the sub-levels of a CEFR level study together when one of them has few students, and in Summer
        $studentsByLevel = array_count_values(array_map(fn (int $key) => $this->students[$key]['level'], array_keys($participants)));
        $smallReferences = [];
        foreach ($studentsByLevel as $levelIndex => $count) {
            if ($isSummer || $count < self::MINIMUM_GROUP_SIZE) {
                $smallReferences[$this->levels[$levelIndex]->reference] = true;
            }
        }

        $byLevel = [];
        foreach ($participants as $key => $rhythm) {
            $level = $this->levels[$this->students[$key]['level']];
            $byLevel[isset($smallReferences[$level->reference]) ? $level->reference : $level->name][$key] = $rhythm;
        }
        uksort($byLevel, fn (string $a, string $b) => strcmp($a, $b));

        $this->teacherSlots[$period['index']] = [];
        $this->roomSlots[$period['index']] = [];

        foreach ($byLevel as $members) {
            foreach ($this->makeGroups($members) as $group) {
                // the course has the level of most of its students
                $levels = array_count_values(array_map(fn (int $key) => $this->students[$key]['level'], $group['members']));
                ksort($levels);
                $level = $this->levels[array_search(max($levels), $levels, true)];
                $course = $this->createCourse($period, $level, $group['rhythm'], $group['suffix'], in_array($this->demoStudentKey, $group['members'], true));

                foreach ($group['members'] as $key) {
                    $this->enroll($period, $course, $level, $key);
                }
            }
        }

        if (! $isSummer && $period['state'] !== 'upcoming') {
            $this->createExternalCourses($period);
        }
    }

    /**
     * @param  array{index: int, term: string, state: string}  $period
     */
    private function returnProbability(array $period, int $lastPeriod): float
    {
        $gap = $period['index'] - $lastPeriod;
        $afterSummer = $period['term'] === 'Fall' && $gap === 2;

        $probability = match (true) {
            $period['term'] === 'Summer' => $gap === 1 ? 0.15 : 0,
            $gap === 1 => 0.62,
            $afterSummer => 0.58,
            $gap <= 4 => 0.06,
            default => 0,
        };

        // enrollment for the next period has just opened
        return $period['state'] === 'upcoming' ? $probability * 0.7 : $probability;
    }

    /**
     * @param  array{index: int, school_year: int, course_start: Carbon}  $period
     */
    private function newStudent(array $period, int $level, string $rhythm, ?float $ability = null, ?float $assiduity = null): int
    {
        $this->students[] = [
            'level' => $level,
            'rhythm' => $rhythm,
            'ability' => $ability ?? max(4, min(19, $this->gaussian(13, 3))),
            'assiduity' => $assiduity ?? (fake()->boolean(10) ? fake()->randomFloat(2, 0.55, 0.75) : fake()->randomFloat(2, 0.8, 0.98)),
            'gender' => fake()->randomElement([1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 2, null]),
            'birthdate' => $period['course_start']->copy()->subYears(fake()->randomElement([16, 18, 20, 22, 25, 28, 30, 35, 40, 45, 55, 65]))->subDays(fake()->numberBetween(0, 1500))->toDateString(),
            'last_period' => null,
            'passed' => false,
            'enrollments' => 0,
            'since' => null,
        ];

        return array_key_last($this->students);
    }

    /**
     * @param  array{school_year: int}  $period
     */
    private function randomRhythm(array $period): string
    {
        $weights = array_map(fn (array $rhythm) => $rhythm['weight'], self::RHYTHMS);
        $weights['Remote'] += 5 * $period['school_year'];

        return array_keys($weights)[$this->weightedRandom(array_values($weights))];
    }

    /**
     * Split the students of a level in groups of a rhythm, following their preferences as far as possible.
     *
     * @param  array<int, string>  $members  rhythm by student key
     * @return list<array{rhythm: string, suffix: string, members: list<int>}>
     */
    private function makeGroups(array $members): array
    {
        $popularity = array_count_values($members);
        arsort($popularity);

        // a rhythm opens groups when enough students ask for it; the other students join the smallest groups
        $rhythms = [];
        foreach ($popularity as $rhythm => $count) {
            if ($count >= self::MINIMUM_GROUP_SIZE || $rhythms === []) {
                array_push($rhythms, ...array_fill(0, (int) ceil($count / self::GROUP_SIZE), $rhythm));
            }
        }

        $groups = array_map(fn (string $rhythm) => ['rhythm' => $rhythm, 'members' => []], $rhythms);
        foreach ($members as $key => $rhythm) {
            $candidates = array_filter($groups, fn (array $group) => $group['rhythm'] === $rhythm && count($group['members']) < self::SPOTS);
            if ($candidates === []) {
                $candidates = $groups;
            }

            uasort($candidates, fn (array $a, array $b) => count($a['members']) <=> count($b['members']));
            $groups[array_key_first($candidates)]['members'][] = $key;
        }

        // too small groups join the smallest other group of the level
        foreach (array_keys($groups) as $index) {
            if (count($groups) > 1 && count($groups[$index]['members']) < self::MINIMUM_GROUP_SIZE - 1) {
                $orphans = $groups[$index]['members'];
                unset($groups[$index]);
                $smallest = collect($groups)->sortBy(fn (array $group) => count($group['members']))->keys()->first();
                array_push($groups[$smallest]['members'], ...$orphans);
            }
        }

        $groupsByRhythm = [];

        return array_map(function (array $group) use (&$groupsByRhythm) {
            $groupsByRhythm[$group['rhythm']] = ($groupsByRhythm[$group['rhythm']] ?? 0) + 1;
            $group['suffix'] = $groupsByRhythm[$group['rhythm']] > 1 ? ' (group '.chr(64 + $groupsByRhythm[$group['rhythm']]).')' : '';

            return $group;
        }, array_values($groups));
    }

    /**
     * Create a course and its weekly schedule, which creates its sessions. The schedule, teacher and room are chosen
     * so that teachers and rooms are never booked twice at the same time, and teachers keep within their hours.
     *
     * @param  array{model: Period, index: int, term: string, school_year: int, state: string, course_start: Carbon, course_end: Carbon}  $period
     */
    private function createCourse(array $period, Level $level, string $rhythmName, string $suffix, bool $hasDemoStudent): Course
    {
        $rhythm = self::RHYTHMS[$rhythmName];
        $isRemote = $rhythm['remote_hours'] > 0;

        [$schedule, $teacher] = $this->findTeacher($period, $rhythm['schedules'], $hasDemoStudent && $period['state'] !== 'past');
        $room = $isRemote ? $this->onlineRoom : $this->findRoom($period, $schedule);

        $weeks = (int) floor($period['course_start']->diffInDays($period['course_end']) / 7) + 1;
        $volume = (int) round(collect($schedule)->sum(fn (array $slot) => $this->sessionsCount($period, $slot[0]) * $this->hoursBetween($slot[1], $slot[2])));
        $remoteVolume = $rhythm['remote_hours'] * $weeks;
        $price = 5 * round(($volume + $remoteVolume) * $rhythm['hourly_price'] * (1 + 0.03 * $period['school_year']) / 5);

        $course = Course::factory()->create([
            'name' => 'French '.$level->name.($period['term'] === 'Summer' ? ' Summer ' : ' ').$rhythmName.$suffix,
            'campus_id' => 1,
            'rhythm_id' => $this->rhythms[$rhythmName]->id,
            'level_id' => $level->id,
            'volume' => $volume,
            'remote_volume' => $remoteVolume ?: null,
            'price' => $price,
            'start_date' => $period['course_start']->toDateString(),
            'end_date' => $period['course_end']->toDateString(),
            'room_id' => $room->id,
            'teacher_id' => $teacher->id,
            'period_id' => $period['model']->id,
            'spots' => self::SPOTS,
            'color' => self::LEVEL_COLORS[$level->reference],
            'evaluation_type_id' => $this->isEvaluatedBySkills($level) ? $this->evaluationTypeIds[$level->id] : 1,
            'created_at' => $period['course_start']->copy()->subDays(60),
            'updated_at' => $period['course_start']->copy()->subDays(60),
        ]);

        $course->books()->attach($this->books[$level->reference]->id);

        $this->schedule($course, $schedule);

        $this->courses[$course->id] = [
            'period' => $period['index'],
            'teacher_id' => $teacher->id,
            'index' => count(array_filter($this->courses, fn (array $known) => $known['period'] === $period['index'])),
        ];

        return $course;
    }

    /**
     * Courses given for partners: they only record the number of participants.
     *
     * @param  array{model: Period, index: int, term: string, school_year: int, state: string, course_start: Carbon, course_end: Carbon}  $period
     */
    private function createExternalCourses(array $period): void
    {
        $schedules = [[[5, '09:00', '12:00']], [[5, '13:30', '16:30']], [[2, '12:00', '13:30'], [4, '12:00', '13:30']]];

        foreach ($this->partners as $index => $partner) {
            $since = array_values(self::PARTNERS)[$index];
            if ($period['school_year'] < $since) {
                continue;
            }

            // the oldest partner orders a second course from the third school year
            $coursesCount = $index === 0 && $period['school_year'] >= 2 ? 2 : 1;

            for ($i = 0; $i < $coursesCount; $i++) {
                [$schedule, $teacher] = $this->findTeacher($period, $schedules);
                $level = $this->levels[fake()->randomElement([0, 2, 4, 4, 6])];
                $headCount = fake()->numberBetween(6, 14);
                $volume = (int) round(collect($schedule)->sum(fn (array $slot) => $this->sessionsCount($period, $slot[0]) * $this->hoursBetween($slot[1], $slot[2])));

                $course = Course::factory()->create([
                    'name' => 'French '.$level->name.' for '.$partner->name.($i > 0 ? ' (group B)' : ''),
                    'campus_id' => 2,
                    'rhythm_id' => $this->rhythms['Extensive']->id,
                    'level_id' => $level->id,
                    'volume' => $volume,
                    'price' => 0,
                    'hourly_price' => 45,
                    'start_date' => $period['course_start']->toDateString(),
                    'end_date' => $period['course_end']->toDateString(),
                    'room_id' => $this->partnerRoom->id,
                    'teacher_id' => $teacher->id,
                    'period_id' => $period['model']->id,
                    'partner_id' => $partner->id,
                    'spots' => 15,
                    'head_count' => $headCount,
                    'new_students' => $period['school_year'] === $since && $period['term'] === 'Fall' ? $headCount : (int) round($headCount * fake()->randomFloat(2, 0.2, 0.6)),
                    'exempt_attendance' => true,
                    'color' => '#64748b',
                ]);

                $this->schedule($course, $schedule);
            }
        }
    }

    /**
     * @param  list<array{int, string, string}>  $schedule
     */
    private function schedule(Course $course, array $schedule): void
    {
        foreach ($schedule as [$day, $start, $end]) {
            CourseTime::factory()->create(['course_id' => $course->id, 'day' => $day, 'start' => $start, 'end' => $end]);
        }
    }

    /**
     * The first schedule option and teacher (hired, available and with enough hours left) that fit, trying the teachers
     * in turn so that the courses are spread among them. The demo teacher is tried first for the demo student's course.
     *
     * @param  array{index: int, model: Period}  $period
     * @param  list<list<array{int, string, string}>>  $schedules
     * @return array{list<array{int, string, string}>, Teacher}
     */
    private function findTeacher(array $period, array $schedules, bool $preferDemoTeacher = false): array
    {
        $busy = &$this->teacherSlots[$period['index']];
        $teachers = $this->teachers->filter(fn (Teacher $teacher) => substr($teacher->hired_at, 0, 10) <= $period['model']->start->toDateString())->values();
        $offset = count($busy) % $teachers->count();
        $candidates = $preferDemoTeacher ? $teachers : $teachers->slice($offset)->concat($teachers->slice(0, $offset));

        foreach ($schedules as $schedule) {
            $hours = collect($schedule)->sum(fn (array $slot) => $this->hoursBetween($slot[1], $slot[2]));

            foreach ($candidates as $teacher) {
                $teacherSlots = $busy[$teacher->id] ?? [];
                $teacherHours = collect($teacherSlots)->sum(fn (array $slot) => $this->hoursBetween($slot[1], $slot[2]));

                if ($teacherHours + $hours <= $teacher->max_week_hours && $this->isFree($teacherSlots, $schedule)) {
                    $busy[$teacher->id] = [...$teacherSlots, ...$schedule];

                    return [$schedule, $teacher];
                }
            }
        }

        // every teacher is busy: the least busy one takes an extra course
        $teacher = $candidates->sortBy(fn (Teacher $teacher) => count($busy[$teacher->id] ?? []))->first();
        $busy[$teacher->id] = [...($busy[$teacher->id] ?? []), ...$schedules[0]];

        return [$schedules[0], $teacher];
    }

    /**
     * @param  array{index: int}  $period
     * @param  list<array{int, string, string}>  $schedule
     */
    private function findRoom(array $period, array $schedule): Room
    {
        $busy = &$this->roomSlots[$period['index']];

        foreach ($this->classrooms as $room) {
            if ($this->isFree($busy[$room->id] ?? [], $schedule)) {
                $busy[$room->id] = [...($busy[$room->id] ?? []), ...$schedule];

                return $room;
            }
        }

        return $this->classrooms[0];
    }

    /**
     * @param  list<array{int, string, string}>  $busySlots
     * @param  list<array{int, string, string}>  $schedule
     */
    private function isFree(array $busySlots, array $schedule): bool
    {
        foreach ($schedule as [$day, $start, $end]) {
            foreach ($busySlots as [$busyDay, $busyStart, $busyEnd]) {
                if ($day === $busyDay && $start < $busyEnd && $busyStart < $end) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Record the enrollment of a student, with its status and, for past periods, the student's grades or skills and result.
     *
     * @param  array{index: int, state: string, course_start: Carbon}  $period
     */
    private function enroll(array $period, Course $course, Level $level, int $key): void
    {
        $student = &$this->students[$key];
        $isDemoStudent = $key === $this->demoStudentKey;
        $student['enrollments']++;

        $status = match ($period['state']) {
            'past' => $isDemoStudent ? self::STATUS_PAID : $this->weightedRandom([self::STATUS_PENDING => 1, self::STATUS_PAID => 90, self::STATUS_CANCELED => 7, self::STATUS_REFUNDED => 2]),
            'current' => $isDemoStudent ? self::STATUS_PAID : $this->weightedRandom([self::STATUS_PENDING => 17, self::STATUS_PAID => 78, self::STATUS_CANCELED => 5]),
            default => $isDemoStudent ? self::STATUS_PENDING : $this->weightedRandom([self::STATUS_PENDING => 65, self::STATUS_PAID => 35]),
        };

        $createdAt = $period['state'] === 'upcoming'
            ? now()->subDays(fake()->numberBetween(0, 25))->setTime(fake()->numberBetween(9, 18), fake()->numberBetween(0, 59))
            : $period['course_start']->copy()->subDays(fake()->numberBetween(2, 45))->setTime(fake()->numberBetween(9, 18), fake()->numberBetween(0, 59));
        $student['since'] ??= $createdAt;

        $enrollment = [
            'student' => $key,
            'course' => $course->id,
            'period' => $period['index'],
            'status' => $status,
            'created_at' => $createdAt,
            'result' => null,
            'grades' => [],
            'skills' => [],
        ];

        $isActive = in_array($status, [self::STATUS_PENDING, self::STATUS_PAID], true);

        if ($isActive && $period['state'] !== 'upcoming') {
            // the demo student fails once, at the first B1 level, then passes it
            $failsOnPurpose = $isDemoStudent && $student['enrollments'] === 5;
            $ability = $failsOnPurpose ? 7.0 : $student['ability'];
            $isPast = $period['state'] === 'past';

            if ($this->isEvaluatedBySkills($level)) {
                foreach ($this->skillIds[$level->id] as $skillId) {
                    if ($isPast || fake()->boolean(40)) {
                        $acquired = max(0.05, min(0.95, ($ability - 7) / 9));
                        $enrollment['skills'][$skillId] = fake()->randomFloat(3, 0, 1) < $acquired ? 3 : (fake()->boolean(75) ? 2 : 1);
                    }
                }

                $score = collect($enrollment['skills'])->avg(fn (int $scale) => [1 => 0, 2 => 0.4, 3 => 1][$scale]) ?? 0;
                $result = $score >= 0.6 ? self::RESULT_PASS : ($score >= 0.45 ? self::RESULT_SEE_DIRECTION : self::RESULT_FAIL);
            } else {
                // the current period has its midterm grades
                foreach ($isPast ? $this->gradeTypes : array_slice($this->gradeTypes, 0, 2) as $gradeType) {
                    $enrollment['grades'][$gradeType->id] = max(0, min(20, round(2 * $this->gaussian($ability, 2)) / 2));
                }

                $average = array_sum($enrollment['grades']) / count($enrollment['grades']);
                $result = $average >= 10 ? self::RESULT_PASS : ($average >= 8.5 ? self::RESULT_SEE_DIRECTION : self::RESULT_FAIL);
            }

            if ($failsOnPurpose) {
                $result = self::RESULT_FAIL;
            }

            $student['last_period'] = $period['index'];

            if ($isPast) {
                $enrollment['result'] = $result;
                $student['passed'] = $result === self::RESULT_PASS;
            } else {
                // for the next period, the students enroll at the level they are expected to reach
                $student['passed'] = $student['ability'] >= 10;
            }
        }

        $this->enrollments[] = $enrollment;
        unset($student);
    }

    /**
     * @return array<int, int> student id by student key
     */
    private function seedStudents(): array
    {
        $students = Student::factory()
            ->count(count($this->students))
            ->sequence(...array_map(fn (array $student) => [
                'id' => User::factory()->state([
                    'firstname' => fake()->firstName(match ($student['gender']) {
                        1 => 'female',
                        2 => 'male',
                        default => null,
                    }),
                    'created_at' => $student['since'],
                    'updated_at' => $student['since'],
                ]),
                'gender_id' => $student['gender'],
                'birthdate' => $student['birthdate'],
                'created_at' => $student['since'],
                'updated_at' => $student['since'],
            ], $this->students))
            ->create();

        return $students->modelKeys();
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array<int, int> enrollment id by enrollment index
     */
    private function seedEnrollments(array $studentIds): array
    {
        $rows = array_map(fn (array $enrollment) => [
            'student_id' => $studentIds[$enrollment['student']],
            'course_id' => $enrollment['course'],
            'status_id' => $enrollment['status'],
            'responsible_id' => fake()->boolean(80) ? $this->secretary->id : $this->admin->id,
            'created_at' => $enrollment['created_at'],
            'updated_at' => $enrollment['created_at'],
        ], $this->enrollments);

        $this->insert(Enrollment::query(), $rows);

        $ids = Enrollment::query()->toBase()->get(['id', 'student_id', 'course_id'])
            ->mapWithKeys(fn (object $enrollment) => [$enrollment->course_id.'-'.$enrollment->student_id => $enrollment->id]);

        return array_map(fn (array $row) => $ids[$row['course_id'].'-'.$row['student_id']], $rows);
    }

    /**
     * @param  array<int, int>  $enrollmentIds
     */
    private function seedEvaluations(array $enrollmentIds): void
    {
        $grades = [];
        $skillEvaluations = [];
        $results = [];

        foreach ($this->enrollments as $index => $enrollment) {
            $period = $this->periods[$enrollment['period']];
            $evaluatedAt = $period['state'] === 'past' ? $period['course_end'] : $period['course_start']->copy()->addWeeks(6);

            foreach ($enrollment['grades'] as $gradeTypeId => $grade) {
                $grades[] = ['grade_type_id' => $gradeTypeId, 'enrollment_id' => $enrollmentIds[$index], 'grade' => $grade, 'created_at' => $evaluatedAt, 'updated_at' => $evaluatedAt];
            }

            foreach ($enrollment['skills'] as $skillId => $scale) {
                $skillEvaluations[] = ['enrollment_id' => $enrollmentIds[$index], 'skill_id' => $skillId, 'skill_scale_id' => $scale, 'created_at' => $evaluatedAt, 'updated_at' => $evaluatedAt];
            }

            if ($enrollment['result'] !== null) {
                $results[] = ['enrollment_id' => $enrollmentIds[$index], 'result_type_id' => $enrollment['result'], 'created_at' => $evaluatedAt, 'updated_at' => $evaluatedAt];
            }
        }

        $this->insert(Grade::query(), $grades);
        $this->insert(SkillEvaluation::query(), $skillEvaluations);
        $this->insert(Result::query(), $results);
    }

    /**
     * Attendance of the active enrollments for the past sessions. In the current period, the sessions of the last days
     * of one course out of three are still waiting for their attendance.
     *
     * @param  array<int, int>  $studentIds
     */
    private function seedAttendance(array $studentIds): void
    {
        $now = now()->toDateTimeString();
        $pendingFrom = now()->subDays(6)->toDateTimeString();

        $studentsByCourse = [];
        foreach ($this->enrollments as $enrollment) {
            if (in_array($enrollment['status'], [self::STATUS_PENDING, self::STATUS_PAID], true)) {
                $studentsByCourse[$enrollment['course']][] = $enrollment['student'];
            }
        }

        $rows = [];
        $sessions = Event::query()->toBase()->whereIn('course_id', array_keys($this->courses))->where('start', '<', $now)->orderBy('start')->get(['id', 'course_id', 'start']);

        foreach ($sessions as $session) {
            $course = $this->courses[$session->course_id];
            if ($this->periods[$course['period']]['state'] === 'current' && $course['index'] % 3 === 0 && $session->start >= $pendingFrom) {
                continue;
            }

            foreach ($studentsByCourse[$session->course_id] ?? [] as $key) {
                $assiduity = $this->students[$key]['assiduity'];
                $draw = fake()->randomFloat(3, 0, 1);

                $rows[] = [
                    'student_id' => $studentIds[$key],
                    'event_id' => $session->id,
                    'attendance_type_id' => match (true) {
                        $draw < $assiduity => self::ATTENDANCE_PRESENT,
                        $draw < $assiduity + 0.04 => self::ATTENDANCE_PARTIAL,
                        $draw < $assiduity + 0.04 + (1 - $assiduity) * 0.4 => self::ATTENDANCE_EXCUSED,
                        default => self::ATTENDANCE_ABSENT,
                    },
                    'created_at' => $session->start,
                    'updated_at' => $session->start,
                ];
            }
        }

        $this->insert(Attendance::query(), $rows);
    }

    /**
     * Holidays and vacations between terms, and sick or special leaves during the terms, when another teacher takes
     * over the sessions. One teacher also has an upcoming leave: their sessions wait for a substitute.
     */
    private function seedLeaves(): void
    {
        $leaves = [];
        $addLeave = function (int $teacherId, Carbon $date, int $type) use (&$leaves): bool {
            $key = $teacherId.'-'.$date->toDateString();
            if ($date->isWeekend() || isset($leaves[$key])) {
                return false;
            }

            $leaves[$key] = ['teacher_id' => $teacherId, 'date' => $date->toDateString(), 'leave_type_id' => $type];

            return true;
        };

        $lastPeriod = end($this->periods);
        $teachersInSummer = [];
        foreach ($this->courses as $course) {
            if ($this->periods[$course['period']]['term'] === 'Summer') {
                $teachersInSummer[$course['period']][$course['teacher_id']] = true;
            }
        }

        foreach ($this->periods as $period) {
            $start = $period['model']->start;

            if ($period['term'] === 'Fall' && $start->lt($lastPeriod['model']->end)) {
                foreach ($this->teachers as $teacher) {
                    for ($date = $start->copy()->setDate($start->year, 12, 22); $date->lte($start->copy()->setDate($start->year + 1, 1, 2)); $date->addDay()) {
                        $addLeave($teacher->id, $date, $date->format('m-d') === '12-25' || $date->format('m-d') === '01-01' ? 1 : 2);
                    }
                }
            }

            if ($period['term'] === 'Summer' && $period['state'] === 'past') {
                foreach ($this->teachers as $teacher) {
                    $from = $start->copy()->setDate($start->year, 8, isset($teachersInSummer[$period['index']][$teacher->id]) ? 17 : 3);
                    for ($date = $from->copy(); $date->lte($from->copy()->addDays(11)); $date->addDay()) {
                        $addLeave($teacher->id, $date, 2);
                    }
                }
            }
        }

        // sick and special leaves during the terms, until yesterday
        $sessionsByDay = Event::query()->toBase()->whereNotNull('teacher_id')->where('start', '<', now()->startOfDay()->toDateTimeString())->get(['id', 'teacher_id', 'start'])
            ->groupBy(fn (object $session) => substr($session->start, 0, 10));
        $substitutions = [];

        foreach ($this->periods as $period) {
            if ($period['state'] === 'upcoming') {
                continue;
            }

            $lastDay = $period['course_end']->min(now()->subDay());
            $days = (int) $period['course_start']->diffInDays($lastDay);
            if ($days < 7) {
                continue;
            }

            foreach ($this->teachers as $teacher) {
                if (fake()->boolean(35)) {
                    $first = $period['course_start']->copy()->addDays(fake()->numberBetween(0, $days - 3));
                    $length = fake()->numberBetween(1, 3);
                    for ($date = $first->copy(); $date->lt($first->copy()->addDays($length)); $date->addDay()) {
                        if ($addLeave($teacher->id, $date, 5)) {
                            $substitutions[] = [$teacher->id, $date->toDateString()];
                        }
                    }
                }

                if (fake()->boolean(15)) {
                    $date = $period['course_start']->copy()->addDays(fake()->numberBetween(0, $days));
                    if ($addLeave($teacher->id, $date, fake()->randomElement([3, 4]))) {
                        $substitutions[] = [$teacher->id, $date->toDateString()];
                    }
                }
            }
        }

        $now = now();
        $this->insert(Leave::query(), array_map(fn (array $leave) => [...$leave, 'created_at' => $now, 'updated_at' => $now], array_values($leaves)));

        $substitutes = [];
        foreach ($substitutions as [$teacherId, $date]) {
            $sessionsOfTheDay = $sessionsByDay->get($date, collect());
            $sessionIds = $sessionsOfTheDay->where('teacher_id', $teacherId)->pluck('id');
            if ($sessionIds->isEmpty()) {
                continue;
            }

            // a substitute teaches no other session that day
            $busyTeachers = $sessionsOfTheDay->pluck('teacher_id')->merge($substitutes[$date] ?? [])->unique();
            $substitute = $this->teachers->first(fn (Teacher $teacher) => ! $busyTeachers->contains($teacher->id) && ! isset($leaves[$teacher->id.'-'.$date]));
            $substitutes[$date][] = $substitute?->id;

            Event::whereKey($sessionIds)->update(['teacher_id' => $substitute?->id]);
        }

        // an upcoming leave, saved like any other so that the sessions of that day wait for a substitute
        $current = collect($this->periods)->firstWhere('state', 'current');
        $upcomingLeave = now()->addWeek()->startOfWeek()->addDay();
        if ($current && $upcomingLeave->lte($current['course_end']) && ! isset($leaves[$this->teachers[1]->id.'-'.$upcomingLeave->toDateString()])) {
            Leave::create(['teacher_id' => $this->teachers[1]->id, 'date' => $upcomingLeave->toDateString(), 'leave_type_id' => 3]);
        }
    }

    /**
     * Phone numbers, contacts, books, scholarships and comments.
     *
     * @param  array<int, int>  $studentIds
     * @param  array<int, int>  $enrollmentIds
     */
    private function seedStudentDetails(array $studentIds, array $enrollmentIds): void
    {
        $phoneNumbers = [];
        $contacts = [];
        foreach ($this->students as $key => $student) {
            if (fake()->boolean(70)) {
                $phoneNumbers[] = ['phoneable_id' => $studentIds[$key], 'phoneable_type' => Student::class, 'phone_number' => fake()->phoneNumber()];
            }

            $isMinor = $student['since'] && Carbon::parse($student['birthdate'])->diffInYears($student['since']) < 18;
            if ($isMinor || fake()->boolean(5)) {
                $contacts[] = [
                    'student_id' => $studentIds[$key],
                    'firstname' => fake()->firstName(),
                    'lastname' => fake()->lastName(),
                    'email' => fake()->safeEmail(),
                    'idnumber' => fake()->numerify('########'),
                    'address' => fake()->streetAddress(),
                    'relationship_id' => $isMinor ? 1 : 2,
                    'created_at' => $student['since'],
                    'updated_at' => $student['since'],
                ];
            }
        }

        $this->insert(PhoneNumber::query(), $phoneNumbers);
        $this->insert(Contact::query(), $contacts);

        $scholarships = [];
        $books = [];
        $comments = [];
        $scholarshipIds = Scholarship::query()->pluck('id')->all();
        $bookIds = Course::query()->toBase()->join('book_course', 'courses.id', '=', 'book_course.course_id')->pluck('book_course.book_id', 'courses.id');

        foreach ($this->enrollments as $index => $enrollment) {
            $period = $this->periods[$enrollment['period']];

            if ($enrollment['status'] === self::STATUS_PAID && fake()->boolean(4)) {
                $scholarships[] = ['enrollment_id' => $enrollmentIds[$index], 'scholarship_id' => fake()->randomElement($scholarshipIds), 'created_at' => $enrollment['created_at'], 'updated_at' => $enrollment['created_at']];
            }

            if ($period['state'] === 'current' && in_array($enrollment['status'], [self::STATUS_PENDING, self::STATUS_PAID], true) && isset($bookIds[$enrollment['course']]) && fake()->boolean(75)) {
                $books[] = [
                    'student_id' => $studentIds[$enrollment['student']],
                    'book_id' => $bookIds[$enrollment['course']],
                    'status_id' => $enrollment['status'],
                    'code' => fake()->bothify('??##-####-####'),
                    'expiry_date' => $period['model']->start->copy()->addYear()->toDateString(),
                    'created_at' => $enrollment['created_at'],
                    'updated_at' => $enrollment['created_at'],
                ];
            }

            if ($period['state'] !== 'past' && fake()->boolean(4)) {
                $comments[] = [
                    'commentable_id' => $enrollmentIds[$index],
                    'commentable_type' => Enrollment::class,
                    'body' => fake()->randomElement(self::ENROLLMENT_COMMENTS),
                    'action' => fake()->boolean(20),
                    'author_id' => fake()->boolean(70) ? $this->secretary->id : $this->admin->id,
                    'created_at' => $enrollment['created_at'],
                    'updated_at' => $enrollment['created_at'],
                ];
            }
        }

        foreach (fake()->randomElements(array_keys($this->students), 25) as $key) {
            $comments[] = [
                'commentable_id' => $studentIds[$key],
                'commentable_type' => Student::class,
                'body' => fake()->randomElement(self::STUDENT_COMMENTS),
                'action' => false,
                'author_id' => $this->secretary->id,
                'created_at' => $this->students[$key]['since'],
                'updated_at' => $this->students[$key]['since'],
            ];
        }

        $this->insert(DB::table('enrollment_scholarship'), $scholarships);
        $this->insert(DB::table('book_student'), $books);
        $this->insert(Comment::query(), $comments);
    }

    /**
     * The current period is shown by default and enrollments go to the next one, which already has some (the app
     * forgets these settings once the periods have ended). Turn on the features that have sample data.
     */
    private function configureInstitution(): void
    {
        app(Settings::class)->set([
            'first_period' => $this->periods[0]['model']->id,
            'current_period' => collect($this->periods)->firstWhere('state', 'current')['model']->id,
            'default_enrollment_period' => collect($this->periods)->firstWhere('state', 'upcoming')['model']->id,
            'settings.external_courses_enabled' => true,
            'settings.attendance_reports_enabled' => true,
        ]);
    }

    /**
     * The login page of a demo lists one account per role (see the demo_accounts setting). The institution of a
     * multi-tenant demo is named after its tenant.
     */
    private function listDemoAccounts(Teacher $teacher, Student $student): void
    {
        $teacher->user->update(['email' => 'teacher@academico.test', 'password' => self::PASSWORD_HASH, 'locale' => 'en']);
        $student->user->update(['email' => 'student@academico.test', 'password' => self::PASSWORD_HASH, 'locale' => 'en']);

        app(Settings::class)->set(array_filter([
            'demo_accounts' => [
                ['role' => 'Administrator', 'email' => 'admin@academico.test', 'password' => self::PASSWORD],
                ['role' => 'Secretary', 'email' => 'secretary@academico.test', 'password' => self::PASSWORD],
                ['role' => 'Teacher', 'email' => 'teacher@academico.test', 'password' => self::PASSWORD],
                ['role' => 'Student', 'email' => 'student@academico.test', 'password' => self::PASSWORD],
            ],
            'academico.company_name' => Tenant::current()?->name,
        ]));
    }

    private function isEvaluatedBySkills(Level $level): bool
    {
        return array_search($level->name, array_keys(self::LEVELS), true) < self::SKILL_EVALUATED_LEVELS;
    }

    /**
     * @param  array{course_start: Carbon, course_end: Carbon}  $period
     */
    private function sessionsCount(array $period, int $dayOfWeek): int
    {
        $first = $period['course_start']->copy();
        while ($first->dayOfWeek !== $dayOfWeek) {
            $first->addDay();
        }

        return $first->gt($period['course_end']) ? 0 : (int) floor($first->diffInDays($period['course_end']) / 7) + 1;
    }

    private function hoursBetween(string $start, string $end): float
    {
        return Carbon::parse($start)->diffInMinutes(Carbon::parse($end)) / 60;
    }

    /**
     * @param  array<int, int|float>  $weights  weight by value
     */
    private function weightedRandom(array $weights): int
    {
        $draw = fake()->randomFloat(6, 0, array_sum($weights));

        foreach ($weights as $value => $weight) {
            $draw -= $weight;
            if ($draw <= 0) {
                return $value;
            }
        }

        return array_key_last($weights);
    }

    private function gaussian(float $mean, float $deviation): float
    {
        $u = fake()->randomFloat(6, 0.000001, 1);
        $v = fake()->randomFloat(6, 0, 1);

        return $mean + $deviation * sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }

    /**
     * Insert many rows at once: the model events are not needed for past data, and would make seeding slow.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function insert(Builder|QueryBuilder $query, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            $query->insert($chunk);
        }
    }
}
