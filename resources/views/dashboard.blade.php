<x-account-layout title="Dashboard" page="dashboard">
    <x-slot:header>
        <div class="account-menu">
            <span class="account-initial" data-user-initial aria-hidden="true"></span>
            <span class="account-name" data-user-name></span>
            <button class="logout-button" type="button" data-logout>Keluar</button>
        </div>
    </x-slot:header>

    <section class="dashboard-panel" aria-labelledby="page-title">
        <div class="dashboard-heading">
            <div>
                <p class="section-label">Masukan terbaru</p>
                <h1 id="page-title">Feedback masuk <span data-feedback-count></span></h1>
            </div>
            <span class="live-status" data-live-status role="status">Menyambungkan...</span>
        </div>

        <div class="form-alert form-alert--error" data-alert role="alert" hidden><p></p></div>

        <ul class="feedback-list" data-feedback-list></ul>
        <p class="feedback-empty" data-feedback-empty hidden>
            Belum ada feedback. <a href="{{ route('feedback.create') }}">Kirim yang pertama</a>
        </p>

        <template data-feedback-template>
            <li class="feedback-item">
                <div class="feedback-item-top">
                    <strong data-field="name"></strong>
                    <time data-field="created_at"></time>
                </div>
                <p data-field="message"></p>
                <a class="feedback-image" data-image-link target="_blank" rel="noopener" hidden>
                    <img alt="Lampiran gambar, buka ukuran penuh" loading="lazy">
                </a>
                <div class="feedback-tags">
                    <span data-field="category"></span>
                    <span data-field="sentiment"></span>
                </div>
            </li>
        </template>
    </section>
</x-account-layout>
