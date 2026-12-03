CREATE TABLE IF NOT EXISTS chat_typing_status (
    match_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    is_typing TINYINT(1) NOT NULL DEFAULT 0,
    last_typed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (match_id, user_id),
    INDEX idx_chat_typing_recent (match_id, is_typing, last_typed_at),
    CONSTRAINT fk_chat_typing_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    CONSTRAINT fk_chat_typing_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
