Sobre uploads de imagens: 
- Usar API "ImgBB" para salvar a imagem e salvar no banco apenas a URL, pois se salvar como arquivo em /uploads/, ao servidor do render entrar em "sleep" (após 15min sem acesso), as imagens são apagadas.

```
2. O Problema das Imagens (Atenção aqui!)
Se o seu sistema permite que um usuário faça upload de fotos pelo site, precisamos de um cuidado especial.
O servidor gratuito do Render é efêmero. Isso significa que se você salvar as fotos na pasta /uploads/ do servidor deles, elas serão apagadas quando o servidor "dormir".

Solução: Se o site tiver uploads feitos pelos usuários, o seu PHP precisará enviar essa imagem para a API do ImgBB e salvar apenas a URL no banco.

Se as imagens forem apenas fixas (ex: fotos que você mesmo já deixou na pasta do projeto para montar o layout), não tem problema. Elas vão junto com o GitHub.
```