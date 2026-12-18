<x-account-layout title="Daftar" page="register">
    <section class="account-card" aria-labelledby="page-title">
        <p class="section-label">Dashboard feedback</p>
        <h1 id="page-title">Daftar</h1>

        <div class="form-alert" data-alert role="alert" hidden><p></p></div>

        <form class="submission-form" data-account-form>
            <div class="field">
                <label for="name">Nama</label>
                <input id="name" name="name" type="text" autocomplete="name" maxlength="100" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="password">Password (minimal 6 karakter)</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="6" required>
            </div>
            <label class="show-password"><input type="checkbox" data-show-password> Tampilkan password</label>
            <button class="submit-button" type="submit" disabled>
                <span>Daftar</span>
                <span class="button-arrow" aria-hidden="true">→</span>
            </button>
        </form>

        <p class="account-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </section>
</x-account-layout>
