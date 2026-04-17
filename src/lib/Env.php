<?php

class Env
{
    /**
     * Carrega variáveis de ambiente a partir de um arquivo .env.
     * Ignora linhas vazias e comentários (#).
     */
    public static function load(string $path): void
    {
        if (!file_exists($path)) {
            throw new RuntimeException("Arquivo .env não encontrado: {$path}");
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $line = trim($line);

            // Ignorar comentários
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // Separar chave=valor
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }

            $key   = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));

            // Remover aspas ao redor do valor
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}
