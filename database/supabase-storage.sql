-- Jalankan sekali di Supabase setelah supabase-feedback.sql.

alter table public.feedback
    add column image_path text check (image_path ~ '^[0-9a-f-]{36}\.(jpg|png|webp)$');

grant insert (image_path) on public.feedback to anon;
grant select (image_path) on public.feedback to authenticated;

-- Bucket private: gambar hanya bisa dibuka lewat link sementara milik pengguna yang login.
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values ('feedback-images', 'feedback-images', false, 2097152, array['image/jpeg', 'image/png', 'image/webp']);

create policy "Anyone can upload feedback images" on storage.objects
    for insert to anon with check (bucket_id = 'feedback-images');

create policy "Signed-in users can view feedback images" on storage.objects
    for select to authenticated using (bucket_id = 'feedback-images');
