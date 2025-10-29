// Animation publique du tirage
import './styles/public.css';
import './js/slot.js';
import './js/confetti.js';

document.addEventListener('DOMContentLoaded', async function() {
    const loadingScreen = document.getElementById('loadingScreen');
    const mainContent = document.getElementById('mainContent');
    const btnStart = document.getElementById('btnStart');
    const slotsContainer = document.getElementById('slotsContainer');
    const progressInfo = document.getElementById('progressInfo');
    const finalResults = document.getElementById('finalResults');
    const finalList = document.getElementById('finalList');
    const confettiCanvas = document.getElementById('confettiCanvas');

    let winnersData = null;

    // Initialiser les confettis
    const confetti = new window.Confetti(confettiCanvas);

    // Charger les données
    try {
        const response = await fetch(btnStart.dataset.apiUrl);
        const data = await response.json();

        if (!data.success) {
            throw new Error(data.error);
        }

        winnersData = data.lots;

        // Afficher le contenu principal
        loadingScreen.style.display = 'none';
        mainContent.style.display = 'block';
    } catch (error) {
        alert('Erreur lors du chargement des résultats : ' + error.message);
        return;
    }

    // Démarrer l'animation
    btnStart.addEventListener('click', async function() {
        btnStart.style.display = 'none';
        
        // Créer et animer chaque machine à sous
        for (let i = 0; i < winnersData.length; i++) {
            const lot = winnersData[i];
            progressInfo.textContent = `Lot ${i + 1}/${winnersData.length} : ${lot.lotName}`;

            const slotMachine = new window.SlotMachine(lot, slotsContainer);
            await slotMachine.animate();

            // Confettis entre chaque lot
            if (i < winnersData.length - 1) {
                confetti.burst();
                await sleep(2000);
            }
        }

        // Animation finale
        progressInfo.textContent = 'Tirage terminé !';
        await sleep(1000);

        // Grosse explosion de confettis
        confetti.burst();
        confetti.burst();
        confetti.continuous(5000);

        // Afficher le récapitulatif
        await sleep(2000);
        displayFinalResults();
    });

    function displayFinalResults() {
        slotsContainer.style.display = 'none';
        progressInfo.style.display = 'none';
        finalResults.style.display = 'block';

        winnersData.forEach(lot => {
            const lotDiv = document.createElement('div');
            lotDiv.className = 'final-lot';

            const lotName = document.createElement('div');
            lotName.className = 'final-lot-name';
            lotName.textContent = lot.lotName;
            lotDiv.appendChild(lotName);

            lot.winners.forEach(winner => {
                const winnerDiv = document.createElement('div');
                winnerDiv.className = 'final-winner';
                winnerDiv.textContent = `🏆 ${winner.fullName}`;
                lotDiv.appendChild(winnerDiv);
            });

            finalList.appendChild(lotDiv);
        });
    }

    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
});

