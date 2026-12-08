<div class="auth-shell">
    <section class="card auth-card shadow-sm">
        <div class="card-body p-4 p-md-5">
            <div class="eyebrow mb-2">POINT OF SALE</div>
            <h1 class="h3 mb-1">Masuk ke kasir</h1>
            <p class="text-secondary mb-4">Gunakan akun admin atau kasir Anda.</p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($notice)): ?>
                <div class="alert alert-success"><?= e($notice) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= e(url('auth/login')) ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control form-control-lg" id="username" name="username" autocomplete="username" required value="<?= e($username ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary btn-lg w-100" type="submit">Masuk</button>
            </form>
            <p class="text-center mt-4 mb-0"><a href="<?= e(url('auth/forgot')) ?>">Lupa password?</a></p>
        </div>
    </section>
</div>
