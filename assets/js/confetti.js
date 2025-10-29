/**
 * Système de Confettis - Animation festive
 *
 * Cette classe gère l'animation de confettis sur un canvas.
 * Utilisée pour célébrer la révélation des gagnants.
 *
 * Fonctionnalités :
 * - Explosion de confettis (burst)
 * - Pluie continue de confettis
 * - Physique réaliste (gravité, rotation)
 * - Couleurs variées
 */
class Confetti {
    /**
     * @param {HTMLCanvasElement} canvas - Canvas où dessiner les confettis
     */
    constructor(canvas) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.confettiArray = [];
        this.animationId = null;

        // Couleurs des confettis
        this.colors = [
            '#f093fb', '#f5576c', '#4facfe', '#00f2fe',
            '#43e97b', '#38f9d7', '#fa709a', '#fee140',
            '#30cfd0', '#330867', '#ff6b6b', '#4ecdc4'
        ];

        this.resize();
        window.addEventListener('resize', () => this.resize());
    }

    /**
     * Redimensionne le canvas pour correspondre à la fenêtre.
     */
    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    /**
     * Crée un confetti avec propriétés aléatoires.
     *
     * @param {number} x - Position X initiale
     * @param {number} y - Position Y initiale
     * @returns {Object} Objet confetti
     */
    createConfetti(x, y) {
        return {
            x: x,
            y: y,
            size: Math.random() * 10 + 5, // Taille entre 5 et 15
            speedX: (Math.random() - 0.5) * 10, // Vitesse horizontale
            speedY: Math.random() * -15 - 5, // Vitesse verticale (vers le haut au départ)
            rotation: Math.random() * 360, // Rotation initiale
            rotationSpeed: (Math.random() - 0.5) * 10, // Vitesse de rotation
            color: this.colors[Math.floor(Math.random() * this.colors.length)],
            gravity: 0.3, // Gravité
            friction: 0.99, // Friction de l'air
            opacity: 1
        };
    }

    /**
     * Met à jour la position et l'état d'un confetti.
     *
     * @param {Object} confetti - Objet confetti
     */
    updateConfetti(confetti) {
        // Appliquer la gravité
        confetti.speedY += confetti.gravity;

        // Appliquer la friction
        confetti.speedX *= confetti.friction;
        confetti.speedY *= confetti.friction;

        // Mettre à jour la position
        confetti.x += confetti.speedX;
        confetti.y += confetti.speedY;

        // Mettre à jour la rotation
        confetti.rotation += confetti.rotationSpeed;

        // Réduire l'opacité progressivement
        if (confetti.y > this.canvas.height - 100) {
            confetti.opacity -= 0.01;
        }
    }

    /**
     * Dessine un confetti sur le canvas.
     *
     * @param {Object} confetti - Objet confetti
     */
    drawConfetti(confetti) {
        this.ctx.save();
        this.ctx.translate(confetti.x, confetti.y);
        this.ctx.rotate((confetti.rotation * Math.PI) / 180);
        this.ctx.globalAlpha = confetti.opacity;

        // Dessiner un rectangle arrondi
        this.ctx.fillStyle = confetti.color;
        this.ctx.fillRect(-confetti.size / 2, -confetti.size / 2, confetti.size, confetti.size * 0.6);

        this.ctx.restore();
    }

    /**
     * Boucle d'animation principale.
     */
    animate() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        // Mettre à jour et dessiner chaque confetti
        for (let i = this.confettiArray.length - 1; i >= 0; i--) {
            const confetti = this.confettiArray[i];

            this.updateConfetti(confetti);
            this.drawConfetti(confetti);

            // Supprimer les confettis hors écran ou invisibles
            if (
                confetti.y > this.canvas.height + 50 ||
                confetti.opacity <= 0 ||
                confetti.x < -50 ||
                confetti.x > this.canvas.width + 50
            ) {
                this.confettiArray.splice(i, 1);
            }
        }

        // Continuer l'animation s'il reste des confettis
        if (this.confettiArray.length > 0) {
            this.animationId = requestAnimationFrame(() => this.animate());
        } else {
            this.animationId = null;
        }
    }

    /**
     * Lance une explosion de confettis depuis le centre de l'écran.
     *
     * @param {number} count - Nombre de confettis (par défaut 100)
     */
    burst(count = 100) {
        const centerX = this.canvas.width / 2;
        const centerY = this.canvas.height / 2;

        for (let i = 0; i < count; i++) {
            this.confettiArray.push(this.createConfetti(centerX, centerY));
        }

        if (!this.animationId) {
            this.animate();
        }
    }

    /**
     * Lance une pluie continue de confettis pendant une durée donnée.
     *
     * @param {number} duration - Durée en millisecondes
     */
    continuous(duration) {
        const interval = setInterval(() => {
            // Créer des confettis aléatoirement en haut de l'écran
            for (let i = 0; i < 5; i++) {
                const x = Math.random() * this.canvas.width;
                const confetti = this.createConfetti(x, -20);
                // Réduire la vitesse verticale pour une chute plus naturelle
                confetti.speedY = Math.random() * 2;
                this.confettiArray.push(confetti);
            }

            if (!this.animationId) {
                this.animate();
            }
        }, 100);

        setTimeout(() => {
            clearInterval(interval);
        }, duration);
    }

    /**
     * Arrête tous les confettis.
     */
    stop() {
        if (this.animationId) {
            cancelAnimationFrame(this.animationId);
            this.animationId = null;
        }
        this.confettiArray = [];
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    }
}

// Exposer la classe globalement pour qu'elle soit accessible
window.Confetti = Confetti;

