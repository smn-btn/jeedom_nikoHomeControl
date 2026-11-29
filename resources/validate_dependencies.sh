#!/bin/bash

# Script de validation des dépendances pour le plugin Niko Home Control

BASEDIR=$(cd "$(dirname "$0")/.." && pwd)
# python_venv : créé par le core Jeedom (packages.json) ; venv : ancien chemin (install_apt.sh)
PYTHON=""
for d in python_venv venv; do
    if [ -x "$BASEDIR/resources/$d/bin/python3" ]; then
        PYTHON="$BASEDIR/resources/$d/bin/python3"
        break
    fi
done

if [ -z "$PYTHON" ]; then
    echo "NOK: Environnement virtuel non trouvé"
    exit 1
fi

# Vérification des modules Python
"$PYTHON" -c "import paho.mqtt.client as mqtt; import requests" >/dev/null 2>&1

if [ $? -eq 0 ]; then
    echo "OK"
    exit 0
else
    echo "NOK: Modules Python manquants"
    exit 1
fi
