document.addEventListener('DOMContentLoaded', function () {
    if (window.bootstrap && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
            bootstrap.Tooltip.getOrCreateInstance(element);
        });
    }

    document.querySelectorAll('.navbar-nav .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            const toggle = document.querySelector('.navbar-toggler');
            const collapse = document.querySelector('.navbar-collapse');
            if (window.bootstrap && toggle && collapse && collapse.classList.contains('show') && window.innerWidth < 992) {
                bootstrap.Collapse.getOrCreateInstance(collapse).hide();
            }
        });
    });
});
