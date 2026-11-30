import { Passkeys } from '@laravel/passkeys';

window.Passkeys = Passkeys;
window.dispatchEvent(new CustomEvent('passkeys:ready'));

const clock = new Intl.DateTimeFormat('en', { hour: 'numeric', minute: '2-digit' });
const day = new Intl.DateTimeFormat('en', { weekday: 'short', month: 'short', day: 'numeric' });
const weekday = new Intl.DateTimeFormat('en', { weekday: 'short' });

/**
 * An ISO timestamp in the visitor's own time zone: "today, 3:40 PM".
 * Compact, for the narrow space under a stop: "3:40 PM" or "Tue 3:40 PM".
 */
window.localTime = (iso, compact = false) => {
    const date = new Date(iso);
    const isToday = date.toDateString() === new Date().toDateString();

    if (compact) {
        return isToday ? clock.format(date) : `${weekday.format(date)} ${clock.format(date)}`;
    }

    return `${isToday ? 'today' : day.format(date)}, ${clock.format(date)}`;
};
