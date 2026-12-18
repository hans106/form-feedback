-- Jalankan sekali di Supabase: SQL Editor > New query > Run.

create table public.feedback (
    id bigint generated always as identity primary key,
    name text not null check (char_length(name) between 1 and 100),
    email text not null check (char_length(email) between 3 and 254),
    category text not null check (category in ('question', 'bug', 'idea')),
    sentiment text not null check (sentiment in ('great', 'okay', 'rough')),
    message text not null check (char_length(message) between 15 and 3000),
    created_at timestamptz not null default now()
);

alter table public.feedback enable row level security;

-- Hak per kolom: pengunjung hanya bisa mengirim, yang login hanya bisa membaca
-- dan tidak pernah melihat kolom email.
revoke all on public.feedback from anon, authenticated;
grant insert (name, email, category, sentiment, message) on public.feedback to anon;
grant select (id, name, category, sentiment, message, created_at) on public.feedback to authenticated;

create policy "Anyone can send feedback" on public.feedback
    for insert to anon with check (true);

create policy "Signed-in users can read feedback" on public.feedback
    for select to authenticated using (true);

alter publication supabase_realtime add table public.feedback;
