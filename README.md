# Desafio Docker

Aplicação PHP + MySQL conteinerizada com Docker Compose e balanceamento de carga Nginx.

## Arquitetura

- **Nginx** recebe as requisições na porta `4500` do container (porta `8080` no host, por padrão) e distribui usando o algoritmo `least_conn` entre três instâncias Apache/PHP.
- **app1, app2 e app3** executam a aplicação PHP 8.3 com a extensão MySQLi.
- **MySQL 8.4** armazena os registros em um volume persistente.
- O Compose aguarda o healthcheck do banco antes de iniciar as aplicações.

```text
Navegador
   |
   v
Nginx :8080 (host) / :4500 (container)
   |             |             |
   v             v             v
 app1:80       app2:80       app3:80
   \             |             /
    +------------+------------+
                 |
                 v
             MySQL :3306
          volume mysql_data
```

## Pré-requisitos

- Docker Engine ou Docker Desktop
- Docker Compose v2 (comando `docker compose`)

## Executar

1. Clone o repositório.
2. Copie as variáveis de ambiente de exemplo e defina senhas próprias:

   ```bash
   cp .env.example .env
   ```

3. Suba os serviços:

   ```bash
   docker compose up --build -d
   ```

4. Acesse [http://localhost:8080](http://localhost:8080).

A página registra uma linha de dados fictícios no banco a cada acesso e exibe o identificador do container que atendeu à requisição. Atualize a página algumas vezes para observar o balanceamento entre as instâncias.

## Comandos úteis

```bash
# Estado dos serviços
docker compose ps

# Logs de todos os serviços
docker compose logs -f

# Logs do balanceador
docker compose logs -f load-balancer

# Validar a configuração resolvida
docker compose config

# Parar os containers (mantém os dados)
docker compose down

# Parar e remover também o volume do banco (apaga os dados)
docker compose down -v
```

## Configuração

As variáveis são lidas do arquivo `.env`. Os valores padrão do Compose servem somente para desenvolvimento local. Não publique credenciais reais no Git.

O script `banco.sql` é executado automaticamente pelo MySQL na primeira inicialização do volume. Se alterar o schema e quiser recriar o banco do zero, execute `docker compose down -v` e suba novamente.

## Segurança e boas práticas aplicadas

- Credenciais e endereço do banco não ficam hardcoded no PHP.
- Consultas SQL usam prepared statements.
- Saída dinâmica é escapada antes de ser renderizada em HTML.
- O MySQL não é exposto diretamente ao host.
- O banco usa volume nomeado para persistência.
- O Nginx encaminha tráfego para nomes DNS internos do Compose, sem IPs fixos.
- O arquivo `.dockerignore` reduz o contexto enviado ao build.

> Projeto didático. Para produção, use secrets/gerenciador de credenciais, TLS, limites de recursos, imagens fixadas por digest e monitoramento.
