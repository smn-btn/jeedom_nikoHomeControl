<?php
/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */
require_once __DIR__  . '/../../../../core/php/core.inc.php';

class nhc extends eqLogic {
  /*     * *************************Attributs****************************** */

  /*
  * Permet de définir les possibilités de personnalisation du widget (en cas d'utilisation de la fonction 'toHtml' par exemple)
  * Tableau multidimensionnel - exemple: array('custom' => true, 'custom::layout' => false)
  public static $_widgetPossibility = array();
  */


  /*     * ***********************Methode static*************************** */

  /*
  * Fonction exécutée automatiquement toutes les minutes par Jeedom
  public static function cron() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 5 minutes par Jeedom
  public static function cron5() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 10 minutes par Jeedom
  public static function cron10() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 15 minutes par Jeedom
  public static function cron15() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 30 minutes par Jeedom
  public static function cron30() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les heures par Jeedom
  public static function cronHourly() {}
  */

  /*
  * Fonction exécutée automatiquement tous les jours par Jeedom
  * Vérifie l'expiration du token JWT Niko Home Control
  */
  public static function cronDaily() {
    self::checkJwtExpiration();
  }

  /**
   * Vérifie si le token JWT est proche de l'expiration et alerte l'utilisateur
   * @param int $alertDays Nombre de jours avant expiration pour déclencher l'alerte (défaut: 30)
   */
  public static function checkJwtExpiration($alertDays = 30) {
    $niko_jwt = config::byKey('niko_jwt', 'nhc', '');
    if (empty($niko_jwt)) {
      return;
    }

    $parts = explode('.', $niko_jwt);
    if (count($parts) !== 3) {
      log::add('nhc', 'warning', 'Le token JWT n\'a pas un format valide (3 parties attendues)');
      return;
    }

    // Décodage de la partie payload (base64url)
    $payload = $parts[1];
    // base64url -> base64
    $payload = str_replace(array('-', '_'), array('+', '/'), $payload);
    $decoded = base64_decode($payload, true);
    if ($decoded === false) {
      log::add('nhc', 'warning', 'Impossible de décoder le payload du token JWT');
      return;
    }

    $data = json_decode($decoded, true);
    if (!is_array($data) || !isset($data['exp'])) {
      log::add('nhc', 'warning', 'Le token JWT ne contient pas de date d\'expiration (champ "exp")');
      return;
    }

    $expTimestamp = intval($data['exp']);
    $now = time();
    $daysRemaining = ($expTimestamp - $now) / 86400;

    // Supprime les anciens messages d'alerte JWT
    message::removeAll('nhc', 'jwtExpiration');

    if ($daysRemaining <= 0) {
      $expDate = date('d/m/Y H:i', $expTimestamp);
      log::add('nhc', 'error', 'Le token JWT Niko Home Control a expiré le ' . $expDate);
      message::add('nhc', 'Le token JWT Niko Home Control a expiré le ' . $expDate . '. Veuillez le renouveler dans la configuration du plugin.', '', 'jwtExpiration');
    } elseif ($daysRemaining <= $alertDays) {
      $daysInt = intval(ceil($daysRemaining));
      $expDate = date('d/m/Y H:i', $expTimestamp);
      log::add('nhc', 'warning', 'Le token JWT Niko Home Control expire dans ' . $daysInt . ' jour(s) (le ' . $expDate . ')');
      message::add('nhc', 'Le token JWT Niko Home Control expire dans ' . $daysInt . ' jour(s) (le ' . $expDate . '). Pensez à le renouveler dans la configuration du plugin.', '', 'jwtExpiration');
    } else {
      $daysInt = intval(floor($daysRemaining));
      log::add('nhc', 'info', 'Token JWT Niko Home Control valide encore ' . $daysInt . ' jour(s)');
    }
  }

  /**
   * Retourne le chemin du python3 de l'environnement virtuel, ou false s'il n'existe pas.
   * - resources/python_venv : créé par le core Jeedom (4.4+) à partir de plugin_info/packages.json
   * - resources/venv        : ancien chemin créé par resources/install_apt.sh
   */
  public static function getPythonVenvPath() {
    $resources = realpath(dirname(__FILE__) . '/../../resources');
    foreach (array('python_venv', 'venv') as $dir) {
      $path = $resources . '/' . $dir . '/bin/python3';
      if (file_exists($path)) {
        log::add('nhc', 'debug', 'Environnement virtuel trouvé: ' . $path . ' -> ' . realpath($path));
        return $path;
      }
      log::add('nhc', 'debug', 'Environnement virtuel absent: ' . $path);
    }
    return false;
  }

  /*
  * Permet de récupérer les informations sur le démon
  */
  public static function deamon_info() {
    log::add('nhc', 'debug', '=== DÉBUT deamon_info() ===');
    
    $return = array();
    $return['log'] = 'nhc';
    $return['state'] = 'nok';
    $pid_file = jeedom::getTmpFolder('nhc') . '/demond.pid';
    log::add('nhc', 'debug', 'Fichier PID: ' . $pid_file);
    
    if (file_exists($pid_file)) {
      log::add('nhc', 'debug', 'Fichier PID trouvé');
      $pid = intval(trim((string) file_get_contents($pid_file)));
      if ($pid > 0 && posix_getsid($pid)) {
        $return['state'] = 'ok';
        log::add('nhc', 'debug', 'Démon actif');
      } else {
        log::add('nhc', 'debug', 'Démon inactif, suppression fichier PID');
        shell_exec(system::getCmdSudo() . 'rm -rf ' . $pid_file . ' 2>&1 > /dev/null');
      }
    } else {
      log::add('nhc', 'debug', 'Fichier PID non trouvé');
    }
    
    // Vérifier si le démon peut être lancé (configuration)
    $return['launchable'] = 'ok';
    $return['launchable_message'] = '';
    
    // Vérifier configuration Niko Home Control
    $niko_ip = config::byKey('niko_ip', 'nhc', '');
    $niko_jwt = config::byKey('niko_jwt', 'nhc', '');
    
    if (empty($niko_ip)) {
      $return['launchable'] = 'nok';
      $return['launchable_message'] = 'L\'adresse IP Niko Home Control n\'est pas configurée';
      log::add('nhc', 'error', 'ÉCHEC: ' . $return['launchable_message']);
    } elseif (empty($niko_jwt)) {
      $return['launchable'] = 'nok';
      $return['launchable_message'] = 'Le token JWT Niko Home Control n\'est pas configuré';
      log::add('nhc', 'error', 'ÉCHEC: ' . $return['launchable_message']);
    }
    
    if ($return['launchable'] == 'ok') {
      log::add('nhc', 'info', 'SUCCÈS: Configuration OK, démon peut être lancé');
    }
    
    log::add('nhc', 'debug', '=== FIN deamon_info() ===');
    
    return $return;
  }

  /*
  * Permet de lancer le démon
  */
  public static function deamon_start() {
    log::add('nhc', 'debug', '=== DÉBUT deamon_start() ===');
    
    log::add('nhc', 'debug', 'Arrêt du démon existant...');
    self::deamon_stop();
    
    log::add('nhc', 'debug', 'Vérification des dépendances...');
    $deamon_info = self::deamon_info();
    log::add('nhc', 'debug', 'Résultat vérification: launchable=' . $deamon_info['launchable'] . ', message=' . $deamon_info['launchable_message']);
    
    if ($deamon_info['launchable'] != 'ok') {
      log::add('nhc', 'error', 'ÉCHEC démarrage: dépendances non satisfaites');
      throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
    }
    
    $path = realpath(dirname(__FILE__) . '/../../resources/demond');
    log::add('nhc', 'debug', 'Répertoire démon: ' . $path);
    
    $python_venv = self::getPythonVenvPath();
    // Utiliser l'environnement virtuel Python si disponible, sinon python3 système
    $python_cmd = $python_venv ? $python_venv : 'python3';
    log::add('nhc', 'debug', 'Python choisi: ' . $python_cmd . ($python_venv ? ' (venv)' : ' (système)'));
    
    // Pas de "cd ... &&" : avec "a && b >> log 2>&1 &", le sous-shell en arrière-plan garde
    // la sortie standard d'exec() ouverte et exec() bloque jusqu'à l'arrêt du démon (cas avec bash).
    $cmd = $python_cmd . ' ' . $path . '/demond.py';
    log::add('nhc', 'debug', 'Commande de base: ' . $cmd);
    
    $loglevel = log::convertLogLevel(log::getLogLevel('nhc'));
    $cmd .= ' --loglevel ' . $loglevel;
    log::add('nhc', 'debug', 'Log level: ' . $loglevel);
    
    $socketport = config::byKey('socketport', 'nhc', '55001');
    $cmd .= ' --socketport ' . $socketport;
    log::add('nhc', 'debug', 'Socket port: ' . $socketport);
    
    $callback = network::getNetworkAccess('internal') . '/plugins/nhc/core/php/jeedomCallback.php';
    $cmd .= ' --callback ' . $callback;
    log::add('nhc', 'debug', 'Callback: ' . $callback);
    
    $apikey = jeedom::getApiKey('nhc');
    $cmd .= ' --apikey ' . $apikey;
    log::add('nhc', 'debug', 'API key utilisée (valeur masquée pour sécurité)');
    
    $pid_file = jeedom::getTmpFolder('nhc') . '/demond.pid';
    $cmd .= ' --pid ' . $pid_file;
    log::add('nhc', 'debug', 'PID file: ' . $pid_file);
    
    // Paramètres spécifiques à Niko Home Control
    $niko_ip = config::byKey('niko_ip', 'nhc', '');
    $cmd .= ' --niko_ip ' . $niko_ip;
    log::add('nhc', 'debug', 'Niko IP: ' . ($niko_ip ? $niko_ip : 'NON DÉFINI'));
    
    $niko_jwt = config::byKey('niko_jwt', 'nhc', '');
    $cmd .= ' --niko_jwt ' . $niko_jwt;
    log::add('nhc', 'debug', 'Niko JWT utilisé (valeur masquée pour sécurité)');
    
    $cmd_log = str_replace(array($apikey, $niko_jwt), array('[masqué]', '[masqué]'), $cmd);
    log::add('nhc', 'info', 'Lancement démon nhc : ' . $cmd_log);
    
    $full_cmd = $cmd . ' >> ' . log::getPathToLog('nhc') . ' 2>&1 &';
    log::add('nhc', 'debug', 'Exécution de la commande...');
    exec($full_cmd);
    
    log::add('nhc', 'debug', 'Attente démarrage démon (max 30s)...');
    $i = 0;
    while ($i < 30) {
      $deamon_info = self::deamon_info();
      log::add('nhc', 'debug', 'Tentative ' . ($i + 1) . '/30 - État: ' . $deamon_info['state']);
      
      if ($deamon_info['state'] == 'ok') {
        log::add('nhc', 'info', 'Démon démarré avec succès après ' . ($i + 1) . ' secondes');
        break;
      }
      sleep(1);
      $i++;
    }
    if ($i >= 30) {
      log::add('nhc', 'error', __('Impossible de lancer le démon nhc, vérifiez le log', __FILE__), 'unableStartDeamon');
      log::add('nhc', 'error', 'ÉCHEC: Démon non démarré après 30 secondes');
      return false;
    }
    message::removeAll('nhc', 'unableStartDeamon');
    // Vérifier l'expiration du token JWT au démarrage du démon
    self::checkJwtExpiration();
    log::add('nhc', 'debug', '=== FIN deamon_start() - SUCCÈS ===');
    return true;
  }

  /*
  * Permet d'arrêter le démon
  */
  public static function deamon_stop() {
    log::add('nhc', 'debug', '=== DÉBUT deamon_stop() ===');
    
    $pid_file = jeedom::getTmpFolder('nhc') . '/demond.pid';
    log::add('nhc', 'debug', 'Fichier PID: ' . $pid_file);
    
    if (file_exists($pid_file)) {
      $pid = intval(trim(file_get_contents($pid_file)));
      log::add('nhc', 'debug', 'PID trouvé: ' . $pid . ', arrêt...');
      system::kill($pid);
    } else {
      log::add('nhc', 'debug', 'Fichier PID non trouvé');
    }
    
    log::add('nhc', 'debug', 'Arrêt de tous les processus demond.py...');
    system::kill('demond.py');
    
    $socketport = config::byKey('socketport', 'nhc', '55001');
    log::add('nhc', 'debug', 'Libération du port ' . $socketport . '...');
    system::fuserk($socketport);
    
    log::add('nhc', 'debug', 'Attente 1 seconde...');
    sleep(1);
    
    log::add('nhc', 'debug', '=== FIN deamon_stop() ===');
  }
  
  /*
  * Permet de déclencher une action avant modification d'une variable de configuration du plugin
  * Exemple avec la variable "param3"
  public static function preConfig_param3( $value ) {
    // do some checks or modify on $value
    return $value;
  }
  */

  /*
  * Permet de déclencher une action après modification d'une variable de configuration du plugin
  * Exemple avec la variable "param3"
  public static function postConfig_param3($value) {
    // no return value
  }
  */

  /*
   * Permet d'indiquer des éléments supplémentaires à remonter dans les informations de configuration
   * lors de la création semi-automatique d'un post sur le forum community
   public static function getConfigForCommunity() {
      // Cette function doit retourner des infos complémentataires sous la forme d'un
      // string contenant les infos formatées en HTML.
      return "les infos essentiel de mon plugin";
   }
   */

  /*     * *********************Méthodes d'instance************************* */

  // Fonction exécutée automatiquement avant la création de l'équipement
  public function preInsert() {
  }

  // Fonction exécutée automatiquement après la création de l'équipement
  public function postInsert() {
  }

  // Fonction exécutée automatiquement avant la mise à jour de l'équipement
  public function preUpdate() {
  }

  // Fonction exécutée automatiquement après la mise à jour de l'équipement
  public function postUpdate() {
  }

  // Fonction exécutée automatiquement avant la sauvegarde (création ou mise à jour) de l'équipement
  public function preSave() {
  }

  // Fonction exécutée automatiquement après la sauvegarde (création ou mise à jour) de l'équipement
  public function postSave() {
  }

  // Fonction exécutée automatiquement avant la suppression de l'équipement
  public function preRemove() {
  }

  // Fonction exécutée automatiquement après la suppression de l'équipement
  public function postRemove() {
  }


  /*
  * Permet de modifier l'affichage du widget (également utilisable par les commandes)
  public function toHtml($_version = 'dashboard') {}
  */

  /*     * **********************Getteur Setteur*************************** */

  /*
  * Permet de récupérer les informations sur les dépendances
  */
  public static function dependancy_info() {
    log::add('nhc', 'debug', '=== DÉBUT dependancy_info() ===');
    
    $return = array();
    $return['log'] = log::getPathToLog('nhc_update');
    $return['progress_file'] = jeedom::getTmpFolder('nhc') . '/dependance';
    
    // Vérifier si l'installation est en cours
    if (file_exists($return['progress_file'])) {
      log::add('nhc', 'debug', 'Installation en cours');
      $return['state'] = 'in_progress';
      log::add('nhc', 'debug', '=== FIN dependancy_info() - EN COURS ===');
      return $return;
    }
    
    // Vérifier si les dépendances Python sont installées
    log::add('nhc', 'debug', 'Vérification dépendances Python...');
    
    // Déterminer quel Python utiliser (environnement virtuel ou système)
    $python_venv = self::getPythonVenvPath();
    $python_cmd = $python_venv ? $python_venv : 'python3';
    log::add('nhc', 'debug', 'Python choisi: ' . $python_cmd);
    
    // Vérifier la présence de Python
    if ($python_cmd === 'python3') {
      log::add('nhc', 'debug', 'Utilisation Python système');
      $python_check = (string) shell_exec('which python3 2>/dev/null');
      log::add('nhc', 'debug', 'which python3: ' . ($python_check ? trim($python_check) : 'VIDE'));
      
      if (empty(trim($python_check))) {
        log::add('nhc', 'error', 'ÉCHEC: Python3 non trouvé sur le système');
        $return['state'] = 'nok';
        log::add('nhc', 'debug', '=== FIN dependancy_info() - ÉCHEC ===');
        return $return;
      }
    } else {
      log::add('nhc', 'debug', 'Utilisation environnement virtuel');
      if (!file_exists($python_cmd)) {
        log::add('nhc', 'error', 'ÉCHEC: Environnement virtuel Python non trouvé: ' . $python_cmd);
        $return['state'] = 'nok';
        log::add('nhc', 'debug', '=== FIN dependancy_info() - ÉCHEC ===');
        return $return;
      }
      log::add('nhc', 'debug', 'Environnement virtuel trouvé');
    }
    
    // Vérifier version Python
    $python_version = (string) shell_exec($python_cmd . ' --version 2>&1');
    log::add('nhc', 'debug', 'Version Python: ' . trim($python_version));
    
    // Vérifier la présence du module paho-mqtt
    log::add('nhc', 'debug', 'Test des modules Python avec script de validation...');
    $validation_script = dirname(__FILE__) . '/../../resources/validate_dependencies.sh';
    $validation_result = (string) shell_exec($validation_script . ' 2>&1');
    log::add('nhc', 'debug', 'Résultat validation: ' . trim($validation_result));
    
    if (trim($validation_result) !== 'OK') {
      log::add('nhc', 'error', 'ÉCHEC: Dépendances Python manquantes ou incorrectes');
      $return['state'] = 'nok';
      log::add('nhc', 'debug', '=== FIN dependancy_info() - ÉCHEC ===');
      return $return;
    }
    
    $return['state'] = 'ok';
    log::add('nhc', 'info', 'SUCCÈS: Toutes les dépendances sont OK');
    log::add('nhc', 'debug', '=== FIN dependancy_info() - RÉSULTAT: OK ===');
    
    return $return;
  }

 /*
  * Permet d'installer les dépendances
  */
  public static function dependancy_install() {
    log::remove('nhc_update');
    return array(
      'script' => dirname(__FILE__) . '/../../resources/install_#stype#.sh ' . jeedom::getTmpFolder('nhc') . '/dependance', 
      'log' => log::getPathToLog('nhc_update')
    );
  }

 /*
  * Permet de découvrir les appareils via MQTT Niko Home Control
  */
  public static function discoverDevices() {
    log::add('nhc', 'debug', '=== DÉBUT discoverDevices() via MQTT ===');

    // Vérifier que le démon est actif
    $deamon_info = self::deamon_info();
    if ($deamon_info['state'] != 'ok') {
      log::add('nhc', 'error', 'Le démon nhc n\'est pas actif, impossible de lancer la découverte');
      return array('error' => 'Le démon n\'est pas démarré.');
    }

    // La découverte est asynchrone. On envoie juste la commande au démon.
    // Le démon enverra les résultats au callback PHP.
    try {
      log::add('nhc', 'debug', 'Envoi de la commande de découverte au démon');
      self::sendToDaemon(array('action' => 'discover_devices'));
      log::add('nhc', 'info', 'Commande de découverte envoyée au démon. Les résultats arriveront de manière asynchrone.');
      return array('message' => 'Scan en cours. Les équipements apparaîtront d\'ici quelques secondes. Veuillez rafraîchir la page.');
    } catch (Exception $e) {
      log::add('nhc', 'error', 'Erreur lors de l\'envoi de la commande de découverte : ' . $e->getMessage());
      return array('error' => 'Erreur de communication avec le démon : ' . $e->getMessage());
    }
  }

  /**
   * Envoie un message JSON au démon via son socket local (la clé API est ajoutée automatiquement).
   * @param array $payload
   * @throws Exception si le démon est injoignable
   */
  public static function sendToDaemon($payload) {
    $payload['apikey'] = jeedom::getApiKey('nhc');
    $socketport = intval(config::byKey('socketport', 'nhc', '55001'));

    $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
    if ($socket === false) {
      throw new Exception('socket_create() a échoué : ' . socket_strerror(socket_last_error()));
    }
    try {
      socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, array('sec' => 5, 'usec' => 0));
      socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, array('sec' => 2, 'usec' => 0));
      if (socket_connect($socket, '127.0.0.1', $socketport) === false) {
        throw new Exception('connexion au démon impossible : ' . socket_strerror(socket_last_error($socket)));
      }
      if (socket_write($socket, json_encode($payload) . "\n") === false) {
        throw new Exception('envoi au démon impossible : ' . socket_strerror(socket_last_error($socket)));
      }
    } finally {
      // PHP 8 : socket_create() renvoie un objet Socket (plus une ressource), on ferme toujours
      socket_close($socket);
    }
  }

  /**
   * Demande au démon de tester la connexion à la passerelle Niko.
   * Le résultat arrive de manière asynchrone (action connection_test_result, visible dans le log nhc).
   */
  public static function testNikoConnection($niko_ip, $niko_jwt) {
    self::sendToDaemon(array(
      'action' => 'test_niko_connection',
      'ip' => $niko_ip,
      'jwt' => $niko_jwt
    ));
    return array('message' => 'Test de connexion lancé. Le résultat sera visible dans le log nhc.');
  }

  /**
   * Envoie une commande à un équipement Niko via le démon.
   */
  public static function sendCommand($device_id, $command, $value = null) {
    if (empty($device_id) || empty($command)) {
      throw new Exception(__('Paramètres device_id et command obligatoires', __FILE__));
    }
    self::sendToDaemon(array(
      'action' => 'send_command',
      'device_id' => $device_id,
      'command' => $command,
      'value' => $value
    ));
    return array('message' => 'Commande envoyée');
  }

    /*
    * Gère la réception d'un message MQTT pour la mise à jour temps réel des équipements
    */
	public static function handleMqttMessage($topic, $data) {
		log::add('nhc', 'debug', 'Traitement mqtt_message sur topic: ' . $topic . ' | data: ' . print_r($data, true));

		// Cas 1: Réponse à devices.list ou devices.status, qui contient une liste d'appareils
		if (isset($data['Method']) && in_array($data['Method'], ['devices.list', 'devices.status']) && isset($data['Params'][0]['Devices'])) {
			log::add('nhc', 'debug', 'Traitement d\'une réponse de type ' . $data['Method']);
			foreach ($data['Params'][0]['Devices'] as $deviceData) {
				self::updateDeviceFromMqttData($deviceData);
			}
			return;
		}

		// Cas 2: Événement pour un seul appareil (ex: hobby/control/devices/evt/...)
		$uuid = null;
		$properties = null;

		// Extraire l'UUID du topic
		if (preg_match('/hobby\/control\/devices\/(evt|rsp)\/([a-f0-9\-]+)/', $topic, $matches)) {
			$uuid = $matches[2];
		}
		// Ou du payload si le topic ne le contient pas
		if (!$uuid) {
			if (isset($data['Uuid'])) {
				$uuid = $data['Uuid'];
			} elseif (isset($data['uuid'])) {
				$uuid = $data['uuid'];
			}
		}

		// Extraire les propriétés du payload
		if (isset($data['Properties']) && is_array($data['Properties'])) {
			$properties = $data['Properties'];
		}

		if ($uuid && $properties) {
			log::add('nhc', 'debug', 'Traitement d\'un événement pour l\'appareil UUID: ' . $uuid);
			$deviceData = [
				'Uuid' => $uuid,
				'Properties' => $properties
			];
			if (isset($data['Online'])) {
				$deviceData['Online'] = $data['Online'];
			}
			self::updateDeviceFromMqttData($deviceData);
		} else {
			log::add('nhc', 'warning', 'Message MQTT non traité, structure inconnue ou UUID/Properties manquant. Topic: ' . $topic);
		}
	}

	/**
	 * Met à jour un équipement Jeedom à partir des données d'un appareil Niko.
	 * @param array $deviceData Données de l'appareil contenant au minimum Uuid et Properties.
	 */
	private static function updateDeviceFromMqttData($deviceData) {
		if (!isset($deviceData['Uuid'])) {
			return;
		}
		$uuid = $deviceData['Uuid'];
		$eqLogic = eqLogic::byLogicalId($uuid, 'nhc');
		if (is_object($eqLogic)) {
			log::add('nhc', 'debug', 'Mise à jour de l\'équipement Jeedom ' . $eqLogic->getHumanName() . ' (UUID: ' . $uuid . ')');

			if (isset($deviceData['Online'])) {
				$value = ($deviceData['Online'] === 'True' || $deviceData['Online'] === true) ? 1 : 0;
				$eqLogic->checkAndUpdateCmd('online', $value);
			}

			if (isset($deviceData['Properties']) && is_array($deviceData['Properties'])) {
				foreach ($deviceData['Properties'] as $prop) {
					foreach ($prop as $key => $value) {
						$cmdLogicalId = strtolower($key);
						$originalValue = is_array($value) || is_object($value) ? json_encode($value) : $value;
						if (is_string($value)) {
							$lowerValue = strtolower($value);
							if ($lowerValue === 'on' || $lowerValue === 'true') {
								$value = 1;
							} elseif ($lowerValue === 'off' || $lowerValue === 'false') {
								$value = 0;
							}
						}
						$eqLogic->checkAndUpdateCmd($cmdLogicalId, $value);
						log::add('nhc', 'debug', 'Mise à jour cmd ' . $cmdLogicalId . ': ' . $originalValue . ' -> ' . $value);
					}
				}
			}
		}
	}

    /**
     * Ajoute les commandes Jeedom pour un volet (smartmotor) à un équipement nhc
     * @param nhc $eqLogic
     */
    public static function addVoletCommands($eqLogic) {
        // Position (info)
        $positionCmd = $eqLogic->getCmd(null, 'position');
        if (!is_object($positionCmd)) {
            $positionCmd = new nhcCmd();
            $positionCmd->setName('État Position');
            $positionCmd->setEqLogic_id($eqLogic->getId());
            $positionCmd->setLogicalId('position');
            $positionCmd->setType('info');
            $positionCmd->setSubType('numeric');
            $positionCmd->setIsHistorized(1);
            $positionCmd->setUnite('%');
            $positionCmd->setConfiguration('minValue', 0);
            $positionCmd->setConfiguration('maxValue', 100);
            $positionCmd->setConfiguration('jeedom_cmd_type', 'Info/Volet Etat');
            $positionCmd->setTemplate('dashboard', 'core::shutter');
            $positionCmd->setTemplate('mobile', 'core::shutter');
            $positionCmd->save();
        }
        // Monter
        if (!is_object($eqLogic->getCmd(null, 'up'))) {
            $cmd = new nhcCmd();
            $cmd->setName('Monter');
            $cmd->setEqLogic_id($eqLogic->getId());
            $cmd->setLogicalId('up');
            $cmd->setType('action');
            $cmd->setSubType('other');
            $cmd->setConfiguration('jeedom_cmd_type', 'Action/Volet Bouton Monter');
            $cmd->save();
        }
        // Descendre
        if (!is_object($eqLogic->getCmd(null, 'down'))) {
            $cmd = new nhcCmd();
            $cmd->setName('Descendre');
            $cmd->setEqLogic_id($eqLogic->getId());
            $cmd->setLogicalId('down');
            $cmd->setType('action');
            $cmd->setSubType('other');
            $cmd->setConfiguration('jeedom_cmd_type', 'Action/Volet Bouton Descendre');
            $cmd->save();
        }
        // Stop
        if (!is_object($eqLogic->getCmd(null, 'stop'))) {
            $cmd = new nhcCmd();
            $cmd->setName('Stop');
            $cmd->setEqLogic_id($eqLogic->getId());
            $cmd->setLogicalId('stop');
            $cmd->setType('action');
            $cmd->setSubType('other');
            $cmd->setConfiguration('jeedom_cmd_type', 'Action/Volet Bouton Stop');
            $cmd->save();
        }
        // Slider (optionnel, pour gestion du pourcentage)
        $sliderCmd = $eqLogic->getCmd(null, 'slider');
        if (!is_object($sliderCmd)) {
            $sliderCmd = new nhcCmd();
            $sliderCmd->setName('Position');
            $sliderCmd->setEqLogic_id($eqLogic->getId());
            $sliderCmd->setLogicalId('slider');
            $sliderCmd->setType('action');
            $sliderCmd->setSubType('slider');
            $sliderCmd->setConfiguration('minValue', 0);
            $sliderCmd->setConfiguration('maxValue', 100);
            $sliderCmd->setConfiguration('jeedom_cmd_type', 'Action/Volet Bouton Slider');
            $sliderCmd->setValue($positionCmd->getId());
            $sliderCmd->save();
        } else {
            $sliderCmd->setValue($positionCmd->getId());
            $sliderCmd->save();
        }
    }
}

class nhcCmd extends cmd {
  /*     * *************************Attributs****************************** */

  /*     * ***********************Methode static*************************** */

  /*     * *********************Methode d'instance************************* */

  // Exécution d'une commande Jeedom pour le plugin Niko Home Control
  public function execute($_options = array()) {
    // Récupère l'identifiant logique de la commande (ex : up, down, stop, slider)
    $logicalId = $this->getLogicalId();
    // Récupère l'équipement parent associé à la commande
    $eqLogic = $this->getEqLogic();
    // On ne traite que les commandes volet spécifiques
    if (in_array($logicalId, array('up', 'down', 'stop', 'slider'))) {
      // Récupère l'UUID de l'équipement cible
      $uuid = $eqLogic->getConfiguration('uuid');
      $commandType = '';
      $value = null;
      // Détermine le type de commande et la valeur à envoyer selon l'action
      if ($logicalId == 'up') {
        $commandType = 'Action'; // Action pour monter le volet
        $value = 'Open';
      } elseif ($logicalId == 'down') {
        $commandType = 'Action'; // Action pour descendre le volet
        $value = 'Close';
      } elseif ($logicalId == 'stop') {
        $commandType = 'Action'; // Action pour stopper le volet
        $value = 'Stop';
      } elseif ($logicalId == 'slider') {
        $commandType = 'Position'; // Action pour positionner le volet
        $value = isset($_options['slider']) ? strval(intval($_options['slider'])) : '0';
      }
      // Envoie la commande au démon Python, qui la relaie en MQTT
      try {
        nhc::sendCommand($uuid, $commandType, $value);
      } catch (Exception $e) {
        log::add('nhc', 'error', 'Erreur lors de l\'envoi de la commande MQTT : ' . $e->getMessage());
      }
    }
    // ...autres types de commandes si besoin...
  }

  /*     * **********************Getteur Setteur*************************** */
}
