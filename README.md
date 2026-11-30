# UltraDev OrderPurge

![License](https://img.shields.io/badge/license-MIT-green)
![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-777bb4)
![OpenMage](https://img.shields.io/badge/OpenMage-20.x-orange)
![Composer](https://img.shields.io/badge/composer-ultradev%2Forderpurge--openmage-blue)

Permanently delete orders by number, in bulk, straight from the **OpenMage 20.x** (Magento 1) admin panel.

Enter one or more order numbers (separated by commas, spaces or line breaks) and the module removes the order and all of its related records, including the associated quote (cart). Before deleting anything, you can **simulate** the operation to see exactly what would be removed.

> [!WARNING]
> Deletion is **irreversible**. Always back up your database before using this module.

## Features

- Bulk deletion (up to 100 orders per run)
- **Simulate** mode: lists the affected tables and row counts without deleting anything
- Removes invoices, shipments, credit memos, taxes, transactions, status history, payment, addresses, items, grids and the associated quote
- Table prefix resolved automatically (e.g. `mghw_`), nothing hardcoded
- Missing tables (e.g. `downloadable_*`) are skipped
- Each order is processed in a transaction, with rollback on error
- Every deletion is logged to `var/log/ultradev_orderpurge.log`
- Access restricted to **administrators with full access**

## Requirements

- OpenMage 20.x
- PHP >= 8.1

## Installation

### Composer

From the store root:

```bash
composer config repositories.ultradev-orderpurge vcs https://github.com/LuizSantos22/ultradev-orderpurge
composer require ultradev/orderpurge-openmage:^1.0
php n98-magerun.phar cache:flush
```

Or add the repository manually under `repositories` in your store's `composer.json`:

```json
{ "type": "vcs", "url": "https://github.com/LuizSantos22/ultradev-orderpurge" }
```

### modman

```bash
modman clone https://github.com/LuizSantos22/ultradev-orderpurge
php n98-magerun.phar cache:flush
```

## Usage

> [!NOTE]
> The admin interface is in Brazilian Portuguese. English equivalents are shown in parentheses.

1. Go to **Sales → Excluir Pedidos (UltraDev)** (*Delete Orders*).
2. Paste the order number(s) (`increment_id`), for example: `ULT00000552, ULT00000553`.
3. Click **Simular** (*Simulate*) to review what will be removed.
4. Tick the confirmation checkbox and click **Excluir** (*Delete*).

## Permissions

Access requires **full access** (the `all` resource) and the **Sales → Excluir Pedidos (UltraDev)** permission ticked on the user's role, under **System → Permissions → Roles**. Users with partial roles get "access denied", even if the box is ticked.

## What gets removed

| Group | Tables (without prefix) |
|---|---|
| Invoices | `sales_flat_invoice`, `_item`, `_comment`, `_grid` |
| Shipments | `sales_flat_shipment`, `_item`, `_track`, `_comment`, `_grid` |
| Credit memos | `sales_flat_creditmemo`, `_item`, `_comment`, `_grid` |
| Downloadables | `downloadable_link_purchased`, `_item` |
| Order | `sales_flat_order`, `_item`, `_payment`, `_address`, `_status_history`, `_grid` |
| Taxes and transactions | `sales_order_tax`, `sales_order_tax_item`, `sales_payment_transaction` |
| Quote (cart) | `sales_flat_quote`, `_item`, `_item_option`, `_address`, `_address_item`, `_shipping_rate`, `_payment` |

## Notes

> [!NOTE]
> Stock is **not** restored. If the order had already decremented stock, adjust the product quantity manually in the admin.

- The module does **not** touch customers (`customer_entity*`), newsletter subscribers or customer emails.
- If an order does not exist, nothing is deleted and it is reported as "Não encontrado" (*Not found*).
- After deleting, flush the cache: `php n98-magerun.phar cache:flush`.

## Structure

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

## License

[MIT](https://opensource.org/licenses/MIT)
