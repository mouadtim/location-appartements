(function () {
    'use strict';

    var calendar = document.getElementById('availability-calendar');
    if (!calendar) {
        return;
    }

    var monthTitle = calendar.querySelector('[data-calendar-month]');
    var grid = calendar.querySelector('[data-calendar-grid]');
    var hint = calendar.querySelector('[data-calendar-hint]');
    var startInput = document.getElementById(calendar.dataset.startInput);
    var endInput = document.getElementById(calendar.dataset.endInput);
    var selectable = Boolean(startInput && endInput);
    var periods = [];

    try {
        var parsedPeriods = JSON.parse(calendar.dataset.bookedPeriods || '[]');
        if (Array.isArray(parsedPeriods)) {
            periods = parsedPeriods.filter(function (period) {
                return period && /^\d{4}-\d{2}-\d{2}$/.test(period.start_date)
                    && /^\d{4}-\d{2}-\d{2}$/.test(period.end_date)
                    && period.start_date < period.end_date;
            });
        }
    } catch (error) {
        console.error('Could not read apartment availability periods.', error);
    }

    var weekdays = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
    var monthFormatter = new Intl.DateTimeFormat('fr-FR', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC'
    });
    var dateFormatter = new Intl.DateTimeFormat('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC'
    });
    var displayMonth = dateFromIso(
        selectable && startInput.value ? startInput.value : currentDateIso()
    );
    displayMonth.setUTCDate(1);

    function toIsoDate(year, month, day) {
        return year + '-' + String(month + 1).padStart(2, '0') + '-'
            + String(day).padStart(2, '0');
    }

    function dateFromIso(value) {
        var parts = value.split('-').map(Number);
        return new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
    }

    function currentDateIso() {
        var now = new Date();
        return toIsoDate(now.getFullYear(), now.getMonth(), now.getDate());
    }

    function nextDateIso(value) {
        var date = dateFromIso(value);
        date.setUTCDate(date.getUTCDate() + 1);
        return toIsoDate(date.getUTCFullYear(), date.getUTCMonth(), date.getUTCDate());
    }

    function overlapsBookedPeriod(start, end) {
        return periods.some(function (period) {
            return start < period.end_date && period.start_date < end;
        });
    }

    function unavailableForArrival(date) {
        return periods.some(function (period) {
            return period.start_date <= date && date < period.end_date;
        });
    }

    function validDeparture(date) {
        return selectable
            && startInput.value !== ''
            && date > startInput.value
            && !overlapsBookedPeriod(startInput.value, date);
    }

    function isSelectedRange(date) {
        return selectable
            && startInput.value !== ''
            && endInput.value !== ''
            && validDeparture(endInput.value)
            && startInput.value <= date
            && date <= endInput.value;
    }

    function createDayCell(date, visibleMonth, today) {
        var isArrivalStep = !selectable || !startInput.value
            || (endInput.value !== '' && validDeparture(endInput.value));
        var isSelectableDay = false;
        var unavailable = true;

        if (selectable) {
            if (isArrivalStep) {
                unavailable = date < today || unavailableForArrival(date);
                isSelectableDay = !unavailable;
            } else {
                unavailable = !validDeparture(date);
                isSelectableDay = !unavailable;
            }
        } else {
            unavailable = date < today || unavailableForArrival(date);
        }

        var element = selectable
            ? document.createElement('button')
            : document.createElement('span');
        if (selectable) {
            element.type = 'button';
            element.disabled = !isSelectableDay;
        }
        element.className = 'availability-day';
        element.textContent = date.slice(-2).replace(/^0/, '');

        if (!visibleMonth) {
            element.classList.add('is-outside-month');
        }
        if (unavailable) {
            element.classList.add('is-unavailable');
        } else {
            element.classList.add('is-available');
        }
        if (date === today) {
            element.classList.add('is-today');
        }
        if (isSelectedRange(date)) {
            element.classList.add('is-in-range');
        }
        if (selectable && date === startInput.value) {
            element.classList.add('is-range-start');
        }
        if (selectable && date === endInput.value) {
            element.classList.add('is-range-end');
        }

        var dateObject = dateFromIso(date);
        element.setAttribute('aria-label', dateFormatter.format(dateObject));
        if (selectable) {
            element.setAttribute('aria-pressed', isSelectedRange(date) ? 'true' : 'false');
            element.addEventListener('click', function () {
                chooseDate(date);
            });
        }

        return element;
    }

    function render() {
        var year = displayMonth.getUTCFullYear();
        var month = displayMonth.getUTCMonth();
        var firstDay = new Date(Date.UTC(year, month, 1));
        var daysInMonth = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
        var leadingDays = (firstDay.getUTCDay() + 6) % 7;
        var today = currentDateIso();
        var fragment = document.createDocumentFragment();

        monthTitle.textContent = monthFormatter.format(firstDay);
        weekdays.forEach(function (weekday) {
            var header = document.createElement('span');
            header.className = 'availability-weekday';
            header.textContent = weekday;
            header.setAttribute('role', 'columnheader');
            fragment.appendChild(header);
        });

        var totalCells = Math.ceil((leadingDays + daysInMonth) / 7) * 7;
        for (var index = 0; index < totalCells; index += 1) {
            var day = index - leadingDays + 1;
            var cellDate;
            var visibleMonth = true;
            if (day < 1) {
                var previousMonth = new Date(Date.UTC(year, month, 0));
                cellDate = toIsoDate(
                    previousMonth.getUTCFullYear(),
                    previousMonth.getUTCMonth(),
                    previousMonth.getUTCDate() + day
                );
                visibleMonth = false;
            } else if (day > daysInMonth) {
                var nextMonthDate = new Date(Date.UTC(year, month + 1, day - daysInMonth));
                cellDate = toIsoDate(
                    nextMonthDate.getUTCFullYear(),
                    nextMonthDate.getUTCMonth(),
                    nextMonthDate.getUTCDate()
                );
                visibleMonth = false;
            } else {
                cellDate = toIsoDate(year, month, day);
            }
            var cell = createDayCell(cellDate, visibleMonth, today);
            cell.setAttribute('role', 'gridcell');
            fragment.appendChild(cell);
        }

        grid.replaceChildren(fragment);

        if (!selectable) {
            hint.textContent = 'Les jours grisés sont passés, demandés ou réservés.';
        } else if (!startInput.value || endInput.value) {
            hint.textContent = 'Sélectionnez votre date d’arrivée.';
        } else {
            hint.textContent = 'Choisissez ensuite votre date de départ.';
        }
    }

    function chooseDate(date) {
        var choosingArrival = !startInput.value
            || (endInput.value !== '' && validDeparture(endInput.value));
        if (choosingArrival) {
            if (date < currentDateIso() || unavailableForArrival(date)) {
                return;
            }
            startInput.value = date;
            endInput.value = '';
            endInput.min = nextDateIso(date);
            displayMonth = dateFromIso(date);
            displayMonth.setUTCDate(1);
        } else if (validDeparture(date)) {
            endInput.value = date;
        } else if (!unavailableForArrival(date) && date >= currentDateIso()) {
            startInput.value = date;
            endInput.value = '';
            endInput.min = nextDateIso(date);
            displayMonth = dateFromIso(date);
            displayMonth.setUTCDate(1);
        }
        render();
    }

    function syncFromInputs() {
        startInput.setCustomValidity('');
        endInput.setCustomValidity('');
        if (startInput.value) {
            endInput.min = nextDateIso(startInput.value);
            displayMonth = dateFromIso(startInput.value);
            displayMonth.setUTCDate(1);
        }
        render();
    }

    calendar.querySelector('[data-calendar-previous]').addEventListener('click', function () {
        displayMonth.setUTCMonth(displayMonth.getUTCMonth() - 1);
        render();
    });

    calendar.querySelector('[data-calendar-next]').addEventListener('click', function () {
        displayMonth.setUTCMonth(displayMonth.getUTCMonth() + 1);
        render();
    });

    if (selectable) {
        startInput.addEventListener('change', syncFromInputs);
        endInput.addEventListener('change', syncFromInputs);
        var form = startInput.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                var valid = startInput.value >= currentDateIso()
                    && validDeparture(endInput.value);
                startInput.setCustomValidity(
                    valid || !unavailableForArrival(startInput.value)
                        ? ''
                        : 'Cette date d’arrivée n’est pas disponible.'
                );
                endInput.setCustomValidity(
                    valid || !endInput.value
                        ? ''
                        : 'Cette période chevauche une demande ou une réservation existante.'
                );
                if (!valid) {
                    event.preventDefault();
                    form.reportValidity();
                }
            });
        }
    }

    render();
})();
