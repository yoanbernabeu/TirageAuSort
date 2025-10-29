// Interface d'administration
import './styles/admin.css';

document.addEventListener('DOMContentLoaded', function() {
    const btnDraw = document.getElementById('btnDraw');
    const btnReset = document.getElementById('btnReset');
    const drawResult = document.getElementById('drawResult');

    if (btnDraw) {
        btnDraw.addEventListener('click', async function() {
            if (!confirm('Êtes-vous sûr de vouloir lancer un nouveau tirage ? Cela écrasera les résultats existants.')) {
                return;
            }

            btnDraw.disabled = true;
            btnDraw.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Tirage en cours...';
            drawResult.innerHTML = '';

            try {
                const response = await fetch(btnDraw.dataset.url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    drawResult.innerHTML = `
                        <div class="alert alert-success">
                            <h5><i class="bi bi-check-circle"></i> ${data.message}</h5>
                            <p class="mb-0">
                                <strong>Participants :</strong> ${data.stats.participants} |
                                <strong>Lots :</strong> ${data.stats.lots} |
                                <strong>Gagnants :</strong> ${data.stats.winners}
                            </p>
                            <p class="mb-0 mt-2">
                                <strong>Seed :</strong> <code>${data.stats.seed}</code>
                            </p>
                        </div>
                    `;
                    setTimeout(() => window.location.reload(), 2000);
                } else {
                    drawResult.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i> ${data.error}
                        </div>
                    `;
                    btnDraw.disabled = false;
                    btnDraw.innerHTML = '<i class="bi bi-play-circle"></i> Lancer le Tirage au Sort';
                }
            } catch (error) {
                drawResult.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> Erreur : ${error.message}
                    </div>
                `;
                btnDraw.disabled = false;
                btnDraw.innerHTML = '<i class="bi bi-play-circle"></i> Lancer le Tirage au Sort';
            }
        });
    }

    if (btnReset) {
        btnReset.addEventListener('click', async function() {
            if (!confirm('Êtes-vous sûr de vouloir supprimer tous les résultats ? Cette action est irréversible.')) {
                return;
            }

            try {
                const response = await fetch(btnReset.dataset.url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    window.location.reload();
                }
            } catch (error) {
                alert('Erreur : ' + error.message);
            }
        });
    }
});

