FROM php:8.3-cli-bookworm

ARG GITSYNC_REF=main

RUN apt-get update \
    && apt-get install -y --no-install-recommends git openssh-client ca-certificates \
    && rm -rf /var/lib/apt/lists/* \
    && git clone --depth 1 --branch "${GITSYNC_REF}" https://github.com/maths/moodle-qbank_gitsync.git /opt/gitsync \
    && git config --system user.name "Workshop Participant" \
    && git config --system user.email "participant@workshop.invalid"

COPY config.php /opt/gitsync/cli/config.php
COPY gitsync-proxy.php /usr/local/lib/gitsync-proxy.php
COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/workbench-entrypoint

WORKDIR /workspace
ENTRYPOINT ["workbench-entrypoint"]
CMD ["sleep", "infinity"]
