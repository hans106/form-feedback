const maxImageBytes = 2 * 1024 * 1024;

document.querySelector('#image')?.addEventListener('change', ({ target }) => {
    const isTooLarge = target.files[0]?.size > maxImageBytes;

    target.setCustomValidity(isTooLarge ? 'Ukuran gambar maksimal 2 MB.' : '');
    target.reportValidity();
});

const form = document.querySelector('.submission-form');
const submitButton = form?.querySelector('[type="submit"]');
const submitLabel = submitButton?.querySelector('span');
const defaultLabel = submitLabel?.textContent;

function setSending(isSending) {
    submitButton.disabled = isSending;
    submitLabel.textContent = isSending ? 'Mengirim...' : defaultLabel;
}

// Upload gambar butuh waktu, jadi tombol dikunci supaya masukan tidak terkirim dua kali.
form?.addEventListener('submit', () => setSending(true));

// Tombol Back browser bisa menampilkan halaman lama dengan tombol yang masih terkunci.
window.addEventListener('pageshow', (event) => event.persisted && form && setSending(false));
