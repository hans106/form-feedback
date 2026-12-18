<x-account-layout title="Masuk" page="login">
    <section class="account-card" aria-labelledby="page-title">
        <p class="section-label">Dashboard feedback</p>
        <h1 id="page-title">Masuk</h1>

        <div class="form-alert" data-alert role="alert" hidden><p></p></div>

        <form class="submission-form" data-account-form>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <label class="show-password"><input type="checkbox" data-show-password> Tampilkan password</label>
            <button class="submit-button" type="submit" disabled>
                <span>Masuk</span>
                <span class="button-arrow" aria-hidden="true">→</span>
            </button>
        </form>

        <p class="account-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </section>
</x-account-layout>
