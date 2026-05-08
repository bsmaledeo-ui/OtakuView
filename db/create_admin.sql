-- Create an admin user (run after create_tables.sql)
-- Change the email and password before running in production

INSERT INTO users (name, email, password, role)
VALUES ('Administrator', 'admin@local', crypt('ChangeMeStrongPassword', gen_salt('bf')), 'admin')
ON CONFLICT (email) DO UPDATE SET password = EXCLUDED.password, role = 'admin';

-- To change the admin password later, run:
-- UPDATE users SET password = crypt('NewStrongPassword', gen_salt('bf')) WHERE email = 'admin@local';
