document.getElementById('open_btn').addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('open-sidebar');

})

async function handleLogout() {
    const result = await Swal.fire({
        title: 'Sair do sistema?',
        text: "Você será redirecionado para a página de login",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sim, sair',
        cancelButtonText: 'Cancelar'
    });

    if (result.isConfirmed) {
        Swal.fire({
            title: 'Saindo...',
            text: 'Encerrando sua sessão',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        setTimeout(() => {
            window.location.href = '../../logout.php';
        }, 1000);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const logoutBtn = document.getElementById('logout_btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }
});

function sairDoSistema() {
    if (confirm('Tem certeza que deseja sair do sistema?')) {
        window.location.href = 'logout.php';
    }
    return false;
}