// Debt Tracker Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi semua tooltip
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (el) {
        return new bootstrap.Tooltip(el);
    });

    // Toggle sidebar manual untuk mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('wrapper').classList.toggle('toggled');
        });
    }

    // Tombol view detail
    document.querySelectorAll('.view-detail').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            loadDetail(id);
        });
    });

    // Form add loan via AJAX (opsional)
    const addLoanForm = document.getElementById('addLoanForm');
    if (addLoanForm) {
        addLoanForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('api/add_loan.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                } else {
                    window.location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        });
    }

    // Inisialisasi chart di dashboard viewer
    if (document.getElementById('paymentChart')) {
        const ctx = document.getElementById('paymentChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Pembayaran (Rp)',
                    data: paymentsData,
                    borderColor: '#4299E1',
                    backgroundColor: 'rgba(66,153,225,0.1)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    if (document.getElementById('statusChart')) {
        const ctx = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Aktif', 'Lunas', 'Terlambat'],
                datasets: [{
                    data: [statusData.active, statusData.paid, statusData.overdue],
                    backgroundColor: ['#4299E1', '#48BB78', '#F56565']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // Chart admin
    if (document.getElementById('trendChart')) {
        const ctx = document.getElementById('trendChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [
                    { label: 'Pembayaran', data: paymentTrend, borderColor: '#48BB78', backgroundColor: 'rgba(72,187,120,0.1)', tension: 0.3, fill: true },
                    { label: 'Pinjaman Baru', data: loanTrend, borderColor: '#F56565', backgroundColor: 'rgba(245,101,101,0.1)', tension: 0.3, fill: true }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    if (document.getElementById('statusDoughnut')) {
        const ctx = document.getElementById('statusDoughnut').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Aktif', 'Lunas', 'Terlambat'],
                datasets: [{
                    data: statusCounts,
                    backgroundColor: ['#4299E1', '#48BB78', '#F56565']
                }]
            }
        });
    }

    // Chart laporan
    if (document.getElementById('statusPie')) {
        const ctx = document.getElementById('statusPie').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: ['#4299E1', '#48BB78', '#F56565']
                }]
            }
        });
    }
    if (document.getElementById('rangeBar')) {
        const ctx = document.getElementById('rangeBar').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: rangeLabels,
                datasets: [{
                    label: 'Jumlah Peminjam',
                    data: rangeData,
                    backgroundColor: '#FBBF24'
                }]
            }
        });
    }
});

function loadDetail(id) {
    const modal = new bootstrap.Modal(document.getElementById('detailModal'));
    const content = document.getElementById('detailContent');
    content.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    modal.show();

    fetch(`api/get_debtor_detail.php?id=${id}`)
        .then(res => res.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(err => {
            content.innerHTML = '<div class="alert alert-danger">Gagal memuat data</div>';
        });
}