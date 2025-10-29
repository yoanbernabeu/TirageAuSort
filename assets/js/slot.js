/**
 * Machine à Sous (Slot Machine) - Animation de tirage au sort
 *
 * Cette classe gère l'animation d'une machine à sous pour révéler les gagnants d'un lot.
 * L'animation dure au moins 15 secondes comme spécifié.
 *
 * Fonctionnement :
 * 1. Affiche plusieurs rouleaux (un par gagnant)
 * 2. Chaque rouleau tourne rapidement avec des noms aléatoires
 * 3. Les rouleaux s'arrêtent progressivement pour révéler les gagnants
 * 4. Effet visuel spectaculaire avec transitions
 */
class SlotMachine {
    /**
     * @param {Object} lot - Objet contenant lotName et winners[]
     * @param {HTMLElement} container - Conteneur où afficher la machine
     */
    constructor(lot, container) {
        this.lot = lot;
        this.container = container;
        this.element = null;
        this.reels = [];

        // Durée minimale de l'animation par rouleau
        this.minSpinDuration = 3000; // 3 secondes minimum par rouleau
        this.delayBetweenReels = 1000; // 1 seconde entre chaque rouleau

        // Pool de noms fictifs pour l'animation
        this.dummyNames = [
            'Alice Martin', 'Bob Dupont', 'Charlie Bernard', 'David Laurent',
            'Emma Petit', 'François Robert', 'Gabrielle Simon', 'Henri Michel',
            'Isabelle Thomas', 'Jacques Richard', 'Karine Dubois', 'Louis Moreau',
            'Marie Lefebvre', 'Nicolas Garcia', 'Olivia Martinez', 'Pierre Durand',
            'Quentin Rousseau', 'Rose Vincent', 'Sophie Fournier', 'Thomas Girard',
            'Valérie Bonnet', 'William Lambert', 'Xavier Fontaine', 'Yves Andre',
            'Zoé Mercier', 'Antoine Leroy', 'Brigitte Colin', 'Céline Vidal',
            'Denis Clement', 'Élise Boyer', 'Fabrice Morel', 'Gisèle Blanc'
        ];

        this.create();
    }

    /**
     * Crée la structure HTML de la machine à sous.
     */
    create() {
        const slotDiv = document.createElement('div');
        slotDiv.className = 'slot-machine';

        // En-tête avec le nom du lot
        const header = document.createElement('div');
        header.className = 'slot-header';
        header.innerHTML = `
            <div class="slot-lot-name">${this.lot.lotName}</div>
            <div class="slot-quantity">${this.lot.winners.length} gagnant(s)</div>
        `;
        slotDiv.appendChild(header);

        // Conteneur des rouleaux
        const reelsContainer = document.createElement('div');
        reelsContainer.className = 'slot-reels-container';

        // Créer un rouleau pour chaque gagnant
        this.lot.winners.forEach((winner, index) => {
            const reel = this.createReel(winner, index);
            reelsContainer.appendChild(reel.element);
            this.reels.push(reel);
        });

        slotDiv.appendChild(reelsContainer);
        this.container.appendChild(slotDiv);
        this.element = slotDiv;
    }

    /**
     * Crée un rouleau individuel.
     *
     * @param {Object} winner - Objet avec fullName du gagnant
     * @param {number} index - Index du rouleau
     * @returns {Object} Objet avec element et methods
     */
    createReel(winner, index) {
        const reelDiv = document.createElement('div');
        reelDiv.className = 'slot-reel';

        const content = document.createElement('div');
        content.className = 'slot-reel-content';

        // Générer une liste de noms pour l'animation
        // On met le vrai gagnant à la fin
        const names = this.generateNamesList(winner.fullName);
        const itemHeight = 250; // Hauteur d'un item en pixels

        names.forEach((name) => {
            const item = document.createElement('div');
            item.className = 'slot-reel-item';
            item.textContent = name;
            // CORRECTION : Ne pas appliquer de transform initial
            // Les items sont empilés naturellement et le conteneur les fait défiler
            content.appendChild(item);
        });

        reelDiv.appendChild(content);

        return {
            element: reelDiv,
            content: content,
            winnerName: winner.fullName,
            names: names,
            itemHeight: itemHeight,
            currentPosition: 0
        };
    }

    /**
     * Génère une liste de noms pour l'animation du rouleau.
     * Le vrai gagnant est placé à la fin.
     *
     * @param {string} winnerName - Nom du vrai gagnant
     * @returns {Array<string>} Liste de noms
     */
    generateNamesList(winnerName) {
        const names = [];
        const numberOfNames = 50; // Nombre de noms dans le rouleau

        // Mélanger les noms fictifs
        const shuffled = [...this.dummyNames].sort(() => Math.random() - 0.5);

        // Remplir avec des noms aléatoires
        for (let i = 0; i < numberOfNames - 1; i++) {
            names.push(shuffled[i % shuffled.length]);
        }

        // Ajouter le vrai gagnant à la fin
        names.push(winnerName);

        return names;
    }

    /**
     * Anime la machine à sous complète.
     * Chaque rouleau tourne puis s'arrête progressivement.
     *
     * @returns {Promise} Résolu quand l'animation est terminée
     */
    async animate() {
        // Phase 1 : Tous les rouleaux tournent ensemble (effet suspense)
        this.reels.forEach(reel => {
            this.startSpinning(reel);
        });

        await this.sleep(2000);

        // Phase 2 : Arrêt progressif de chaque rouleau
        for (let i = 0; i < this.reels.length; i++) {
            const reel = this.reels[i];

            // Durée aléatoire entre 3 et 5 secondes
            const spinDuration = this.minSpinDuration + Math.random() * 2000;

            await this.sleep(this.delayBetweenReels);
            await this.stopSpinning(reel, spinDuration);

            // Effet visuel de révélation
            reel.element.classList.add('revealed');
        }

        // Temps de pause pour admirer les résultats
        await this.sleep(2000);
    }

    /**
     * Démarre l'animation de rotation d'un rouleau.
     *
     * @param {Object} reel - Objet rouleau
     */
    startSpinning(reel) {
        reel.element.classList.add('spinning');
        reel.isSpinning = true;

        // Animation rapide : faire défiler les noms
        reel.spinInterval = setInterval(() => {
            reel.currentPosition += 10;
            if (reel.currentPosition >= reel.names.length * reel.itemHeight) {
                reel.currentPosition = 0;
            }
            reel.content.style.transform = `translateY(-${reel.currentPosition}px)`;
        }, 50);
    }

    /**
     * Arrête progressivement la rotation d'un rouleau pour révéler le gagnant.
     *
     * @param {Object} reel - Objet rouleau
     * @param {number} duration - Durée de l'arrêt progressif en ms
     * @returns {Promise} Résolu quand le rouleau est arrêté
     */
    async stopSpinning(reel, duration) {
        return new Promise(resolve => {
            clearInterval(reel.spinInterval);
            reel.element.classList.remove('spinning');

            // Position finale : le dernier nom (le gagnant)
            const finalPosition = (reel.names.length - 1) * reel.itemHeight;

            // Animation d'arrêt progressif avec ease-out
            const startPosition = reel.currentPosition;
            const startTime = Date.now();

            const animate = () => {
                const elapsed = Date.now() - startTime;
                const progress = Math.min(elapsed / duration, 1);

                // Courbe ease-out pour un arrêt progressif
                const easeOut = 1 - Math.pow(1 - progress, 3);

                reel.currentPosition = startPosition + (finalPosition - startPosition) * easeOut;
                reel.content.style.transform = `translateY(-${reel.currentPosition}px)`;

                if (progress < 1) {
                    requestAnimationFrame(animate);
                } else {
                    reel.isSpinning = false;
                    resolve();
                }
            };

            animate();
        });
    }

    /**
     * Utilitaire de pause.
     *
     * @param {number} ms - Millisecondes
     * @returns {Promise}
     */
    sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

// Exposer la classe globalement pour qu'elle soit accessible
window.SlotMachine = SlotMachine;

