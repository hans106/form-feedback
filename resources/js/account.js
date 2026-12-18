import { createClient } from '@supabase/supabase-js';

const { page, supabaseUrl, supabaseKey, loginUrl, dashboardUrl } = document.body.dataset;
const supabase = createClient(supabaseUrl, supabaseKey);
const find = (selector) => document.querySelector(selector);

const errorMessages = {
    invalid_credentials: 'Email atau password salah.',
    email_not_confirmed: 'Emailmu belum diverifikasi. Klik link di email dari Supabase dulu.',
    user_already_exists: 'Email ini sudah terdaftar. Silakan masuk.',
    weak_password: 'Password terlalu lemah. Pakai minimal 6 karakter.',
    over_email_send_rate_limit: 'Terlalu banyak email verifikasi dikirim. Coba lagi sekitar 1 jam lagi.',
    otp_expired: 'Link verifikasi sudah kedaluwarsa atau pernah dipakai. Coba masuk seperti biasa.',
};

function showAlert(message, isError = true) {
    const alert = find('[data-alert]');
    alert.classList.toggle('form-alert--error', isError);
    alert.querySelector('p').textContent = message;
    alert.hidden = false;
}

function showError(error) {
    showAlert(errorMessages[error.code] ?? `Terjadi kesalahan: ${error.message}`);
}

function handleAccountForm(onSubmit) {
    const form = find('[data-account-form]');
    const button = form.querySelector('[type="submit"]');

    find('[data-show-password]').addEventListener('change', (event) => {
        form.password.type = event.target.checked ? 'text' : 'password';
    });

    // Tombol dikunci di HTML supaya password tidak terkirim lewat URL sebelum script siap.
    button.disabled = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;
        await onSubmit(Object.fromEntries(new FormData(form)), form);
        button.disabled = false;
    });
}

async function login({ email, password }) {
    const { error } = await supabase.auth.signInWithPassword({ email, password });

    if (error) {
        return showError(error);
    }

    location.replace(dashboardUrl);
}

async function register({ name, email, password }, form) {
    const { data, error } = await supabase.auth.signUp({
        email,
        password,
        options: { data: { display_name: name }, emailRedirectTo: loginUrl },
    });

    if (error) {
        return showError(error);
    }

    // Supabase menyamarkan email yang sudah terdaftar dengan identities kosong.
    if (data.user?.identities?.length === 0) {
        return showAlert(errorMessages.user_already_exists);
    }

    if (data.session) {
        return location.replace(dashboardUrl);
    }

    form.reset();
    showAlert('Pendaftaran berhasil. Cek emailmu dan klik link verifikasi, lalu masuk.', false);
}

const categories = { question: 'Masukan umum', bug: 'Laporan kendala', idea: 'Ide fitur' };
const sentiments = { great: 'Menyenangkan', okay: 'Biasa saja', rough: 'Perlu dibenahi' };
const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
const imageUrls = new Map();
let shownIds = null;
let latestLoad = 0;

function renderFeedback(items, total) {
    const rows = items.map((item) => {
        const row = find('[data-feedback-template]').content.firstElementChild.cloneNode(true);
        const values = {
            ...item,
            category: categories[item.category],
            sentiment: sentiments[item.sentiment],
            created_at: dateFormat.format(new Date(item.created_at)),
        };

        row.querySelectorAll('[data-field]').forEach((element) => {
            element.textContent = values[element.dataset.field];
        });

        const imageUrl = imageUrls.get(item.image_path);
        if (imageUrl) {
            const link = row.querySelector('[data-image-link]');
            link.href = imageUrl;
            link.querySelector('img').src = imageUrl;
            link.hidden = false;
        }

        row.classList.toggle('is-new', shownIds !== null && !shownIds.has(item.id));

        return row;
    });

    find('[data-feedback-list]').replaceChildren(...rows);
    find('[data-feedback-count]').textContent = `(${total})`;
    find('[data-feedback-empty]').hidden = items.length > 0;
    shownIds = new Set(items.map((item) => item.id));
}

// Bucket-nya private, jadi tiap gambar butuh link sementara (berlaku 1 hari).
async function loadImageUrls(items) {
    const paths = items.map((item) => item.image_path).filter((path) => path && !imageUrls.has(path));

    if (paths.length === 0) {
        return;
    }

    const { data } = await supabase.storage.from('feedback-images').createSignedUrls(paths, 86400);
    data?.forEach(({ path, signedUrl }) => signedUrl && imageUrls.set(path, signedUrl));
}

async function loadFeedback() {
    const currentLoad = ++latestLoad;
    const { data, count, error } = await supabase
        .from('feedback')
        .select('id, name, category, sentiment, message, image_path, created_at', { count: 'exact' })
        .order('id', { ascending: false })
        .limit(100);

    if (error) {
        return showAlert(`Feedback gagal dimuat: ${error.message}`);
    }

    await loadImageUrls(data);

    // Ada pemuatan yang lebih baru, jadi hasil ini sudah basi.
    if (currentLoad !== latestLoad) {
        return;
    }

    find('[data-alert]').hidden = true;
    renderFeedback(data, count);
}

function startDashboard(user) {
    const name = user.user_metadata.display_name || user.email;
    find('[data-user-name]').textContent = name;
    find('[data-user-name]').title = user.email;
    find('[data-user-initial]').textContent = name.charAt(0).toUpperCase();
    find('[data-logout]').addEventListener('click', () => supabase.auth.signOut({ scope: 'local' }));

    supabase.auth.onAuthStateChange((event) => {
        if (event === 'SIGNED_OUT') {
            location.replace(loginUrl);
        }
    });

    loadFeedback();

    supabase
        .channel('feedback-live')
        .on('postgres_changes', { event: '*', schema: 'public', table: 'feedback' }, loadFeedback)
        .subscribe((status) => {
            const isLive = status === 'SUBSCRIBED';
            find('[data-live-status]').textContent = isLive ? '● Live' : 'Menyambungkan ulang...';
            find('[data-live-status]').classList.toggle('is-live', isLive);

            // Ambil ulang supaya feedback yang masuk saat koneksi putus tidak terlewat.
            if (isLive) {
                loadFeedback();
            }
        });
}

const linkError = new URLSearchParams(location.hash.slice(1)).get('error_code');
const { data: { session } } = await supabase.auth.getSession();

if (page === 'dashboard') {
    session ? startDashboard(session.user) : location.replace(loginUrl);
} else if (session) {
    location.replace(dashboardUrl);
} else {
    handleAccountForm(page === 'login' ? login : register);

    if (linkError) {
        showAlert(errorMessages[linkError] ?? 'Link verifikasi tidak valid. Coba daftar lagi.');
    }
}
