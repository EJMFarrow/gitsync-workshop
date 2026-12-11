FROM php:8.3-apache-bookworm

ARG MOODLE_REF=MOODLE_405_STABLE
ARG STACK_REF=master
ARG GITSYNC_REF=main
ARG IMPORTASVERSION_REF=main

ENV MOODLE_DIR=/var/www/html \
    MOODLE_DATA=/var/moodledata

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl git unzip default-mysql-client maxima maxima-share \
        libfreetype6-dev libicu-dev libjpeg62-turbo-dev libonig-dev \
        libpng-dev libxml2-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd intl mbstring mysqli opcache soap zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Moodle is deliberately built from source so the workshop can pin compatible
# releases through build arguments when preparing a course delivery.
RUN git clone --depth 1 --branch "${MOODLE_REF}" https://github.com/moodle/moodle.git "${MOODLE_DIR}" \
    && git clone --depth 1 --branch "${IMPORTASVERSION_REF}" https://github.com/maths/moodle-qbank_importasversion.git "${MOODLE_DIR}/question/bank/importasversion" \
    && git clone --depth 1 --branch "${GITSYNC_REF}" https://github.com/maths/moodle-qbank_gitsync.git "${MOODLE_DIR}/question/bank/gitsync" \
    && git clone --depth 1 https://github.com/maths/moodle-qbehaviour_adaptivemultipart.git "${MOODLE_DIR}/question/behaviour/adaptivemultipart" \
    && git clone --depth 1 https://github.com/maths/moodle-qbehaviour_dfexplicitvaildate.git "${MOODLE_DIR}/question/behaviour/dfexplicitvaildate" \
    && git clone --depth 1 https://github.com/maths/moodle-qbehaviour_dfcbmexplicitvaildate.git "${MOODLE_DIR}/question/behaviour/dfcbmexplicitvaildate" \
    && git clone --depth 1 --branch "${STACK_REF}" https://github.com/maths/moodle-qtype_stack.git "${MOODLE_DIR}/question/type/stack" \
    && mkdir -p "${MOODLE_DATA}" \
    && chown -R www-data:www-data "${MOODLE_DIR}" "${MOODLE_DATA}"

COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/workshop-moodle-entrypoint
COPY --chmod=755 provision_gitsync.php prepare_stack.php seed_workshop.php write_config.php /usr/local/bin/
RUN printf '%s\n' 'max_input_vars=5000' > /usr/local/etc/php/conf.d/moodle-workshop.ini

EXPOSE 80
ENTRYPOINT ["workshop-moodle-entrypoint"]
