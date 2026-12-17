create table users (
  id integer generated always as identity primary key,
  email text not null unique,
  password_hash text not null,
  full_name text not null,
  role text not null default 'student' check (role in ('student', 'admin')),
  is_active boolean not null default true,
  onboarding_done boolean not null default false,
  created_at timestamptz not null default now()
);

create table sessions (
  id text primary key,
  user_id integer not null references users (id) on delete cascade,
  expires_at timestamptz not null
);

create index sessions_user on sessions (user_id);
