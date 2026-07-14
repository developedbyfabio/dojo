# 🥋 Dojo — plataforma de estudos gamificada

Plataforma web pessoal (usuário único) para aprender **PHP** — e, nas próximas fases,
**Laravel, Livewire e MySQL** — resolvendo exercícios com feedback visual imediato,
estilo Duolingo. Você lê o enunciado, edita um arquivo no VS Code, clica **Rodar** e
vê na hora quais casos de teste passaram. Ao passar, ganha XP, mantém o streak e
desbloqueia o próximo exercício.

A própria plataforma é feita em **Laravel 13 + Livewire 4 + MySQL + Tailwind/Flux** —
de propósito, para servir de material de estudo do stack.

---

## Requisitos

- PHP 8.3+ (testado em 8.5)
- Composer 2
- MySQL 8
- Node 18+ / npm (só para compilar os assets)

## Como rodar

```bash
# 1. dependências (já instaladas neste projeto)
composer install
npm install

# 2. banco: as credenciais ficam no .env (banco dedicado `dojo`)
php artisan migrate --seed        # cria tabelas + importa os exercícios

# 3. cria os arquivos que você vai editar (workspace/.../solucao.php|.sql)
php artisan dojo:workspace-init

# 3b. monta o banco de exercícios SQL (isolado, read-only para o aluno)
php artisan dojo:sql-init

# 4. compila o front-end (uma vez; sem processo Vite persistente)
npm run build

# 5. sobe o app
php artisan serve
```

Abra **http://localhost:8000** no navegador. No VS Code (Remote-SSH), abra a pasta do
projeto — os arquivos a editar ficam em `workspace/`.

> Para desenvolver o front com hot reload, use `npm run dev` no lugar do `npm run build`.

---

## Fluxo de uso

1. No **Painel**, veja nível, XP, streak e o mapa de módulos.
2. Abra um exercício disponível. A tela mostra o enunciado e **o caminho exato do
   arquivo** a editar (com botão "copiar").
3. Edite o `solucao.php` no VS Code e **salve**.
4. Volte ao navegador e clique **Rodar**. Cada caso de teste aparece em verde/vermelho,
   com esperado × recebido.
5. Ao passar em todos, você ganha XP, o streak atualiza e o próximo exercício desbloqueia.

**Resetar exercício**: botão na tela do exercício reescreve o `solucao.php` com o stub
original.

---

## Como adicionar exercícios

Os exercícios vivem em arquivos YAML em `database/seeders/content/*.yml`. Para adicionar,
**basta acrescentar entradas** (num arquivo existente ou num novo `.yml`) e reimportar:

```bash
php artisan db:seed          # idempotente: cria novos, atualiza existentes (por slug),
                             # sem apagar seu progresso
php artisan dojo:workspace-init   # gera o solucao.php dos novos exercícios
```

A importação é centralizada em `App\Services\ExerciseImporter` — o núcleo não precisa
ser tocado para adicionar conteúdo.

### Schema de um exercício (`php_function`)

```yaml
- slug: 01-condicionais/01-idade-maioridade   # único; vira o caminho do workspace
  module_slug: 01-condicionais
  module_title: "Condicionais"
  module_order: 1            # ordem do módulo
  exercise_order: 1          # ordem dentro do módulo (define o desbloqueio linear)
  title: "Maioridade"
  difficulty: 1              # 1 a 5 — define o XP (difficulty * 10)
  type: php_function         # (padrão) — outros tipos virão nas próximas fases
  from_scratch: false        # true = aluno escreve a função inteira (assinatura inclusa);
                             #        o stub vem só com <?php + comentário. Mostra selo próprio.
  function_name: eh_maior_de_idade
  statement_md: |            # markdown
    Implemente `eh_maior_de_idade` ...
  concept_md: "..."          # opcional — o 'porquê', mostrado ao concluir
  starter_code: |            # código inicial do solucao.php
    <?php
    function eh_maior_de_idade(int $idade): bool { return false; }
  hints:                     # revelação progressiva
    - "dica 1"
  test_cases:                # cada caso: args (lista) + expected
    - { args: [18], expected: true }
    - { args: [17], expected: false }
```

Campos comuns a todos os tipos: `slug`, `module_*`, `title`, `statement_md`,
`concept_md`, `type`, `difficulty`, `hints`, e (modo Fácil) `tags` (lista) e
`example` (código parecido, texto). Campos específicos de `php_function`:
`function_name`, `starter_code`, `test_cases`.

**Enriquecimento/patch por slug**: um arquivo `.yml` cujas entradas têm só `slug`
+ alguns campos mescláveis (`tags`, `example`, `statement_md`, `concept_md`,
`hints`) — sem os campos estruturais — é tratado como *merge*: atualiza só esses
campos nos exercícios existentes, sem criar novos nem mexer no resto. O importer
faz dois passes (exercícios completos primeiro, merges depois), então a ordem dos
arquivos não importa. Usado pelos packs de enriquecimento (tags/exemplo) e de
enunciados (statement_md).

## Modo Fácil / Difícil

Preferência única do aluno, persistida em `profile.mode` (`facil` padrão | `dificil`),
alternável por um toggle no topo do ExercisePlay e do Dashboard (trait
`App\Livewire\Concerns\ManagesStudyMode`).

- **Fácil**: acima do enunciado aparecem os **conceitos** (`tags`) como chips e um
  bloco **Exemplo** (código parecido, monoespaçado, somente leitura, rotulado
  "não é a resposta"). As dicas continuam colapsadas.
- **Difícil**: sem tags e sem exemplo — só enunciado, arquivo e controles. Dicas
  seguem disponíveis.

### Schema de um exercício (`sql_query`)

O aluno escreve um `SELECT` em `solucao.sql`; o harness roda contra o banco
isolado `dojo_sql` (usuário **somente leitura** — SQL destrutivo do aluno não
tem efeito) e compara o resultset.

```yaml
- slug: 06-sql/01-listar-clientes
  type: sql_query
  # ... campos comuns ...
  result_ordered: true       # se a ordem das linhas conta na comparação
  starter_code: |            # vai para solucao.sql
    -- clientes(id, nome, cidade, idade)
    SELECT
  expected_result:           # resultset esperado (lista de linhas col->valor)
    - { nome: "Ana", cidade: "Sao Paulo" }
    - { nome: "Bruno", cidade: "Rio de Janeiro" }
```

Comparação: números com tolerância, texto exato; se `result_ordered: false`, a
ordem das linhas é ignorada. As colunas (inclusive apelidos via `AS`) precisam
bater com as do `expected_result`.

O schema/seed do banco de exercícios (`clientes`, `produtos`, `pedidos`) fica em
`app/Console/Commands/SqlInit.php` (comando `dojo:sql-init`, idempotente e
não-destrutivo). Duas conexões em `config/database.php`: `dojo_sql` (read-only,
usada pelo harness) e `dojo_sql_admin` (privilegiada, usada só pelo init).

### Schema dos tipos Laravel (`artisan_command`, `http_endpoint`, `livewire_component`)

O aluno escreve uma classe **`Sandbox\Solucao`** em `solucao.php`. O harness copia
essa classe e o teste do exercício para o **app-sandbox descartável** (`sandbox/`,
um Laravel mínimo isolado que reusa o `vendor/` principal) e roda o PHPUnit num
subprocesso com timeout; cada método de teste vira uma linha verde/vermelha.

```yaml
- slug: 07-laravel/01-comando-ola
  type: artisan_command      # ou http_endpoint | livewire_component
  # ... campos comuns ...
  starter_code: |            # esqueleto da classe Sandbox\Solucao
    <?php
    namespace Sandbox;
    use Illuminate\Console\Command;
    class Solucao extends Command { /* ... */ }
  test_code: |               # classe Sandbox\Tests\Feature\SolucaoTest
    <?php
    namespace Sandbox\Tests\Feature;
    use Sandbox\Tests\TestCase;
    class SolucaoTest extends TestCase { /* asserts */ }
```

Isolamento: o `sandbox/` tem seu próprio `bootstrap/app.php`, `artisan`,
`phpunit.xml` e namespace `Sandbox\` (mapeado no `composer.json` principal — rode
`composer dump-autoload` após clonar). Ele registra só o provider do Livewire e o
`SandboxServiceProvider` (que registra o comando do aluno quando o exercício é
`artisan_command`). O código do aluno **nunca** roda no processo do app principal.

---

## Como a execução do código é isolada (segurança)

O código que você escreve **nunca roda no processo do Laravel**. Ao clicar em Rodar:

1. `App\Services\CodeRunner` monta um JSON temporário com `function_name` + `test_cases`.
2. Chama o harness `harness/run_php_function.php` (PHP puro, sem Laravel) num
   **subprocesso separado** via `Process::timeout(5)`.
3. O harness carrega seu `solucao.php` dentro de `try/catch (\Throwable)` — inclusive
   `\ParseError` —, captura qualquer `echo` com `ob_start()` e imprime **apenas** um JSON
   com o resultado de cada caso.
4. Erro de sintaxe, exceção ou loop infinito vira **mensagem amigável** na tela; o app
   segue funcionando.

Parâmetros ajustáveis em **`config/dojo.php`**: binário PHP, timeout, tolerância de float
e as fórmulas de gamificação (XP por dificuldade, base do nível).

### Gamificação

- **XP** por exercício = `difficulty * 10`.
- **Nível**: XP para alcançar o nível `L` = `100 * (L-1) * L / 2` (nível 2 aos 100,
  3 aos 300, 4 aos 600...).
- **Streak**: dias seguidos com ≥ 1 exercício concluído.
- **Desbloqueio**: linear — um exercício abre quando o anterior (por ordem) é concluído.

---

## Estrutura

```
app/
  Console/Commands/WorkspaceInit.php   # php artisan dojo:workspace-init
  Console/Commands/SqlInit.php         # php artisan dojo:sql-init (banco SQL)
  Livewire/{Dashboard,ExercisePlay}.php
  Models/{Exercise,ExerciseProgress,Profile,AttemptLog}.php
  Services/
    Curriculum.php          # ordenação + desbloqueio linear
    Gamification.php         # XP, nível, streak, meta diária (config/dojo.php)
    Badges.php               # conquistas derivadas do progresso
    CodeRunner.php           # roda o harness (php ou sql) em subprocesso c/ timeout
    Workspace.php            # cria/reseta os solucao.php|.sql
    ExerciseImporter.php     # ingestão dos YAML (idempotente)
harness/run_php_function.php   # PHP puro, execução isolada
harness/run_sql_query.php      # SQL contra dojo_sql (read-only)
database/seeders/content/*.yml # conteúdo dos exercícios
workspace/{modulo}/{exercicio}/solucao.php|.sql  # o que você edita
tests/Feature/{DojoLoopTest,DojoPhase2Test}.php
```

## Gamificação extra (Fase 2)

- **Meta diária**: `config('dojo.daily_goal')` (padrão 3) — exercícios a concluir por dia.
- **Badges**: derivadas do progresso em `App\Services\Badges` (sem tabela própria).
- **Histórico de tentativas**: cada Rodar grava em `attempt_logs`; exibido no exercício.
- **Efeitos**: confete (canvas-confetti) + som opcional (Web Audio, mudo em localStorage),
  shake no erro e animação reforçada de level-up.

## Variações (praticar o mesmo conceito)

Cada exercício é um **grupo** (`group_slug` + `variation`). Variações são
exercícios-irmãos (mesmo `group_slug`, `variation` 2, 3…), cada um com seu próprio
`slug`, arquivo em `workspace/`, função e casos.

- **Painel**: só a variação 1 de cada grupo (uma carta por grupo) — a trilha não
  infla. Contagens e badges são por grupo.
- **Seletor** no topo do ExercisePlay lista as variações do grupo (aparece só se
  houver mais de uma); a atual fica destacada e as concluídas marcadas com ✓.
- **Completude/desbloqueio**: um grupo conta como concluído quando **qualquer**
  variação é concluída; o "Próximo" leva ao próximo **grupo** (trocar de variação
  é função do seletor). Cada variação dá o seu XP uma vez.

A lógica de grupos vive em `App\Services\Curriculum` (`primaries`, `groupCompleted`,
`variationsOf`, `isAvailable`, `next`). Adicionar variações = novas entradas YAML
com `group_slug` apontando para o exercício primário.

## Recomeçar do zero

Botão discreto no rodapé do Dashboard → modal de confirmação (Flux). Ao confirmar
(`Dashboard::resetTudo` → `App\Services\ResetProgress`):

1. **Backup** em `storage/app/dojo-backups/AAAAMMDD-HHMMSS/` — `progresso.json`
   (profile + exercise_progress + attempt_logs) e cópia da pasta `workspace/`.
2. **Zera o progresso** via Eloquent (só `exercise_progress`, `attempt_logs` e
   `profile`) — sem SQL cru, sem DROP/TRUNCATE. A tabela `exercises` (conteúdo)
   fica intacta.
3. **Restaura o workspace** aos stubs (`starter_code`) de cada exercício.

Os backups ficam fora do git e nunca são apagados pela feature.

## Testes

```bash
php artisan test
```

Cobrem o loop central (XP/streak/desbloqueio, erro/sintaxe, idempotência, bloqueio,
navegação, efeitos) e a Fase 2 (meta diária, badges, campos SQL, `sql_query` ponta a
ponta). Rodam em SQLite em memória — **não tocam o banco `dojo`**. O teste de SQL usa
a conexão `dojo_sql` (só leitura) e se auto-ignora se o banco não estiver semeado.

---

## Tipos suportados (todas as fases)

- `php_function` — função PHP isolada (harness/run_php_function.php).
- `sql_query` — SELECT contra `dojo_sql` read-only (harness/run_sql_query.php).
- `artisan_command`, `http_endpoint`, `livewire_component` — código Laravel do aluno
  validado por PHPUnit no app-sandbox descartável (`sandbox/`).

Cada novo tipo é **um harness/checker + um arm no `match` de `CodeRunner::run`**, sem
reescrever o núcleo. Exercícios entram por YAML em `database/seeders/content/`.
