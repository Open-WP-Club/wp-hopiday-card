(() => {
    'use strict';

    const dayMs = 86400000;
    const iso = (date) => date.toISOString().slice(0, 10);
    const addDays = (date, days) => new Date(date.getTime() + days * dayMs);
    const weekdays = {
        bg: ['нд', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'],
        en: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
    };
    const months = {
        bg: ['яну', 'фев', 'мар', 'апр', 'май', 'юни', 'юли', 'авг', 'сеп', 'окт', 'ное', 'дек'],
        en: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    };

    function siteToday(timezone) {
        const offset = /^([+-])(\d{2}):(\d{2})$/.exec(timezone);
        if (offset) {
            const minutes = Number(offset[2]) * 60 + Number(offset[3]);
            return iso(new Date(Date.now() + minutes * 60000 * (offset[1] === '-' ? -1 : 1)));
        }
        const parts = new Intl.DateTimeFormat('en', {
            timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit',
        }).formatToParts(new Date());
        const values = Object.fromEntries(parts.map(({type, value}) => [type, value]));
        return [values.year, values.month, values.day].join('-');
    }

    function schedule(weekdays, open, closed) {
        const isWorking = (date) => !closed.includes(iso(date))
            && (open.includes(iso(date)) || weekdays.includes(date.getUTCDay()));

        function after(date, remaining) {
            if (!weekdays.length) {
                return open.filter((day) => day >= iso(date) && !closed.includes(day))
                    .map((day) => new Date(day + 'T00:00:00Z'))[remaining - 1] || null;
            }
            // Each week contains a working day unless a date exception removes it.
            const limit = 7 * (remaining + closed.length);
            for (let offset = 0; offset < limit; offset++) {
                const candidate = addDays(date, offset);
                if (isWorking(candidate) && --remaining === 0) {
                    return candidate;
                }
            }
            return null;
        }
        return {isWorking, after};
    }

    function arrival(sent, delay, delivery) {
        if (!sent) return null;
        return delay === 0
            ? delivery.after(sent, 1)
            : delivery.after(addDays(sent, 1), delay);
    }

    function calendarLength(today, config, dispatch) {
        const dates = [config.end, ...config.closed, ...config.open, ...config.delivery_closed, ...config.delivery_open];
        const latest = dates.reduce((last, date) => date > last ? date : last, iso(today));
        const lastException = new Date(latest + 'T00:00:00Z');
        const nextDispatch = dispatch.after(lastException, 1);
        const last = nextDispatch ?? lastException;
        // Show at least two weeks and include a full week after the schedule resumes.
        return Math.max(14, (last - today) / dayMs + 7);
    }

    function setup(root) {
        const config = JSON.parse(root.dataset.schedule);
        const dialog = root.querySelector('dialog');
        if (typeof dialog.showModal !== 'function') return;
        const trigger = root.querySelector('.wphc-trigger');
        const calendar = root.querySelector('.wphc-days');
        const previous = dialog.querySelector('[data-prev]');
        const next = dialog.querySelector('[data-next]');
        const pageSize = 14;
        const dispatch = schedule(config.dispatch, config.open, config.closed);
        const delivery = schedule(config.delivery, config.delivery_open, config.delivery_closed);
        const sessionKey = 'wphc-shown-' + config.campaign;
        let todayKey;
        let returnFocus;
        let selectedDate;
        let page = 0;
        let language = config.language;
        try {
            const preference = sessionStorage.getItem('wphc-language');
            if (preference === 'en' || preference === 'bg') language = preference;
        } catch {
            // The configured language works without session storage.
        }
        const originalText = Array.from(dialog.querySelectorAll('[data-text]'), (element) => [
            element, element.textContent,
        ]);

        function localize() {
            const english = language === 'en';
            const copy = config.copy[language];
            const text = config.english;
            root.lang = language;
            dialog.lang = language;
            for (const element of root.querySelectorAll('[data-copy]')) {
                const value = copy[element.dataset.copy];
                element.textContent = value;
                element.hidden = !value;
            }
            for (const [element, bulgarian] of originalText) {
                element.textContent = english ? text[element.dataset.text] : bulgarian;
            }
            dialog.querySelector('.wphc-dismiss button').setAttribute('aria-label', english ? text.close : 'Затвори');
            calendar.setAttribute('aria-label', english ? text.choose : 'Изберете дата на поръчката');
            previous.setAttribute('aria-label', english ? text.prev : 'Предишни дати');
            next.setAttribute('aria-label', english ? text.next : 'Следващи дати');
            dialog.querySelector('.wphc-languages').setAttribute('aria-label', english ? text.language : 'Език');
            for (const button of dialog.querySelectorAll('[data-language]')) {
                button.setAttribute('aria-pressed', String(button.dataset.language === language));
            }
        }

        function dateLabel(date) {
            if (!date) return language === 'en' ? 'No scheduled date' : 'Няма обявена дата';
            const weekday = weekdays[language][date.getUTCDay()];
            if (language === 'en') return weekday + ', ' + months.en[date.getUTCMonth()] + ' ' + date.getUTCDate();
            return weekday + ', ' + iso(date).slice(8) + '.' + iso(date).slice(5, 7);
        }

        for (const button of dialog.querySelectorAll('[data-language]')) {
            button.addEventListener('click', () => {
                if (language === button.dataset.language) return;
                language = button.dataset.language;
                try {
                    sessionStorage.setItem('wphc-language', language);
                } catch {
                    // Switching still works on this page.
                }
                localize();
                update(true);
            });
        }
        previous.addEventListener('click', () => {
            page--;
            update(true);
            if (previous.disabled) next.focus();
        });
        next.addEventListener('click', () => {
            page++;
            update(true);
            if (next.disabled) previous.focus();
        });
        localize();

        function update(force = false) {
            const current = siteToday(config.timezone);
            const visible = (!config.start || current >= config.start) && (!config.end || current <= config.end);
            root.hidden = !visible;
            if (!visible) {
                if (dialog.open) dialog.close();
                return false;
            }
            if (todayKey === current && !force) return true;
            if (todayKey !== current) {
                todayKey = current;
                selectedDate = current;
                page = 0;
            }

            const today = new Date(current + 'T00:00:00Z');
            const length = calendarLength(today, config, dispatch);
            const start = page * pageSize;
            const dates = Array.from({length: Math.min(pageSize, length - start)}, (_, index) => addDays(today, start + index));
            previous.disabled = page === 0;
            next.disabled = start + pageSize >= length;
            const monthLabel = (date) => months[language][date.getUTCMonth()] + (language === 'bg' ? '. ' : ' ') + date.getUTCFullYear();
            const first = monthLabel(dates[0]);
            const last = monthLabel(dates[dates.length - 1]);
            root.querySelector('[data-month]').textContent = first === last ? first : first + ' – ' + last;
            calendar.replaceChildren();

            const english = language === 'en';
            const todayLabel = english ? 'today' : 'днес';

            function select(date) {
                selectedDate = iso(date);
                for (const day of calendar.children) {
                    day.setAttribute('aria-pressed', String(day.dataset.date === selectedDate));
                }
                const sent = dispatch.after(date, 1);
                dialog.querySelector('[data-selection]').textContent =
                    english
                        ? 'If you order ' + (iso(date) === current ? 'today' : 'on ' + dateLabel(date))
                        : 'Ако поръчате ' + (iso(date) === current ? 'днес' : 'на ' + dateLabel(date));
                dialog.querySelector('[data-dispatch]').textContent = dateLabel(sent);
                dialog.querySelector('[data-office]').textContent = dateLabel(arrival(sent, config.office, delivery));
                dialog.querySelector('[data-address]').textContent = dateLabel(arrival(sent, config.address, delivery));
            }

            for (const date of dates) {
                const working = dispatch.isWorking(date);
                const button = document.createElement('button');
                const weekday = document.createElement('span');
                const number = document.createElement('strong');
                button.type = 'button';
                button.className = 'wphc-day';
                button.dataset.working = String(working);
                button.dataset.date = iso(date);
                button.setAttribute('aria-label', [
                    dateLabel(date), ...(iso(date) === current ? [todayLabel] : []),
                    working ? (english ? 'dispatch day' : 'изпращаме') : (english ? 'no dispatch' : 'не изпращаме'),
                ].join(', '));
                if (iso(date) === current) button.setAttribute('aria-current', 'date');
                weekday.textContent = iso(date) === current ? todayLabel : weekdays[language][date.getUTCDay()];
                number.textContent = date.getUTCDate();
                button.append(weekday, number);
                button.addEventListener('click', () => select(date));
                calendar.append(button);
            }
            select(new Date(selectedDate + 'T00:00:00Z'));
            return true;
        }

        function open() {
            if (!update() || dialog.open) return;
            returnFocus = document.activeElement;
            dialog.showModal();
            try {
                sessionStorage.setItem(sessionKey, '1');
            } catch {
                // Storage may be disabled in the visitor's browser.
            }
        }

        trigger.addEventListener('click', open);
        dialog.addEventListener('close', () => returnFocus?.focus());
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) update();
        });
        setInterval(update, 60000);

        if (update() && config.auto) {
            try {
                if (!sessionStorage.getItem(sessionKey)) open();
            } catch {
                // Manual opening remains available without session storage.
            }
        }
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = {schedule, arrival, siteToday, calendarLength};
    } else {
        document.querySelectorAll('.wphc[data-schedule]').forEach(setup);
    }
})();
