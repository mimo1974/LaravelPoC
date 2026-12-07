-- Test database for phpunit; runs only on first start of an empty volume. User matches DB_USERNAME=app.
CREATE DATABASE IF NOT EXISTS app_test;
GRANT ALL PRIVILEGES ON app_test.* TO 'app'@'%';
