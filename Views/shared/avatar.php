<?php
$photo = $account->getProfilePhoto();
$hasPhoto = $photo && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $photo)
    && is_file(dirname(__DIR__, 2) . '/uploads/profile/' . $photo);
?>
<?php if ($hasPhoto): ?>
    <img class="rs-avatar" src="<?= e(url('profile-photo')) ?>" alt="" width="44" height="44">
<?php else: ?>
    <span class="rs-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($account->getFullName(), 0, 1))) ?></span>
<?php endif ?>
