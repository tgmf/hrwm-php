// js/testInputs7.js - УПРОЩЕННАЯ ВЕРСЯ

document.addEventListener("DOMContentLoaded", function() {
    
    const inputs = document.querySelectorAll('.testInputs');
    let debounceTimer;

    const sendUpdateRequest = (event) => {
        const inputElement = event.target;
        const typeInput = inputElement.name;
        const valueInput = inputElement.value;
        
        if (!typeInput) return;

        clearTimeout(debounceTimer);

        debounceTimer = setTimeout(() => {
            const formData = new FormData();
            // --- УБРАЛИ id_test и id_user ---
            formData.append('typeInput', typeInput);
            formData.append('valueInput', valueInput);
            formData.append('action', 'update_input');

            console.log(`Отправка: ${typeInput} = "${valueInput}"`);

            fetch('https://helpseller.ru/__HR/processing/tests/testProc.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Сетевая ошибка: ' + response.statusText);
                }
                return response.text();
            })
            .then(data => {
                console.log('Ответ сервера:', data);
                inputElement.style.transition = 'background-color 0.2s';
                inputElement.style.backgroundColor = '#d4edda';
                setTimeout(() => {
                    inputElement.style.backgroundColor = '';
                }, 1200);
            })
            .catch(error => {
                console.error('Ошибка отправки:', error);
                inputElement.style.backgroundColor = '#f8d7da';
            });
        }, 500);
    };
    
    inputs.forEach(function(input) {
        input.addEventListener('input', sendUpdateRequest);
    });
});