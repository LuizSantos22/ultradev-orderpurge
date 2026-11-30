<?php
class UltraDev_OrderPurge_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const ACL_RESOURCE = 'sales/ultradev_orderpurge';
    public const MAX_ORDERS   = 100;
    public const LOG_FILE     = 'ultradev_orderpurge.log';

    /**
     * Somente administradores com acesso total (recurso "all")
     * e com a permissão do módulo marcada.
     */
    public function isAllowed(): bool
    {
        $session = Mage::getSingleton('admin/session');

        return (bool) ($session->isAllowed('all') && $session->isAllowed(self::ACL_RESOURCE));
    }

    /**
     * Converte o texto digitado em lista de increment_ids únicos.
     *
     * @return array{ids: string[], invalid: string[]}
     */
    public function parseOrderNumbers(string $raw): array
    {
        $ids     = [];
        $invalid = [];

        foreach (preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            if (preg_match('/^[A-Za-z0-9_\-]+$/', $part)) {
                $ids[$part] = $part;
            } else {
                $invalid[] = $part;
            }
        }

        return [
            'ids'     => array_values($ids),
            'invalid' => $invalid,
        ];
    }
}
