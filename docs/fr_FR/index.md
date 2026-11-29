# Plugin Niko Home Control

Ce plugin permet de piloter les équipements de votre installation Niko Home Control

Il utilise l'API locale (Hobby API) fournie par Niko, qui communique via le protocole MQTT.

## Configuration

La configuration du plugin est accessible depuis le menu `Plugins` → `Gestion des plugins` → `Niko Home Control`.

### Prérequis

Avant de configurer le plugin, vous devez :
1.  Posséder une installation Niko Home Control avec un **Connected Controller**.
2.  Activer le **Hobby Profile** sur votre installation et récupérer le **Token d'accès (JWT)**. La procédure est détaillée dans la documentation de Niko Home Control. Vous aurez besoin de l'adresse IP de votre contrôleur et du mot de passe que vous avez défini pour le profil "hobby". [plus d'info ici](https://guide.niko.eu/fr/smnhc2/lv/hobby-api#)
3.  pour éviter de reconfigurer le plugin, vous pouvez configurer l'IP du hub Niko Home Control en IP Statique

### Configuration du plugin

Une fois sur la page de configuration du plugin, vous devrez renseigner les informations suivantes :

-   **Adresse IP du contrôleur Niko** : L'adresse IP locale de votre Connected Controller.
-   **Token d'accès (JWT)** : Le token que vous avez généré via le Hobby Profile.

Après avoir sauvegardé ces informations, vous devrez :
1.  **Installer les dépendances** : Cliquez sur le bouton `Relancer` dans la section `Dépendances`. Jeedom installe les modules Python nécessaires (`paho-mqtt`, `requests`) dans un environnement virtuel dédié au plugin (`resources/python_venv`). Le suivi de l'installation est visible dans le log `nhc_update`.
2.  **Démarrer le démon** : Une fois les dépendances installées, le démon devrait démarrer automatiquement. Vous pouvez vérifier son statut dans la section `Démon`. S'il n'est pas `OK`, vous pouvez le démarrer manuellement.

## Utilisation

### Découverte des équipements

Une fois le plugin configuré et le démon démarré, vous pouvez lancer la découverte de vos équipements Niko Home Control.

1.  Allez sur la page du plugin (`Plugins` → `Protocole domotique` → `Niko Home Control`).
2.  Cliquez sur le bouton **Scan** en haut
3.  Le plugin va interroger votre installation Niko et créer automatiquement les équipements compatibles trouvés.

Un rafraîchissement de la page peut être nécessaire pour voir les nouveaux équipements.

### Équipements compatibles

Le plugin supporte actuellement les types d'équipements suivants :

#### Volets roulants / Stores (`rolldownshutter`)

Les équipements de type volet sont automatiquement créés avec les commandes suivantes :
-   **Monter** : Ouvre complètement le volet.
-   **Descendre** : Ferme complètement le volet.
-   **Stop** : Arrête le mouvement du volet.
-   **Position** (Action) : Permet de définir une position précise (de 0% à 100%) via un curseur.
-   **État Position** (Info) : Donne la position actuelle du volet.

Grâce à l'utilisation des types génériques, l'équipement est compatible avec les widgets de volet standards de Jeedom et l'application mobile.

## FAQ

**Le démon ne démarre pas**
Vérifiez les points suivants :
- Assurez-vous que les dépendances sont bien installées et à jour (statut `OK`).
- Consultez les logs du plugin (`nhc` et `nhc_update`) depuis le menu `Analyse` → `Logs` pour identifier l'erreur. Souvent, un problème de configuration (IP ou Token) empêche le démon de se lancer.

**Le démon ne démarre plus après une migration de Jeedom (Debian 12 / PHP 8)**
- Mettez à jour le plugin en version 1.2 ou supérieure, puis relancez l'installation des dépendances.
- Si Jeedom a désactivé la gestion automatique du démon après plusieurs échecs (message « relancé plus de 3 fois consécutivement »), réactivez-la dans la section `Démon` de la page du plugin.

**La découverte ne trouve aucun équipement**
- Vérifiez que le démon est bien en statut `OK`.
- Assurez-vous que l'adresse IP du contrôleur est correcte et que votre Jeedom peut communiquer avec sur le réseau.
- Vérifiez la validité de votre Token JWT. Il a une durée de vie limitée (généralement 1 an) et doit être renouvelé.

**Les commandes ne fonctionnent pas ou l'état ne se met pas à jour**
- Vérifiez que le démon est toujours en cours d'exécution.
- Consultez les logs `nhc` en mode debug pour voir les commandes envoyées et les messages reçus du contrôleur Niko.

**Après une coupure de courant, le plugin ne communique plus avec Niko**
- Le plugin intègre une reconnexion automatique au broker MQTT de la box Niko. Si Jeedom et la box Niko redémarrent en même temps (coupure de courant), la connexion MQTT sera automatiquement rétablie dès que la box Niko sera de nouveau disponible (vérification toutes les 30 secondes).
- Consultez les logs `nhc` pour vérifier que la reconnexion s'est bien effectuée (message `✅ Reconnexion MQTT réussie`).

## Alerte d'expiration du token JWT

Le plugin vérifie automatiquement la date d'expiration de votre token JWT :
-   **Au démarrage du démon** : une vérification est effectuée à chaque lancement.
-   **Quotidiennement** : une tâche cron journalière vérifie l'état du token.

Si le token expire dans moins de **30 jours**, une alerte apparaît dans le centre de messages de Jeedom. Si le token est déjà expiré, un message d'erreur vous invite à le renouveler.

Pour renouveler votre token, suivez la procédure de génération du Hobby Profile détaillée dans la [documentation Niko](https://guide.niko.eu/fr/smnhc2/lv/hobby-api#), puis mettez à jour le token dans la configuration du plugin.


## Prochaines évolutions
-   Prise en charge des prises connectées (`socket`).
-   Catégorie des équipements volet : `"opening":"1",`