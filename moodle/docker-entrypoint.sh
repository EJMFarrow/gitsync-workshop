#!/usr/bin/env bash
set -euo pipefail

required=(MOODLE_WWWROOT MOODLE_DB_HOST MOODLE_DB_NAME MOODLE_DB_USER MOODLE_DB_PASSWORD MOODLE_ADMIN_USER MOODLE_ADMIN_PASSWORD MOODLE_ADMIN_EMAIL)
for variable in "${required[@]}"; do
    if [[ -z "${!variable:-}" ]]; then
        echo "Missing required environment variable: ${variable}" >&2
        exit 1
    fi
done

until mariadb-admin ping -h "$MOODLE_DB_HOST" -u"$MOODLE_DB_USER" -p"$MOODLE_DB_PASSWORD" --silent; do
    echo "Waiting for MariaDB..."
    sleep 2
done

# config.php belongs to the application image, whereas the database persists
# in a named volume. Recreate it before an upgrade after `compose down`.
if [[ ! -f /var/www/html/config.php ]] && mariadb -N -h "$MOODLE_DB_HOST" -u"$MOODLE_DB_USER" -p"$MOODLE_DB_PASSWORD" "$MOODLE_DB_NAME" -e "SHOW TABLES LIKE 'mdl_config'" | grep -qx 'mdl_config'; then
    php /usr/local/bin/write_config.php
fi

if [[ ! -f /var/www/html/config.php ]]; then
    echo "Installing Moodle and plugins..."
    php /var/www/html/admin/cli/install.php \
        --non-interactive --agree-license --lang=en \
        --wwwroot="$MOODLE_WWWROOT" --dataroot=/var/moodledata \
        --dbtype=mariadb --dbhost="$MOODLE_DB_HOST" --dbname="$MOODLE_DB_NAME" \
        --dbuser="$MOODLE_DB_USER" --dbpass="$MOODLE_DB_PASSWORD" \
        --fullname="GitSync STACK Workshop" --shortname="GITSYNC-STACK" \
        --adminuser="$MOODLE_ADMIN_USER" --adminpass="$MOODLE_ADMIN_PASSWORD" \
        --adminemail="$MOODLE_ADMIN_EMAIL"
fi

# Plugin code is built into the image. Upgrade is idempotent and covers image
# rebuilds that bring in a newer compatible plugin release.
php /var/www/html/admin/cli/upgrade.php --non-interactive

if [[ ! -f /var/moodledata/.gitsync-workshop-seeded ]]; then
    php /usr/local/bin/provision_gitsync.php
    php /usr/local/bin/prepare_stack.php
    php /usr/local/bin/seed_workshop.php
    touch /var/moodledata/.gitsync-workshop-seeded
    chown www-data:www-data /var/moodledata/.gitsync-workshop-seeded
fi

exec apache2-foreground
