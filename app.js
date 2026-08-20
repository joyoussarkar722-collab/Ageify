/**
 * Chronos Client Engine - Reactive UI & Dynamic Real-time Calculations
 */
document.addEventListener('DOMContentLoaded', () => {
    // --- State Management ---
    const state = {
        startDate: null,
        endDate: null,
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
        currentAnalysis: null,
        timerInterval: null
    };

    // --- DOM Elements ---
    const calcForm = document.getElementById('calcForm');
    const manipForm = document.getElementById('manipForm');
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');
    const tzSelect = document.getElementById('timezone');
    const themeToggle = document.getElementById('themeToggle');
    const btnSetNow = document.getElementById('btnSetNow');

    // Hero Elements
    const dispYears = document.getElementById('dispYears');
    const dispMonths = document.getElementById('dispMonths');
    const dispDays = document.getElementById('dispDays');
    const dispClock = document.getElementById('dispClock');

    // Stats
    const aggDays = document.getElementById('aggDays');
    const aggWeeks = document.getElementById('aggWeeks');
    const aggHours = document.getElementById('aggHours');
    const aggSeconds = document.getElementById('aggSeconds');

    // --- Initialization ---
    initTimezones();
    initDefaultDates();
    setupTabNavigation();
    setupThemeSystem();
    bindEvents();
    executeFullCalculation(); // Initial run

    // --- Core Functions ---

    function initTimezones() {
        const standardTimezones = [
            'UTC', 'America/New_York', 'America/Chicago', 'America/Denver', 
            'America/Los_Angeles', 'Europe/London', 'Europe/Paris', 
            'Asia/Tokyo', 'Asia/Dubai', 'Asia/Singapore', 'Australia/Sydney'
        ];
        
        const userTz = state.timezone;
        if (!standardTimezones.includes(userTz)) {
            standardTimezones.unshift(userTz);
        }

        tzSelect.innerHTML = standardTimezones
            .map(tz => `<option value="${tz}" ${tz === userTz ? 'selected' : ''}>${tz}</option>`)
            .join('');
    }

    function initDefaultDates() {
        const now = new Date();
        const past = new Date(now.getFullYear() - 25, now.getMonth(), now.getDate(), 9, 30);
        
        startDateInput.value = formatDateTimeLocal(past);
        endDateInput.value = formatDateTimeLocal(now);
        
        document.getElementById('manipBaseDate').value = formatDateTimeLocal(now);
    }

    function formatDateTimeLocal(date) {
        const pad = (n) => String(n).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    }

    function setupTabNavigation() {
        const segments = document.querySelectorAll('.segment-btn');
        const panes = document.querySelectorAll('.tab-pane');

        segments.forEach(btn => {
            btn.addEventListener('click', () => {
                segments.forEach(s => s.classList.remove('active'));
                panes.forEach(p => p.classList.remove('active'));

                btn.classList.add('active');
                const targetPane = document.getElementById(btn.dataset.target);
                if (targetPane) targetPane.classList.add('active');
            });
        });
    }

    function setupThemeSystem() {
        const currentTheme = localStorage.getItem('chronos-theme') || 'dark';
        document.documentElement.setAttribute('data-theme', currentTheme);

        themeToggle.addEventListener('click', () => {
            const activeTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = activeTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('chronos-theme', newTheme);
        });
    }

    function bindEvents() {
        calcForm.addEventListener('submit', (e) => {
            e.preventDefault();
            executeFullCalculation();
        });

        btnSetNow.addEventListener('click', () => {
            endDateInput.value = formatDateTimeLocal(new Date());
            executeFullCalculation();
        });

        manipForm.addEventListener('submit', handleManipulation);
    }

    async function executeFullCalculation() {
        const startVal = startDateInput.value;
        const endVal = endDateInput.value || 'now';
        const tzVal = tzSelect.value;

        if (!startVal) return;

        try {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'calculate',
                    start_date: startVal,
                    end_date: endVal,
                    timezone: tzVal
                })
            });

            const res = await response.json();
            if (res.status === 'success') {
                state.currentAnalysis = res.data;
                renderAnalysis(res.data);
                startLiveTicking(new Date(startVal), tzVal);
            } else {
                alert(`API Error: ${res.message}`);
            }
        } catch (error) {
            console.error('Calculation pipeline failed:', error);
        }
    }

    function renderAnalysis(data) {
        const { breakdown, aggregates, milestones, biology, planetary, cultural } = data;

        // Breakdown Update
        dispYears.textContent = breakdown.years;
        dispMonths.textContent = breakdown.months;
        dispDays.textContent = breakdown.days;
        dispClock.textContent = `${String(breakdown.hours).padStart(2, '0')}h ${String(breakdown.minutes).padStart(2, '0')}m ${String(breakdown.seconds).padStart(2, '0')}s`;

        // Aggregates
        aggDays.textContent = aggregates.total_days.toLocaleString();
        aggWeeks.textContent = aggregates.total_weeks.toLocaleString();
        aggHours.textContent = aggregates.total_hours.toLocaleString();
        aggSeconds.textContent = aggregates.total_seconds.toLocaleString();

        // Milestones
        document.getElementById('turningAge').textContent = milestones.next_birthday_in.turning_age;
        document.getElementById('nextBdayCountdown').textContent = `${milestones.next_birthday_in.days} days, ${milestones.next_birthday_in.hours} hours away`;
        document.getElementById('goldenBdayText').textContent = `Turning ${milestones.golden_birthday.turning_age} on ${milestones.golden_birthday.date} (${milestones.golden_birthday.passed ? 'Passed' : 'Upcoming'})`;
        document.getElementById('tenKDayText').textContent = `${milestones.ten_thousand_days.date} (${milestones.ten_thousand_days.passed ? 'Achieved' : 'Pending'})`;

        // Biology
        document.getElementById('bioHeartbeats').textContent = biology.heartbeats.toLocaleString();
        document.getElementById('bioBreaths').textContent = biology.breaths.toLocaleString();
        document.getElementById('bioSleep').textContent = `${biology.sleep_hours.toLocaleString()} hrs`;
        document.getElementById('bioBlinks').textContent = biology.blinks.toLocaleString();

        // Planetary
        const pList = document.getElementById('planetaryList');
        pList.innerHTML = Object.entries(planetary).map(([planet, details]) => `
            <div class="planet-row">
                <span class="planet-name">🪐 ${planet}</span>
                <span class="planet-age">${details.age} <small>years</small></span>
            </div>
        `).join('');

        // Cultural / Astro
        document.getElementById('zodiacSymbol').textContent = cultural.western_zodiac.symbol;
        document.getElementById('zodiacName').textContent = cultural.western_zodiac.name;
        document.getElementById('zodiacElement').textContent = `Element: ${cultural.western_zodiac.element}`;
        document.getElementById('chineseZodiac').textContent = cultural.chinese_zodiac;
        document.getElementById('birthstone').textContent = cultural.birthstone;
        document.getElementById('lifePath').textContent = `Path ${cultural.life_path}`;
        document.getElementById('bornWeekday').textContent = data.weekday_stats.born_on;
    }

    function startLiveTicking(startDate, timezone) {
        if (state.timerInterval) clearInterval(state.timerInterval);

        state.timerInterval = setInterval(() => {
            const now = new Date();
            const diffMs = Math.max(0, now - startDate);
            const totalSeconds = Math.floor(diffMs / 1000);

            // Update live second counters smoothly without full API calls
            aggSeconds.textContent = totalSeconds.toLocaleString();
            
            const hours = Math.floor((totalSeconds % 86400) / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;

            dispClock.textContent = `${String(hours).padStart(2, '0')}h ${String(minutes).padStart(2, '0')}m ${String(seconds).padStart(2, '0')}s`;
        }, 1000);
    }

    async function handleManipulation(e) {
        e.preventDefault();
        const baseDate = document.getElementById('manipBaseDate').value;
        const op = document.getElementById('manipOp').value;
        const workdays = document.getElementById('manipWorkdays').value;
        const years = document.getElementById('shiftYears').value;
        const months = document.getElementById('shiftMonths').value;
        const days = document.getElementById('shiftDays').value;

        try {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'manipulate',
                    base_date: baseDate,
                    operation: op,
                    business_days: workdays === 'true',
                    years: parseInt(years) || 0,
                    months: parseInt(months) || 0,
                    days: parseInt(days) || 0,
                    timezone: state.timezone
                })
            });

            const res = await response.json();
            if (res.status === 'success') {
                const box = document.getElementById('manipResultBox');
                document.getElementById('manipOutputDate').textContent = res.data.result_date;
                document.getElementById('manipOutputWeekday').textContent = `Target Day: ${res.data.day_of_week}`;
                box.style.display = 'block';
            }
        } catch (error) {
            console.error('Date manipulation failed:', error);
        }
    }
});