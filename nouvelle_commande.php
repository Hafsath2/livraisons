<div class="container mt-5">
    <h2>Nouvelle Commande de Livraison</h2>
    <form action="process_commande.php" method="POST">
        <div class="mb-3">
            <label for="description" class="form-label">Description du colis</label>
            <textarea class="form-control" id="description" name="description" required></textarea>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="adresse_depart" class="form-label">Adresse de départ</label>
                <input type="text" class="form-control" id="adresse_depart" name="adresse_depart" required>
            </div>
            <div class="col-md-6 mb-3">
                <label for="adresse_arrivee" class="form-label">Adresse de destination</label>
                <input type="text" class="form-control" id="adresse_arrivee" name="adresse_arrivee" required>
            </div>
        </div>
        
        <div class="mb-3">
            <label for="montant" class="form-label">Montant estimé (fcfa)</label>
            <input type="number" step="0.01" class="form-control" id="montant" name="montant" required>
        </div>
        
        <button type="submit" class="btn btn-primary">Soumettre la commande</button>
    </form>
</div>