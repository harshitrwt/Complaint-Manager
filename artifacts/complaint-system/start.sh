#!/bin/bash
set -e

MYSQL_DATADIR="/home/runner/mysql-data"
MYSQL_SOCKET="/tmp/mysql_complaint.sock"
MYSQL_PORT=3307
MYSQL_LOG="/tmp/mysql_complaint.log"
APP_DIR="$(cd "$(dirname "$0")" && pwd)"

# Start MySQL if not running
if ! mysqladmin --socket="$MYSQL_SOCKET" ping --silent 2>/dev/null; then
    echo "[start.sh] Starting MySQL..."
    mysqld \
        --datadir="$MYSQL_DATADIR" \
        --socket="$MYSQL_SOCKET" \
        --port="$MYSQL_PORT" \
        --bind-address=127.0.0.1 \
        --pid-file=/tmp/mysql_complaint.pid \
        --log-error="$MYSQL_LOG" \
        --skip-networking=OFF \
        --daemonize=ON

    # Wait for MySQL to start
    for i in $(seq 1 20); do
        if mysqladmin --socket="$MYSQL_SOCKET" ping --silent 2>/dev/null; then
            echo "[start.sh] MySQL started."
            break
        fi
        sleep 0.5
    done
fi

# Create DB and tables
echo "[start.sh] Initializing database schema..."
mysql --socket="$MYSQL_SOCKET" -u root < "$APP_DIR/schema.sql" 2>/dev/null || true

echo "[start.sh] Starting PHP server on port ${PORT:-3000}..."
cd "$APP_DIR"
exec php -S 0.0.0.0:${PORT:-3000} -t "$APP_DIR"
