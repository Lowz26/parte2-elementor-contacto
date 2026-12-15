<?php

declare(strict_types=1);

namespace App;

final class ContactoValidator
{
    /**
     * @param array<string, mixed> $input
     * @return array{valid: bool, data: array{nombre: string, email: string, mensaje: string}, errors: array<string, string>}
     */
    public static function validate(array $input): array
    {
        $nombre = trim((string) ($input['nombre'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $mensaje = trim((string) ($input['mensaje'] ?? ''));

        $errors = [];

        if ($nombre === '') {
            $errors['nombre'] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($nombre) < 2) {
            $errors['nombre'] = 'El nombre debe tener al menos 2 caracteres.';
        } elseif (mb_strlen($nombre) > 120) {
            $errors['nombre'] = 'El nombre no puede superar los 120 caracteres.';
        }

        if ($email === '') {
            $errors['email'] = 'El correo electrónico es obligatorio.';
        } elseif (mb_strlen($email) > 180 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Ingresa un correo electrónico válido.';
        }

        if ($mensaje === '') {
            $errors['mensaje'] = 'El mensaje es obligatorio.';
        } elseif (mb_strlen($mensaje) > 2000) {
            $errors['mensaje'] = 'El mensaje no puede superar los 2000 caracteres.';
        }

        return [
            'valid' => $errors === [],
            'data' => [
                'nombre' => $nombre,
                'email' => $email,
                'mensaje' => $mensaje,
            ],
            'errors' => $errors,
        ];
    }
}
