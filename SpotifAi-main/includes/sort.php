<?php
// includes/sort.php
// Version améliorée : tri alphabétique croissant (insensible à la casse)

/**
 * Trie un tableau en ordre alphabétique croissant.
 *
 * IMPORTANT : la clé `$key` est obligatoire pour trier des tableaux
 * d'enregistrements (tableaux associatifs). Aucun mécanisme d'auto-
 * détection n'est effectué.
 *
 * - Si les éléments du tableau sont des tableaux associatifs, la valeur
 *   située à la clé `$key` est utilisée pour la comparaison.
 * - Si les éléments sont des scalaires/chaînes, la fonction trie
 *   directement les éléments (le paramètre `$key` est ignoré dans
 *   ce cas).
 *
 * @param array $items
 * @param string $key Clé obligatoire pour trier les tableaux associatifs
 * @return array
 */
function sort_alpha(array $items, string $key): array
{
    if (empty($items)) {
        return $items;
    }
    $first = reset($items);

    // Si les éléments sont des tableaux associatifs, trier sur la clé fournie
    if (is_array($first)) {
        usort($items, function ($a, $b) use ($key) {
            $va = isset($a[$key]) ? (string)$a[$key] : '';
            $vb = isset($b[$key]) ? (string)$b[$key] : '';
            return strcasecmp($va, $vb);
        });
        return $items;
    }

    // Sinon on suppose des scalaires/chaînes : tri direct (le $key est ignoré)
    usort($items, function ($a, $b) {
        return strcasecmp((string)$a, (string)$b);
    });

    return $items;
}
