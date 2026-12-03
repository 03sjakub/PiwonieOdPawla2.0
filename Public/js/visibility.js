document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.visibility-toggle').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const self = this;
            const newState = this.checked ? 1 : 0;

            const formData = new FormData();
            formData.append('peonyId', this.dataset.id);
            formData.append('visibility', newState);

            fetch('updateVisibility', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        alert('Nie udało się zmienić widoczności');
                        self.checked = !newState;
                    }
                })
                .catch(() => {
                    alert('Błąd połączenia');
                });
        });
    });
});