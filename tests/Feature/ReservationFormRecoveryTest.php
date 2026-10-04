<?php

namespace Tests\Feature;

use App\Models\ReservationSeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationFormRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_both_forms_preserve_input_and_associate_capacity_errors(): void
    {
        $seat = ReservationSeat::firstOrFail();
        $seat->update(['capacity' => 1]);
        foreach (['home', 'reservations.create'] as $page) {
            $url = route($page);
            $data = [
                'reservation_seat_id' => $seat->id,
                'full_name' => 'Recovery Test Guest',
                'phone' => '09123456789',
                'email' => 'recovery@example.test',
                'party_size' => 2,
                'reservation_date' => now()->addDays(10)->toDateString(),
                'reservation_time' => '19:00',
                'special_request' => 'A quiet table please.',
            ];
            $this->from($url)->post(route('reservations.store'), $data)
                ->assertRedirect($url)->assertSessionHasErrors('party_size');
            $html = $this->get($url)->assertOk()->getContent();
            $dom = new \DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            foreach (['full_name', 'phone', 'email', 'reservation_date', 'reservation_time'] as $field) {
                $this->assertSame($data[$field], $dom->getElementById($field)->getAttribute('value'));
            }
            $this->assertSame($data['special_request'], $dom->getElementById('special_request')->textContent);
            foreach (['party_size', 'reservation_seat_id'] as $field) {
                $this->assertSame((string) $data[$field], $xpath->query("//select[@id='$field']/option[@selected]")->item(0)->getAttribute('value'));
            }
            $this->assertSame('party_size-error', $dom->getElementById('party_size')->getAttribute('aria-describedby'));
            $this->assertSame('true', $dom->getElementById('party_size')->getAttribute('aria-invalid'));
            $this->assertStringContainsString('seats up to', $dom->getElementById('party_size-error')->textContent);
            $this->assertSame(0, $xpath->query('//*[@role="alert" and @data-auto-dismiss]')->length);
            $this->assertDatabaseMissing('reservations', ['email' => $data['email']]);
        }
    }
}
