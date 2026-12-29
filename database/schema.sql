SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS users
(
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    telegram_id       BIGINT          NOT NULL UNIQUE,
    username          VARCHAR(255)    NOT NULL,
    current_puzzle_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    created_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;
CREATE TABLE IF NOT EXISTS puzzles
(
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            INT           NOT NULL DEFAULT 0,
    question        TEXT          NOT NULL,
    image           VARCHAR(255)  NULL     DEFAULT NULL,
    answer          VARCHAR(255)  NOT NULL,
    success_message VARCHAR(1000) NOT NULL DEFAULT 'Отличная работа! Ребус решён!'
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS bot_updates
(
    update_id   BIGINT    NOT NULL PRIMARY KEY,
    received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS bot_reply_routes
(
    admin_chat_id    BIGINT NOT NULL,
    admin_message_id BIGINT NOT NULL,
    telegram_id      BIGINT NOT NULL,
    PRIMARY KEY (admin_chat_id, admin_message_id)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS bot_broadcasts
(
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_chat_id BIGINT      NOT NULL,
    message       TEXT        NOT NULL,
    status        VARCHAR(16) NOT NULL DEFAULT 'draft',
    created_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS bot_broadcast_targets
(
    broadcast_id BIGINT UNSIGNED  NOT NULL,
    telegram_id  BIGINT           NOT NULL,
    status       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    available_at BIGINT UNSIGNED  NOT NULL DEFAULT 0,
    attempts     INT UNSIGNED     NOT NULL DEFAULT 0,
    PRIMARY KEY (broadcast_id, telegram_id),
    INDEX bot_broadcast_pending (status, available_at, broadcast_id)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;
