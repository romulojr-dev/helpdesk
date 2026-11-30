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

/**
 * Single-key shortcuts for the staff inbox. They stay out of the way while
 * typing, and can be turned off, as WCAG requires of one-key shortcuts.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('inboxShortcuts', () => ({
        help: false,
        enabled: localStorage.getItem('inbox-shortcuts') !== 'off',

        use(enabled) {
            this.enabled = enabled;
            localStorage.setItem('inbox-shortcuts', enabled ? 'on' : 'off');
        },

        handle(event) {
            if (!this.enabled || event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            if (event.target.closest('input, textarea, select, [contenteditable="true"]')) {
                return;
            }

            if (event.key === '/') {
                event.preventDefault();
                this.$root.querySelector('input[data-shortcut="search"], [data-shortcut="search"] input')?.focus();
            } else if (event.key === '?') {
                this.help = !this.help;
            } else if (event.key === 'j' || event.key === 'k') {
                this.move(event.key === 'j' ? 1 : -1);
            }
        },

        // The "selection" is real focus, so Enter opens the ticket without extra code.
        move(step) {
            const links = [...this.$root.querySelectorAll('[data-ticket-link]')];
            const current = links.indexOf(document.activeElement);
            const next = current === -1 ? 0 : Math.min(Math.max(current + step, 0), links.length - 1);

            links[next]?.focus();
        },
    }));
});
