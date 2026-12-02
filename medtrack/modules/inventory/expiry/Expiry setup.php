-- Run this once in phpMyAdmin (database: medtrack_db)
-- Each row = one batch (delivery) of a medicine, with its own expiry date.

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

-- Optional sample data (change medicine_id to ones that exist in your table)
-- INSERT INTO medicine_batches (medicine_id, batch_number, quantity, expiry_date)
-- VALUES (1, 'B-001', 50, DATE_ADD(CURDATE(), INTERVAL 20 DAY)),
--        (1, 'B-002', 80, DATE_ADD(CURDATE(), INTERVAL 200 DAY));
