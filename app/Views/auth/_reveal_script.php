<script>
document.querySelectorAll('[data-reveal]').forEach(function (btn) {
    const eye = <?= json_encode(sr_icon('eye')) ?>;
    const eyeOff = <?= json_encode(sr_icon('eye-off')) ?>;
    btn.addEventListener('click', function () {
        const input = document.getElementById(btn.dataset.reveal);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? eyeOff : eye;
        btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});
</script>
