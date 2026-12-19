<section class="card form-card">
    <h2>Tạo đơn nghỉ phép</h2>
    <p class="form-hint muted">Đơn phép năm dùng quỹ chung của công ty, tính theo năm bắt đầu; đơn chờ duyệt được giữ chỗ. Nửa ngày tính 0,5 ngày, chưa lưu buổi sáng/chiều.</p>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= e(url('employee/leaves')) ?>">
        <?= csrfField() ?><input type="hidden" name="operation" value="create">
        <div class="form-grid">
            <label>Loại nghỉ<select name="leave_type" required><?php foreach (LEAVE_TYPES as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
            <label>Từ ngày<input type="date" name="start_date" required value="<?= e(postValue('start_date')) ?>"></label>
            <label>Đến ngày<input type="date" name="end_date" required value="<?= e(postValue('end_date')) ?>"></label>
            <label class="checkbox-label full-width"><input type="checkbox" name="half_day" value="1" <?= postValue('half_day') === '1' ? 'checked' : '' ?>> Nghỉ nửa ngày (0,5 ngày; chỉ chọn khi từ ngày và đến ngày trùng nhau)</label>
            <label class="full-width">Lý do<textarea name="reason" maxlength="1000" required rows="3"><?= e(postValue('reason')) ?></textarea></label>
        </div>
        <div class="form-actions"><button class="button button-primary">Gửi đơn</button></div>
    </form>
</section>
