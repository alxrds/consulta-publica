# Consulta Pública — API (api/v1)

Descrição
-
Esta aplicação fornece uma API interna para consultar processos judiciais por número CNJ utilizando serviços externos (DataJud). Ela facilita a automação de consultas e o enriquecimento de informações, oferecendo endpoints protegidos por JWT para uso por sistemas internos e ferramentas administrativas.

Público-alvo
-
- Equipes internas que precisam integrar consultas processuais automatizadas (ex.: analistas, bots de monitoramento, integrações de backoffice).
- Serviços internos que necessitam resumir ou indexar dados processuais para relatórios ou pesquisa.

Principais funcionalidades
-
- Autenticação via JWT (`/api/v1/auth/login`) para obter tokens de acesso.
- Consulta do endpoint DataJud e retorno de dados processuais (`/api/v1/processos/consultar`).
- Descoberta do endpoint DataJud para um CNJ específico (`/api/v1/processos/endpoint`).
- Integração opcional com serviços de IA para sumarização e cache de resumos.

Arquitetura e fluxos
-
1. Um cliente solicita autenticação em `/api/v1/auth/login` e recebe um JWT.
2. Com o JWT, o cliente chama os endpoints de `processos` para buscar informações no DataJud.
3. A aplicação pode processar e resumir respostas via o serviço de IA, e armazenar resumos em cache para respostas subsequentes.

Segurança
-
- Endpoints protegidos exigem token JWT no header `Authorization: Bearer <token>`.
- Dados sensíveis (chaves) são gerenciados via variáveis de ambiente (ex.: `JWT_SECRET`, `OPENAI_API_KEY`).

Onde estão os arquivos importantes
-
- Especificação OpenAPI: [api/v1/docs/openapi.yaml](api/v1/docs/openapi.yaml)
- Swagger UI: [api/v1/docs/index.html](api/v1/docs/index.html)
- Front controller: [api/v1/public/index.php](api/v1/public/index.php)
- Router: [api/v1/src/Core/Router.php](api/v1/src/Core/Router.php)

Variáveis de ambiente (`.env`)
-
É importante configurar corretamente as variáveis de ambiente: elas guardam segredos e dados necessários para a API funcionar.

Variáveis mínimas necessárias
-
- `JWT_SECRET` — segredo forte para assinar tokens JWT (ex.: 64 hex chars).
- `JWT_ISSUER` — identificador do emissor do token (ex.: `consulta-publica`).
- `JWT_EXPIRE_MINUTES` — tempo de expiração do token em minutos (ex.: `60`).
- `OPENAI_API_KEY` — chave da API OpenAI (se usada).

Exemplo (apenas referência)
-
```env
JWT_SECRET=
JWT_ISSUER=consulta-publica
JWT_EXPIRE_MINUTES=60
OPENAI_API_KEY=
```

Como gerar um `JWT_SECRET` seguro
-
- OpenSSL: `openssl rand -hex 32`
- PHP: `php -r "echo bin2hex(random_bytes(32));"`

Arquivo de exemplo
-
`api/v1/.env.example` com as chaves listadas — copie-o para `.env` e preencha os valores antes de rodar a aplicação.

Como rodar (desenvolvimento)
-
Use o servidor embutido do PHP apontando para o front controller:

```powershell
php -S localhost:8000 -t "consulta-publica/consulta-publica/api/v1/public"
```

Dependências e `vendor`
-
O código depende de bibliotecas gerenciadas pelo Composer. 

Antes de rodar a aplicação, instale as dependências:

```bash
composer install
```

Limitações e observações sobre cobertura de dados
-
A API depende do DataJud como fonte primária de dados processuais. Em testes e uso real notei que o DataJud nem sempre atualiza com alta frequência — alguns processos apresentam atraso (delay) de semanas ou até meses entre o andamento real e a disponibilidade dos dados na plataforma.

Consequências
-
- A API pode não refletir imediatamente alterações ou andamentos recentes de processos.
- Para demandas que exigem atualização em tempo real, é necessário avaliar fontes alternativas ou complementares, ou implementar mecanismos de notificação/integração direta com tribunais quando possível.
