-- =====================================================================
-- Golden Blade Barbershop - seed.sql   (run AFTER schema.sql)
-- 1 admin, 2 barber logins, 2 clients | 3 barbers | 6 services | 11 appointments
-- Dates are relative to the day you import, so "today's schedule" is never empty.
-- Plain passwords are in README.md (hashes below are real bcrypt hashes).
-- =====================================================================
USE barber_shop;

INSERT INTO users (username, email, password_hash, role) VALUES
  ('admin', 'admin@goldenblade.example', '$2y$10$uCWXZ0BtfU5EegRAtSb2pOzPV/9SONplZgb3Z6075PJlqNftoVs3G', 'admin'),
  ('Eric Mutabazi', 'eric@goldenblade.example', '$2y$10$RfDUiQ6PWEd5rsJCZODDfuqNKhs8l2cV4LAHeO681ht1mNQc..kcu', 'barber'),
  ('Patrick Niyonzima', 'patrick@goldenblade.example', '$2y$10$PvT9.0t0GZItKt2.kR4jM.MuCXWW.ODucii/aIhrhQgAPbOfoq4R.', 'barber'),
  ('Alice Uwimana', 'alice@example.com', '$2y$10$ZOZ.k03p9gX5I.FNKmUVyukFpTZYdxaS7dL.2dAt1rfWN5qhLQK8W', 'client'),
  ('David Kamanzi', 'david@example.com', '$2y$10$sW6FeNsQrpIG5iwT9/0see2FkSTlvTD9Go7dA./NFMJCDv0T6q4JO', 'client');

-- barber login <-> profile link: users.username = barbers.full_name
-- Samuel Habimana has no login and no bookings (shows the LEFT JOIN count of 0).
INSERT INTO barbers (full_name, phone, specialization) VALUES
  ('Eric Mutabazi',     '+250 788 100 101', 'Skin fades and modern tapers'),
  ('Patrick Niyonzima', '+250 788 100 102', 'Classic cuts and beard design'),
  ('Samuel Habimana',   '+250 788 100 103', 'Kids cuts and hair styling');

INSERT INTO services (name, price, duration_minutes) VALUES
  ('Classic Haircut',       5000.00, 30),
  ('Beard Trim',            3000.00, 30),
  ('Haircut and Beard',     7500.00, 60),
  ('Kids Haircut',          3500.00, 30),
  ('Hot Towel Shave',       6000.00, 45),
  ('Hair Wash and Styling', 4000.00, 30);

-- appointment_time = day + time ; no two non-cancelled bookings overlap for one barber
INSERT INTO appointments (client_name, client_phone, barber_id, service_id, appointment_time, status) VALUES
  ('Alice Uwimana', '+250 788 200 001', 1, 3, TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '10:00:00'), 'completed'),
  ('David Kamanzi', '+250 788 200 002', 2, 5, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '14:00:00'), 'completed'),
  ('Alice Uwimana', '+250 788 200 001', 2, 1, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '11:30:00'), 'completed'),
  ('Kevin Mugabo',  '+250 788 200 003', 1, 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '15:00:00'), 'completed'),
  ('David Kamanzi', '+250 788 200 002', 1, 6, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:30:00'), 'cancelled'),
  ('Alice Uwimana', '+250 788 200 001', 1, 1, TIMESTAMP(CURDATE(), '10:00:00'), 'confirmed'),
  ('David Kamanzi', '+250 788 200 002', 1, 3, TIMESTAMP(CURDATE(), '11:00:00'), 'pending'),
  ('Kevin Mugabo',  '+250 788 200 003', 2, 2, TIMESTAMP(CURDATE(), '14:00:00'), 'confirmed'),
  ('Alice Uwimana', '+250 788 200 001', 2, 6, TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '15:00:00'), 'pending'),
  ('David Kamanzi', '+250 788 200 002', 1, 1, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '09:30:00'), 'confirmed'),
  ('Alice Uwimana', '+250 788 200 001', 1, 5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '16:00:00'), 'pending');
