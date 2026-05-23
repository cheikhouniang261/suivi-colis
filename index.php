<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Suivi de Colis</title>

  <!-- On relie le fichier CSS séparé -->
  <link rel="stylesheet" href="style.css" />
</head>
<body>

<div class="conteneur">

  <h1>📦 Application de Suivi de Colis</h1>
  <h2>Ajouter un colis</h2>
  <div id="message-retour"></div>
  <form onsubmit="ajouterColis(event)">
    <div class="champ">
      <label for="numero">Numéro de suivi :</label>
      <input type="text" id="numero" placeholder="Ex : TRK-001" />
    </div>
    <div class="champ">
      <label for="client">Nom du client :</label>
      <input type="text" id="client" placeholder="Ex : Jean Dupont" />
    </div>
    <div class="champ">
      <label for="telephone">Téléphone :</label>
      <input type="tel" id="telephone" placeholder="Ex : 0612345678" />
    </div>
    <div class="champ">
      <label for="description">Description du colis :</label>
      <textarea id="description" placeholder="Ex : Carton 5kg, fragile"></textarea>
    </div>
    <div class="champ">
      <label for="statut">Statut :</label>
      <select id="statut">
        <option value="En attente">En attente</option>
        <option value="En cours">En cours</option>
        <option value="Livré">Livré</option>
      </select>
    </div>
    <button type="submit">➕ Enregistrer le colis</button>
  </form>
  <h2>Liste des colis</h2>
  <div id="zone-recherche">
    <input
      type="text"
      id="recherche"
      placeholder="Rechercher par numéro de suivi ou téléphone..."
      oninput="rechercherColis()"
    />
  </div>
  <table>
    <thead>
      <tr>
        <th>N° Suivi</th>
        <th>Client</th>
        <th>Téléphone</th>
        <th>Description</th>
        <th>Statut</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody id="corps-tableau">
      <tr>
        <td colspan="6" class="vide">Chargement...</td>
      </tr>
    </tbody>
  </table>
</div>

<script>
function chargerListe() {
  var recherche = document.getElementById('recherche').value;
  var url = 'api.php?action=liste';
  if (recherche !== '') {
    url = url + '&q=' + recherche;
  }
  fetch(url)
    .then(function(reponse) {
      return reponse.json();
    })
    .then(function(liste) {
      afficherTableau(liste);
    })
    .catch(function(erreur) {
      console.log('Erreur :', erreur);
    });
}
function afficherTableau(liste) {
  var corps = document.getElementById('corps-tableau');

  if (liste.length === 0) {
    corps.innerHTML = '<tr><td colspan="6" class="vide">Aucun colis trouvé.</td></tr>';
    return; // On arrête la fonction ici
  }

  // On construit les lignes HTML une par une
  var lignes = '';

  for (var i = 0; i < liste.length; i++) {
    var colis = liste[i]; // Le colis actuel

    // On choisit la classe CSS selon le statut
    var classeStatut = '';
    if (colis.statut === 'En attente') {
      classeStatut = 'statut-attente';
    } else if (colis.statut === 'En cours') {
      classeStatut = 'statut-cours';
    } else if (colis.statut === 'Livré') {
      classeStatut = 'statut-livre';
    }

    // On construit la ligne HTML pour ce colis
    lignes = lignes + '<tr>'
      + '<td><strong>' + colis.numero + '</strong></td>'
      + '<td>' + colis.client + '</td>'
      + '<td>' + colis.telephone + '</td>'
      + '<td>' + colis.description + '</td>'
      + '<td><span class="statut ' + classeStatut + '">' + colis.statut + '</span></td>'
      + '<td>' + colis.date + '</td>'
      + '</tr>';
  }

  // On insère toutes les lignes dans le tableau
  corps.innerHTML = lignes;
}
// FONCTION : Appelée quand on tape dans la recherche
function rechercherColis() {
  chargerListe(); // On recharge simplement la liste avec le nouveau mot-clé
}
// FONCTION : Envoyer le formulaire au serveur
function ajouterColis(evenement) {
  // On empêche le rechargement de la page (comportement par défaut du formulaire)
  evenement.preventDefault();

  // On lit les valeurs des champs du formulaire
  var numero      = document.getElementById('numero').value.trim();
  var client      = document.getElementById('client').value.trim();
  var telephone   = document.getElementById('telephone').value.trim();
  var description = document.getElementById('description').value.trim();
  var statut      = document.getElementById('statut').value;

  // Vérification simple : tous les champs doivent être remplis
  if (numero === '' || client === '' || telephone === '' || description === '') {
    afficherMessage('Veuillez remplir tous les champs.', false);
    return; // On arrête si un champ est vide
  }

  // On prépare les données à envoyer
  var donnees = {
    numero:      numero,
    client:      client,
    telephone:   telephone,
    description: description,
    statut:      statut
  };

  // On envoie les données au serveur PHP avec fetch()
  fetch('api.php?action=ajouter', {
    method: 'POST',                        // Méthode POST pour envoyer des données
    headers: {
      'Content-Type': 'application/json'   // On dit qu'on envoie du JSON
    },
    body: JSON.stringify(donnees)          // On convertit l'objet en texte JSON
  })
  .then(function(reponse) {
    return reponse.json(); // On lit la réponse du serveur
  })
  .then(function(resultat) {
    if (resultat.succes) {
      // Succès : on affiche le message vert et on vide le formulaire
      afficherMessage(resultat.message, true);
      viderFormulaire();
      chargerListe(); // On rafraîchit la liste
    } else {
      // Erreur : on affiche le message rouge
      afficherMessage(resultat.message, false);
    }
  })
  .catch(function(erreur) {
    afficherMessage('Erreur de connexion au serveur.', false);
    console.log('Erreur :', erreur);
  });
}
// FONCTION : Afficher un message de retour
// succes = true → message vert
// succes = false → message rouge
function afficherMessage(texte, succes) {
  var zone = document.getElementById('message-retour');

  if (succes) {
    zone.className = 'message message-ok';
  } else {
    zone.className = 'message message-erreur';
  }

  zone.textContent = texte;
  // Le message disparaît automatiquement après 4 secondes
  setTimeout(function() {
    zone.textContent = '';
    zone.className = '';
  }, 4000);
}
// FONCTION : Vider les champs du formulaire
function viderFormulaire() {
  document.getElementById('numero').value      = '';
  document.getElementById('client').value      = '';
  document.getElementById('telephone').value   = '';
  document.getElementById('description').value = '';
  document.getElementById('statut').value      = 'En attente';
}

// Au chargement de la page, on charge la liste
chargerListe();

</script>

</body>
</html>