# PHP 8.4 系の最新パッチ版（2026-12 時点の安定版：8.4.28）
# CVE-2026-109618 / CVE-2026-109619 は 8.4.27 で修正済み。
# 更新するときはここのバージョンを上げ、`docker compose build --pull --no-cache app` で作り直す。
FROM php:8.4.28-fpm

# 必要なパッケージをインストール（推奨パッケージは入れず、キャッシュも残さない）
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        curl \
        libpng-dev \
        libonig-dev \
        libxml2-dev \
        libzip-dev \
        zip \
        unzip \
    && rm -rf /var/lib/apt/lists/*

# PHP拡張のインストール
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# PHPの設定（アップロード上限など）
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# Composerのインストール
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ホストと同じ UID/GID の一般ユーザーで動かす（root 所有のファイルを作らないため）
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app && useradd -u ${UID} -g app -m -s /bin/bash app \
    && mkdir -p /var/www && chown app:app /var/www

WORKDIR /var/www

COPY --chown=app:app . /var/www

USER app

RUN composer install --no-interaction --optimize-autoloader

CMD ["php-fpm"]
