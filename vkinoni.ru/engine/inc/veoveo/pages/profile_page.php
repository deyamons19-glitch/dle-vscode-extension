<?php
$profileApi = new ProfileApi($veoPlugin->resolveApiClient());
$profileResponse = $profileApi->getProfile();

if ($profileResponse['code'] == 200) {
    $profile = $profileResponse['body'];
}
?>

<div class="veo-profile">
    <form>
        <div class="form-field">
            <label class="form-label">Имя</label>
            <input readonly type="text" class="form-input" value="<?php echo $profile['firstName']; ?>">
        </div>
        <div class="form-field">
            <label class="form-label">Электронная почта</label>
            <input readonly type="text" class="form-input" value="<?php echo $profile['email']; ?>">
        </div>
        <div class="form-field">
            <label class="form-label">Баланс</label>
            <input readonly type="text" class="form-input" value="<?php echo isset($profile['balance']['amount']) ? $profile['balance']['amount'] . ' ' . $profile['balance']['currency'] : '0 USDT'; ?>">
        </div>

        <div class="button-group">
            <a href="https://veoveo.io/webmaster/profile" class="btn btn-primary">Редактировать</a>
            <p class="disclaimer">*Редактирование данных будет происходить на сайте veoveo.io</p>
        </div>
    </form>
</div>