<?php

use App\Access\Role;
use App\Models\User;
use App\Modules\ExamSettings\Database\Seeders\StudyPlanSeeder;
use App\Modules\ExamSettings\Domain\EnvelopeForm;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\ListItem;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use App\Platform\Access\RoleAssignment;
use App\Platform\Audit\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The ExamSettings module through HTTP: the simple lists with their ticks,
| and the study plan with subjects shared between specialties.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->withTwoFactor()->create();
    RoleAssignment::query()->forceCreate(['user_id' => $this->admin->id, 'role' => Role::Administrator->value]);
    $this->admin = $this->admin->refresh();
});

it('is only for those who manage exam settings', function (string $method, string $url) {
    $this->actingAs(User::factory()->withTwoFactor()->create())->call($method, $url)->assertForbidden();
})->with([
    ['GET', '/exam-settings/study-plan'],
    ['GET', '/exam-settings/envelopes'],
    ['POST', '/exam-settings/branches'],
    ['GET', '/exam-settings/lists/schools'],
    ['POST', '/exam-settings/lists/schools'],
]);

it('adds, renames, ticks and deletes the entries of each list', function (string $list) {
    $url = "/exam-settings/lists/{$list}";
    $this->actingAs($this->admin)->post($url, ['name' => 'الأول'])->assertSessionHasNoErrors();
    $this->post($url, ['name' => 'الثاني'])->assertSessionHasNoErrors();
    [$first, $second] = ListItem::query()->orderBy('id')->get()->all();

    $this->put("{$url}/{$first->uuid}", ['name' => 'الدور الأول'])->assertSessionHasNoErrors();
    // More than one may be ticked.
    $this->put("{$url}/{$first->uuid}/selection", ['selected' => true]);
    $this->put("{$url}/{$second->uuid}/selection", ['selected' => true]);

    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->component('modules/exam-settings/pages/list')
        ->where('items.0', ['uuid' => $first->uuid, 'name' => 'الدور الأول', 'selected' => true])
        ->where('items.1.selected', true));

    $this->put("{$url}/{$second->uuid}/selection", ['selected' => false]);
    expect($second->refresh()->is_selected)->toBeFalse();

    $this->delete("{$url}/{$first->uuid}")->assertSessionHasNoErrors();
    expect(ListItem::query()->pluck('name')->all())->toBe(['الثاني'])
        ->and(AuditEvent::query()->where('action', 'exam_settings.deleted')->count())->toBe(1);
})->with(['academic-years', 'exam-sessions', 'exam-centers', 'center-numbers', 'schools']);

it('refuses empty and repeated names, but only within one list', function () {
    $this->actingAs($this->admin)->post('/exam-settings/lists/schools', ['name' => '1']);

    $this->post('/exam-settings/lists/schools', ['name' => '1'])->assertSessionHasErrors('name');
    $this->post('/exam-settings/lists/schools', ['name' => '  '])->assertSessionHasErrors('name');
    $this->post('/exam-settings/lists/center-numbers', ['name' => '1'])->assertSessionHasNoErrors();
});

it('keeps each entry to its own list and knows only its lists', function () {
    $school = ListItem::query()->forceCreate(['list' => 'schools', 'name' => 'مدرسة']);

    $this->actingAs($this->admin)->delete("/exam-settings/lists/exam-centers/{$school->uuid}")->assertNotFound();
    $this->get('/exam-settings/lists/unknown')->assertNotFound();
});

it('holds the official plan: 6 branches, 13 specialties, 8 subjects each', function () {
    $this->seed(StudyPlanSeeder::class);
    $this->seed(StudyPlanSeeder::class);

    expect(Branch::query()->count())->toBe(6)
        ->and(Specialty::query()->count())->toBe(13)
        ->and(Specialty::query()->withCount('subjects')->get()->pluck('subjects_count')->unique()->all())->toBe([8])
        ->and(Subject::query()->where('name', 'اللغة العربية')->firstOrFail()->specialties()->count())->toBe(13)
        ->and(Subject::query()->where('name', 'الاقتصاد الكلي')->firstOrFail()->specialties()->count())->toBe(2);

    $this->actingAs($this->admin)->get('/exam-settings/study-plan')->assertInertia(fn (Assert $page) => $page
        ->component('modules/exam-settings/pages/study-plan')
        ->has('branches', 6)
        ->has('specialties', 13));
});

it('keeps common subjects for everyone and English by branch', function () {
    $this->seed(StudyPlanSeeder::class);

    expect(Subject::query()->where('is_common', true)->orderBy('id')->pluck('name')->all())->toBe(['التربية الإسلامية', 'اللغة العربية'])
        ->and(Subject::query()->where('name', 'like', 'اللغة الإنكليزية%')->withCount('specialties')->orderBy('id')->pluck('specialties_count', 'name')->all())->toBe([
            'اللغة الإنكليزية' => 5,
            'اللغة الإنكليزية - زراعي' => 1,
            'اللغة الإنكليزية - فنون' => 2,
            'اللغة الإنكليزية - سياحة' => 3,
            'اللغة الإنكليزية والمراسلات التجارية' => 2,
        ]);

    // A common subject needs no specialties; any other does.
    $this->actingAs($this->admin)->post('/exam-settings/subjects', ['name' => 'مشتركة', 'is_common' => '1'])->assertSessionHasNoErrors();
    $subject = Subject::query()->where('name', 'مشتركة')->sole();
    expect($subject->is_common)->toBeTrue();
    $this->put("/exam-settings/subjects/{$subject->uuid}", ['name' => 'مشتركة'])->assertSessionHasErrors('specialties');
});

it('marks a specialty whose subjects are for its whole branch', function () {
    $this->seed(StudyPlanSeeder::class);
    $general = Specialty::query()->where('covers_branch', true)->sole();
    expect($general->name)->toBe('الاختصاصات كافة');

    $branch = $general->branch()->firstOrFail();
    $this->actingAs($this->admin)->post('/exam-settings/specialties', ['name' => 'كهرباء', 'branch' => $branch->uuid])->assertSessionHasNoErrors();
    expect(Specialty::query()->where('name', 'كهرباء')->sole()->covers_branch)->toBeFalse();

    $this->put("/exam-settings/specialties/{$general->uuid}", ['name' => 'عام', 'branch' => $branch->uuid, 'covers_branch' => '1'])->assertSessionHasNoErrors();
    expect($general->refresh()->covers_branch)->toBeTrue();
    // An unticked box is not sent.
    $this->put("/exam-settings/specialties/{$general->uuid}", ['name' => 'عام', 'branch' => $branch->uuid])->assertSessionHasNoErrors();
    expect($general->refresh()->covers_branch)->toBeFalse();
});

it('adds, changes and deletes branches, specialties and shared subjects', function () {
    $this->actingAs($this->admin)->post('/exam-settings/branches', ['name' => 'فرع'])->assertSessionHasNoErrors();
    $branch = Branch::query()->firstOrFail();

    foreach (['أ', 'ب'] as $name) {
        $this->post('/exam-settings/specialties', ['name' => $name, 'branch' => $branch->uuid])->assertSessionHasNoErrors();
    }
    $this->post('/exam-settings/specialties', ['name' => 'أ', 'branch' => $branch->uuid])->assertSessionHasErrors('name');
    $this->post('/exam-settings/specialties', ['name' => 'ج', 'branch' => 'x'])->assertSessionHasErrors('branch');
    [$a, $b] = Specialty::query()->orderBy('id')->get()->all();

    $this->post('/exam-settings/subjects', ['name' => 'مادة'])->assertSessionHasErrors('specialties');
    $this->post('/exam-settings/subjects', ['name' => 'مادة', 'specialties' => [$a->uuid, $b->uuid]])->assertSessionHasNoErrors();
    $subject = Subject::query()->firstOrFail();
    expect($subject->specialties()->count())->toBe(2);

    $this->put("/exam-settings/subjects/{$subject->uuid}", ['name' => 'مادة معدلة', 'specialties' => [$b->uuid]])->assertSessionHasNoErrors();
    expect($subject->refresh()->name)->toBe('مادة معدلة')
        ->and($subject->specialties()->pluck('uuid')->all())->toBe([$b->uuid]);

    // A branch in use is refused; specialties leave their subjects behind.
    $this->delete("/exam-settings/branches/{$branch->uuid}")->assertSessionHasErrors('name');
    $this->delete("/exam-settings/specialties/{$a->uuid}")->assertSessionHasNoErrors();
    $this->delete("/exam-settings/specialties/{$b->uuid}")->assertSessionHasNoErrors();
    expect(Subject::query()->count())->toBe(1);

    $this->delete("/exam-settings/branches/{$branch->uuid}")->assertSessionHasNoErrors();
    $this->delete("/exam-settings/subjects/{$subject->uuid}")->assertSessionHasNoErrors();
    expect(Branch::query()->count() + Subject::query()->count())->toBe(0);
});

/** The plan with the industrial and cyber security specialties people add to it. */
function planOfTheForm(): void
{
    test()->seed(StudyPlanSeeder::class);

    foreach (EnvelopeForm::BRANCHES as [, $branch, $names]) {
        $branch = Branch::query()->where('name', $branch)->sole();

        foreach ($names as $name) {
            if (! $branch->specialties()->where('name', $name)->exists()) {
                Specialty::query()->forceCreate(['name' => $name, 'branch_id' => $branch->id]);
            }
        }
    }
}

function numberUrl(string $specialty, string $subject): string
{
    return '/exam-settings/specialties/'.Specialty::query()->where('name', $specialty)->sole()->uuid
        .'/subjects/'.Subject::query()->where('name', $subject)->sole()->uuid.'/number';
}

it('gives the shared subjects of a branch one number, and each branch its own', function () {
    planOfTheForm();
    $shared = fn (string $branch): ?int => Branch::query()->where('name', $branch)->sole()->shared_number;

    $this->actingAs($this->admin)->putJson(numberUrl('شبكات الحاسوب', 'التربية الإسلامية'), ['number' => 10])->assertOk()->assertExactJson(['number' => 10]);
    expect($shared('فرع الحاسوب وتقنية المعلومات'))->toBe(10)->and($shared('الفرع التجاري'))->toBeNull();

    // Any shared subject, from any specialty of the branch, sets it.
    $this->putJson(numberUrl('تجميع وصيانة الحاسوب', 'المعالجات الدقيقة'), ['number' => 12])->assertOk();
    $this->putJson(numberUrl('المحاسبة', 'الاقتصاد الكلي'), ['number' => 25])->assertOk();
    expect($shared('فرع الحاسوب وتقنية المعلومات'))->toBe(12)->and($shared('الفرع التجاري'))->toBe(25);

    $this->putJson(numberUrl('شبكات الحاسوب', 'الرياضيات'), ['number' => null])->assertOk();
    expect($shared('فرع الحاسوب وتقنية المعلومات'))->toBeNull()->and($shared('الفرع التجاري'))->toBe(25);

    // The same number again changes nothing.
    $this->putJson(numberUrl('الإدارة', 'اللغة العربية'), ['number' => 25])->assertOk();
    expect(AuditEvent::query()->where('action', 'exam_settings.updated')->count())->toBe(4);
});

it('gives a subject that is not shared a number of its own in each specialty', function () {
    planOfTheForm();
    $numbers = fn (string $subject): array => collect($this->get('/dashboard')->inertiaProps('studyPlan.subjects'))->firstWhere('name', $subject)['numbers'];
    $uuid = fn (string $specialty): string => Specialty::query()->where('name', $specialty)->sole()->uuid;

    $this->actingAs($this->admin)->putJson(numberUrl('اتصالات', 'الرسم الصناعي'), ['number' => 5])->assertOk();
    $this->putJson(numberUrl('اجهزة طبية', 'الرسم الصناعي'), ['number' => 8])->assertOk();
    expect($numbers('الرسم الصناعي'))->toEqual([$uuid('اتصالات') => 5, $uuid('اجهزة طبية') => 8])
        ->and($numbers('العلوم الصناعية'))->toBe([])
        ->and(Branch::query()->whereNotNull('shared_number')->count())->toBe(0);

    $this->putJson(numberUrl('اتصالات', 'الرسم الصناعي'), ['number' => null])->assertOk();
    expect($numbers('الرسم الصناعي'))->toBe([$uuid('اجهزة طبية') => 8]);
});

it('shares exactly the subjects whose cells the envelope form merges', function () {
    planOfTheForm();
    $branchOf = [];

    foreach (EnvelopeForm::BRANCHES as [, $branch, $names]) {
        array_push($branchOf, ...array_fill(0, count($names), Branch::query()->where('name', $branch)->sole()));
    }

    foreach (EnvelopeForm::COLUMNS as [, $cells]) {
        $row = 0;

        foreach ($cells as [$span, $name]) {
            if ($name !== null) {
                $subject = Subject::query()->where('name', $name)->sole();

                foreach (array_slice($branchOf, $row, $span) as $branch) {
                    expect($subject->isSharedIn($branch))->toBe($span > 1, "{$name} in {$branch->name}");
                }
            }

            $row += $span;
        }
    }
});

it('refuses a number for a subject the specialty does not study', function () {
    planOfTheForm();

    $this->actingAs($this->admin)->putJson(numberUrl('اتصالات', 'تربية الدواجن'), ['number' => 1])->assertNotFound();
    $this->putJson(numberUrl('شبكات الحاسوب', 'صيانة الحاسوب (تحريري)'), ['number' => 1])->assertNotFound();
});

it('refuses a number that is not a whole count', function (mixed $number) {
    planOfTheForm();

    $this->actingAs($this->admin)->putJson(numberUrl('اتصالات', 'الرسم الصناعي'), ['number' => $number])->assertJsonValidationErrors('number');
})->with([-1, 1.5, 'x', 1_000_000]);

it('shows and saves the numbers only for those who manage exam settings', function () {
    planOfTheForm();
    $this->actingAs(User::factory()->withTwoFactor()->create());

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->component('dashboard')->where('studyPlan', null));
    $this->putJson(numberUrl('اتصالات', 'الرسم الصناعي'), ['number' => 1])->assertForbidden();
});

it('fills the envelope form: merged cells add up their branches, the others are each specialty\'s own', function () {
    planOfTheForm();
    $form = fn (): array => $this->actingAs($this->admin)->get('/exam-settings/envelopes')->assertOk()->inertiaProps('form');
    // Row (from 0), column => [rows spanned, number].
    $cell = function (array $form, int $row, int $column): ?array {
        $cell = collect($form['rows'][$row]['cells'])->firstWhere('column', $column);

        return $cell === null ? null : [$cell['span'], $cell['number']];
    };

    $empty = $form();
    expect($empty['missing'])->toBe([])->and($empty['rows'])->toHaveCount(27)->and($empty['total'])->toBeNull();

    // Each column covers the 27 rows exactly.
    foreach (array_keys($empty['columns']) as $column) {
        expect(collect($empty['rows'])->flatMap(fn (array $row) => $row['cells'])->where('column', $column)->sum('span'))->toBe(27);
    }

    Branch::query()->where('name', 'الفرع الصناعي')->update(['shared_number' => 40]);
    Branch::query()->where('name', 'فرع الحاسوب وتقنية المعلومات')->update(['shared_number' => 30]);
    Branch::query()->where('name', 'الفرع التجاري')->update(['shared_number' => 90]);
    $this->actingAs($this->admin);

    foreach ([['اتصالات', 'الرسم الصناعي', 5], ['اجهزة طبية', 'الرسم الصناعي', 8], ['عام', 'تربية الدواجن', 7], ['التربية الأسرية', 'التغذية', 3], ['الضيافة وإنتاج الأطعمة', 'التغذية', 4]] as [$specialty, $subject, $number]) {
        $this->putJson(numberUrl($specialty, $subject), ['number' => $number])->assertOk();
    }

    $filled = $form();

    expect($cell($filled, 0, 0))->toBe([27, 160])      // Islamic: 40 + 30 + 90
        ->and($cell($filled, 0, 2))->toBe([19, 70])    // English: 40 + 30
        ->and($cell($filled, 1, 2))->toBeNull()        // inside the merged cell
        ->and($cell($filled, 0, 5))->toBe([1, 5])      // drawing, telecommunications
        ->and($cell($filled, 1, 5))->toBe([1, 8])      // drawing, medical devices
        ->and($cell($filled, 2, 5))->toBe([1, null])   // drawing, none entered
        ->and($cell($filled, 19, 4))->toBe([1, 7])     // poultry
        ->and($cell($filled, 20, 5))->toBe([1, 3])     // nutrition, family education
        ->and($cell($filled, 24, 4))->toBe([1, 4])     // nutrition, hospitality
        ->and($cell($filled, 17, 5))->toBe([2, 30])    // microprocessors
        ->and($cell($filled, 25, 7))->toBe([2, 90])    // macroeconomics
        // Islamic, Arabic, English, mathematics, then the specialised columns.
        ->and($filled['column_totals'])->toBe([160, 160, 160, 160, 70 + 7 + 4, 5 + 8 + 30 + 3, null, 90])
        ->and($filled['total'])->toBe(160 * 2 + 70 + 90 + 70 + 90 + 70 + 30 + 90 + 5 + 8 + 7 + 3 + 4);
});

it('heads the envelope form with the ticked entries and names what it cannot find', function () {
    planOfTheForm();
    Subject::query()->where('name', 'صناعة الألبان')->update(['name' => 'الألبان']);

    foreach ([['academic-years', '2026-2027', false], ['exam-sessions', 'الأول', false], ['exam-sessions', 'الثاني', true], ['exam-centers', 'مركز أ', true], ['exam-centers', 'مركز ب', false], ['center-numbers', '12', true]] as [$list, $name, $ticked]) {
        ListItem::query()->forceCreate(['list' => $list, 'name' => $name, 'is_selected' => $ticked]);
    }

    $this->actingAs($this->admin)->get('/exam-settings/envelopes')->assertInertia(fn (Assert $page) => $page
        ->where('form.year', '2026-2027')
        ->where('form.session', 'الثاني')
        ->where('form.centre', ['12', 'مركز أ'])
        ->where('form.missing', ['صناعة الألبان']));
});
