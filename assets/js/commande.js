document.addEventListener('DOMContentLoaded', function() {
    // Écouteurs pour l'estimation en temps réel
    const formInputs = ['adresse_depart', 'adresse_arrivee', 'poids', 'dimensions'];
    formInputs.forEach(id => {
        document.getElementById(id).addEventListener('input', debounce(updateEstimation, 500));
    });

    // Validation du formulaire
    document.getElementById('commandeForm').addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validation simple côté client
        formInputs.forEach(id => {
            const input = document.getElementById(id);
            if (!input.value.trim()) {
                input.classList.add('is-invalid');
                isValid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert('Veuillez remplir tous les champs obligatoires');
        }
    });

    // Fonction d'estimation
    async function updateEstimation() {
        const formData = {
            depart: document.getElementById('adresse_depart').value,
            arrivee: document.getElementById('adresse_arrivee').value,
            poids: document.getElementById('poids').value,
            dimensions: document.getElementById('dimensions').value,
            fragile: document.getElementById('fragile').checked
        };

        // Simulation d'API (remplacer par un appel réel)
        try {
            document.getElementById('estimationProgress').style.width = '30%';
            
            // Ici vous feriez normalement un appel à votre API
            // const response = await axios.post('/api/estimation', formData);
            // Simulons une réponse après 1s :
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            const simulatedResponse = {
                montant: (Math.random() * 50 + 5).toFixed(2),
                delai: Math.floor(Math.random() * 5) + 1
            };
            
            document.getElementById('estimationResult').innerHTML = `
                <h4 class="estimation-value">${simulatedResponse.montant} €</h4>
                <p class="text-muted mb-0">Délai estimé: ${simulatedResponse.delai} jour(s)</p>
            `;
            document.getElementById('estimationProgress').style.width = '100%';
            
        } catch (error) {
            console.error("Erreur estimation:", error);
            document.getElementById('estimationResult').innerHTML = `
                <p class="text-danger">Impossible de calculer l'estimation</p>
            `;
        }
    }

    // Anti-rebond pour les événements input
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                func.apply(context, args);
            }, wait);
        };
    }
});