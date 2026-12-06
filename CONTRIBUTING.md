# Guia de contribuição · SGPM-UGS

Este guia é obrigatório para todos os membros da equipa.

## 1. Regras gerais

- **Nunca** fazer push directo para a `main`. Tudo entra por Pull Request.
- Um Pull Request só é integrado depois de **1 aprovação** de outro membro.
- O autor **não** aprova o próprio PR.
- Não commitar ficheiros `.env`, chaves, senhas, `vendor/` ou `node_modules/`.
- Se um segredo for publicado por engano, avisar o Tech Lead **imediatamente**. Apagar o ficheiro não basta: o histórico continua a guardá-lo.
- Não usar `git push --force` na `main` nem em branches de outra pessoa.

## 2. Nomes de branches

Formato: `tipo/numero-da-issue-descricao-curta`

- Minúsculas, sem acentos, palavras separadas por hífen.
- Máximo 50 caracteres.

| Tipo | Quando usar | Exemplo |
|---|---|---|
| `feat` | Funcionalidade nova | `feat/12-registo-pacientes` |
| `fix` | Correcção de erro | `fix/34-validacao-consulta` |
| `docs` | Só documentação | `docs/readme-instalacao` |
| `refactor` | Reorganizar sem mudar comportamento | `refactor/22-servicos-relatorios` |
| `test` | Testes | `test/18-testes-login` |
| `chore` | Configuração e manutenção | `chore/atualizar-dependencias` |

Evitar: `teste`, `minha-branch`, `final2`, `Login NOVO`.

## 3. Mensagens de commit

Formato: `tipo(escopo): descrição no imperativo`

- Primeira linha com no máximo 72 caracteres, sem ponto final.
- Escopos comuns: `pacientes`, `consultas`, `medicamentos`, `auth`, `ui`, `db`, `api`.
- Um commit = uma mudança lógica.

Exemplos:

```
feat(pacientes): adiciona formulário de registo
fix(consultas): corrige validação da data
docs(readme): explica instalação do MySQL
```

## 4. Pull Requests

- **Título:** igual à mensagem do commit principal, por exemplo `feat(pacientes): adiciona formulário de registo`.
- **Descrição:** preencher o modelo que aparece automaticamente. Incluir `Closes #12` para ligar à tarefa.
- **Tamanho:** ideal abaixo de 400 linhas alteradas. Se for maior, dividir em vários PRs.
- **Rascunho:** se ainda não estiver pronto, abrir como *Draft*.

Pela linha de comandos:

```bash
git switch main && git pull
git switch -c feat/12-registo-pacientes
# ... trabalho e commits ...
git push -u origin feat/12-registo-pacientes
gh pr create --base main --fill
```

## 5. Revisão

- Ler a descrição e a lista de ficheiros alterados.
- Testar localmente quando a mudança for funcional: `gh pr checkout NUMERO`.
- Comentar em linhas específicas. Evitar comentários vagos.
- Escolher **Approve**, **Request changes** ou **Comment**.
- Quem revê não faz o merge; quem abriu o PR faz o merge depois da aprovação.

## 6. Merge

- Usar sempre **Squash and merge**.
- Apagar a branch depois do merge (`Delete branch`).
- Confirmar que a `main` continua a correr: `git switch main && git pull`.

## 7. Resolver conflitos

```bash
git switch feat/12-registo-pacientes
git pull --rebase origin main
# resolver os ficheiros marcados com <<<<<<< e >>>>>>>
git add FICHEIRO
git rebase --continue
git push --force-with-lease
```

Se te perderes: `git rebase --abort` volta ao estado anterior.

## 8. Dúvidas

Perguntar no grupo da equipa antes de forçar qualquer comando. Em caso de dúvida sobre permissões ou regras, falar com o Tech Lead.
