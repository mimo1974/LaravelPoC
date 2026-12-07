FROM node:22-bookworm-slim AS node

FROM serversideup/php:8.5-fpm-nginx
USER root
RUN install-php-extensions sockets bcmath
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
USER www-data
