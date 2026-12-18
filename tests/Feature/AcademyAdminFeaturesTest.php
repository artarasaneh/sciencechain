<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\Academy\Models\Course;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'Academy', 'status' => 'active', 'path' => 'modules/Academy']);
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();

    $this->manager = User::factory()->create();
    $this->manager->assignRole(Role::findOrCreate('admin', 'web'));
    $this->teacher = User::factory()->create();
    $this->member = TeamMember::create(['name' => 'مدرس آرتاآکادمی', 'slug' => 'academy-teacher-preview']);
    $this->course = Course::create(['title' => 'دورهٔ نمونه', 'slug' => 'academy-admin-sample', 'status' => 'published', 'instructor_id' => $this->member->id]);
});

it('moderates course comments in Academy independently of site comments', function () {
    $this->assertDatabaseHas('modules', ['slug' => 'academy', 'name' => 'آرتاآکادمی']);
    Setting::set('allow_comments', '0');
    $store = route('academy.comments.store', $this->course->slug);
    $view = route('academy.course', $this->course->slug);
    $comments = route('admin.academy.comments.index');
    $body = 'نظر آزمایشی <img src=x onerror=alert(1)>';

    $this->post($store, ['academy_comment' => $body])->assertRedirect(route('login'));
    $this->actingAs($this->teacher)->post($store, ['academy_comment' => $body])->assertSessionHasNoErrors();
    $comment = $this->course->comments()->sole();
    expect($comment->status)->toBe('pending');
    $this->get($view)->assertOk()->assertDontSee($body);

    $this->get($comments)->assertRedirect(route('login'));
    $this->actingAs($this->manager)->get($comments)->assertOk()->assertSee($body)->assertSee('آرتاآکادمی');
    $this->patch(route('admin.academy.comments.update', $comment), ['status' => 'approved'])->assertSessionHasNoErrors();
    $this->get($view)->assertOk()->assertSee($body)->assertDontSee($body, false);
    $this->patch(route('admin.academy.comments.settings'), ['enabled' => false])->assertSessionHasNoErrors();
    $this->get($view)->assertOk()->assertDontSee('id="academy-comments"', false);
    $this->post($store, ['academy_comment' => $body])->assertNotFound();
    expect($comment->fresh()->status)->toBe('approved')->and($this->course->comments()->count())->toBe(1);
});

it('limits impersonation to a linked active teacher and restores the original manager', function () {
    $start = route('admin.academy.instructors.impersonate', $this->member);
    $stop = route('academy.impersonation.stop');
    $instructor = route('academy.instructor.index');
    $admin = route('admin.academy.instructors.index');
    $access = route('admin.academy.instructors.access', $this->member);
    $this->actingAs($this->teacher)->post($start)->assertRedirect(route('login'));
    $rowAction = 'aria-label="ورود به جای مدرس '.$this->member->name.'"';
    $this->actingAs($this->manager)->get($admin)->assertOk()->assertDontSee($rowAction, false);
    $this->post($start)->assertSessionHas('error');
    $this->patch(route('admin.academy.instructors.update', $this->member), ['email' => $this->teacher->email])->assertSessionHasNoErrors();
    $this->get($access)->assertOk()->assertSee('ورود به جای مدرس');
    $this->get($admin)->assertOk()->assertSee($rowAction, false);
    $this->post($start)->assertRedirect($instructor);
    $this->assertAuthenticatedAs($this->teacher);
    $this->get($instructor)->assertOk()->assertSee($this->course->title)->assertSee('بازگشت به حساب مدیر');
    $this->get($admin)->assertRedirect($instructor);
    $this->get(route('profile.edit'))->assertRedirect($instructor);
    $this->post($stop)->assertRedirect($admin);
    $this->assertAuthenticatedAs($this->manager);

    $this->teacher->update(['is_active' => false]);
    $this->post($start)->assertSessionHas('error');
    $this->assertAuthenticatedAs($this->manager);

    $this->teacher->update(['is_active' => true]);
    $this->teacher->assignRole(Role::findOrCreate('admin', 'web'));
    $this->post($start)->assertSessionHas('error');
    $this->teacher->removeRole('admin');
    $this->post($start)->assertRedirect($instructor);
    $this->travel(31)->minutes();
    $this->get($instructor)->assertRedirect(route('login'));
    $this->assertGuest();
});

it('reuses the user directory from the Academy menu and retains the Academy address when filtering', function () {
    $users = route('admin.academy.users.index');
    $this->actingAs($this->teacher)->get($users)->assertRedirect(route('login'));
    $this->actingAs($this->manager)->get(route('admin.academy.instructors.index'))->assertOk()
        ->assertSee('href="'.$users.'"', false);
    $this->get(route('admin.academy.users.index', ['search' => $this->teacher->email]))->assertOk()
        ->assertSee('action="'.$users.'"', false)
        ->assertViewHas('users', fn ($list) => $list->count() === 1 && $list->first()->is($this->teacher));
});
