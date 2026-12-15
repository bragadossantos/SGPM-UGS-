# DESIGN.md — SGPM-UGS (Enfermaria da Universidade Gregório Semedo)

## 1. Direcção Visual & Modo
- **Modo:** `Operate` (interface operacional clínica para equipa reduzida de enfermagem por turnos).
- **Princípio:** Clareza imediata em situações de urgência. Superfícies clínicas sólidas e legíveis (papel clínico `#F4F7FB` + cartões `#FFFFFF` com borda fina `#DCE4EE`), substituindo glassmorfismo turvo e orbes decorativos.
- **Identidade Institucional:** Azul marinho UGS (`#0B2545` / `#133C6D`) como cor estrutural dominante e Laranja UGS (`#E05A10`) reservado estritamente para foco, acento activo e destaques clínicos.

## 2. Paleta de Cores (Tokens Semânticos)
| Token | Valor | Papel |
|---|---|---|
| `--ugs-navy-950` | `#0B2545` | Títulos, texto principal, acção primária, barra lateral |
| `--ugs-navy-800` | `#133C6D` | Hover primário, subtítulos institucionais, gráficos |
| `--ugs-navy-600` | `#1E5697` | Links e realces secundários |
| `--ugs-orange-600` | `#D9540B` | Acento institucional (contraste AA com branco) |
| `--ugs-orange-500` | `#F37021` | Indicador activo e linha de progresso |
| `--surface-canvas` | `#F4F7FB` | Fundo geral da aplicação |
| `--surface-card` | `#FFFFFF` | Cartões, tabelas e modais |
| `--border-subtle` | `#DCE4EE` | Divisórias e contornos de cartões/inputs |
| `--text-secondary` | `#3B5168` | Rótulos e metadados secundários (AA) |
| `--text-muted` | `#526A82` | Códigos e legendas (AA sobre `#FFFFFF`) |
| `--danger` | `#C81E1E` | Emergência Manchester, Alergias (RF04), Expirado/Descarte (RF11) |
| `--warning` | `#B45309` | Urgente, stock baixo, sinais vitais alterados |
| `--success` | `#15803D` | Pouco Urgente, stock regular, concluído |

## 3. Tipografia
- **Interface & Títulos:** `Plus Jakarta Sans`, fallback `-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`.
- **Códigos Clínicos & Dados Tabulares:** `JetBrains Mono` (`MED-1001`, `#ATD-401`, `PAC-001`) + `font-variant-numeric: tabular-nums` em todos os KPIs, stocks, datas e sinais vitais.

## 4. Geometria & Acessibilidade
- **Raios:** Shell `16px`, Cartões `12px`, Modais `14px`, Inputs & Botões `8px`, Badges `6px`.
- **Foco de Teclado:** `:focus-visible { outline: 2px solid var(--ugs-orange-600); outline-offset: 2px; }` em todos os controlos interactivos.
- **Movimento Reduzido:** `@media (prefers-reduced-motion: reduce)` desactiva transições e animações não essenciais.
- **Consistência Multi-Página:** `WEB`, `ADMIN`, `PSICOLOGIA` e `LOGIN` partilham exactamente a mesma tipografia, paleta, raios e logotipo PNG transparente sem fundo branco.
