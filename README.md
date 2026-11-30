# UltraDev OrderPurge

![License](https://img.shields.io/badge/license-MIT-green)
![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-777bb4)
![OpenMage](https://img.shields.io/badge/OpenMage-20.x-orange)
![Composer](https://img.shields.io/badge/composer-ultradev%2Forderpurge--openmage-blue)

Exclusão definitiva de pedidos pelo número, em lote, direto no admin do **OpenMage 20.x** (Magento 1).

Informe um ou vários números de pedido (separados por vírgula, espaço ou quebra de linha) e o módulo remove o pedido e todos os registros relacionados, incluindo o carrinho (quote) associado. Antes de apagar, é possível **simular** a operação para ver exatamente o que seria removido.

> [!WARNING]
> A exclusão é **irreversível**. Faça backup do banco de dados antes de usar.

## Recursos

- Exclusão em lote (até 100 pedidos por execução)
- Modo **Simular**: lista as tabelas e a quantidade de linhas afetadas, sem apagar nada
- Remove faturas, envios, reembolsos, impostos, transações, histórico, pagamento, endereços, itens, grids e o quote associado
- Prefixo de tabelas resolvido automaticamente (ex.: `mghw_`), sem nada fixo no código
- Tabelas inexistentes (ex.: `downloadable_*`) são ignoradas
- Cada pedido roda em transação, com rollback em caso de erro
- Log de cada exclusão em `var/log/ultradev_orderpurge.log`
- Acesso restrito a **administradores com acesso total**

## Requisitos

- OpenMage 20.x
- PHP >= 8.1

## Instalação

### Composer

Na raiz da loja:

```bash
composer config repositories.ultradev-orderpurge vcs https://github.com/LuizSantos22/ultradev-orderpurge
composer require ultradev/orderpurge-openmage:^1.0
php n98-magerun.phar cache:flush
```

Ou adicione manualmente em `repositories` no `composer.json` da loja:

```json
{ "type": "vcs", "url": "https://github.com/LuizSantos22/ultradev-orderpurge" }
```

### modman

```bash
modman clone https://github.com/LuizSantos22/ultradev-orderpurge
php n98-magerun.phar cache:flush
```

## Uso

1. Acesse **Vendas → Excluir Pedidos (UltraDev)**.
2. Cole o(s) número(s) do pedido (`increment_id`), por exemplo: `ULT00000552, ULT00000553`.
3. Clique em **Simular** para conferir o que será removido.
4. Marque a caixa de confirmação e clique em **Excluir**.

## Permissões

O acesso exige **acesso total** (recurso `all`) e a permissão **Vendas → Excluir Pedidos (UltraDev)** marcada na função do usuário, em **Sistema → Permissões → Funções**. Usuários de funções parciais recebem "acesso negado", mesmo com a caixa marcada.

## O que é removido

| Grupo | Tabelas (sem prefixo) |
|---|---|
| Faturas | `sales_flat_invoice`, `_item`, `_comment`, `_grid` |
| Envios | `sales_flat_shipment`, `_item`, `_track`, `_comment`, `_grid` |
| Reembolsos | `sales_flat_creditmemo`, `_item`, `_comment`, `_grid` |
| Downloadáveis | `downloadable_link_purchased`, `_item` |
| Pedido | `sales_flat_order`, `_item`, `_payment`, `_address`, `_status_history`, `_grid` |
| Impostos e transações | `sales_order_tax`, `sales_order_tax_item`, `sales_payment_transaction` |
| Carrinho (quote) | `sales_flat_quote`, `_item`, `_item_option`, `_address`, `_address_item`, `_shipping_rate`, `_payment` |

## Observações

> [!NOTE]
> O estoque **não** é devolvido. Se o pedido já havia baixado o estoque, ajuste a quantidade do produto manualmente no admin.

- O módulo **não** altera clientes (`customer_entity*`), assinantes de newsletter nem o e-mail do cliente.
- Se o pedido não existir, nada é apagado e ele aparece como "Não encontrado".
- Após excluir, limpe o cache: `php n98-magerun.phar cache:flush`.

## Estrutura

```
app/
├── etc/modules/UltraDev_OrderPurge.xml
└── code/community/UltraDev/OrderPurge/
    ├── Block/Adminhtml/Orderpurge.php
    ├── Helper/Data.php
    ├── Model/Purger.php
    ├── controllers/Adminhtml/Ultradev/OrderpurgeController.php
    └── etc/
        ├── adminhtml.xml
        └── config.xml
```

## Licença

[MIT](https://opensource.org/licenses/MIT)
