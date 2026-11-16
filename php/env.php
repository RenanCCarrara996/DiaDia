<?php
// Carrega variáveis do arquivo .env local (se existir) sem sobrescrever variáveis já definidas no servidor (Render)
$caminho_env = dirname(__DIR__) . '/.env';

if (file_exists($caminho_env)) {
    $linhas = file($caminho_env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($linhas as $linha) {
        $linha = trim($linha);
        // Ignora comentários e linhas inválidas
        if ($linha === '' || str_starts_with($linha, '#') || strpos($linha, '=') === false) {
            continue;
        }

        list($chave, $valor) = explode('=', $linha, 2);
        $chave = trim($chave);
        $valor = trim($valor, " \t\n\r\0\x0B\"'"); // Remove espaços e aspas

        if (getenv($chave) === false) {
            putenv("$chave=$valor");
            $_ENV[$chave] = $valor;
        }
    }
}
?>