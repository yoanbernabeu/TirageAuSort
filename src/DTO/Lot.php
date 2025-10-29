<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Représente un lot à gagner dans le tirage au sort.
 *
 * Chaque lot possède un nom descriptif et une quantité disponible.
 * Si quantity = 3, alors 3 gagnants seront tirés pour ce lot.
 *
 * La quantité doit être un entier strictement positif.
 */
final readonly class Lot
{
    /**
     * @param string $name     Nom du lot (ex: "iPhone 15 Pro", "Bon d'achat 50€")
     * @param int    $quantity Nombre de gagnants à tirer pour ce lot (≥ 1)
     */
    public function __construct(
        public string $name,
        public int $quantity,
    ) {
    }
}
