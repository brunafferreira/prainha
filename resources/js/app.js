import './bootstrap';

const reservationForm = document.querySelector('[data-reservation-form]');

if (reservationForm) {
    const courtInput = reservationForm.querySelector('[name="court_id"]');
    const startInput = reservationForm.querySelector('[name="start_at"]');
    const durationInput = reservationForm.querySelector('[name="duration_hours"]');
    const message = reservationForm.querySelector('[data-availability-message]');
    const total = reservationForm.querySelector('[data-reservation-total]');
    const submit = reservationForm.querySelector('button[type="submit"]');
    const hourlyRate = Number(reservationForm.dataset.hourlyRate);
    let checkVersion = 0;

    const updateTotal = () => {
        const duration = Number(durationInput.value);

        total.textContent = Number.isInteger(duration) && duration >= 1 && duration <= 3
            ? new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
                .format(hourlyRate * duration)
            : 'Escolha o horário';
    };

    const checkAvailability = async () => {
        const version = ++checkVersion;
        const params = new URLSearchParams({
            court_id: courtInput.value,
            start_at: startInput.value,
            duration_hours: durationInput.value,
        });

        updateTotal();
        submit.disabled = true;

        if (!courtInput.value || !startInput.value || !durationInput.value) {
            message.textContent = 'Escolha uma quadra, o início e a duração para consultar a disponibilidade.';
            message.dataset.state = 'neutral';
            return;
        }

        message.textContent = 'Verificando disponibilidade...';
        message.dataset.state = 'checking';

        try {
            const response = await fetch(`${reservationForm.dataset.availabilityUrl}?${params}`, {
                headers: { Accept: 'application/json' },
            });
            const result = await response.json();

            if (version !== checkVersion) {
                return;
            }

            if (!response.ok) {
                message.textContent = result.message || 'Não foi possível verificar esse horário.';
                message.dataset.state = 'error';
                return;
            }

            message.textContent = result.message;
            message.dataset.state = result.available ? 'available' : 'unavailable';
            submit.disabled = !result.available;
        } catch {
            if (version === checkVersion) {
                message.textContent = 'Falha ao consultar a disponibilidade. Tente novamente.';
                message.dataset.state = 'error';
            }
        }
    };

    [courtInput, startInput, durationInput].forEach((input) => {
        input.addEventListener('change', checkAvailability);
    });

    document.querySelectorAll('.reservation-link').forEach((link) => {
        link.addEventListener('click', () => {
            courtInput.value = link.dataset.courtId;
            checkAvailability();
        });
    });

    checkAvailability();
}
