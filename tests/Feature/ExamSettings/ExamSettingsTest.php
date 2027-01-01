<?php

use App\Access\Role;
use App\Models\User;
use App\Modules\ExamSettings\Database\Seeders\StudyPlanSeeder;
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
