SET NAMES utf8mb4;
ALTER TABLE `user`
    ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `email`,
    ADD COLUMN `role` ENUM('user', 'manager', 'admin') NOT NULL DEFAULT 'user' AFTER `password_hash`;

CREATE INDEX idx_goods_price ON goods(price);

INSERT INTO `user` (`name`, `email`, `password_hash`, `role`, `phone_number`) VALUES
('Адміністратор', 'admin@autoparts.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+380500000001'),
('Менеджер', 'manager@autoparts.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', '+380500000002'),
('Тестовий Клієнт', 'client@autoparts.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '+380500000003')
ON DUPLICATE KEY UPDATE
    `password_hash` = VALUES(`password_hash`),
    `role` = VALUES(`role`);