<?php
require 'conexao.php';

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Dia a Dia</title>
</head>

<body>
    <!--Explorar ideia de colocar footer e header em componentes-->
    <header>
        <div class="logo">Dia a Dia!</div>
        <nav>
            <a href="sobre.html">Sobre nós</a>
            <a href="login.php"><button>Entrar</button></a>
            <a href="cadastro_user.php"><button>Cadastre-se</button></a>
        </nav>
    </header>


    <h1>DIA A DIA</h1>
    <p>Seu mercado, sem fila no caixa</p>
    <br> <br>
    <form name="cadastro" method="post" action="">
        <input type="email" name="gmail" placeholder="email">
        <br> <br>
        <input type="password" name="senha">
        <br>
        <a href="#">Esqueci minha senha</a>
        <br> <br>
        <input type="submit" value="Entrar">
        <br> <br>
        ou
        <br> <br>
        <input type="button" value="Criar conta">
    </form>

    <div vw class="enabled">
  <div vw-access-button class="active"></div>
  <div vw-plugin-wrapper>
    <div class="vw-plugin-top-wrapper"></div>
  </div>
</div>
<script src="https://vlibras.gov.br/app/vlibras-plugin.js"></script>
<script>
  new window.VLibras.Widget('https://vlibras.gov.br/app');
</script>
</body>

</html>