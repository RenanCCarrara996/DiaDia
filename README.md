# 🚀 MANUAL DEFINITIVO DE DESENVOLVIMENTO E ARQUITETURA DO PROJETO

Bem-vindos à nova estrutura do nosso projeto\! Este manual foi criado para padronizar nossa forma de trabalhar. O objetivo central desta nova arquitetura é **acabar com a necessidade de ficar exportando/importando banco de dados** e garantir que ninguém apague o código um do outro.

---






hhghgf




## **🏗️ 1\. A Nova Arquitetura: Onde Tudo Fica**

Nós dividimos o projeto em três partes, separando o código, o banco de dados e a hospedagem. Isso simula exatamente o ambiente profissional de grandes empresas.

1. **GitHub (O Cofre do Código):** Onde ficam armazenados nossos arquivos PHP, HTML e CSS. O repositório é **privado**, ou seja, apenas a equipe tem acesso. Nenhuma imagem pesada ou banco de dados entra aqui.  
2. **AlwaysData (O Banco de Dados):** Onde fica o nosso servidor MySQL. É aqui que criamos as tabelas e armazenamos os registros, acessando tudo via phpMyAdmin online.  
3. **Render (O Servidor Oficial):** Onde o site fica hospedado e visível para a internet.

---

## **🔗 2\. Como as Partes Estão Interligadas (A Mágica)**

Como não vamos mais baixar o banco de dados localmente, eis como tudo vai se comunicar:

* **Conexão Código ➔ Banco (A Regra de Ouro):** O nosso arquivo `conexao.php` **NUNCA** vai usar `localhost`. Ele será configurado uma única vez com as credenciais do AlwaysData:  
  ```
  \<?php  
    
  \$host \= 'mysql-sua-conta.alwaysdata.net';  
    
  \$user \= 'seu\_usuario';  
    
  \$pass \= 'sua\_senha';  
    
  \$db   \= 'seu\_banco';  
    
  \$conn \= new mysqli(\$host, \$user, \$pass, \$db);  
    
  ?\> 
  ```

  Isso significa que, se você estiver rodando o projeto na sua máquina e cadastrar um produto, o código vai acessar a internet e salvar direto no AlwaysData. Todos verão o novo produto na mesma hora.  
    
* **Conexão GitHub ➔ Render:** O Render está "vigiando" nosso GitHub. Toda vez que alguém terminar um código e enviar para o GitHub (Push), o Render detecta a mudança e atualiza o site no ar automaticamente em até 2 minutos.

---

## **⚙️ 3\. Opções de Trabalho (Como preparar o seu computador)**

Cada membro da equipe pode escolher a forma que achar mais confortável para programar.

### Opção A: O Jeito Visual (Recomendado para quem não quer usar terminal)

* **Requisitos:** VS Code, XAMPP e GitHub Desktop.  
* **Como funciona:** Você usa o GitHub Desktop para baixar o código e enviar as atualizações clicando em botões. O VS Code é usado para editar, e o XAMPP é usado apenas para rodar o **Apache**.  
* **Atenção:** O MySQL do seu XAMPP deve ficar **DESLIGADO**. O projeto lerá o banco da nuvem.

### Opção B: O Jeito Raiz (Recomendado para quem quer aprender comandos)

* **Requisitos:** VS Code, XAMPP e Git Instalado (Git Bash).  
* **Como funciona:** Igual à Opção A, mas você fará o controle de versão digitando os comandos (`git add`, `commit`, `pull`, `push`) diretamente no terminal do VS Code.

### Opção C: O Jeito 100% Nuvem (Para computadores fracos ou fora de casa)

* **Requisitos:** Apenas o navegador web.  
* **Como funciona:** Você abre o repositório no GitHub e clica para abrir no **Codespaces**. Ele vai gerar um VS Code completo dentro do navegador, já com servidor web embutido. Você coda, testa e dá os comandos Git por ali mesmo.  
* **Atenção:** O GitHub dá **60 horas gratuitas por mês** de Codespaces por usuário. Lembre-se sempre de **parar o Codespace** (Stop) quando parar de programar, senão as horas esgotam.

---

## **🔄 4\. O Procedimento Diário (Passo a Passo)**

Sempre que você sentar no computador para trabalhar no projeto, você **DEVE** seguir esta ordem exata.

### PASSO 1: Sincronizar (Puxar as novidades da equipe)

Se você começar a programar com o código desatualizado, você vai gerar um conflito e quebrar o repositório. Sempre baixe o que a equipe fez antes\!

* **Via GitHub Desktop:** Abra o aplicativo, clique em `Fetch origin` (para checar mudanças) e depois em `Pull origin` (para baixar).  
* **Via Terminal:** Digite `git pull origin main`.

### PASSO 2: Preparar e Desenvolver

1. Se estiver no PC (Opções A e B), abra o XAMPP e clique em **Start apenas no Apache**.  
2. Abra o projeto no VS Code e faça as alterações necessárias (ex: criar página HTML, mexer no CSS, criar lógica PHP).  
3. Teste abrindo o navegador no endereço local. Se o sistema precisar de dados, ele vai buscar automaticamente no AlwaysData.

### PASSO 3: Salvar e Enviar as Alterações (Commit e Push)

Terminou a tarefa? Testou e está funcionando? Hora de mandar para o grupo.

* **Via GitHub Desktop:**  
  1. Veja os arquivos que você modificou na lista à esquerda.  
  2. No canto inferior esquerdo, escreva um título claro para sua alteração (ex: *"Cria a tela de cadastro de usuários"*).  
  3. Clique no botão azul **Commit to main**.  
  4. Clique no botão superior **Push origin**.  
* **Via Terminal:**  
  1. Adicione os arquivos: `git add .`  
  2. Crie a mensagem: `git commit -m "Cria a tela de cadastro de usuários"`  
  3. Envie para o repositório: `git push origin main`

### PASSO 4: Verificação Final

Avise a equipe no grupo ("*Galera, subi a tela de cadastro*"). Acesse o link oficial do projeto no **Render** (espere uns 2 minutos) e verifique se a sua alteração já aparece no site público.

---

## **🛑 5\. Regras de Ouro e Verificações**

Para que o projeto não trave e os limites gratuitos não estourem, sigam estas regras estritamente:

2. **A Regra das Imagens:**  
     
   * **NUNCA** salvem o arquivo binário da imagem dentro do banco de dados (no formato BLOB). Isso deixa o banco lento e vai estourar nosso limite de 1 GB no AlwaysData em poucos dias.  
   * **A Forma Correta:** Quando um produto for cadastrado com foto, o arquivo da foto deve ser movido pelo PHP para uma pasta chamada `/uploads/` no nosso código, ou ser enviado para a API gratuita do **ImgBB**. No banco de dados, na coluna `imagem_url`, salve apenas o **texto** do caminho (ex: `uploads/foto1.jpg`).

   

2. **O Que Fazer em Caso de Conflito no Git:**  
     
   * Se você esquecer de dar `Pull` e o GitHub acusar um *Merge Conflict*, **não tente forçar o envio e não apague o arquivo**. O VS Code mostrará as linhas conflitantes em marca-texto. Chame a equipe, decidam qual linha de código deve prevalecer (a sua ou a do colega), aceite a alteração no VS Code, faça um novo `Commit` e depois o `Push`.

   

3. **Demora no Carregamento do Render:**  
     
   * Como nosso plano no Render é gratuito, o servidor entra em modo de *Sleep* (hibernação) após 15 minutos sem receber acessos.  
   * Se você for mostrar o projeto, **o primeiro clique vai demorar cerca de 50 segundos para carregar**. Não ache que o site quebrou. Espere carregar. Após esse primeiro despertar, a navegação volta a ser rápida e instantânea.