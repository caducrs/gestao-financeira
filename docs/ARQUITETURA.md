# Arquitetura

## Camadas

`Controller` recebe e valida → `Service` aplica a regra → `Model` persiste. Telas e API usam os mesmos services e o mesmo `TransactionRequest`.

## Decisões

| Decisão | Motivo |
|---|---|
| Valores em centavos inteiros | float erra em soma e divisão |
| Parcelas distribuem a sobra | 100,00 em 3 vezes soma exatamente 100,00 |
| Transferência em duas pernas, na mesma transação do banco | saldo certo por conta, sem inflar receita e despesa |
| Índice único para recorrência e importação | repetir a operação não duplica, mesmo com dois processos |
| Policy única por dono do registro | uma regra simples de auditar |
| `Model::shouldBeStrict` fora de produção | N+1 aparece como erro no desenvolvimento |
| Uma imagem Docker com vários papéis | web, worker e agendador sempre na mesma versão |

## Esteira de build

1. Pint, Larastan e `composer audit`.
2. Testes em PostgreSQL com relatório de cobertura.
3. Build da imagem, subida com banco real e chamada em `/up` e na tela de login.
4. Na `main`, publicação da imagem no GitHub Container Registry.

## Limitações

- Uma moeda e sem cartão de crédito com fatura.
- Lançamentos não têm edição: exclui e cria de novo.
- A importação aceita apenas CSV, sem OFX.
- Sem recuperação de senha, porque não há envio de e-mail configurado.
