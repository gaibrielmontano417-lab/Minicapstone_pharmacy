CREATE TABLE IF NOT EXISTS medicine_batches (
    batch_id        INT AUTO_INCREMENT PRIMARY KEY,
    medicine_id     INT NOT NULL,
    batch_number    VARCHAR(50) NOT NULL,
    quantity        INT NOT NULL DEFAULT 0,
    expiry_date     DATE NOT NULL,
    date_received   DATE NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (medicine_id) REFERENCES medicines(medicine_id)
        ON DELETE CASCADE
);
