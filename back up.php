-- Update with your Gmail credentials for sending
UPDATE settings SET setting_value = 'smtp.gmail.com' WHERE setting_key = 'email_host';
UPDATE settings SET setting_value = '587' WHERE setting_key = 'email_port';
UPDATE settings SET setting_value = 'tls' WHERE setting_key = 'email_encryption';
UPDATE settings SET setting_value = 'ianbidii7@gmail.com' WHERE setting_key = 'email_username';
UPDATE settings SET setting_value = 'your-16-digit-app-password' WHERE setting_key = 'email_password';

-- Update sender information (this is what customers see)
UPDATE settings SET setting_value = 'info@jambosafaris.co.ke' WHERE setting_key = 'email_from';
UPDATE settings SET setting_value = 'JamboSafaris' WHERE setting_key = 'email_from_name';

-- If any settings are missing, insert them
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES 
('email_host', 'smtp.gmail.com'),
('email_port', '587'),
('email_encryption', 'tls'),
('email_username', 'ianbidii7@gmail.com'),
('email_password', 'yocm fbcr nlfw oziw'),
('email_from', 'info@jambosafaris.co.ke'),
('email_from_name', 'JamboSafaris');