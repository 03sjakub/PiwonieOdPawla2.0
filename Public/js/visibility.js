document.addEventListener('change', function (event) {
    const checkbox = event.target;

    if (!checkbox.classList || !checkbox.classList.contains('visibility-toggle')) {
        return;
    }

    const newState = checkbox.checked ? 1 : 0;

    const formData = new FormData();
    formData.append('peonyId', checkbox.dataset.id);
    formData.append('visibility', newState);

    fetch('updateVisibility', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                showToast('Nie udało się zmienić widoczności');
                checkbox.checked = !newState;
            }
        })
        .catch(() => {
            showToast('Błąd połączenia');
            checkbox.checked = !newState;
        });
});