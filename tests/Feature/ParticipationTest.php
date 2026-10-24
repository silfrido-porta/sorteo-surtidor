<?php

namespace Tests\Feature;

use App\Mail\EntryRegistered;
use App\Models\Entry;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParticipationTest extends TestCase
{
    use RefreshDatabase;

    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        config([
            'sorteo.inicio' => now()->subDays(10)->toDateTimeString(),
            'sorteo.fin' => now()->addDays(10)->toDateTimeString(),
        ]);
        $this->station = Station::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Juan Pérez',
            'document_number' => '4.567.890',
            'birth_date' => now()->subYears(30)->toDateString(),
            'phone' => '0981 123 456',
            'email' => 'Juan@Example.com',
            'station_id' => $this->station->id,
            'invoice_number' => '001-001-0000123',
            'invoice_date' => now()->subDay()->toDateString(),
            'amount' => '150.000',
            'receipt' => UploadedFile::fake()->image('factura.jpg', 800, 1200),
            'terms' => '1',
        ], $overrides);
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/bases-y-condiciones', '/privacidad'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_form_is_on_the_home_and_old_link_redirects_to_it(): void
    {
        $this->get('/')->assertOk()->assertSee('id="form-participar"', false);
        $this->get('/participar')->assertRedirect(route('home').'#participar');
    }

    public function test_home_hides_the_form_when_the_promotion_is_closed(): void
    {
        config(['sorteo.fin' => now()->subDay()->toDateTimeString()]);
        $this->get('/')->assertOk()->assertDontSee('id="form-participar"', false)->assertSee('La carga de facturas cerró');
    }

    public function test_validation_errors_return_to_the_form_section(): void
    {
        $this->post('/participar', $this->payload(['amount' => '1']))->assertRedirect(route('home').'#participar');
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_valid_entry_is_saved_normalized_and_confirmed(): void
    {
        $response = $this->post('/participar', $this->payload());

        $response->assertRedirect(route('thanks'));
        $entry = Entry::firstOrFail();

        $this->assertSame('4567890', $entry->document_number);
        $this->assertSame('001-001-0000123', $entry->invoice_number);
        $this->assertSame(150000, $entry->amount);
        $this->assertSame('juan@example.com', $entry->email);
        $this->assertSame(Entry::PENDING, $entry->status);
        $this->assertMatchesRegularExpression('/^SRT-[A-Z0-9]{6}$/', $entry->code);
        Storage::disk('local')->assertExists($entry->receipt_path);
        Mail::assertQueued(EntryRegistered::class, fn ($mail) => $mail->hasTo('juan@example.com'));

        $this->get(route('thanks'))->assertOk()->assertSee($entry->code);
    }

    public function test_invoice_without_dashes_is_accepted(): void
    {
        $this->post('/participar', $this->payload(['invoice_number' => '0010010000123']))->assertRedirect(route('thanks'));
        $this->assertSame('001-001-0000123', Entry::first()->invoice_number);
    }

    public function test_same_invoice_cannot_be_registered_twice_at_the_same_station(): void
    {
        $this->post('/participar', $this->payload())->assertRedirect(route('thanks'));

        $this->post('/participar', $this->payload([
            'document_number' => '1234567',
            'invoice_number' => '0010010000123',
        ]))->assertSessionHasErrors(['invoice_number' => 'Esta factura ya fue registrada en el sorteo.']);

        $this->assertSame(1, Entry::count());
    }

    public function test_same_invoice_number_at_another_station_is_allowed(): void
    {
        $other = Station::factory()->create();
        $this->post('/participar', $this->payload())->assertRedirect(route('thanks'));
        $this->post('/participar', $this->payload(['station_id' => $other->id]))->assertRedirect(route('thanks'));

        $this->assertSame(2, Entry::count());
    }

    public function test_amount_below_minimum_is_rejected(): void
    {
        $this->post('/participar', $this->payload(['amount' => '99.999']))->assertSessionHasErrors('amount');
        $this->assertSame(0, Entry::count());
    }

    public function test_minors_cannot_participate(): void
    {
        $this->post('/participar', $this->payload(['birth_date' => now()->subYears(17)->toDateString()]))->assertSessionHasErrors('birth_date');
    }

    public function test_invoice_dated_before_the_promotion_is_rejected(): void
    {
        $this->post('/participar', $this->payload(['invoice_date' => now()->subDays(30)->toDateString()]))->assertSessionHasErrors('invoice_date');
    }

    public function test_bad_invoice_format_is_rejected(): void
    {
        $this->post('/participar', $this->payload(['invoice_number' => '123']))->assertSessionHasErrors('invoice_number');
    }

    public function test_non_image_files_are_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('factura.jpg', '<?php echo "hola"; ?>');
        $this->post('/participar', $this->payload(['receipt' => $file]))->assertSessionHasErrors('receipt');
        $this->assertSame(0, Entry::count());
    }

    public function test_inactive_station_is_rejected(): void
    {
        $inactive = Station::factory()->create(['active' => false]);
        $this->post('/participar', $this->payload(['station_id' => $inactive->id]))->assertSessionHasErrors('station_id');
    }

    public function test_terms_must_be_accepted(): void
    {
        $this->post('/participar', $this->payload(['terms' => null]))->assertSessionHasErrors('terms');
    }

    public function test_bots_filling_the_honeypot_are_blocked(): void
    {
        $this->post('/participar', $this->payload(['website' => 'http://spam.test']))->assertSessionHasErrors('website');
        $this->assertSame(0, Entry::count());
    }

    public function test_entries_are_blocked_when_the_promotion_is_closed(): void
    {
        config(['sorteo.fin' => now()->subDay()->toDateTimeString()]);
        $this->post('/participar', $this->payload())->assertRedirect(route('home').'#participar');
        $this->assertSame(0, Entry::count());
    }

    public function test_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/participar', $this->payload(['amount' => '1']));
        }
        $this->post('/participar', $this->payload())->assertStatus(429);
    }

    public function test_receipts_are_not_publicly_accessible(): void
    {
        $this->post('/participar', $this->payload());
        $entry = Entry::first();

        $this->get(route('admin.entries.receipt', $entry))->assertRedirect(route('admin.login'));
        $this->assertStringStartsWith('receipts/', $entry->receipt_path);
        $this->assertFileDoesNotExist(public_path($entry->receipt_path));
    }

    public function test_thanks_page_requires_a_fresh_submission(): void
    {
        $this->get(route('thanks'))->assertRedirect(route('home').'#participar');
    }
}
