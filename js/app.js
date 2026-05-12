document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.ligne-card');
    const startBtn = document.getElementById('startBtn');

    if (cards.length) {
        const refreshButton = () => {
            const selected = document.querySelectorAll(
                '.ligne-card input:checked'
            ).length;

            if (startBtn) {
                startBtn.disabled = selected === 0;
            }
        };

        cards.forEach(card => {
            const input = card.querySelector('input');

            if (input.checked) {
                card.classList.add('active');
            }

            card.addEventListener('click', e => {
                e.preventDefault();

                input.checked = !input.checked;
                card.classList.toggle('active', input.checked);

                refreshButton();
            });
        });

        refreshButton();
    }

    const numberInputs = document.querySelectorAll(
        'input[type="number"]'
    );

    numberInputs.forEach(input => {
        input.addEventListener('input', () => {
            if (parseInt(input.value) < 0) {
                input.value = 0;
            }
        });
    });

    const forms = document.querySelectorAll('form');

    forms.forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button');

            if (btn) {
                btn.disabled = true;
                btn.style.opacity = '.7';
                btn.style.cursor = 'not-allowed';
            }
        });
    });
});