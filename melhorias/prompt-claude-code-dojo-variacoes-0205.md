# Dojo — Ingestão das variações dos módulos 02 a 05

Você está no projeto **Dojo** em `/srv/www/dojo`. O **sistema de variações já foi
implementado** (exercícios-irmãos ligados por `group_slug`, campo `variation`,
seletor no topo do ExercisePlay, grupo concluído quando qualquer variação é
concluída). Esta tarefa é **só ingestão de conteúdo** — não altere código do sistema.

## Escopo (rígido)

- Trabalhe **apenas** dentro de `/srv/www/dojo`.
- **Nada** de comandos destrutivos (sem DROP/TRUNCATE/DELETE sem WHERE, sem
  `migrate:fresh`, sem `git add .`, sem force push).
- **Não** toque em produção nem em `/var/www`.
- Se algo do banco/seed não bater com a convenção já existente, **pare e pergunte**
  antes de assumir.

## Passos

1. **Investigue primeiro.** Abra o seeder de conteúdo já existente (o que lê os
   `.yml` de `database/seeders/content/`) e confirme: os campos que ele espera,
   como faz o *upsert* idempotente por `slug`, e como resolve `group_slug` /
   `variation`. O novo arquivo segue exatamente o mesmo esquema do pacote de
   variações do módulo 01 que você já ingeriu.

2. Coloque o arquivo **`dojo-variacoes-modulos-02-05.yml`** em
   `database/seeders/content/`.

3. Rode o seed de ingestão (idempotente por `slug`). São **58 novas variações**
   (`variation` 2 e 3) distribuídas assim:
   - `02-lacos`: 9 grupos × 2 = 18
   - `03-arrays`: 8 grupos × 2 = 16
   - `04-funcoes`: 6 grupos × 2 = 12
   - `05-strings`: 6 grupos × 2 = 12

   Cada variação é `from_scratch: true` (stub mínimo, sem bloco de exemplo) e se
   liga ao exercício primário pelo `group_slug` (ex.: `02-lacos/01-soma-ate-n`).
   Os slugs terminam em `-v2` / `-v3`.

4. Rode `php artisan dojo:workspace-init` para criar as pastas/arquivos de
   workspace das novas variações.

5. **Confirme** com contagens objetivas (SELECT), sem alterar nada:
   - total de exercícios com `variation IN (2,3)` por módulo (esperado: 18/16/12/12);
   - que cada `group_slug` dos módulos 02–05 tem 1 primário + 2 variações = 3 no grupo;
   - que rodar o seed **de novo** não cria duplicados (idempotência por slug).

## Critérios de aceite

- 58 novas variações ingeridas, nenhuma duplicada.
- Seletor de variação aparece nos exercícios primários dos módulos 02–05.
- Workspaces das novas variações criados.
- Zero alteração em código do sistema de variações — só conteúdo.

Ao terminar, reporte as contagens por módulo e pare.
