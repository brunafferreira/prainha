<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrainhaController extends Controller
{
    public function home()
    {
        return view('home', [
            'courts' => Court::where('is_active', true)->orderBy('name')->get(),
            'hourlyRate' => Court::HOURLY_RATE,
            'todayCount' => Reservation::whereDate('start_at', today())
                ->whereIn('status', ['pending', 'confirmed'])
                ->count(),
        ]);
    }

    public function courts()
    {
        return view('courts', [
            'courts' => Court::where('is_active', true)->orderBy('name')->get(),
            'hourlyRate' => Court::HOURLY_RATE,
        ]);
    }

    public function loginForm()
    {
        return view('auth');
    }

    public function registerTeamMember(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([...$data, 'role' => 'admin']);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (! Auth::attempt($credentials) || ! Auth::user()->is_admin) {
            Auth::logout();

            return back()->withErrors(['email' => 'E-mail ou senha inválidos.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function dashboard()
    {
        $isAdmin = Auth::user()->is_admin;
        $reservations = Reservation::with(['court', 'user'])
            ->latest('start_at')
            ->take(8)
            ->get();

        return view('dashboard', [
            'reservations' => $reservations,
            'courtsCount' => Court::where('is_active', true)->count(),
            'customersCount' => Reservation::whereNotNull('guest_phone')->distinct('guest_phone')->count('guest_phone'),
            'todayCount' => Reservation::whereDate('start_at', today())
                ->whereIn('status', ['pending', 'confirmed'])
                ->count(),
            'pendingCount' => Reservation::where('status', 'pending')->count(),
        ]);
    }

    public function reservations()
    {
        $isAdmin = Auth::user()->is_admin;
        $reservations = Reservation::with(['court', 'user'])
            ->orderByDesc('start_at')
            ->get();

        return view('reservations', [
            'reservations' => $reservations,
            'isAdmin' => $isAdmin,
            'courts' => Court::orderBy('name')->get(),
        ]);
    }

    public function checkAvailability(Request $request)
    {
        $data = $request->validate([
            'court_id' => ['required', 'exists:courts,id'],
            'start_at' => ['required', 'date', 'after:now'],
            'duration_hours' => ['required', 'integer', 'between:1,3'],
        ]);
        $court = Court::findOrFail($data['court_id']);

        if (! $court->is_active) {
            return response()->json(['available' => false, 'message' => 'Esta quadra não está aceitando reservas.']);
        }

        $startAt = Carbon::parse($data['start_at']);
        $endAt = $startAt->copy()->addHours((int) $data['duration_hours']);
        $available = $this->courtIsAvailable($court, $startAt, $endAt);

        return response()->json([
            'available' => $available,
            'message' => $available ? 'Horário disponível!' : 'Este horário já está ocupado. Escolha outro.',
        ]);
    }

    public function storeReservation(Request $request)
    {
        $data = $request->validate([
            'court_id' => ['required', 'exists:courts,id'],
            'start_at' => ['required', 'date', 'after:now'],
            'duration_hours' => ['required', 'integer', 'between:1,3'],
            'players_count' => ['required', 'integer', 'between:2,8'],
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'guest_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $startAt = Carbon::parse($data['start_at']);
        $durationHours = (int) $data['duration_hours'];
        $endAt = $startAt->copy()->addHours($durationHours);
        $totalPrice = Court::HOURLY_RATE * $durationHours;
        unset($data['duration_hours']);

        DB::transaction(function () use ($data, $startAt, $endAt, $totalPrice) {
            $court = Court::whereKey($data['court_id'])->lockForUpdate()->firstOrFail();
            if (! $court->is_active) {
                throw ValidationException::withMessages(['court_id' => 'Esta quadra não está aceitando reservas.']);
            }

            if (! $this->courtIsAvailable($court, $startAt, $endAt)) {
                throw ValidationException::withMessages(['start_at' => 'Esse horário já está reservado. Escolha outro período.']);
            }

            Reservation::create([
                ...$data,
                'user_id' => null,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'total_price' => $totalPrice,
            ]);
        });

        return redirect()->route('courts')->with('success', 'Reserva solicitada por R$ '.number_format($totalPrice, 2, ',', '.').'. Aguarde a confirmação da equipe.');
    }

    public function cancelReservation(Reservation $reservation)
    {
        abort_unless(Auth::user()->is_admin || $reservation->user_id === Auth::id(), 403);
        abort_if($reservation->status === 'cancelled', 422, 'Esta reserva já foi cancelada.');

        $reservation->update(['status' => 'cancelled']);

        return back()->with('success', 'Reserva cancelada.');
    }

    public function updateReservation(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'cancelled'])],
        ]);

        DB::transaction(function () use ($reservation, $data) {
            $court = Court::whereKey($reservation->court_id)->lockForUpdate()->firstOrFail();

            if ($data['status'] !== 'cancelled') {
                $overlap = Reservation::where('court_id', $court->id)
                    ->where('id', '!=', $reservation->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->where('start_at', '<', $reservation->end_at)
                    ->where('end_at', '>', $reservation->start_at)
                    ->exists();

                if ($overlap) {
                    throw ValidationException::withMessages(['status' => 'Não é possível reativar esta reserva: o horário já foi ocupado.']);
                }
            }

            $reservation->update($data);
        });

        return back()->with('success', 'Situação da reserva atualizada.');
    }

    public function updateReservationPayment(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(Reservation::PAYMENT_STATUSES))],
        ]);

        $reservation->update($data);

        return back()->with('success', 'Pagamento atualizado.');
    }

    public function updateReservationDetails(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'court_id' => ['required', 'exists:courts,id'],
            'start_at' => ['required', 'date'],
            'duration_hours' => ['required', 'integer', 'between:1,3'],
            'players_count' => ['required', 'integer', 'between:2,8'],
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'guest_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $startAt = Carbon::parse($data['start_at']);
        $endAt = $startAt->copy()->addHours((int) $data['duration_hours']);
        $totalPrice = Court::HOURLY_RATE * (int) $data['duration_hours'];

        DB::transaction(function () use ($data, $reservation, $startAt, $endAt, $totalPrice) {
            $court = Court::whereKey($data['court_id'])->lockForUpdate()->firstOrFail();
            $scheduleChanged = $court->id !== $reservation->court_id
                || ! $reservation->start_at->equalTo($startAt)
                || ! $reservation->end_at->equalTo($endAt);

            if (! $court->is_active && $scheduleChanged) {
                throw ValidationException::withMessages(['court_id' => 'Esta quadra não está aceitando reservas.']);
            }

            if ($scheduleChanged && ! $this->courtIsAvailable($court, $startAt, $endAt, $reservation->id)) {
                throw ValidationException::withMessages(['start_at' => 'Esse horário já está reservado. Escolha outro período.']);
            }

            $reservation->update([
                'court_id' => $court->id,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'] ?? null,
                'guest_phone' => $data['guest_phone'],
                'start_at' => $startAt,
                'end_at' => $endAt,
                'players_count' => $data['players_count'],
                'notes' => $data['notes'] ?? null,
                'total_price' => $totalPrice,
            ]);
        });

        return back()->with('success', 'Dados da reserva atualizados.');
    }

    public function deleteReservation(Reservation $reservation)
    {
        $reservation->delete();

        return back()->with('success', 'Reserva excluída permanentemente.');
    }

    public function manageCourts()
    {
        return view('manage-courts', [
            'courts' => Court::orderBy('name')->get(),
            'hourlyRate' => Court::HOURLY_RATE,
        ]);
    }

    public function storeCourt(Request $request)
    {
        Court::create($this->validateCourt($request));

        return back()->with('success', 'Quadra cadastrada.');
    }

    public function updateCourt(Request $request, Court $court)
    {
        $court->update($this->validateCourt($request));

        return back()->with('success', 'Quadra atualizada.');
    }

    public function team()
    {
        return view('team', ['teamMembers' => User::where('role', 'admin')->orderBy('name')->get()]);
    }

    public function storeTeamMember(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([...$data, 'role' => 'admin']);

        return back()->with('success', 'Conta da equipe criada.');
    }

    public function deleteTeamMember(User $member)
    {
        abort_unless($member->is_admin, 404);
        abort_if((int) $member->id === (int) Auth::id(), 422, 'Você não pode excluir sua própria conta.');

        DB::transaction(function () use ($member) {
            $member = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
            abort_unless($member->is_admin, 404);
            abort_if((int) $member->id === (int) Auth::id(), 422, 'Você não pode excluir sua própria conta.');

            Reservation::where('user_id', $member->id)->get()->each(function (Reservation $reservation) use ($member) {
                $reservation->update([
                    'user_id' => null,
                    'guest_name' => $reservation->guest_name ?: $member->name,
                    'guest_email' => $reservation->guest_email ?: $member->email,
                    'guest_phone' => $reservation->guest_phone ?: $member->phone,
                ]);
            });

            $member->delete();
        });

        return back()->with('success', 'Conta da equipe excluída. O histórico de reservas foi mantido.');
    }

    private function validateCourt(Request $request): array
    {
        return [
            ...$request->validate([
                'name' => 'required|string|max:100',
                'description' => 'nullable|string|max:500',
                'is_active' => 'required|boolean',
            ]),
            'hourly_rate' => Court::HOURLY_RATE,
        ];
    }

    private function courtIsAvailable(Court $court, Carbon $startAt, Carbon $endAt, ?int $ignoreReservationId = null): bool
    {
        return ! Reservation::where('court_id', $court->id)
            ->when($ignoreReservationId, fn ($query) => $query->where('id', '!=', $ignoreReservationId))
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('start_at', '<', $endAt)
            ->where('end_at', '>', $startAt)
            ->exists();
    }
}
