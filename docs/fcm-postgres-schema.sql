BEGIN;

CREATE TABLE IF NOT EXISTS fcm_device_tokens (
    id SERIAL PRIMARY KEY,
    installation_id VARCHAR(128) NOT NULL UNIQUE,
    user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    token VARCHAR(512) NOT NULL UNIQUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    last_updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS song_request_fcm_tokens (
    song_request_id INTEGER NOT NULL REFERENCES song_requests(id) ON DELETE CASCADE ON UPDATE CASCADE,
    device_token_id INTEGER NOT NULL REFERENCES fcm_device_tokens(id) ON DELETE CASCADE ON UPDATE CASCADE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (song_request_id, device_token_id)
);

CREATE INDEX IF NOT EXISTS idx_song_request_fcm_tokens_device
    ON song_request_fcm_tokens(device_token_id);

CREATE TABLE IF NOT EXISTS fcm_notification_outbox (
    id BIGSERIAL PRIMARY KEY,
    idempotency_key VARCHAR(200) NOT NULL UNIQUE,
    song_request_id INTEGER NOT NULL REFERENCES song_requests(id) ON DELETE CASCADE ON UPDATE CASCADE,
    device_token_id INTEGER NOT NULL REFERENCES fcm_device_tokens(id) ON DELETE CASCADE ON UPDATE CASCADE,
    title VARCHAR(120) NOT NULL,
    body VARCHAR(500) NOT NULL,
    data_json TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    attempt_count SMALLINT NOT NULL DEFAULT 0,
    next_attempt_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    locked_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at TIMESTAMP NULL,
    error_summary TEXT NULL
);

CREATE INDEX IF NOT EXISTS idx_fcm_outbox_pending
    ON fcm_notification_outbox(status, next_attempt_at);

COMMIT;
