
document.addEventListener('DOMContentLoaded', function () {
    console.log('SI-ARSIP K3 berhasil dimuat.');

    document.querySelectorAll('#mobileSidebar .sidebar-link')
        .forEach(function (link) {
            link.addEventListener('click', function () {
                const sidebar = document.getElementById('mobileSidebar');

                if (sidebar) {
                    const instance = bootstrap.Offcanvas.getInstance(sidebar);

                    if (instance) {
                        instance.hide();
                    }
                }
            });
        });
});
