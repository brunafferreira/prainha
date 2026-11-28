<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_check_availability_and_book_at_the_fixed_hourly_rate(): void
    {
        $court = Court::create([
            'name' => 'Quadra teste',
            'hourly_rate' => 60,
            'is_active' => true,
        ]);
        $start = now()->addDay()->startOfHour();
        $booking = [
            'court_id' => $court->id,
            'start_at' => $start->format('Y-m-d\TH:i'),
            'duration_hours' => 2,
            'players_count' => 4,
            'guest_name' => 'Ana Cliente',
            'guest_phone' => '(11) 99999-0000',
            'guest_email' => 'ana@example.test',
        ];

        $this->get(route('courts'))
            ->assertOk()
            ->assertSee('Fazer uma reserva')
            ->assertSee('Marque seu jogo')
            ->assertSee('R$ 35,00')
            ->assertDontSee('Criar conta');

        $this->getJson(route('reservations.availability', $booking))
            ->assertOk()
            ->assertJson(['available' => true]);

        $this->post(route('reservations.create'), $booking)
            ->assertRedirect(route('courts'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'user_id' => null,
            'court_id' => $court->id,
            'guest_name' => 'Ana Cliente',
            'guest_phone' => '(11) 99999-0000',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'total_price' => 70,
            'end_at' => $start->copy()->addHours(2)->toDateTimeString(),
        ]);

        $this->getJson(route('reservations.availability', $booking))
            ->assertOk()
            ->assertJson(['available' => false]);

        $this->post(route('reservations.create'), [
            ...$booking,
            'start_at' => $start->copy()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('start_at');

        $this->assertDatabaseCount('reservations', 1);

        $threeHourStart = $start->copy()->addHours(2);
        $this->post(route('reservations.create'), [
            ...$booking,
            'start_at' => $threeHourStart->format('Y-m-d\TH:i'),
            'duration_hours' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'guest_name' => 'Ana Cliente',
            'start_at' => $threeHourStart->toDateTimeString(),
            'end_at' => $threeHourStart->copy()->addHours(3)->toDateTimeString(),
            'total_price' => 105,
        ]);

        $this->post(route('reservations.create'), [
            ...$booking,
            'start_at' => $threeHourStart->copy()->addHours(3)->format('Y-m-d\TH:i'),
            'duration_hours' => 4,
        ])->assertSessionHasErrors('duration_hours');

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_cancelling_a_reservation_releases_its_time_slot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $court = Court::create(['name' => 'Quadra livre', 'hourly_rate' => 35, 'is_active' => true]);
        $start = now()->addDays(2)->startOfHour();
        $reservation = Reservation::create([
            'court_id' => $court->id,
            'guest_name' => 'João Cliente',
            'guest_phone' => '(11) 98888-0000',
            'start_at' => $start,
            'end_at' => $start->copy()->addHour(),
            'players_count' => 2,
            'status' => 'pending',
            'total_price' => 35,
        ]);

        $this->actingAs($admin)->delete(route('reservations.cancel', $reservation))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => 'cancelled']);

        $this->post(route('reservations.create'), [
            'court_id' => $court->id,
            'start_at' => $start->format('Y-m-d\TH:i'),
            'duration_hours' => 1,
            'players_count' => 2,
            'guest_name' => 'Outra Pessoa',
            'guest_phone' => '(11) 97777-0000',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_only_an_administrator_can_log_in_and_mark_a_reservation_as_paid(): void
    {
        $player = User::factory()->create(['role' => 'player', 'password' => 'password123']);

        $this->post(route('login'), ['email' => $player->email, 'password' => 'password123'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/cadastro', [])->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $court = Court::create(['name' => 'Quadra admin', 'hourly_rate' => 35, 'is_active' => true]);
        $reservation = Reservation::create([
            'court_id' => $court->id,
            'guest_name' => 'Pessoa Cliente',
            'guest_phone' => '(11) 96666-0000',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHour(),
            'players_count' => 2,
            'total_price' => 35,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->get(route('reservations'))->assertOk()->assertSee('Pessoa Cliente')->assertSee('PAGAMENTO');
        $this->get(route('admin.courts'))->assertOk()->assertSee('35,00');

        $this->actingAs($admin)
            ->patch(route('admin.reservations.payment', $reservation), ['payment_status' => 'paid'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'payment_status' => 'paid',
        ]);

        $this->actingAs($player)
            ->patch(route('admin.reservations.payment', $reservation), ['payment_status' => 'paid'])
            ->assertForbidden();

        $this->actingAs($player)
            ->delete(route('admin.reservations.delete', $reservation))
            ->assertForbidden();

        $this->actingAs($player)
            ->delete(route('admin.team.delete', $admin))
            ->assertForbidden();
    }

    public function test_admin_can_edit_reservation_details_and_permanently_delete_a_reservation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $originalCourt = Court::create(['name' => 'Quadra original', 'hourly_rate' => 35, 'is_active' => true]);
        $newCourt = Court::create(['name' => 'Quadra nova', 'hourly_rate' => 35, 'is_active' => true]);
        $start = now()->addDays(2)->startOfHour();
        $reservation = Reservation::create([
            'court_id' => $originalCourt->id,
            'guest_name' => 'Cliente Original',
            'guest_phone' => '(11) 95555-0000',
            'start_at' => $start,
            'end_at' => $start->copy()->addHour(),
            'players_count' => 2,
            'total_price' => 35,
        ]);

        $this->actingAs($admin)->put(route('admin.reservations.details', $reservation), [
            'court_id' => $newCourt->id,
            'guest_name' => 'Cliente Atualizado',
            'guest_phone' => '(11) 94444-0000',
            'guest_email' => 'cliente@example.test',
            'start_at' => $start->format('Y-m-d\TH:i'),
            'duration_hours' => 3,
            'players_count' => 6,
            'notes' => 'Horário atualizado',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'court_id' => $newCourt->id,
            'guest_name' => 'Cliente Atualizado',
            'guest_phone' => '(11) 94444-0000',
            'end_at' => $start->copy()->addHours(3)->toDateTimeString(),
            'players_count' => 6,
            'total_price' => 105,
        ]);

        Reservation::create([
            'court_id' => $newCourt->id,
            'guest_name' => 'Cliente Conflitante',
            'guest_phone' => '(11) 93333-0000',
            'start_at' => $start->copy()->addHours(4),
            'end_at' => $start->copy()->addHours(5),
            'players_count' => 2,
            'total_price' => 35,
        ]);

        $this->put(route('admin.reservations.details', $reservation), [
            'court_id' => $newCourt->id,
            'guest_name' => 'Cliente Atualizado',
            'guest_phone' => '(11) 94444-0000',
            'guest_email' => 'cliente@example.test',
            'start_at' => $start->copy()->addHours(2)->format('Y-m-d\TH:i'),
            'duration_hours' => 3,
            'players_count' => 6,
        ])->assertSessionHasErrors('start_at');

        $this->delete(route('admin.reservations.delete', $reservation))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('reservations', ['id' => $reservation->id]);
    }

    public function test_anyone_can_create_a_team_account_and_administrators_can_manage_accounts(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Criar conta da equipe');

        $this->post(route('team.register'), [
            'name' => 'Admin Inicial',
            'email' => 'admin@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'role' => 'admin']);
        $firstAdmin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->get(route('admin.team'))->assertOk()->assertSee('Acessos da equipe');

        $this->post(route('admin.team.create'), [
            'name' => 'Admin Adicional',
            'email' => 'second-admin@example.test',
            'password' => 'password456',
            'password_confirmation' => 'password456',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'second-admin@example.test', 'role' => 'admin']);
        $secondAdmin = User::where('email', 'second-admin@example.test')->firstOrFail();
        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => $secondAdmin->email,
            'password' => 'password456',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($secondAdmin);
        $this->get(route('admin.team'))->assertOk()->assertSee('Excluir administrador');

        $this->post(route('admin.team.create'), [
            'name' => 'Admin Terceiro',
            'email' => 'third-admin@example.test',
            'password' => 'password789',
            'password_confirmation' => 'password789',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $court = Court::create(['name' => 'Quadra da equipe', 'hourly_rate' => 35, 'is_active' => true]);
        $reservation = Reservation::create([
            'user_id' => $firstAdmin->id,
            'court_id' => $court->id,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHour(),
            'players_count' => 2,
            'total_price' => 35,
        ]);

        $this->delete(route('admin.team.delete', $firstAdmin))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $firstAdmin->id]);
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'user_id' => null,
            'guest_name' => $firstAdmin->name,
            'guest_email' => $firstAdmin->email,
        ]);

        $this->delete(route('admin.team.delete', $secondAdmin))->assertStatus(422);
        $this->assertDatabaseHas('users', ['id' => $secondAdmin->id, 'role' => 'admin']);

        $this->post(route('logout'));

        $this->get(route('login'))->assertOk()->assertSee('Criar conta da equipe');
        $this->post(route('team.register'), [
            'name' => 'Novo Admin',
            'email' => 'new-admin@example.test',
            'password' => 'password789',
            'password_confirmation' => 'password789',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new-admin@example.test', 'role' => 'admin']);
    }
}
