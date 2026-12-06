# Fluxo de trabalho no GitHub · SGPM-UGS

Este documento define como o código circula no repositório. As regras de nomes, commits e revisão estão no [CONTRIBUTING.md](../CONTRIBUTING.md).

## 1. Visão geral

O repositório tem **apenas duas branches permanentes**:

| Branch | Função | Quem escreve nela |
|---|---|---|
| `main` | Versão estável e entregue. Só recebe *releases*. Cada commit nela é uma versão que pode ser mostrada ao docente. | Só o Tech Lead, por Pull Request de release vindo da `develop`. |
| `develop` | Integração. Reúne todo o trabalho já revisto e é onde se testa o conjunto antes de uma entrega. | Todos, por Pull Request vindo de branches de trabalho. |

Todas as outras branches (`feat/...`, `fix/...`, etc.) são **temporárias**: nascem da `develop`, entram na `develop` por Pull Request e são apagadas.

```
main      ●───────────────────────────●─────────────▶   (releases)
           \                         ↗ PR de release
develop     ●───●───────●───────●───●─────────────────▶   (integração)
                 \     ↗ PR     ↗
feat/12-login     ●───●        /
fix/34-data                   ●───●
```

### Regras de ouro

1. **Nenhuma branch de trabalho vai para a `main`.** O alvo de todo o PR de trabalho é a `develop`.
2. **Ninguém faz push directo** para a `main` nem para a `develop`. Tudo entra por Pull Request.
3. **A `main` só recebe a `develop`.** A única forma de código chegar à `main` é um PR de release `develop` → `main`.
4. Cada PR precisa de **1 aprovação** de outra pessoa.

## 2. Ciclo de uma tarefa

```bash
# 1. Começar sempre a partir da develop actualizada
git switch develop
git pull

# 2. Criar a branch de trabalho (nome: tipo/numero-descricao)
git switch -c feat/12-registo-pacientes

# 3. Trabalhar e fazer commits pequenos
git add ficheiro.php
git commit -m "feat(pacientes): adiciona formulário de registo"

# 4. Publicar e abrir o PR PARA A develop
git push -u origin feat/12-registo-pacientes
gh pr create --base develop --fill
```

No GitHub, confirma sempre que o PR diz **`base: develop`**. Se disser `main`, muda antes de criar.

Depois da aprovação:

1. O autor faz **Squash and merge** para a `develop`.
2. Marca **Delete branch** para apagar a branch de trabalho.
3. Quem trabalha a seguir faz `git switch develop && git pull`.

## 3. Release: da `develop` para a `main`

Uma release é a entrega de um conjunto de funcionalidades já integradas e testadas. Quem faz: o **Tech Lead**.

### Quando

- No fim de cada fase ou marco do cronograma (cascata).
- Antes de qualquer apresentação ou entrega ao docente.
- Quando a `develop` estiver estável: sem erros conhecidos nas funcionalidades novas.

### Passos

1. **Congelar:** avisar o grupo que a `develop` vai ser analisada. Não se integram PRs novos até a release terminar.
2. **Analisar e testar a `develop`:**
   ```bash
   git switch develop && git pull
   composer install && npm install
   php artisan migrate:fresh --seed
   php artisan test
   php artisan serve   # percorrer manualmente os fluxos principais
   ```
3. **Corrigir o que falhar** com branches `fix/...` para a `develop` (fluxo normal da secção 2). Repetir o passo 2.
4. **Abrir o PR de release:**
   ```bash
   gh pr create --base main --head develop \
     --title "release: v0.2.0 - pacientes e consultas" \
     --body "Lista das funcionalidades e correcções incluídas."
   ```
5. **Aprovar e fazer merge** com **Create a merge commit** (não usar *Squash* aqui, ver nota abaixo). **Não apagar a `develop`.**
6. **Marcar a versão:**
   ```bash
   git switch main && git pull
   git tag -a v0.2.0 -m "Release v0.2.0"
   git push origin v0.2.0
   ```
   Opcionalmente: `gh release create v0.2.0 --generate-notes`.
7. **Descongelar** e avisar o grupo.

> **Porque não usar Squash na release?** O *squash* cria na `main` um commit novo que a `develop` não tem. Na release seguinte o Git veria as duas branches como divergentes e geraria conflitos falsos. Com *merge commit* o histórico fica alinhado.

### Versões

Formato `vMAIOR.MENOR.PATCH`:

| Parte | Quando sobe | Exemplo |
|---|---|---|
| `MAIOR` | Entrega final ou mudança grande | `v1.0.0` |
| `MENOR` | Release com funcionalidades novas | `v0.2.0` |
| `PATCH` | Release só com correcções | `v0.2.1` |

Antes da entrega final, as versões começam em `v0.x.x`.

## 4. Correcções urgentes

Não há excepção à regra: **nunca se vai directo à `main`**.

1. Criar `fix/NUMERO-descricao` a partir da `develop`.
2. PR para a `develop`, revisão rápida, merge.
3. Release imediata (secção 3), a saltar o passo de congelar se a correcção for pequena.

## 5. Regras das branches no GitHub

Configuração recomendada em **Settings → Branches → Add branch ruleset**, para `main` e `develop`:

| Regra | `main` | `develop` |
|---|---|---|
| Exigir Pull Request antes do merge | Sim | Sim |
| Aprovações necessárias | 1 | 1 |
| Impedir push directo e *force push* | Sim | Sim |
| Impedir apagar a branch | Sim | Sim |
| Métodos de merge permitidos | Merge commit | Squash |

Em **Settings → General**:

- **Default branch:** `develop`, para que os PRs novos apontem para o sítio certo por defeito.
- Activar **Automatically delete head branches**.

Estas definições só o dono do repositório consegue alterar.

## 6. Resumo dos merges

| De → Para | Método de merge | Apaga a branch de origem? |
|---|---|---|
| `feat/*`, `fix/*`, `docs/*`, etc. → `develop` | Squash and merge | Sim |
| `develop` → `main` (release) | Merge commit | **Não** |

## 7. Perguntas frequentes

**Criei a branch a partir da `main` por engano.**
Se ainda não fizeste commits: `git switch develop && git pull && git switch -c nome-novo`. Se já fizeste commits: `git rebase --onto develop main nome-da-branch`.

**O meu PR aponta para a `main`.**
No GitHub, abre o PR, clica em **Edit** ao lado do título e muda a *base branch* para `develop`.

**A `develop` avançou enquanto eu trabalhava.**
Actualiza a tua branch: `git pull --rebase origin develop`. Resolve os conflitos conforme o [CONTRIBUTING.md](../CONTRIBUTING.md#7-resolver-conflitos).

**Posso trabalhar directamente na `develop`?**
Não. Mesmo para uma alteração de uma linha, cria uma branch e abre um PR.
