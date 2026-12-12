-- Database schema: naghubit sa users, notices, schedules, notifications, ug policies.
-- Account table: ania ang profile, role, ug disabled status sa member.
CREATE TABLE IF NOT EXISTS users (
  id BIGSERIAL PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  phone VARCHAR(50) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'member',
  disabled BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS announcements (
  id BIGSERIAL PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  created_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ
);

CREATE TABLE IF NOT EXISTS death_records (
  id BIGSERIAL PRIMARY KEY,
  deceased_name VARCHAR(150) NOT NULL,
  date_of_death DATE NOT NULL,
  location VARCHAR(255) NOT NULL DEFAULT '',
  cause_or_notes TEXT NOT NULL,
  created_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ
);

CREATE TABLE IF NOT EXISTS schedules (
  id BIGSERIAL PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  event_type VARCHAR(50) NOT NULL DEFAULT 'Wake',
  event_date DATE NOT NULL,
  event_time VARCHAR(10) NOT NULL DEFAULT '18:00',
  location VARCHAR(255) NOT NULL DEFAULT '',
  notes TEXT NOT NULL DEFAULT '',
  death_record_id BIGINT REFERENCES death_records(id) ON DELETE CASCADE,
  created_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ
);

CREATE TABLE IF NOT EXISTS notifications (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  related_type VARCHAR(30),
  related_id BIGINT,
  is_read BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  endpoint TEXT NOT NULL,
  endpoint_hash CHAR(64) NOT NULL UNIQUE,
  p256dh VARCHAR(255) NOT NULL,
  auth_token VARCHAR(255) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS push_queue (
  id BIGSERIAL PRIMARY KEY,
  subscription_id BIGINT NOT NULL REFERENCES push_subscriptions(id) ON DELETE CASCADE,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  target_url VARCHAR(512) NOT NULL DEFAULT 'dashboard.html',
  send_after TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  sent_at TIMESTAMPTZ,
  attempts SMALLINT NOT NULL DEFAULT 0,
  last_error TEXT,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS scheduled_alerts (
  id BIGSERIAL PRIMARY KEY,
  schedule_id BIGINT NOT NULL UNIQUE REFERENCES schedules(id) ON DELETE CASCADE,
  fire_at TIMESTAMPTZ NOT NULL,
  sent_at TIMESTAMPTZ
);

-- Indexes: nagpapaspas sa pagpangita sa notifications ug push queue.
CREATE INDEX IF NOT EXISTS notifications_user_id_idx ON notifications(user_id);
CREATE INDEX IF NOT EXISTS notifications_related_item_idx ON notifications(related_type, related_id);
CREATE INDEX IF NOT EXISTS push_queue_due_idx ON push_queue(sent_at, send_after);
CREATE INDEX IF NOT EXISTS scheduled_alerts_due_idx ON scheduled_alerts(sent_at, fire_at);

-- Auth link: nagdugtong sa Supabase Auth user ngadto sa public users table.
ALTER TABLE users ADD COLUMN IF NOT EXISTS auth_id UUID UNIQUE;

-- New-auth trigger: automatically naghimo og public profile human ang signup.
CREATE OR REPLACE FUNCTION public.handle_new_auth_user()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
  -- Naghimo og member; ang log@admin.com ra ang admin.
  INSERT INTO public.users (
    auth_id,
    full_name,
    email,
    phone,
    password_hash,
    role,
    disabled
  )
  VALUES (
    NEW.id,
    COALESCE(NEW.raw_user_meta_data->>'full_name', NEW.email),
    NEW.email,
    COALESCE(NEW.raw_user_meta_data->>'phone', ''),
    '',
    CASE WHEN NEW.email = 'log@admin.com' THEN 'admin' ELSE 'member' END,
    FALSE
  )
  ON CONFLICT (email) DO UPDATE
  SET auth_id = EXCLUDED.auth_id,
      full_name = CASE
        WHEN public.users.full_name IS NULL OR public.users.full_name = '' THEN EXCLUDED.full_name
        ELSE public.users.full_name
      END,
      phone = CASE
        WHEN public.users.phone IS NULL OR public.users.phone = '' THEN EXCLUDED.phone
        ELSE public.users.phone
      END;
  RETURN NEW;
END;
$$;

-- Trigger definition: modagan human adunay bag-ong account sa auth.users.
DROP TRIGGER IF EXISTS on_auth_user_created ON auth.users;
CREATE TRIGGER on_auth_user_created
AFTER INSERT ON auth.users
FOR EACH ROW EXECUTE FUNCTION public.handle_new_auth_user();

-- Row Level Security: gilimitahan ang access sa authenticated users.
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE announcements ENABLE ROW LEVEL SECURITY;
ALTER TABLE death_records ENABLE ROW LEVEL SECURITY;
ALTER TABLE schedules ENABLE ROW LEVEL SECURITY;
ALTER TABLE notifications ENABLE ROW LEVEL SECURITY;

-- Admin helper: true ra kung active nga account sa role nga admin.
CREATE OR REPLACE FUNCTION public.is_admin()
RETURNS BOOLEAN
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public
AS $$
  SELECT EXISTS (
    SELECT 1
    FROM public.users
    WHERE auth_id = auth.uid()
      AND LOWER(role) = 'admin'
      AND disabled = FALSE
  );
$$;

-- Policy: tanang authenticated users makakita sa users list.
DROP POLICY IF EXISTS users_read_authenticated ON users;
CREATE POLICY users_read_authenticated ON users
FOR SELECT TO authenticated USING (TRUE);

-- Policy: admin ra ang makausab sa member information.
DROP POLICY IF EXISTS users_update_admin ON users;
CREATE POLICY users_update_admin ON users
FOR UPDATE TO authenticated USING (public.is_admin()) WITH CHECK (public.is_admin());

-- Policy: authenticated users makakita sa announcements.
DROP POLICY IF EXISTS announcements_read_authenticated ON announcements;
CREATE POLICY announcements_read_authenticated ON announcements
FOR SELECT TO authenticated USING (TRUE);

-- Policy: admin ra ang makadugang, makausab, o magwagtang sa announcements.
DROP POLICY IF EXISTS announcements_write_admin ON announcements;
CREATE POLICY announcements_write_admin ON announcements
FOR ALL TO authenticated
USING (public.is_admin())
WITH CHECK (public.is_admin());

DROP POLICY IF EXISTS death_records_read_authenticated ON death_records;
CREATE POLICY death_records_read_authenticated ON death_records
FOR SELECT TO authenticated USING (TRUE);

DROP POLICY IF EXISTS death_records_write_admin ON death_records;
CREATE POLICY death_records_write_admin ON death_records
FOR ALL TO authenticated
USING (public.is_admin())
WITH CHECK (public.is_admin());

DROP POLICY IF EXISTS schedules_read_authenticated ON schedules;
CREATE POLICY schedules_read_authenticated ON schedules
FOR SELECT TO authenticated USING (TRUE);

DROP POLICY IF EXISTS schedules_write_admin ON schedules;
CREATE POLICY schedules_write_admin ON schedules
FOR ALL TO authenticated
USING (public.is_admin())
WITH CHECK (public.is_admin());

DROP POLICY IF EXISTS notifications_owner ON notifications;
CREATE POLICY notifications_owner ON notifications
FOR ALL TO authenticated
USING (
  user_id IN (
    SELECT id FROM public.users WHERE auth_id = auth.uid()
  )
)
WITH CHECK (
  user_id IN (
    SELECT id FROM public.users WHERE auth_id = auth.uid()
  )
);

DROP POLICY IF EXISTS notifications_write_admin ON notifications;
CREATE POLICY notifications_write_admin ON notifications
FOR INSERT TO authenticated
WITH CHECK (public.is_admin());
