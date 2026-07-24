const menuButton = document.getElementById('menuButton');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

function closeMenu() {
    sidebar?.classList.remove('open');
    overlay?.classList.remove('show');
}

menuButton?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
    overlay?.classList.toggle('show');
});

overlay?.addEventListener('click', closeMenu);

const recurringInput = document.getElementById('recorrente');
const recurrenceFields = document.getElementById('recurrenceFields');
function updateRecurrenceFields() {
    recurrenceFields?.classList.toggle('is-hidden', !recurringInput?.checked);
}
recurringInput?.addEventListener('change', updateRecurrenceFields);
updateRecurrenceFields();

document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
        const message = element.getAttribute('data-confirm') || 'Confirma esta ação?';

        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
});
