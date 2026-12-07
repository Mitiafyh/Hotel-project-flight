<?php

namespace app\utils;

final class PasswordPolicy
{
    /**
     * At least 8 characters, one lowercase letter, one uppercase letter,
     * one digit and one non-alphanumeric character. Whitespace is refused.
     */
    public static function isValid(string $password): bool
    {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{8,128}$/', $password) === 1;
    }

    public static function message(): string
    {
        return 'Le mot de passe doit comporter au moins 8 caractères, dont une majuscule, une minuscule, un chiffre et un caractère spécial.';
    }
}
