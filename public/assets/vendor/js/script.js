// Password toggle
$(document).on('click', '[data-pw-toggle-btn]', function () {
    const $input = $(this).siblings('[data-pw-toggle]');
    const showPassword = $input.attr('type') === 'password';

    $input.attr('type', showPassword ? 'text' : 'password');
    $(this).children('i')
        .toggleClass('bi-eye', !showPassword)
        .toggleClass('bi-eye-slash', showPassword);
});
