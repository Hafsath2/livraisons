document.addEventListener('DOMContentLoaded', function() {
    // Gestion disponibilité
    const toggleBtn = document.getElementById('toggleDisponibilite');
    const statusText = document.getElementById('statusText');
    
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            const isAvailable = this.classList.contains('available');
            
            fetch('../../api/toggle_disponibilite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    disponible: !isAvailable
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.disponible) {
                        this.classList.remove('unavailable');
                        this.classList.add('available');
                        statusText.textContent = 'Disponible';
                    } else {
                        this.classList.remove('available');
                        this.classList.add('unavailable');
                        statusText.textContent = 'Indisponible';
                    }
                }
            })
            .catch(error => console.error('Erreur:', error));
        });
    }

    // Auto-refresh des commandes disponibles
    if (window.location.pathname.includes('disponibles.php')) {
        setInterval(() => {
            fetch('?refresh=1')
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.row');
                    if (newContent) {
                        document.querySelector('.row').innerHTML = newContent.innerHTML;
                    }
                });
        }, 30000); // Refresh toutes les 30 secondes
    }
});