<?php
$senha_pura = "gestor1234"; // Coloque aqui a senha que o gestor vai usar
$senha_hash = password_hash($senha_pura, PASSWORD_DEFAULT);

echo "<b>Senha Pura:</b> " . $senha_pura . "<br>";
echo "<b>Hash para copiar:</b> " . $senha_hash;
?>