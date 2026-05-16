FROM php:8.2-fpm

# 安装系统依赖
RUN apt-get update && apt-get install -y \
    libzip-dev \
    zip \
    unzip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql zip gd \
    && rm -rf /var/lib/apt/lists/*

# 设置工作目录
WORKDIR /var/www/html

# 复制后端代码
COPY . /var/www/html/

# 安装 Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 复制 composer.json 到 /var/www/
COPY composer.json /var/www/

# 安装依赖到 /var/www/vendor
WORKDIR /var/www/
RUN composer install --no-dev --optimize-autoloader --no-scripts --prefer-dist && \
    chown -R www-data:www-data /var/www/vendor

# 切换回 web 根目录
WORKDIR /var/www/html

# 设置权限
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# 配置 PHP
RUN echo "upload_max_filesize = 10M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 10M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "session.gc_maxlifetime = 86400" >> /usr/local/etc/php/conf.d/session.ini

EXPOSE 9000

CMD ["php-fpm"]
