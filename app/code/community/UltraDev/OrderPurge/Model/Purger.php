<?php
class UltraDev_OrderPurge_Model_Purger
{
    protected Mage_Core_Model_Resource $_res;
    protected Varien_Db_Adapter_Interface $_db;

    public function __construct()
    {
        $this->_res = Mage::getSingleton('core/resource');
        $this->_db  = $this->_res->getConnection('core_write');
    }

    protected function _t(string $name): string
    {
        return $this->_res->getTableName($name);
    }

    protected function _exists(string $name): bool
    {
        return $this->_db->isTableExists($this->_t($name));
    }

    /**
     * Lista de [tabela, condição WHERE], na ordem de exclusão (filhos primeiro).
     *
     * @return array<int, array{0: string, 1: string}>
     */
    protected function _steps(int $o, int $q): array
    {
        $inv   = '`' . $this->_t('sales_flat_invoice') . '`';
        $shp   = '`' . $this->_t('sales_flat_shipment') . '`';
        $cm    = '`' . $this->_t('sales_flat_creditmemo') . '`';
        $dlp   = '`' . $this->_t('downloadable_link_purchased') . '`';
        $oitem = '`' . $this->_t('sales_flat_order_item') . '`';
        $qaddr = '`' . $this->_t('sales_flat_quote_address') . '`';
        $qitem = '`' . $this->_t('sales_flat_quote_item') . '`';

        $steps = [
            // Faturas
            ['sales_flat_invoice_item',    "parent_id IN (SELECT entity_id FROM $inv WHERE order_id = $o)"],
            ['sales_flat_invoice_comment', "parent_id IN (SELECT entity_id FROM $inv WHERE order_id = $o)"],
            ['sales_flat_invoice_grid',    "order_id = $o"],
            ['sales_flat_invoice',         "order_id = $o"],
            // Envios
            ['sales_flat_shipment_item',    "parent_id IN (SELECT entity_id FROM $shp WHERE order_id = $o)"],
            ['sales_flat_shipment_track',   "parent_id IN (SELECT entity_id FROM $shp WHERE order_id = $o)"],
            ['sales_flat_shipment_comment', "parent_id IN (SELECT entity_id FROM $shp WHERE order_id = $o)"],
            ['sales_flat_shipment_grid',    "order_id = $o"],
            ['sales_flat_shipment',         "order_id = $o"],
            // Reembolsos
            ['sales_flat_creditmemo_item',    "parent_id IN (SELECT entity_id FROM $cm WHERE order_id = $o)"],
            ['sales_flat_creditmemo_comment', "parent_id IN (SELECT entity_id FROM $cm WHERE order_id = $o)"],
            ['sales_flat_creditmemo_grid',    "order_id = $o"],
            ['sales_flat_creditmemo',         "order_id = $o"],
            // Downloadáveis
            ['downloadable_link_purchased_item', "purchased_id IN (SELECT purchased_id FROM $dlp WHERE order_id = $o)"],
            ['downloadable_link_purchased',      "order_id = $o"],
            // Impostos, transações e dados do pedido
            ['sales_order_tax_item',            "item_id IN (SELECT item_id FROM $oitem WHERE order_id = $o)"],
            ['sales_order_tax',                 "order_id = $o"],
            ['sales_payment_transaction',       "order_id = $o"],
            ['sales_flat_order_status_history', "parent_id = $o"],
            ['sales_flat_order_payment',        "parent_id = $o"],
            ['sales_flat_order_address',        "parent_id = $o"],
            ['sales_flat_order_item',           "order_id = $o"],
            ['sales_flat_order_grid',           "entity_id = $o"],
            ['sales_flat_order',                "entity_id = $o"],
        ];

        // Carrinho (quote) associado
        if ($q > 0) {
            $steps[] = ['sales_flat_quote_shipping_rate', "address_id IN (SELECT address_id FROM $qaddr WHERE quote_id = $q)"];
            $steps[] = ['sales_flat_quote_address_item',  "quote_address_id IN (SELECT address_id FROM $qaddr WHERE quote_id = $q)"];
            $steps[] = ['sales_flat_quote_item_option',   "item_id IN (SELECT item_id FROM $qitem WHERE quote_id = $q)"];
            $steps[] = ['sales_flat_quote_item',          "quote_id = $q"];
            $steps[] = ['sales_flat_quote_address',       "quote_id = $q"];
            $steps[] = ['sales_flat_quote_payment',       "quote_id = $q"];
            $steps[] = ['sales_flat_quote',               "entity_id = $q"];
        }

        return $steps;
    }

    /**
     * @return array{increment_id: string, found: bool, counts: array<string, int>, error: ?string}
     */
    public function process(string $incrementId, bool $dryRun = true): array
    {
        $result = [
            'increment_id' => $incrementId,
            'found'        => false,
            'counts'       => [],
            'error'        => null,
        ];

        $orderTable = $this->_t('sales_flat_order');

        $oid = $this->_db->fetchOne(
            $this->_db->select()
                ->from($orderTable, 'entity_id')
                ->where('increment_id = ?', $incrementId)
                ->limit(1)
        );

        if (!$oid) {
            return $result;
        }

        $result['found'] = true;
        $oid = (int) $oid;
        $qid = (int) $this->_db->fetchOne(
            $this->_db->select()->from($orderTable, 'quote_id')->where('entity_id = ?', $oid)
        );

        $started = false;
        try {
            $this->_db->query('SET FOREIGN_KEY_CHECKS = 0');

            if (!$dryRun) {
                $this->_db->beginTransaction();
                $started = true;
            }

            foreach ($this->_steps($oid, $qid) as [$table, $where]) {
                if (!$this->_exists($table)) {
                    continue;
                }
                $full = $this->_t($table);

                if ($dryRun) {
                    $n = (int) $this->_db->fetchOne("SELECT COUNT(*) FROM `$full` WHERE $where");
                } else {
                    $n = (int) $this->_db->query("DELETE FROM `$full` WHERE $where")->rowCount();
                }

                if ($n > 0) {
                    $result['counts'][$table] = $n;
                }
            }

            if ($started) {
                $this->_db->commit();
            }
        } catch (Throwable $e) {
            if ($started) {
                $this->_db->rollBack();
            }
            $result['error'] = $e->getMessage();
            Mage::logException($e);
        }

        try {
            $this->_db->query('SET FOREIGN_KEY_CHECKS = 1');
        } catch (Throwable $e) {
            Mage::logException($e);
        }

        if (!$dryRun) {
            $user = Mage::getSingleton('admin/session')->getUser();
            Mage::log(
                sprintf(
                    'Pedido %s (entity_id %d, quote %d) - %s por %s | linhas: %s',
                    $incrementId,
                    $oid,
                    $qid,
                    $result['error'] ? 'ERRO: ' . $result['error'] : 'EXCLUIDO',
                    $user ? $user->getUsername() : 'n/d',
                    json_encode($result['counts'])
                ),
                null,
                UltraDev_OrderPurge_Helper_Data::LOG_FILE,
                true
            );
        }

        return $result;
    }
}
