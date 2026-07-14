# Prompt para o Claude Code — Dojo, enunciados mais legíveis

> Cole no Claude Code em `/srv/www/dojo`. Tudo anterior já está no ar. Responda em pt-BR.

## Contexto

Quero deixar os enunciados mais didáticos. Cada enunciado agora tem três partes em markdown:

- **A ideia** — explicação leiga, em palavras simples, do que o exercício pede.
- **Tecnicamente** — a especificação precisa (assinatura da função e regras).
- **Exemplos** — chamadas e resultados.

As regras e os exemplos passam a ser **listas com marcadores (não numeradas)**, em vez de tudo grudado com ponto e vírgula.

## Regras (as de sempre)

- Só dentro de `/srv/www/dojo`. Nada fora, banco só o `dojo`, nada destrutivo, nada de `git add .`.
- **Adapte aos nomes/estruturas que VOCÊ já criou.** Se algo divergir do meu texto, use as suas convenções e cite no resumo.
- Rode a suíte existente ao final. Pergunte antes de assumir algo ambíguo.

## Mudança 1 — Aplicar o patch de enunciados

Vou colocar `dojo-enunciados-pack.yml` em `database/seeders/content/`. É uma lista indexada por `slug` com o novo `statement_md`.

- Faça merge **por slug**: substituir **apenas** o campo `statement_md` dos exercícios existentes.
- **Não** criar exercícios novos, **não** mexer em nenhum outro campo (tags, example, test_cases, starter_code etc. ficam como estão).
- Os 41 exemplos dentro dos enunciados já foram validados (chamada → resultado). Não os altere.

## Mudança 2 — Garantir a renderização das listas (importante)

O `statement_md` é markdown. Preciso que ele renderize corretamente:

- **Listas com `-` devem virar listas NÃO numeradas com marcadores VISÍVEIS** (bolinhas), não numeradas e não "sem estilo".
- **Atenção ao reset do Tailwind:** o Preflight do Tailwind zera o estilo de listas (`ul` sem marcador). Se o enunciado hoje é renderizado sem uma classe de tipografia, os marcadores vão sumir. Resolva de uma destas formas:
  - envolver o HTML renderizado do enunciado num container com **Tailwind Typography (`prose`)** — ex.: `<div class="prose prose-invert max-w-none">…</div>`; ou
  - aplicar estilo explícito no container do enunciado (ex.: `list-disc list-inside` nas `ul`, e espaçamento adequado).
- **Negrito** (`**A ideia:**`) e **código inline** (crases) já renderizam hoje — mantenha.
- A separação visual entre "A ideia", "Tecnicamente" e "Exemplos" deve ficar clara (o negrito dos rótulos já ajuda; melhore o espaçamento entre os blocos se precisar).

O enunciado aparece **nos dois modos** (Fácil e Difícil) — a mudança de legibilidade vale para ambos. (Tags e exemplo de código continuam só no Fácil, como já está.)

## Critérios de aceite

1. Abrir um exercício com várias regras (ex.: `01-condicionais/06-frete` ou `07-dia-da-semana`) mostra as faixas/de-para como uma **lista com marcadores visíveis**, e os exemplos também em lista.
2. As três seções (A ideia / Tecnicamente / Exemplos) aparecem em negrito e bem separadas.
3. O mesmo enunciado renderiza certo tanto no modo **Fácil** quanto no **Difícil**.
4. Nenhum outro campo dos exercícios mudou; a suíte de testes existente continua passando.

## Fechamento

Aplique o patch por slug, ajuste a renderização das listas, e **pare para eu revisar**. Não avance para as Fases 2/3 sem aprovação. Se algo divergir das suas convenções, siga as suas e cite no resumo.
