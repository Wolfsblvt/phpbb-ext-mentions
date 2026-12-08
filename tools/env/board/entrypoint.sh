#!/bin/sh
# First start: install an empty English board from the command line. Later starts: just serve.
set -eu
cd /var/www/html

if [ ! -s config.php ]; then
  echo "board: waiting for the database"
  until php -r 'exit(@mysqli_connect(getenv("DB_HOST"), getenv("DB_USER"), getenv("DB_PASSWORD"), getenv("DB_NAME")) ? 0 : 1);'; do sleep 2; done

  cat > /tmp/install-config.yml <<YML
installer:
    admin:
        name: ${BOARD_ADMIN_NAME}
        password: ${BOARD_ADMIN_PASSWORD}
        email: admin@example.test
    board:
        lang: en
        name: Mentions test board
        description: Local board for developing wolfsblvt/mentions
    database:
        dbms: mysqli
        dbhost: ${DB_HOST}
        dbport: ~
        dbuser: ${DB_USER}
        dbpasswd: ${DB_PASSWORD}
        dbname: ${DB_NAME}
        table_prefix: phpbb_
    email:
        enabled: false
        smtp_delivery: ~
        smtp_host: ~
        smtp_port: ~
        smtp_auth: ~
        smtp_user: ~
        smtp_pass: ~
    server:
        cookie_secure: false
        server_protocol: http://
        force_server_vars: true
        server_name: localhost
        server_port: ${BOARD_PORT}
        script_path: /
    extensions: []
YML

  echo "board: installing phpBB"
  php install/phpbbcli.php install /tmp/install-config.yml
  rm -f /tmp/install-config.yml
  rm -rf install
  chown -R www-data:www-data /var/www/html
  echo "board: installed"
fi

exec docker-php-entrypoint "$@"
