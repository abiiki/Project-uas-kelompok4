<div class="auth-shell">
    <section class="card auth-card shadow-sm">
        <div class="card-body p-4 p-md-5">
            <div class="eyebrow mb-2">PEMULIHAN AKUN</div>
            <h1 class="h3 mb-1">Atur ulang password</h1>
            <p class="text-secondary mb-4">Verifikasi akun menggunakan pertanyaan keamanan.</p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form id="reset-form" method="post" action="<?= e(url('auth/reset-password')) ?>" data-base-url="<?= e(url()) ?>" data-csrf="<?= e(Csrf::token()) ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="reset-username">Username</label>
                    <div class="input-group">
                        <input class="form-control" id="reset-username" name="username" autocomplete="username" required value="<?= e($username ?? '') ?>">
                        <button class="btn btn-outline-primary" type="button" id="load-question">Tampilkan pertanyaan</button>
                    </div>
                    <div class="form-text" id="question-status" aria-live="polite"></div>
                </div>
                <div class="mb-3 d-none" id="verification-fields">
                    <div class="question-box mb-3" id="security-question"></div>
                    <label class="form-label" for="security-answer">Jawaban keamanan</label>
                    <input class="form-control mb-3" id="security-answer" name="security_answer" autocomplete="off">
                    <label class="form-label" for="new-password">Password baru</label>
                    <input class="form-control" id="new-password" name="password" type="password" minlength="8" autocomplete="new-password">
                    <div class="form-text">Minimal 8 karakter.</div>
                </div>
                <button class="btn btn-primary w-100 d-none" id="reset-button" type="submit">Simpan password baru</button>
            </form>
            <p class="text-center mt-4 mb-0"><a href="<?= e(url('auth/login')) ?>">Kembali ke login</a></p>
        </div>
    </section>
</div>
<script>
(() => {
    const form = document.getElementById('reset-form');
    const username = document.getElementById('reset-username');
    const status = document.getElementById('question-status');
    const fields = document.getElementById('verification-fields');
    const question = document.getElementById('security-question');
    const button = document.getElementById('reset-button');

    document.getElementById('load-question').addEventListener('click', async () => {
        fields.classList.add('d-none');
        button.classList.add('d-none');
        const value = username.value.trim();
        if (!value) {
            status.textContent = 'Masukkan username terlebih dahulu.';
            return;
        }
        status.textContent = 'Memuat pertanyaan...';
        try {
            const response = await fetch(form.dataset.baseUrl + 'auth/security-question?username=' + encodeURIComponent(value));
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Pertanyaan tidak dapat dimuat.');
            question.textContent = result.question;
            fields.classList.remove('d-none');
            button.classList.remove('d-none');
            status.textContent = '';
            document.getElementById('security-answer').required = true;
            document.getElementById('new-password').required = true;
        } catch (error) {
            status.textContent = error.message;
        }
    });
})();
</script>
