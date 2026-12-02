# Agent Ready: WordPress with an MCP door and agent levels, for Railway (or any Docker host).
# Build from the repo root:
#   docker build -f docker/Dockerfile -t agent-ready .
#
# What's in it (docs/decisions/0002-template-not-fork.md):
#   - the official WordPress image, pinned;
#   - the official MCP Adapter plugin, pinned by version and checksum;
#   - Enable Abilities for MCP, the abilities and the OAuth door, at the audited commit with its vendor's commits checked;
#   - Agent Ready (this repository's plugin): agent users, levels, the guard;
#   - a must-use loader that keeps all three on, whatever the database says.
# Core, plugins and themes come from the image on every start; only uploads live on the volume
# (docs/decisions/0004-what-lives-on-the-volume.md).

# The plugins are PHP, the same on every platform, so they're fetched once on the build machine's own platform (no emulated
# step in a multi-arch release), then copied into the WordPress image.
FROM --platform=$BUILDPLATFORM composer:2.8.12 AS plugins

# The MCP Adapter's release zip (it carries its Composer dependencies). Bump the version and the checksum together.
ARG MCP_ADAPTER_VERSION=0.7.2
ARG MCP_ADAPTER_SHA256=baab734f26bd347a87947d141bb0728a8594ab7f17af03d2ae2e95e31d828b5b
RUN set -eux; \
    curl -fsSL -o /tmp/mcp-adapter.zip \
      "https://github.com/WordPress/mcp-adapter/releases/download/v${MCP_ADAPTER_VERSION}/mcp-adapter.zip"; \
    echo "${MCP_ADAPTER_SHA256}  /tmp/mcp-adapter.zip" | sha256sum -c -; \
    mkdir -p /build; \
    unzip -q /tmp/mcp-adapter.zip -d /build/; \
    test -f /build/mcp-adapter/mcp-adapter.php

# Enable Abilities for MCP, fetched by the same script the tests use: its git commit, then its vendor from its own
# composer.lock, every commit checked against the audit (docs/decisions/0002-template-not-fork.md). Move a pin only after
# re-auditing the diff, in tests/fetch-abilities.sh.
COPY tests/fetch-abilities.sh /usr/local/bin/fetch-abilities.sh
RUN fetch-abilities.sh /build

FROM wordpress:7.1.5-php8.4-apache

COPY --from=plugins /build/mcp-adapter /usr/src/wordpress/wp-content/plugins/mcp-adapter
COPY --from=plugins /build/enable-abilities-for-mcp /usr/src/wordpress/wp-content/plugins/enable-abilities-for-mcp
COPY plugin/agent-ready /usr/src/wordpress/wp-content/plugins/agent-ready
COPY docker/agent-ready-loader.php /usr/src/wordpress/wp-content/mu-plugins/agent-ready-loader.php
RUN chown -R www-data:www-data /usr/src/wordpress/wp-content

# Media goes to the trash like posts do, so an agent's "delete" is a trash it can't empty (guard.php).
# Code can't be changed from the dashboard: it would vanish on the next deploy, so the image is where it changes.
ENV WORDPRESS_CONFIG_EXTRA="define( 'MEDIA_TRASH', true ); define( 'DISALLOW_FILE_MODS', true );"

# Salts that survive a deploy, with nothing to configure. Only uploads are on a volume, so every deploy starts from a fresh
# wp-config.php, and the official entrypoint fills any salt it isn't given with a new random one: everyone would be signed
# out, and every nonce and approval link broken, on each deploy. Given WordPress's own placeholder instead, wp_salt()
# generates each salt once and keeps it in the database (pluggable.php), so they last as long as the site. Setting
# WORDPRESS_AUTH_KEY and friends to real values still overrides this (docs/decisions/0004-what-lives-on-the-volume.md).
ENV WORDPRESS_AUTH_KEY="put your unique phrase here" \
    WORDPRESS_SECURE_AUTH_KEY="put your unique phrase here" \
    WORDPRESS_LOGGED_IN_KEY="put your unique phrase here" \
    WORDPRESS_NONCE_KEY="put your unique phrase here" \
    WORDPRESS_AUTH_SALT="put your unique phrase here" \
    WORDPRESS_SECURE_AUTH_SALT="put your unique phrase here" \
    WORDPRESS_LOGGED_IN_SALT="put your unique phrase here" \
    WORDPRESS_NONCE_SALT="put your unique phrase here"

# The uploads volume is mounted owned by root; hand it to www-data, then run the official entrypoint.
COPY docker/entrypoint.sh /usr/local/bin/agent-ready-entrypoint.sh
ENTRYPOINT ["agent-ready-entrypoint.sh"]
CMD ["apache2-foreground"]
