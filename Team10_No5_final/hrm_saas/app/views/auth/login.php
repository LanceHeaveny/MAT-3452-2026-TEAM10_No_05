<p>Nhập thông tin tài khoản để tiếp tục.</p>
<form method="post" action="<?= e(url('login')) ?>">
<?= csrfField() ?>
<label>Mã công ty <small>Chỉ dành cho nhân viên</small>
<input name="company_code" maxlength="32" value="<?= e($company) ?>" placeholder="HR và Admin để trống" autocomplete="organization"></label>
<label>Email<input type="email" name="email" maxlength="190" required autocomplete="username" value="<?= e($email) ?>" placeholder="ten@congty.vn"></label>
<label>Mật khẩu<input type="password" name="password" required autocomplete="current-password" maxlength="4096"></label>
<button class="primary">Đăng nhập</button>
</form>
<a href="<?= e(url('forgot_password')) ?>">Quên mật khẩu HR?</a>
<p>Chưa có công ty? <a href="<?= e(url('register')) ?>">Đăng ký</a></p>
