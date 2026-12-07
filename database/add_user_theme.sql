-- Run on the shared database BEFORE installing the PHP patch.
ALTER TABLE User ADD COLUMN IF NOT EXISTS Theme
    ENUM('midnight', 'arcade', 'forest', 'light') NOT NULL DEFAULT 'midnight';
