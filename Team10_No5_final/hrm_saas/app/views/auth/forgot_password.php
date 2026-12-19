<p>Nhập email của tài khoản HR để gửi yêu cầu cấp lại mật khẩu đến quản trị viên.</p>
<form method="post" action="<?= e(url('forgot_password')) ?>">
<?= csrfField() ?>
<label>Email HR<input type="email" name="email" maxlength="190" autocomplete="email" required></label>
<button class="primary">Gửi yêu cầu</button>
</form>
<a href="<?= e(url('login')) ?>">← Quay lại đăng nhập</a>
