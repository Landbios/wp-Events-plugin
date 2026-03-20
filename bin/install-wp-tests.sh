#!/usr/bin/env bash
# bin/install-wp-tests.sh
#
# Sets up the WordPress core test library used by PHPUnit.
# Adapted from the official WordPress plugin scaffold script.
#
# Usage:
#   bash bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] [wp-version]
#
# Example:
#   bash bin/install-wp-tests.sh wordpress_test root '' localhost latest

set -e

DB_NAME=${1:-wordpress_test}
DB_USER=${2:-root}
DB_PASS=${3:-''}
DB_HOST=${4:-localhost}
WP_VERSION=${5:-latest}

WP_TESTS_DIR=${WP_TESTS_DIR:-/tmp/wordpress-tests-lib}
WP_CORE_DIR=${WP_CORE_DIR:-/tmp/wordpress}

download() {
    if [ $(which curl) ]; then
        curl -s "$1" > "$2"
    elif [ $(which wget) ]; then
        wget -nv -O "$2" "$1"
    fi
}

if [[ $WP_VERSION == 'latest' ]]; then
    local_version=$(download https://api.wordpress.org/core/version-check/1.7/ - | grep -o '"version":"[^"]*"' | head -1 | sed 's/"version":"//;s/"//')
    WP_VERSION=$local_version
fi

WP_TESTS_TAG="tags/${WP_VERSION}"
if [[ $WP_VERSION == 'trunk' ]]; then
    WP_TESTS_TAG="trunk"
fi

SVN_REPO=https://develop.svn.wordpress.org/${WP_TESTS_TAG}/

# Install WordPress core.
if [ ! -d $WP_CORE_DIR ]; then
    mkdir -p $WP_CORE_DIR
    download https://wordpress.org/wordpress-${WP_VERSION}.tar.gz /tmp/wordpress.tar.gz
    tar --strip-components=1 -zxmf /tmp/wordpress.tar.gz -C $WP_CORE_DIR
fi

# Install WordPress test library.
if [ ! -d $WP_TESTS_DIR ]; then
    mkdir -p $WP_TESTS_DIR
    svn co --quiet $SVN_REPO $WP_TESTS_DIR
fi

# Create wp-tests-config.php.
if [ ! -f $WP_TESTS_DIR/wp-tests-config.php ]; then
    download https://develop.svn.wordpress.org/${WP_TESTS_TAG}/wp-tests-config-sample.php "$WP_TESTS_DIR/wp-tests-config.php"
    # Substitute placeholders.
    sed -i "s|dirname( __FILE__ ) . '/src/'|'${WP_CORE_DIR}/'|" "$WP_TESTS_DIR/wp-tests-config.php"
    sed -i "s|youremptytestdbnamehere|${DB_NAME}|"              "$WP_TESTS_DIR/wp-tests-config.php"
    sed -i "s|yourusernamehere|${DB_USER}|"                     "$WP_TESTS_DIR/wp-tests-config.php"
    sed -i "s|yourpasswordhere|${DB_PASS}|"                     "$WP_TESTS_DIR/wp-tests-config.php"
    sed -i "s|localhost|${DB_HOST}|"                            "$WP_TESTS_DIR/wp-tests-config.php"
fi

# Create the test MySQL database.
mysqladmin create $DB_NAME --user="$DB_USER" --password="$DB_PASS" --host="$DB_HOST" 2>/dev/null || true

echo "WordPress test library installed."
echo "Now run: phpunit --configuration phpunit.xml"
