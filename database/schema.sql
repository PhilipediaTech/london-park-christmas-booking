-- London Community Park bookings. Runs on MySQL 8, MariaDB 10.4+ and TiDB.
-- Money is whole pence. Times are London local time, written by PHP.

CREATE TABLE IF NOT EXISTS meta (
  k VARCHAR(64) PRIMARY KEY,
  v VARCHAR(255) NOT NULL
);

-- Site 1 is the public site. Every demo visitor gets a site of their own,
-- so nobody sees or breaks anybody else's data.
CREATE TABLE IF NOT EXISTS sites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(10) NOT NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  email VARCHAR(160) NOT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'customer',
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  UNIQUE KEY one_email_per_site (site_id, email),
  CONSTRAINT fk_users_site FOREIGN KEY (site_id) REFERENCES sites (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(120) NOT NULL,
  summary VARCHAR(220) NOT NULL,
  description TEXT NOT NULL,
  venue VARCHAR(120) NOT NULL,
  layout VARCHAR(20) NOT NULL,
  poster VARCHAR(20) NOT NULL,
  minutes INT NOT NULL,
  needs_adult TINYINT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  UNIQUE KEY one_slug_per_site (site_id, slug),
  CONSTRAINT fk_events_site FOREIGN KEY (site_id) REFERENCES sites (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS prices (
  event_id INT NOT NULL,
  zone VARCHAR(10) NOT NULL,
  ticket_type VARCHAR(10) NOT NULL,
  pence INT NOT NULL,
  PRIMARY KEY (event_id, zone, ticket_type),
  CONSTRAINT fk_prices_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS performances (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  starts_at DATETIME NOT NULL,
  cancelled_at DATETIME NULL,
  UNIQUE KEY one_start_per_event (event_id, starts_at),
  CONSTRAINT fk_performances_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  user_id INT NOT NULL,
  performance_id INT NOT NULL,
  reference VARCHAR(16) NOT NULL UNIQUE,
  status VARCHAR(10) NOT NULL,
  total_pence INT NOT NULL,
  refund_pence INT NOT NULL DEFAULT 0,
  held_until DATETIME NULL,
  created_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  cancel_reason VARCHAR(200) NOT NULL DEFAULT '',
  KEY by_site (site_id, created_at),
  KEY by_performance (performance_id, status),
  CONSTRAINT fk_bookings_site FOREIGN KEY (site_id) REFERENCES sites (id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_performance FOREIGN KEY (performance_id) REFERENCES performances (id) ON DELETE CASCADE
);

-- One row per seat sold. `live` is 1 while the seat is taken and NULL once it
-- is given back. MySQL ignores NULLs in a unique key, so `one_live_seat` makes
-- selling a seat twice impossible while still keeping the history.
CREATE TABLE IF NOT EXISTS tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  performance_id INT NOT NULL,
  seat VARCHAR(10) NOT NULL,
  zone VARCHAR(10) NOT NULL,
  ticket_type VARCHAR(10) NOT NULL,
  pence INT NOT NULL,
  code VARCHAR(24) NOT NULL UNIQUE,
  live TINYINT NULL DEFAULT 1,
  checked_in_at DATETIME NULL,
  UNIQUE KEY one_live_seat (performance_id, seat, live),
  CONSTRAINT fk_tickets_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  kind VARCHAR(10) NOT NULL,
  pence INT NOT NULL,
  receipt VARCHAR(24) NOT NULL,
  card_last4 CHAR(4) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  UNIQUE KEY once_per_booking (booking_id, kind),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
);

-- Photo of the responsible adult. Only its owner and staff can open it, and it
-- is deleted when the booking is cancelled or the day has passed.
CREATE TABLE IF NOT EXISTS photos (
  booking_id INT PRIMARY KEY,
  mime VARCHAR(20) NOT NULL,
  data MEDIUMBLOB NOT NULL,
  CONSTRAINT fk_photos_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS activity (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  who VARCHAR(120) NOT NULL,
  what VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY by_site (site_id, created_at),
  CONSTRAINT fk_activity_site FOREIGN KEY (site_id) REFERENCES sites (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS web_sessions (
  id CHAR(64) PRIMARY KEY,
  data TEXT NOT NULL,
  expires_at DATETIME NOT NULL,
  KEY by_expiry (expires_at)
);

CREATE TABLE IF NOT EXISTS attempts (
  k CHAR(64) PRIMARY KEY,
  hits INT NOT NULL,
  resets_at DATETIME NOT NULL
);
