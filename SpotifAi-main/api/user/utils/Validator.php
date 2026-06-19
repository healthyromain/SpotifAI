<?php

/**
 * Classe Validator
 *
 * Fournit des méthodes de validation pour les données utilisateur.
 * Permet de valider :
 *  - format d'email
 *  - complexité du mot de passe (8 caractères min, majuscule, minuscule, chiffre)
 *  - format du username (3-50 caractères, alphanumérique + _ -)
 *  - champs requis
 *
 * Retourne true si valide, ou un tableau d'erreurs si invalide.
 */

class Validator
{
    public static function email($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    public static function password($password)
    {
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = 'Au moins 8 caractères';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Au moins une majuscule';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Au moins une minuscule';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Au moins un chiffre';
        }

        return empty($errors) ? true : $errors;
    }

    public static function username($username)
    {
        $errors = [];

        if (strlen($username) < 3) {
            $errors[] = 'Au moins 3 caractères';
        }

        if (strlen($username) > 50) {
            $errors[] = 'Maximum 50 caractères';
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            $errors[] = 'Seuls les lettres, chiffres, - et _ sont autorisés';
        }

        return empty($errors) ? true : $errors;
    }

    public static function required($value, $fieldName = 'field')
    {
        return !empty($value) ? true : "$fieldName est requis";
    }
}
