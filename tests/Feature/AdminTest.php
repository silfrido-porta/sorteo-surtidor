<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Draw;
use App\Models\DrawResult;
use App\Models\Entry;
use App\Models\Station;
use App\Models\User;
use App\Services\DrawService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['email' => 'admin@test.com', 'password' => 'una-clave-segura-123']);
    }

    public function test_panel_requires_login(): void
    {
        foreach (['/admin', '/admin/participaciones', '/admin/sorteo', '/admin/estaciones', '/admin/actividad', '/admin/participaciones/exportar'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
    }

    public function test_admin_can_log_in_and_failed_attempts_are_logged(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'admin@test.com', 'password' => 'mal'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed']);

        $this->post(route('admin.login.store'), ['email' => 'ADMIN@test.com', 'password' => 'una-clave-segura-123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), ['email' => 'admin@test.com', 'password' => 'mal']);
        }
        $this->post(route('admin.login.store'), ['email' => 'admin@test.com', 'password' => 'mal'])->assertStatus(429);
    }

    public function test_admin_pages_load(): void
    {
        $entry = Entry::factory()->create();
        Storage::disk('local')->put($entry->receipt_path, UploadedFile::fake()->image('x.jpg')->getContent());

        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk();
        $this->get('/admin/participaciones')->assertOk()->assertSee($entry->code);
        $this->get('/admin/participaciones?q='.$entry->document_number)->assertOk()->assertSee($entry->code);
        $this->get(route('admin.entries.show', $entry))->assertOk()->assertSee($entry->invoice_number);
        $this->get(route('admin.entries.receipt', $entry))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/admin/sorteo')->assertOk();
        $this->get('/admin/estaciones')->assertOk();
        $this->get('/admin/actividad')->assertOk();
    }

    public function test_approve_and_reject_are_recorded(): void
    {
        $entry = Entry::factory()->create();
        $this->actingAs($this->admin);

        $this->patch(route('admin.entries.approve', $entry))->assertRedirect();
        $this->assertSame(Entry::APPROVED, $entry->fresh()->status);
        $this->assertSame($this->admin->id, $entry->fresh()->reviewed_by);

        $this->patch(route('admin.entries.reject', $entry), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->patch(route('admin.entries.reject', $entry), ['reason' => 'La foto no se lee.'])->assertRedirect();
        $this->assertSame(Entry::REJECTED, $entry->fresh()->status);
        $this->assertSame('La foto no se lee.', $entry->fresh()->rejection_reason);

        $this->assertSame(2, ActivityLog::whereIn('action', ['entry_approved', 'entry_rejected'])->count());
    }

    public function test_reused_photo_is_flagged(): void
    {
        $a = Entry::factory()->create(['receipt_hash' => str_repeat('a', 64)]);
        $b = Entry::factory()->create(['receipt_hash' => str_repeat('a', 64)]);
        Storage::disk('local')->put($b->receipt_path, 'x');

        $this->actingAs($this->admin)->get(route('admin.entries.show', $b))->assertSee('La misma foto ya se usó en')->assertSee($a->code);
    }

    public function test_export_is_csv_and_escapes_formulas(): void
    {
        Entry::factory()->create(['full_name' => '=HYPERLINK("http://malo")']);
        $response = $this->actingAs($this->admin)->get(route('admin.entries.export'));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Código;', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_draw_requires_password_and_confirmation_word(): void
    {
        Entry::factory()->approved()->count(3)->create();
        $this->actingAs($this->admin);

        $this->post(route('admin.draws.store'), ['password' => 'mal', 'confirm' => 'SORTEAR'])->assertSessionHasErrors('password');
        $this->post(route('admin.draws.store'), ['password' => 'una-clave-segura-123', 'confirm' => 'sortear'])->assertSessionHasErrors('confirm');
        $this->assertSame(0, Draw::count());

        $this->post(route('admin.draws.store'), ['password' => 'una-clave-segura-123', 'confirm' => 'SORTEAR'])->assertRedirect();
        $this->assertSame(1, Draw::count());
    }

    public function test_draw_picks_only_approved_entries_and_never_repeats_a_document(): void
    {
        config(['sorteo.premios' => 5, 'sorteo.suplentes' => 5]);
        $station = Station::factory()->create();

        // Una persona con 30 facturas aprobadas y 20 personas con una cada una.
        Entry::factory()->approved()->count(30)->create(['document_number' => '1111111', 'station_id' => $station->id]);
        Entry::factory()->approved()->count(20)->create(['station_id' => $station->id]);
        Entry::factory()->count(10)->create(['station_id' => $station->id]); // pendientes: no entran
        Entry::factory()->count(5)->create(['station_id' => $station->id, 'status' => Entry::REJECTED]);

        $draw = app(DrawService::class)->perform($this->admin);

        $this->assertSame(50, $draw->pool_size);
        $this->assertSame(5, $draw->winners()->count());
        $this->assertSame(5, $draw->substitutes()->count());

        $entries = Entry::whereIn('id', DrawResult::where('draw_id', $draw->id)->pluck('entry_id'))->get();
        $this->assertTrue($entries->every(fn ($e) => $e->status === Entry::APPROVED));
        $this->assertSame(10, $entries->pluck('document_number')->unique()->count());
    }

    public function test_draw_is_reproducible_from_seed_and_pool(): void
    {
        Entry::factory()->approved()->count(40)->create();
        $draw = app(DrawService::class)->perform($this->admin, 5, 3);

        $pool = Entry::whereIn('id', $draw->pool_ids)->orderBy('id')->get()
            ->map(fn ($e) => ['id' => $e->id, 'document' => $e->document_number])->all();

        $expected = DrawService::pick($pool, $draw->seed, 8);
        $actual = DrawResult::where('draw_id', $draw->id)->orderByDesc('type')->orderBy('position')->pluck('entry_id')->all();

        $this->assertSame($expected, $actual);
        $this->assertSame(DrawService::poolHash($draw->pool_ids), $draw->pool_hash);
    }

    public function test_only_one_valid_draw_and_voiding_is_logged(): void
    {
        Entry::factory()->approved()->count(10)->create();
        $service = app(DrawService::class);
        $this->actingAs($this->admin);

        $draw = $service->perform($this->admin);

        $this->expectExceptionMessage('Ya existe un sorteo válido');
        try {
            $service->perform($this->admin);
        } finally {
            $this->patch(route('admin.draws.void', $draw), ['reason' => 'Prueba'])->assertRedirect(route('admin.draws.index'));
            $this->assertSame(Draw::VOIDED, $draw->fresh()->status);
            $this->assertDatabaseHas('activity_logs', ['action' => 'draw_voided']);
            $this->assertInstanceOf(Draw::class, $service->perform($this->admin));
        }
    }

    public function test_winners_page_shows_masked_data_only_when_published(): void
    {
        Entry::factory()->approved()->create(['full_name' => 'MARÍA GONZÁLEZ', 'document_number' => '3456789']);
        $draw = app(DrawService::class)->perform($this->admin, 1, 0);

        // Sorteo hecho pero sin publicar: la home no muestra la sección ni el enlace.
        $this->get('/')->assertDontSee('María G.')->assertDontSee('id="ganadores"', false)->assertDontSee('#ganadores');
        $this->get('/ganadores')->assertRedirect('/');

        $this->actingAs($this->admin)->patch(route('admin.draws.publish', $draw));
        auth()->logout();

        $this->get('/')->assertSee('id="ganadores"', false)->assertSee('María G.')->assertSee('***.789')->assertDontSee('3456789');
        $this->get('/ganadores')->assertRedirect(route('home').'#ganadores');
    }

    public function test_certificate_and_pool_download(): void
    {
        Entry::factory()->approved()->count(3)->create();
        $draw = app(DrawService::class)->perform($this->admin, 1, 1);
        $this->actingAs($this->admin);

        $this->get(route('admin.draws.certificate', $draw))->assertOk()->assertSee($draw->seed);
        $csv = $this->get(route('admin.draws.pool', $draw))->streamedContent();
        $this->assertSame(4, substr_count(trim($csv), "\n") + 1); // encabezado + 3
    }

    public function test_stations_can_be_added_and_deactivated(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.stations.store'), ['name' => 'Estación Nueva', 'city' => 'Luque'])->assertRedirect();
        $station = Station::where('name', 'Estación Nueva')->firstOrFail();

        $this->patch(route('admin.stations.update', $station), ['name' => 'Estación Nueva', 'city' => 'Luque'])->assertRedirect();
        $this->assertFalse($station->fresh()->active);
    }

    public function test_reviewer_can_only_review_entries(): void
    {
        $entry = Entry::factory()->create();
        Storage::disk('local')->put($entry->receipt_path, UploadedFile::fake()->image('x.jpg')->getContent());
        Entry::factory()->approved()->count(3)->create();
        $this->actingAs(User::factory()->reviewer()->create(['password' => 'una-clave-segura-123']));

        $this->get('/admin')->assertOk()->assertDontSee(route('admin.draws.index'));
        $this->get('/admin/participaciones')->assertOk()->assertDontSee('Exportar');
        $this->get(route('admin.entries.show', $entry))->assertOk();
        $this->get(route('admin.entries.receipt', $entry))->assertOk();
        $this->patch(route('admin.entries.approve', $entry))->assertRedirect();
        $this->assertSame(Entry::APPROVED, $entry->fresh()->status);

        foreach (['/admin/participaciones/exportar', '/admin/sorteo', '/admin/estaciones', '/admin/usuarios', '/admin/actividad'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post(route('admin.draws.store'), ['password' => 'una-clave-segura-123', 'confirm' => 'SORTEAR'])->assertForbidden();
        $this->post(route('admin.stations.store'), ['name' => 'X'])->assertForbidden();
        $this->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@test.com', 'role' => User::ADMIN, 'password' => str_repeat('a', 12)])->assertForbidden();
        $this->assertSame(0, Draw::count());
        $this->assertSame(2, User::count());
    }

    public function test_admin_manages_users(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/usuarios')->assertOk()->assertSee('admin@test.com');

        $this->post(route('admin.users.store'), ['name' => 'Ana', 'email' => 'ana@test.com', 'role' => User::REVIEWER, 'password' => 'corta'])
            ->assertSessionHasErrorsIn('create', 'password');
        $this->post(route('admin.users.store'), ['name' => 'Ana', 'email' => 'ADMIN@test.com', 'role' => User::REVIEWER, 'password' => 'otra-clave-segura-1'])
            ->assertSessionHasErrorsIn('create', 'email');

        $this->post(route('admin.users.store'), ['name' => 'Ana', 'email' => 'Ana@Test.com', 'role' => User::REVIEWER, 'password' => 'otra-clave-segura-1'])->assertRedirect();
        $ana = User::where('email', 'ana@test.com')->firstOrFail();
        $this->assertSame(User::REVIEWER, $ana->role);
        $this->assertTrue($ana->active);

        // Sin contraseña nueva, la anterior se mantiene.
        $this->patch(route('admin.users.update', $ana), ['name' => 'Ana López', 'email' => 'ana@test.com', 'role' => User::ADMIN, 'active' => '1', 'password' => ''])->assertRedirect();
        $this->assertSame(User::ADMIN, $ana->fresh()->role);
        $this->assertTrue(Hash::check('otra-clave-segura-1', $ana->fresh()->password));

        $this->patch(route('admin.users.update', $ana), ['name' => 'Ana López', 'email' => 'ana@test.com', 'role' => User::REVIEWER])->assertRedirect();
        $this->assertFalse($ana->fresh()->active);
        $this->assertSame(3, ActivityLog::where('action', 'user_saved')->count());
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $this->actingAs($this->admin);

        $this->patch(route('admin.users.update', $this->admin), ['name' => 'Yo', 'email' => 'admin@test.com', 'role' => User::REVIEWER, 'active' => '1'])->assertSessionHas('error');
        $this->patch(route('admin.users.update', $this->admin), ['name' => 'Yo', 'email' => 'admin@test.com', 'role' => User::ADMIN])->assertSessionHas('error');

        $this->assertSame(User::ADMIN, $this->admin->fresh()->role);
        $this->assertTrue($this->admin->fresh()->active);
    }

    public function test_deactivated_user_cannot_log_in_and_loses_open_session(): void
    {
        $reviewer = User::factory()->reviewer()->create(['email' => 'rev@test.com', 'password' => 'una-clave-segura-123']);

        $this->actingAs($reviewer)->get('/admin')->assertOk();
        $reviewer->update(['active' => false]);
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->post(route('admin.login.store'), ['email' => 'rev@test.com', 'password' => 'una-clave-segura-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
