# Changelog Niko Home Control

>**IMPORTANT**
>
>S'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

# 29/11/2026 - v1.2
- Compatibilité Jeedom 4.4+ / Debian 12 / PHP 8 : le plugin utilise désormais l'environnement Python `resources/python_venv` créé par Jeedom à partir de `packages.json` (l'ancien `resources/venv` reste supporté). Corrige le démon qui ne démarrait plus après la migration.
- Correction d'un blocage au lancement du démon : la commande de démarrage ne rendait la main qu'à l'arrêt du démon, ce qui provoquait des relances en boucle (« relancé plus de 3 fois consécutivement »).
- Suppression de l'ancienne installation des dépendances à la mise à jour du plugin (erreurs `apt`/`pip` dans les logs). Les dépendances sont gérées uniquement par Jeedom.
- Correction de la vérification de l'état des dépendances.
- La clé API et le token JWT ne sont plus écrits en clair dans les logs.
- Compatibilité PHP 8 : fermeture systématique du socket vers le démon, lecture sécurisée du fichier PID, suppression des avertissements de dépréciation.
- Les messages du démon (démarrage, connexion MQTT, envoi de commande, erreurs) sont désormais affichés clairement dans le log `nhc`.

# 18/03/2026 - v1.1
- Reconnexion automatique MQTT en cas de perte de connexion (ex: coupure de courant simultanée de Jeedom et de la box Niko).
- Vérification périodique de l'état de la connexion MQTT dans la boucle principale du démon.
- Le démon est désormais importable en tant que module Python (protection `if __name__ == '__main__'`), permettant les tests unitaires.
- Ajout d'une alerte pour notifier l'utilisateur avant l'expiration du token d'accès (JWT). Vérification quotidienne et au démarrage du démon (seuil : 30 jours).

# 26/11/2025 - v1.0
- clean des paramêtres non utilisés pour déploiement

# 23/07/2025 - v0.2
- Correction du processus de scan des équipements. Le scan est désormais asynchrone et n'affiche plus de message d'erreur de timeout. Un message informe l'utilisateur que le scan est en cours. 
- Le widget `core::shutter` est maintenant appliqué par défaut à l'état de la position.

# 21/07/2025 - v0.1
- Version initiale du plugin.
- Gestion des dépendances et du démon Python.
- Découverte des équipements via l'API Hobby MQTT.
- Support des volets roulants (`rolldownshutter`).
