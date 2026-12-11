document.addEventListener('DOMContentLoaded', () => {
    initializeRoomFilters();
    initializeBookingValidation();
    initializeBookingEstimate();
});

function initializeRoomFilters() {
    const filterButtons = document.querySelectorAll('.filter-button[data-filter]');
    const roomCards = document.querySelectorAll('.room-card');
    const roomCounter = document.getElementById('room-counter');
    const emptyFilterMessage = document.getElementById('empty-filter-message');

    if (filterButtons.length === 0 || roomCounter === null) {
        return;
    }

    const applyFilter = (selectedFilter) => {
        let visibleCount = 0;

        roomCards.forEach((card) => {
            const isAvailable = card.dataset.available === '1';
            const capacity = Number(card.dataset.capacity);

            let matchesFilter = true;
            if (selectedFilter === 'available') {
                matchesFilter = isAvailable;
            } else if (selectedFilter === 'large') {
                matchesFilter = capacity >= 10;
            }

            card.hidden = !matchesFilter;
            if (matchesFilter) {
                visibleCount += 1;
            }
        });

        const label = visibleCount > 1 ? 'salles affichées' : 'salle affichée';
        roomCounter.textContent = `${visibleCount} ${label}`;

        if (emptyFilterMessage !== null) {
            emptyFilterMessage.hidden = visibleCount > 0;
        }
    };

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            filterButtons.forEach((otherButton) => {
                otherButton.classList.remove('active');
                otherButton.setAttribute('aria-pressed', 'false');
            });

            button.classList.add('active');
            button.setAttribute('aria-pressed', 'true');
            applyFilter(button.dataset.filter || 'all');
        });
    });
}

function initializeBookingValidation() {
    const bookingForm = document.getElementById('booking-form');
    if (bookingForm === null) {
        return;
    }

    const roomSelect = document.getElementById('room_id');
    const bookerNameInput = document.getElementById('booker_name');
    const hoursCountInput = document.getElementById('hours_count');

    const updateFieldFeedback = (field, isValid, message) => {
        const feedbackElement = document.getElementById(`${field.id}-feedback`);
        field.classList.toggle('field-valid', isValid);
        field.classList.toggle('field-invalid', !isValid);

        if (feedbackElement !== null) {
            feedbackElement.textContent = message;
            feedbackElement.classList.toggle('is-valid', isValid);
            feedbackElement.classList.toggle('is-invalid', !isValid);
        }
    };

    const validateRoomSelection = () => {
        const isSelected = roomSelect.value !== '';
        updateFieldFeedback(
            roomSelect,
            isSelected,
            isSelected ? 'Salle sélectionnée.' : 'Veuillez choisir une salle disponible.'
        );
    };

    const validateBookerName = () => {
        const trimmedName = bookerNameInput.value.trim();
        const isValid = trimmedName.length >= 2 && trimmedName.length <= 100;
        updateFieldFeedback(
            bookerNameInput,
            isValid,
            isValid ? 'Nom valide.' : 'Saisissez entre 2 et 100 caractères.'
        );
    };

    const validateHoursCount = () => {
        const parsedHours = Number(hoursCountInput.value);
        const isValid = Number.isInteger(parsedHours) && parsedHours >= 1 && parsedHours <= 8;
        updateFieldFeedback(
            hoursCountInput,
            isValid,
            isValid ? 'Durée valide.' : 'Indiquez un nombre entier entre 1 et 8 heures.'
        );
    };

    roomSelect.addEventListener('change', validateRoomSelection);
    roomSelect.addEventListener('blur', validateRoomSelection);

    bookerNameInput.addEventListener('input', validateBookerName);
    bookerNameInput.addEventListener('blur', validateBookerName);

    hoursCountInput.addEventListener('input', validateHoursCount);
    hoursCountInput.addEventListener('blur', validateHoursCount);
}

function initializeBookingEstimate() {
    const roomSelect = document.getElementById('room_id');
    const hoursCountInput = document.getElementById('hours_count');
    const estimateContainer = document.getElementById('booking-estimate');
    const estimateBreakdown = document.getElementById('estimate-breakdown');
    const estimateTotal = document.getElementById('estimate-total');

    if (
        roomSelect === null ||
        hoursCountInput === null ||
        estimateContainer === null ||
        estimateBreakdown === null ||
        estimateTotal === null
    ) {
        return;
    }

    const MEETING_DISCOUNT_THRESHOLD_HOURS = 4;
    const MEETING_DISCOUNT_RATE = 0.10;
    const TRAINING_TECHNICAL_SETUP_FEE = 45;

    const currencyFormatter = new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'EUR',
    });

    const formatEuro = (amount) => currencyFormatter.format(amount);

    const updateEstimate = () => {
        const selectedOption = roomSelect.options[roomSelect.selectedIndex];
        const hourlyRate = Number(selectedOption?.dataset.hourlyRate);
        const roomType = selectedOption?.dataset.roomType || '';
        const hoursCount = Number(hoursCountInput.value);

        const hasValidRoom = roomSelect.value !== '' && Number.isFinite(hourlyRate) && roomType !== '';
        const hasValidHours = Number.isInteger(hoursCount) && hoursCount >= 1 && hoursCount <= 8;

        if (!hasValidRoom || !hasValidHours) {
            estimateContainer.classList.remove('has-estimate');
            estimateBreakdown.textContent = 'Sélectionnez une salle et une durée valide pour afficher le détail du calcul.';
            estimateTotal.textContent = '—';
            return;
        }

        const baseCost = hourlyRate * hoursCount;
        let totalCost = baseCost;
        let breakdownText = `${hoursCount} h × ${formatEuro(hourlyRate)}/h`;

        if (roomType === 'meeting' && hoursCount > MEETING_DISCOUNT_THRESHOLD_HOURS) {
            const discountAmount = baseCost * MEETING_DISCOUNT_RATE;
            totalCost = baseCost - discountAmount;
            breakdownText = `${hoursCount} h × ${formatEuro(hourlyRate)}/h = ${formatEuro(baseCost)} − 10 % (${formatEuro(discountAmount)})`;
        } else if (roomType === 'training') {
            totalCost = baseCost + TRAINING_TECHNICAL_SETUP_FEE;
            breakdownText = `${hoursCount} h × ${formatEuro(hourlyRate)}/h + ${formatEuro(TRAINING_TECHNICAL_SETUP_FEE)} (forfait technique)`;
        }

        estimateContainer.classList.add('has-estimate');
        estimateBreakdown.textContent = breakdownText;
        estimateTotal.textContent = formatEuro(totalCost);
    };

    roomSelect.addEventListener('change', updateEstimate);
    hoursCountInput.addEventListener('input', updateEstimate);
    hoursCountInput.addEventListener('change', updateEstimate);

    updateEstimate();
}
