#!/usr/bin/env bash
#
# Lost Cause museum tour server: installer and updater.
#
#   curl -fsSL https://raw.githubusercontent.com/caritechsolutions/lostcause/main/install.sh | sudo bash
#
# Run the same command again to update an existing install: it pulls the
# latest code, applies new database migrations and reloads the services.
# The database, config/config.php and uploaded media are left alone.
#
# Optional settings, passed as environment variables to bash:
#
#   curl -fsSL .../install.sh | sudo ADMIN_EMAIL=you@example.com MUSEUM_NAME="My Museum" bash
#
#   ADMIN_EMAIL     first admin's sign-in email      (default admin@example.com)
#   MUSEUM_NAME     name of the museum               (default My Museum)
#   SERVER_NAME     hostname nginx answers to        (default _ = any)
#   MAX_UPLOAD_MB   largest media upload, in MB      (default 512)
#   TRUSTED_PROXY   address of the reverse proxy in front of this server,
#                   e.g. Nginx Proxy Manager. Comma-separated IPs or CIDRs.
#                   Set it so the server sees visitors' real addresses.
#   DEMO_DATA       set to 1 to add three sample exhibits with media and
#                   quizzes (remove later: php bin/seed-demo.php --remove)
#   BRANCH          git branch to install            (default main)
#   APP_DIR         install location                 (default /opt/lostcause)

set -euo pipefail

REPO_URL="${REPO_URL:-https://github.com/caritechsolutions/lostcause.git}"
BRANCH="${BRANCH:-main}"
APP_DIR="${APP_DIR:-/opt/lostcause}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@example.com}"
MUSEUM_NAME="${MUSEUM_NAME:-My Museum}"
SETTINGS_FILE="${APP_DIR}/config/install.env"

# Server settings are remembered between runs, so an update keeps them
# unless a new value is passed in.
if [ -f "$SETTINGS_FILE" ]; then
    while IFS='=' read -r key value; do
        case "$key" in
            SERVER_NAME)   SERVER_NAME="${SERVER_NAME:-$value}" ;;
            MAX_UPLOAD_MB) MAX_UPLOAD_MB="${MAX_UPLOAD_MB:-$value}" ;;
            TRUSTED_PROXY) TRUSTED_PROXY="${TRUSTED_PROXY:-$value}" ;;
        esac
    done < "$SETTINGS_FILE"
fi
SERVER_NAME="${SERVER_NAME:-_}"
MAX_UPLOAD_MB="${MAX_UPLOAD_MB:-512}"
TRUSTED_PROXY="${TRUSTED_PROXY:-}"
DEMO_DATA="${DEMO_DATA:-0}"
DB_NAME="lostcause"
DB_USER="lostcause"
CREDENTIALS_FILE="/root/lostcause-admin.txt"

say()  { printf '\n==> %s\n' "$*"; }
fail() { printf '\nERROR: %s\n' "$*" >&2; exit 1; }

# Use systemd where it is running, plain service scripts otherwise
# (containers and some minimal images have no systemd).
svc() {
    local action="$1" name="$2"
    if [ -d /run/systemd/system ]; then
        systemctl "$action" "$name"
    else
        service "$name" "$action"
    fi
}

svc_enable() {
    if [ -d /run/systemd/system ]; then
        systemctl enable "$1" >/dev/null 2>&1 || true
    fi
}

check_system() {
    [ "$(id -u)" -eq 0 ] || fail "Run this as root (use sudo)."
    command -v apt-get >/dev/null || fail "This installer supports Ubuntu and Debian only."
    case "$MAX_UPLOAD_MB" in
        ''|*[!0-9]*) fail "MAX_UPLOAD_MB must be a whole number." ;;
    esac
    case "$TRUSTED_PROXY" in
        *[!0-9a-fA-F.:/,]*) fail "TRUSTED_PROXY must be IP addresses or CIDR ranges separated by commas." ;;
    esac
    case "$SERVER_NAME" in
        *[!A-Za-z0-9._*-]*) fail "SERVER_NAME must be a hostname." ;;
    esac
}

install_packages() {
    say "Installing packages (nginx, PHP, MariaDB)"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -qq
    apt-get install -y -qq \
        nginx mariadb-server git curl openssl ca-certificates \
        php-fpm php-cli php-mysql php-mbstring php-xml php-curl php-gd php-intl >/dev/null

    PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
    PHP_FPM="php${PHP_VER}-fpm"
    PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"
    [ -d "/etc/php/${PHP_VER}/fpm" ] || fail "PHP-FPM ${PHP_VER} was not installed correctly."
}

fetch_code() {
    if [ -d "${APP_DIR}/.git" ]; then
        say "Updating code in ${APP_DIR}"
        git -C "$APP_DIR" fetch --quiet origin "$BRANCH"
        git -C "$APP_DIR" checkout --quiet "$BRANCH"
        git -C "$APP_DIR" pull --quiet --ff-only origin "$BRANCH" \
            || fail "Could not update ${APP_DIR}: it has local changes. Commit or discard them, then run this again."
    else
        [ ! -e "$APP_DIR" ] || [ -z "$(ls -A "$APP_DIR" 2>/dev/null)" ] \
            || fail "${APP_DIR} exists and is not a Lost Cause install."
        say "Downloading code to ${APP_DIR}"
        git clone --quiet --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
    fi
}

setup_database() {
    svc_enable mariadb
    svc start mariadb >/dev/null 2>&1 || svc restart mariadb >/dev/null

    # MariaDB can take a moment to accept connections after starting.
    local tries=0
    until mariadb -e 'SELECT 1' >/dev/null 2>&1; do
        tries=$((tries + 1))
        [ "$tries" -lt 30 ] || fail "MariaDB did not start."
        sleep 1
    done

    if [ -f "${APP_DIR}/config/config.php" ]; then
        say "Keeping existing config/config.php"
        return
    fi

    say "Creating database and config"
    local db_pass
    db_pass="$(openssl rand -hex 16)"
    mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${db_pass}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${db_pass}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

    local socket
    socket="$(mariadb -N -B -e 'SELECT @@socket')"
    sed -e "s|'pass'   => 'change-me'|'pass'   => '${db_pass}'|" \
        -e "s|'socket' => '/run/mysqld/mysqld.sock'|'socket' => '${socket}'|" \
        "${APP_DIR}/config/config.example.php" > "${APP_DIR}/config/config.php"
    grep -q "$db_pass" "${APP_DIR}/config/config.php" || fail "Could not write config/config.php."
}

set_permissions() {
    mkdir -p "${APP_DIR}/storage/media"
    chown -R www-data:www-data "${APP_DIR}/storage"
    chown root:www-data "${APP_DIR}/config/config.php"
    chmod 640 "${APP_DIR}/config/config.php"
}

configure_php() {
    say "Configuring PHP ${PHP_VER}"
    cat > "/etc/php/${PHP_VER}/fpm/conf.d/90-lostcause.ini" <<INI
; Written by Lost Cause install.sh
upload_max_filesize = ${MAX_UPLOAD_MB}M
post_max_size = $((MAX_UPLOAD_MB + 16))M
max_execution_time = 600
max_input_time = 600
session.gc_maxlifetime = 28800
expose_php = Off
INI
    svc_enable "$PHP_FPM"
    svc restart "$PHP_FPM" >/dev/null
}

configure_nginx() {
    say "Configuring nginx"
    # Only listen on IPv6 where the server has it; nginx refuses to start otherwise.
    local listen_v6="# IPv6 is not available on this server"
    if [ -f /proc/net/if_inet6 ]; then
        listen_v6="listen [::]:80 default_server;"
    fi
    # Behind a reverse proxy, take the visitor's address from the header the
    # proxy sets, but only when the request really comes from that proxy.
    local real_ip="# No reverse proxy configured (TRUSTED_PROXY)"
    if [ -n "$TRUSTED_PROXY" ]; then
        real_ip="real_ip_header X-Forwarded-For;"
        local proxy
        for proxy in ${TRUSTED_PROXY//,/ }; do
            real_ip="${real_ip} set_real_ip_from ${proxy};"
        done
    fi
    sed -e "s|__LISTEN_IPV6__|${listen_v6}|g" \
        -e "s|__REAL_IP__|${real_ip}|g" \
        -e "s|__APP_DIR__|${APP_DIR}|g" \
        -e "s|__PHP_SOCK__|${PHP_SOCK}|g" \
        -e "s|__SERVER_NAME__|${SERVER_NAME}|g" \
        -e "s|__MAX_UPLOAD_MB__|$((MAX_UPLOAD_MB + 16))|g" \
        "${APP_DIR}/deploy/nginx.conf.template" > /etc/nginx/sites-available/lostcause
    ln -sf /etc/nginx/sites-available/lostcause /etc/nginx/sites-enabled/lostcause
    rm -f /etc/nginx/sites-enabled/default
    nginx -t >/dev/null 2>&1 || { nginx -t; fail "nginx rejected the configuration."; }
    svc_enable nginx
    svc restart nginx >/dev/null
}

save_settings() {
    printf 'SERVER_NAME=%s\nMAX_UPLOAD_MB=%s\nTRUSTED_PROXY=%s\n' \
        "$SERVER_NAME" "$MAX_UPLOAD_MB" "$TRUSTED_PROXY" > "$SETTINGS_FILE"
    chmod 600 "$SETTINGS_FILE"
}

migrate_database() {
    say "Applying database migrations"
    php "${APP_DIR}/bin/migrate.php"
}

create_first_admin() {
    local users
    users="$(mariadb -N -B -e "SELECT COUNT(*) FROM \`${DB_NAME}\`.users")"
    if [ "$users" != "0" ]; then
        return
    fi
    say "Creating the first admin"
    ( umask 077; php "${APP_DIR}/bin/create-admin.php" "$ADMIN_EMAIL" "$MUSEUM_NAME" > "$CREDENTIALS_FILE" )
    NEW_ADMIN=1
}

seed_demo_data() {
    if [ "$DEMO_DATA" != "1" ]; then
        return
    fi
    say "Adding demo exhibits"
    php "${APP_DIR}/bin/seed-demo.php"
}

summary() {
    local ip
    ip="$(hostname -I 2>/dev/null | awk '{print $1}')"
    echo
    echo "------------------------------------------------------------"
    echo " Lost Cause is installed."
    echo
    if [ "$SERVER_NAME" != "_" ] && [ -n "$TRUSTED_PROXY" ]; then
        echo " Admin:   https://${SERVER_NAME}/admin"
    else
        echo " Admin:   http://${ip:-<server address>}/admin"
    fi
    if [ "${NEW_ADMIN:-0}" = "1" ]; then
        echo " Email:   ${ADMIN_EMAIL}"
        echo " $(grep '^Password:' "$CREDENTIALS_FILE")"
        echo
        echo " These sign-in details are also saved in ${CREDENTIALS_FILE}"
    else
        echo " Existing admin accounts were kept."
    fi
    echo
    if [ -n "$TRUSTED_PROXY" ]; then
        echo " Reverse proxy trusted: ${TRUSTED_PROXY}"
        echo
    fi
    echo " To update later, run this installer again."
    echo "------------------------------------------------------------"
}

main() {
    check_system
    install_packages
    fetch_code
    setup_database
    set_permissions
    configure_php
    configure_nginx
    save_settings
    migrate_database
    create_first_admin
    seed_demo_data
    summary
}

main "$@"
