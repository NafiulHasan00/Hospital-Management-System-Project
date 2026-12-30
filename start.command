#!/bin/bash
# ===========================================================
#  Start the Hospital PMS site and open it in the browser.
#
#  Double-click this file in Finder, or run it in a terminal:
#
#      ./start.command              serve on port 6869
#      PORT=8080 ./start.command    serve somewhere else
#      OPEN=0 ./start.command       do not open a browser
#      RESET=1 ./start.command      first go back to the clean sample data
#
#  Stop the server with Ctrl+C, then close the window.
# ===========================================================

PORT="${PORT:-6869}"
OPEN="${OPEN:-1}"

XAMPP=/Applications/XAMPP/xamppfiles/bin
ROOT="$(cd "$(dirname "$0")" && pwd)"

# the site builds its own database, but MySQL has to be up for that
if ! "$XAMPP/mysql" -u root -e 'SELECT 1' > /dev/null 2>&1; then
    echo "MySQL is not running. Start it in the XAMPP control panel, or with:"
    echo "    sudo /Applications/XAMPP/xamppfiles/xampp startmysql"
    echo "Then run this again."
    exit 1
fi

# RESET=1: delete the database, so the first page load builds it again
if [ "${RESET:-0}" = "1" ]; then
    printf 'This deletes everything in the hospital_pms database. Type yes to go on: '
    read -r ANSWER
    if [ "$ANSWER" = "yes" ]; then
        "$XAMPP/mysql" -u root -e 'DROP DATABASE IF EXISTS hospital_pms' && echo "Clean sample data will be loaded."
    else
        echo "Nothing was deleted."
    fi
fi

# another program on this port? say so instead of opening the wrong site
if lsof -nP -iTCP:"$PORT" -sTCP:LISTEN > /dev/null 2>&1; then
    echo "Port $PORT is already in use. Pick another one, for example: PORT=6870 ./start.command"
    exit 1
fi

# ports below 1024 are reserved on macOS and would need sudo
SUDO=""
if [ "$PORT" -lt 1024 ]; then
    SUDO="sudo"
    echo "Port $PORT is a privileged port, so macOS wants your password."
fi

echo "Serving $ROOT on http://localhost:$PORT"

# give the server a moment to come up, then show it
if [ "$OPEN" = "1" ]; then
    ( sleep 1; open "http://localhost:$PORT" ) &
fi

exec $SUDO "$XAMPP/php" -S "localhost:$PORT" -t "$ROOT"
